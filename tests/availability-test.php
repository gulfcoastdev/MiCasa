<?php
// Tests for the Hospitable availability date logic — the code that decides which
// move-in date each unit advertises. Pure functions only: no network, no cache
// writes, no server. Run with:
//
//   php tests/availability-test.php
//
// The Playwright specs in this directory cover the rendered pages; this covers the
// date math underneath them, which is the part that is expensive to get wrong.

require_once __DIR__ . '/../lib/hospitable.php';

$passed = 0;
$failed = [];

function check(string $name, $actual, $expected): void {
    global $passed, $failed;
    if ($actual === $expected) {
        $passed++;
        return;
    }
    $failed[] = sprintf(
        "  %s\n    expected: %s\n    actual:   %s",
        $name,
        var_export($expected, true),
        var_export($actual, true)
    );
}

// Build a calendar day in the shape Hospitable returns.
function day(string $date, bool $available, string $reason = 'AVAILABLE', int $minStay = 28): array {
    return [
        'date'     => $date,
        'min_stay' => $minStay,
        'status'   => ['reason' => $reason, 'available' => $available],
    ];
}

// Consecutive days from $start: $pattern is a string of 'A' (available) / 'X' (not).
function calendar(string $start, string $pattern): array {
    $days = [];
    $ts = strtotime($start);
    foreach (str_split($pattern) as $i => $c) {
        $date = date('Y-m-d', strtotime("+{$i} days", $ts));
        $days[] = $c === 'A'
            ? day($date, true, 'AVAILABLE')
            : day($date, false, 'RESERVED');
    }
    return $days;
}

// ─── nextAvailableDate ───────────────────────────────────────────────────────

$s = summarizeAvailability('u', calendar('2026-07-23', 'XXXXAAAA'), '2026-07-23');
check('first available day is reported', $s['nextAvailableDate'], '2026-07-27');
check('available day count', $s['availableDays'], 4);
check('total day count', $s['totalDays'], 8);

$s = summarizeAvailability('u', calendar('2026-07-23', 'XXXXXXXX'), '2026-07-23');
check('fully booked reports null', $s['nextAvailableDate'], null);
check('fully booked is not available today', $s['availableToday'], false);

$s = summarizeAvailability('u', [], '2026-07-23');
check('empty calendar reports null', $s['nextAvailableDate'], null);
check('empty calendar is not available today', $s['availableToday'], false);

// A short gap between bookings is still advertised — min_stay is deliberately
// not considered. Locking this in so it cannot change silently.
$s = summarizeAvailability('u', calendar('2026-07-23', 'XXAAAXXXXX'), '2026-07-23');
check('short gap between bookings is reported', $s['nextAvailableDate'], '2026-07-25');

// ─── availableToday ──────────────────────────────────────────────────────────

$s = summarizeAvailability('u', calendar('2026-07-23', 'AAAA'), '2026-07-23');
check('open today is available now', $s['availableToday'], true);
check('open today reports today', $s['nextAvailableDate'], '2026-07-23');

$s = summarizeAvailability('u', calendar('2026-07-23', 'XAAA'), '2026-07-23');
check('booked today is not available now', $s['availableToday'], false);

// Regression: the calendar window can start after today (a fetch that straddled
// midnight). $days[0] then describes tomorrow and must not be read as today.
$s = summarizeAvailability('u', calendar('2026-07-24', 'AAAA'), '2026-07-23');
check('calendar starting tomorrow is not available today', $s['availableToday'], false);
check('calendar starting tomorrow reports tomorrow', $s['nextAvailableDate'], '2026-07-24');

// ─── past days are trimmed ───────────────────────────────────────────────────

// Regression: a stale cache served after a failed fetch starts before today.
// Yesterday being open must never surface as today's availability.
$stale = calendar('2026-07-20', 'AAAXXXAA');
$s = summarizeAvailability('u', $stale, '2026-07-23');
check('past days excluded from total', $s['totalDays'], 5);
check('past availability is not reported', $s['nextAvailableDate'], '2026-07-26');
check('past open day does not mark available today', $s['availableToday'], false);

