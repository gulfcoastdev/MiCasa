<?php
// Tests for the public REST API.
//
//   php tests/api-test.php
//
// This API is the surface other people build against, so the contract it has to
// keep is stricter than the site's: the envelope shape, the status codes, the
// error codes, and — above all — the two places where a wrong answer is worse
// than no answer. An undisclosed fee must never surface as $0, and an
// unavailable calendar must never surface as "booked".
//
// Each endpoint runs in its OWN PROCESS. apiSend() calls exit() by design, so
// including the files here would end the suite on the first assertion. php-cgi
// gives us the real request path including status line and headers, which is the
// only way to test the 304, 405 and CORS behaviour at all.

require_once __DIR__ . '/harness.php';
require_once __DIR__ . '/../lib/api.php';

$root = dirname(__DIR__);

// ─── Request driver ───────────────────────────────────────────────────────────

// Whether php-cgi is usable. Without it the HTTP-level checks cannot run, and a
// silently-skipped suite is how a broken endpoint stays green, so this is
// reported loudly at the end rather than passed over.
function cgiAvailable(): bool {
    static $available = null;
    if ($available !== null) return $available;

    exec('command -v php-cgi 2>/dev/null', $out, $status);
    return $available = ($status === 0 && !empty($out));
}

// Drive one endpoint file the way a web server would. Returns
// ['status' => int, 'headers' => [lowercase name => value], 'json' => array|null].
function apiRequest(string $file, string $query = '', string $method = 'GET', array $env = []): array {
    $root = dirname(__DIR__);

    $vars = [
        'REDIRECT_STATUS' => '1',
        'REQUEST_METHOD'  => $method,
        'QUERY_STRING'    => $query,
        'SCRIPT_FILENAME' => "$root/api/$file",
    ] + $env;

    $prefix = '';
    foreach ($vars as $name => $value) $prefix .= $name . '=' . escapeshellarg((string) $value) . ' ';

    $raw = (string) shell_exec($prefix . 'php-cgi 2>&1');

    // php-cgi emits headers, a blank line, then the body. It omits the Status
    // header entirely on a 200, which is why that is the default here.
    $split = preg_split("/\r?\n\r?\n/", $raw, 2);
    $head  = $split[0] ?? '';
    $body  = $split[1] ?? '';

    $headers = [];
    $status  = 200;
    foreach (preg_split("/\r?\n/", $head) as $line) {
        if (!str_contains($line, ':')) continue;
        [$name, $value] = explode(':', $line, 2);
        $name  = strtolower(trim($name));
        $value = trim($value);
        if ($name === 'status') {
            $status = (int) $value;
        } else {
            $headers[$name] = $value;
        }
    }

    return [
        'status'  => $status,
        'headers' => $headers,
        'body'    => $body,
        'json'    => json_decode($body, true),
    ];
}

// ─── The registry is internally consistent ───────────────────────────────────
// These run with no server and are the checks that catch a half-added endpoint.

$endpoints = apiEndpoints();
checkTrue('the registry is not empty', $endpoints !== []);

foreach ($endpoints as $key => $endpoint) {
    checkTrue("\"$key\" names a file that exists", is_file("$root/{$endpoint['file']}"));
    checkTrue("\"$key\" has a versioned path", str_starts_with($endpoint['path'], API_BASE_PATH));
    checkTrue("\"$key\" has a summary", !empty($endpoint['summary']));

    // A parameter documented as required but never enforced is worse than an
    // undocumented one: a caller trusts it and gets a silent wrong answer.
    foreach ($endpoint['required'] ?? [] as $required) {
        checkTrue("\"$key\" documents its required param \"$required\"",
            isset($endpoint['params'][$required]));
    }
    foreach ($endpoint['params'] as $name => $spec) {
        check("\"$key.$name\" is [type, description, example]", count($spec), 3);
    }
}

// ─── The route table agrees everywhere it is declared ────────────────────────
//
// apiRoutes() is the table; Apache cannot read PHP, so .htaccess restates it and
// bin/router.php reads it. If they disagree, a documented URL works locally and
// 404s in production — the failure that is invisible until someone else hits it.

$htaccess = (string) file_get_contents("$root/.htaccess");

