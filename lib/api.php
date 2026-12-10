<?php
// The public Mi Casa Rentals REST API — shared plumbing and the endpoint registry.
//
// Every endpoint file under /api is a thin script that parses its own query
// parameters and calls apiSend(). Everything they have in common — the response
// envelope, CORS, conditional caching, error shape, method handling — lives here
// so no two endpoints can disagree about it.
//
// The registry in apiEndpoints() is the single description of the API's surface.
// It is read by:
//   - api/index.php   (the machine-readable discovery document)
//   - api/openapi.php (the OpenAPI 3.1 spec)
//   - api.php         (the human documentation page)
//   - apiRoutes()     (the pretty /api/v1/... URL table, below)
// Adding an endpoint therefore means adding one entry here plus one file; the
// docs, the spec and the routes follow automatically rather than drifting.
//
// The data served is exactly the public marketing data already on the website,
// in llms.txt, and behind the MCP server: properties, units, prices, fees,
// availability. It is read-only — nothing here writes, books, or accepts
// personal details — so the API is unauthenticated, like the rest of the site.

require_once __DIR__ . '/rental-model.php';
require_once __DIR__ . '/rate-limit.php';

// Bumped independently of RENTAL_SCHEMA_VERSION: this versions the HTTP surface
// (paths, envelope, parameter names), not the shape of a rental record.
const API_VERSION = '1';
const API_BASE_PATH = '/api/v1';

// Long enough that a burst of agent traffic is cheap, short enough that a
// same-day availability change is not served stale for hours. The envelope also
// carries availability.refreshedAt, so a consumer can always see the real age of
// the underlying calendar rather than trusting this number.
const API_CACHE_SECONDS = 300;

// ─── Endpoint registry ────────────────────────────────────────────────────────

