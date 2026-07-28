<?php
// Build sitemap.xml from property-data.json. One canonical URL per property
// (pageUrl override, e.g. palmera.php, else listing.php?slug=…) plus the home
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