// Read the rules out of .htaccess and turn each match pattern back into the
// plain path it matches, so the comparison is path-to-path rather than a regex
// matched against a regex. Rewrite patterns are themselves regular expressions:
// they escape the dot in openapi.json and end in an optional "/?", neither of
// which is part of the route.
$fromHtaccess = [];
preg_match_all('/^\s*RewriteRule\s+\^(\S+?)\$\s+(\S+\.php)/m', $htaccess, $rules, PREG_SET_ORDER);
foreach ($rules as [, $pattern, $target]) {
    $path = preg_replace('#\(\?:\/\?\)\?$|/\?$#', '', $pattern);  // drop a trailing optional slash
    $path = str_replace('\.', '.', $path);                        // unescape the dot
    $fromHtaccess[$path] = $target;
}

foreach (apiRoutes() as $path => $target) {
    checkTrue("route \"/$path\" points at a real file", is_file("$root/$target"));
    check(".htaccess maps \"/$path\"", $fromHtaccess[$path] ?? null, $target);
}

$router = (string) file_get_contents("$root/bin/router.php");
checkContains('the dev-server router reads the API route table', $router, 'apiRoutes()');

// ─── The endpoints themselves ────────────────────────────────────────────────

if (!cgiAvailable()) {
    echo "FAIL api — php-cgi not found, so no endpoint was actually exercised\n";
    echo "       install it (brew install php) or run the suite where it exists\n";
    exit(1);
}

$unitId = rentalUnits()[0]['id'];

// Every endpoint answers, with the envelope it promises.
$smoke = [
    'index.php'         => '',
    'properties.php'    => '',
    'units.php'         => 'limit=3',
    'pricing.php'       => '',
    'move-in-costs.php' => "unit=$unitId",
    'availability.php'  => '',
    'move-in-ready.php' => '',
    'catalog.php'       => '',
    'contact.php'       => '',
    'openapi.php'       => '',
];

foreach ($smoke as $file => $query) {
    $response = apiRequest($file, $query);

    check("$file returns 200", $response['status'], 200);
    checkTrue("$file returns parseable JSON", is_array($response['json']));
    checkTrue("$file has a meta block", isset($response['json']['meta']));
    checkTrue("$file has a data block", isset($response['json']['data']));
    check("$file declares the schema version",
        $response['json']['meta']['schemaVersion'] ?? null, RENTAL_SCHEMA_VERSION);

    // Browser clients call this cross-origin; without the header the API is
    // unusable from a page and the failure only shows up in someone's console.
    check("$file allows any origin",
        $response['headers']['access-control-allow-origin'] ?? null, '*');
    checkContains("$file is served as JSON",
        $response['headers']['content-type'] ?? '', 'application/json');
    checkTrue("$file sends an ETag", !empty($response['headers']['etag']));
}

// ─── Conditional requests ────────────────────────────────────────────────────

// The ETag hashes `data` only. If it covered meta.generatedAt it would change on
// every request and no conditional request would ever hit.
$first = apiRequest('contact.php');
$again = apiRequest('contact.php', '', 'GET', ['HTTP_IF_NONE_MATCH' => $first['headers']['etag']]);
check('a matching If-None-Match gets 304', $again['status'], 304);
check('...with no body', trim($again['body']), '');

$stale = apiRequest('contact.php', '', 'GET', ['HTTP_IF_NONE_MATCH' => 'W/"not-the-etag"']);
check('a stale If-None-Match gets 200', $stale['status'], 200);

// ─── Method handling ─────────────────────────────────────────────────────────

$post = apiRequest('units.php', '', 'POST');
check('POST is refused', $post['status'], 405);
check('...with a machine-readable code', $post['json']['error']['code'] ?? null, 'method_not_allowed');
checkContains('...and an Allow header', $post['headers']['allow'] ?? '', 'GET');

$preflight = apiRequest('units.php', '', 'OPTIONS');
check('a CORS preflight gets 204', $preflight['status'], 204);

$head = apiRequest('contact.php', '', 'HEAD');
check('HEAD returns 200', $head['status'], 200);
check('...with no body', trim($head['body']), '');

// ─── Errors are actionable ───────────────────────────────────────────────────

$missing = apiRequest('move-in-costs.php');
check('a missing required param is a 400', $missing['status'], 400);
check('...with the right code', $missing['json']['error']['code'] ?? null, 'missing_parameter');

$unknown = apiRequest('units.php', 'unit=does-not-exist');
check('an unknown unit is a 404', $unknown['status'], 404);
check('...with the right code', $unknown['json']['error']['code'] ?? null, 'unit_not_found');
// A 404 that just says "not found" costs the caller a round trip to the docs.
checkTrue('...and lists the valid ids',
    in_array($unitId, $unknown['json']['error']['knownUnitIds'] ?? [], true));

