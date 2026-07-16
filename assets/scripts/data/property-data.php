<?php
// Read the JSON source (hand-authored) and merge in live Hospitable availability.
// This is the single place availability enters the site: every page includes this
// file, so `propertyData` already carries each unit's live availableDate.
require_once __DIR__ . '/../../../lib/hospitable.php';

$jsonFile = __DIR__ . '/../../data/property-data.json';
$store = json_decode(file_get_contents($jsonFile), true);

// availableDate / availableNow come from Hospitable. Units with no live date
// (no hospitableId, booked out, or API unreachable) get availableDate = null,
// which the pages render as "Inquire for availability".
$availability = [];
try {
    $availability = hospitableAvailabilityMap();
} catch (Throwable $e) {
    $availability = [];
}

if (is_array($store) && !empty($store['properties'])) {
    foreach ($store['properties'] as &$property) {
        foreach ($property['units'] as &$unit) {
            $info = $availability[$unit['id']] ?? null;
            $unit['availableDate'] = $info['nextAvailableDate'] ?? null;
            $unit['availableNow']  = (bool) ($info['availableToday'] ?? false);
        }
        unset($unit);
    }
    unset($property);
}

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
