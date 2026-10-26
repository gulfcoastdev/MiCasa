<?php
// Tests for the WebMCP browser tool layer.
//
//   php tests/webmcp-test.php
//
// No browser here, so this asserts the two things that rot silently:
//
//   1. Every endpoint a tool calls actually exists in the API registry. A tool
//      pointing at a renamed path fails only in someone's browser, where nobody
//      is watching a console.
//   2. The tool descriptors satisfy the spec's constraints — name charset and
//      length, non-empty description, an inputSchema object. A browser rejects a
//      malformed tool at registerTool() and the page silently exposes fewer
//      tools than it thinks.
//
// The behaviour of execute() needs a real WebMCP browser and is not covered here.
// It WAS exercised by hand against Chrome 152 on 2026-08-27 — all ten tools
// registered and returned real payloads. If you automate that later, note the
// trap: Chrome's executeTool() takes a JSON STRING, not the object the IDL
// promises, and both arguments are required:
//
//   await ctx.executeTool(tool, {})                   // "Failed to parse input arguments"
//   await ctx.executeTool(tool, JSON.stringify(args)) // works
//
// The error names the input arguments, which points at inputSchema and is
// misleading — a schemaless tool fails identically. See docs/WEBMCP.md.

require_once __DIR__ . '/harness.php';
require_once __DIR__ . '/../lib/api.php';

$root = dirname(__DIR__);
$js   = (string) file_get_contents("$root/assets/scripts/webmcp.js");

checkTrue('the tool script exists', $js !== '');

// ─── Spec surface ────────────────────────────────────────────────────────────
//
// The spec puts this on document.modelContext; Chrome shipped navigator first
// and deprecated it in 150 while the origin trial still serves it. Both must be
// probed or the tools are invisible in one of the two.
checkContains('binds the spec surface', $js, 'document.modelContext');
checkContains('...and the deprecated Chrome one', $js, 'navigator.modelContext');
checkContains('...feature-detecting rather than assuming', $js, 'typeof document');
checkContains('a browser without WebMCP is a no-op', $js, "registerTool !== 'function'");

// ─── Tool descriptors ────────────────────────────────────────────────────────

preg_match_all("/name:\s*'([^']+)'/", $js, $m);
$names = $m[1];
checkTrue('tools are declared', count($names) >= 8);

foreach ($names as $name) {
    // Spec: 1–128 chars, alphanumeric plus _ - . only.
    checkTrue("\"$name\" is a legal tool name",
        (bool) preg_match('/^[A-Za-z0-9_.-]{1,128}$/', $name));
}
check('tool names are unique', count(array_unique($names)), count($names));

// Every tool needs a description, an inputSchema and an execute; a descriptor
// missing any of them is rejected by the browser at registration.
//
// Checked per tool rather than by counting keys across the file: `description:`
// also appears inside inputSchema properties, so a global count compares two
// different things and passes for the wrong reason.
$chunks = preg_split("/\n    \{\n      name: '/", $js);
array_shift($chunks);                       // preamble before the first tool
check('every tool was parsed', count($chunks), count($names));

foreach ($chunks as $i => $chunk) {
    $name = $names[$i];
    checkContains("\"$name\" has a description", $chunk, 'description:');
    checkContains("\"$name\" has an inputSchema", $chunk, 'inputSchema:');
    checkContains("\"$name\" has an execute", $chunk, 'execute:');
    checkContains("\"$name\" declares annotations", $chunk, 'annotations:');
}

// ─── Endpoints the tools call must exist ─────────────────────────────────────

preg_match_all("/call\('(\/[^']+)'/", $js, $calls);
$paths = array_values(array_unique($calls[1]));
checkTrue('tools call the REST API', $paths !== []);

$known = array_map(
    fn(array $e) => substr($e['path'], strlen(API_BASE_PATH)),
    apiEndpoints()
);
foreach ($paths as $path) {
    checkTrue("\"$path\" is a registered API endpoint", in_array($path, $known, true));
}

// The base must be the versioned prefix, or every call 404s.
checkContains('the API base is versioned', $js, "var API = '" . API_BASE_PATH . "'");

// ─── The two answers that must never be wrong ────────────────────────────────
//
// Same rules the REST API and MCP server carry. An agent reading only the tool
// description still has to get these right, so the warnings live in the text.
checkContains('the availability tool warns that unknown is not booked',
    $js, 'never report it as unavailable');
checkContains('the cost tool warns against rendering an undisclosed fee as $0',
    $js, 'never as $0');
