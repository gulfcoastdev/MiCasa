<?php
// Tests for the building-level iCalendar feeds.
//
//   php tests/ical-test.php
//
// A busy feed is acted on directly: a channel manager reads an event and stops
// taking bookings for that date. So the two ways to be wrong are not symmetric,
// and both are pinned here.
//
//   - Publishing a block that is not real costs a booking. That is why a day
//     nobody can vouch for produces NO event, and why a date past the edge of a
//     calendar's coverage is unknown rather than booked.
//   - Missing a block risks a double-booking. That is why the pooling rule is
//     exact: one open unit opens the building, and nothing less does.
//
// The roll-up runs on fixtures rather than the live calendar, so these assertions
// mean the same thing tomorrow. The endpoint's HTTP behaviour is covered in
// tests/api-test.php.

require_once __DIR__ . '/harness.php';
require_once __DIR__ . '/../lib/ical.php';

// A resolved unit as icalPropertyAvailability() hands it to the roll-up.
// $open is a list of dates; everything else in the window is booked.
function fixtureUnit(string $name, array $open, string $source = 'live',
                     ?string $from = null, ?string $to = null): array {
    return [
        'id'         => strtolower(str_replace(' ', '-', $name)),
        'name'       => $name,
        'source'     => $source,
        'open'       => array_fill_keys($open, true),
        'coversFrom' => $from,
        'coversTo'   => $to,
    ];
}

// ─── Pooling: one open unit opens the building ───────────────────────────────

$window = ['2026-03-01', '2026-03-05'];
$all    = ['2026-03-01', '2026-03-02', '2026-03-03', '2026-03-04', '2026-03-05'];

$oneOpen = icalRollUp([
    fixtureUnit('A', []),
    fixtureUnit('B', []),
    fixtureUnit('C', ['2026-03-03']),   // the only open unit, on one day
    fixtureUnit('D', []),
], ...$window);

check('one open unit splits the block in two', count($oneOpen['blocked']), 2);
check('...the block before it ends the day before', $oneOpen['blocked'][0]['end'], '2026-03-02');
check('...and the block after starts the day after', $oneOpen['blocked'][1]['start'], '2026-03-04');
check('the open day is counted', $oneOpen['openDays'], 1);

$everyoneBooked = icalRollUp([fixtureUnit('A', []), fixtureUnit('B', [])], ...$window);
check('all units booked blocks the whole window', count($everyoneBooked['blocked']), 1);
check('...from the first day', $everyoneBooked['blocked'][0]['start'], '2026-03-01');
check('...to the last', $everyoneBooked['blocked'][0]['end'], '2026-03-05');

$oneFree = icalRollUp([fixtureUnit('A', []), fixtureUnit('B', $all)], ...$window);
check('a single always-open unit blocks nothing', $oneFree['blocked'], []);
check('...and every day counts as open', $oneFree['openDays'], 5);

// ─── Unknown is never booked ─────────────────────────────────────────────────

$noData = icalRollUp([
    fixtureUnit('A', [], 'unknown'),
    fixtureUnit('B', [], 'unknown'),
], ...$window);
check('a building with no data publishes no events', $noData['blocked'], []);
check('...and reports that nothing is known', $noData['unitsWithData'], 0);

$partial = icalRollUp([
    fixtureUnit('A', []),                // known booked
    fixtureUnit('B', [], 'unknown'),     // no calendar at all
], ...$window);
check('a known booking still blocks alongside an unknown unit', count($partial['blocked']), 1);
check('...naming only the unit actually booked', $partial['blocked'][0]['bookedUnits'], ['A']);
check('...and disclosing the one it could not verify', $partial['blocked'][0]['unknownUnits'], ['B']);

// Past the end of a calendar's coverage, its silence is not a booking. This is
// the bug that published four months of invented blocks for a window that ran
// past the fetched year.
$beyond = icalRollUp([
    fixtureUnit('A', ['2026-03-01'], 'live', '2026-03-01', '2026-03-02'),
    fixtureUnit('B', [],             'live', '2026-03-01', '2026-03-02'),
], ...$window);
check('coverage ends the blocking', count($beyond['blocked']), 1);
check('...on the last covered day', $beyond['blocked'][0]['end'], '2026-03-02');
check('...and starts it on the first booked one', $beyond['blocked'][0]['start'], '2026-03-02');

// ─── Runs merge only where the reason is identical ───────────────────────────

// A is booked all week. B is booked too, but only through the 3rd — past that its
// calendar says nothing. The building stays blocked throughout (A alone is enough)
// while the REASON changes on the 4th, so this must publish two events, not one
// merged event claiming more certainty than the second half has.
$reasons = icalRollUp([
    fixtureUnit('A', []),
    fixtureUnit('B', [], 'live', '2026-03-01', '2026-03-03'),
], ...$window);
check('a run splits when the explanation changes', count($reasons['blocked']), 2);
check('...the certain half runs to the end of coverage', $reasons['blocked'][0]['end'], '2026-03-03');
check('...naming both booked units', $reasons['blocked'][0]['bookedUnits'], ['A', 'B']);
check('...the second half starts after it', $reasons['blocked'][1]['start'], '2026-03-04');
check('...blaming only the unit still known booked', $reasons['blocked'][1]['bookedUnits'], ['A']);
check('...and flagging the other as unverified', $reasons['blocked'][1]['unknownUnits'], ['B']);
// Adjacent runs must not overlap, or a subscriber sees the same day twice.
checkTrue('the runs do not overlap', $reasons['blocked'][0]['end'] < $reasons['blocked'][1]['start']);

