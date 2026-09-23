<?php
// The rental data admin — LOCAL ONLY. Never deployed.
//
// This is the one place in the project that WRITES assets/data/property-data.json
// from a web request. Nowhere else in this codebase accepts a POST, holds a
// session, or authenticates anybody: the public site is entirely read-only, and
// so is the public API. That is why this file has no login — the security model
// is that it is unreachable, not that it is guarded.
//
// Three independent defences keep it that way, and all three are required
// because any one of them alone can be defeated:
//
//   1. adminAssertLocal() refuses a request whose REMOTE_ADDR is not loopback.
//   2. It also refuses anything that is not PHP's built-in development server,
//      so the file is inert even if it somehow reaches Apache.
//   3. bin/deploy.sh excludes it, so it is not present in production to be
//      reached at all. tests/deploy-test.php fails if that exclusion is removed.
//
// Defence 3 is the one that matters most and the one most easily lost: bin/ is
// otherwise deployed in full, so an admin file added without an exclusion ships
// to a public host as an unauthenticated write endpoint.
//
// See specs/001-rental-data-admin/ for the specification, and research.md R1 for
// why all three defences rather than one.

require_once __DIR__ . '/rental-model.php';
require_once __DIR__ . '/schema-validate.php';
require_once __DIR__ . '/property-store.php';

const ADMIN_DATA_FILE   = __DIR__ . '/../assets/data/property-data.json';
const ADMIN_SCHEMA_FILE = __DIR__ . '/../schema/property-data.schema.json';
// PHP's default 2M upload cap rejects most phone/camera photos, so the admin
// must be served with raised limits (php -S ignores .user.ini).
const ADMIN_SERVE_CMD = 'php -d upload_max_filesize=50M -d post_max_size=200M -S localhost:8000 bin/router.php';

// ─── Access ───────────────────────────────────────────────────────────────────

// Refuse anything that is not a local request to the development server.
//
// Called as the first executable statement of admin.php, before any file is
// read, so a refused request touches no data at all.
//
// The failure message deliberately says nothing about what the check is or what
// would satisfy it. A 403 that explains itself is a 403 that helps someone get
// past it.
function adminAssertLocal(): void {
    // REMOTE_ADDR is set by the server from the actual TCP peer. A client cannot
    // forge it — X-Forwarded-For is a request header and is deliberately ignored
    // here, because trusting it is exactly how a "localhost only" check becomes
    // a header away from being no check at all.
    $addr = $_SERVER['REMOTE_ADDR'] ?? '';
    $isLoopback = in_array($addr, ['127.0.0.1', '::1'], true);

    // The built-in server is the only thing that reports this. Apache, nginx and
    // LiteSpeed never do, so the file cannot execute meaningfully on the host
    // even if the deploy exclusion were removed.
    $software = $_SERVER['SERVER_SOFTWARE'] ?? '';
    $isDevServer = str_contains($software, 'Development Server');

    if ($isLoopback && $isDevServer) return;

    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow');
    exit("Not available.\n");
}

