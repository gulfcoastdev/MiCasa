<?php
// Short, descriptive landing-page routes: Google Ads sitelinks and the SEO
// landing pages.
//
// A sitelink needs a stable, readable URL that goes straight to one property.
// "listing.php?slug=pensacola-west-florida-hospital-two-bedroom" is neither, so
// each route is a thin file at the web root that serves the real listing page.
//
// It INCLUDES listing.php rather than redirecting to it, for two reasons:
// the visitor lands on the ad's destination with no extra hop, and every asset
// path on the page is relative — a route in a subdirectory, or a redirect, would
// break them. Root-level files keep the depth the same.
//
// listing.php builds its own <link rel="canonical"> from the slug, so these
// routes point search engines at the canonical listing URL and do not compete
// with it. They are deliberately absent from sitemap.xml for the same reason.
//
// .htaccess maps the extensionless form (/one-bedroom) onto these where
// mod_rewrite is available; the .php form works with or without it.

require_once __DIR__ . '/rental-model.php';

// The route table: short path => the file that serves it.
//
// Apache cannot read this, so .htaccess restates it by hand — tests/ad-routes-test.php
// fails if the two disagree. bin/router.php reads it directly, which is what
// makes the short URLs work under `php -S` as well as in production.
function adRoutes(): array {
    return [
        'one-bedroom'        => 'one-bedroom.php',
        'two-bedroom'        => 'two-bedroom.php',
        'downtown-3-bedroom' => 'downtown-3-bedroom.php',
        'palmera'            => 'palmera.php',
        // Not an ad sitelink — an organic landing page. It shares this table
        // because it needs exactly the same thing: one readable path, served by
        // a real file, working with or without mod_rewrite.
        'monthly-rentals-pensacola' => 'monthly-rentals-pensacola.php',
        // Intent landing pages (lib/audience-pages.php) — organic, same need.
        'travel-nurse-housing-pensacola' => 'travel-nurse-housing-pensacola.php',
        'military-housing-nas-pensacola' => 'military-housing-nas-pensacola.php',
        'furnished-rentals-near-uwf'     => 'furnished-rentals-near-uwf.php',
    ];
}

function adRouteToProperty(string $slug): void {
    // A route pointing at a property that has been renamed or removed would
    // silently serve the "Property not found" page to paid traffic. Fail loudly
    // in tests instead: the route file names a slug, and the slug must exist.
    if (rentalProperty($slug) === null) {
        http_response_code(404);
        exit('Unknown property route.');
    }

    // Enter listing.php by the ?path= door, not ?slug=.
    //
    // ?slug= now means "reached by the legacy URL" and 301s to the canonical
    // one — which on these pages would bounce PAID TRAFFIC straight off the
    // landing page it just paid for. ?path= renders in place, while the page's
    // canonical still points at the property's readable URL, which is what
    // consolidates the ranking without moving the visitor.
    $raw = getPropertyBySlugPHP($slug);
    $_GET['path'] = $raw['urlSlug'] ?? '';
    $_GET['slug'] = $slug;
    require __DIR__ . '/../listing.php';
}
