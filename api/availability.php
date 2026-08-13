<?php
// GET /api/v1/availability  —  what is open, across every unit.
// GET /api/v1/availability?unit=<id|slug>&startDate=&endDate=  —  day by day.
//
// Availability comes from the live booking calendar and is cached briefly;
// meta.availability reports when it was last refreshed and whether that is now
// stale, so a consumer can always state how current its answer is.
//
// `live: false` is the distinction that matters. It means the unit has no
// booking calendar at all, so a null date is UNKNOWN — not fully booked. Those
// two must never be flattened into one answer.

require_once __DIR__ . '/../lib/api.php';

apiBegin();

$start = apiDateParam('startDate');
$end   = apiDateParam('endDate');

if ($start !== null && $end !== null && $end < $start) {
    apiFail(400, 'invalid_parameter',
        "endDate ($end) is before startDate ($start).");
}

// ── One unit: the day-level calendar ─────────────────────────────────────────
if (($requested = apiStringParam('unit')) !== null) {
    $unit     = apiRequireUnit($requested);
    $calendar = unitCalendar($unit['id'], $start, $end);

    if ($calendar === null) {
        apiSend('availability', [
            'unitId'          => $unit['id'],
            'unitName'        => $unit['name'],
            'url'             => $unit['url'],
            'hasLiveCalendar' => false,
            'availability'    => $unit['availability'],
            'message'         => 'This unit has no live booking calendar, so day-level availability is unknown — which is not the same as unavailable. Contact Mi Casa Rentals to check these dates.',
            'contact'         => rentalCatalog()['contact'],
        ]);
    }

    apiSend('availability', ['hasLiveCalendar' => true, 'url' => $unit['url']] + $calendar);
}

// ── No unit named: the portfolio summary ─────────────────────────────────────
$units = rentalUnits();
$rows  = array_map(fn(array $u) => [
    'unitId'       => $u['id'],
    'unitName'     => $u['name'],
    'propertyId'   => $u['propertyId'],
    'propertyName' => $u['propertyName'],
    'url'          => $u['url'],
    'bedrooms'     => $u['bedrooms'],
    'rent'         => $u['rent']['amount'],
] + $u['availability'], $units);

apiSend('availability', [
    'count'           => count($rows),
    'availableNow'    => count(array_filter($rows, fn($r) => $r['availableNow'])),
    'withLiveCalendar' => count(array_filter($rows, fn($r) => $r['live'])),
    'note'            => 'Pass ?unit=<id> for a day-by-day calendar. A unit with live=false has no booking calendar, so its null date means unknown rather than booked.',
    'units'           => $rows,
]);
