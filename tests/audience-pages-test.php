<?php
// Tests for the intent landing pages (lib/audience-pages.php).
//
//   php tests/audience-pages-test.php
//
// What must hold is what a search engine and a renter act on: each page renders
// server-side with a fitting title, description and h1, is discoverable (sitemap,
// llms.txt, footer), and the factual claims in its copy match the data.

require_once __DIR__ . '/harness.php';
require_once __DIR__ . '/../lib/audience-pages.php';
require_once __DIR__ . '/../lib/sitemap.php';
require_once __DIR__ . '/../lib/llms.php';
require_once __DIR__ . '/../lib/ad-route.php';

$root    = dirname(__DIR__);
$pages   = audiencePages();
$catalog = rentalCatalog();
$sitemap = buildSitemapXml();
$llms    = buildLlmsTxt();
$footer  = (string) file_get_contents("$root/components/footer.php");

foreach ($pages as $key => $a) {
    checkTrue("$key: page file exists", is_file("$root/{$a['file']}"));
    checkTrue("$key: title fits a result (" . mb_strlen($a['title']) . ')', mb_strlen($a['title']) <= 60);
    checkTrue("$key: description fits (" . mb_strlen($a['description']) . ')', mb_strlen($a['description']) <= 160);
    check("$key: clean URL is a registered route", adRoutes()[$a['path']] ?? null, $a['file']);
    checkContains("$key: in sitemap (clean URL)", $sitemap, '<loc>' . SITE_BASE_URL . '/' . $a['path'] . '</loc>');
    checkContains("$key: in llms.txt (clean URL)", $llms, SITE_BASE_URL . '/' . $a['path'] . ')');
    checkContains("$key: linked from the footer (clean URL)", $footer, 'href="/' . $a['path'] . '"');

    $t = audienceDistanceTable($a['landmarks'], $catalog['properties']);
    check("$key: every landmark resolves", count($t['landmarks']), count($a['landmarks']));
    check("$key: every property has a row", count($t['rows']), count($catalog['properties']));

    // Rendered the way a crawler receives it: no JavaScript involved.
    $env = sprintf('REDIRECT_STATUS=1 REQUEST_METHOD=GET SCRIPT_FILENAME=%s ', escapeshellarg("$root/{$a['file']}"));
    $out = (string) shell_exec($env . 'php-cgi 2>&1');
    checkFalse("$key: renders without PHP warnings", (bool) preg_match('/(Warning|Notice|Fatal error|Deprecated):/', $out));
    checkContains("$key: title rendered", $out, '<title>' . htmlspecialchars($a['title'], ENT_QUOTES) . '</title>');
    checkContains("$key: h1 rendered", $out, htmlspecialchars($a['h1'], ENT_QUOTES) . '</h1>');
    checkContains("$key: direct answer rendered", $out, htmlspecialchars($a['answer'], ENT_QUOTES));
    checkContains("$key: canonical is the clean URL", $out, 'rel="canonical" href="' . SITE_BASE_URL . '/' . $a['path'] . '"');
    checkContains("$key: FAQ structured data", $out, '"@type": "FAQPage"');
    checkContains("$key: origin trial token (webmcp tools)", $out, 'http-equiv="origin-trial"');
    check("$key: one unit card per unit", substr_count($out, 'class="card h-100 unit-card"'), count(rentalUnits()));
    preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $out, $ld);
    foreach ($ld[1] as $i => $json) checkTrue("$key: JSON-LD block $i parses", json_decode($json) !== null);
    preg_match_all('/href="([^"]*(?:listing\.php\?slug=|unit\.php\?unit=|property\.php\?)[^"]*)"/', $out, $bad);
    check("$key: links to no redirecting URL", $bad[1], []);
}

// Claims in the copy that depend on the data — if the data moves, the copy is wrong.
$uwf = audienceDistanceTable($pages['uwf']['landmarks'], $catalog['properties']);
check('UWF copy: Harbor Villas and Rebecca Street really are the two closest to campus',
    array_map(fn($r) => $r['property']['id'], array_slice($uwf['rows'], 0, 2)),
    ['yacht-harbor', 'rebecca-street']);
checkContains('military copy: the NAS approval claim is scoped to Rebecca Street',
    $pages['military']['answer'], 'Rebecca Street apartments are inspected and approved by NAS Pensacola');

testReport('audience pages');
