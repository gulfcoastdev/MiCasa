<?php
// Photo management for the rental data admin — LOCAL ONLY, never deployed.
//
// THE THING TO KNOW BEFORE CHANGING ANYTHING HERE
//
// Adding one photo must produce THREE files:
//
//     <stem>.webp        1200x900   gallery, lightbox, JSON-LD, the API
//     <stem>-600.webp      600x450   cards and thumbnails
//     <stem>-600.jpg       600x450   fallback where WebP is unsupported
//
// The -600 pair is NOT an optimisation. unit.php:196 and
// assets/scripts/property-detail.js:157 both derive the thumbnail path from the
// full path by STRING REPLACEMENT (.webp -> -600.webp). A photo added without
// them renders as a broken image on every card that shows it, and nothing logs
// an error — the page looks fine to whoever added it and broken to everyone
// else. So: all three variants exist, or the photo is not added at all.
//
// The second thing to know: a photo lives in TWO records that must agree.
//
//     assets/data/property-data.json   units[].images[]        ordered paths
//     assets/data/unit-photos.json     units.<id>.photos[]     alt text + provenance
//
// photoAltIndex() in lib/rental-model.php joins them on the file path. If they
// drift, alt text silently falls back to a generated string and the gallery
// quietly becomes inaccessible. Every function here writes both or neither.

require_once __DIR__ . '/admin.php';

const ADMIN_PHOTOS_FILE = __DIR__ . '/../assets/data/unit-photos.json';
const ADMIN_IMAGE_DIR   = __DIR__ . '/../assets/images/units';

// The owner's constraint is that where size and quality conflict, quality wins —
// these are marketing photographs and a soft one costs more than the bytes it
// saves. 1600px / q88 since 2026-09-29 (was 1200px / q82, which looked soft).
const ADMIN_PHOTO_FULL_W  = 1600;
const ADMIN_PHOTO_FULL_H  = 1200;
const ADMIN_PHOTO_THUMB_W = 600;
const ADMIN_PHOTO_THUMB_H = 450;
const ADMIN_PHOTO_QUALITY = 88;

// A source at least this big is upscaled to fill the full box (Hospitable
// serves 1280px originals); anything smaller is left alone rather than blown up.
const ADMIN_PHOTO_UPSCALE_MIN = 1000;

// Brighten and punch up phone photos: lift midtones, gentle contrast curve,
// +20% saturation, light sharpen. Tuned on real unit photos 2026-09-29;
// `-auto-gamma` was tried and darkened already-bright rooms.
const ADMIN_PHOTO_ENHANCE = [
    '-level', '0%,97%,1.12',
    '-sigmoidal-contrast', '2,40%',
    '-modulate', '104,120,100',
    '-unsharp', '0x1+0.6+0.02',
];

// ─── Accepting an upload ──────────────────────────────────────────────────────

// Is this a file we can actually serve? Checked by CONTENT, not by extension —
// a file named .jpg proves nothing about what is inside it.
function adminPhotoAccept(string $tmpPath, string $originalName): ?string {
    if (!is_file($tmpPath)) return "\"$originalName\" could not be read.";

    $info = @getimagesize($tmpPath);
    $mime = $info['mime'] ?? null;

    // HEIC is what an iPhone produces by default and getimagesize does not
    // recognise it, so fall back to asking ImageMagick.
    if ($mime === null) {
        $probe = adminMagick(['identify', '-format', '%m', $tmpPath]);
        $format = strtoupper(trim($probe['output']));
        if ($probe['ok'] && in_array($format, ['HEIC', 'HEIF', 'JPEG', 'PNG', 'WEBP'], true)) {
            return null;
        }
        return "\"$originalName\" is not an image we can serve. Accepted: JPEG, PNG, WebP, HEIC.";
    }

    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($mime, $allowed, true)) {
        return "\"$originalName\" is a $mime, which the site cannot serve. Accepted: JPEG, PNG, WebP, HEIC.";
    }
    return null;
}

// ─── Producing the variants ───────────────────────────────────────────────────

function adminMagick(array $args): array {
    $cmd = 'magick ' . implode(' ', array_map('escapeshellarg', $args)) . ' 2>&1';
    exec($cmd, $output, $status);
    return ['ok' => $status === 0, 'output' => implode("\n", $output)];
}

function adminMagickAvailable(): bool {
    exec('command -v magick 2>/dev/null', $out, $status);
    return $status === 0;
}