// Every public endpoint: its pretty path, the real file that answers it, what it
// returns, and its parameters. `params` entries are
// [name => [type, description, example?]] and are rendered into both the OpenAPI
// spec and the documentation page.
function apiEndpoints(): array {
    return [
        'index' => [
            'file'    => 'api/index.php',
            'path'    => '/api/v1',
            'title'   => 'Discovery',
            'summary' => 'Index of every endpoint, with the current schema version and links to the OpenAPI spec, JSON Schema, and MCP server.',
            'params'  => [],
        ],
        'properties' => [
            'file'    => 'api/properties.php',
            'path'    => '/api/v1/properties',
            'title'   => 'Properties',
            'summary' => 'Every building: address, geo coordinates, amenities, utility billing, pet and parking policy, guest reviews, and what each one contains. Pass `property` for a single one, including all of its units.',
            'params'  => [
                'property'     => ['string',  'Property id or slug. Omit to list them all.', 'gadsden-community'],
                'includeUnits' => ['boolean', 'Include full unit records in the list response. Default false (summaries only).', 'true'],
            ],
        ],
        'units' => [
            'file'    => 'api/units.php',
            'path'    => '/api/v1/units',
            'title'   => 'Units & search',
            'summary' => 'The rentable units themselves, filterable by bedrooms, budget, occupancy and move-in date. Each carries live availability, resolved fees, a move-in cost breakdown, photos with alt text, and its canonical page URL. Pass `unit` for one unit with its full property context.',
            'params'  => [
                'unit'              => ['string',  'Unit id or slug. Returns one unit with its property context; ignores every filter below.', 'rebecca-unit-a'],
                'propertyId'        => ['string',  'Restrict to one property, by id or slug.', 'gadsden-community'],
                'bedrooms'          => ['integer', 'Exact bedroom count.', '3'],
                'minBedrooms'       => ['integer', 'At least this many bedrooms.', '2'],
                'bathrooms'         => ['number',  'At least this many bathrooms.', '2'],
                'minRent'           => ['integer', 'Lowest monthly rent in USD.', '1500'],
                'maxRent'           => ['integer', 'Highest monthly rent in USD. Rent excludes fees; whether it excludes utilities varies by property.', '2200'],
                'sleeps'            => ['integer', 'Must sleep at least this many people.', '4'],
                'availableNow'      => ['boolean', 'Only units open today.', 'true'],
                'availableBy'       => ['string',  'Only units open on or before this date (YYYY-MM-DD). Units with unknown availability are excluded rather than assumed open.', '2026-09-01'],
                'petsConsidered'    => ['boolean', 'Only properties that do not rule pets out. Derived from free-text policy, so it is coarse — always read policies.pets for the real terms.', 'true'],
                'utilitiesIncluded' => ['boolean', 'true = utilities already inside the advertised rent.', 'true'],
                'featured'          => ['boolean', 'Only units flagged as featured.', 'true'],
                'limit'             => ['integer', 'Maximum units to return, 1–100. Default 25.', '50'],
            ],
        ],
        'pricing' => [
            'file'    => 'api/pricing.php',
            'path'    => '/api/v1/pricing',
            'title'   => 'Pricing',
            'summary' => 'Every price in one call: monthly rent per unit, what utilities cost on top, the resolved fee set, and the total due at move-in. Includes a portfolio-wide price range. This is the endpoint to poll if all you track is what things cost.',
            'params'  => [
                'unit'   => ['string',  'Restrict to one unit, by id or slug.', 'rebecca-unit-a'],
                'adults' => ['integer', 'Number of adult applicants, for per-applicant fees. Default 1.', '2'],
            ],
        ],
        'move-in-costs' => [
            'file'    => 'api/move-in-costs.php',
            'path'    => '/api/v1/move-in-costs',
            'title'   => 'Move-in costs',
            'summary' => 'Itemized cost to move into one unit, split by when each line is actually due: at move-in, later under the lease, or only if a pet is approved. Undisclosed fees come back with amount null and disclosed false — never as $0.',
            'params'  => [
                'unit'   => ['string',  'Unit id or slug. Required.', 'rebecca-unit-a'],
                'adults' => ['integer', 'Number of adult applicants, for per-applicant fees. Default 1.', '2'],
            ],
            'required' => ['unit'],
        ],
        'availability' => [
            'file'    => 'api/availability.php',
            'path'    => '/api/v1/availability',
            'title'   => 'Availability',
            'summary' => 'Day-by-day calendar for one unit from the live booking system, or a portfolio-wide summary of what is open when no unit is named.',
            'params'  => [
                'unit'      => ['string', 'Unit id or slug. Omit for a summary across every unit.', 'rebecca-unit-a'],
                'startDate' => ['string', 'Window start, YYYY-MM-DD. Defaults to today.', '2026-09-01'],
                'endDate'   => ['string', 'Window end, YYYY-MM-DD. Defaults to one year out.', '2026-12-31'],
            ],
        ],
        'ical' => [
            'file'    => 'api/ical.php',
            'path'    => '/api/v1/calendar.ics',
            'title'   => 'iCalendar feed',
            'summary' => 'Subscribable iCalendar (.ics) availability for one building. A VEVENT means the building is NOT available; a date with no event has at least one unit open. Buildings are pooled — a day is blocked only when every unit in it is booked — so the feed never discloses which unit. Omit `property` for the index of feed URLs.',
            'params'  => [
                'property'  => ['string', 'Property id or slug. Omit for a JSON index of every building feed.', 'rebecca-street'],
                'startDate' => ['string', 'Window start, YYYY-MM-DD. Defaults to today.', '2026-09-01'],
                'endDate'   => ['string', 'Window end, YYYY-MM-DD. Defaults to one year out.', '2026-12-31'],
            ],
            // Only when ?property= is given; the index form is JSON like everything else.
            'produces' => 'text/calendar',
        ],
        'move-in-ready' => [
            'file'    => 'api/move-in-ready.php',
            'path'    => '/api/v1/move-in-ready',
            'title'   => 'Move-in-ready inventory',
            'summary' => 'What every unit comes stocked with beyond the furniture: an equipped kitchen with plates, glasses, cutlery and pans, beds made up with linens and towels, and a starter pack of toiletries and household supplies. Highlights rather than a full inventory — the response says so, and points at a contact for per-unit detail.',
            'params'  => [],
        ],
        'catalog' => [
            'file'    => 'api/catalog.php',
            'path'    => '/api/v1/catalog',
            'title'   => 'Full catalog',
            'summary' => 'The entire canonical catalog in one response — every property, every unit, every price, plus contact details. One request, complete state; use the narrower endpoints if you only need part of it.',
            'params'  => [],
        ],
        'contact' => [
            'file'    => 'api/contact.php',
            'path'    => '/api/v1/contact',
            'title'   => 'Contact',
            'summary' => 'Phone, email, social profiles, and the booking and application links.',
            'params'  => [],
        ],
        'openapi' => [
            'file'    => 'api/openapi.php',
            'path'    => '/api/v1/openapi.json',
            'title'   => 'OpenAPI spec',
            'summary' => 'This API described as OpenAPI 3.1, for generating clients or handing to an agent framework.',
            'params'  => [],
        ],
    ];
}