$badProperty = apiRequest('properties.php', 'property=does-not-exist');
check('an unknown property is a 404', $badProperty['status'], 404);
check('...with the right code', $badProperty['json']['error']['code'] ?? null, 'property_not_found');

foreach ([
    'units.php:bedrooms=abc'                              => 'a non-numeric filter',
    'units.php:availableNow=perhaps'                      => 'a non-boolean filter',
    'units.php:limit=0'                                   => 'an out-of-range limit',
    'availability.php:startDate=2026-02-31'               => 'an impossible date',
    'availability.php:startDate=2026-09-10&endDate=2026-09-01' => 'a reversed date range',
] as $spec => $label) {
    [$file, $query] = explode(':', $spec, 2);
    $response = apiRequest($file, $query);
    check("$label is rejected", $response['status'], 400);
    check("...with the right code", $response['json']['error']['code'] ?? null, 'invalid_parameter');
    // The message must name the parameter and what was wrong with it — a bare
    // "bad request" leaves the caller guessing which of ten filters it was.
    checkTrue("...and explains what was wrong", !empty($response['json']['error']['message']));
}

// An error response must not be cached, or a client keeps replaying a mistake.
$errorResponse = apiRequest('units.php', 'unit=does-not-exist');
checkContains('errors are not cached', $errorResponse['headers']['cache-control'] ?? '', 'no-store');

// ─── Filters actually filter ─────────────────────────────────────────────────

$threeBed = apiRequest('units.php', 'bedrooms=3');
checkTrue('bedrooms= returns only that bedroom count',
    array_reduce($threeBed['json']['data']['units'], fn($ok, $u) => $ok && $u['bedrooms'] === 3, true));

$capped = apiRequest('units.php', 'limit=2');
check('limit= caps the result set', count($capped['json']['data']['units']), 2);
checkTrue('...and says it truncated', $capped['json']['data']['truncated']);

$budget = apiRequest('units.php', 'maxRent=1600');
checkTrue('maxRent= excludes anything dearer',
    array_reduce($budget['json']['data']['units'], fn($ok, $u) => $ok && $u['rent']['amount'] <= 1600, true));

// A named unit is a lookup, so the filters alongside it must be ignored rather
// than combined — otherwise this returns nothing and looks like a 404.
$lookup = apiRequest('units.php', "unit=$unitId&bedrooms=99");
check('a named unit ignores the filters', $lookup['status'], 200);
check('...and returns that unit', $lookup['json']['data']['unit']['id'], $unitId);

// ─── The two answers that must never be wrong ────────────────────────────────

$pricing = apiRequest('pricing.php');
foreach ($pricing['json']['data']['pricing'] as $row) {
    $unit = $row['unitId'];

    foreach (RENTAL_FEE_KEYS as $feeKey) {
        $fee = $row['fees'][$feeKey];
        // The whole point of `disclosed`: an unpublished fee has NO amount.
        // Reporting it as 0 tells a tenant the fee does not exist.
        if (!$fee['disclosed']) {
            check("$unit: undisclosed $feeKey has a null amount", $fee['amount'], null);
        }
    }

    // A total that omits an undisclosed component reads as a complete quote and
    // understates what someone owes.
    $moveIn = $row['moveInCost'];
    if (!$moveIn['complete']) {
        check("$unit: an incomplete move-in cost has no total", $moveIn['total'], null);
        checkTrue("$unit: ...and names what is missing", $moveIn['undisclosed'] !== []);
    } else {
        checkTrue("$unit: a complete move-in cost has a total", is_int($moveIn['total']));
    }
}

// Per-applicant fees must actually respond to the applicant count, or the quote
// for a couple is silently the quote for one person.
$one = apiRequest('move-in-costs.php', "unit=$unitId&adults=1");
$two = apiRequest('move-in-costs.php', "unit=$unitId&adults=2");
check('adults= is echoed back', $two['json']['data']['adults'], 2);
$perAdult = $one['json']['data']['fees']['applicationFee']['perAdult'] ?? null;
if ($perAdult !== null) {
    check('a per-adult fee doubles for two applicants',
        $two['json']['data']['fees']['applicationFee']['amount'],
        $one['json']['data']['fees']['applicationFee']['amount'] * 2);
}

// "No calendar" and "no free days" are different answers and must stay so.
$availability = apiRequest('availability.php');
foreach ($availability['json']['data']['units'] as $row) {
    if (!$row['live']) {
        check("{$row['unitId']}: a unit with no calendar has no source",
            $row['source'], 'none');
    }
}

