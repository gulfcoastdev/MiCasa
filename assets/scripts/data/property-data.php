<?php
// Emit the merged property data (JSON + live Hospitable availability) as a JS
// global for the client-side renderers. The merge itself lives in
// lib/property-store.php so the JS var, the server-rendered SEO content, and the
// JSON-LD all read the same availability (computed once per request).
require_once __DIR__ . '/../../../lib/property-store.php';

$store = getPropertyStore();

echo "// Property Data - Generated from JSON + live Hospitable availability\n";
echo "// Source: assets/data/property-data.json\n\n";
echo "const propertyData = " . json_encode($store, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . ";\n\n";
?>

// Helper function to get property by slug
function getPropertyBySlug(slug) {
    return propertyData.properties.find(p => p.slug === slug || p.id === slug);
}

// Make data globally accessible
window.propertyData = propertyData;
window.getPropertyBySlug = getPropertyBySlug;