// Absolute URL for one registered endpoint, by key.
function apiEndpointUrl(string $key): string {
    $endpoints = apiEndpoints();
    return SITE_BASE_URL . ($endpoints[$key]['path'] ?? API_BASE_PATH);
}

// The pretty-URL table: request path (no leading slash) => the file that answers it.
//
// These versioned aliases are the URLs the docs publish, and production serves
// them — .htaccess restates this table for Apache, bin/router.php reads it
// directly for `php -S`, and tests/api-test.php fails if the two disagree. The
// endpoint files are also real files at real paths, so /api/units.php keeps
// working as a fallback.
//
// Building it from apiEndpoints() means a new endpoint gets its pretty URL for
// free in the dev server, and the test then insists .htaccess catches up.
function apiRoutes(): array {
    $routes = [];
    foreach (apiEndpoints() as $endpoint) {
        $routes[ltrim($endpoint['path'], '/')] = $endpoint['file'];
    }
    return $routes;
}

// ─── Request handling ─────────────────────────────────────────────────────────

// Send the CORS and content headers, answer a preflight, and reject any method
// that could imply a write. Call this first in every endpoint file.
//
// Read-only public data with no cookies and no credentials, so any origin may
// read it. Access-Control-Allow-Credentials is deliberately never set — with it,
// a wildcard origin would be both invalid and unsafe.
//
// $contentType is overridable for the one endpoint that does not answer in JSON:
// the iCalendar feed. Everything else here — CORS, the method allowlist, the
// version header — applies to it identically, so it must not fork its own copy.
function apiBegin(string $contentType = 'application/json; charset=utf-8'): void {
    header('Content-Type: ' . $contentType);
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, HEAD, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Accept');
    header('Access-Control-Expose-Headers: ETag, X-Api-Version');
    header('Access-Control-Max-Age: 86400');
    header('X-Content-Type-Options: nosniff');
    header('X-Api-Version: ' . API_VERSION);
    header('Link: <' . SITE_BASE_URL . '/api.php>; rel="describedby"', false);

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
    if (!rateLimitAllow('api')) {
        apiFail(429, 'rate_limited', 'Too many requests. Limit is ' . RATE_LIMIT_PER_MINUTE . ' per minute per IP; retry after the Retry-After header.');
    }
    if ($method !== 'GET' && $method !== 'HEAD') {
        header('Allow: GET, HEAD, OPTIONS');
        apiFail(405, 'method_not_allowed',
            "This API is read-only. Use GET; $method is not accepted.");
    }
}

// ─── Responses ────────────────────────────────────────────────────────────────

// The envelope every endpoint returns.
//
// meta and data are kept apart rather than merged at the top level so a payload
// key can never collide with a metadata key, and so a consumer can hand `data`
// straight to a schema validator.
function apiEnvelope(string $endpoint, array $data, bool $withAvailability = true): array {
    $meta = [
        'api'           => 'micasa-rentals',
        'apiVersion'    => API_VERSION,
        'schemaVersion' => RENTAL_SCHEMA_VERSION,
        'endpoint'      => $endpoint,
        'generatedAt'   => gmdate('c'),
        'site'          => SITE_BASE_URL,
        'documentation' => SITE_BASE_URL . '/api.php',
        'license'       => 'Public listing data, free to use, cache and republish with attribution to Mi Casa Rentals.',
    ];
    // Availability provenance travels with any response whose numbers depend on
    // the booking calendar, so a consumer can always state how current its
    // answer is instead of implying it is live.
    if ($withAvailability) $meta['availability'] = availabilityMeta();

    return ['meta' => $meta, 'data' => $data];
}