// Produce all three variants from one source.
//
// Upscales only a source that is already close to full size (see
// ADMIN_PHOTO_UPSCALE_MIN); a small source is stored at its own size rather than
// being stretched into a blurry one. `>` in the geometry means "shrink only".
//
// Returns the list of files written, or an error. On error, anything already
// written is removed — a partial variant set is exactly the broken-card failure
// this file exists to prevent.
// $enhance = false for photos that were already colour-corrected elsewhere
// (e.g. the AI-enhanced Hospitable sets) — a second pass oversaturates them.
function adminPhotoVariants(string $source, string $destDir, string $stem, bool $enhance = true): array {
    if (!adminMagickAvailable()) {
        return ['ok' => false, 'error' => 'ImageMagick is not installed, so photos cannot be resized. Install it with: brew install imagemagick', 'files' => []];
    }
    if (!is_dir($destDir) && !@mkdir($destDir, 0755, true)) {
        return ['ok' => false, 'error' => "Could not create $destDir.", 'files' => []];
    }

    $full      = "$destDir/$stem.webp";
    $thumbWebp = "$destDir/$stem-600.webp";
    $thumbJpg  = "$destDir/$stem-600.jpg";
    $written   = [];

    $probe = adminMagick(['identify', '-format', '%[fx:max(w,h)]', $source . '[0]']);
    $upscale = $probe['ok'] && (int) $probe['output'] >= ADMIN_PHOTO_UPSCALE_MIN;

    $jobs = [
        [$full,      ADMIN_PHOTO_FULL_W  . 'x' . ADMIN_PHOTO_FULL_H  . ($upscale ? '' : '>')],
        [$thumbWebp, ADMIN_PHOTO_THUMB_W . 'x' . ADMIN_PHOTO_THUMB_H . '>'],
        [$thumbJpg,  ADMIN_PHOTO_THUMB_W . 'x' . ADMIN_PHOTO_THUMB_H . '>'],
    ];

    foreach ($jobs as [$target, $geometry]) {
        $result = adminMagick([
            $source,
            '-auto-orient',                       // honour the camera's rotation
            '-strip',                             // drop EXIF, including GPS
            '-filter', 'Lanczos',
            '-resize', $geometry,
            ...($enhance ? ADMIN_PHOTO_ENHANCE : []),
            '-quality', (string) ADMIN_PHOTO_QUALITY,
            $target,
        ]);
        if (!$result['ok'] || !is_file($target)) {
            foreach ($written as $partial) @unlink($partial);
            return ['ok' => false, 'files' => [],
                    'error' => 'Could not create ' . basename($target) . '. ' . $result['output']];
        }
        $written[] = $target;
    }

    return ['ok' => true, 'files' => $written, 'error' => null];
}

// ─── The photo manifest ───────────────────────────────────────────────────────

function adminPhotosLoad(?string $photosFile = null): array {
    $data = json_decode((string) @file_get_contents($photosFile ?? ADMIN_PHOTOS_FILE), true);
    return is_array($data) ? $data : [];
}

// Both files, atomically, or neither.
//
// Written one after the other rather than in a transaction — there is no such
// thing here — so the ORDER matters: the manifest goes first. If the second
// write fails, the manifest carries an entry for a photo the site does not yet
// show, which is invisible. The reverse would be a published photo with no alt
// text, which is not.
function adminPhotosWrite(array $propertyData, array $photoData,
                         ?string $dataFile = null, ?string $photosFile = null): bool {
    if (!adminWriteAtomic($photosFile ?? ADMIN_PHOTOS_FILE, $photoData)) return false;
    return adminWriteAtomic($dataFile ?? ADMIN_DATA_FILE, $propertyData);
}

// The next free numeric stem in a unit's directory, so filenames stay ordered
// and never collide with what is already there.
function adminNextStem(string $dir): string {
    $highest = 0;
    foreach (glob("$dir/*.webp") ?: [] as $existing) {
        if (preg_match('/(\d+)(?:-600)?\.webp$/', basename($existing), $m)) {
            $highest = max($highest, (int) $m[1]);
        }
    }
    return sprintf('%02d', $highest + 1);
}

// ─── Operations ───────────────────────────────────────────────────────────────

