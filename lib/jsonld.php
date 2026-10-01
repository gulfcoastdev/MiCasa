<?php
// schema.org JSON-LD builders, emitted server-side so AI/search crawlers that do
// not execute JavaScript still see structured, factual data. All builders return
// plain PHP arrays; renderJsonLd() prints them inside a <script> tag.

require_once __DIR__ . '/property-store.php';
require_once __DIR__ . '/rental-model.php';   // leaseTermsStatement(), screeningStatement()

const SITE_BASE_URL = 'https://www.micasa.rentals';

// Link-preview image for pages that have no photo of their own.
const DEFAULT_SHARE_IMAGE = SITE_BASE_URL . '/assets/images/share/default.jpeg';

// A hand-cropped 1200×630 link-preview image for a unit or property id
// (assets/images/share/<id>.jpg), or null when there is none.
function shareImage(string $id): ?string {
    $path = "assets/images/share/$id.jpg";
    return is_file(__DIR__ . "/../$path") ? absUrl($path) : null;
}

// Print one or more JSON-LD objects as a <script type="application/ld+json">.
function renderJsonLd($data): void {
    if (empty($data)) return;

    // serialize_precision = -1 makes json_encode print each float in its shortest
    // round-trip form: 4.9 stays "4.9" instead of the full binary expansion
    // (4.9000000000000003552…) some hosts emit with a high serialize_precision,
    // and geo coordinates keep their real precision. Each value's own precision is
    // set where it's built (the rating is rounded to 1 decimal in jsonLdReviewBlock);
    // this only controls how those values are serialized.
    $prev = ini_get('serialize_precision');
    ini_set('serialize_precision', '-1');
    $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    ini_set('serialize_precision', $prev);

    echo '<script type="application/ld+json">' . $json . "</script>\n";
}

// Absolute URL for a site-relative path (or pass through an already-absolute URL).
function absUrl(string $path): string {
    if ($path === '') return SITE_BASE_URL . '/';
    if (preg_match('#^https?://#', $path)) return $path;
    return SITE_BASE_URL . '/' . ltrim($path, '/');
}

// Absolute, de-duplicated, non-empty image URLs from one or more path lists.
// Returns a plain (re-indexed) array so JSON-LD emits a clean `image` array.
function imageUrls(array ...$lists): array {
    $urls = [];
    foreach ($lists as $list) {
        foreach ((array) $list as $path) {
            if (!empty($path)) $urls[absUrl($path)] = true;
        }
    }
    return array_keys($urls);
}

// Canonical absolute URL for a property: its pageUrl override (e.g. palmera.php)
// if set, else listing.php?slug=…. Shared by the sitemap, ItemList, and llms.txt.
// The one URL a property is indexed under.
//
// Order matters. A pageUrl override wins because it names a bespoke landing page
// (palmera.php) that is its own canonical and carries paid traffic. Otherwise the
// readable path wins. listing.php?slug= remains only as a fallback for a record
// with no urlSlug — it is the OLD canonical, still served and still resolving,
// but it now 301s here rather than being advertised.
function propertyCanonicalUrl(array $p): string {
    if (!empty($p['pageUrl'])) return absUrl($p['pageUrl']);
    if (!empty($p['urlSlug'])) return absUrl($p['urlSlug']);
    return absUrl('listing.php?slug=' . rawurlencode($p['slug'] ?? $p['id']));
}

