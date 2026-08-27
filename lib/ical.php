<?php
// Building-level availability as iCalendar (RFC 5545), for /api/ical.php.
//
// The feeds this builds are BUSY feeds, which is the only thing an importer
// (Airbnb, Vrbo, Hospitable, Google Calendar) reliably understands: a VEVENT
// means "not available", and a date with no event is bookable. That polarity is
// the whole contract — inverting it would publish our vacancies as blocked.
//
// One feed per BUILDING, not per unit. A building is a pool: it can take a
// booking as long as any one of its units is open, so a day is blocked only when
// EVERY unit in it is booked. Rebecca Street with three of four units booked is
// still an available building, and its feed says nothing about that day.
//
// Two things this deliberately refuses to do:
//
//   1. Flatten "unknown" into "booked". A unit with no calendar data at all is
//      not a booked unit. It cannot prove a day is open, so it does not count
//      toward availability, but it is tracked separately and named in the event
//      description — and if NO unit in a building has usable data, the caller is
//      told so instead of being handed a year of fabricated blocked dates.
//   2. Read availability off the merged store for units Hospitable does not
//      know. getPropertyStore() overwrites availableDate for every unit from the
//      live map, so an unlinked unit's hand-authored date is null by the time it
//      reaches the canonical model. The authored file is re-read here for
//      exactly those units.

require_once __DIR__ . '/rental-model.php';

const ICAL_PRODID       = '-//Mi Casa Rentals//Building Availability//EN';
const ICAL_WINDOW_DAYS  = 365;
const ICAL_REFRESH      = 'PT1H';   // matches HOSPITABLE_CALENDAR_TTL

// ─── Authored (pre-merge) availability ───────────────────────────────────────

// The hand-authored availability for every unit, keyed by unit id:
// ['status' => string|null, 'availableDate' => 'YYYY-MM-DD'|null].
//
// Read straight from the authoring file rather than getPropertyStore(), which
// has already replaced these fields with the Hospitable answer. For a linked
// unit that replacement is what we want; for an unlinked one it discards the
// only availability we have.
function icalAuthoredAvailability(): array {
    static $authored = null;
    if ($authored !== null) return $authored;

    $file = __DIR__ . '/../assets/data/property-data.json';
    $data = json_decode((string) @file_get_contents($file), true);

    $authored = [];
    foreach ($data['properties'] ?? [] as $property) {
        foreach ($property['units'] ?? [] as $unit) {
            if (empty($unit['id'])) continue;
            $authored[$unit['id']] = [
                'status'        => $unit['status'] ?? null,
                'availableDate' => $unit['availableDate'] ?? null,
            ];
        }
    }
    return $authored;
}

// ─── Per-unit availability over a window ─────────────────────────────────────

// Which days in [$start, $end] one unit is open, and where that answer came from.
//
// Returns ['source' => 'live'|'static'|'unknown', 'open' => ['YYYY-MM-DD' => true],
//          'coversFrom' => 'YYYY-MM-DD'|null, 'coversTo' => 'YYYY-MM-DD'|null].
//
// 'unknown' means we have nothing to go on — the caller must not read its empty
// open-set as "booked all year".
//
// coversFrom/coversTo bound what the answer is actually about. A live calendar is
// fetched a year ahead, so a caller asking past that gets days the source never
// described; outside the covered span the unit is unknown, NOT booked. Without
// this, asking for endDate two years out published a year of invented bookings.
// null/null means the source speaks for the whole window.
function icalUnitOpenDays(array $unit, string $start, string $end): array {
    $unknown = ['source' => 'unknown', 'open' => [], 'coversFrom' => null, 'coversTo' => null];

    // A linked unit: the live calendar, already cached and windowed.
    if (!empty($unit['availability']['live'])) {
        $calendar = unitCalendar($unit['id'], $start, $end);
        $days     = $calendar['days'] ?? [];
        if ($days === []) return $unknown;   // never fetched — not the same as booked

        $open  = [];
        $dates = array_values(array_filter(array_column($days, 'date')));
        foreach ($days as $day) {
            if (!empty($day['available']) && !empty($day['date'])) $open[$day['date']] = true;
        }
        if ($dates === []) return $unknown;

        return [
            'source'     => 'live',
            'open'       => $open,
            'coversFrom' => min($dates),
            'coversTo'   => max($dates),
        ];
    }

    // An unlinked unit: the authored move-out date, treated as "booked until then".
    $authored = icalAuthoredAvailability()[$unit['id']] ?? null;
    if ($authored === null) return $unknown;

    $status = strtolower((string) ($authored['status'] ?? ''));
    $from   = $authored['availableDate'] ?? null;

    // Anything not authored as available is off the market for the whole window.
    if ($status !== '' && $status !== 'available') {
        return ['source' => 'static', 'open' => [], 'coversFrom' => null, 'coversTo' => null];
    }
    if ($status === '' && $from === null)          return $unknown;

    $open = [];
    foreach (icalDateRange($start, $end) as $date) {
        if ($from === null || $date >= $from) $open[$date] = true;
    }
    return ['source' => 'static', 'open' => $open, 'coversFrom' => null, 'coversTo' => null];
}

