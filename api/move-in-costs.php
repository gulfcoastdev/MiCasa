<?php
// GET /api/v1/move-in-costs?unit=<id|slug>&adults=2
//
// What it actually costs to get the keys, itemized and split by when each line
// is due:
//   dueAtMoveIn  — paid to move in, and the only bucket counted in `total`
//   dueLater     — owed under the lease but not now (a cleaning fee at move-out)
//   conditional  — owed only if something applies (an approved pet)
//
// `total` is null whenever any dueAtMoveIn line is undisclosed, with the missing
// keys named in `undisclosed`. A partial sum would read as a complete quote and
// understate what a tenant owes, so it is withheld rather than approximated.

require_once __DIR__ . '/../lib/api.php';

apiBegin();

$requested = apiRequiredParam('unit', ['knownUnitIds' => array_column(rentalUnits(), 'id')]);
$adults    = apiIntParam('adults', 1, 1, 10);
$unit      = apiRequireUnit($requested);

// Re-derived against the raw records so the applicant count reaches per-adult fees.
[$rawProperty, $rawUnit] = apiRawUnit($unit['id']);
$moveIn = unitMoveInCost($rawProperty, $rawUnit, $adults);

apiSend('move-in-costs', [
    'unitId'       => $unit['id'],
    'unitName'     => $unit['name'],
    'propertyId'   => $unit['propertyId'],
    'propertyName' => $unit['propertyName'],
    'url'          => $unit['url'],
    'adults'       => $adults,
    'rent'         => $unit['rent'],
    'fees'         => unitFees($rawProperty, $rawUnit, $adults),
    'moveInCost'   => $moveIn,
    'screening'    => $unit['screening'],
    'utilities'    => $unit['utilityBundle'],
    'guidance'     => $moveIn['complete']
        ? 'Every component of the move-in total is published, so this total is complete.'
        : 'Some fees are not published yet, so no move-in total is given. Contact Mi Casa Rentals for the outstanding figures: ' . implode(', ', $moveIn['undisclosed']) . '.',
    'contact'      => rentalCatalog()['contact'],
]);
