<?php
// GET /api/v1/pricing  —  every price in one call.
// GET /api/v1/pricing?unit=<id|slug>&adults=2
//
// Rent, what utilities cost on top of it, the resolved fee set, and the total
// due at move-in — for every unit, or for one. Built for consumers that track
// only what things cost and do not want the photos, amenities and descriptions
// that come with /api/v1/units.
//
// Two things this endpoint refuses to do, both deliberate:
//   - it never reports an unpublished fee as $0. Undisclosed fees carry
//     amount null and disclosed false.
//   - moveInCost.total is null whenever any component of it is undisclosed,
//     because a partial sum reads as a complete quote and understates the cost.

require_once __DIR__ . '/../lib/api.php';

apiBegin();

$adults = apiIntParam('adults', 1, 1, 10);

if (($requested = apiStringParam('unit')) !== null) {
    $unit = apiRequireUnit($requested);
    apiSend('pricing', [
        'adults'  => $adults,
        'pricing' => apiUnitPricing($unit, $adults),
    ]);
}

$units = rentalUnits();

apiSend('pricing', [
    'count'      => count($units),
    'adults'     => $adults,
    'currency'   => 'USD',
    'period'     => 'month',
    'leaseTerms' => 'Published rents apply to leases of 6 months or longer. Shorter furnished stays are booked separately — see /api/v1/contact.',
    'priceRange' => apiPriceRange($units),
    'pricing'    => array_map(fn(array $u) => apiUnitPricing($u, $adults), $units),
]);