// Every date from $start to $end inclusive, as YYYY-MM-DD strings.
function icalDateRange(string $start, string $end): array {
    $dates = [];
    $cursor = new DateTimeImmutable($start);
    $last   = new DateTimeImmutable($end);
    while ($cursor <= $last) {
        $dates[] = $cursor->format('Y-m-d');
        $cursor  = $cursor->modify('+1 day');
    }
    return $dates;
}

// ─── Building-level roll-up ──────────────────────────────────────────────────

// Collapse one building's units into the blocked runs its feed publishes.
//
// Returns:
//   [
//     'blocked'      => [ ['start' => 'YYYY-MM-DD', 'end' => 'YYYY-MM-DD',   // inclusive
//                          'bookedUnits' => [name,...], 'unknownUnits' => [name,...]], ... ],
//     'units'        => [ ['id','name','source'], ... ],
//     'unitsWithData'=> int,   // 0 means we know nothing and must not publish
//     'openDays'     => int,
//     'totalDays'    => int,
//   ]
function icalPropertyAvailability(array $property, string $start, string $end): array {
    $units = [];
    foreach ($property['units'] ?? [] as $unit) {
        $resolved = icalUnitOpenDays($unit, $start, $end);
        $units[] = [
            'id'         => $unit['id'],
            'name'       => $unit['name'] ?? $unit['id'],
            'source'     => $resolved['source'],
            'open'       => $resolved['open'],
            'coversFrom' => $resolved['coversFrom'],
            'coversTo'   => $resolved['coversTo'],
        ];
    }
    return icalRollUp($units, $start, $end);
}

// The pooling itself, over units whose availability is already resolved.
//
// Split out from the lookup above so the rules that decide what gets published —
// any-unit-open wins, unknown is not booked, runs merge only where the reason is
// identical — can be tested against fixtures instead of against whatever the
// booking calendar happens to say today.
function icalRollUp(array $units, string $start, string $end): array {
    $withData = count(array_filter($units, fn($u) => $u['source'] !== 'unknown'));

    $blocked  = [];
    $openDays = 0;
    $run      = null;   // the blocked stretch currently being extended

    foreach (icalDateRange($start, $end) as $date) {
        // A pool is open the moment any single unit in it is open.
        $isOpen  = false;
        $booked  = [];
        $unknown = [];

        foreach ($units as $unit) {
            if (isset($unit['open'][$date]))   { $isOpen = true; continue; }
            if ($unit['source'] === 'unknown') { $unknown[] = $unit['name']; continue; }

            // Past the edge of what this unit's calendar describes, its silence
            // is silence — not a booking.
            $outside = ($unit['coversFrom'] !== null && $date < $unit['coversFrom'])
                    || ($unit['coversTo']   !== null && $date > $unit['coversTo']);
            if ($outside) { $unknown[] = $unit['name']; continue; }

            $booked[] = $unit['name'];
        }

        // No event unless something is actually known to be booked. A day where
        // every unit is merely unverified is not a day we can claim is taken —
        // publishing it would block a date that may well be free.
        if ($isOpen || $booked === []) {
            if ($isOpen) $openDays++;
            if ($run !== null) { $blocked[] = $run; $run = null; }
            continue;
        }

        // Extend the current run when the reason is unchanged, so a stretch only
        // splits where the explanation genuinely differs.
        if ($run !== null && $run['bookedUnits'] === $booked && $run['unknownUnits'] === $unknown) {
            $run['end'] = $date;
            continue;
        }
        if ($run !== null) $blocked[] = $run;
        $run = ['start' => $date, 'end' => $date, 'bookedUnits' => $booked, 'unknownUnits' => $unknown];
    }
    if ($run !== null) $blocked[] = $run;

    return [
        'blocked'       => $blocked,
        'units'         => array_map(fn($u) => ['id' => $u['id'], 'name' => $u['name'], 'source' => $u['source']], $units),
        'unitsWithData' => $withData,
        'openDays'      => $openDays,
        'totalDays'     => count(icalDateRange($start, $end)),
    ];
}

// The street address that names a feed.
//
// The property NAME cannot do this job: two of these buildings are on the same
// street, and their names ("Downtown Palmera Furnished Apartments" vs "Downtown
// Furnished Duplex...") do not tell a subscriber which address they are looking
// at. The house number does — 1810 W Gadsden St and 1918 W Gadsden St — and it
// is what a subscriber sees in their calendar list, so it has to be the thing
// that differs.
function icalBuildingLabel(array $property): string {
    $address = $property['address'] ?? [];
    $number  = trim((string) ($address['number'] ?? ''));
    $street  = trim((string) ($address['street'] ?? ''));

    if ($number !== '' && $street !== '') return "$number $street";
    if ($street !== '')                   return $street;
    return (string) ($property['name'] ?? $property['id']);
}

