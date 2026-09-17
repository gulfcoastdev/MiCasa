<?php
// Tests for the short Google Ads sitelink routes.
//
//   php tests/ad-routes-test.php
//
// These are paid-traffic landing pages, so a broken one costs money silently:
// the visitor lands on "Property not found" and the click is spent. The checks
// here are the ones that catch that — the slug each route names still exists,
// the page it serves is the right property, and it self-canonicalises to the
// real listing URL rather than competing with it.

require_once __DIR__ . '/harness.php';
require_once __DIR__ . '/../lib/rental-model.php';

$root = __DIR__ . '/..';

// Route file => the property it must land on.
$ROUTES = [
    'one-bedroom.php'        => 'rebecca-street',
    'two-bedroom.php'        => 'yacht-harbor',
    'downtown-3-bedroom.php' => 'gadsden-duplex',
];

// Render a route file the way the web server would.
function renderRoute(string $file): string {
    $_GET = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    ob_start();
    include __DIR__ . '/../' . $file;
    return (string) ob_get_clean();
}

foreach ($ROUTES as $file => $propertyId) {
    checkTrue("$file exists", is_file("$root/$file"));

    $expected = rentalProperty($propertyId);
    checkTrue("\"$propertyId\" is a real property", $expected !== null);
    if (!$expected) continue;

    $html = renderRoute($file);

    // The failure this is really guarding: a renamed slug turning a paid
    // landing page into the not-found page.
    checkFalse("$file does not land on \"Property not found\"", str_contains($html, 'Property not found'));
    checkContains("$file serves the right property", $html, $expected['name']);

    // Search engines must credit the property's canonical URL, not the ad route.
    // The ad page renders in place — bouncing paid traffic off the landing page
    // it just paid for would be far worse than a duplicate — and consolidates
    // its ranking through the canonical tag instead.
    $canonical = propertyCanonicalUrl(getPropertyBySlugPHP($expected['slug']));
    checkContains(
        "$file canonicalises to the property's readable URL",
        $html,
        '<link rel="canonical" href="' . $canonical . '">'
    );
    checkFalse(
        "$file does not redirect away from the ad landing path",
        str_contains($html, 'Location:')
    );

    // The route is only useful if it carries the page's own SEO title, not the
    // generic fallback listing.php uses when it has no slug.
    checkFalse("$file is not the untitled fallback", str_contains($html, '<title>Property Details | Mi Casa Rentals</title>'));

    // Regression: property-detail.js read the slug from window.location, so on
    // these paths — which carry no query string — it found nothing and replaced
    // the whole page with "No property specified". The server states the slug.
    checkContains(
        "$file tells the client renderer which property it is",
        $html,
        'id="property-detail-container" data-slug="' . $expected['slug'] . '"'
    );
}

// The renderer must prefer that attribute over the query string, or the routes
// break again the next time someone touches this.
$detailJs = (string) file_get_contents("$root/assets/scripts/property-detail.js");
checkContains('the renderer reads the server-supplied slug', $detailJs, 'container.dataset.slug');

// ─── the routes are one-liners over the shared helper ────────────────────────

// Duplicating listing.php's setup in each route is how they drift apart.
foreach (array_keys($ROUTES) as $file) {
    $src = (string) file_get_contents("$root/$file");
    checkContains("$file uses the shared helper", $src, 'adRouteToProperty(');
    checkFalse("$file does not redirect", str_contains($src, 'Location:'));
}

// ─── the short URLs agree everywhere they are declared ───────────────────────

// adRoutes() is the table; Apache cannot read PHP, so .htaccess restates it and
// bin/router.php reads it. All three must name the same routes or a short URL
// works in one environment and not the other.
$routeTable = adRoutes();
foreach ($routeTable as $path => $target) {
    checkTrue("route \"/$path\" points at a real file", is_file("$root/$target"));
}

$htaccess = (string) file_get_contents("$root/.htaccess");
checkTrue('.htaccess exists', $htaccess !== '');

preg_match_all('/^\s*RewriteRule\s+\^([a-z0-9-]+)\$\s+(\S+\.php)/m', $htaccess, $rules, PREG_SET_ORDER);
$fromHtaccess = [];
foreach ($rules as $rule) $fromHtaccess[$rule[1]] = $rule[2];
check('.htaccess declares exactly the routes in adRoutes()', $fromHtaccess, $routeTable);

// Guarded, so a host without mod_rewrite ignores the block instead of 500ing.
checkContains('the rewrite block is guarded', $htaccess, '<IfModule mod_rewrite.c>');

// Real files must win over the rules, or an asset request could be rewritten.
checkContains('existing files are not rewritten', $htaccess, 'REQUEST_FILENAME} -f');

// Relative asset paths resolve one level too deep under a trailing slash, so
// both environments normalise it away rather than serving an unstyled page.
checkContains('.htaccess strips a trailing slash', $htaccess, '[R=301,L]');

// ─── the dev server gets the same routes ─────────────────────────────────────

// Regression: `php -S` ignores .htaccess and serves index.php for any path it
// cannot resolve, so /one-bedroom answered 200 with the home page — the wrong
// page, and no error to notice it by.
checkTrue('the dev-server router exists', is_file("$root/bin/router.php"));
$router = (string) file_get_contents("$root/bin/router.php");
checkContains('...and reads the shared route table', $router, 'adRoutes()');
checkContains('...and redirects a trailing slash', $router, '301');
checkContains('...and hands real files back to the server', $router, 'return false;');

// The docs must not hand out the invocation that silently breaks these routes.
// Anchored to the start of a line so `pkill -f "php -S localhost:8000"` — which
// is how you stop it, not start it — is not mistaken for a launch command.
foreach (['PROJECT_STRUCTURE.md', 'docs/MCP.md', '.claude/skills/run-server/SKILL.md'] as $doc) {
    $text = (string) file_get_contents("$root/$doc");
    checkFalse(
        "$doc does not document a routerless server",
        (bool) preg_match('/^php -S localhost:8000(?!\s+bin\/router\.php)/m', $text)
    );
}

// ─── the ad routes stay out of the sitemap ───────────────────────────────────

// They are duplicates of the canonical listing pages; submitting both asks
// Google to choose between them.
require_once __DIR__ . '/../lib/sitemap.php';
$sitemap = buildSitemapXml();   // generated, not the checked-in file — sitemap.xml is untracked
foreach (array_keys($ROUTES) as $file) {
    checkFalse("sitemap.xml omits $file", str_contains($sitemap, $file));
}

testReport('ad routes');