// Serialize and send a successful response, then exit.
//
// The ETag is computed over `data` alone, deliberately excluding meta.generatedAt
// — that changes on every request, so hashing the whole body would make every
// ETag unique and conditional requests pointless.
function apiSend(string $endpoint, array $data, bool $withAvailability = true): void {
    $payload = apiEnvelope($endpoint, $data, $withAvailability);
    $etag    = 'W/"' . substr(sha1(apiJson($data)), 0, 27) . '"';

    header('ETag: ' . $etag);
    header('Cache-Control: public, max-age=' . API_CACHE_SECONDS);

    $inm = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
    if ($inm !== '' && $inm === $etag) {
        http_response_code(304);
        exit;
    }

    http_response_code(200);
    // A HEAD request must produce identical headers and no body. Emitting the
    // body and relying on the server to strip it gets Content-Length wrong on
    // some SAPIs, so it is skipped explicitly.
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') echo apiJson($payload);
    exit;
}

// Send an error response and exit. `extra` carries whatever helps the caller fix
// the request — the list of known unit ids, the parameter that was wrong — which
// is the difference between an API an agent can recover from and one it cannot.
function apiFail(int $status, string $code, string $message, array $extra = []): void {
    http_response_code($status);
    header('Cache-Control: no-store');
    // Restated rather than inherited from apiBegin(): the iCalendar endpoint has
    // already set text/calendar, and an error body is JSON whatever the endpoint
    // returns when it succeeds.
    header('Content-Type: application/json; charset=utf-8');

    $payload = apiEnvelope('error', [], false);
    $payload['error'] = ['status' => $status, 'code' => $code, 'message' => $message] + $extra;
    unset($payload['data']);

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') echo apiJson($payload);
    exit;
}

// Pretty-printed by default: this API is read by people in a browser tab at
// least as often as by programs, and gzip makes the extra whitespace free.
// Pass ?pretty=0 for the compact form.
function apiJson($value): string {
    $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
    if (($_GET['pretty'] ?? '1') !== '0') $flags |= JSON_PRETTY_PRINT;
    return (string) json_encode($value, $flags);
}

// ─── Parameter parsing ────────────────────────────────────────────────────────

// A trimmed string parameter, or null when absent/empty.
function apiStringParam(string $name): ?string {
    $value = $_GET[$name] ?? null;
    if (!is_string($value)) return null;
    $value = trim($value);
    return $value === '' ? null : $value;
}

// A required string parameter. Fails the request with the list of valid values
// when it is missing, rather than silently returning everything.
function apiRequiredParam(string $name, array $hint = []): string {
    $value = apiStringParam($name);
    if ($value === null) {
        apiFail(400, 'missing_parameter', "The \"$name\" parameter is required.", $hint);
    }
    return $value;
}

// An integer parameter clamped to a range, failing on anything non-numeric so a
// typo surfaces as an error instead of silently falling back to the default.
function apiIntParam(string $name, int $default, int $min, int $max): int {
    $raw = $_GET[$name] ?? null;
    if ($raw === null || $raw === '') return $default;
    if (!is_scalar($raw) || !is_numeric((string) $raw)) {
        apiFail(400, 'invalid_parameter', "Parameter \"$name\" must be a number, got \"$raw\".");
    }
    $value = (int) $raw;
    if ($value < $min || $value > $max) {
        apiFail(400, 'invalid_parameter', "Parameter \"$name\" must be between $min and $max, got $value.");
    }
    return $value;
}