// Real-world shape (Rebecca B, 2026-07-23): reserved through checkout, then
// blocked out — no gap, next opening months later.
$rebeccaB = array_merge(
    calendar('2026-07-23', str_repeat('X', 18)),  // reserved through 2026-08-09
    calendar('2026-08-10', str_repeat('X', 80)),  // blocked from 2026-08-10
    calendar('2026-10-29', str_repeat('A', 30))
);
$s = summarizeAvailability('u', $rebeccaB, '2026-07-23');
check('reserved-then-blocked reports the later opening', $s['nextAvailableDate'], '2026-10-29');
check('reserved-then-blocked is not available today', $s['availableToday'], false);

// ─── cache key stability ─────────────────────────────────────────────────────

// Regression: the key used to include the date range, so it changed at midnight —
// a new cache file every day, forever, and the stale fallback never had a hit.
check(
    'cache key does not vary with the date window',
    calendarCacheKey('36c49551-aefc-4b47-88de-3c70d65dceda'),
    'calendar_36c49551-aefc-4b47-88de-3c70d65dceda'
);

// ─── calendar window ─────────────────────────────────────────────────────────

[$start, $end] = calendarRange('', '');
check('window starts today in local time', $start, date('Y-m-d'));
check('window spans a year', $end, date('Y-m-d', strtotime('+365 days')));
check('site runs in the properties\' timezone', date_default_timezone_get(), 'America/Chicago');

[$start, $end] = calendarRange('garbage', '2027-01-01');
check('invalid start falls back to today', $start, date('Y-m-d'));
check('valid end is preserved', $end, '2027-01-01');

// ─── cache freshness comes from refreshedAt, not filemtime ───────────────────

// Namespaced key so these never touch a real cached calendar.
$key  = '__test_cache_' . getmypid();
$path = cacheFilePath($key);

writeCache($key, ['units' => ['x' => 1]]);
$written = json_decode(file_get_contents($path), true);

check('writeCache stamps refreshedAt', isset($written['refreshedAt']), true);
check('writeCache preserves the payload', $written['units'], ['x' => 1]);
check('a just-written entry reads back as fresh', readCache($key, 3600)['units'] ?? null, ['x' => 1]);

// The point of the change: the stamp inside the file decides, so backdating it
// expires the entry even though the file was modified a moment ago.
file_put_contents($path, json_encode([
    'refreshedAt' => date('c', time() - 7200),
    'units'       => ['x' => 1],
]));
check('backdated refreshedAt expires the entry', readCache($key, 3600), null);
check('...even though filemtime is now', time() - filemtime($path) < 5, true);
check('a long enough TTL still serves it', readCache($key, PHP_INT_MAX)['units'] ?? null, ['x' => 1]);

// Regression: filemtime-based expiry meant editing a file by hand (or a deploy
// touching it) silently granted the stale data another full TTL.
file_put_contents($path, json_encode([
    'refreshedAt' => date('c', time() - 7200),
    'units'       => ['edited' => true],
]));
touch($path);
check('touching a file does not refresh its data', readCache($key, 3600), null);

// An entry with no stamp cannot be shown to be current, so it is refetched
// rather than trusted. File dates are never consulted, at any TTL.
file_put_contents($path, json_encode(['units' => ['unstamped' => true]]));
check('unstamped entry is treated as expired', readCache($key, 3600), null);
check('unstamped entry is expired even at max TTL', readCache($key, PHP_INT_MAX), null);
check('unparseable stamp is treated as expired', cacheAge(['refreshedAt' => 'not a date']), null);

// Corrupt JSON must not be served as if it were data.
file_put_contents($path, '{ not json');
check('corrupt cache file reads as null', readCache($key, 3600), null);

check('missing cache entry reads as null', readCache('__test_absent_' . getmypid(), 3600), null);

@unlink($path);

// ─── report ──────────────────────────────────────────────────────────────────

if ($failed) {
    echo "FAILED (" . count($failed) . " of " . ($passed + count($failed)) . ")\n\n";
    echo implode("\n\n", $failed) . "\n";
    exit(1);
}
echo "ok — {$passed} assertions passed\n";
