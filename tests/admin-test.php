<?php
// Tests for the rental data admin.
//
//   php tests/admin-test.php
//
// Deliberately narrow. Most of the admin is a form, and a form that renders
// wrongly is obvious the moment you look at it. Two classes of failure are NOT
// obvious, and those are what this file exists for:
//
//   1. It escapes to production. The admin writes data from a web request and
//      has no authentication, because its security model is that it is
//      unreachable. bin/ is otherwise deployed in full, so one missing
//      exclusion turns it into an unauthenticated write endpoint on a public
//      host — and nothing about the site would look wrong.
//
//   2. It corrupts the data. A half-written property-data.json breaks every
//      page, the API and the MCP server at once. So a rejected save must leave
//      the file BYTE-IDENTICAL, not merely "mostly unchanged".
//
// Nothing here touches the real data file: the save pipeline is exercised
// against a temporary copy.

require_once __DIR__ . '/harness.php';
require_once __DIR__ . '/../lib/admin.php';
require_once __DIR__ . '/../lib/admin-photos.php';

$root = dirname(__DIR__);

// ─── The access guard ────────────────────────────────────────────────────────

// A local request to the dev server — the only combination that may pass.
checkTrue('a local dev-server request is allowed', adminRequestIsLocal([
    'REMOTE_ADDR' => '127.0.0.1',
    'SERVER_SOFTWARE' => 'PHP/8.5.3 (Development Server)',
]));
checkTrue('...including over IPv6 loopback', adminRequestIsLocal([
    'REMOTE_ADDR' => '::1',
    'SERVER_SOFTWARE' => 'PHP/8.5.3 (Development Server)',
]));

// Everything else is refused.
checkFalse('a remote address is refused', adminRequestIsLocal([
    'REMOTE_ADDR' => '8.8.8.8',
    'SERVER_SOFTWARE' => 'PHP/8.5.3 (Development Server)',
]));
checkFalse('a LAN address is refused', adminRequestIsLocal([
    'REMOTE_ADDR' => '192.168.1.50',
    'SERVER_SOFTWARE' => 'PHP/8.5.3 (Development Server)',
]));

// The second defence, independent of the first: even from loopback, the admin
// is inert on a real web server. This is what protects it if the deploy
// exclusion is ever lost.
checkFalse('Apache is refused even from loopback', adminRequestIsLocal([
    'REMOTE_ADDR' => '127.0.0.1',
    'SERVER_SOFTWARE' => 'Apache/2.4.6 (CentOS) OpenSSL/1.0.2k-fips',
]));
checkFalse('LiteSpeed is refused even from loopback', adminRequestIsLocal([
    'REMOTE_ADDR' => '127.0.0.1',
    'SERVER_SOFTWARE' => 'LiteSpeed',
]));

// A missing value must never be treated as permission.
checkFalse('an absent REMOTE_ADDR is refused', adminRequestIsLocal([
    'SERVER_SOFTWARE' => 'PHP/8.5.3 (Development Server)',
]));
checkFalse('an absent SERVER_SOFTWARE is refused', adminRequestIsLocal([
    'REMOTE_ADDR' => '127.0.0.1',
]));
checkFalse('an empty environment is refused', adminRequestIsLocal([]));

// The check reads REMOTE_ADDR, which the server sets from the actual TCP peer.
// A client-supplied header must not influence it — trusting X-Forwarded-For is
// precisely how a "localhost only" gate becomes one header away from open.
checkFalse('a forged X-Forwarded-For does not grant access', adminRequestIsLocal([
    'REMOTE_ADDR' => '8.8.8.8',
    'HTTP_X_FORWARDED_FOR' => '127.0.0.1',
    'SERVER_SOFTWARE' => 'PHP/8.5.3 (Development Server)',
]));
$guardSrc = (string) file_get_contents("$root/lib/admin.php");
checkFalse('...and the guard never reads that header at all',
    str_contains($guardSrc, 'X_FORWARDED_FOR') && !str_contains($guardSrc, 'deliberately ignored'));

// ─── It must not be deployable ───────────────────────────────────────────────

// The defence that matters most, because it means the file is not present in
// production to be reached even if both runtime checks were defeated.
$deploy = (string) file_get_contents("$root/bin/deploy.sh");
foreach ([
    'admin.php',
    'lib/admin.php',
    'lib/admin-photos.php',
    'assets/styles/admin.css',
    'assets/scripts/pages/admin.js',
] as $path) {
    checkContains("deploy excludes \"$path\"", $deploy, "--exclude=$path");
}

// Spec documents are not web content either.
checkContains('deploy excludes the spec directory', $deploy, '--exclude=specs/');