// The same test as a predicate, for the test suite. Kept beside the enforcement
// so the two cannot drift: a test asserting different logic proves nothing.
function adminRequestIsLocal(array $server): bool {
    return in_array($server['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && str_contains($server['SERVER_SOFTWARE'] ?? '', 'Development Server');
}

// ─── Reading ──────────────────────────────────────────────────────────────────

// Every unit, flattened, in the shape the grid renders.
//
// Reads through rentalCatalog() rather than the authoring file, so the figures
// on screen are the ones the public site, the API and the MCP server publish —
// including the all-in monthly cost, which is derived, not stored. Editing a
// rent while looking at a stale number is how you agree the wrong price.
function adminLoadUnits(): array {
    $rows = [];
    foreach (rentalCatalog()['properties'] as $property) {
        $billing = utilityBilling($property['utilityBundle']);
        foreach ($property['units'] as $unit) {
            $extra = $unit['utilityBundle']['includedInRent']
                ? 0 : (int) $unit['utilityBundle']['price'];
            $rows[] = [
                'id'            => $unit['id'],
                'shortName'     => $unit['shortName'] ?? $unit['name'],
                'propertyId'    => $property['id'],
                'propertyName'  => $property['name'],
                'bedrooms'      => $unit['bedrooms'],
                'bathrooms'     => $unit['bathrooms'],
                'rent'          => (int) $unit['rent']['amount'],
                'allIn'         => (int) $unit['rent']['amount'] + $extra,
                'utilitiesExtra'=> $extra,
                'utilityNote'   => $billing['short'] ?? null,
                'featured'      => (bool) $unit['featured'],
                'status'        => $unit['status'],
                // Read-only: supplied by Hospitable and overwritten on every
                // request, so an editable field here would be a lie.
                'availability'  => $unit['availability']['label'],
                'photoCount'    => count($unit['media']['images']),
                'url'           => $unit['url'],
            ];
        }
    }
    return $rows;
}

// The status values the data already uses. Deliberately derived rather than
// hard-coded: a list in two places is a list that disagrees with itself.
function adminKnownStatuses(): array {
    $seen = [];
    foreach (getPropertyStore()['properties'] as $property) {
        foreach ($property['units'] as $unit) {
            if (!empty($unit['status'])) $seen[$unit['status']] = true;
        }
    }
    return array_keys($seen);
}

// ─── Field validation ─────────────────────────────────────────────────────────

// A rent, or an error message naming the unit and saying what is wrong.
//
// Blank and 0 are both refused, and for the same reason: in this data 0 means
// "this charge does not apply" and null means "not published". Neither is a
// thing a rent can be, and letting one be typed by accident publishes a unit as
// free. See the constitution, Null Is Not Zero.
function adminValidateRent($raw, string $label): ?string {
    $value = is_string($raw) ? trim($raw) : $raw;

    if ($value === '' || $value === null) {
        return "$label: rent is required. Leave the existing value if it has not changed.";
    }
    // Accept "1590" and "1,590"; reject "1590.50", "1 590", "abc".
    $clean = is_string($value) ? str_replace(',', '', $value) : $value;
    if (!is_numeric($clean)) {
        return "$label: rent must be a number — got \"$value\".";
    }
    if ((float) $clean != (int) $clean) {
        return "$label: rent must be a whole number of dollars — got \"$value\".";
    }
    if ((int) $clean <= 0) {
        return "$label: rent must be greater than zero. A rent of 0 would publish this unit as free.";
    }
    return null;
}

// Non-blocking sanity check. A rent an order of magnitude away from its
// neighbours is far more likely to be a typo than a decision, but it is not
// this code's place to refuse it.
function adminRentWarning(int $rent, array $allRents, string $label): ?string {
    $others = array_values(array_filter($allRents, fn($r) => $r > 0));
    if (count($others) < 3) return null;
    sort($others);
    $median = $others[intdiv(count($others), 2)];
    if ($rent < $median / 3) {
        return "$label: \$" . number_format($rent) . " is far below the other units (median \$"
             . number_format($median) . "). Confirm this is intended.";
    }
    if ($rent > $median * 3) {
        return "$label: \$" . number_format($rent) . " is far above the other units (median \$"
             . number_format($median) . "). Confirm this is intended.";
    }
    return null;
}

function adminValidateStatus($raw, string $label): ?string {
    $value = is_string($raw) ? trim($raw) : '';
    if ($value === '') return "$label: status is required.";
    $known = adminKnownStatuses();
    if (!in_array($value, $known, true)) {
        return "$label: \"$value\" is not a status this site publishes. Known: " . implode(', ', $known) . '.';
    }
    return null;
}

// ─── Writing ──────────────────────────────────────────────────────────────────

// Apply submitted values to a decoded copy of the authoring file, in place.
//
// Mutates the existing records rather than rebuilding them from form fields.
// That is deliberate: every unit must carry every key (the uniformity rule the
// validator enforces), and a record reassembled from a form is a record missing
// whatever the form did not happen to include.
//
// Returns [$data, $changes]. Only fields whose value actually differs are
// recorded as changes, so an untouched form produces an empty diff.
function adminApplyEdits(array $data, array $edits): array {
    $changes = [];

    foreach ($data['properties'] as &$property) {
        foreach ($property['units'] as &$unit) {
            $id = $unit['id'];
            if (!isset($edits[$id]) || !is_array($edits[$id])) continue;
            $edit  = $edits[$id];
            $label = $unit['shortName'] ?? $unit['name'] ?? $id;

            if (array_key_exists('rent', $edit)) {
                $new = (int) str_replace(',', '', (string) $edit['rent']);
                if ($new !== (int) $unit['rent']) {
                    $changes[] = ['unit' => $id, 'label' => $label, 'field' => 'rent',
                                  'before' => (int) $unit['rent'], 'after' => $new];
                    $unit['rent'] = $new;
                }
            }
            if (array_key_exists('featured', $edit)) {
                $new = (bool) $edit['featured'];
                if ($new !== (bool) $unit['featured']) {
                    $changes[] = ['unit' => $id, 'label' => $label, 'field' => 'featured',
                                  'before' => $unit['featured'] ? 'yes' : 'no',
                                  'after'  => $new ? 'yes' : 'no'];
                    $unit['featured'] = $new;
                }
            }
            if (array_key_exists('status', $edit)) {
                $new = trim((string) $edit['status']);
                if ($new !== (string) $unit['status']) {
                    $changes[] = ['unit' => $id, 'label' => $label, 'field' => 'status',
                                  'before' => $unit['status'], 'after' => $new];
                    $unit['status'] = $new;
                }
            }
        }
        unset($unit);
    }
    unset($property);

    return [$data, $changes];
}

// The whole dataset against its contract, plus the cross-record rules a JSON
// Schema cannot express. Same validator and same rules bin/validate-data.php
// uses — a second implementation would eventually disagree with the first.
function adminValidateAll(array $data): array {
    $schema = json_decode((string) @file_get_contents(ADMIN_SCHEMA_FILE), true);
    if (!is_array($schema)) return ['The data schema could not be read; refusing to write.'];

    $errors = schemaValidate($data, $schema);

    // Unit ids key the flat Hospitable availability map, so a collision would
    // silently swap two units' calendars.
    $seen = [];
    foreach ($data['properties'] ?? [] as $property) {
        foreach ($property['units'] ?? [] as $unit) {
            $id = $unit['id'] ?? '?';
            if (isset($seen[$id])) {
                $errors[] = "Two units share the id \"$id\" — ids must be unique across all properties.";
            }
            $seen[$id] = true;

            $hid = $unit['hospitableId'] ?? null;
            if ($hid !== null && defined('HOSPITABLE_BLOCKLIST') && in_array($hid, HOSPITABLE_BLOCKLIST, true)) {
                $errors[] = "Unit \"$id\" points at a blocklisted combined listing.";
            }
        }
    }
    return $errors;
}

// Write via a temp file and rename, so a reader never sees a half-written file
// and a failure mid-write leaves the original intact. Same pattern as
// lib/network.php and lib/hospitable.php.
function adminWriteAtomic(string $file, array $data): bool {
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) return false;

    // PHP indents with four spaces; this file is written with two. Left alone,
    // a one-number edit rewrites all 1,017 lines and the git diff becomes
    // useless — which matters here more than it looks, because version history
    // IS the record of what a price used to be. Halving the indentation makes a
    // price change show up as a one-line diff.
    //
    // Safe as a line-anchored substitution: JSON escapes newlines inside string
    // values, so the only line starts in the document are structural.
    $json = preg_replace_callback(
        '/^(?: {4})+/m',
        fn(array $m) => str_repeat(' ', strlen($m[0]) / 2),
        $json
    );
    if ($json === null) return false;

    $tmp = $file . '.tmp.' . getmypid();
    if (file_put_contents($tmp, $json . "\n") === false) {
        @unlink($tmp);
        return false;
    }
    if (!rename($tmp, $file)) {
        @unlink($tmp);
        return false;
    }
    return true;
}

// Rebuild llms.txt, llms-full.txt and sitemap.xml.
//
// Shelled out rather than required: bin/generate-static.php calls exit() on
// failure, which inside a web request would end the response mid-page and leave
// the operator with a blank screen after a successful write.
function adminRegenerate(): array {
    $script = escapeshellarg(dirname(__DIR__) . '/bin/generate-static.php');
    $php    = escapeshellarg(PHP_BINARY);
    exec("$php $script 2>&1", $output, $status);
    return ['ok' => $status === 0, 'output' => implode("\n", $output)];
}

// ─── The save ─────────────────────────────────────────────────────────────────

// Validate, then write, then regenerate — abandoning at the first failure.
//
// Re-reads the authoring file from disk rather than trusting anything the
// browser sent back. That also limits the blast radius of the accepted
// concurrent-edit risk: only the fields actually submitted are overwritten, so
// an unrelated edit made in a text editor survives this save.
//
// Returns:
//   ok          bool    did the data change reach disk
//   errors      array   why not, in language the operator can act on
//   warnings    array   things worth a second look that do not block
//   changes     array   field-level before/after
//   regenerated bool    were the derived files rebuilt
//   stale       bool    data written but derived files NOT rebuilt (FR-017)
function adminSave(array $edits, ?string $dataFile = null): array {
    $dataFile = $dataFile ?? ADMIN_DATA_FILE;
    $result = ['ok' => false, 'errors' => [], 'warnings' => [],
               'changes' => [], 'regenerated' => false, 'stale' => false];

    $data = json_decode((string) @file_get_contents($dataFile), true);
    if (!is_array($data)) {
        $result['errors'][] = 'The data file could not be read. Nothing was written.';
        return $result;
    }

    // Field-level checks first, so the operator sees "rent must be a whole
    // number" rather than a JSON Schema path.
    $labels = [];
    $rents  = [];
    foreach ($data['properties'] as $property) {
        foreach ($property['units'] as $unit) {
            $labels[$unit['id']] = $unit['shortName'] ?? $unit['name'] ?? $unit['id'];
            $rents[] = (int) $unit['rent'];
        }
    }

    foreach ($edits as $id => $edit) {
        $label = $labels[$id] ?? $id;
        if (!isset($labels[$id])) {
            $result['errors'][] = "No unit with id \"$id\".";
            continue;
        }
        if (array_key_exists('rent', $edit)) {
            if ($error = adminValidateRent($edit['rent'], $label)) {
                $result['errors'][] = $error;
            } else {
                $clean = (int) str_replace(',', '', (string) $edit['rent']);
                if ($w = adminRentWarning($clean, $rents, $label)) $result['warnings'][] = $w;
            }
        }
        if (array_key_exists('status', $edit)) {
            if ($error = adminValidateStatus($edit['status'], $label)) $result['errors'][] = $error;
        }
    }
    if ($result['errors']) return $result;   // nothing written

    [$data, $changes] = adminApplyEdits($data, $edits);
    $result['changes'] = $changes;

    if ($errors = adminValidateAll($data)) {
        $result['errors'] = array_merge($result['errors'], $errors);
        return $result;                       // still nothing written
    }

    if ($changes === []) {
        $result['ok'] = true;                 // nothing to do; not a failure
        $result['regenerated'] = true;
        return $result;
    }

    if (!adminWriteAtomic($dataFile, $data)) {
        $result['errors'][] = 'The data file could not be written. Nothing was changed.';
        return $result;
    }
    $result['ok'] = true;

    // Only regenerate for the real file — a test working on a copy must not
    // rewrite the site's published files.
    if ($dataFile === ADMIN_DATA_FILE) {
        $regen = adminRegenerate();
        $result['regenerated'] = $regen['ok'];
        $result['stale'] = !$regen['ok'];
        if (!$regen['ok']) {
            $result['warnings'][] = 'Saved, but llms.txt and sitemap.xml could NOT be rebuilt, '
                . 'so the published files are now stale. Run: php bin/generate-static.php';
        }
    } else {
        $result['regenerated'] = true;
    }

    return $result;
}

// ─── Publishing ───────────────────────────────────────────────────────────────

// bin/deploy.sh already validates, regenerates, runs the suite, fingerprints the
// target directory, refuses any site that is not this one, protects the
// server-only paths, stamps the commit and smoke-tests the result.
//
// So the admin SHELLS OUT to it and adds no flags of its own beyond --go.
// Reimplementing any of that here would create a second, weaker publishing path
// — and the half that would get reimplemented badly is exactly the dangerous
// half. It also means every guard the script grows later applies for free.

function adminDeployConfigured(): bool {
    return is_file(dirname(__DIR__) . '/config/deploy.conf');
}

// Run the deploy script and capture everything it says.
//
// $go = false is the script's dry-run default and changes nothing on the server.
function adminRunDeploy(bool $go): array {
    $root = dirname(__DIR__);

    if (!adminDeployConfigured()) {
        return [
            'ok' => false,
            'output' => "config/deploy.conf is missing.\n\n"
                . "Copy config/deploy.conf.example to config/deploy.conf and fill it in.",
        ];
    }

    // rsync plus the test suite can take well over a minute; the default limit
    // would cut the response off mid-deploy and leave the operator unable to
    // tell whether it finished.
    @set_time_limit(600);

    $cmd = 'cd ' . escapeshellarg($root) . ' && sh bin/deploy.sh'
         . ($go ? ' --go' : '') . ' 2>&1';
    exec($cmd, $output, $status);

    // bin/deploy.sh colours its output for a terminal. Rendered into HTML those
    // escape sequences appear as literal "[31mwarn[0m" noise, which buries the
    // very warnings they were meant to highlight.
    $clean = preg_replace('/\033\[[0-9;]*m/', '', implode("\n", $output));

    return ['ok' => $status === 0, 'output' => $clean];
}

// What would change on the live site, without changing it.
function adminPublishPreview(): array {
    return adminRunDeploy(false);
}

// Publish. Requires an explicit confirmation from the caller.
function adminPublish(): array {
    return adminRunDeploy(true);
}