// Add one photo to a unit.
//
// Order of operations is deliberate: produce every variant FIRST, and touch the
// data files only once all three exist. A failure halfway leaves the data
// untouched rather than pointing at an image that is not there.
function adminPhotoAdd(string $unitId, string $tmpPath, string $originalName, string $alt): array {
    if ($error = adminPhotoAccept($tmpPath, $originalName)) {
        return ['ok' => false, 'errors' => [$error], 'warnings' => []];
    }

    $property = json_decode((string) @file_get_contents(ADMIN_DATA_FILE), true);
    $photos   = adminPhotosLoad();
    if (!is_array($property) || !is_array($photos)) {
        return ['ok' => false, 'errors' => ['The data files could not be read.'], 'warnings' => []];
    }

    $dir  = ADMIN_IMAGE_DIR . '/' . $unitId;
    $stem = adminNextStem($dir);

    $variants = adminPhotoVariants($tmpPath, $dir, $stem);
    if (!$variants['ok']) {
        return ['ok' => false, 'errors' => [$variants['error']], 'warnings' => []];
    }

    $path = "assets/images/units/$unitId/$stem.webp";

    $found = false;
    foreach ($property['properties'] as &$prop) {
        foreach ($prop['units'] as &$unit) {
            if ($unit['id'] !== $unitId) continue;
            $unit['images'][] = $path;
            $found = true;
        }
        unset($unit);
    }
    unset($prop);

    if (!$found) {
        foreach ($variants['files'] as $file) @unlink($file);
        return ['ok' => false, 'errors' => ["No unit with id \"$unitId\"."], 'warnings' => []];
    }

    if (!isset($photos['units'][$unitId])) {
        $photos['units'][$unitId] = ['hospitableId' => null, 'totalAvailable' => 0,
                                     'kept' => 0, 'sharedWith' => null, 'photos' => []];
    }
    $photos['units'][$unitId]['photos'][] = [
        'sourceId'  => null,
        'order'     => count($photos['units'][$unitId]['photos']),
        'stagedAs'  => $originalName,
        'caption'   => '',
        'sourceUrl' => null,
        'status'    => 'kept',
        'file'      => $path,
        'reason'    => 'Added through the admin.',
        'alt'       => trim($alt),
    ];

    if (!adminPhotosWrite($property, $photos)) {
        foreach ($variants['files'] as $file) @unlink($file);
        return ['ok' => false, 'errors' => ['The data files could not be written; the photo was not added.'], 'warnings' => []];
    }

    $warnings = [];
    if (trim($alt) === '') {
        // A warning, not a refusal — the operator may be adding several and
        // describing them afterwards. But an undescribed photo announces nothing
        // to a screen reader, so it must not pass silently.
        $warnings[] = "The photo was added with no description. Screen readers will announce nothing for it.";
    }

    return ['ok' => true, 'errors' => [], 'warnings' => $warnings, 'path' => $path];
}

// Unpublish a photo.
//
// Removes it from the unit's image list and marks the manifest entry `dropped`
// — it does NOT delete the record or the files. photoAltIndex() only indexes
// `kept`, so this removes it from everywhere it was published, while preserving
// the provenance (sourceId, sourceUrl, stagedAs) that cannot be reconstructed
// and should not be destroyed by a mis-click.
function adminPhotoRemove(string $unitId, string $path,
                         ?string $dataFile = null, ?string $photosFile = null): array {
    $property = json_decode((string) @file_get_contents($dataFile ?? ADMIN_DATA_FILE), true);
    $photos   = adminPhotosLoad($photosFile);
    if (!is_array($property) || !is_array($photos)) {
        return ['ok' => false, 'errors' => ['The data files could not be read.'], 'warnings' => []];
    }

    $remaining = null;
    foreach ($property['properties'] as &$prop) {
        foreach ($prop['units'] as &$unit) {
            if ($unit['id'] !== $unitId) continue;
            $unit['images'] = array_values(array_filter($unit['images'], fn($i) => $i !== $path));
            $remaining = count($unit['images']);
        }
        unset($unit);
    }
    unset($prop);

    if ($remaining === null) {
        return ['ok' => false, 'errors' => ["No unit with id \"$unitId\"."], 'warnings' => []];
    }

    // A photo's alt text lives in ONE of two places, and both must be handled.
    // The pre-import "orig-" photos sit under legacyPhotos rather than under
    // their unit — photoAltIndex() reads both — so a removal that only looked at
    // units.<id>.photos would unpublish the image while leaving no trace in the
    // manifest at all, and the entry would still read as current.
    //
    // NOT `foreach ($photos[...] ?? [] as &$photo)`: the ?? operator yields a
    // VALUE, so iterating it by reference mutates a temporary and the write is
    // silently discarded. Index the real array instead.
    $marked = false;

    if (isset($photos['units'][$unitId]['photos'])) {
        foreach ($photos['units'][$unitId]['photos'] as $i => $photo) {
            if (($photo['file'] ?? '') === $path) {
                $photos['units'][$unitId]['photos'][$i]['status'] = 'dropped';
                $photos['units'][$unitId]['photos'][$i]['reason'] = 'Removed through the admin.';
                $marked = true;
            }
        }
    }

    if (!$marked && isset($photos['legacyPhotos']['photos'])) {
        foreach ($photos['legacyPhotos']['photos'] as $i => $photo) {
            if (($photo['file'] ?? '') === $path) {
                $photos['legacyPhotos']['photos'][$i]['status'] = 'dropped';
                $photos['legacyPhotos']['photos'][$i]['reason'] = 'Removed through the admin.';
                $marked = true;
            }
        }
    }

    if (!adminPhotosWrite($property, $photos, $dataFile, $photosFile)) {
        return ['ok' => false, 'errors' => ['The data files could not be written.'], 'warnings' => []];
    }

    $warnings = [];
    if ($remaining === 0) {
        $warnings[] = "That was the unit's last photo — it now has none.";
    }
    return ['ok' => true, 'errors' => [], 'warnings' => $warnings];
}

