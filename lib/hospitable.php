<?php
// Shared Hospitable helpers: HTTP, local file cache, calendar + availability.
// Used by api/hospitableapi.php (HTTP endpoints) and assets/scripts/data/property-data.php
// (server-side merge of live availability into propertyData).

require_once __DIR__ . '/../config/hospitable.php';

// ─── Cache helpers ────────────────────────────────────────────────────────────

function hospCacheDir(): string {
    $dir = __DIR__ . '/../cache/hospitable';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    return $dir;
}

function cacheFilePath(string $key): string {
    return hospCacheDir() . '/' . $key . '.json';
}

function readCache(string $key, int $ttl): ?array {
    $file = cacheFilePath($key);
    if (!file_exists($file)) return null;
    if (time() - filemtime($file) > $ttl) return null;
    $data = json_decode(file_get_contents($file), true);
    return is_array($data) ? $data : null;
}

function writeCache(string $key, array $data): void {
    $file = cacheFilePath($key);
    // Atomic write: encode to a temp file then rename, so a concurrent reader
    // never sees a partially written (corrupt) cache file.
    $tmp = $file . '.tmp.' . getmypid();
    if (file_put_contents($tmp, json_encode($data)) !== false) {
        rename($tmp, $file);
    } else {
        @unlink($tmp);
    }
}

// ─── HTTP ─────────────────────────────────────────────────────────────────────

function hospRequest(string $path, bool $debug = false): ?array {
    $url = HOSPITABLE_BASE_URL . $path;
    $ch  = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . HOSPITABLE_PAT,
            'Accept: application/json',
        ],
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    // curl_close() deprecated in PHP 8.5 — omitted intentionally

    if ($debug) {
        echo json_encode(['url' => $url, 'http_code' => $code, 'body_preview' => substr($body ?: '', 0, 500)]);
        exit;
    }

    if ($body === false || $code < 200 || $code >= 300) return null;
    $decoded = json_decode($body, true);
    return is_array($decoded) ? $decoded : null;
}

// ─── Calendar + availability ────────────────────────────────────────────────

// Normalize + validate a start/end date range (defaults: today .. +365 days).
function calendarRange(string $start, string $end): array {
    $start = trim($start);
    $end   = trim($end);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) $start = date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $end))   $end   = date('Y-m-d', strtotime('+365 days'));
    return [$start, $end];
}

// Fetch a property's calendar days, served from a local cache per (id,start,end).
// Fresh within TTL -> serve. Else fetch -> verify integrity -> save atomically.
// On failure, reuse the last good cache instead of overwriting or returning empty.
function fetchCalendarDays(string $id, string $start, string $end): array {
    $ttl = defined('HOSPITABLE_CALENDAR_TTL') ? HOSPITABLE_CALENDAR_TTL : 3600;
    $cacheKey = 'calendar_' . preg_replace('/[^a-z0-9\-]/', '', $id) . '_' . $start . '_' . $end;

    $fresh = readCache($cacheKey, $ttl);
    if (validCalendarDays($fresh)) return $fresh;

    $data = hospRequest("/properties/{$id}/calendar?start_date={$start}&end_date={$end}");
    // Response shape: { data: { listing_id, provider, start_date, end_date, days: [...] } }
    $days = $data['data']['days'] ?? $data['data'] ?? $data['days'] ?? null;

    if (validCalendarDays($days)) {
        writeCache($cacheKey, $days);
        return $days;
    }

    $stale = readCache($cacheKey, PHP_INT_MAX);
    if (validCalendarDays($stale)) return $stale;

    return [];
}

// Integrity check: a real calendar is a non-empty list of day objects with dates.
function validCalendarDays($days): bool {
    if (!is_array($days) || count($days) === 0) return false;
    $first = $days[0] ?? null;
    return is_array($first) && isset($first['date']);
}

