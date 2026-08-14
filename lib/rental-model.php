<?php
// The canonical rental view model — one shape for every property and every unit.
//
// This sits on top of lib/property-store.php (which merges the hand-authored
// property-data.json with live Hospitable availability) and does the work that
// every consumer would otherwise repeat and eventually disagree about:
//
//   - resolves each unit's fees from the property defaults + any unit override,
//     so a unit ALWAYS carries a complete fee set with no inheritance left to
//     interpret downstream;
//   - derives move-in costs from those fees plus the unit's rent;
//   - normalizes availability into one availability object;
//   - emits every key on every record, using null for "not applicable/unknown".
//     Consumers never test for key presence, only for null.
//
// The output shape is specified in schema/rental-catalog.schema.json and
// documented in docs/DATA-SCHEMA.md. Change one, change all three.
//
// Consumers: mcp.php (via lib/mcp-tools.php) and, when it is built, unit.php.

require_once __DIR__ . '/property-store.php';
require_once __DIR__ . '/jsonld.php';    // absUrl(), propertyCanonicalUrl(), SITE_BASE_URL
require_once __DIR__ . '/landmarks.php'; // landmarksNear()

// Bump the minor when adding fields, the major when removing or retyping one.
const RENTAL_SCHEMA_VERSION = '2.0.0';

// ─── Fee resolution ───────────────────────────────────────────────────────────

// The fee keys that make up a complete fee set, in reporting order.
const RENTAL_FEE_KEYS = ['securityDeposit', 'cleaningFee', 'applicationFee', 'petFee'];

const RENTAL_FEE_LABELS = [
    'securityDeposit' => 'Security deposit',
    'cleaningFee'     => 'Cleaning fee',
    'applicationFee'  => 'Application fee',
    'petFee'          => 'Pet fee',
];

// Merge a unit's optional fee override over its property's defaults.
//
// Overriding is per-fee, not all-or-nothing: a unit that sets only cleaningFee
// keeps the property's deposit and application fee. This is what lets fees be
// authored once per property (the normal case) while still allowing a single
// unit to differ without duplicating the whole block.
function resolveFeeSet(array $property, array $unit): array {
    $base     = $property['fees'] ?? [];
    $override = $unit['fees'] ?? [];

    $fees = [
        'currency'              => $override['currency'] ?? $base['currency'] ?? 'USD',
        'lastMonthRentRequired' => (bool) ($override['lastMonthRentRequired'] ?? $base['lastMonthRentRequired'] ?? false),
    ];
    foreach (RENTAL_FEE_KEYS as $key) {
        $fees[$key] = $override[$key] ?? $base[$key] ?? null;
    }
    return $fees;
}

// What one fee actually costs for this unit and this number of applicants.
//
// Returns amount = null when the fee is not yet disclosed. A basis of
// one_month_rent is always resolvable from the rent, so such a fee is disclosed
// even though its stored amount is null.
function feeCharge(?array $fee, int $rent, int $adults): array {
    if (!is_array($fee)) {
        return ['amount' => null, 'disclosed' => false, 'basis' => null,
                'refundable' => null, 'dueAt' => null, 'notes' => null, 'perAdult' => null];
    }

    $basis  = $fee['basis'] ?? 'flat';
    $stored = $fee['amount'] ?? null;

    if ($basis === 'one_month_rent') {
        $amount = $rent;
    } elseif ($basis === 'per_adult') {
        $amount = $stored === null ? null : (int) $stored * $adults;
    } else {
        $amount = $stored === null ? null : (int) $stored;
    }

    return [
        'amount'     => $amount,
        'disclosed'  => $amount !== null,
        'basis'      => $basis,
        'refundable' => (bool) ($fee['refundable'] ?? false),
        'dueAt'      => $fee['dueAt'] ?? null,
        'notes'      => $fee['notes'] ?? null,
        // The per-applicant rate, so a caller can show "$50 per adult" as well as the total.
        'perAdult'   => $basis === 'per_adult' ? ($stored === null ? null : (int) $stored) : null,
    ];
}

