<?php
// Check that the rental data still matches its declared schema.
//
//   php bin/validate-data.php          # source file + canonical catalog output
//   php bin/validate-data.php --source # source file only (no Hospitable calls)
//
// Run this after editing assets/data/property-data.json. The source check is
// offline; the catalog check builds the merged view model, which may refresh the
// Hospitable availability cache if it has passed its TTL.
//
// Exits non-zero when anything fails, so it can gate a deploy.

require_once __DIR__ . '/../lib/schema-validate.php';

$root       = dirname(__DIR__);
$sourceOnly = in_array('--source', $argv, true);
$failed     = false;

function loadJson(string $path): array {
    $decoded = json_decode((string) @file_get_contents($path), true);
    if (!is_array($decoded)) {
        fwrite(STDERR, "cannot read or parse $path\n");
        exit(1);
    }
    return $decoded;
}

function report(string $label, array $errors): bool {
    if (!$errors) {
        echo "OK   $label\n";
        return true;
    }
    echo "FAIL $label (" . count($errors) . " error" . (count($errors) === 1 ? '' : 's') . ")\n";
    foreach (array_slice($errors, 0, 40) as $error) echo "       $error\n";
    if (count($errors) > 40) echo '       … ' . (count($errors) - 40) . " more\n";
    return false;
}

// ── Source file ──────────────────────────────────────────────────────────────
$data   = loadJson("$root/assets/data/property-data.json");
$schema = loadJson("$root/schema/property-data.schema.json");
$failed = !report('assets/data/property-data.json', schemaValidate($data, $schema)) || $failed;

// Cross-record rules a JSON Schema cannot express on its own.
$structural = [];
$seenUnits = $seenProps = $seenSlugs = [];
foreach ($data['properties'] as $i => $property) {
    $pid = $property['id'] ?? "#$i";
    if (isset($seenProps[$pid]))                 $structural[] = "duplicate property id \"$pid\"";
    if (isset($seenSlugs[$property['slug'] ?? ''])) $structural[] = "duplicate property slug \"{$property['slug']}\"";
    $seenProps[$pid] = $seenSlugs[$property['slug'] ?? ''] = true;

    foreach ($property['units'] ?? [] as $unit) {
        $uid = $unit['id'] ?? '?';
        // Unit ids key the Hospitable availability map, which is flat across
        // every property — a collision would silently swap two units' calendars.
        if (isset($seenUnits[$uid])) $structural[] = "duplicate unit id \"$uid\" (unit ids must be unique across ALL properties)";
        $seenUnits[$uid] = true;

        $hid = $unit['hospitableId'] ?? null;
        if ($hid !== null && defined('HOSPITABLE_BLOCKLIST') && in_array($hid, HOSPITABLE_BLOCKLIST, true)) {
            $structural[] = "unit \"$uid\" points at blocklisted combined listing $hid";
        }
    }
}
$failed = !report('cross-record rules', $structural) || $failed;

// ── Landmarks ────────────────────────────────────────────────────────────────
$landmarks       = loadJson("$root/assets/data/landmarks.json");
$landmarkSchema  = loadJson("$root/schema/landmarks.schema.json");
$failed = !report('assets/data/landmarks.json', schemaValidate($landmarks, $landmarkSchema)) || $failed;

$landmarkIssues = [];
$categoryIds    = array_column($landmarks['categories'], 'id');
$seenLandmarks  = [];
$unplaced       = [];

foreach ($landmarks['landmarks'] as $landmark) {
    $id = $landmark['id'] ?? '?';
    if (isset($seenLandmarks[$id])) $landmarkIssues[] = "duplicate landmark id \"$id\"";
    $seenLandmarks[$id] = true;

    // A category typo would silently drop the marker's icon and colour.
    if (!in_array($landmark['category'] ?? '', $categoryIds, true)) {
        $landmarkIssues[] = "landmark \"$id\" has unknown category \"{$landmark['category']}\"";
    }
    if (!isset($landmark['coordinates']['latitude'])) $unplaced[] = $id;
}
$failed = !report('landmark cross-record rules', $landmarkIssues) || $failed;

