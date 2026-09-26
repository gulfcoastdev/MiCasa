<?php
// Tests for the readable property and unit URLs.
//
//   php tests/seo-routes-test.php
//
// These URLs are what the site is indexed under, so the things that must hold
// are the ones a search engine acts on:
//
//   - exactly ONE address renders each page; every other form 301s to it,
//   - the ad landing pages RENDER rather than redirecting, because bouncing paid
//     traffic off the page it just paid for is worse than a duplicate,
//   - the rewrite table Apache reads matches the one PHP believes in,
//   - nothing on a unit page uses a bare-relative path, because a unit URL sits
//     a directory deep and those resolve one level too low.
//
// Redirects need a real request: seoRedirect() calls exit(), so an in-process
// include cannot observe the status. php-cgi gives the status line and headers.

require_once __DIR__ . '/harness.php';
require_once __DIR__ . '/../lib/seo-route.php';
require_once __DIR__ . '/../lib/ad-route.php';   // adRoutes(), for the collision check

$root = dirname(__DIR__);

function cgiOk(): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    exec('command -v php-cgi 2>/dev/null', $out, $status);
    return $ok = ($status === 0 && !empty($out));
}

// Drive one page file the way a web server would.
function pageRequest(string $file, string $query = ''): array {
    $root = dirname(__DIR__);
    $vars = [
        'REDIRECT_STATUS' => '1',
        'REQUEST_METHOD'  => 'GET',
        'QUERY_STRING'    => $query,
        'SCRIPT_FILENAME' => "$root/$file",
    ];
    $prefix = '';
    foreach ($vars as $k => $v) $prefix .= $k . '=' . escapeshellarg((string) $v) . ' ';

    $raw   = (string) shell_exec($prefix . 'php-cgi 2>&1');
    $split = preg_split("/\r?\n\r?\n/", $raw, 2);
    $head  = $split[0] ?? '';

    $status = 200;
    $headers = [];
    foreach (preg_split("/\r?\n/", $head) as $line) {
        if (preg_match('/^Status:\s*(\d+)/i', $line, $m)) { $status = (int) $m[1]; continue; }
        if (str_contains($line, ':')) {
            [$name, $value] = explode(':', $line, 2);
            $headers[strtolower(trim($name))] = trim($value);
        }
    }
    return ['status' => $status, 'headers' => $headers, 'body' => $split[1] ?? ''];
}

// ─── Every unit and property has a readable URL ──────────────────────────────

$store = getPropertyStore()['properties'];
$slugs = [];