// Every fee for a unit, resolved and priced. Always contains all of
// RENTAL_FEE_KEYS, so callers can render a complete table with no key checks.
function unitFees(array $property, array $unit, int $adults = 1): array {
    $set  = resolveFeeSet($property, $unit);
    $rent = (int) ($unit['rent'] ?? 0);

    $out = [
        'currency'              => $set['currency'],
        'lastMonthRentRequired' => $set['lastMonthRentRequired'],
        'allDisclosed'          => true,
    ];
    foreach (RENTAL_FEE_KEYS as $key) {
        $charge = feeCharge($set[$key], $rent, $adults);
        $out[$key] = ['key' => $key, 'label' => RENTAL_FEE_LABELS[$key]] + $charge;
        // petFee is conditional on actually having a pet, so an undisclosed pet
        // fee does not make the standard move-in cost incomplete.
        if ($key !== 'petFee' && !$charge['disclosed']) $out['allDisclosed'] = false;
    }
    return $out;
}

// ─── Move-in cost ─────────────────────────────────────────────────────────────

// Full move-in cost breakdown for a unit.
//
// Split three ways because lumping them together misleads: dueAtMoveIn is what
// a tenant pays to get the keys, dueLater is money owed under the lease but not
// now (a cleaning fee billed at move-out), and conditional is money owed only
// if something applies (a pet). total covers dueAtMoveIn alone, and is null
// unless every one of its components is disclosed — a partial sum reads as a
// complete quote and would understate the real cost.
function unitMoveInCost(array $property, array $unit, int $adults = 1): array {
    $fees = unitFees($property, $unit, $adults);
    $rent = (int) ($unit['rent'] ?? 0);

    $line = function (string $key, string $label, ?int $amount, bool $disclosed, ?string $note = null): array {
        return ['key' => $key, 'label' => $label, 'amount' => $amount,
                'disclosed' => $disclosed, 'notes' => $note];
    };

    $atMoveIn    = [$line('firstMonthRent', 'First month rent', $rent, true, null)];
    $dueLater    = [];
    $conditional = [];

    if ($fees['lastMonthRentRequired']) {
        $atMoveIn[] = $line('lastMonthRent', 'Last month rent', $rent, true, null);
    }

    foreach (RENTAL_FEE_KEYS as $key) {
        $fee  = $fees[$key];
        $row  = $line($key, $fee['label'], $fee['amount'], $fee['disclosed'], $fee['notes']);

        if ($key === 'petFee') {
            $row['notes'] = $row['notes'] ?? 'Charged only if a pet is approved.';
            $conditional[] = $row;
        } elseif ($fee['dueAt'] === 'move_out') {
            $dueLater[] = $row;
        } else {
            $atMoveIn[] = $row;
        }
    }

    $undisclosed = array_values(array_map(
        fn($r) => $r['key'],
        array_filter($atMoveIn, fn($r) => !$r['disclosed'])
    ));
    $complete = $undisclosed === [];

    return [
        'currency'    => $fees['currency'],
        'adults'      => $adults,
        'dueAtMoveIn' => $atMoveIn,
        'dueLater'    => $dueLater,
        'conditional' => $conditional,
        'total'       => $complete ? array_sum(array_column($atMoveIn, 'amount')) : null,
        'complete'    => $complete,
        'undisclosed' => $undisclosed,
        // Utilities are a recurring charge, not a move-in charge, so they are
        // reported alongside rather than summed into the total.
        'monthlyOnTop' => [
            'utilityBundle' => empty($property['utilityBundle']['utilitiesIncluded'])
                ? (int) ($property['utilityBundle']['price'] ?? 0)
                : 0,
        ],
    ];
}

// ─── Photo alt text ───────────────────────────────────────────────────────────