// The company as a RealEstateAgent (a LocalBusiness subtype). Reused across pages
// via @id so crawlers resolve every page's publisher to one entity.
function jsonLdOrganization(): array {
    $contact = getPropertyStore()['contact'] ?? [];
    $social  = $contact['socialMedia'] ?? [];
    $sameAs  = array_values(array_filter([
        $social['facebook']  ?? null,
        $social['instagram'] ?? null,
    ]));

    $org = [
        '@type'       => 'RealEstateAgent',
        '@id'         => SITE_BASE_URL . '/#organization',
        'name'        => 'Mi Casa Rentals',
        'url'         => SITE_BASE_URL . '/',
        'logo'        => absUrl('assets/logo/logo.png'),
        'image'       => DEFAULT_SHARE_IMAGE,
        'description' => 'Fully furnished, fully stocked short- and long-term rental homes and apartments in Pensacola, Florida. Every unit includes cookware, dishware, cutlery, linens, towels and starter supplies, so a tenant can move in with a suitcase. Corporate housing, relocation, travel nurse and military stays, with flexible lease terms and utilities available.',
        'knowsAbout'  => [
            'Corporate housing', 'Furnished rentals', 'Relocation housing',
            'Travel nurse housing', 'Military and TDY housing', 'Extended stay rentals',
            'Temporary and insurance housing',
        ],
        'areaServed'  => [
            '@type' => 'City',
            'name'  => 'Pensacola',
            'address' => [
                '@type'           => 'PostalAddress',
                'addressLocality' => 'Pensacola',
                'addressRegion'   => 'FL',
                'addressCountry'  => 'US',
            ],
        ],
    ];
    if (!empty($contact['phone'])) $org['telephone'] = $contact['phone'];
    if (!empty($contact['email'])) $org['email']     = $contact['email'];
    if ($sameAs) $org['sameAs'] = $sameAs;

    return $org;
}

// Map a unit's live availability to a schema.org Offer's availability + start date.
function offerAvailability(array $unit): array {
    if (empty($unit['availableDate'])) {
        return ['availability' => 'https://schema.org/LimitedAvailability'];
    }
    $out = ['availability' => 'https://schema.org/InStock'];
    if (empty($unit['availableNow'])) {
        $out['availabilityStarts'] = $unit['availableDate']; // YYYY-MM-DD, future move-in
    }
    return $out;
}

// One rentable unit as an Apartment with a lease Offer priced per month.
function jsonLdUnit(array $unit, array $property, string $propertyUrl): array {
    $apartment = [
        '@type'                    => 'Apartment',
        'name'                     => $property['name'] . ' — ' . ($unit['name'] ?? 'Unit'),
        'numberOfRooms'            => $unit['bedrooms'] ?? null,
        'numberOfBedrooms'         => $unit['bedrooms'] ?? null,
        'numberOfBathroomsTotal'   => $unit['bathrooms'] ?? null,
    ];

    // Per-unit gallery, falling back to the property's main image.
    $images = imageUrls($unit['images'] ?? [], [$property['image'] ?? null]);
    if ($images) $apartment['image'] = $images;

    if (!empty($unit['sleeps'])) {
        $apartment['occupancy'] = [
            '@type'    => 'QuantitativeValue',
            'maxValue' => $unit['sleeps'],
            'unitText' => 'person',
        ];
    }
    if (!empty($property['squareFootage'])) {
        $apartment['floorSize'] = [
            '@type'    => 'QuantitativeValue',
            'value'    => $property['squareFootage'],
            'unitCode' => 'FTK', // square foot
        ];
    }
    if (!empty($property['petPolicy'])) {
        $apartment['petsAllowed'] = $property['petPolicy'];
    }

    $amenities = array_merge(
        $property['amenities'] ?? [],
        !empty($property['utilityBundle']['utilitiesIncluded']) ? ($property['utilityBundle']['includes'] ?? []) : []
    );
    if ($amenities) {
        $apartment['amenityFeature'] = array_map(fn($a) => [
            '@type' => 'LocationFeatureSpecification',
            'name'  => $a,
            'value' => true,
        ], array_values(array_unique($amenities)));
    }

    if (!empty($unit['rent'])) {
        $apartment['offers'] = array_merge([
            '@type'            => 'Offer',
            'price'            => $unit['rent'],
            'priceCurrency'    => 'USD',
            'businessFunction' => 'http://purl.org/goodrelations/v1#LeaseOut',
            'url'              => $propertyUrl,
            'priceSpecification' => [
                '@type'         => 'UnitPriceSpecification',
                'price'         => $unit['rent'],
                'priceCurrency' => 'USD',
                'unitCode'      => 'MON', // per month
                'unitText'      => 'MONTH',
            ],
        ], offerAvailability($unit));
    }

    return array_filter($apartment, fn($v) => $v !== null && $v !== []);
}

