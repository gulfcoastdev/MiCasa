<?php
// GET /api/v1/properties  —  every building, summarized.
// GET /api/v1/properties?property=<id|slug>  —  one building, with all its units.
//
// A property is the building; a unit is what someone actually leases. Use this
// endpoint to orient — neighbourhoods, addresses, utility billing, pet and
// parking policy, reviews — and /api/v1/units to search what is rentable.

require_once __DIR__ . '/../lib/api.php';

apiBegin();

if (($requested = apiStringParam('property')) !== null) {
    apiSend('properties', ['property' => apiRequireProperty($requested)]);
}

$catalog     = rentalCatalog();
$includeUnits = filter_var($_GET['includeUnits'] ?? false, FILTER_VALIDATE_BOOL);

// Summaries by default: the full unit records multiply the response size several
// times over, and a caller choosing between buildings does not need them yet.
$properties = array_map(function (array $property) use ($includeUnits): array {
    if ($includeUnits) return $property;

    $rents = array_values(array_filter(
        array_column(array_column($property['units'], 'rent'), 'amount'), 'is_numeric'
    ));
    $beds = array_values(array_filter(array_column($property['units'], 'bedrooms'), 'is_numeric'));

    return [
        'id'            => $property['id'],
        'slug'          => $property['slug'],
        'name'          => $property['name'],
        'url'           => $property['url'],
        'summary'       => $property['description']['short'],
        // The summary drops the units, not the picture. A consumer choosing
        // between buildings needs a thumbnail as much as a price, and making it
        // fetch each property individually just to show one image defeats the
        // point of a list endpoint.
        'media'         => $property['media'],
        'address'       => $property['address'],
        'nearby'        => $property['nearby'],
        'squareFootage' => $property['squareFootage'],
        'unitCount'     => $property['unitCount'],
        'unitIds'       => array_column($property['units'], 'id'),
        'unitsAvailableNow' => count(array_filter(
            $property['units'], fn($u) => $u['availability']['availableNow']
        )),
        'rentRange' => [
            'currency' => 'USD', 'period' => 'month',
            'min' => $rents ? min($rents) : null,
            'max' => $rents ? max($rents) : null,
        ],
        'bedrooms' => ['min' => $beds ? min($beds) : null, 'max' => $beds ? max($beds) : null],
        'utilityBundle' => $property['utilityBundle'],
        'policies'      => $property['policies'],
        'amenities'     => $property['amenities'],
        'reviews'       => [
            'count'         => $property['reviews']['count'],
            'averageRating' => $property['reviews']['averageRating'],
        ],
    ];
}, $catalog['properties']);

apiSend('properties', [
    'count'       => count($properties),
    'includeUnits' => $includeUnits,
    'priceRange'  => apiPriceRange(rentalUnits()),
    'moveInReady' => [
        'summary'    => $catalog['moveInReady']['summary'],
        'highlights' => $catalog['moveInReady']['highlights'],
        'detail'     => apiEndpointUrl('move-in-ready'),
    ],
    'properties'  => $properties,
]);