// Alt text for every curated photo, keyed by its site-relative path.
//
// Kept in assets/data/unit-photos.json rather than in property-data.json: that
// file already records where each photo came from and why it was chosen, so the
// description belongs beside it, and the authoring file stays a plain list of
// paths. Memoized — it is read once per request.
function photoAltIndex(): array {
    static $index = null;
    if ($index !== null) return $index;

    $file = __DIR__ . '/../assets/data/unit-photos.json';
    $data = json_decode((string) @file_get_contents($file), true);

    $index = [];
    foreach ($data['units'] ?? [] as $unit) {
        foreach ($unit['photos'] ?? [] as $photo) {
            if (($photo['status'] ?? '') === 'kept' && !empty($photo['file'])) {
                $index[$photo['file']] = $photo['alt'] ?? null;
            }
        }
    }
    // The pre-import lead photos sit outside the Hospitable provenance map but
    // still lead a gallery, so a generic fallback alt would land on a hero image.
    foreach ($data['legacyPhotos']['photos'] ?? [] as $photo) {
        if (!empty($photo['file'])) {
            $index[$photo['file']] = $photo['alt'] ?? null;
        }
    }
    return $index;
}

// ─── Identity + URLs ──────────────────────────────────────────────────────────

function slugify(string $value): string {
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/', '-', $value);
    return trim((string) $value, '-');
}

// SEO-friendly unit slug, derived rather than stored so it cannot drift out of
// sync with the names it is built from. `id` stays the stable identifier.
function unitSlug(array $unit, array $property): string {
    return slugify(($property['slug'] ?? $property['id'] ?? '') . '-' . ($unit['name'] ?? $unit['id'] ?? ''));
}

// Canonical URL for a single unit. unit.php does not exist yet; this is the URL
// it will answer on, and is already what the MCP server and JSON-LD advertise.
function unitCanonicalUrl(array $unit): string {
    return absUrl('unit.php?unit=' . rawurlencode($unit['id']));
}

// How a property's utilities are billed, in one canonical phrasing.
//
// The "not included" case is the one that must never be ambiguous. An advertised
// rent that quietly excludes $300/mo of power and water is exactly the surprise
// that loses a tenant at signing, so this always leads with "Utilities not
// included" and names what the optional bundle costs — rather than only
// advertising that a bundle exists, which reads like a perk.
// Mirrored by utilityInfo() in assets/scripts/components/unit-card.js.
//
// Accepts either the authored shape (utilitiesIncluded, from property-data.json)
// or the canonical one (includedInRent). Returns null when nothing is disclosed
// either way, so callers omit the line rather than print a half-fact.
//
// `short` is the whole fact in one sentence and is what every surface shows —
// badge, price caveat, card line. `full` appends what the bundle covers, for the
// places with room for it. They never disagree, because a short form that drops
// the price is how "utilities not included" turns back into a shrug.
function utilityBilling(?array $bundle): ?array {
    if (!$bundle) return null;

    $included = (bool) ($bundle['includedInRent'] ?? $bundle['utilitiesIncluded'] ?? false);
    $list     = implode(', ', $bundle['includes'] ?? []);
    $price    = (int) ($bundle['price'] ?? 0);

    if ($included) {
        return [
            'included' => true,
            'price'    => null,
            'short'    => 'All utilities included in rent',
            'full'     => 'All utilities included in rent' . ($list ? " — $list" : ''),
        ];
    }
    if ($price <= 0) return null;

    $short = 'Utilities are not included but available for an additional $'
           . number_format($price) . '/mo';

    return [
        'included' => false,
        'price'    => $price,
        'short'    => $short,
        'full'     => $short . ($list ? " (covers $list)" : ''),
    ];
}

// ─── Move-in readiness ────────────────────────────────────────────────────────

