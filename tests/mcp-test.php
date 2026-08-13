<?php
// Tests for the MCP tool layer (lib/mcp-tools.php).
//
//   php tests/mcp-test.php
//
// Covers the tool contract itself — argument validation, error behaviour, and
// the shape of what comes back. bin/mcp-smoke.sh covers the JSON-RPC wire
// protocol over HTTP; this covers the layer underneath it, with no server.
//
// The tool-definition checks matter more than they look: an MCP client picks
// tools from these descriptions and schemas alone, so a malformed definition is
// a tool the model will never call correctly.

require_once __DIR__ . '/harness.php';
require_once __DIR__ . '/../lib/mcp-tools.php';

// ─── argument validation ─────────────────────────────────────────────────────

check('a string argument is read', mcpStringArg(['unit' => 'abc'], 'unit'), 'abc');
check('a string argument is trimmed', mcpStringArg(['unit' => '  abc  '], 'unit'), 'abc');

// These throw McpToolError rather than returning null so the transport can turn
// them into a readable tool error instead of a silent wrong answer.
checkThrows('a missing string argument throws', fn() => mcpStringArg([], 'unit'), 'McpToolError');
checkThrows('an empty string argument throws', fn() => mcpStringArg(['unit' => ''], 'unit'), 'McpToolError');
checkThrows('a whitespace argument throws', fn() => mcpStringArg(['unit' => '   '], 'unit'), 'McpToolError');
checkThrows('a non-string argument throws', fn() => mcpStringArg(['unit' => 5], 'unit'), 'McpToolError');

check('an absent int falls back to the default', mcpIntArg([], 'adults', 1, 1, 10), 1);
check('a null int falls back to the default', mcpIntArg(['adults' => null], 'adults', 1, 1, 10), 1);
check('an int argument is read', mcpIntArg(['adults' => 3], 'adults', 1, 1, 10), 3);
check('a numeric string is accepted', mcpIntArg(['adults' => '3'], 'adults', 1, 1, 10), 3);
check('a value at the lower bound', mcpIntArg(['adults' => 1], 'adults', 1, 1, 10), 1);
check('a value at the upper bound', mcpIntArg(['adults' => 10], 'adults', 1, 1, 10), 10);

checkThrows('an int below the range throws', fn() => mcpIntArg(['adults' => 0], 'adults', 1, 1, 10), 'McpToolError');
checkThrows('an int above the range throws', fn() => mcpIntArg(['adults' => 11], 'adults', 1, 1, 10), 'McpToolError');
checkThrows('a non-numeric int throws', fn() => mcpIntArg(['adults' => 'x'], 'adults', 1, 1, 10), 'McpToolError');

// ─── tool definitions ────────────────────────────────────────────────────────

$tools = mcpToolDefinitions();
checkTrue('tools are defined', count($tools) > 0);

$names = array_column($tools, 'name');
check('tool names are unique', count($names), count(array_unique($names)));

foreach ($tools as $tool) {
    $n = $tool['name'];
    checkTrue("\"$n\" is named in snake_case", (bool) preg_match('/^[a-z][a-z0-9_]*$/', $n));
    checkTrue("\"$n\" has an input schema of type object", ($tool['inputSchema']['type'] ?? null) === 'object');
    // additionalProperties:false means a hallucinated argument is rejected
    // rather than silently ignored.
    check("\"$n\" rejects unknown arguments", $tool['inputSchema']['additionalProperties'] ?? null, false);

    // A description is the entire basis on which a model decides to call a
    // tool. A short one is a tool that gets called at the wrong times.
    $description = $tool['description'] ?? '';
    checkTrue("\"$n\" has a substantial description", strlen($description) > 60);
    // Prescriptive descriptions say WHEN to call, not just what the tool does.
    checkTrue("\"$n\" says when to call it",
        stripos($description, 'call this') !== false
        || stripos($description, 'call it') !== false
        || stripos($description, 'use it') !== false
        || stripos($description, 'call after') !== false);

    foreach ($tool['inputSchema']['required'] ?? [] as $required) {
        checkTrue("\"$n\" declares its required argument \"$required\"",
            isset($tool['inputSchema']['properties'][$required]));
    }
    foreach ($tool['inputSchema']['properties'] ?? [] as $arg => $spec) {
        checkTrue("\"$n.$arg\" is described", !empty($spec['description']));
        checkTrue("\"$n.$arg\" is typed", !empty($spec['type']));
    }
}

checkThrows('an unknown tool throws', fn() => mcpCallTool('no_such_tool', []), 'McpToolError');

// ─── resources ───────────────────────────────────────────────────────────────

$resources = mcpResourceDefinitions();
checkTrue('resources are defined', count($resources) > 0);

foreach ($resources as $resource) {
    $uri = $resource['uri'];
    checkTrue("\"$uri\" uses the micasa scheme", str_starts_with($uri, 'micasa://'));
    checkTrue("\"$uri\" is named", !empty($resource['name']));
    checkTrue("\"$uri\" is described", !empty($resource['description']));

    [$mime, $text] = mcpReadResource($uri);
    checkTrue("\"$uri\" declares a mime type", !empty($mime));
    checkTrue("\"$uri\" returns content", strlen($text) > 0);
    // Every resource here is JSON of some flavour; unparseable content would be
    // useless to a client.
    checkTrue("\"$uri\" returns parseable JSON", json_decode($text) !== null);
}

