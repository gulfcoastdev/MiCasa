<?php
// Tests for map landmarks and distance maths (lib/landmarks.php).
//
//   php tests/landmarks-test.php
//
// The distance figures appear next to properties as a selling point, so they
// have to be right and they have to be labelled honestly — straight-line, never
// implied drive time. Reads assets/landmarks.json from disk; no network.

require_once __DIR__ . '/harness.php';
require_once __DIR__ . '/../lib/landmarks.php';

// ─── haversine ───────────────────────────────────────────────────────────────

// Checked against geometry rather than a hardcoded expectation: one degree of
// latitude is 1/360th of the earth's circumference anywhere on the globe.
$degreeOfLatitude = 2 * M_PI * 3958.7613 / 360;   // ≈ 69.10 miles

checkNear('one degree of latitude', haversineMiles(30.0, -87.0, 31.0, -87.0), $degreeOfLatitude, 0.2);
checkNear('the same distance measured southward', haversineMiles(31.0, -87.0, 30.0, -87.0), $degreeOfLatitude, 0.2);

// A degree of longitude shrinks by cos(latitude).
checkNear('one degree of longitude at 30°N',
    haversineMiles(30.0, -87.0, 30.0, -86.0), $degreeOfLatitude * cos(deg2rad(30.0)), 0.2);

check('a point is zero miles from itself', haversineMiles(30.4, -87.2, 30.4, -87.2), 0.0);
checkNear('distance is symmetric',
    haversineMiles(30.42, -87.24, 30.53, -87.29) - haversineMiles(30.53, -87.29, 30.42, -87.24), 0.0, 0.0001);

// Sanity anchor: Pensacola to roughly New Orleans is about 170 miles.
checkNear('a long known distance', haversineMiles(30.42, -87.22, 29.95, -90.07), 170.0, 8.0);

// ─── placed landmarks ────────────────────────────────────────────────────────

$placed = placedLandmarks();
$store  = landmarkStore();

checkTrue('there are landmarks to show', count($placed) > 0);

// Unplaced landmarks are dropped once, here, so no consumer has to remember.
// A pin at 0,0 would sit in the Gulf of Guinea.
$unplaced = array_filter($store['landmarks'], fn($l) => !isset($l['coordinates']['latitude']));
check('unplaced landmarks are excluded', count($placed), count($store['landmarks']) - count($unplaced));

foreach ($placed as $l) {
    checkTrue("\"{$l['name']}\" has a real latitude", is_float($l['latitude']) && $l['latitude'] !== 0.0);
    checkTrue("\"{$l['name']}\" has an icon", is_string($l['icon']) && $l['icon'] !== '');
    checkTrue("\"{$l['name']}\" has a colour", (bool) preg_match('/^#[0-9a-f]{6}$/i', $l['color']));
    checkTrue("\"{$l['name']}\" carries an approximate flag", is_bool($l['approximate']));
    // Everything should be within the Pensacola area; anything else is a
    // geocoder mismatch that slipped through.
    checkTrue("\"{$l['name']}\" is near Pensacola",
        $l['latitude'] > 30.0 && $l['latitude'] < 31.1 && $l['longitude'] > -87.9 && $l['longitude'] < -86.6);
}

// The category join happens once in placedLandmarks() so the client never has
// to do it — verify the icon really came from the category when not overridden.
$categoriesById = [];
foreach ($store['categories'] as $c) $categoriesById[$c['id']] = $c;

foreach ($store['landmarks'] as $raw) {
    if (!isset($raw['coordinates']['latitude']) || $raw['icon'] !== null) continue;
    $resolved = null;
    foreach ($placed as $l) if ($l['id'] === $raw['id']) $resolved = $l;
    check("\"{$raw['id']}\" inherits its category icon",
        $resolved['icon'], $categoriesById[$raw['category']]['icon']);
}

// ─── landmarksNear ───────────────────────────────────────────────────────────

$downtown = ['latitude' => 30.4199, 'longitude' => -87.2385];   // 1810 W Gadsden

$near = landmarksNear($downtown, null);
check('every placed landmark is measured', count($near), count($placed));

$distances = array_column($near, 'distanceMiles');
$sorted = $distances;
sort($sorted);
check('results are sorted nearest first', $distances, $sorted);

check('the limit is respected', count(landmarksNear($downtown, 3)), 3);
check('the nearest is kept when limiting',
    landmarksNear($downtown, 3)[0]['id'], $near[0]['id']);

// A property with no coordinates cannot be measured from; it must return
// nothing rather than measure from 0,0.
check('a null coordinate yields no results', landmarksNear(null), []);
check('an incomplete coordinate yields no results', landmarksNear(['latitude' => 30.4]), []);

// ─── honest labelling ────────────────────────────────────────────────────────

// These two assertions are the point of the feature. A straight-line figure
// presented as drive time would understate every distance on the site.
foreach ($near as $n) {
    checkContains("\"{$n['name']}\" is labelled as direct distance", $n['distanceLabel'], 'mi direct');
}

$approximate = array_values(array_filter($near, fn($n) => $n['approximate']));
if ($approximate) {
    foreach ($approximate as $n) {
        checkContains("approximate pin \"{$n['name']}\" says so", $n['distanceLabel'], '(approx.)');
    }
} else {
    // Not a failure — but say so, rather than silently reporting a pass for a
    // rule nothing exercised.
    echo "     note: no approximate landmarks present, that check did not run\n";
}

$exact = array_values(array_filter($near, fn($n) => !$n['approximate']));
foreach ($exact as $n) {
    checkFalse("exact pin \"{$n['name']}\" is not marked approximate",
        str_contains($n['distanceLabel'], 'approx'));
}

// The label must carry the number it describes, so the two cannot drift apart.
foreach (array_slice($near, 0, 5) as $n) {
    checkContains("\"{$n['name']}\" label matches its figure",
        $n['distanceLabel'], number_format($n['distanceMiles'], 1));
}

// ─── map payload ─────────────────────────────────────────────────────────────

$payload = mapPayload(null);
check('no focus property by default', $payload['focusPropertyId'], null);
checkTrue('the payload carries properties', count($payload['properties']) > 0);
check('the payload carries every placed landmark', count($payload['landmarks']), count($placed));
checkTrue('the payload carries the legend', count($payload['categories']) > 0);

// Attribution is a licence obligation for the data and the tiles both.
checkContains('OpenStreetMap is credited', $payload['attribution']['data'], 'OpenStreetMap');
checkContains('the tile provider is credited', $payload['attribution']['tiles'], 'Esri');

check('a focus property is passed through', mapPayload('gadsden-community')['focusPropertyId'], 'gadsden-community');

foreach ($payload['properties'] as $p) {
    checkTrue("property \"{$p['id']}\" has a usable position",
        is_float($p['latitude']) && is_float($p['longitude']));
    checkTrue("property \"{$p['id']}\" has a link", is_string($p['url']) && $p['url'] !== '');
}

testReport('landmarks + distances');
