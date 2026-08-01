<?php
// Map landmarks: hospitals, campuses, bases, and attractions shown alongside the
// properties, plus the distance from a property to each of them.
//
// Coordinates come from bin/geocode-landmarks.php (OpenStreetMap), never from
// hand-entry. A landmark with null coordinates is "not yet placed" and is
// filtered out here once, so no consumer has to remember to check.
//
// Distances are straight-line ("as the crow flies"), NOT driving distance.
// Everything that surfaces a distance must say so — implying a drive time we
// have not measured would misrepresent how close a property really is.

// Landmarks nearer than this are not worth listing on a property page.
const LANDMARK_NEARBY_LIMIT = 6;

// Load and validate-shape the landmarks file. Memoized per request.
function landmarkStore(): array {
    static $store = null;
    if ($store !== null) return $store;

    $file = __DIR__ . '/../assets/data/landmarks.json';
    $data = json_decode((string) @file_get_contents($file), true);
    if (!is_array($data)) return $store = ['categories' => [], 'landmarks' => []];

    return $store = [
        'categories' => $data['categories'] ?? [],
        'landmarks'  => $data['landmarks'] ?? [],
    ];
}

// Every landmark that has a real position, with its category's icon and colour
// already resolved so the client never has to join the two lists.
//
// Unplaced landmarks are dropped here rather than rendered at 0,0 — an absent
// pin is honest, a pin in the Gulf of Guinea is not.
function placedLandmarks(): array {
    static $placed = null;
    if ($placed !== null) return $placed;

    $store      = landmarkStore();
    $categories = [];
    foreach ($store['categories'] as $category) {
        $categories[$category['id']] = $category;
    }

    $placed = [];
    foreach ($store['landmarks'] as $landmark) {
        if (!isset($landmark['coordinates']['latitude'], $landmark['coordinates']['longitude'])) continue;

        $category = $categories[$landmark['category']] ?? null;
        $placed[] = [
            'id'            => $landmark['id'],
            'name'          => $landmark['name'],
            'category'      => $landmark['category'],
            'categoryLabel' => $category['label'] ?? $landmark['category'],
            'icon'          => $landmark['icon'] ?? $category['icon'] ?? '📍',
            'color'         => $category['color'] ?? '#6C757D',
            'defaultOn'     => (bool) ($category['defaultOn'] ?? true),
            'latitude'      => (float) $landmark['coordinates']['latitude'],
            'longitude'     => (float) $landmark['coordinates']['longitude'],
            'approximate'   => (bool) ($landmark['approximate'] ?? false),
            'url'           => $landmark['url'] ?? null,
            'blurb'         => $landmark['blurb'] ?? null,
        ];
    }
    return $placed;
}

// Great-circle distance in statute miles.
//
// Straight-line, so it always understates real travel distance. Callers must
// label it as direct distance; see the note at the top of this file.
function haversineMiles(float $lat1, float $lon1, float $lat2, float $lon2): float {
    $earthRadiusMiles = 3958.7613;

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) ** 2
       + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

    return $earthRadiusMiles * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

// The nearest landmarks to a coordinate pair, closest first.
//
// $limit null returns all of them — used by the MCP server, where a model may
// want the full picture; the pages pass a small limit.
function landmarksNear(?array $coordinates, ?int $limit = LANDMARK_NEARBY_LIMIT): array {
    if (!isset($coordinates['latitude'], $coordinates['longitude'])) return [];

    $lat = (float) $coordinates['latitude'];
    $lon = (float) $coordinates['longitude'];

    $near = [];
    foreach (placedLandmarks() as $landmark) {
        $miles = haversineMiles($lat, $lon, $landmark['latitude'], $landmark['longitude']);
        $near[] = [
            'id'            => $landmark['id'],
            'name'          => $landmark['name'],
            'category'      => $landmark['category'],
            'categoryLabel' => $landmark['categoryLabel'],
            'icon'          => $landmark['icon'],
            'distanceMiles' => round($miles, 1),
            // Pre-formatted so every surface phrases it the same way, and so the
            // "direct" qualifier — and the approximation warning — cannot be
            // dropped by accident downstream.
            'distanceLabel' => number_format($miles, 1) . ' mi direct'
                             . ($landmark['approximate'] ? ' (approx.)' : ''),
            'approximate'   => $landmark['approximate'],
            'blurb'         => $landmark['blurb'],
        ];
    }

    usort($near, fn($a, $b) => $a['distanceMiles'] <=> $b['distanceMiles']);

    return $limit === null ? $near : array_slice($near, 0, $limit);
}

// Everything the client-side map needs, in one payload: the properties to pin,
// the landmarks to pin, and the legend.
//
// $focusPropertyId centres the map on one property (listing.php / unit.php);
// null shows all of them (index.php).
function mapPayload(?string $focusPropertyId = null): array {
    require_once __DIR__ . '/rental-model.php';

    $properties = [];
    foreach (rentalCatalog()['properties'] as $property) {
        $coordinates = $property['address']['coordinates'] ?? null;
        if (!isset($coordinates['latitude'], $coordinates['longitude'])) continue;

        $rents = array_values(array_filter(
            array_column(array_column($property['units'], 'rent'), 'amount'),
            'is_numeric'
        ));

        $properties[] = [
            'id'            => $property['id'],
            'name'          => $property['name'],
            'url'           => $property['url'],
            'latitude'      => (float) $coordinates['latitude'],
            'longitude'     => (float) $coordinates['longitude'],
            'address'       => $property['address']['display'] ?? null,
            'unitCount'     => $property['unitCount'],
            'rentFrom'      => $rents ? min($rents) : null,
            'availableNow'  => count(array_filter(
                $property['units'],
                fn($u) => $u['availability']['availableNow']
            )),
            'image'         => $property['media']['image'] ?? null,
            'mapType'       => $property['mapInfo']['type'] ?? null,
        ];
    }

    return [
        'focusPropertyId' => $focusPropertyId,
        'properties'      => $properties,
        'landmarks'       => placedLandmarks(),
        'categories'      => landmarkStore()['categories'],
        'attribution'     => [
            // Both are licence obligations, not decoration. Do not remove them.
            'tiles' => '&copy; <a href="https://carto.com/attributions">CARTO</a>',
            'data'  => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        ],
    ];
}
