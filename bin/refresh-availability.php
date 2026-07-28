<?php
// Manually refresh the local Hospitable calendar cache and show what the site
// will display for each unit.
//
//   php bin/refresh-availability.php            # refresh anything older than the TTL
//   php bin/refresh-availability.php --force    # refetch everything now
//
// The site does not depend on this script: pages refresh the cache themselves once
// it passes HOSPITABLE_CALENDAR_TTL. Use this to push a change made in Hospitable
// live immediately, or to check what availability the site is deriving.

require_once __DIR__ . '/../lib/hospitable.php';

$force = in_array('--force', $argv, true);

if ($force) {
    // Expire both the per-unit calendars and the derived map so everything refetches.
    foreach (glob(hospCacheDir() . '/*.json') ?: [] as $f) @unlink($f);
    echo "forced: cleared cache\n";
}

$dataFile = __DIR__ . '/../assets/data/property-data.json';
$store = json_decode(@file_get_contents($dataFile), true);
if (!is_array($store) || empty($store['properties'])) {
    fwrite(STDERR, "cannot read property data at {$dataFile}\n");
    exit(1);
}

[$start, $end] = calendarRange('', '');
echo "window {$start} .. {$end}\n";

// Every linked unit's calendar in one concurrent batch.
$hidByUnit = [];
foreach ($store['properties'] as $property) {
    foreach ($property['units'] ?? [] as $unit) {
        if (!empty($unit['hospitableId'])) $hidByUnit[$unit['id']] = $unit['hospitableId'];
    }
}
$began = microtime(true);
$calendars = fetchCalendars(array_values(array_unique($hidByUnit)), $start, $end);
printf("fetched %d calendars in %.1fs\n\n", count($calendars), microtime(true) - $began);

$failed = 0;
foreach ($store['properties'] as $property) {
    foreach ($property['units'] ?? [] as $unit) {
        $hid = $hidByUnit[$unit['id']] ?? null;
        if (!$hid) {
            printf("%-18s  no hospitableId — shows \"Inquire for availability\"\n", $unit['id']);
            continue;
        }
        $summary = summarizeAvailability($hid, $calendars[$hid] ?? []);
        if ($summary['totalDays'] === 0) {
            $failed++;
            printf("%-18s  FAILED (no calendar data)\n", $unit['id']);
            continue;
        }
        printf(
            "%-18s  %-24s (%d of %d days open)\n",
            $unit['id'],
            $summary['availableToday'] ? 'available now' : ($summary['nextAvailableDate'] ?? 'no availability'),
            $summary['availableDays'],
            $summary['totalDays']
        );
    }
}

// Rebuild the derived map the site actually reads.
@unlink(cacheFilePath('availability_map'));
$units = hospitableAvailabilityMap();
echo "availability map rebuilt: " . count($units) . " unit(s)\n";

exit($failed > 0 ? 1 : 0);