// A YYYY-MM-DD parameter, validated as a real calendar date. "2026-02-31" parses
// as a date in PHP but is not one, so the round-trip check rejects it.
function apiDateParam(string $name): ?string {
    $value = apiStringParam($name);
    if ($value === null) return null;

    $parsed = DateTime::createFromFormat('Y-m-d', $value);
    if (!$parsed || $parsed->format('Y-m-d') !== $value) {
        apiFail(400, 'invalid_parameter', "Parameter \"$name\" must be a date in YYYY-MM-DD format, got \"$value\".");
    }
    return $value;
}

// The unit search filters, read from the query string into the shape
// searchRentalUnits() expects. Unrecognized query parameters are ignored rather
// than rejected, so adding one later never breaks an existing caller.
function apiUnitFilters(): array {
    $booleans = ['availableNow', 'petsConsidered', 'utilitiesIncluded', 'featured'];
    $numbers  = ['bedrooms', 'minBedrooms', 'bathrooms', 'minRent', 'maxRent', 'sleeps'];

    $filters = [];
    if (($v = apiStringParam('propertyId')) !== null) $filters['propertyId'] = $v;
    if (($v = apiDateParam('availableBy'))  !== null) $filters['availableBy'] = $v;

    foreach ($numbers as $name) {
        $raw = $_GET[$name] ?? null;
        if ($raw === null || $raw === '') continue;
        if (!is_scalar($raw) || !is_numeric((string) $raw)) {
            apiFail(400, 'invalid_parameter', "Parameter \"$name\" must be a number, got \"$raw\".");
        }
        $filters[$name] = $raw + 0;
    }

    foreach ($booleans as $name) {
        $raw = $_GET[$name] ?? null;
        if ($raw === null || $raw === '') continue;
        $bool = filter_var($raw, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
        if ($bool === null) {
            apiFail(400, 'invalid_parameter', "Parameter \"$name\" must be true or false, got \"$raw\".");
        }
        $filters[$name] = $bool;
    }

    return $filters;
}

// ─── Lookups ──────────────────────────────────────────────────────────────────

// Resolve a unit by id or slug, or fail with the full list of valid ids. Handing
// back the known ids turns a 404 into something the caller can act on without a
// second round trip to the docs.
function apiRequireUnit(string $idOrSlug): array {
    $unit = rentalUnitDetail($idOrSlug);
    if ($unit === null) {
        apiFail(404, 'unit_not_found', "No unit with id or slug \"$idOrSlug\".", [
            'knownUnitIds' => array_column(rentalUnits(), 'id'),
        ]);
    }
    return $unit;
}

// Resolve a property by id or slug, or fail with the valid ids and slugs.
function apiRequireProperty(string $idOrSlug): array {
    $property = rentalProperty($idOrSlug);
    if ($property === null) {
        $all = rentalCatalog()['properties'];
        apiFail(404, 'property_not_found', "No property with id or slug \"$idOrSlug\".", [
            'knownPropertyIds'   => array_column($all, 'id'),
            'knownPropertySlugs' => array_column($all, 'slug'),
        ]);
    }
    return $property;
}

// The raw (pre-canonical) property + unit pair, for the one derivation that has
// to be re-run with different inputs: the applicant count on per-adult fees.
function apiRawUnit(string $unitId): array {
    foreach (getPropertyStore()['properties'] as $property) {
        foreach ($property['units'] as $unit) {
            if ($unit['id'] === $unitId) return [$property, $unit];
        }
    }
    apiFail(404, 'unit_not_found', "No unit \"$unitId\".");
}

// ─── Shared projections ───────────────────────────────────────────────────────

// The price-only view of one canonical unit, used by /pricing.
//
// `adults` re-resolves the fees rather than reusing the unit's default set,
// because an application fee charged per applicant is a different number for a
// couple than for one person — and quoting the single-applicant figure to a
// two-adult household understates the real move-in cost.
function apiUnitPricing(array $unit, int $adults): array {
    [$rawProperty, $rawUnit] = apiRawUnit($unit['id']);

    $fees   = unitFees($rawProperty, $rawUnit, $adults);
    $moveIn = unitMoveInCost($rawProperty, $rawUnit, $adults);
    $bundle = utilityBilling($unit['utilityBundle']);

    return [
        'unitId'       => $unit['id'],
        'unitName'     => $unit['name'],
        'propertyId'   => $unit['propertyId'],
        'propertyName' => $unit['propertyName'],
        'url'          => $unit['url'],
        'bedrooms'     => $unit['bedrooms'],
        'bathrooms'    => $unit['bathrooms'],
        'rent'         => $unit['rent'],
        'utilities'    => [
            'includedInRent'  => $unit['utilityBundle']['includedInRent'],
            'monthlyIfNotIncluded' => $unit['utilityBundle']['includedInRent']
                ? null : $unit['utilityBundle']['price'],
            'covers'          => $unit['utilityBundle']['includes'],
            'statement'       => $bundle['short'] ?? null,
        ],
        'fees'         => $fees,
        'moveInCost'   => $moveIn,
        'availability' => $unit['availability'],
    ];
}

// Portfolio-wide price range, so a caller can answer "what does this cost?"
// without reducing every unit itself.
//
// Reports TWO ranges, and deliberately offers no single `min`/`max`.
//
// Rent alone is not comparable across this portfolio: Rebecca Street includes
// utilities in its rent, the other three add $300–400/month on top. A single
// rent-derived range therefore puts an all-in figure at the bottom and a
// utilities-excluded figure at the top, and reads as though the whole portfolio
// spans them — understating the real top of the range by $400/month. That is
// exactly the surprise-at-signing this codebase refuses to create elsewhere
// (see utilityBilling()), so it must not be created here either.
//
// A caller that wants one number should use `allIn`, which is what a tenant
// actually pays each month. `statement` says the whole thing in one sentence.
function apiPriceRange(array $units): array {
    $rents = [];
    $allIn = [];
    $extras = [];

    foreach ($units as $unit) {
        $rent = $unit['rent']['amount'] ?? null;
        if (!is_numeric($rent)) continue;
        $rent = (int) $rent;

        $bundle   = $unit['utilityBundle'] ?? [];
        $included = (bool) ($bundle['includedInRent'] ?? false);
        $extra    = $included ? 0 : (int) ($bundle['price'] ?? 0);

        $rents[] = $rent;
        $allIn[] = $rent + $extra;
        if ($extra > 0) $extras[] = $extra;
    }

    if (!$rents) {
        return [
            'currency' => 'USD', 'period' => 'month', 'unitsPriced' => 0,
            'rent' => ['min' => null, 'max' => null],
            'allIn' => ['min' => null, 'max' => null],
            'utilitiesExcludedFromSomeRents' => false,
            'utilityBundleRange' => ['min' => null, 'max' => null],
            'statement' => null,
        ];
    }

    $money = fn(int $n) => '$' . number_format($n);

    $statement = $extras
        ? sprintf(
            'Advertised rent runs %s–%s per month. Utilities are inside the rent at some properties '
            . 'and cost %s–%s per month at others, so the actual all-in monthly cost is %s–%s.',
            $money(min($rents)), $money(max($rents)),
            $money(min($extras)), $money(max($extras)),
            $money(min($allIn)), $money(max($allIn))
        )
        : sprintf(
            'Rent runs %s–%s per month, with utilities included at every property.',
            $money(min($rents)), $money(max($rents))
        );

    return [
        'currency'    => 'USD',
        'period'      => 'month',
        'unitsPriced' => count($rents),
        // What each listing advertises. Excludes utilities wherever the property
        // does not bundle them, so it is NOT comparable across properties.
        'rent'  => ['min' => min($rents), 'max' => max($rents)],
        // Rent plus the utility bundle wherever it is not already included —
        // the figure a tenant actually pays monthly, comparable across all of them.
        'allIn' => ['min' => min($allIn), 'max' => max($allIn)],
        'utilitiesExcludedFromSomeRents' => $extras !== [],
        'utilityBundleRange' => [
            'min' => $extras ? min($extras) : null,
            'max' => $extras ? max($extras) : null,
        ],
        'statement' => $statement,
    ];
}
