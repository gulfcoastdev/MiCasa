<?php
// Build sitemap.xml from property-data.json. One canonical URL per property
// (pageUrl override, e.g. palmera.php, else its readable /urlSlug path) plus the home
// page. lastmod is derived from the actual source files' modification times, so
// it reflects real content changes instead of a hand-edited date going stale.

require_once __DIR__ . '/jsonld.php'; // absUrl(), SITE_BASE_URL, propertyCanonicalUrl(), getPropertyStore()

// Modification time of a repo-relative file, or 0 if it doesn't exist.
function repoFileMtime(string $rel): int {
    return @filemtime(__DIR__ . '/../' . ltrim($rel, '/')) ?: 0;
}

// Newest mtime among the given files, formatted YYYY-MM-DD (today if none exist).
function lastmodOf(string ...$rels): string {
    $t = 0;
    foreach ($rels as $rel) $t = max($t, repoFileMtime($rel));
    return date('Y-m-d', $t ?: time());
}

function buildSitemapXml(): string {
    $props = getPropertyStore()['properties'] ?? [];
    $data  = 'assets/data/property-data.json';

    // Home page reflects both the template and the data (availability, listings).
    $urls = [[
        'loc'        => SITE_BASE_URL . '/',
        'lastmod'    => lastmodOf('index.php', $data),
        'changefreq' => 'weekly',
        'priority'   => '1.0',
    ]];

    // Corporate housing. The highest-intent non-property page we have — it is the
    // landing page for the relocation, travel-healthcare and temporary-housing
    // searches — so it ranks just under the home page. Its content is built from
    // the property data (live prices and availability), hence the data dependency.
    $urls[] = [
        'loc'        => SITE_BASE_URL . '/corporate-housing.php',
        'lastmod'    => lastmodOf('corporate-housing.php', $data),
        'changefreq' => 'weekly',
        'priority'   => '0.9',
    ];

    // The monthly-rentals landing page. Built from the property data (live
    // prices and availability), so it changes whenever the data does.
    $urls[] = [
        'loc'        => SITE_BASE_URL . '/monthly-rentals-pensacola.php',
        'lastmod'    => lastmodOf('monthly-rentals-pensacola.php', $data),
        'changefreq' => 'weekly',
        'priority'   => '0.9',
    ];

    // Intent landing pages (travel nurses, NAS Pensacola, UWF). Built from the
    // property data (distances, prices), so they change when it does.
    require_once __DIR__ . '/audience-pages.php';
    foreach (audiencePages() as $a) {
        $urls[] = [
            'loc'        => SITE_BASE_URL . '/' . $a['file'],
            'lastmod'    => lastmodOf($a['file'], 'lib/audience-pages.php', 'components/audience-page.php', $data),
            'changefreq' => 'weekly',
            'priority'   => '0.9',
        ];
    }

    // The public API documentation. Worth submitting in its own right: it is how
    // a search engine or an AI assistant discovers that this catalog is
    // queryable rather than only browsable.
    $urls[] = [
        'loc'        => SITE_BASE_URL . '/api.php',
        'lastmod'    => lastmodOf('api.php', 'lib/api.php', $data),
        'changefreq' => 'monthly',
        'priority'   => '0.7',
    ];

    // About / Gulf Coast Dev network. Static content, so it changes only when the
    // page itself does.
    $urls[] = [
        'loc'        => SITE_BASE_URL . '/about.php',
        'lastmod'    => lastmodOf('about.php'),
        'changefreq' => 'monthly',
        'priority'   => '0.5',
    ];

    foreach ($props as $p) {
        $isCustomPage = !empty($p['pageUrl']);
        $pageFile = $isCustomPage ? basename($p['pageUrl']) : 'listing.php';
        $urls[] = [
            'loc'        => propertyCanonicalUrl($p),
            'lastmod'    => lastmodOf($pageFile, $data),
            'changefreq' => 'weekly',
            // Palmera (its own page) is the premium property — rank it just below home.
            'priority'   => $isCustomPage ? '0.9' : '0.8',
        ];

        // One entry per unit. They are the pages carrying per-unit rent and
        // availability, so they are what a search for "1 bedroom furnished
        // Pensacola" should actually land on.
        //
        // unitCanonicalUrl(), not a URL built here: a sitemap that lists a URL
        // which redirects is a sitemap of stale addresses, and the two would
        // drift the moment either changed.
        foreach ($p['units'] ?? [] as $unit) {
            $urls[] = [
                'loc'        => unitCanonicalUrl($unit),
                'lastmod'    => lastmodOf('unit.php', $data),
                'changefreq' => 'weekly',
                'priority'   => '0.7',
            ];
        }
    }

    $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $u) {
        $xml .= "  <url>\n";
        $xml .= "    <loc>" . htmlspecialchars($u['loc'], ENT_XML1) . "</loc>\n";
        $xml .= "    <lastmod>{$u['lastmod']}</lastmod>\n";
        $xml .= "    <changefreq>{$u['changefreq']}</changefreq>\n";
        $xml .= "    <priority>{$u['priority']}</priority>\n";
        $xml .= "  </url>\n";
    }
    $xml .= "</urlset>\n";
    return $xml;
}