// ─── iCalendar serialization ─────────────────────────────────────────────────

// Escape a TEXT value per RFC 5545 §3.3.11. Backslash first, or it would escape
// the escapes added after it.
function icalEscape(string $text): string {
    return str_replace(
        ['\\',   "\r\n", "\n",  "\r",  ';',   ','],
        ['\\\\', '\\n',  '\\n', '\\n', '\;', '\\,'],
        $text
    );
}

// Fold one content line to 75 octets, continuation lines prefixed with a space
// (RFC 5545 §3.1). Folding is byte-counted but character-aligned: splitting a
// multi-byte character across a fold produces a corrupt file.
function icalFold(string $line): string {
    if (strlen($line) <= 75) return $line;

    $out   = '';
    $chunk = '';
    $limit = 75;

    foreach (preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY) as $char) {
        if (strlen($chunk) + strlen($char) > $limit) {
            $out  .= ($out === '' ? '' : "\r\n ") . $chunk;
            $chunk = '';
            $limit = 74;   // the leading space of a continuation counts toward 75
        }
        $chunk .= $char;
    }
    return $out . ($out === '' ? '' : "\r\n ") . $chunk;
}

// Join content lines into a CRLF-delimited body, folding each one.
function icalLines(array $lines): string {
    return implode("\r\n", array_map('icalFold', $lines)) . "\r\n";
}

// DTEND on an all-day VEVENT is EXCLUSIVE: a block through the 24th ends on the
// 25th. Getting this wrong silently drops the last day of every blocked stretch.
function icalDayAfter(string $date): string {
    return (new DateTimeImmutable($date))->modify('+1 day')->format('Ymd');
}

// The full VCALENDAR for one building.
//
// $stamp is the DTSTAMP every event carries; it is injectable so a test can
// assert on a fixed document, and so the caller can hash a body that does not
// change on every request.
function icalBuildingCalendar(array $property, array $availability, string $stamp): string {
    $name  = $property['name'] ?? $property['id'];
    $label = icalBuildingLabel($property) . ' — availability';
    $count = count($availability['units']);

    $noLive = array_values(array_filter($availability['units'], fn($u) => $u['source'] === 'static'));

    $desc = "$name — availability for the whole building ($count units). An event means every unit is "
          . 'booked; any date with no event has at least one unit open. Building-level only — '
          . 'it never says which unit. ' . SITE_BASE_URL;
    if ($noLive) {
        $desc .= ' Units without a live booking calendar (' . implode(', ', array_column($noLive, 'name'))
               . ') are derived from published move-in dates.';
    }

    $lines = [
        'BEGIN:VCALENDAR',
        'VERSION:2.0',
        'PRODID:' . ICAL_PRODID,
        'CALSCALE:GREGORIAN',
        'METHOD:PUBLISH',
        'X-WR-CALNAME:' . icalEscape($label),
        'X-WR-CALDESC:' . icalEscape($desc),
        'X-WR-TIMEZONE:' . (defined('SITE_TIMEZONE') ? SITE_TIMEZONE : 'America/Chicago'),
        'REFRESH-INTERVAL;VALUE=DURATION:' . ICAL_REFRESH,
        'X-PUBLISHED-TTL:' . ICAL_REFRESH,
    ];

    foreach ($availability['blocked'] as $run) {
        $reason = $run['bookedUnits']
            ? 'Booked: ' . implode(', ', $run['bookedUnits']) . '.'
            : '';
        if ($run['unknownUnits']) {
            $reason .= ($reason ? ' ' : '')
                . 'No calendar data for: ' . implode(', ', $run['unknownUnits'])
                . ' — unconfirmed rather than known booked.';
        }

        $lines = array_merge($lines, [
            'BEGIN:VEVENT',
            // Stable across refreshes: same building, same dates, same UID — so a
            // subscriber updates an event instead of accumulating duplicates.
            'UID:blocked-' . $property['id'] . '-' . str_replace('-', '', $run['start'])
                . '-' . str_replace('-', '', $run['end']) . '@micasa.rentals',
            'DTSTAMP:' . $stamp,
            'DTSTART;VALUE=DATE:' . str_replace('-', '', $run['start']),
            'DTEND;VALUE=DATE:' . icalDayAfter($run['end']),
            'SUMMARY:Not available',
            'DESCRIPTION:' . icalEscape($reason),
            'STATUS:CONFIRMED',
            'TRANSP:OPAQUE',
            'END:VEVENT',
        ]);
    }

    $lines[] = 'END:VCALENDAR';
    return icalLines($lines);
}