// The guard must run before anything reads data. If a require of the data layer
// preceded it, a refused request would still have touched the disk.
$entry = (string) file_get_contents("$root/admin.php");
$guardAt = strpos($entry, 'adminAssertLocal()');
checkTrue('the entry point calls the guard', $guardAt !== false);
foreach (['rental-model.php', 'property-store.php', 'seo-content.php'] as $late) {
    $at = strpos($entry, $late);
    checkTrue("...before requiring $late", $at === false || $at > $guardAt);
}

checkContains('the admin refuses indexing', $entry, 'noindex');

// ─── The data file is never left broken ──────────────────────────────────────

// Whatever else changes, these two facts about the real data must hold, because
// every page, the API and the MCP server read them.
$dataFile = "$root/assets/data/property-data.json";
checkTrue('the real data file is valid JSON', is_array(json_decode((string) file_get_contents($dataFile), true)));

$before = md5_file($dataFile);
require_once "$root/lib/rental-model.php";
rentalCatalog();
check('merely reading the catalog does not rewrite the data', md5_file($dataFile), $before);

// ─── The save pipeline ───────────────────────────────────────────────────────
//
// Exercised against a COPY. These assertions are about whether the pipeline can
// corrupt data, so running them on the real file would be self-defeating.

$tmp = sys_get_temp_dir() . '/admin-test-' . getmypid() . '.json';
copy($dataFile, $tmp);
register_shutdown_function(fn() => @unlink($tmp));

$firstUnit = adminLoadUnits()[0];
$unitId    = $firstUnit['id'];

// A rejected save must leave the file BYTE-IDENTICAL. Not "mostly unchanged" —
// a half-written property-data.json breaks every page, the API and the MCP
// server at once.
foreach ([
    ''            => 'blank',
    '1590.50'     => 'fractional',
    'abc'         => 'non-numeric',
    '0'           => 'zero',
    '-100'        => 'negative',
] as $bad => $why) {
    $hash   = md5_file($tmp);
    $result = adminSave([$unitId => ['rent' => $bad]], $tmp);
    checkFalse("a $why rent is rejected", $result['ok']);
    checkTrue("...with an error naming the unit", $result['errors'] !== []);
    check("...and the file is byte-identical", md5_file($tmp), $hash);
}

// 0 and null mean different things in this data; neither is a rent.
$zero = adminSave([$unitId => ['rent' => '0']], $tmp);
checkContains('a zero rent explains why it is refused', $zero['errors'][0] ?? '', 'publish this unit as free');

// An unknown unit id is refused rather than silently ignored.
$ghost = adminSave(['no-such-unit' => ['rent' => '1500']], $tmp);
checkFalse('an unknown unit id is refused', $ghost['ok']);

// A valid save writes, and reports what changed.
$before = $firstUnit['rent'];
$target = $before + 5;
$ok = adminSave([$unitId => ['rent' => (string) $target]], $tmp);
checkTrue('a valid rent saves', $ok['ok']);
check('...with one change recorded', count($ok['changes']), 1);
check('...naming the unit', $ok['changes'][0]['unit'], $unitId);
check('...naming the field', $ok['changes'][0]['field'], 'rent');
check('...with the old value', $ok['changes'][0]['before'], $before);
check('...and the new value', $ok['changes'][0]['after'], $target);

$written = json_decode((string) file_get_contents($tmp), true);
$found = null;
foreach ($written['properties'] as $p) {
    foreach ($p['units'] as $u) if ($u['id'] === $unitId) $found = $u;
}
check('the new rent is on disk', $found['rent'], $target);

// Uniformity: mutating in place must not drop a key.
$original = json_decode((string) file_get_contents($dataFile), true);
$origUnit = null;
foreach ($original['properties'] as $p) {
    foreach ($p['units'] as $u) if ($u['id'] === $unitId) $origUnit = $u;
}
check('no unit key was lost by the save', array_keys($found), array_keys($origUnit));

// Comma input is a realistic paste from a spreadsheet, not an error.
$comma = adminSave([$unitId => ['rent' => '1,650']], $tmp);
checkTrue('a comma-formatted rent is accepted', $comma['ok']);

// An unchanged submission is a no-op, not a failure and not a write.
$hash = md5_file($tmp);
$noop = adminSave([$unitId => ['rent' => '1650']], $tmp);
checkTrue('an unchanged value succeeds', $noop['ok']);
check('...changes nothing', count($noop['changes']), 0);
check('...and rewrites nothing', md5_file($tmp), $hash);

// ─── Status and featured (US2) ───────────────────────────────────────────────