// A whole property page as an ApartmentComplex containing its units.
// $urlOverride: an explicit canonical page URL, when the caller knows better.
// $reviews: raw review rows (name/rating/date/text) to attach as aggregateRating + review.
function jsonLdProperty(array $property, ?string $urlOverride = null, array $reviews = []): array {
    $propertyUrl = $urlOverride ? absUrl($urlOverride) : propertyCanonicalUrl($property);
    $addr        = $property['address'] ?? [];

    $complex = [
        '@context'    => 'https://schema.org',
        // Multi-typed: ApartmentComplex keeps the accommodation modelling
        // (containsPlace, numberOfAccommodationUnits), while LocalBusiness is a
        // type Google DOES support for review snippets. aggregateRating/review on
        // an ApartmentComplex alone threw "Invalid object type for field" in Search
        // Console; validated as a LocalBusiness the field is recognized.
        '@type'       => ['ApartmentComplex', 'LocalBusiness'],
        '@id'         => $propertyUrl . '#complex',
        'url'         => $propertyUrl,
        'name'        => $property['name'],
        'description' => $property['fullDescription'] ?? $property['description'] ?? '',
        'image'       => imageUrls(
            [$property['image'] ?? null],
            ...array_map(fn($u) => $u['images'] ?? [], $property['units'] ?? [])
        ),
        'numberOfAccommodationUnits' => count($property['units'] ?? []),
        'provider'    => ['@id' => SITE_BASE_URL . '/#organization'],
    ];

    if ($addr) {
        $complex['address'] = array_filter([
            '@type'           => 'PostalAddress',
            'streetAddress'   => trim(($addr['number'] ?? '') . ' ' . ($addr['street'] ?? '')),
            'addressLocality' => $addr['city'] ?? null,
            'addressRegion'   => $addr['state'] ?? null,
            'postalCode'      => $addr['postcode'] ?? null,
            'addressCountry'  => $addr['country'] ?? 'US',
        ]);
        if (!empty($addr['coordinates']['latitude']) && !empty($addr['coordinates']['longitude'])) {
            $complex['geo'] = [
                '@type'     => 'GeoCoordinates',
                'latitude'  => $addr['coordinates']['latitude'],
                'longitude' => $addr['coordinates']['longitude'],
            ];
        }
    }

    $complex['containsPlace'] = array_map(
        fn($u) => jsonLdUnit($u, $property, $propertyUrl),
        $property['units'] ?? []
    );

    // Reviews prefer the passed-in list, else any on the property itself.
    $reviewRows = $reviews ?: ($property['reviews'] ?? []);
    if ($reviewRows) {
        $complex = array_merge($complex, jsonLdReviewBlock($reviewRows));
    }

    return $complex;
}

// aggregateRating + review[] built from raw review rows (name/rating/date/text).
function jsonLdReviewBlock(array $rows): array {
    $ratings = array_filter(array_map(fn($r) => $r['rating'] ?? null, $rows), 'is_numeric');
    if (!$ratings) return [];

    $block = [
        'aggregateRating' => [
            '@type'       => 'AggregateRating',
            'ratingValue' => round(array_sum($ratings) / count($ratings), 1),
            'reviewCount' => count($ratings),
            'bestRating'  => 5,
            'worstRating' => min($ratings),
        ],
        'review' => [],
    ];

    foreach ($rows as $r) {
        if (empty($r['text']) || empty($r['name'])) continue;
        $review = [
            '@type'  => 'Review',
            'author' => ['@type' => 'Person', 'name' => $r['name']],
            'reviewBody' => $r['text'],
        ];
        if (!empty($r['rating'])) {
            $review['reviewRating'] = [
                '@type'       => 'Rating',
                'ratingValue' => $r['rating'],
                'bestRating'  => 5,
                'worstRating' => 1,
            ];
        }
        $iso = !empty($r['date']) ? (strtotime($r['date']) ? date('Y-m', strtotime($r['date'])) : null) : null;
        if ($iso) $review['datePublished'] = $iso;
        $block['review'][] = $review;
    }

    return $block;
}