// What makes every unit livable on the first night beyond the furniture: an
// equipped kitchen, made-up beds, and a starter pack of toiletries and household
// supplies.
//
// Authored once site-wide in property-data.json rather than per property, because
// it is true of all of them, and duplicating it four ways is how three of the
// copies quietly go stale. Every surface — the page sections, the API, the
// JSON-LD, llms.txt — reads this one function, so the promise is worded
// identically everywhere.
//
// Deliberately a SHORT set of highlights, not an inventory. This started life as
// a 40-item list and the list was the problem: itemizing to the teaspoon is not
// how rentals are advertised, it reads as defensive, it dates the moment a unit
// changes, and every line is a specific claim a tenant can arrive and disprove.
// `detailsNote` exists so anyone who genuinely needs the full picture — a
// relocation coordinator, usually — is invited to ask rather than sold a list.
function moveInReadySpec(): array {
    static $spec = null;
    if ($spec !== null) return $spec;

    $authored = getPropertyStore()['moveInReady'] ?? null;
    if (!is_array($authored)) {
        // Absent rather than empty: a consumer must be able to tell "this site
        // publishes nothing about this" from "this site provides nothing".
        return $spec = [
            'headline' => null, 'summary' => null,
            'highlights' => [], 'detailsNote' => null,
        ];
    }

    return $spec = [
        'headline'    => $authored['headline'] ?? null,
        'summary'     => $authored['summary'] ?? null,
        'highlights'  => $authored['highlights'] ?? [],
        'detailsNote' => $authored['detailsNote'] ?? null,
    ];
}

// ─── Canonical records ────────────────────────────────────────────────────────

// One unit, in the canonical shape. Identical key set for every unit of every
// property — that uniformity is the whole point of this function.
function canonicalUnit(array $unit, array $property, array $universalAmenities = []): array {
    $utilities = $property['utilityBundle'] ?? [];

    // Photos carry their own alt text. A fallback is generated rather than left
    // empty, because an unlabelled photo is invisible to a screen reader.
    //
    // Both URL forms are provided deliberately:
    //   path — site-relative, for <img src> on a page. An absolute URL there
    //          points every environment at production, so a photo that has not
    //          been deployed yet renders broken locally.
    //   src  — absolute, required by JSON-LD, Open Graph and the MCP server,
    //          which are consumed off-site and cannot resolve a relative path.
    $altIndex = photoAltIndex();
    $images = [];
    foreach ($unit['images'] ?? [] as $path) {
        $images[] = [
            'path' => $path,
            'src'  => absUrl($path),
            'alt'  => $altIndex[$path]
                ?? trim(($unit['shortName'] ?? $unit['name'] ?? 'Unit') . ' at ' . ($property['name'] ?? '')),
        ];
    }

    return [
        'id'           => $unit['id'],
        'slug'         => unitSlug($unit, $property),
        'name'         => $unit['name'] ?? null,
        'shortName'    => $unit['shortName'] ?? $unit['name'] ?? null,
        'summary'      => $unit['summary'] ?? null,
        'description'  => $unit['description'] ?? null,
        'url'          => unitCanonicalUrl($unit),
        'propertyId'   => $property['id'],
        'propertySlug' => $property['slug'] ?? null,
        'propertyName' => $property['name'] ?? null,

        'bedrooms'      => $unit['bedrooms'] ?? null,
        'bathrooms'     => $unit['bathrooms'] ?? null,
        'sleeps'        => $unit['sleeps'] ?? null,
        'squareFootage' => $property['squareFootage'] ?? null,
        'status'        => $unit['status'] ?? null,
        'featured'      => (bool) ($unit['featured'] ?? false),

        'rent' => [
            'amount'   => $unit['rent'] ?? null,
            'currency' => $property['fees']['currency'] ?? 'USD',
            'period'   => 'month',
            'includesUtilities' => (bool) ($utilities['utilitiesIncluded'] ?? false),
        ],

        'fees'       => unitFees($property, $unit),
        'moveInCost' => unitMoveInCost($property, $unit),
        'screening'  => $property['screening'] ?? null,

        'availability' => canonicalAvailability($unit),

        'media' => [
            // Each entry is { src, alt } — see photoAltIndex().
            'images'    => $images,
            'videoTour' => $unit['videoTour'] ?? null,
        ],

        'links' => [
            'unit'     => unitCanonicalUrl($unit),
            'property' => propertyCanonicalUrl($property),
            'booking'  => $unit['bookingUrl'] ?? $property['bookingUrl'] ?? null,
            'airbnb'   => $unit['airbnb'] ?? null,
        ],

        'utilityBundle' => [
            'price'             => $utilities['price'] ?? null,
            'includedInRent'    => (bool) ($utilities['utilitiesIncluded'] ?? false),
            'includes'          => $utilities['includes'] ?? [],
        ],

        'amenities' => array_values(array_unique(array_merge(
            $property['amenities'] ?? [],
            $universalAmenities
        ))),
    ];
}

