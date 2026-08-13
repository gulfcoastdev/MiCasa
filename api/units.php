<?php
// GET /api/v1/units  —  the rentable units, filtered.
// GET /api/v1/units?unit=<id|slug>  —  one unit, with its property context.
//
// The main entry point for "what have you got". Filters combine with AND; an
// omitted filter does not constrain. Results come back cheapest first, each with
// live availability, a resolved fee set, a move-in cost breakdown, photos with
// alt text, and the canonical page URL for the unit.

require_once __DIR__ . '/../lib/api.php';

apiBegin();

// A named unit is a lookup, not a search: filters are meaningless alongside it
// and are ignored rather than silently narrowing the result to nothing.
if (($requested = apiStringParam('unit')) !== null) {
    $unit = apiRequireUnit($requested);

    apiSend('units', [
        'unit'        => $unit,
        'moveInReady' => moveInReadySpec(),
    ]);
}

$limit   = apiIntParam('limit', 25, 1, 100);
$filters = apiUnitFilters();
$matched = searchRentalUnits($filters);
$units   = array_slice($matched, 0, $limit);

apiSend('units', [
    'count'      => count($units),
    'totalMatch' => count($matched),
    'truncated'  => count($matched) > count($units),
    'limit'      => $limit,
    'filters'    => (object) $filters,
    'priceRange' => apiPriceRange($matched),
    'units'      => $units,
]);
