<?php
// Shared Hospitable helpers: HTTP, local file cache, calendar + availability.
// Used by assets/scripts/data/property-data.php to merge live availability into
// the propertyData object every page reads.

require_once __DIR__ . '/../config/hospitable.php';

// All "today"/date math is in the properties' local time (Pensacola, FL). Without
// this PHP defaults to UTC, which rolls over to tomorrow at 7pm local — making the
// calendar window start a day late and "available today" read tomorrow's status.
date_default_timezone_set(defined('SITE_TIMEZONE') ? SITE_TIMEZONE : 'America/Chicago');

// ─── Cache helpers ────────────────────────────────────────────────────────────

function hospCacheDir(): string {
    $dir = __DIR__ . '/../cache/hospitable';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    return $dir;
}

function cacheFilePath(string $key): string {
    return hospCacheDir() . '/' . $key . '.json';
}

// Age of a cache entry in seconds, from the refreshedAt stamp written into the
// file itself. Every cache file carries its own timestamp, so the file is the
// source of truth about how current its data is: open it and you can see exactly
// when it was refreshed, and backdating that stamp forces a refetch.
//
// File dates are deliberately not consulted. Touching a file for any reason
// (editing it by hand, a deploy, an rsync) would silently grant its data another
// full TTL while the timestamp inside still claimed otherwise.
//
// Returns null when there is no usable stamp — such an entry cannot be shown to
// be current, so it is treated as expired and refetched.
function cacheAge(array $data): ?int {
    $stamped = isset($data['refreshedAt']) ? strtotime((string) $data['refreshedAt']) : false;
    return $stamped === false ? null : time() - $stamped;
}

function readCache(string $key, int $ttl): ?array {
    $file = cacheFilePath($key);
    if (!file_exists($file)) return null;
    $data = json_decode(file_get_contents($file), true);
    if (!is_array($data)) return null;
    $age = cacheAge($data);
    if ($age === null || $age > $ttl) return null;
    return $data;
}

// Writes $data stamped with refreshedAt. Callers pass only their payload; the
// stamp is applied here so no cache file can be written without one.
function writeCache(string $key, array $data): void {
    $file = cacheFilePath($key);
    $data = ['refreshedAt' => date('c')] + $data;
    // Atomic write: encode to a temp file then rename, so a concurrent reader
    // never sees a partially written (corrupt) cache file.
    $tmp = $file . '.tmp.' . getmypid();
    if (file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) !== false) {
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

// Cache key for a property's calendar. Deliberately keyed on the property alone,
// NOT on (id,start,end): the requested window is "today .. +365d", so a ranged key
// changed every midnight. That grew the cache without bound (a fresh set of files
// per day, forever) and — worse — made the stale fallback below useless, because
// after a rollover the new key had no prior entry to fall back to.
function calendarCacheKey(string $id): string {
    return 'calendar_' . preg_replace('/[^a-z0-9\-]/', '', $id);
}

// Fetch a property's calendar days, served from a local cache per property.
// Fresh within TTL -> serve. Else fetch -> verify integrity -> save atomically.
// On failure, reuse the last good cache instead of overwriting or returning empty.
function fetchCalendarDays(string $id, string $start, string $end): array {
    $ttl = defined('HOSPITABLE_CALENDAR_TTL') ? HOSPITABLE_CALENDAR_TTL : 3600;
    $cacheKey = calendarCacheKey($id);

    $fresh = readCache($cacheKey, $ttl);
    if (validCalendarDays($fresh['days'] ?? null)) return $fresh['days'];

    $data = hospRequest("/properties/{$id}/calendar?start_date={$start}&end_date={$end}");
    // Response shape: { data: { listing_id, provider, start_date, end_date, days: [...] } }
    $days = $data['data']['days'] ?? $data['data'] ?? $data['days'] ?? null;

    if (validCalendarDays($days)) {
        writeCache($cacheKey, ['start' => $start, 'end' => $end, 'days' => $days]);
        return $days;
    }

    // API unreachable/invalid: keep serving the last good calendar. It may start
    // before today; summarizeAvailability() trims past days, so that is safe.
    $stale = readCache($cacheKey, PHP_INT_MAX);
    if (validCalendarDays($stale['days'] ?? null)) return $stale['days'];

    return [];
}

// Integrity check: a real calendar is a non-empty list of day objects with dates.
function validCalendarDays($days): bool {
    if (!is_array($days) || count($days) === 0) return false;
    $first = $days[0] ?? null;
    return is_array($first) && isset($first['date']);
}

// Derive a compact availability summary from raw calendar days.
// nextAvailableDate is simply the first day Hospitable flags as available.
// $today is injectable so the date logic can be tested without freezing the clock.
function summarizeAvailability(string $hid, array $days, ?string $today = null): array {
    // Cached calendars can start before today (stale fallback, or a fetch that
    // straddled midnight). Anything in the past is not availability.
    $today = $today ?? date('Y-m-d');
    $days = array_values(array_filter($days, fn($d) => ($d['date'] ?? '') >= $today));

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

    // Must be today specifically, not just the first day left after trimming — a
    // calendar can start tomorrow, and then $days[0] describes tomorrow.
    $availableToday = ($days[0]['date'] ?? null) === $today
        && (bool) ($days[0]['status']['available'] ?? false);

    return [
        'hospitableId'      => $hid,
        'availableToday'    => $availableToday,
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
        writeCache($cacheKey, ['units' => $units]);
        return $units;
    }

    // Rebuild produced nothing (API down / no data) — reuse last good map if present.
    $stale = readCache($cacheKey, PHP_INT_MAX);
    if (is_array($stale) && isset($stale['units'])) return $stale['units'];
    return [];
}