// Availability as merged by property-store.php from the live Hospitable calendar.
//
// `live` distinguishes "Hospitable says no dates are open" from "this unit has
// no Hospitable calendar at all" — both surface as availableDate null, but only
// the second one means the site simply does not know.
function canonicalAvailability(array $unit): array {
    return [
        'availableNow'  => (bool) ($unit['availableNow'] ?? false),
        'availableDate' => $unit['availableDate'] ?? null,
        'label'         => unitAvailabilityLabel($unit),
        'live'          => !empty($unit['hospitableId']),
        'source'        => !empty($unit['hospitableId']) ? 'hospitable' : 'none',
    ];
}

// One property, in the canonical shape, with its units already canonicalized.
function canonicalProperty(array $property, array $universalAmenities = []): array {
    $reviews = $property['reviews'] ?? [];
    $ratings = array_values(array_filter(array_column($reviews, 'rating'), 'is_numeric'));

    return [
        'id'   => $property['id'],
        'slug' => $property['slug'] ?? null,
        'name' => $property['name'] ?? null,
        'url'  => propertyCanonicalUrl($property),

        'seo' => [
            'title'       => $property['seoTitle'] ?? null,
            'description' => $property['seoDescription'] ?? null,
        ],
        'description' => [
            'short' => $property['description'] ?? null,
            'full'  => $property['fullDescription'] ?? null,
        ],

        'address'       => $property['address'] ?? null,
        'squareFootage' => $property['squareFootage'] ?? null,
        'mapInfo'       => $property['mapInfo'] ?? null,

        // Nearest landmarks, straight-line. distanceLabel already carries the
        // "direct" qualifier so no consumer can present it as drive time.
        'nearby' => landmarksNear($property['address']['coordinates'] ?? null),

        'media' => [
            'image'     => !empty($property['image']) ? absUrl($property['image']) : null,
            'heroVideo' => $property['heroVideo'] ?? null,
            'videoTour' => $property['propertyVideoTour'] ?? null,
        ],

        'policies' => [
            'pets'               => $property['petPolicy'] ?? null,
            'parking'            => $property['parking'] ?? null,
            // NOT a minimum. The rates are promotional for this term; shorter
            // stays are allowed and quoted separately. The old name for this
            // field was minimumLeaseMonths, and every surface that read it —
            // the pages, the API, the MCP instructions — repeated it back as a
            // rule the business does not have.
            'ratesPricedForMonths' => $property['screening']['ratesPricedForMonths'] ?? null,
            'shorterStaysAvailable' => $property['screening']['shorterStaysAvailable'] ?? null,
        ],

        'utilityBundle' => [
            'price'          => $property['utilityBundle']['price'] ?? null,
            'includedInRent' => (bool) ($property['utilityBundle']['utilitiesIncluded'] ?? false),
            'includes'       => $property['utilityBundle']['includes'] ?? [],
        ],

        // The property-level defaults, before any unit override. Each unit
        // carries its own already-resolved copy under unit.fees.
        'feeDefaults' => $property['fees'] ?? null,
        'screening'   => $property['screening'] ?? null,

        'amenities' => array_values(array_unique(array_merge(
            $property['amenities'] ?? [],
            $universalAmenities
        ))),

        // Site-wide, but repeated on every property so a consumer holding one
        // property record can answer "what comes with it" without fetching the
        // whole catalog. Same object everywhere — see moveInReadySpec().
        'moveInReady' => moveInReadySpec(),

        'reviews' => [
            'count'         => count($ratings),
            'averageRating' => $ratings ? round(array_sum($ratings) / count($ratings), 1) : null,
            'items'         => $reviews,
        ],

        'unitCount' => count($property['units'] ?? []),
        'units'     => array_map(
            fn($u) => canonicalUnit($u, $property, $universalAmenities),
            $property['units'] ?? []
        ),
    ];
}