foreach ($store as $property) {
    checkTrue("property \"{$property['id']}\" has a urlSlug", !empty($property['urlSlug']));
    $slugs[] = $property['urlSlug'];

    $seen = [];
    foreach ($property['units'] as $unit) {
        checkTrue("unit \"{$unit['id']}\" has a urlSlug", !empty($unit['urlSlug']));
        checkTrue("unit \"{$unit['id']}\" has a joined urlPath", !empty($unit['urlPath']));
        check("...nested under its property", explode('/', (string) $unit['urlPath'])[0], $property['urlSlug']);
        // Two units sharing a slug inside one property would make one unreachable.
        checkFalse("unit slug \"{$unit['urlSlug']}\" is unique in its property",
            in_array($unit['urlSlug'], $seen, true));
        $seen[] = $unit['urlSlug'];

        // A URL segment that needs escaping is not a readable URL.
        checkTrue("unit slug \"{$unit['urlSlug']}\" is URL-safe",
            (bool) preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', (string) $unit['urlSlug']));
    }
}
check('property slugs are unique', count(array_unique($slugs)), count($slugs));

// A property slug must not collide with an existing page or ad route, or the
// rewrite would shadow a real file (or never fire).
foreach ($slugs as $slug) {
    checkFalse("\"$slug\" does not collide with a real file", file_exists("$root/$slug.php"));
    checkFalse("\"$slug\" does not collide with an ad route", array_key_exists($slug, adRoutes()));
}

// ─── Resolution is exact, not fuzzy ──────────────────────────────────────────

$first = $store[0];
$unit  = $first['units'][0];

check('a unit path resolves to its unit', seoUnitIdForPath($unit['urlPath']), $unit['id']);
check('a property path resolves to its property', seoPropertyIdForPath($first['urlSlug']), $first['id']);
check('an unknown unit path resolves to nothing', seoUnitIdForPath('nope/nope'), null);
// The unit slug must not resolve under a DIFFERENT property, or two addresses
// would serve the same page.
check('a unit slug does not resolve under another property',
    seoUnitIdForPath($store[1]['urlSlug'] . '/' . $unit['urlSlug']), null);

// ─── The rewrite table agrees with the data ──────────────────────────────────

// Whitespace-collapsed: the rules are column-aligned, so the gap between the
// pattern and the target varies with the slug's length.
$htaccess = (string) preg_replace('/[ \t]+/', ' ', (string) file_get_contents("$root/.htaccess"));
foreach (seoPropertyRoutes() as $slug => $propertyId) {
    checkContains("`.htaccess` routes the \"$slug\" property page", $htaccess,
        "RewriteRule ^$slug/?$ listing.php?path=$slug");
    checkContains("`.htaccess` routes \"$slug\" unit pages", $htaccess,
        "RewriteRule ^$slug/([a-z0-9-]+)/?$ unit.php?path=$slug/\$1");
}
$router = (string) file_get_contents("$root/bin/router.php");
checkContains('the dev-server router resolves property paths', $router, 'seoPropertyIdForPath');
checkContains('the dev-server router resolves unit paths', $router, 'seoUnitIdForPath');

// ─── HTTP behaviour ──────────────────────────────────────────────────────────

if (!cgiOk()) {
    echo "FAIL seo-routes — php-cgi not found, so no redirect was actually exercised\n";
    exit(1);
}

// The readable URLs render, and declare themselves canonical.
$unitPage = pageRequest('unit.php', 'path=' . $unit['urlPath']);
check('a readable unit URL renders', $unitPage['status'], 200);
checkContains('...declaring itself canonical', $unitPage['body'],
    '<link rel="canonical" href="' . SITE_BASE_URL . '/' . $unit['urlPath'] . '">');

$propPage = pageRequest('listing.php', 'path=' . $first['urlSlug']);
check('a readable property URL renders', $propPage['status'], 200);
checkContains('...declaring itself canonical', $propPage['body'],
    '<link rel="canonical" href="' . SITE_BASE_URL . '/' . $first['urlSlug'] . '">');
// property-detail.js reads this; on a readable URL there is no ?slug= to fall
// back to, and an empty value rendered "No property specified".
checkFalse('...and stamps a non-empty slug for the client renderer',
    str_contains($propPage['body'], 'data-slug=""'));

// The legacy URLs 301 — permanently, so the ranking transfers.
$legacyUnit = pageRequest('unit.php', 'unit=' . rawurlencode($unit['id']));
check('the legacy unit URL redirects', $legacyUnit['status'], 301);
check('...to the readable one',
    $legacyUnit['headers']['location'] ?? null, SITE_BASE_URL . '/' . $unit['urlPath']);

$legacyProp = pageRequest('listing.php', 'slug=' . rawurlencode($first['slug']));
check('the legacy property URL redirects', $legacyProp['status'], 301);
check('...to the readable one',
    $legacyProp['headers']['location'] ?? null, SITE_BASE_URL . '/' . $first['urlSlug']);

// The oldest shape must reach the canonical URL in ONE hop, not via listing.php.
$oldest = pageRequest('property.php', 'slug=' . rawurlencode($first['id']));
check('property.php redirects', $oldest['status'], 301);
check('...straight to the canonical URL, no chain',
    $oldest['headers']['location'] ?? null, SITE_BASE_URL . '/' . $first['urlSlug']);

// A property with a bespoke landing page keeps it as canonical.
$palmera = pageRequest('listing.php', 'path=downtown-palmera-pensacola');
check('a property with its own page redirects there', $palmera['status'], 301);
check('...to that page', $palmera['headers']['location'] ?? null, SITE_BASE_URL . '/palmera.php');

// An unknown readable URL is a real 404, not a soft one.
check('an unknown unit path 404s', pageRequest('unit.php', 'path=nope/nope')['status'], 404);

// ─── Paid landing pages must not redirect ────────────────────────────────────

foreach (['one-bedroom.php', 'two-bedroom.php', 'downtown-3-bedroom.php'] as $adPage) {
    $res = pageRequest($adPage);
    check("$adPage renders in place", $res['status'], 200);
    checkFalse("$adPage does not bounce paid traffic", isset($res['headers']['location']));
    checkFalse("$adPage is not the not-found page", str_contains($res['body'], 'Property not found'));
}

// ─── Nothing on a unit page uses a bare-relative path ────────────────────────
//
// A unit URL is one directory deep, so "assets/x.css" resolves inside the
// property folder and 404s — the page renders unstyled with every photo broken.
preg_match_all('/(?:href|src|data-full)="([^"]+)"/', $unitPage['body'], $m);
$relative = array_values(array_filter($m[1], function (string $u): bool {
    if ($u === '') return false;                                  // JS fills the logo in
    return !preg_match('#^(https?:)?//#', $u)                     // absolute / protocol-relative
        && !str_starts_with($u, '/')                              // root-relative
        && !str_starts_with($u, '#')
        && !preg_match('/^(mailto|tel|data|javascript):/', $u);
}));
check('no bare-relative paths on a unit page', $relative, []);

// And nothing may emit "//path", which a browser reads as a host, not a path.
preg_match_all('#(?:href|src)="//(?!/)([^"]*)"#', $unitPage['body'], $proto);
$badHost = array_values(array_filter($proto[1], fn($u) => !str_contains(explode('/', $u)[0], '.')));
check('no path is emitted as protocol-relative', $badHost, []);

// ─── No rendered page links to a URL that redirects ──────────────────────────
//
// Every internal link should hit the canonical URL directly. A link to a 301 is
// a wasted hop for a crawler and a slower click for a visitor, and it is the
// easy thing to miss: the helpers fall back to the legacy form silently, which
// is exactly how corporate-housing.php ended up emitting twelve of them.

$pages = [
    ['index.php', ''],
    ['corporate-housing.php', ''],
    ['about.php', ''],
    ['monthly-rentals-pensacola.php', ''],
    ['palmera.php', ''],
    ['one-bedroom.php', ''],
    ['listing.php', 'path=' . $first['urlSlug']],
    ['unit.php', 'path=' . $unit['urlPath']],
];

foreach ($pages as [$file, $query]) {
    $body = pageRequest($file, $query)['body'];
    preg_match_all('/href="([^"]*(?:listing\.php\?slug=|unit\.php\?unit=|property\.php\?)[^"]*)"/', $body, $found);
    check("$file links to no redirecting URL", $found[1], []);
}

// ─── One canonical host ──────────────────────────────────────────────────────
//
// http:// and the bare domain must 301 to https://www., and that rule must run
// before the real-file short-circuit, or every .php page would skip it.

$htaccess = (string) file_get_contents(__DIR__ . '/../.htaccess');
checkContains('.htaccess redirects to the canonical host', $htaccess,
    'RewriteRule ^ https://www.micasa.rentals%{REQUEST_URI} [R=301,L]');
checkContains('the host redirect is scoped to micasa.rentals', $htaccess,
    'RewriteCond %{HTTP_HOST} (^|\.)micasa\.rentals$ [NC]');
checkTrue('the host redirect runs before the real-file rule',
    strpos($htaccess, 'https://www.micasa.rentals%{REQUEST_URI}') < strpos($htaccess, 'REQUEST_FILENAME} -f'));

testReport('seo-routes');