// Derive a compact availability summary from raw calendar days.
function summarizeAvailability(string $hid, array $days): array {
    $nextAvailable = null;
    $availableCount = 0;
    $compact = [];

    foreach ($days as $day) {
        $avail = $day['status']['available'] ?? false;
        if ($avail) {
            $availableCount++;
            if ($nextAvailable === null) $nextAvailable = $day['date'] ?? null;
        }
        $compact[] = [
            'date'      => $day['date'] ?? null,
            'available' => (bool) $avail,
            'reason'    => $day['status']['reason'] ?? null,
            'minStay'   => $day['min_stay'] ?? null,
        ];
    }

    return [
        'hospitableId'      => $hid,
        'availableToday'    => (bool) ($days[0]['status']['available'] ?? false),
        'nextAvailableDate' => $nextAvailable,
        'availableDays'     => $availableCount,
        'totalDays'         => count($days),
        'days'              => $compact,
    ];
}

// Consolidated availability for every unit in property-data.json that has a
// hospitableId, keyed by our unit id. Lazily cached: rebuilt only when the
// cached map is older than the TTL, otherwise served from disk. On a failed
// rebuild, the last good map is reused.
//
// Returns: [ unitId => ['nextAvailableDate' => 'YYYY-MM-DD'|null, 'availableToday' => bool], ... ]
function hospitableAvailabilityMap(): array {
    $ttl = defined('HOSPITABLE_CALENDAR_TTL') ? HOSPITABLE_CALENDAR_TTL : 3600;
    $cacheKey = 'availability_map';

    $fresh = readCache($cacheKey, $ttl);
    if (is_array($fresh) && isset($fresh['units'])) return $fresh['units'];

    $dataFile = __DIR__ . '/../assets/data/property-data.json';
    $store = json_decode(@file_get_contents($dataFile), true);

    $units = [];
    if (is_array($store) && !empty($store['properties'])) {
        [$start, $end] = calendarRange('', '');
        foreach ($store['properties'] as $prop) {
            foreach ($prop['units'] ?? [] as $unit) {
                $hid = $unit['hospitableId'] ?? null;
                if (!$hid) continue;
                $summary = summarizeAvailability($hid, fetchCalendarDays($hid, $start, $end));
                $units[$unit['id']] = [
                    'nextAvailableDate' => $summary['nextAvailableDate'],
                    'availableToday'    => $summary['availableToday'],
                ];
            }
        }
    }

    if (!empty($units)) {
        writeCache($cacheKey, ['refreshedAt' => date('c'), 'units' => $units]);
        return $units;
    }

    // Rebuild produced nothing (API down / no data) — reuse last good map if present.
    $stale = readCache($cacheKey, PHP_INT_MAX);
    if (is_array($stale) && isset($stale['units'])) return $stale['units'];
    return [];
}

// ─── Address matching (used by the HTTP endpoints) ────────────────────────────

function fetchAllProperties(): ?array {
    $cacheKey = 'all_properties';
    $cached = readCache($cacheKey, 86400);
    if ($cached !== null) return $cached;

    $all  = [];
    $page = 1;
    while (true) {
        $data = hospRequest("/properties?page={$page}&per_page=100");
        if ($data === null) return count($all) ? $all : null;

        $items = $data['data'] ?? [];
        foreach ($items as $item) $all[] = $item;

        $lastPage = $data['meta']['last_page'] ?? $data['meta']['total_pages'] ?? null;
        if ($lastPage === null || $page >= $lastPage) break;
        $page++;
    }

    writeCache($cacheKey, $all);
    return $all;
}

function findHospitableId(string $streetNum, string $unitLetter, array $properties, array $blocklist): ?string {
    $candidates = [];
    foreach ($properties as $prop) {
        if (in_array($prop['id'], $blocklist)) continue;

        $propStreet = $prop['address']['street'] ?? $prop['address']['line1'] ?? '';
        $propUnit   = strtoupper($prop['address']['number'] ?? $prop['address']['unit'] ?? '');

        if ($streetNum && strpos($propStreet, $streetNum) === false) continue;
        if ($unitLetter && $propUnit !== $unitLetter) continue;

        $candidates[] = $prop;
    }

    if (count($candidates) === 0) return null;
    if (count($candidates) === 1) return $candidates[0]['id'];

    if ($unitLetter) {
        foreach ($candidates as $c) {
            if (stripos($c['name'], $unitLetter) !== false) return $c['id'];
        }
    }

    return $candidates[0]['id'];
}