// Reorder a unit's photos. Position 0 becomes the lead image: the card
// thumbnail and the Open Graph image.
function adminPhotoReorder(string $unitId, array $order): array {
    $property = json_decode((string) @file_get_contents(ADMIN_DATA_FILE), true);
    $photos   = adminPhotosLoad();
    if (!is_array($property) || !is_array($photos)) {
        return ['ok' => false, 'errors' => ['The data files could not be read.'], 'warnings' => []];
    }

    $applied = false;
    foreach ($property['properties'] as &$prop) {
        foreach ($prop['units'] as &$unit) {
            if ($unit['id'] !== $unitId) continue;
            // Only reorder what is already there. A submitted path the unit does
            // not have is ignored rather than added, and anything the submission
            // omits keeps its place at the end — so a stale form cannot silently
            // delete a photo.
            $current = $unit['images'];
            $sorted  = array_values(array_filter($order, fn($p) => in_array($p, $current, true)));
            $rest    = array_values(array_filter($current, fn($p) => !in_array($p, $sorted, true)));
            $unit['images'] = array_merge($sorted, $rest);
            $applied = true;
        }
        unset($unit);
    }
    unset($prop);

    if (!$applied) {
        return ['ok' => false, 'errors' => ["No unit with id \"$unitId\"."], 'warnings' => []];
    }

    // Mirror the order into the manifest so the two records agree.
    $position = [];
    foreach ($property['properties'] as $prop) {
        foreach ($prop['units'] as $unit) {
            if ($unit['id'] !== $unitId) continue;
            $position = array_flip($unit['images']);
        }
    }
    // Same trap as in adminPhotoRemove(): index the real array, do not iterate
    // a ?? temporary by reference.
    if (isset($photos['units'][$unitId]['photos'])) {
        foreach ($photos['units'][$unitId]['photos'] as $i => $photo) {
            if (isset($position[$photo['file'] ?? ''])) {
                $photos['units'][$unitId]['photos'][$i]['order'] = $position[$photo['file']];
            }
        }
    }

    if (!adminPhotosWrite($property, $photos)) {
        return ['ok' => false, 'errors' => ['The data files could not be written.'], 'warnings' => []];
    }
    return ['ok' => true, 'errors' => [], 'warnings' => []];
}

// Update the alt text of one or more photos.
function adminPhotoAlt(string $unitId, array $alts): array {
    $photos = adminPhotosLoad();
    if (!is_array($photos)) {
        return ['ok' => false, 'errors' => ['The photo manifest could not be read.'], 'warnings' => []];
    }

    $changed = 0;
    // Same trap again: index the real array rather than a ?? temporary.
    if (isset($photos['units'][$unitId]['photos'])) {
        foreach ($photos['units'][$unitId]['photos'] as $i => $photo) {
            $file = $photo['file'] ?? '';
            if (!array_key_exists($file, $alts)) continue;
            $new = trim((string) $alts[$file]);
            if ($new !== ($photo['alt'] ?? '')) {
                $photos['units'][$unitId]['photos'][$i]['alt'] = $new;
                $changed++;
            }
        }
    }

    if ($changed === 0) return ['ok' => true, 'errors' => [], 'warnings' => [], 'changed' => 0];

    if (!adminWriteAtomic(ADMIN_PHOTOS_FILE, $photos)) {
        return ['ok' => false, 'errors' => ['The photo manifest could not be written.'], 'warnings' => []];
    }
    return ['ok' => true, 'errors' => [], 'warnings' => [], 'changed' => $changed];
}

// A unit's published photos, in order, with their alt text — for rendering the
// manager. Reads through the canonical model so what the admin shows is what the
// site shows.
function adminUnitPhotos(string $unitId): array {
    $unit = rentalUnitDetail($unitId);
    if ($unit === null) return [];

    $rows = [];
    foreach ($unit['media']['images'] as $index => $image) {
        $rows[] = [
            'path'  => $image['path'],
            'thumb' => preg_replace('/\.webp$/', '-600.webp', $image['path']),
            'alt'   => $image['alt'],
            'order' => $index,
        ];
    }
    return $rows;
}
