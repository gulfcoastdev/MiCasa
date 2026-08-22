<?php
// Single source of truth for property data + live Hospitable availability.
//
// getPropertyStore() loads the hand-authored JSON and merges in each unit's live
// availability (availableDate / availableNow) from Hospitable, exactly once per
// request (memoized). Every consumer — the JS data emitter, the server-rendered
// SEO content, and the JSON-LD builder — reads from here so availability is
// identical everywhere and the Hospitable calendar is summarized only once.

require_once __DIR__ . '/hospitable.php';

function getPropertyStore(): array {
    static $store = null;
    if ($store !== null) return $store;

    $jsonFile = __DIR__ . '/../assets/data/property-data.json';
    $data = json_decode(@file_get_contents($jsonFile), true);
    if (!is_array($data)) return $store = ['properties' => []];

    // availableDate / availableNow come from Hospitable. Units with no live date
    // (no hospitableId, booked out, or API unreachable) get availableDate = null,
    // which renders as "Inquire for availability".
    $availability = [];
    try {
        $availability = hospitableAvailabilityMap();
    } catch (Throwable $e) {
        $availability = [];
    }

    if (!empty($data['properties'])) {
        foreach ($data['properties'] as &$property) {
            foreach ($property['units'] as &$unit) {
                $info = $availability[$unit['id']] ?? null;
                $unit['availableDate'] = $info['nextAvailableDate'] ?? null;
                $unit['availableNow']  = (bool) ($info['availableToday'] ?? false);

                // The unit's public path, joined here because a unit record on its
                // own does not know its property. Stamping it once means the PHP
                // canonical URL, the JSON-LD, the sitemap and the client-side card
                // renderers all read the SAME path instead of four places
                // re-joining property slug to unit slug and drifting apart.
                $unit['urlPath'] = ($property['urlSlug'] ?? '') !== '' && ($unit['urlSlug'] ?? '') !== ''
                    ? $property['urlSlug'] . '/' . $unit['urlSlug']
                    : null;
            }
            unset($unit);
        }
        unset($property);
    }

    return $store = $data;
}

// Find a single property by slug (or id) within the merged store.
function getPropertyBySlugPHP(string $slug): ?array {
    foreach (getPropertyStore()['properties'] as $property) {
        if (($property['slug'] ?? null) === $slug || ($property['id'] ?? null) === $slug) {
            return $property;
        }
    }
    return null;
}

// Human-readable availability label for a unit, mirroring the JS unitAvailabilityHTML().
function unitAvailabilityLabel(array $unit): string {
    if (empty($unit['availableDate'])) return 'Inquire for availability';
    if (!empty($unit['availableNow'])) return 'Available now';
    $ts = strtotime($unit['availableDate']);
    return $ts ? 'Available ' . date('F j, Y', $ts) : 'Inquire for availability';
}
