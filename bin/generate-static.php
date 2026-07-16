<?php
// Regenerate the static, data-derived files served at the web root:
//   - llms.txt / llms-full.txt  (llms.txt convention)
//   - sitemap.xml               (search + AI crawlers)
//
// Run after editing property data:  php bin/generate-static.php
//
// This host has no URL rewriting, so these are plain static files that must be
// rebuilt when assets/data/property-data.json changes.

require_once __DIR__ . '/../lib/llms.php';
require_once __DIR__ . '/../lib/sitemap.php';

$root = dirname(__DIR__);
$targets = [
    "$root/llms.txt"      => buildLlmsTxt(),
    "$root/llms-full.txt" => buildLlmsFullTxt(),
    "$root/sitemap.xml"   => buildSitemapXml(),
];

foreach ($targets as $path => $content) {
    if (file_put_contents($path, $content) === false) {
        fwrite(STDERR, "FAILED to write $path\n");
        exit(1);
    }
    echo "wrote " . basename($path) . " (" . strlen($content) . " bytes)\n";
}