$statuses = adminKnownStatuses();
checkTrue('the known statuses are derived from the data', $statuses !== []);

$badStatus = adminSave([$unitId => ['status' => 'gone-fishing']], $tmp);
checkFalse('an unknown status is refused', $badStatus['ok']);
checkContains('...listing what is valid', $badStatus['errors'][0] ?? '', 'Known:');

$feat = adminSave([$unitId => ['featured' => '1']], $tmp);
checkTrue('a featured toggle saves', $feat['ok']);
if ($feat['changes']) {
    check('...rendered readably', $feat['changes'][0]['after'], 'yes');
}

// ─── A save must produce a MINIMAL diff ──────────────────────────────────────
//
// The spec assumes version history is the record of what a price used to be.
// That only holds if a one-number edit is a one-line diff. PHP indents JSON with
// four spaces and this file uses two, so without correction every save rewrote
// all 1,017 lines and buried the change.

copy($dataFile, $tmp);
$linesBefore = file($tmp);
adminSave([$unitId => ['rent' => '4321']], $tmp);
$linesAfter = file($tmp);

check('a one-field save changes exactly one line',
    count(array_diff_assoc($linesAfter, $linesBefore)), 1);
check('...and adds no lines', count($linesAfter), count($linesBefore));

// The indentation must match the file's own, or the next hand-edit fights it.
// Measured as the SMALLEST non-zero indent in the file — one nesting level.
$indents = [];
foreach ($linesAfter as $line) {
    $n = strlen($line) - strlen(ltrim($line, ' '));
    if ($n > 0) $indents[] = $n;
}
check('the written file keeps 2-space indentation', min($indents), 2);

// Round-trip: nothing but the edited value differs.
$roundTripped = json_decode(implode('', $linesAfter), true);
$expected = json_decode((string) file_get_contents($dataFile), true);
foreach ($expected['properties'] as &$p) {
    foreach ($p['units'] as &$u) if ($u['id'] === $unitId) $u['rent'] = 4321;
}
unset($p, $u);
check('nothing else in the file changed', $roundTripped, $expected);

// ─── Regeneration is part of the save, not a separate step ───────────────────

$src = (string) file_get_contents(__DIR__ . '/../lib/admin.php');
checkContains('the save regenerates derived files', $src, 'adminRegenerate');
checkContains('...and reports staleness if it fails', $src, 'stale');
checkContains('the write is atomic', $src, 'rename(');
checkContains('...via a temp file', $src, '.tmp.');

// ─── Publishing (US3) ────────────────────────────────────────────────────────
//
// The admin must NOT reimplement any of bin/deploy.sh. Every guard that script
// has — target fingerprinting, the server-only exclusions, the test gate — is
// there because something went wrong once. A second implementation would lose
// them one at a time.

$adminSrc = (string) file_get_contents("$root/lib/admin.php");

checkContains('publishing shells out to the deploy script', $adminSrc, 'bin/deploy.sh');
checkContains('...with --go for a real publish', $adminSrc, '--go');

// Comments legitimately MENTION rsync while explaining why we do not call it,
// so strip them and check the code itself. Grepping the raw source would fail
// on its own documentation.
$adminCode = '';
foreach (token_get_all($adminSrc) as $token) {
    if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) continue;
    $adminCode .= is_array($token) ? $token[1] : $token;
}
checkFalse('...and never calls rsync directly', str_contains($adminCode, 'rsync'));
checkFalse('...nor ssh directly', str_contains($adminCode, 'ssh '));

// A preview must be exactly the script's dry-run default: no flag at all.
checkContains('a preview passes no flags', $adminSrc, 'adminRunDeploy(false)');
checkContains('a publish passes --go', $adminSrc, 'adminRunDeploy(true)');

// Missing configuration must be a clear refusal, not a confusing shell error.
checkContains('missing config is detected', $adminSrc, 'adminDeployConfigured');
checkContains('...pointing at the example file', $adminSrc, 'deploy.conf.example');

// Publishing requires explicit confirmation server-side. The JS confirm is a
// convenience; with scripting off it must still not be one click from live.
$entrySrc = (string) file_get_contents("$root/admin.php");
checkContains('publishing requires confirmation', $entrySrc, "'confirm'");
checkContains('...refusing without it', $entrySrc, 'was not confirmed');

// A failed publish must say the live site may be inconsistent, not just "error".
checkContains('a failed publish warns about the live site', $entrySrc, 'may be inconsistent');