// ─── Provenance ──────────────────────────────────────────────────────────────

// Without this a consumer cannot tell a fresh answer from an hours-old one, and
// will present a stale calendar as current.
$units = apiRequest('units.php', 'limit=1');
checkTrue('responses report availability freshness',
    isset($units['json']['meta']['availability']['refreshedAt']));
checkTrue('...and whether it is stale',
    is_bool($units['json']['meta']['availability']['stale'] ?? null));

// ─── The iCalendar feed ──────────────────────────────────────────────────────
//
// The one endpoint that does not answer in JSON. What matters at this level is
// that it says it is a calendar, that an importer can parse it, and that its
// errors are still JSON — a text/calendar error body is unreadable to both.

$feed = apiRequest('ical.php', 'property=rebecca-street');
check('the feed returns 200', $feed['status'], 200);
checkContains('...as text/calendar', $feed['headers']['content-type'] ?? '', 'text/calendar');
checkContains('...opening a VCALENDAR', $feed['body'], 'BEGIN:VCALENDAR');
checkContains('...closing it', $feed['body'], 'END:VCALENDAR');
checkTrue('...with CRLF line endings throughout',
    preg_match('/(?<!\r)\n/', $feed['body']) === 0);
// Busy-feed polarity: an event means unavailable. Inverting it would publish our
// vacancies to a channel as blocked dates.
checkTrue('...and any event reads as unavailable',
    !str_contains($feed['body'], 'BEGIN:VEVENT') || str_contains($feed['body'], 'SUMMARY:Not available'));

$feedAgain = apiRequest('ical.php', 'property=rebecca-street');
check('the feed ETag ignores DTSTAMP so caching works',
    $feed['headers']['etag'] ?? 'a', $feedAgain['headers']['etag'] ?? 'b');

$index = apiRequest('ical.php');
check('the feed index returns 200', $index['status'], 200);
checkContains('...as JSON', $index['headers']['content-type'] ?? '', 'application/json');
check('...listing one feed per property',
    $index['json']['data']['count'], count(rentalCatalog()['properties']));

$badFeed = apiRequest('ical.php', 'property=no-such-building');
check('an unknown property is a 404', $badFeed['status'], 404);
// apiBegin() already sent text/calendar by the time this failed; an error body
// that is JSON must say so, or the client parses it as a calendar and sees noise.
checkContains('...answered as JSON, not as a calendar',
    $badFeed['headers']['content-type'] ?? '', 'application/json');
check('...with a machine-readable code', $badFeed['json']['error']['code'], 'property_not_found');
checkTrue('...listing the valid ids', !empty($badFeed['json']['error']['knownPropertyIds']));

$badRange = apiRequest('ical.php', 'property=rebecca-street&startDate=2026-05-01&endDate=2026-04-01');
check('an inverted date range is a 400', $badRange['status'], 400);

// ─── The OpenAPI spec describes the real API ─────────────────────────────────

$spec = apiRequest('openapi.php')['json']['data'];
check('the spec declares OpenAPI 3.1', $spec['openapi'], '3.1.0');

foreach (apiEndpoints() as $key => $endpoint) {
    if ($key === 'openapi') continue;
    checkTrue("the spec documents \"$key\"", isset($spec['paths'][$endpoint['path']]['get']));

    $documented = array_column($spec['paths'][$endpoint['path']]['get']['parameters'], 'name');
    foreach (array_keys($endpoint['params']) as $param) {
        checkTrue("the spec documents \"$key.$param\"", in_array($param, $documented, true));
    }
}

// ─── The documentation page is real ──────────────────────────────────────────

$_GET = [];
$_SERVER['REQUEST_METHOD'] = 'GET';
ob_start();
include "$root/api.php";
$docs = (string) ob_get_clean();

foreach (apiEndpoints() as $key => $endpoint) {
    checkContains("the docs page lists \"$key\"", $docs, $endpoint['path']);
}
// The structured data is what makes the API discoverable by search and by
// assistants; without it this is just a page nobody finds.
checkContains('the docs page declares a WebAPI', $docs, '"@type": "WebAPI"');
checkContains('the docs page declares a Dataset', $docs, '"@type": "Dataset"');
checkContains('the docs page is canonical', $docs, '<link rel="canonical" href="' . SITE_BASE_URL . '/api.php">');

testReport('api');