// ─── Entry points ─────────────────────────────────────────────────────────────

// When the Hospitable availability map was last refreshed, and whether it is
// past its TTL. Read straight off the cache file so the answer reflects the
// data actually being served rather than a separate clock.
function availabilityMeta(): array {
    $file = __DIR__ . '/../cache/hospitable/availability_map.json';
    $ttl  = defined('HOSPITABLE_CALENDAR_TTL') ? HOSPITABLE_CALENDAR_TTL : 3600;

    $refreshedAt = null;
    if (is_readable($file)) {
        $cached = json_decode((string) file_get_contents($file), true);
        $refreshedAt = is_array($cached) ? ($cached['refreshedAt'] ?? null) : null;
    }
    $age = $refreshedAt ? time() - strtotime($refreshedAt) : null;

    return [
        'source'      => 'hospitable',
        'refreshedAt' => $refreshedAt,
        'ageSeconds'  => $age,
        'ttlSeconds'  => $ttl,
        'stale'       => $age === null || $age > $ttl,
    ];
}

// The whole catalog in canonical form. Memoized — getPropertyStore() already
// memoizes the Hospitable merge, and this adds the fee/URL derivation on top.
function rentalCatalog(): array {
    static $catalog = null;
    if ($catalog !== null) return $catalog;

    $store     = getPropertyStore();
    $universal = $store['universalAmenities'] ?? [];

    return $catalog = [
        'schemaVersion'      => RENTAL_SCHEMA_VERSION,
        'availability'       => availabilityMeta(),
        'site'               => SITE_BASE_URL,
        'contact'            => $store['contact'] ?? null,
        'universalAmenities' => $universal,
        'moveInReady'        => moveInReadySpec(),
        'properties'         => array_map(
            fn($p) => canonicalProperty($p, $universal),
            $store['properties'] ?? []
        ),
    ];
}

// One canonical property by id or slug.
function rentalProperty(string $idOrSlug): ?array {
    foreach (rentalCatalog()['properties'] as $property) {
        if ($property['id'] === $idOrSlug || $property['slug'] === $idOrSlug) return $property;
    }
    return null;
}

// Every canonical unit across every property, flattened.
function rentalUnits(): array {
    $units = [];
    foreach (rentalCatalog()['properties'] as $property) {
        foreach ($property['units'] as $unit) $units[] = $unit;
    }
    return $units;
}

// One unit by id or slug, expanded with the property context a standalone unit
// page (or a standalone MCP answer) needs — address, contact, reviews.
function rentalUnitDetail(string $idOrSlug): ?array {
    foreach (rentalCatalog()['properties'] as $property) {
        foreach ($property['units'] as $unit) {
            if ($unit['id'] !== $idOrSlug && $unit['slug'] !== $idOrSlug) continue;

            $context = $property;
            unset($context['units']);           // the caller already holds this unit
            $context['reviews'] = $property['reviews'];

            return $unit + ['property' => $context, 'contact' => rentalCatalog()['contact']];
        }
    }
    return null;
}

