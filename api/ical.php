<?php
// GET /api/v1/calendar.ics?property=<id|slug>  —  one building's availability as
//                                                 a subscribable iCalendar feed.
// GET /api/v1/calendar.ics                     —  JSON index of every feed.
//
// A VEVENT means the building is NOT available. That is the polarity every
// calendar importer assumes, so it is the polarity published here: a date with
// no event is open. Feeds are per BUILDING and pooled — a day is blocked only
// when every unit in it is booked — which also means the feed never discloses
// which unit is free, only that the address has something.
//
// This is the one endpoint whose success body is not the JSON envelope. Errors
// still are; apiFail() restores the JSON content type for exactly that reason.

require_once __DIR__ . '/../lib/api.php';
require_once __DIR__ . '/../lib/ical.php';

// Read before apiBegin(), because the parameter decides the content type: the
// feed is text/calendar, the index is JSON like every other endpoint.
$requested = apiStringParam('property');

apiBegin($requested === null
    ? 'application/json; charset=utf-8'
    : 'text/calendar; charset=utf-8');

$start = apiDateParam('startDate') ?? date('Y-m-d');
$end   = apiDateParam('endDate')   ?? date('Y-m-d', strtotime('+' . ICAL_WINDOW_DAYS . ' days'));

if ($end < $start) {
    apiFail(400, 'invalid_parameter', "endDate ($end) is before startDate ($start).");
}

// ── No property named: the index of feeds ────────────────────────────────────
if ($requested === null) {
    $feeds = [];
    foreach (rentalCatalog()['properties'] as $property) {
        $summary = icalPropertyAvailability($property, $start, $end);
        $feeds[] = [
            'propertyId'   => $property['id'],
            'propertyName' => $property['name'],
            'address'      => icalBuildingLabel($property),
            'feedUrl'      => apiEndpointUrl('ical') . '?property=' . rawurlencode($property['id']),
            'units'        => count($summary['units']),
            'unitsWithLiveCalendar' => count(array_filter($summary['units'], fn($u) => $u['source'] === 'live')),
            'openDays'     => $summary['openDays'],
            'blockedRuns'  => count($summary['blocked']),
            'publishable'  => $summary['unitsWithData'] > 0,
        ];
    }

    apiSend('ical', [
        'window'     => ['startDate' => $start, 'endDate' => $end],
        'polarity'   => 'An event means the building is NOT available. A date with no event has at least one unit open.',
        'granularity'=> 'Per building, not per unit. Days are pooled across the units at an address; the feed never says which unit is free.',
        'usage'      => 'Subscribe to a feedUrl from Google Calendar, Apple Calendar, Airbnb, Vrbo or any channel manager. It refreshes hourly.',
        'count'      => count($feeds),
        'feeds'      => $feeds,
    ]);
}

// ── One property: the feed ───────────────────────────────────────────────────
$property = apiRequireProperty($requested);
$summary  = icalPropertyAvailability($property, $start, $end);

// Nothing to go on for ANY unit here — neither a live calendar nor an authored
// move-in date. Publishing that as a year of blocked dates would be inventing
// the one answer a subscriber acts on, so say so instead.
if ($summary['unitsWithData'] === 0) {
    header('Retry-After: 3600');
    apiFail(503, 'availability_unavailable',
        "No availability data is currently known for any unit at \"{$property['id']}\", so no calendar can be published. "
        . 'An empty or fully-blocked feed would both be wrong. Retry shortly, or contact Mi Casa Rentals.',
        [
            'propertyId' => $property['id'],
            'units'      => $summary['units'],
            'contact'    => rentalCatalog()['contact'],
        ]);
}

$stamp = gmdate('Ymd\THis\Z');
$body  = icalBuildingCalendar($property, $summary, $stamp);

// Hash the body with DTSTAMP removed. DTSTAMP moves on every request, so hashing
// the body as-sent would make every ETag unique and every conditional request a
// full download — the opposite of the point.
$etag = 'W/"' . substr(sha1(preg_replace('/^DTSTAMP:.*$/m', '', $body)), 0, 27) . '"';

header('ETag: ' . $etag);
header('Cache-Control: public, max-age=' . API_CACHE_SECONDS);
header('Content-Disposition: inline; filename="' . ($property['slug'] ?? $property['id']) . '.ics"');

if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
    http_response_code(304);
    exit;
}

http_response_code(200);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') echo $body;
exit;