// One unit page as an Apartment with a lease Offer, built from the CANONICAL
// unit shape (lib/rental-model.php) rather than the raw JSON — so the price,
// availability and address it advertises are the same ones the page renders.
//
// Deliberately omits the fee figures: most are undisclosed, and structured data
// asserting a price a crawler can quote must not be less certain than the page.
function jsonLdCanonicalUnit(array $unit): array {
    $property = $unit['property'];
    // The UNIT's address, not the community's — telling a crawler that 1812 W
    // Gadsden is at 1810 puts the wrong house number in the search result.
    $address  = $unit['address'] ?? $property['address'] ?? [];

    $apartment = [
        '@context'               => 'https://schema.org',
        '@type'                  => 'Apartment',
        '@id'                    => $unit['url'] . '#unit',
        'url'                    => $unit['url'],
        'name'                   => $property['name'] . ' — ' . $unit['name'],
        'description'            => $property['description']['full'] ?? null,
        'numberOfRooms'          => $unit['bedrooms'],
        'numberOfBedrooms'       => $unit['bedrooms'],
        'numberOfBathroomsTotal' => $unit['bathrooms'],
        'provider'               => ['@id' => SITE_BASE_URL . '/#organization'],
    ];

    // media.images entries are { src, alt }; schema.org wants plain URLs.
    if ($unit['media']['images']) {
        $apartment['image'] = array_column($unit['media']['images'], 'src');
    }

    if ($address) {
        $apartment['address'] = array_filter([
            '@type'           => 'PostalAddress',
            'streetAddress'   => trim(($address['number'] ?? '') . ' ' . ($address['street'] ?? '')),
            'addressLocality' => $address['city'] ?? null,
            'addressRegion'   => $address['state'] ?? null,
            'postalCode'      => $address['postcode'] ?? null,
            'addressCountry'  => $address['country'] ?? 'US',
        ]);
        if (!empty($address['coordinates']['latitude'])) {
            $apartment['geo'] = [
                '@type'     => 'GeoCoordinates',
                'latitude'  => $address['coordinates']['latitude'],
                'longitude' => $address['coordinates']['longitude'],
            ];
        }
    }

    if (!empty($unit['sleeps'])) {
        $apartment['occupancy'] = ['@type' => 'QuantitativeValue', 'maxValue' => $unit['sleeps'], 'unitText' => 'person'];
    }
    if (!empty($unit['squareFootage'])) {
        $apartment['floorSize'] = ['@type' => 'QuantitativeValue', 'value' => $unit['squareFootage'], 'unitCode' => 'FTK'];
    }
    if (!empty($property['policies']['pets'])) {
        $apartment['petsAllowed'] = $property['policies']['pets'];
    }
    if ($unit['amenities']) {
        $apartment['amenityFeature'] = array_map(
            fn($a) => ['@type' => 'LocationFeatureSpecification', 'name' => $a, 'value' => true],
            $unit['amenities']
        );
    }

    if (!empty($unit['rent']['amount'])) {
        $offer = [
            '@type'            => 'Offer',
            'price'            => $unit['rent']['amount'],
            'priceCurrency'    => $unit['rent']['currency'],
            'businessFunction' => 'http://purl.org/goodrelations/v1#LeaseOut',
            'url'              => $unit['url'],
            'priceSpecification' => [
                '@type'         => 'UnitPriceSpecification',
                'price'         => $unit['rent']['amount'],
                'priceCurrency' => $unit['rent']['currency'],
                'unitCode'      => 'MON',
                'unitText'      => 'MONTH',
            ],
        ];

        // Availability mirrors the page: a unit with no live calendar is
        // LimitedAvailability, not "in stock on an unknown date".
        if (empty($unit['availability']['availableDate'])) {
            $offer['availability'] = 'https://schema.org/LimitedAvailability';
        } else {
            $offer['availability'] = 'https://schema.org/InStock';
            if (empty($unit['availability']['availableNow'])) {
                $offer['availabilityStarts'] = $unit['availability']['availableDate'];
            }
        }
        $apartment['offers'] = $offer;
    }

    return array_filter($apartment, fn($v) => $v !== null && $v !== []);
}