checkThrows('an unknown resource throws', fn() => mcpReadResource('micasa://nope'), 'McpToolError');

// The schema resources must be the real files — a client reads these as the
// contract for everything else the server returns.
[, $catalogSchema] = mcpReadResource('micasa://schema/catalog');
check('the catalog schema resource is the real schema',
    json_decode($catalogSchema, true)['$id'] ?? null,
    'https://www.micasa.rentals/schema/rental-catalog.schema.json');

// ─── tool behaviour (reads the catalog; may refresh the availability cache) ───

$units = rentalUnits();
if (!$units) {
    echo "     note: no units loaded, skipping the catalog-backed checks\n";
    testReport('mcp tools');
}

$unitId = $units[0]['id'];

// Errors name the valid options, so a model can correct itself in one turn
// rather than guessing repeatedly.
checkThrows('an unknown unit throws', fn() => mcpCallTool('get_unit', ['unit' => 'nope']), 'McpToolError');
try {
    mcpCallTool('get_unit', ['unit' => 'nope']);
} catch (McpToolError $e) {
    checkContains('the unknown-unit error lists valid ids', $e->getMessage(), $unitId);
}
try {
    mcpCallTool('get_property', ['property' => 'nope']);
} catch (McpToolError $e) {
    checkContains('the unknown-property error lists valid ids', $e->getMessage(), 'Known:');
}

$result = mcpCallTool('get_unit', ['unit' => $unitId]);
check('get_unit returns the unit asked for', $result['id'], $unitId);
checkTrue('get_unit includes property context', isset($result['property']));
checkTrue('get_unit includes contact details', isset($result['contact']));
checkTrue('get_unit includes resolved fees', isset($result['fees']['securityDeposit']));

// A unit is reachable by slug as well as id, because that is what a model will
// have if it read a URL.
check('get_unit accepts a slug', mcpCallTool('get_unit', ['unit' => $units[0]['slug']])['id'], $unitId);

$search = mcpCallTool('search_units', []);
check('an unfiltered search returns everything', $search['totalMatch'], count($units));
checkFalse('an unfiltered search is not truncated', $search['truncated']);
checkTrue('search reports availability provenance', isset($search['availability']['refreshedAt']));

$limited = mcpCallTool('search_units', ['limit' => 2]);
check('the limit is applied', count($limited['units']), 2);
checkTrue('truncation is reported', $limited['truncated']);
check('the full match count survives truncation', $limited['totalMatch'], count($units));

// Sorted cheapest first, so "what is your cheapest unit" is answerable from the
// first element without the model re-sorting.
$rents = array_column(array_column($search['units'], 'rent'), 'amount');
$sorted = $rents;
sort($sorted);
check('results are cheapest first', $rents, $sorted);

$cheap = mcpCallTool('search_units', ['maxRent' => 1600]);
foreach ($cheap['units'] as $u) {
    checkTrue("\"{$u['id']}\" respects maxRent", $u['rent']['amount'] <= 1600);
}
$threeBed = mcpCallTool('search_units', ['bedrooms' => 3]);
foreach ($threeBed['units'] as $u) {
    check("\"{$u['id']}\" respects the bedroom filter", $u['bedrooms'], 3);
}
check('an impossible filter returns nothing', mcpCallTool('search_units', ['maxRent' => 1])['totalMatch'], 0);

$costs = mcpCallTool('get_move_in_costs', ['unit' => $unitId, 'adults' => 2]);
check('move-in costs echo the applicant count', $costs['moveInCost']['adults'], 2);
checkTrue('move-in costs include the fee table', isset($costs['fees']['applicationFee']));
checkTrue('move-in costs include contact details for undisclosed figures', isset($costs['contact']));

// An unquotable total must stay null with the gaps named — never a partial sum.
$m = $costs['moveInCost'];
if (!$m['complete']) {
    check('an incomplete quote has no total', $m['total'], null);
    checkTrue('...and names what is missing', count($m['undisclosed']) > 0);
} else {
    check('a complete quote sums its own line items', $m['total'], array_sum(array_column($m['dueAtMoveIn'], 'amount')));
    check('...with nothing listed as missing', $m['undisclosed'], []);
    // Priced per adult, so a two-applicant quote is twice the per-adult rate.
    $app = $costs['fees']['applicationFee'];
    if ($app['basis'] === 'per_adult' && $app['disclosed']) {
        check('the application fee is priced for both applicants', $app['amount'], $app['perAdult'] * 2);
    }
}

$properties = mcpCallTool('list_properties', []);
checkTrue('list_properties returns properties', $properties['count'] > 0);
checkFalse('summaries omit full unit records by default', isset($properties['properties'][0]['units']));
checkTrue('summaries list unit ids', isset($properties['properties'][0]['unitIds']));
checkTrue('full units are available on request', isset(mcpCallTool('list_properties', ['includeUnits' => true])['properties'][0]['units']));

$contact = mcpCallTool('get_contact_info', []);
checkTrue('contact info has a phone number', !empty($contact['phone']));
checkTrue('contact info has an email address', !empty($contact['email']));

testReport('mcp tools');
