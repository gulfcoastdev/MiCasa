<?php
// Fill in landmark coordinates from OpenStreetMap's Nominatim geocoder.
//
//   php bin/geocode-landmarks.php            # only landmarks with null coordinates
//   php bin/geocode-landmarks.php --force    # re-geocode everything
//   php bin/geocode-landmarks.php --dry-run  # look up and report, write nothing
//
// Coordinates are looked up rather than hand-written, because a plausible-looking
// wrong coordinate puts a pin in the wrong place on a live rental site and
// misleads customers about how close something is.
//
// By default this SKIPS landmarks that already have coordinates, so a hand
// correction survives a re-run. Every result is printed with the address
// Nominatim matched, and anything landing outside the Pensacola area is flagged
// and NOT written — check those by hand rather than trusting them.
//
// Nominatim is free and needs no API key. Its usage policy requires an
// identifying User-Agent and at most one request per second; both are honored
// below. Do not run this in a loop or from a web request.

const NOMINATIM_URL   = 'https://nominatim.openstreetmap.org/search';
const NOMINATIM_AGENT = 'MiCasaRentals/1.0 (+https://www.micasa.rentals; rentalspcola@gmail.com)';
const REQUEST_DELAY   = 1.1;   // seconds between requests, per Nominatim policy

// Anything geocoded outside this box is not in the Pensacola area and is
// almost certainly a mismatch on an ambiguous name.
const PENSACOLA_BOUNDS = ['minLat' => 30.20, 'maxLat' => 30.75, 'minLon' => -87.60, 'maxLon' => -86.90];

$file    = __DIR__ . '/../assets/data/landmarks.json';
$force   = in_array('--force', $argv, true);
$dryRun  = in_array('--dry-run', $argv, true);

$data = json_decode((string) @file_get_contents($file), true);
if (!is_array($data) || empty($data['landmarks'])) {
    fwrite(STDERR, "cannot read landmarks at $file\n");
    exit(1);
}

// One Nominatim lookup. Returns [lat, lon, matchedAddress] or null.
function geocode(string $query): ?array {
    $url = NOMINATIM_URL . '?' . http_build_query([
        'q'              => $query,
        'format'         => 'jsonv2',
        'limit'          => 1,
        'addressdetails' => 0,
        // Bias toward the Pensacola area without hard-excluding a correct hit
        // just outside it (Pensacola Beach sits on a separate barrier island).
        'viewbox'        => '-87.60,30.75,-86.90,30.20',
        'countrycodes'   => 'us',
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_USERAGENT      => NOMINATIM_AGENT,
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($code !== 200 || !is_string($body)) return null;

    $results = json_decode($body, true);
    if (!is_array($results) || !isset($results[0]['lat'], $results[0]['lon'])) return null;

    return [
        (float) $results[0]['lat'],
        (float) $results[0]['lon'],
        (string) ($results[0]['display_name'] ?? ''),
    ];
}

function inPensacola(float $lat, float $lon): bool {
    return $lat >= PENSACOLA_BOUNDS['minLat'] && $lat <= PENSACOLA_BOUNDS['maxLat']
        && $lon >= PENSACOLA_BOUNDS['minLon'] && $lon <= PENSACOLA_BOUNDS['maxLon'];
}

$filled = $skipped = $failed = $suspect = 0;
$first  = true;

foreach ($data['landmarks'] as &$landmark) {
    $name = $landmark['name'] ?? $landmark['id'];

    if (!$force && isset($landmark['coordinates']['latitude'])) {
        printf("  skip    %-28s already set\n", $name);
        $skipped++;
        continue;
    }
    if (empty($landmark['query'])) {
        printf("  FAIL    %-28s no query defined\n", $name);
        $failed++;
        continue;
    }

    if (!$first) usleep((int) (REQUEST_DELAY * 1_000_000));
    $first = false;

    $result = geocode($landmark['query']);
    if ($result === null) {
        printf("  FAIL    %-28s no match for \"%s\"\n", $name, $landmark['query']);
        $failed++;
        continue;
    }

    [$lat, $lon, $matched] = $result;

    if (!inPensacola($lat, $lon)) {
        // Deliberately not written: a wrong pin is worse than a missing one.
        printf("  SUSPECT %-28s %.5f, %.5f is outside Pensacola — not written\n", $name, $lat, $lon);
        printf("          matched: %s\n", $matched);
        $suspect++;
        continue;
    }

    $landmark['coordinates'] = ['latitude' => round($lat, 6), 'longitude' => round($lon, 6)];
    printf("  ok      %-28s %.5f, %.5f\n", $name, $lat, $lon);
    printf("          matched: %s\n", mb_strimwidth($matched, 0, 96, '…'));
    $filled++;
}
unset($landmark);

echo "\n$filled filled, $skipped skipped, $suspect suspect, $failed failed\n";

if ($dryRun) {
    echo "dry run — nothing written\n";
    exit($failed + $suspect > 0 ? 1 : 0);
}

if ($filled > 0) {
    $out = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    // Match the 2-space indentation used by the other data files.
    $out = preg_replace_callback('/^(?: {4})+/m', fn($m) => str_repeat(' ', strlen($m[0]) / 2), $out) . "\n";
    file_put_contents($file, $out);
    echo "wrote " . basename($file) . "\n";
}

echo "\nVerify the pins on the map before shipping — a geocoder match is not proof\n";
echo "the pin is where you meant it to be.\n";

exit($failed + $suspect > 0 ? 1 : 0);
