<?php
// Intent landing pages: one per search audience that directories currently own
// ("travel nurse housing Pensacola", "furnished rental near NAS Pensacola",
// "furnished housing near UWF"). Each page answers its question in the first
// paragraph, then backs it with facts computed from the canonical model.
//
// The copy lives here, the markup in components/audience-page.php, and each
// public URL is a three-line file that picks a config — so a fourth audience is
// one array entry plus one file.
//
// Distances are straight-line ("mi direct"), the same convention as every other
// surface (see lib/landmarks.php). Never restate them as drive times here.

require_once __DIR__ . '/rental-model.php';
require_once __DIR__ . '/landmarks.php';

function audiencePages(): array {
    return [
        'travel-nurse' => [
            'file'        => 'travel-nurse-housing-pensacola.php',
            'path'        => 'travel-nurse-housing-pensacola',   // clean URL, rewritten by .htaccess (adRoutes())
            'title'       => 'Travel Nurse Housing Pensacola | Furnished Monthly Rentals',
            'description' => 'Furnished travel nurse housing in Pensacola near West Florida Hospital, Baptist and Sacred Heart. Fully stocked, monthly terms, live availability.',
            'breadcrumb'  => 'Travel nurse housing',
            'h1'          => 'Travel Nurse Housing in Pensacola',
            'answer'      => 'Mi Casa rents furnished, fully stocked apartments and homes in Pensacola that travel nurses and medical staff book for assignment-length stays — close to West Florida Hospital, Baptist Hospital, Ascension Sacred Heart and Naval Hospital Pensacola.',
            'landmarks'   => ['west-florida-hospital', 'baptist-hospital', 'ascension-sacred-heart', 'naval-hospital-pensacola'],
            'distanceHeading' => 'Distance from each property to Pensacola hospitals',
            'faqs' => [
                'Can I rent for a 13-week travel nurse assignment?' =>
                    leaseTermsStatement() . ' Send us your assignment dates and we will quote them.',
                'Which rental is closest to my hospital?' =>
                    'See the distance table on this page: every property is listed with its straight-line distance to West Florida Hospital, Baptist Hospital, Ascension Sacred Heart and Naval Hospital Pensacola.',
                'Do the rentals come furnished and stocked?' =>
                    'Yes. Beds are made up with linens, the kitchen has cookware, dishes and cutlery, and there is a starter pack of toiletries and household supplies — arrive with a suitcase after a night shift and nothing else.',
                'Is there a background check?' => screeningStatement(),
            ],
        ],
        'military' => [
            'file'        => 'military-housing-nas-pensacola.php',
            'path'        => 'military-housing-nas-pensacola',   // clean URL, rewritten by .htaccess (adRoutes())
            'title'       => 'Furnished Rentals Near NAS Pensacola | Military Housing',
            'description' => 'Furnished monthly rentals near NAS Pensacola and Corry Station for PCS, TDY and training. Military discount, fully stocked, move in with a suitcase.',
            'breadcrumb'  => 'Military housing near NAS Pensacola',
            'h1'          => 'Furnished Rentals Near NAS Pensacola',
            'answer'      => 'Mi Casa rents furnished, fully stocked apartments and homes for service members on PCS moves, TDY and training rotations at NAS Pensacola and Corry Station, with a military discount. Our Rebecca Street apartments are inspected and approved by NAS Pensacola.',
            'landmarks'   => ['nas-pensacola', 'corry-station', 'naval-hospital-pensacola'],
            'distanceHeading' => 'Distance from each property to NAS Pensacola and Corry Station',
            'faqs' => [
                'Do you offer a military discount?' =>
                    'Yes. Military and veteran tenants get a discount — mention it when you contact us and we will include it in your quote.',
                'Can I rent while my household goods are in transit after a PCS move?' =>
                    'Yes — that is exactly what a furnished rental is for. Every unit comes with furniture, made-up beds, a stocked kitchen and a starter pack of supplies. ' . leaseTermsStatement(),
                'Are any rentals approved by the base housing office?' =>
                    'Our Rebecca Street apartments are inspected and approved by NAS Pensacola.',
                'Is there a background check?' => screeningStatement(),
            ],
        ],
        'uwf' => [
            'file'        => 'furnished-rentals-near-uwf.php',
            'path'        => 'furnished-rentals-near-uwf',   // clean URL, rewritten by .htaccess (adRoutes())
            'title'       => 'Furnished Rentals Near UWF | Pensacola Monthly Housing',
            'description' => 'Furnished monthly rentals near the University of West Florida and West Florida Hospital — Harbor Villas and Rebecca Street. Stocked, live availability.',
            'breadcrumb'  => 'Furnished rentals near UWF',
            'h1'          => 'Furnished Rentals Near UWF',
            'answer'      => 'Mi Casa rents furnished, fully stocked apartments and homes near the University of West Florida — Harbor Villas and Rebecca Street are both a short drive from campus and West Florida Hospital — for visiting faculty, grad students, researchers and families.',
            'landmarks'   => ['uwf', 'west-florida-hospital', 'navy-federal'],
            'distanceHeading' => 'Distance from each property to UWF and nearby employers',
            'faqs' => [
                'Which rentals are closest to UWF?' =>
                    'Harbor Villas and Rebecca Street are our closest properties to campus — see the distance table on this page for the exact straight-line distance from each.',
                'Can I rent for one semester?' =>
                    leaseTermsStatement() . ' Send us your semester dates and we will quote them.',
                'Do the rentals come furnished?' =>
                    'Yes, furnished and stocked: made-up beds, a kitchen with cookware and dishes, towels, and a starter pack of supplies.',
                'Is there a background check?' => screeningStatement(),
            ],
        ],
    ];
}

// Straight-line distance from every property to each of the page's landmarks,
// properties ordered by their distance to the page's primary (first) landmark.
function audienceDistanceTable(array $landmarkIds, array $properties): array {
    $placed = [];
    foreach (placedLandmarks() as $l) $placed[$l['id']] = $l;
    $landmarks = array_values(array_filter(array_map(fn($id) => $placed[$id] ?? null, $landmarkIds)));

    $rows = [];
    foreach ($properties as $p) {
        $c = $p['address']['coordinates'] ?? null;
        if (!isset($c['latitude'], $c['longitude'])) continue;
        $miles = [];
        foreach ($landmarks as $l) {
            $miles[$l['id']] = round(haversineMiles((float) $c['latitude'], (float) $c['longitude'],
                $l['latitude'], $l['longitude']), 1);
        }
        $rows[] = ['property' => $p, 'miles' => $miles];
    }
    $primary = $landmarks[0]['id'] ?? null;
    if ($primary) usort($rows, fn($a, $b) => $a['miles'][$primary] <=> $b['miles'][$primary]);

    return ['landmarks' => $landmarks, 'rows' => $rows];
}