// Breadcrumb for a unit page: Home › <property> › <unit>.
function jsonLdUnitBreadcrumb(array $unit): array {
    return [
        '@context'        => 'https://schema.org',
        '@type'           => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => SITE_BASE_URL . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $unit['propertyName'], 'item' => $unit['property']['url']],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $unit['name'], 'item' => $unit['url']],
        ],
    ];
}

// Breadcrumb: Home › Rentals › <property name>.
function jsonLdBreadcrumb(array $property, ?string $urlOverride = null): array {
    $propertyUrl = $urlOverride ? absUrl($urlOverride) : propertyCanonicalUrl($property);
    return [
        '@context'        => 'https://schema.org',
        '@type'           => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home',    'item' => SITE_BASE_URL . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Rentals', 'item' => SITE_BASE_URL . '/#properties'],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $property['name'], 'item' => $propertyUrl],
        ],
    ];
}

// The home page: all properties as an ItemList of links, for directory-style
// discovery.
function jsonLdPropertyList(): array {
    $items = [];
    $pos = 1;
    foreach (getPropertyStore()['properties'] as $property) {
        $items[] = [
            '@type'    => 'ListItem',
            'position' => $pos++,
            'url'      => propertyCanonicalUrl($property),
            'name'     => $property['name'],
        ];
    }
    return [
        '@context'        => 'https://schema.org',
        '@type'           => 'ItemList',
        'name'            => 'Furnished rentals in Pensacola, FL',
        'itemListElement' => $items,
    ];
}

// ── FAQ ──────────────────────────────────────────────────────────────────────
// LLMs and search engines lift these Q&As directly into answers. Built from the
// property data so the facts (utilities, pricing, pets) stay correct.

function faqQuestion(string $q, string $a): array {
    return [
        '@type'          => 'Question',
        'name'           => $q,
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a],
    ];
}

// Property-specific FAQ for listing.php / palmera.php.
function jsonLdPropertyFAQ(array $property): ?array {
    $name  = $property['name'];
    $units = $property['units'] ?? [];
    $q = [];

    // Utilities.
    $ub = $property['utilityBundle'] ?? [];
    $incl = implode(', ', $ub['includes'] ?? []);
    if (!empty($ub['utilitiesIncluded'])) {
        $q[] = faqQuestion(
            "Are utilities included at $name?",
            "Yes. Rent includes " . ($incl ?: 'utilities') . " at no extra charge."
        );
    } elseif (!empty($ub['price'])) {
        $q[] = faqQuestion(
            "Are utilities included at $name?",
            "Utilities are not included in the listed rent. An optional utility bundle is available for $"
            . number_format($ub['price']) . "/month covering " . ($incl ?: 'core utilities') . "."
        );
    }

    // Furnished — answered as an inventory rather than a label, because
    // "furnished" is what every competing listing already claims.
    $q[] = faqQuestion(
        "Is $name furnished?",
        "Yes, and stocked as well as furnished. Every unit at $name comes with furniture, a fully equipped kitchen — cookware, dishware, glasses, cutlery and utensils — bed linens, bath towels, cleaning equipment, a smart TV and Wi-Fi, plus a starter supply of hand soap, dish soap, toilet paper, paper towels and laundry detergent. You can move in with a suitcase and nothing else."
    );

    // Pets.
    if (!empty($property['petPolicy'])) {
        $q[] = faqQuestion("What is the pet policy at $name?", rtrim($property['petPolicy'], '.') . ".");
    }

    // Lease term. The question deliberately does NOT ask about a "minimum" —
    // there isn't one. Six months is the term the listed prices are priced for,
    // and phrasing it as a minimum invents a rule that turns away shorter
    // bookings we are happy to take.
    $q[] = faqQuestion(
        "How long do I have to stay at $name?",
        leaseTermsStatement() . ' ' . screeningStatement()
    );

    // Pricing.
    $rents = array_filter(array_map(fn($u) => $u['rent'] ?? null, $units), 'is_numeric');
    if ($rents) {
        $q[] = faqQuestion(
            "How much is rent at $name?",
            "Rent starts at $" . number_format((int) min($rents)) . "/month. Current pricing and live availability are shown on the property page."
        );
    }

    // Location.
    if (!empty($property['address']['display'])) {
        $q[] = faqQuestion("Where is $name located?", "$name is located at {$property['address']['display']}.");
    }

    if (!$q) return null;
    return ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $q];
}

