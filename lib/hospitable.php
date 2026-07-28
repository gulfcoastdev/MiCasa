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

// Run several Hospitable GETs concurrently.
//
// Takes [ key => path ], returns [ key => decoded body | null ] with the same keys.
// Concurrent because these calls are the whole cost of a refresh: one request per
// unit, ~2s each. Run in sequence that is ~20s on whichever page load finds the
// map expired; run together it is as slow as the single slowest request.
//
// A request that fails (transport error, non-2xx, unparseable body) yields null
// for its key. It never throws and never blocks the others.
function hospRequestMulti(array $pathsByKey): array {
    if (!$pathsByKey) return [];

    $mh = curl_multi_init();
    $handles = [];
    foreach ($pathsByKey as $key => $path) {
        $ch = curl_init(HOSPITABLE_BASE_URL . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . HOSPITABLE_PAT,
                'Accept: application/json',
            ],
        ]);
        curl_multi_add_handle($mh, $ch);
        $handles[$key] = $ch;
    }

    do {
        $status = curl_multi_exec($mh, $running);
        // Block until something happens rather than spinning on the CPU.
        if ($running) curl_multi_select($mh, 1.0);
    } while ($running && $status === CURLM_OK);

    $out = [];
    foreach ($handles as $key => $ch) {
        $body = curl_multi_getcontent($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $decoded = ($body !== null && $code >= 200 && $code < 300) ? json_decode((string) $body, true) : null;
        $out[$key] = is_array($decoded) ? $decoded : null;
        curl_multi_remove_handle($mh, $ch);
    }
    curl_multi_close($mh);

    return $out;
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

// Fetch calendars for several properties at once, saving each result.
// Returns [ propertyId => days[] ], one entry per requested id.
//
// This always calls the API — it has no TTL of its own. Freshness is decided in
// one place only: availability_map.json. This runs solely when that map has
// expired, so a second TTL here would just mean a backdated map appeared to do
// nothing (it would rebuild from calendars that considered themselves current).
//
// The saved calendars are therefore a failure fallback, not a TTL cache: if the
// API is unreachable we keep serving the last good copy rather than dropping to
// "Inquire for availability". The fallback is per property, so one failed request
// cannot discard the other units' fresh data.
function fetchCalendars(array $ids, string $start, string $end): array {
    $paths = [];
    foreach ($ids as $id) {
        $paths[$id] = "/properties/{$id}/calendar?start_date={$start}&end_date={$end}";
    }
    $responses = hospRequestMulti($paths);

    $out = [];
    foreach ($ids as $id) {
        $data = $responses[$id] ?? null;
        // Response shape: { data: { listing_id, provider, start_date, end_date, days: [...] } }
        $days = $data['data']['days'] ?? $data['data'] ?? $data['days'] ?? null;

        if (validCalendarDays($days)) {
            writeCache(calendarCacheKey($id), ['start' => $start, 'end' => $end, 'days' => $days]);
            $out[$id] = $days;
            continue;
        }

        // It may start before today; summarizeAvailability() trims past days.
        $stale = readCache(calendarCacheKey($id), PHP_INT_MAX);
        $out[$id] = validCalendarDays($stale['days'] ?? null) ? $stale['days'] : [];
    }

    return $out;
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

        // Collect every linked unit first, then fetch all their calendars in one
        // concurrent batch — one request per unit issued in sequence made this
        // rebuild take as long as the sum of every call.
        $hidByUnit = [];
        foreach ($store['properties'] as $prop) {
            foreach ($prop['units'] ?? [] as $unit) {
                if (!empty($unit['hospitableId'])) $hidByUnit[$unit['id']] = $unit['hospitableId'];
            }
        }

        $calendars = fetchCalendars(array_values(array_unique($hidByUnit)), $start, $end);

        foreach ($hidByUnit as $unitId => $hid) {
            $summary = summarizeAvailability($hid, $calendars[$hid] ?? []);
            $units[$unitId] = [
                'nextAvailableDate' => $summary['nextAvailableDate'],
                'availableToday'    => $summary['availableToday'],
            ];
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
