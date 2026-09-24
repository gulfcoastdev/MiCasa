<?php
// The readable URLs every property and unit page is indexed under.
//
//   /rebecca-apartments-pensacola                     a property
//   /rebecca-apartments-pensacola/1-bedroom-unit-a    a unit inside it
//
// These replace listing.php?slug=… and unit.php?unit=… as the canonical form.
// The old query URLs still resolve — they are indexed and were in the sitemap —
// but they now 301 here rather than serving a second copy of the same page.
//
// HOW A PAGE KNOWS WHICH FORM IT WAS REACHED BY
// The rewrite passes ?path=…, the legacy URLs pass ?slug= / ?unit=. Without that
// distinction a page cannot tell a pretty request from a legacy one — the rewrite
// is invisible to PHP — and would either redirect forever or never redirect.
//
// WHY THE TABLE IS PER PROPERTY, NOT PER UNIT
// Properties are few and change rarely, so each gets an explicit rule the way ad
// routes and API routes do. Units are wildcarded beneath their property, so
// adding or renaming one needs no .htaccess edit — which matters because units
// are edited through admin.php, where nobody is thinking about rewrite rules.
//
// This table is restated in .htaccess (Apache cannot read PHP) and read directly
// by bin/router.php for `php -S`. tests/seo-routes-test.php fails if they drift.

require_once __DIR__ . '/rental-model.php';

// [ property urlSlug => property id ], in catalog order.
function seoPropertyRoutes(): array {
    $routes = [];
    foreach (getPropertyStore()['properties'] ?? [] as $property) {
        if (!empty($property['urlSlug'])) $routes[$property['urlSlug']] = $property['id'];
    }
    return $routes;
}

// Resolve "<property-slug>/<unit-slug>" to a unit id, or null.
//
// Matched against the stamped urlPath rather than by splitting and looking each
// half up separately, so a unit slug can never resolve under the wrong property.
function seoUnitIdForPath(string $path): ?string {
    $path = trim($path, '/');
    foreach (getPropertyStore()['properties'] ?? [] as $property) {
        foreach ($property['units'] ?? [] as $unit) {
            if (($unit['urlPath'] ?? null) === $path) return $unit['id'];
        }
    }
    return null;
}

// The readable path for a unit id or slug — "<property>/<unit>" — or null.
// The inverse of seoUnitIdForPath().
// Resolved through rentalUnitDetail() rather than by scanning the raw store,
// because a unit's `slug` is DERIVED in the canonical model and does not exist
// on the raw record — matching against it there silently found nothing.
function seoUnitPathForId(string $idOrSlug): ?string {
    $resolved = rentalUnitDetail($idOrSlug);
    if ($resolved === null) return null;

    foreach (getPropertyStore()['properties'] ?? [] as $property) {
        foreach ($property['units'] ?? [] as $unit) {
            if ($unit['id'] === $resolved['id']) return $unit['urlPath'] ?? null;
        }
    }
    return null;
}

// Resolve a single-segment property path to a property id, or null.
function seoPropertyIdForPath(string $path): ?string {
    return seoPropertyRoutes()[trim($path, '/')] ?? null;
}

// Send a 301 to $url and stop. Used by the legacy query URLs.
//
// 301 rather than 302 deliberately: these URLs are indexed, and only a permanent
// redirect passes their ranking to the new address. A 302 would leave the old URL
// in the index competing with the new one.
function seoRedirect(string $url): void {
    header('Location: ' . $url, true, 301);
    header('Cache-Control: public, max-age=3600');
    exit;
}

// Root-relative link to a property, for templates (navbars, footers, prose).
//
// Root-relative rather than absolute so it works on localhost and production
// alike, and rather than bare-relative so it survives the extra directory level
// of a unit URL. Resolved through the catalog by id, slug OR urlSlug, so a
// renamed urlSlug updates every navbar link instead of leaving a 301 behind.
// The Properties menu, shared by the header dropdown and the footer column.
function navPropertyLinks(): array {
    return [
        '1 Bedroom - Near UWF & Navy Federal'    => propertyHref('pensacola-rebecca-street-one-bedroom'),
        '2 Bedroom - West Florida Hospital Area' => propertyHref('pensacola-west-florida-hospital-two-bedroom'),
        'Gated 3 Bedroom - Downtown & NAS'       => propertyHref('pensacola-downtown-gated-three-bedroom'),
        '3 Bedroom - Downtown & NAS'             => propertyHref('pensacola-downtown-three-bedroom'),
    ];
}

function propertyHref(string $idOrSlug): string {
    $raw = getPropertyBySlugPHP($idOrSlug);
    if ($raw === null) return '/';
    if (!empty($raw['pageUrl'])) return '/' . ltrim($raw['pageUrl'], '/');
    if (!empty($raw['urlSlug'])) return '/' . $raw['urlSlug'];
    return '/listing.php?slug=' . rawurlencode($raw['slug'] ?? $raw['id']);
}

// Root-relative link to a unit, from EITHER unit shape.
//
// A raw store record carries urlPath; a canonical record from rentalUnits() does
// not — it carries an absolute `url` instead. Templates are handed both, so
// reading urlPath alone silently fell back to the legacy query URL on every page
// built from the canonical model. Resolving by id covers both shapes.
function unitHref(array $unit): string {
    $path = $unit['urlPath'] ?? null;
    if (empty($path) && !empty($unit['id'])) $path = seoUnitPathForId((string) $unit['id']);

    return !empty($path)
        ? '/' . $path
        : '/unit.php?unit=' . rawurlencode((string) ($unit['id'] ?? ''));
}
