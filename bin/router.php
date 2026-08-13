<?php
// Dev-server router — the local stand-in for .htaccess.
//
//   php -S localhost:8000 bin/router.php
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

$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

// The ad sitelinks and the versioned API aliases are both rewrite-only URLs, so
// both need restating here for the built-in server. Keys never collide: ad
// routes are single path segments, API routes all sit under api/v1/.
$routes = adRoutes() + apiRoutes();

// A trailing slash makes the browser resolve every relative asset path on the
// page one level too deep, so normalise it away instead of serving a page with
// no stylesheet. Mirrors the redirect in .htaccess.
if (str_ends_with($path, '/') && isset($routes[trim($path, '/')])) {
    header('Location: /' . trim($path, '/'), true, 301);
    return true;
}

$key = ltrim($path, '/');
if (isset($routes[$key])) {
    require __DIR__ . '/../' . $routes[$key];
    return true;
}

return false;