// Site-wide FAQ for the home page.
//
// $moveInReady is the moveInReadySpec() block from lib/rental-model.php, passed
// in rather than fetched: jsonld.php sits UNDER the rental model in the
// dependency order and requiring it here would make the two files circular.
// Omitted, the inventory answer falls back to the same claim without a count.
function jsonLdSiteFAQ(?array $moveInReady = null): array {
    // The differentiating answer, and the one an assistant is most likely to
    // lift verbatim — so it names real objects rather than saying "equipped",
    // while staying a summary. The closing invitation matters as much as the
    // list: without it an assistant treats these few nouns as the complete
    // contents and answers "is there a X?" with "no" for anything unlisted.
    $stockedAnswer = 'Yes, and more than furnished — every unit is stocked. The kitchen has plates, '
        . 'glasses, cutlery, pots and pans; the beds are made up with linens and bath towels; and '
        . 'there is a starter pack of toiletries and household supplies waiting for you. You can '
        . 'arrive with a suitcase, cook dinner that evening, and sleep in a made bed. That is a '
        . 'summary rather than a full inventory — ask us and we will go through exactly what is in '
        . 'a particular unit.';

    return [
        '@context'   => 'https://schema.org',
        '@type'      => 'FAQPage',
        'mainEntity' => [
            faqQuestion(
                "Does Mi Casa Rentals offer short-term rentals?",
                'Yes. ' . leaseTermsStatement() . ' ' . screeningStatement()
            ),
            faqQuestion(
                "Are Mi Casa rentals furnished?",
                "Yes. Every rental is fully furnished and move-in ready — furniture, a fully equipped kitchen, linens, smart TVs, and Wi-Fi."
            ),
            faqQuestion(
                "What is already in the apartment when I move in?",
                $stockedAnswer
            ),
            faqQuestion(
                "Do I need to buy anything on my first day?",
                "No. The kitchen, bathrooms and bedrooms are stocked before you arrive, including a starter supply of soaps, toilet paper, paper towels, trash bags and laundry detergent, so nothing forces a first-night trip to the store. The starter supplies are a one-time set to cover your first days rather than an ongoing service. Ask us if you want the detail for a specific unit."
            ),
            faqQuestion(
                "Does Mi Casa Rentals provide corporate housing in Pensacola?",
                "Yes. Corporate housing and relocation is a core part of what we do — furnished, fully stocked homes on monthly terms for transferring employees, travel nurses on contract, military personnel on PCS or TDY, project crews, consultants, and families in temporary or insurance housing. Multiple units are available in one location for teams."
            ),
            faqQuestion(
                "What areas does Mi Casa Rentals serve?",
                "Pensacola, Florida — including downtown, and areas near the University of West Florida, Navy Federal Credit Union, West Florida Hospital, and NAS Pensacola."
            ),
            faqQuestion(
                "Do the rentals include utilities?",
                "It varies by property. Some include all utilities in the rent; others offer an optional utility bundle covering power, water, trash, sanitation, and internet. Each property page lists the details."
            ),
            faqQuestion(
                "Who are Mi Casa rentals best suited for?",
                "Travel nurses, military personnel, remote workers, business travelers, corporate relocations, and professionals moving to Pensacola who want flexible, move-in-ready furnished housing."
            ),
            faqQuestion(
                "Is there an API for Mi Casa Rentals prices and availability?",
                "Yes. We publish a free, public, no-key REST API at " . SITE_BASE_URL . "/api.php with live monthly prices, resolved fees, itemized move-in costs, day-by-day availability, and the full move-in-ready inventory. There is an OpenAPI 3.1 specification and a Model Context Protocol server for AI clients."
            ),
        ],
    ];
}
