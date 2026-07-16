<?php
// Regenerate the static /llms.txt and /llms-full.txt from property-data.json.
// Run after editing property data:  php bin/generate-llms.php
//
// These are served as plain static files at the web root (no URL rewriting on
// this host), so they must be regenerated when the property data changes.

require_once __DIR__ . '/../lib/llms.php';

$root = dirname(__DIR__);
$targets = [
    "$root/llms.txt"      => buildLlmsTxt(),
    "$root/llms-full.txt" => buildLlmsFullTxt(),
];

foreach ($targets as $path => $content) {
    if (file_put_contents($path, $content) === false) {
        fwrite(STDERR, "FAILED to write $path\n");
        exit(1);
    }
    echo "wrote " . basename($path) . " (" . strlen($content) . " bytes)\n";
}