// ─── TEXT escaping (RFC 5545 §3.3.11) ────────────────────────────────────────

check('a comma is escaped',     icalEscape('a, b'),      'a\, b');
check('a semicolon is escaped', icalEscape('a; b'),      'a\; b');
check('a newline is escaped',   icalEscape("a\nb"),      'a\nb');
check('a CRLF is one escape',   icalEscape("a\r\nb"),    'a\nb');
// The backslash must be escaped first, or it re-escapes the escapes.
check('a backslash is escaped once', icalEscape('a\\b'), 'a\\\\b');

// ─── Line folding (RFC 5545 §3.1) ────────────────────────────────────────────

$long   = 'DESCRIPTION:' . str_repeat('x', 200);
$folded = icalFold($long);
foreach (explode("\r\n", $folded) as $i => $line) {
    checkTrue("folded line $i is within 75 octets", strlen($line) <= 75);
    if ($i > 0) checkTrue("continuation line $i is marked", str_starts_with($line, ' '));
}
// Unfolding must give back exactly what went in — a fold that loses or adds a
// character corrupts the value it was meant to preserve.
check('unfolding restores the line', str_replace("\r\n ", '', $folded), $long);

// A multi-byte character must not be split across a fold boundary.
$utf8   = 'X-WR-CALDESC:' . str_repeat('é·', 60);
$folded = icalFold($utf8);
foreach (explode("\r\n", $folded) as $i => $line) {
    checkTrue("multi-byte fold line $i is within 75 octets", strlen($line) <= 75);
}
check('unfolding restores multi-byte text', str_replace("\r\n ", '', $folded), $utf8);
checkTrue('no character was cut in half', mb_check_encoding(str_replace("\r\n ", '', $folded), 'UTF-8'));

$short = 'VERSION:2.0';
check('a short line is left alone', icalFold($short), $short);

// ─── DTEND is exclusive ──────────────────────────────────────────────────────
//
// An all-day event ends the day AFTER its last day. Getting this wrong drops the
// final day of every block — a date sold twice.
check('DTEND is the day after', icalDayAfter('2026-03-05'), '20260306');
check('...across a month boundary', icalDayAfter('2026-03-31'), '20260401');
check('...across a leap day', icalDayAfter('2028-02-28'), '20280229');
check('...across a year boundary', icalDayAfter('2026-12-31'), '20270101');

// ─── The assembled document ──────────────────────────────────────────────────

$property = [
    'id'      => 'test-building',
    'name'    => 'Test Building, Inc.',
    'address' => ['number' => '1810', 'street' => 'W Gadsden St'],
    'units'   => [],
];
$ics = icalBuildingCalendar($property, $everyoneBooked, '20260301T000000Z');

checkContains('the document opens as a calendar', $ics, "BEGIN:VCALENDAR\r\n");
checkContains('it declares iCalendar 2.0', $ics, "VERSION:2.0\r\n");
checkContains('it is a published calendar', $ics, "METHOD:PUBLISH\r\n");
checkContains('it closes', $ics, "END:VCALENDAR\r\n");
checkContains('the event is an all-day DTSTART', $ics, 'DTSTART;VALUE=DATE:20260301');
checkContains('the event is an all-day DTEND', $ics, 'DTEND;VALUE=DATE:20260306');
checkContains('the event reads as unavailable', $ics, 'SUMMARY:Not available');
checkContains('the event blocks time', $ics, 'TRANSP:OPAQUE');

// Every line must end CRLF — a bare LF is the single most common reason an
// otherwise valid feed is rejected on import.
checkTrue('every line ends CRLF', preg_match('/(?<!\r)\n/', $ics) === 0);

// The UID has to be stable across refreshes, or a subscriber accumulates a
// duplicate event on every poll instead of updating the one it has.
$again = icalBuildingCalendar($property, $everyoneBooked, '20991231T235959Z');
preg_match('/^UID:(.+)$/m', $ics,   $first);
preg_match('/^UID:(.+)$/m', $again, $second);
check('the UID is stable across refreshes', $first[1], $second[1]);
checkContains('the UID carries the building and dates', $first[1], 'blocked-test-building-20260301-20260305');

// The house number is what tells two buildings on the same street apart.
checkContains('the calendar is named by street address', $ics, 'X-WR-CALNAME:1810 W Gadsden St');

// ─── Labels ──────────────────────────────────────────────────────────────────

check('a label is number + street',
    icalBuildingLabel(['address' => ['number' => '1918', 'street' => 'W Gadsden St']]),
    '1918 W Gadsden St');
check('a missing number falls back to the street',
    icalBuildingLabel(['address' => ['street' => 'W Gadsden St']]),
    'W Gadsden St');
check('a missing address falls back to the name',
    icalBuildingLabel(['name' => 'Somewhere']),
    'Somewhere');

testReport('ical');