checkContains('...and against presenting a partial sum as a quote',
    $js, 'partial sum reads as a complete quote');

// ─── Read-only vs. acting ────────────────────────────────────────────────────
//
// navigate_to_unit moves the visitor. Marking it readOnlyHint would let an agent
// call it without asking, and the page would change under someone mid-sentence.
checkContains('a tool that navigates is declared not read-only', $js, 'readOnlyHint: false');
checkContains('...and says so in its description', $js, 'CHANGES WHAT THE VISITOR SEES');
checkTrue('the read-only tools outnumber the acting one',
    substr_count($js, 'annotations: READ_ONLY') >= 8);

// ─── Page context is stamped server-side ─────────────────────────────────────

$component = (string) file_get_contents("$root/components/webmcp.php");
checkContains('the component stamps page context', $component, 'MiCasaPageContext');
checkContains('...and is cache-busted', $component, 'assetv(');
checkContains('...and deferred so it never blocks rendering', $component, 'defer');

// Every page that includes it must be a real file, and the unit page must pass
// the unit — otherwise "this unit" resolves to nothing.
$unitPage = (string) file_get_contents("$root/unit.php");
checkContains('the unit page publishes tools', $unitPage, "components/webmcp.php");
checkContains('...stamped with the unit on screen', $unitPage, '$webmcpUnitId');

$listing = (string) file_get_contents("$root/listing.php");
checkContains('the property page publishes tools', $listing, "components/webmcp.php");
checkContains('...stamped with the property', $listing, '$webmcpPropertyId');

// ─── Origin trial token ──────────────────────────────────────────────────────
//
// Without a valid token the feature is off for every ordinary visitor, and the
// only person who sees the tools is someone who set a chrome://flags switch by
// hand. A token that has expired, or that covers the wrong origin, fails exactly
// that way — silently, on the live site, with nothing in the console.

ob_start();
require_once __DIR__ . '/../components/origin-trial.php';
$originTrialMarkup = (string) ob_get_clean();

checkTrue('a token is configured', ORIGIN_TRIAL_TOKENS !== []);

foreach (ORIGIN_TRIAL_TOKENS as $token => $note) {
    // The token is base64: a version byte, a 64-byte signature, a 4-byte
    // big-endian payload length, then the JSON payload.
    $raw = base64_decode($token, true);
    checkTrue("the token decodes ($note)", $raw !== false && strlen($raw) > 69);

    $length  = unpack('N', substr($raw, 65, 4))[1];
    $payload = json_decode(substr($raw, 69, $length), true);
    checkTrue("...and carries a JSON payload", is_array($payload));

    check("...for the right feature", $payload['feature'] ?? null, 'WebMCP');

    // The canonical URLs are all www, but apex and www BOTH serve with no
    // redirect. A token without isSubdomain misses every page real traffic
    // lands on — which is how this was first registered.
    checkTrue("...covering subdomains, so www is included",
        ($payload['isSubdomain'] ?? false) === true);

    checkTrue("...matching this site's origin",
        str_starts_with((string) ($payload['origin'] ?? ''), 'https://micasa.rentals'));

    // Fails two weeks ahead, so a dead trial surfaces in CI rather than by someone
    // noticing the tools stopped appearing.
    $expiry = (int) ($payload['expiry'] ?? 0);
    checkTrue("...and does not expire within 14 days (expires " . date('Y-m-d', $expiry) . ")",
        $expiry > time() + 14 * 86400);
}

// Every page that publishes tools must also carry the token, or the tools are
// registered into a browser that has the feature switched off.
foreach (['index.php', 'unit.php', 'listing.php', 'palmera.php', 'about.php',
          'api.php', 'corporate-housing.php', 'monthly-rentals-pensacola.php'] as $page) {
    $src = (string) file_get_contents("$root/$page");
    checkContains("$page includes the origin trial token", $src, 'components/origin-trial.php');
}

// http-equiv, not httpEquiv: the camelCase form is JSX and HTML ignores it,
// which would leave the meta tag inert and the trial silently off.
// Asserted against the RENDERED markup, not the source: the source contains
// prose about the attribute, and matching that would pass for the wrong reason.
checkContains('the meta uses http-equiv', $originTrialMarkup, 'http-equiv="origin-trial"');
checkFalse('...not the inert JSX spelling',
    str_contains($originTrialMarkup, 'httpEquiv'));
checkContains('...and carries the token', $originTrialMarkup, array_key_first(ORIGIN_TRIAL_TOKENS));

testReport('webmcp');
