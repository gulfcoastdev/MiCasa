<?php
// Dev-server router — the local stand-in for .htaccess.
//
//   php -d upload_max_filesize=50M -d post_max_size=200M -S localhost:8000 bin/router.php
//
// PHP's built-in server ignores .htaccess entirely, and when a path matches no
// file it walks up the tree and serves index.php. So /one-bedroom answered 200
// with the home page rather than the Rebecca Street listing: the wrong page, and
// no error to notice it by. This applies the same route table Apache does, so a
// short URL behaves locally the way it will in production.
//
// Returning false hands the request back to the built-in server, which then
// serves the real file (assets, .php pages) as usual.

require_once __DIR__ . '/../lib/ad-route.php';
require_once __DIR__ . '/../lib/api.php';
require_once __DIR__ . '/../lib/seo-route.php';

$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

// The ad sitelinks and the versioned API aliases are both rewrite-only URLs, so
// both need restating here for the built-in server. Keys never collide: ad
// routes are single path segments, API routes all sit under api/v1/.
$routes = adRoutes() + apiRoutes();
$routes += ['openapi.json' => 'api/openapi.php', '.well-known/openapi.json' => 'api/openapi.php',
            'api/openapi.json' => 'api/openapi.php', '.well-known/api-catalog' => 'api/api-catalog.php'];

// A trailing slash makes the browser resolve every relative asset path on the
// page one level too deep, so normalise it away instead of serving a page with
// no stylesheet. Mirrors the redirect in .htaccess.
if (str_ends_with($path, '/') && isset($routes[trim($path, '/')])) {
    header('Location: /' . trim($path, '/'), true, 301);
    return true;
}

$key = ltrim($path, '/');
if (!isset($routes[$key]) && str_starts_with($key, 'api/v1/') && !is_file(__DIR__ . '/../' . $key)) $routes[$key] = 'api/not-found.php';
if (isset($routes[$key])) {
    require __DIR__ . '/../' . $routes[$key];
    return true;
}

// Readable property and unit URLs. Resolved from the data rather than a fixed
// table, because units are wildcarded under their property in .htaccess too —
// a new unit gets its URL here and in production without either being edited.
//
// $_GET is set the way the rewrite would, so the page cannot tell the dev server
// from Apache and the 301-on-legacy-URL logic behaves identically in both.
$segments = array_values(array_filter(explode('/', $key), fn($p) => $p !== ''));

if (count($segments) === 1 && seoPropertyIdForPath($segments[0]) !== null) {
    $_GET['path'] = $segments[0];
    require __DIR__ . '/../listing.php';
    return true;
}

if (count($segments) === 2 && seoUnitIdForPath($key) !== null) {
    $_GET['path'] = $key;
    require __DIR__ . '/../unit.php';
    return true;
}

return false;
