<?php
// Model Context Protocol server for the Mi Casa rental catalog.
//
// Speaks the MCP Streamable HTTP transport: JSON-RPC 2.0 messages POSTed to this
// one endpoint, answered with a single JSON response. Connect an MCP client to
// https://www.micasa.rentals/mcp.php
//
// Stateless by design. Every request is answered from lib/rental-model.php, so
// there is no session to track and no Mcp-Session-Id is issued — a client may
// reconnect at any time and lose nothing. The server never initiates messages,
// so it has no SSE stream to offer and GET is refused.
//
// The data served here is the same public marketing data already on the website
// and in llms.txt: properties, units, prices, fees, and availability. It is
// read-only — there is no tool that writes, books, or accepts personal details —
// so the endpoint is unauthenticated like the rest of the site.
//
// Tool and resource definitions live in lib/mcp-tools.php; this file is only the
// wire protocol.

require_once __DIR__ . '/lib/mcp-tools.php';
require_once __DIR__ . '/lib/rate-limit.php';

// Newest first. An unrecognized version from the client is answered with our
// newest rather than refused, which is what the spec asks for.
const MCP_PROTOCOL_VERSIONS = ['2025-06-18', '2025-03-26', '2024-11-05'];
const MCP_SERVER_NAME       = 'micasa-rentals';
const MCP_MAX_BODY_BYTES    = 1048576;   // 1 MiB — requests here are tiny

// JSON-RPC 2.0 error codes.
const RPC_PARSE_ERROR      = -32700;
const RPC_INVALID_REQUEST  = -32600;
const RPC_METHOD_NOT_FOUND = -32601;
const RPC_INVALID_PARAMS   = -32602;
const RPC_INTERNAL_ERROR   = -32603;

mcpSendHeaders();

switch ($_SERVER['REQUEST_METHOD'] ?? 'GET') {
    case 'OPTIONS':
        // CORS preflight, so browser-based MCP clients can reach the endpoint.
        http_response_code(204);
        exit;

    case 'POST':
        mcpHandlePost();
        exit;

    default:
        // No server-initiated stream to attach to, so there is nothing a GET
        // could usefully return. 405 with Allow is the spec's answer.
        header('Allow: POST, OPTIONS');
        mcpEmit(405, [
            'jsonrpc' => '2.0',
            'id'      => null,
            'error'   => ['code' => RPC_INVALID_REQUEST, 'message' => 'This MCP endpoint accepts POST only; it offers no server-initiated SSE stream.'],
        ]);
        exit;
}

// ─── Transport ────────────────────────────────────────────────────────────────

function mcpSendHeaders(): void {
    header('Content-Type: application/json; charset=utf-8');
    // Read-only public data, no cookies and no credentials, so any origin may
    // read it. Access-Control-Allow-Credentials is deliberately NOT set — with
    // it, a wildcard origin would be both invalid and unsafe.
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Accept, MCP-Protocol-Version, Mcp-Session-Id, Authorization');
    header('Access-Control-Max-Age: 86400');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
}

function mcpHandlePost(): void {
    if (!rateLimitAllow('mcp')) {
        mcpEmit(429, mcpError(null, RPC_INVALID_REQUEST, 'Too many requests. Limit is ' . RATE_LIMIT_PER_MINUTE . ' per minute per IP; retry after the Retry-After header.'));
        return;
    }
    $body = file_get_contents('php://input');

    if ($body === false || $body === '') {
        mcpEmit(400, mcpError(null, RPC_INVALID_REQUEST, 'Empty request body.'));
        return;
    }
    if (strlen($body) > MCP_MAX_BODY_BYTES) {
        mcpEmit(413, mcpError(null, RPC_INVALID_REQUEST, 'Request body too large.'));
        return;
    }

    $message = json_decode($body, true);
    if ($message === null && json_last_error() !== JSON_ERROR_NONE) {
        mcpEmit(400, mcpError(null, RPC_PARSE_ERROR, 'Invalid JSON: ' . json_last_error_msg()));
        return;
    }
    if (!is_array($message)) {
        mcpEmit(400, mcpError(null, RPC_INVALID_REQUEST, 'Expected a JSON-RPC object or array.'));
        return;
    }

    // A JSON-RPC batch. Notifications produce no response, so a batch of only
    // notifications yields an empty list and gets 202 like a single one would.
    if (array_is_list($message)) {
        if ($message === []) {
            mcpEmit(400, mcpError(null, RPC_INVALID_REQUEST, 'Empty batch.'));
            return;
        }
        $responses = [];
        foreach ($message as $entry) {
            $response = is_array($entry)
                ? mcpDispatch($entry)
                : mcpError(null, RPC_INVALID_REQUEST, 'Batch entry is not an object.');
            if ($response !== null) $responses[] = $response;
        }
        $responses === [] ? mcpAccepted() : mcpEmit(200, $responses);
        return;
    }

    $response = mcpDispatch($message);
    $response === null ? mcpAccepted() : mcpEmit(200, $response);
}