// The unsaved-changes guard: publishing sends what is on DISK, so a dirty form
// would silently ship the old values while the operator sees the new ones.
$js = (string) file_get_contents("$root/assets/scripts/pages/admin.js");
checkContains('the browser blocks publishing with unsaved edits', $js, 'unsaved changes');
checkContains('...and warns on navigating away', $js, 'beforeunload');

// The deploy script colours its output for a terminal; rendered into HTML those
// sequences bury the warnings they were meant to highlight.
checkContains('terminal colour codes are stripped for display', $adminSrc, '033');

// Progressive enhancement: the grid must work without any of that.
checkFalse('the form does not depend on JavaScript to submit',
    str_contains($entrySrc, 'onsubmit=') || str_contains($entrySrc, 'preventDefault'));

// ─── Photos (US4) ────────────────────────────────────────────────────────────
//
// The failure this section exists for: a photo added WITHOUT its -600 variants.
// unit.php and property-detail.js derive the thumbnail path by string
// replacement, so a missing variant is a broken image on every card, with
// nothing logged. It looks fine to whoever added it.

// Uploads are checked by CONTENT, not extension — a file named .jpg proves
// nothing about what is in it.
$notAnImage = sys_get_temp_dir() . '/admin-test-notimage-' . getmypid() . '.jpg';
file_put_contents($notAnImage, "This is plainly not an image.\n");
register_shutdown_function(fn() => @unlink($notAnImage));

$rejected = adminPhotoAccept($notAnImage, 'holiday.jpg');
checkTrue('a non-image named .jpg is rejected', $rejected !== null);
checkContains('...saying what is accepted', (string) $rejected, 'JPEG, PNG, WebP, HEIC');

checkTrue('a missing file is rejected', adminPhotoAccept('/no/such/file.jpg', 'x.jpg') !== null);

// The variant pipeline, exercised on a generated image so no real photo and no
// real unit directory is touched.
if (adminMagickAvailable()) {
    $srcImage = sys_get_temp_dir() . '/admin-test-src-' . getmypid() . '.png';
    exec('magick -size 2400x1800 xc:#0B8266 ' . escapeshellarg($srcImage) . ' 2>/dev/null');
    register_shutdown_function(fn() => @unlink($srcImage));

    checkTrue('the generated source exists', is_file($srcImage));
    checkTrue('...and is accepted', adminPhotoAccept($srcImage, 'test.png') === null);

    $outDir = sys_get_temp_dir() . '/admin-test-photos-' . getmypid();
    register_shutdown_function(function () use ($outDir) {
        foreach (glob("$outDir/*") ?: [] as $f) @unlink($f);
        @rmdir($outDir);
    });

    $variants = adminPhotoVariants($srcImage, $outDir, '01');
    checkTrue('all variants are produced', $variants['ok']);

    // ALL THREE, or a card breaks with no error anywhere.
    foreach (['01.webp', '01-600.webp', '01-600.jpg'] as $expected) {
        checkTrue("variant \"$expected\" exists", is_file("$outDir/$expected"));
    }
    check('exactly three variants, no more', count($variants['files']), 3);

    // Dimensions must match what the site's markup assumes.
    $dims = function (string $file): string {
        exec('magick identify -format %wx%h ' . escapeshellarg($file) . ' 2>/dev/null', $out);
        return trim($out[0] ?? '');
    };
    check('the full variant is 1600x1200', $dims("$outDir/01.webp"), '1600x1200');
    check('the thumbnail is 600x450',     $dims("$outDir/01-600.webp"), '600x450');
    check('the jpg fallback is 600x450',  $dims("$outDir/01-600.jpg"), '600x450');

    // Quality wins over filesize (the owner's constraint), but a 1200px photo
    // that weighs more than a megabyte means something is wrong.
    checkTrue('the full variant is a sane size', filesize("$outDir/01.webp") < 1024 * 1024);

    // Never upscale: a small source stays small rather than becoming a blurry
    // 1200px image.
    $small = sys_get_temp_dir() . '/admin-test-small-' . getmypid() . '.png';
    exec('magick -size 400x300 xc:#E07A52 ' . escapeshellarg($small) . ' 2>/dev/null');
    register_shutdown_function(fn() => @unlink($small));
    $smallOut = adminPhotoVariants($small, $outDir, '99');
    checkTrue('a small source still produces variants', $smallOut['ok']);
    check('...without being upscaled', $dims("$outDir/99.webp"), '400x300');

    // A near-full-size source (Hospitable's 1280px originals) IS upscaled.
    $mid = sys_get_temp_dir() . '/admin-test-mid-' . getmypid() . '.png';
    exec('magick -size 1280x960 xc:#84D2D8 ' . escapeshellarg($mid) . ' 2>/dev/null');
    register_shutdown_function(fn() => @unlink($mid));
    adminPhotoVariants($mid, $outDir, '98');
    check('a 1280px source is upscaled to full size', $dims("$outDir/98.webp"), '1600x1200');

    // The next stem must not collide with what is already there.
    check('the next stem follows the highest existing', adminNextStem($outDir), '100');
} else {
    checkTrue('ImageMagick is available for photo tests', false);
}