// Unplaced landmarks are a warning, not a failure — they are skipped everywhere
// by design, and waiting on OpenStreetMap should not block a deploy.
if ($unplaced) {
    echo 'WARN not placed, skipped by the map: ' . implode(', ', $unplaced) . "\n";
    echo "       run: php bin/geocode-landmarks.php\n";
}

// ── Canonical catalog ────────────────────────────────────────────────────────
if (!$sourceOnly) {
    require_once "$root/lib/rental-model.php";
    $catalogSchema = loadJson("$root/schema/rental-catalog.schema.json");
    $failed = !report('canonical catalog (rentalCatalog())', schemaValidate(rentalCatalog(), $catalogSchema)) || $failed;

    // The uniformity guarantee the schema exists to protect: every unit must
    // expose exactly the same keys, whatever property it belongs to.
    $shape = [];
    $drift = [];
    foreach (rentalUnits() as $unit) {
        $keys = array_keys($unit);
        sort($keys);
        $shape[implode(',', $keys)][] = $unit['id'];
    }
    if (count($shape) > 1) {
        $drift[] = 'units do not share one key set — ' . count($shape) . ' distinct shapes:';
        foreach ($shape as $keys => $ids) {
            $drift[] = '  [' . implode(', ', $ids) . '] => ' . $keys;
        }
    }
    $failed = !report('unit shape uniformity', $drift) || $failed;

    // Every field a card PRINTS must actually be there.
    //
    // components/featured-card.php and components/building-card.php have no
    // fallbacks in them on purpose: a missing address or rent is a data bug,
    // and the old client renderers hid exactly that behind chains of `||`
    // defaults, so a blank field looked like a design choice instead of
    // something to go and fill in. This is the notification — named record,
    // named field, deploy blocked.
    $missing = [];
    foreach (rentalCatalog()['properties'] as $p) {
        foreach ([
            'name'              => $p['name'] ?? null,
            'shortName'         => $p['shortName'] ?? null,
            'url'               => $p['url'] ?? null,
            'description.short' => $p['description']['short'] ?? null,
            'address.display'   => $p['address']['display'] ?? null,
            'squareFootage'     => $p['squareFootage'] ?? null,
            'media.imagePath'   => $p['media']['imagePath'] ?? null,
        ] as $field => $value) {
            if ($value === null || $value === '') {
                $missing[] = "property \"{$p['id']}\" has no $field — the building card prints it";
            }
        }
    }

    foreach (rentalUnits() as $u) {
        $d = rentalUnitDetail($u['id']);
        $required = [
            'property.shortName'                 => $d['property']['shortName'] ?? null,
            'address.display'                    => $d['address']['display'] ?? null,
            'bedrooms'                           => $d['bedrooms'] ?? null,
            'bathrooms'                          => $d['bathrooms'] ?? null,
            'squareFootage'                      => $d['squareFootage'] ?? null,
            'rent.amount'                        => $d['rent']['amount'] ?? null,
            'screening.ratesPricedForMonths'     => $d['screening']['ratesPricedForMonths'] ?? null,
            'availability.label'                 => $d['availability']['label'] ?? null,
            'links.unit'                         => $d['links']['unit'] ?? null,
            'media.images[0].src'                => $d['media']['images'][0]['src'] ?? null,
        ];
        // Rent that excludes utilities has to name the bundle price, or the
        // card cannot state the all-in total it promises.
        if (!($d['utilityBundle']['includedInRent'] ?? false)) {
            $required['utilityBundle.price'] = $d['utilityBundle']['price'] ?? null;
        }
        foreach ($required as $field => $value) {
            if ($value === null || $value === '') {
                $missing[] = "unit \"{$u['id']}\" has no $field — a card prints it";
            }
        }
    }
    $failed = !report('cards have what they print', $missing) || $failed;
}

exit($failed ? 1 : 0);
