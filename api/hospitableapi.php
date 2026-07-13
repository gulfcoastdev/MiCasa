<?php
// Suppress PHP notices/warnings so they don't corrupt JSON output
error_reporting(0);
ini_set('display_errors', '0');

header('Content-Type: application/json');

require_once __DIR__ . '/../lib/hospitable.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'debug':
        hospRequest('/properties?per_page=1', true);
        break;
    case 'properties':
        handleProperties();
        break;
    case 'match':
        handleMatch();
        break;
    case 'images':
        handleImages();
        break;
    case 'calendar':
        handleCalendar();
        break;
    case 'availability':
        handleAvailability();
        break;
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
}

// ─── Handlers ────────────────────────────────────────────────────────────────

function handleProperties() {
    $fresh = !empty($_GET['fresh']);
    if ($fresh) {
        $file = cacheFilePath('all_properties');
        if (file_exists($file)) unlink($file);
    }
    $properties = fetchAllProperties();
    echo json_encode($properties ?? []);
}

function handleMatch() {
    $streetNum  = trim($_GET['street_num'] ?? '');
    $unitLetter = strtoupper(trim($_GET['unit_letter'] ?? ''));

    $properties = fetchAllProperties();
    if ($properties === null) {
        echo json_encode(null);
        return;
    }

    $id = findHospitableId($streetNum, $unitLetter, $properties, HOSPITABLE_BLOCKLIST);
    if ($id === null) {
        echo json_encode(null);
        return;
    }

    $matched = array_values(array_filter($properties, fn($p) => $p['id'] === $id))[0] ?? null;
    echo json_encode($matched ? ['id' => $matched['id'], 'name' => $matched['name']] : null);
}

function handleImages() {
    $id = trim($_GET['id'] ?? '');
    if (!$id) { http_response_code(400); echo json_encode(['error' => 'Missing id']); return; }

    $cacheKey = 'images_' . preg_replace('/[^a-z0-9\-]/', '', $id);
    $cached = readCache($cacheKey, 86400);
    if ($cached !== null) { echo json_encode($cached); return; }

    $data = hospRequest("/properties/{$id}/images");
    if ($data === null) { echo json_encode([]); return; }

    $images = $data['data'] ?? $data;
    writeCache($cacheKey, $images);
    echo json_encode($images);
}

function handleCalendar() {
    $id = trim($_GET['id'] ?? '');
    [$start, $end] = calendarRange($_GET['start'] ?? '', $_GET['end'] ?? '');

    if (!$id) { http_response_code(400); echo json_encode(['error' => 'Missing id']); return; }

    echo json_encode(fetchCalendarDays($id, $start, $end));
}

// Consolidated availability for every unit that has a hospitableId in property-data.json.
// Optional filters: ?unit=<our unit id>  ?property=<our property id or slug>
function handleAvailability() {
    [$start, $end] = calendarRange($_GET['start'] ?? '', $_GET['end'] ?? '');
    $unitFilter = trim($_GET['unit'] ?? '');
    $propFilter = trim($_GET['property'] ?? '');

    $dataFile = __DIR__ . '/../assets/data/property-data.json';
    $store = json_decode(@file_get_contents($dataFile), true);
    if (!is_array($store) || empty($store['properties'])) {
        http_response_code(500);
        echo json_encode(['error' => 'Could not read property data']);
        return;
    }

    $result = [];
    foreach ($store['properties'] as $prop) {
        if ($propFilter && $propFilter !== ($prop['id'] ?? '') && $propFilter !== ($prop['slug'] ?? '')) continue;

        foreach ($prop['units'] ?? [] as $unit) {
            $uid = $unit['id'] ?? '';
            if ($unitFilter && $unitFilter !== $uid) continue;

            $hid = $unit['hospitableId'] ?? null;
            if (!$hid) continue; // no Hospitable listing for this unit

            $days = fetchCalendarDays($hid, $start, $end);
            $result[$uid] = summarizeAvailability($hid, $days);
        }
    }

    echo json_encode([
        'start'       => $start,
        'end'         => $end,
        'generatedAt' => date('c'),
        'units'       => $result,
    ]);
}