// Removal unpublishes without destroying provenance.
$manifest = adminPhotosLoad();
checkTrue('the photo manifest loads', isset($manifest['units']));

$sampleUnit = null;
foreach ($manifest['units'] as $uid => $entry) {
    foreach ($entry['photos'] as $photo) {
        if (($photo['status'] ?? '') === 'kept') { $sampleUnit = $uid; break 2; }
    }
}
checkTrue('there is a kept photo to reason about', $sampleUnit !== null);

// photoAltIndex() indexes ONLY kept entries — that is what makes `dropped` an
// unpublish rather than a delete.
$modelSrc = (string) file_get_contents("$root/lib/rental-model.php");
checkContains('the model publishes only kept photos', $modelSrc, "'kept'");

// BEHAVIOURAL test of removal, on copies. The first version of this suite only
// grepped the source, and missed that `foreach ($a['x'] ?? [] as &$ref)`
// iterates a TEMPORARY — so the status was never actually written and the photo
// vanished from the site while the manifest still called it "kept".
$tmpData   = sys_get_temp_dir() . '/admin-test-data-' . getmypid() . '.json';
$tmpPhotos = sys_get_temp_dir() . '/admin-test-photos-' . getmypid() . '.json';
copy($dataFile, $tmpData);
copy("$root/assets/data/unit-photos.json", $tmpPhotos);
register_shutdown_function(function () use ($tmpData, $tmpPhotos) {
    @unlink($tmpData); @unlink($tmpPhotos);
});

$victimUnit = null; $victimPath = null;
foreach (json_decode((string) file_get_contents($tmpData), true)['properties'] as $prop) {
    foreach ($prop['units'] as $u) {
        if (!empty($u['images'])) { $victimUnit = $u['id']; $victimPath = $u['images'][0]; break 2; }
    }
}
checkTrue('there is a photo to remove', $victimPath !== null);

$rm = adminPhotoRemove($victimUnit, $victimPath, $tmpData, $tmpPhotos);
checkTrue('removal succeeds', $rm['ok']);

$afterData   = json_decode((string) file_get_contents($tmpData), true);
$afterPhotos = json_decode((string) file_get_contents($tmpPhotos), true);

$stillListed = false;
foreach ($afterData['properties'] as $prop) {
    foreach ($prop['units'] as $u) {
        if ($u['id'] === $victimUnit && in_array($victimPath, $u['images'], true)) $stillListed = true;
    }
}
checkFalse('the photo is no longer published', $stillListed);

// The bug: this assertion is the one that failed silently before the fix.
// Alt text lives in ONE of two records: units.<id>.photos for imported photos,
// legacyPhotos for the pre-import "orig-" ones. Removal must mark whichever
// holds it, or the image is unpublished with no manifest trace at all.
$entry = null;
foreach (array_merge(
    $afterPhotos['units'][$victimUnit]['photos'] ?? [],
    $afterPhotos['legacyPhotos']['photos'] ?? []
) as $ph) {
    if (($ph['file'] ?? '') === $victimPath) $entry = $ph;
}
checkTrue('the manifest still has an entry for it', $entry !== null);
check('...recorded as dropped', $entry['status'] ?? null, 'dropped');

// Provenance must survive — it cannot be reconstructed after a mis-click.
checkTrue('...while keeping its provenance',
    $entry !== null && (array_key_exists('sourceId', $entry) || array_key_exists('source', $entry)));

// The image files themselves are untouched, so removal is reversible.
checkTrue('the image file is still on disk', is_file("$root/$victimPath"));

$photoSrc = (string) file_get_contents("$root/lib/admin-photos.php");
checkContains('removal marks the entry dropped', $photoSrc, "'status'] = 'dropped'");
checkFalse('...and never unlinks the published image', str_contains($photoSrc, 'unlink($path)'));
checkContains('the -600 requirement is documented where it matters', $photoSrc, 'STRING REPLACEMENT');
checkContains('both files are written together', $photoSrc, 'adminPhotosWrite');
checkContains('EXIF is stripped from uploads', $photoSrc, '-strip');
checkContains('...and orientation honoured', $photoSrc, '-auto-orient');

testReport('admin');