// Route one JSON-RPC message. Returns the response, or null for a notification
// (a message with no id), which by definition is never answered.
function mcpDispatch(array $message): ?array {
    $id     = $message['id'] ?? null;
    $method = $message['method'] ?? null;
    $params = $message['params'] ?? [];
    if (!is_array($params)) $params = [];

    $isNotification = !array_key_exists('id', $message);

    if (!is_string($method) || $method === '') {
        return $isNotification ? null : mcpError($id, RPC_INVALID_REQUEST, 'Missing "method".');
    }

    // Notifications are acknowledged by the HTTP status alone. We have no state
    // to update on any of them, so they are accepted and dropped.
    if ($isNotification) return null;

    try {
        return match ($method) {
            'initialize'               => mcpResult($id, mcpInitialize($params)),
            'ping'                     => mcpResult($id, (object) []),
            'tools/list'               => mcpResult($id, ['tools' => mcpToolDefinitions()]),
            'tools/call'               => mcpResult($id, mcpToolsCall($params)),
            'resources/list'           => mcpResult($id, ['resources' => mcpResourceDefinitions()]),
            'resources/templates/list' => mcpResult($id, ['resourceTemplates' => []]),
            'resources/read'           => mcpResult($id, mcpResourcesRead($params)),
            default                    => mcpError($id, RPC_METHOD_NOT_FOUND, "Unknown method \"$method\"."),
        };
    } catch (McpToolError $e) {
        // A malformed call, not a server failure.
        return mcpError($id, RPC_INVALID_PARAMS, $e->getMessage());
    } catch (Throwable $e) {
        // Never leak file paths or stack traces to an unauthenticated caller.
        error_log('[mcp] ' . $method . ': ' . $e->getMessage());
        return mcpError($id, RPC_INTERNAL_ERROR, 'Internal server error.');
    }
}

// ─── Methods ──────────────────────────────────────────────────────────────────

function mcpInitialize(array $params): array {
    $requested = $params['protocolVersion'] ?? null;
    $version   = in_array($requested, MCP_PROTOCOL_VERSIONS, true)
        ? $requested
        : MCP_PROTOCOL_VERSIONS[0];

    return [
        'protocolVersion' => $version,
        'capabilities'    => [
            // Both lists are fixed for the life of the process, so no change
            // notifications are offered and no subscriptions are accepted.
            'tools'     => ['listChanged' => false],
            'resources' => ['listChanged' => false, 'subscribe' => false],
        ],
        'serverInfo' => [
            'name'    => MCP_SERVER_NAME,
            'title'   => 'Mi Casa Rentals',
            'version' => RENTAL_SCHEMA_VERSION,
        ],
        'instructions' =>
            "Furnished short- and long-term rentals in Pensacola, Florida — a common choice for " .
            "corporate housing and relocation, travel nurses, military assignments and extended stays.\n\n" .
            "These units are stocked as well as furnished: the kitchen has plates, glasses, cutlery and " .
            "pans, the beds are made up with linens and towels, and there is a starter pack of toiletries. " .
            "get_included_items is usually the right answer to \"what do I need to buy\" or \"is it really " .
            "move-in ready\" — but it returns highlights, not a full inventory, so never tell someone an " .
            "item is missing just because it is not listed.\n\n" .
            "Start with search_units for availability questions and list_properties to orient. " .
            "Rent is monthly, in USD, and excludes fees. The 6-month figure is the term the rates are " .
            "PRICED for, not a minimum stay — shorter stays are available and quoted separately, so never " .
            "tell a user they must commit to six months. " . screeningStatement() . " Whether utilities " .
            "are inside that figure varies by property, so check rent.includesUtilities.\n\n" .
            "Availability comes from a live booking calendar and is cached briefly — every response " .
            "carries an availability block with refreshedAt and stale so you can say how current it is. " .
            "A unit with availability.live false has no calendar at all: a null date there means unknown, " .
            "not fully booked.\n\n" .
            "Fees may not all be published yet. Any fee with disclosed false has no amount — say so and " .
            "point to get_contact_info rather than reporting it as \$0 or omitting it. moveInCost.total " .
            "is null whenever any component is undisclosed, so never present a partial sum as a quote.",
    ];
}

function mcpToolsCall(array $params): array {
    $name = $params['name'] ?? null;
    if (!is_string($name) || $name === '') {
        throw new McpToolError('tools/call requires a "name".');
    }
    $arguments = $params['arguments'] ?? [];
    if (!is_array($arguments)) $arguments = [];

    try {
        $result = mcpCallTool($name, $arguments);
    } catch (McpToolError $e) {
        // Tool-level failures are reported inside a SUCCESSFUL protocol response
        // so the model can read the message and correct itself, rather than the
        // client treating it as a transport fault.
        return [
            'content' => [['type' => 'text', 'text' => $e->getMessage()]],
            'isError' => true,
        ];
    }

    return [
        'content' => [['type' => 'text', 'text' => mcpJson($result)]],
        'isError' => false,
    ];
}

function mcpResourcesRead(array $params): array {
    $uri = $params['uri'] ?? null;
    if (!is_string($uri) || $uri === '') {
        throw new McpToolError('resources/read requires a "uri".');
    }
    [$mimeType, $text] = mcpReadResource($uri);

    return ['contents' => [['uri' => $uri, 'mimeType' => $mimeType, 'text' => $text]]];
}

// ─── JSON-RPC envelopes ───────────────────────────────────────────────────────

function mcpResult($id, $result): array {
    return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
}

function mcpError($id, int $code, string $message): array {
    return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]];
}

// Notifications get an empty 202: accepted, nothing to say back.
function mcpAccepted(): void {
    http_response_code(202);
}

function mcpEmit(int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}