// Day-by-day availability for one unit over a date window.
//
// Reads the per-unit calendar that lib/hospitable.php caches. Building the
// catalog first is what guarantees freshness: rentalCatalog() goes through
// hospitableAvailabilityMap(), which refetches and rewrites those calendar files
// whenever the availability map has passed its TTL.
//
// Returns null when the unit is unknown or has no Hospitable calendar — which is
// a different answer from "no days are open" and must not be flattened into one.
function unitCalendar(string $unitId, ?string $start = null, ?string $end = null): ?array {
    rentalCatalog();

    $hospitableId = null;
    $unitName = null;
    foreach (getPropertyStore()['properties'] as $property) {
        foreach ($property['units'] as $unit) {
            if ($unit['id'] !== $unitId) continue;
            $hospitableId = $unit['hospitableId'] ?? null;
            $unitName     = $unit['name'] ?? null;
        }
    }
    if ($hospitableId === null) return null;

    $cached = readCache(calendarCacheKey($hospitableId), PHP_INT_MAX);
    $days   = is_array($cached) ? ($cached['days'] ?? []) : [];
    $summary = summarizeAvailability($hospitableId, is_array($days) ? $days : []);

    [$from, $to] = calendarRange((string) $start, (string) $end);
    $window = array_values(array_filter(
        $summary['days'],
        fn($d) => ($d['date'] ?? '') >= $from && ($d['date'] ?? '') <= $to
    ));

    $open = array_values(array_filter($window, fn($d) => $d['available']));

    return [
        'unitId'            => $unitId,
        'unitName'          => $unitName,
        'start'             => $from,
        'end'               => $to,
        'availableToday'    => $summary['availableToday'],
        'nextAvailableDate' => $summary['nextAvailableDate'],
        'daysInWindow'      => count($window),
        'availableDays'     => count($open),
        'fullyAvailable'    => $window !== [] && count($open) === count($window),
        'days'              => $window,
    ];
}

// Filtered unit search. Every filter is optional; omitted filters do not
// constrain. Returns canonical units, cheapest first.
//
// Recognized keys: propertyId, bedrooms, minBedrooms, bathrooms, minRent,
// maxRent, sleeps, availableNow, availableBy (YYYY-MM-DD), petsConsidered,
// utilitiesIncluded, featured.
function searchRentalUnits(array $filters = []): array {
    $get = fn(string $k) => array_key_exists($k, $filters) && $filters[$k] !== null && $filters[$k] !== ''
        ? $filters[$k] : null;

    $results = [];
    foreach (rentalCatalog()['properties'] as $property) {
        if (($id = $get('propertyId')) !== null
            && $property['id'] !== $id && $property['slug'] !== $id) continue;

        if (($pets = $get('petsConsidered')) !== null) {
            $considered = stripos((string) $property['policies']['pets'], 'no pets') === false;
            if ((bool) $pets !== $considered) continue;
        }

        foreach ($property['units'] as $unit) {
            if (($v = $get('bedrooms'))    !== null && (int) $unit['bedrooms'] !== (int) $v) continue;
            if (($v = $get('minBedrooms')) !== null && (int) $unit['bedrooms'] <   (int) $v) continue;
            if (($v = $get('bathrooms'))   !== null && (float) $unit['bathrooms'] < (float) $v) continue;
            if (($v = $get('minRent'))     !== null && (int) $unit['rent']['amount'] < (int) $v) continue;
            if (($v = $get('maxRent'))     !== null && (int) $unit['rent']['amount'] > (int) $v) continue;
            if (($v = $get('sleeps'))      !== null && (int) ($unit['sleeps'] ?? 0) < (int) $v) continue;
            if (($v = $get('featured'))    !== null && (bool) $unit['featured'] !== (bool) $v) continue;

            if (($v = $get('utilitiesIncluded')) !== null
                && (bool) $unit['rent']['includesUtilities'] !== (bool) $v) continue;

            if (($v = $get('availableNow')) !== null
                && (bool) $unit['availability']['availableNow'] !== (bool) $v) continue;

            // availableBy: the unit must be open on or before that date. A unit
            // with no known date cannot be shown to satisfy the filter, so it
            // is excluded rather than assumed available.
            if (($v = $get('availableBy')) !== null) {
                $date = $unit['availability']['availableDate'];
                if ($date === null || $date > $v) continue;
            }

            $results[] = $unit;
        }
    }

    usort($results, fn($a, $b) => ($a['rent']['amount'] ?? 0) <=> ($b['rent']['amount'] ?? 0));
    return $results;
}
