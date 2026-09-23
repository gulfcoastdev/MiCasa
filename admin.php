<?php
// The rental data admin — LOCAL ONLY, never deployed.
//
//   http://localhost:8000/admin.php   (see ADMIN_SERVE_CMD in lib/admin.php)
//
// Edits rents, featured flags and status through a form rather than by
// hand-editing JSON, validating before it writes and rebuilding every derived
// file in the same action — so a price can never go live while llms.txt and
// sitemap.xml still carry the old one.
//
// The guard below runs BEFORE anything else — before the data layer is even
// required, so a refused request touches no data at all. See lib/admin.php for
// why three defences rather than one, and specs/001-rental-data-admin/ for the
// specification.

require_once __DIR__ . '/lib/admin.php';
require_once __DIR__ . '/lib/admin-photos.php';

adminAssertLocal();

require_once __DIR__ . '/lib/assets.php';

$e     = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$money = fn($n) => '$' . number_format((int) $n);

// ─── Handle a save ────────────────────────────────────────────────────────────

$result    = null;
$submitted = [];
$deploy    = null;
$deployKind = '';

$action = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? ($_POST['action'] ?? '') : '';

// Over post_max_size PHP discards the whole body, so the upload would vanish
// without a word. Say why.
$postTooBig = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
if ($postTooBig) {
    $photoResult = ['ok' => false, 'warnings' => [], 'stale' => false, 'errors' => [
        'The upload was larger than PHP\'s ' . ini_get('post_max_size') . ' limit and was discarded. Restart the server with: ' . ADMIN_SERVE_CMD]];
}

if ($action === 'publish-preview') {
    $deploy = adminPublishPreview();
    $deployKind = 'preview';
} elseif ($action === 'publish') {
    // Publishing requires an explicit confirmation, and a preview must have
    // been shown first. A one-click path from "edit" to "live" is how a
    // mistyped rent reaches the public site.
    if (($_POST['confirm'] ?? '') !== 'yes') {
        $deploy = ['ok' => false, 'output' => 'Publish was not confirmed. Nothing was sent.'];
        $deployKind = 'refused';
    } else {
        $deploy = adminPublish();
        $deployKind = 'publish';
    }
}

// ── Photo actions ────────────────────────────────────────────────────────────
$photoResult ??= null;
$photoUnit   = isset($_GET['unit']) ? trim((string) $_GET['unit']) : '';

if (in_array($action, ['photo-add', 'photo-remove', 'photo-reorder', 'photo-alt'], true)) {
    $photoUnit = trim((string) ($_POST['unit'] ?? ''));
    $errors = $warnings = [];

    if ($action === 'photo-add') {
        $files = $_FILES['photos'] ?? null;
        if (!$files || !is_array($files['tmp_name'])) {
            $errors[] = 'No file was received.';
        } else {
            foreach ($files['tmp_name'] as $i => $tmpName) {
                if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                if (($files['error'][$i] ?? 0) !== UPLOAD_ERR_OK) {
                    $errors[] = 'Upload failed for "' . ($files['name'][$i] ?? '?') . '"'
                        . (in_array($files['error'][$i], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                            ? ' — larger than PHP\'s ' . ini_get('upload_max_filesize') . ' limit. Restart the server with: ' . ADMIN_SERVE_CMD
                            : '.');
                    continue;
                }
                $one = adminPhotoAdd($photoUnit, $tmpName, (string) $files['name'][$i], (string) ($_POST['alt'][$i] ?? ''));
                $errors   = array_merge($errors, $one['errors']);
                $warnings = array_merge($warnings, $one['warnings']);
            }
        }
    } elseif ($action === 'photo-remove') {
        $one = adminPhotoRemove($photoUnit, (string) ($_POST['file'] ?? ''));
        $errors = $one['errors']; $warnings = $one['warnings'];
    } elseif ($action === 'photo-reorder') {
        $one = adminPhotoReorder($photoUnit, array_values((array) ($_POST['order'] ?? [])));
        $errors = $one['errors']; $warnings = $one['warnings'];
    } elseif ($action === 'photo-alt') {
        $one = adminPhotoAlt($photoUnit, (array) ($_POST['alt'] ?? []));
        $errors = $one['errors']; $warnings = $one['warnings'];
    }

    // Photos change what the site publishes, so the derived files must be
    // rebuilt exactly as they are after a rent change.
    $stale = false;
    if (!$errors) {
        $regen = adminRegenerate();
        $stale = !$regen['ok'];
        if ($stale) $warnings[] = 'Photos saved, but llms.txt and sitemap.xml could NOT be rebuilt. Run: php bin/generate-static.php';
    }
    $photoResult = ['ok' => !$errors, 'errors' => $errors, 'warnings' => $warnings, 'stale' => $stale];
}

if ($action === 'save') {
    $submitted = is_array($_POST['units'] ?? null) ? $_POST['units'] : [];
    $result    = adminSave($submitted);

    // On success the submitted values are already on disk, so the grid should
    // re-read rather than echo the form back. On failure they are NOT on disk,
    // and echoing them back is what stops the operator retyping everything.
    if ($result['ok']) $submitted = [];
}

$units = adminLoadUnits();

// Group for display. The grid is flat to edit but grouped to read — twelve
// undifferentiated rows is harder to scan than four labelled blocks.
$byProperty = [];
foreach ($units as $unit) $byProperty[$unit['propertyName']][] = $unit;

$statuses = adminKnownStatuses();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rental data admin</title>
    <?php // Belt and braces. This page is never deployed, so no crawler can
          // reach it — but if one somehow did, it must not be indexed. ?>
    <meta name="robots" content="noindex, nofollow">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= assetv('assets/styles/custom.css') ?>">
    <link rel="stylesheet" href="<?= assetv('assets/styles/admin.css') ?>">
</head>
<body>

<header class="admin-head py-3 mb-4">
    <div class="container d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h1 class="h4 mb-0">Rental data admin</h1>
            <p class="small text-muted mb-0">Local only &mdash; this page is never deployed.</p>
        </div>
        <a class="btn btn-sm btn-outline-primary" href="index.php" target="_blank" rel="noopener">
            View the site &rarr;
        </a>
    </div>
</header>

<main class="container pb-5">

<?php if ($result && $result['errors']): ?>
    <div class="admin-result admin-result--error mb-4">
        <h2 class="h6 mb-2">Nothing was saved</h2>
        <ul class="mb-0 small">
            <?php foreach ($result['errors'] as $error): ?>
                <li><?= $e($error) ?></li>
            <?php endforeach; ?>
        </ul>
        <p class="small mb-0 mt-2 text-muted">
            The data file is unchanged. Your entries are still in the form below.
        </p>
    </div>
<?php endif; ?>

<?php if ($result && $result['ok']): ?>
    <div class="admin-result admin-result--ok mb-4">
        <?php if ($result['changes']): ?>
            <h2 class="h6 mb-2">Saved <?= count($result['changes']) ?> change<?= count($result['changes']) === 1 ? '' : 's' ?></h2>
            <table class="table table-sm admin-diff mb-0">
                <thead><tr><th>Unit</th><th>Field</th><th>Before</th><th>After</th></tr></thead>
                <tbody>
                <?php foreach ($result['changes'] as $change): ?>
                    <tr>
                        <td><?= $e($change['label']) ?></td>
                        <td><?= $e($change['field']) ?></td>
                        <td class="text-muted"><?= $e($change['before']) ?></td>
                        <td class="fw-bold"><?= $e($change['after']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($result['regenerated']): ?>
                <p class="small text-muted mb-0 mt-2">
                    llms.txt, llms-full.txt and sitemap.xml were rebuilt in the same action.
                </p>
            <?php endif; ?>
        <?php else: ?>
            <h2 class="h6 mb-0">Nothing to change &mdash; the values submitted match what is stored.</h2>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($result && $result['stale']): ?>
    <div class="admin-result admin-result--stale mb-4">
        <h2 class="h6 mb-1">Saved, but the published files are stale</h2>
        <p class="small mb-0">
            The data was written, but <code>llms.txt</code> and <code>sitemap.xml</code> could not
            be rebuilt &mdash; so the site still publishes the old figures.
            Run <code>php bin/generate-static.php</code>.
        </p>
    </div>
<?php endif; ?>

<?php if ($result && $result['warnings']): ?>
    <div class="admin-result admin-result--warn mb-4">
        <h2 class="h6 mb-2">Worth a second look</h2>
        <ul class="mb-0 small">
            <?php foreach ($result['warnings'] as $warning): ?>
                <li><?= $e($warning) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="admin.php" id="admin-form">
    <input type="hidden" name="action" value="save">

    <?php foreach ($byProperty as $propertyName => $rows): ?>
        <section class="mb-4">
            <h2 class="h6 text-uppercase text-muted mb-2" style="letter-spacing:.06em;">
                <?= $e($propertyName) ?>
                <?php if ($rows[0]['utilityNote']): ?>
                    <span class="admin-utility"><?= $e($rows[0]['utilityNote']) ?></span>
                <?php endif; ?>
            </h2>

            <div class="table-responsive">
                <table class="table align-middle admin-grid mb-0">
                    <thead>
                        <tr>
                            <th>Unit</th>
                            <th>Layout</th>
                            <th>Rent</th>
                            <th>All-in</th>
                            <th>Featured</th>
                            <th>Status</th>
                            <th>Availability</th>
                            <th>Photos</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $unit):
                        $id   = $unit['id'];
                        // A failed save echoes back what was typed, so nothing
                        // has to be retyped. A successful one re-reads from disk.
                        $rent = $submitted[$id]['rent'] ?? $unit['rent'];
                        $feat = isset($submitted[$id]) ? !empty($submitted[$id]['featured']) : $unit['featured'];
                        $stat = $submitted[$id]['status'] ?? $unit['status'];
                    ?>
                        <tr>
                            <td>
                                <a href="<?= $e($unit['url']) ?>" target="_blank" rel="noopener"><?= $e($unit['shortName']) ?></a>
                                <div class="admin-id"><?= $e($id) ?></div>
                            </td>
                            <td class="small text-muted">
                                <?= (int) $unit['bedrooms'] ?> bed / <?= $e(rtrim(rtrim(number_format((float) $unit['bathrooms'], 1), '0'), '.')) ?> bath
                            </td>
                            <td>
                                <div class="input-group input-group-sm admin-rent">
                                    <span class="input-group-text">$</span>
                                    <input type="text" inputmode="numeric" class="form-control"
                                           name="units[<?= $e($id) ?>][rent]"
                                           value="<?= $e($rent) ?>" aria-label="Monthly rent for <?= $e($unit['shortName']) ?>">
                                </div>
                            </td>
                            <td class="small">
                                <?php if ($unit['utilitiesExtra']): ?>
                                    <span class="text-muted"><?= $e($money($unit['allIn'])) ?></span>
                                    <div class="admin-id">+<?= $e($money($unit['utilitiesExtra'])) ?> utilities</div>
                                <?php else: ?>
                                    <span class="text-muted">incl.</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php // Absent checkbox means false, so a hidden
                                      // field carries the off state explicitly. ?>
                                <input type="hidden" name="units[<?= $e($id) ?>][featured]" value="0">
                                <input class="form-check-input" type="checkbox" value="1"
                                       name="units[<?= $e($id) ?>][featured]"
                                       <?= $feat ? 'checked' : '' ?>
                                       aria-label="Featured: <?= $e($unit['shortName']) ?>">
                            </td>
                            <td>
                                <select class="form-select form-select-sm" name="units[<?= $e($id) ?>][status]"
                                        aria-label="Status for <?= $e($unit['shortName']) ?>">
                                    <?php foreach ($statuses as $status): ?>
                                        <option value="<?= $e($status) ?>" <?= $status === $stat ? 'selected' : '' ?>>
                                            <?= $e($status) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td class="small text-muted">
                                <?php // Read-only: Hospitable overwrites this on
                                      // every request, so an input would be a lie. ?>
                                <?= $e($unit['availability']) ?>
                            </td>
                            <td class="small">
                                <a href="admin.php?unit=<?= $e(rawurlencode($id)) ?>#photos"><?= (int) $unit['photoCount'] ?> photos</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endforeach; ?>

    <div class="admin-actions">
        <button type="submit" class="btn btn-primary">Save changes</button>
        <span class="small text-muted ms-2">
            Validates first &mdash; nothing is written unless everything passes. Rebuilds
            llms.txt and sitemap.xml in the same action.
        </span>
    </div>
</form>

<?php if ($photoUnit !== '' && ($photoUnitDetail = rentalUnitDetail($photoUnit))): ?>
<section id="photos" class="admin-photos mt-5">
    <h2 class="h5 mb-1">Photos &mdash; <?= $e($photoUnitDetail['shortName']) ?></h2>
    <p class="small text-muted">
        <?= $e($photoUnitDetail['propertyName']) ?>.
        The first photo is the lead image: the card thumbnail and the link preview.
    </p>

    <?php if ($photoResult && $photoResult['errors']): ?>
        <div class="admin-result admin-result--error mb-3">
            <ul class="mb-0 small">
                <?php foreach ($photoResult['errors'] as $error): ?><li><?= $e($error) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php elseif ($photoResult && $photoResult['ok']): ?>
        <div class="admin-result admin-result--ok mb-3"><p class="small mb-0">Photos updated.</p></div>
    <?php endif; ?>

    <?php if ($photoResult && $photoResult['warnings']): ?>
        <div class="admin-result admin-result--warn mb-3">
            <ul class="mb-0 small">
                <?php foreach ($photoResult['warnings'] as $warning): ?><li><?= $e($warning) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php $photos = adminUnitPhotos($photoUnit); ?>

    <form method="post" action="admin.php?unit=<?= $e(rawurlencode($photoUnit)) ?>" id="photo-form">
        <input type="hidden" name="action" value="photo-alt">
        <input type="hidden" name="unit" value="<?= $e($photoUnit) ?>">

        <div class="row g-3" id="photo-list">
            <?php foreach ($photos as $index => $photo): ?>
                <div class="col-md-6 col-lg-4 admin-photo" draggable="true" data-path="<?= $e($photo['path']) ?>">
                    <div class="card h-100">
                        <img src="<?= $e($photo['thumb']) ?>" alt="<?= $e($photo['alt']) ?>"
                             class="card-img-top admin-photo-img" loading="lazy">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="admin-id"><?= $index === 0 ? 'LEAD IMAGE' : '#' . ($index + 1) ?></span>
                                <span class="admin-id"><?= $e(basename($photo['path'])) ?></span>
                            </div>
                            <label class="form-label small mb-1">Description</label>
                            <textarea class="form-control form-control-sm" rows="2"
                                      name="alt[<?= $e($photo['path']) ?>]"
                                      placeholder="What does this photo show?"><?= $e($photo['alt']) ?></textarea>
                            <?php // Without JS, order is set numerically instead of by dragging. ?>
                            <input type="hidden" class="admin-photo-order" name="order[]" value="<?= $e($photo['path']) ?>">
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="admin-actions mt-3">
            <button type="submit" class="btn btn-primary btn-sm">Save descriptions</button>
            <button type="submit" class="btn btn-outline-primary btn-sm ms-2"
                    formaction="admin.php?unit=<?= $e(rawurlencode($photoUnit)) ?>"
                    onclick="document.querySelector('#photo-form [name=action]').value='photo-reorder'">
                Save order
            </button>
        </div>
    </form>

    <form method="post" action="admin.php?unit=<?= $e(rawurlencode($photoUnit)) ?>"
          enctype="multipart/form-data" class="admin-photo-add mt-4">
        <input type="hidden" name="action" value="photo-add">
        <input type="hidden" name="unit" value="<?= $e($photoUnit) ?>">
        <label class="form-label small mb-1">Add photos</label>
        <div class="d-flex flex-wrap gap-2 align-items-start">
            <input type="file" class="form-control form-control-sm" name="photos[]" multiple
                   accept="image/jpeg,image/png,image/webp,image/heic">
            <button type="submit" class="btn btn-primary btn-sm">Upload</button>
        </div>
        <p class="small text-muted mt-1 mb-0">
            Straight from a camera or phone is fine &mdash; they are resized automatically.
            Add a description to each afterwards.
        </p>
    </form>

    <?php if ($photos): ?>
    <form method="post" action="admin.php?unit=<?= $e(rawurlencode($photoUnit)) ?>" class="mt-3">
        <input type="hidden" name="action" value="photo-remove">
        <input type="hidden" name="unit" value="<?= $e($photoUnit) ?>">
        <label class="form-label small mb-1">Remove a photo</label>
        <div class="d-flex flex-wrap gap-2">
            <select class="form-select form-select-sm admin-rent-wide" name="file">
                <?php foreach ($photos as $photo): ?>
                    <option value="<?= $e($photo['path']) ?>"><?= $e(basename($photo['path'])) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline-secondary btn-sm"
                    data-confirm="Remove this photo? It stays on disk and can be restored.">Remove</button>
        </div>
    </form>
    <?php endif; ?>

    <p class="small text-muted mt-3 mb-0">
        <a href="admin.php">&larr; Back to all units</a>
    </p>
</section>
<?php endif; ?>

<section class="admin-publish mt-5">
    <h2 class="h6 mb-2">Publish to the live site</h2>
    <p class="small text-muted">
        Saving changes this machine. Publishing sends them to
        <a href="https://www.micasa.rentals" target="_blank" rel="noopener">micasa.rentals</a>.
        Preview first &mdash; it runs the deploy in dry-run mode and changes nothing.
    </p>

    <?php if (!adminDeployConfigured()): ?>
        <div class="admin-result admin-result--warn">
            <p class="small mb-0">
                Publishing is not configured. Copy <code>config/deploy.conf.example</code> to
                <code>config/deploy.conf</code> and fill it in.
            </p>
        </div>
    <?php else: ?>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <form method="post" action="admin.php" class="admin-publish-form">
                <input type="hidden" name="action" value="publish-preview">
                <button type="submit" class="btn btn-outline-primary btn-sm">Preview changes</button>
            </form>
            <form method="post" action="admin.php" class="admin-publish-form">
                <input type="hidden" name="action" value="publish">
                <input type="hidden" name="confirm" value="yes">
                <button type="submit" class="btn btn-primary btn-sm"
                        data-confirm="Publish to the live site now?">Publish</button>
            </form>
            <span class="small text-muted">
                Runs validation, regeneration and the full test suite before sending anything.
            </span>
        </div>
    <?php endif; ?>

    <?php if ($deploy !== null): ?>
        <div class="admin-result <?= $deploy['ok'] ? 'admin-result--ok' : 'admin-result--error' ?> mt-3">
            <h3 class="h6 mb-2">
                <?php if ($deployKind === 'preview'): ?>
                    <?= $deploy['ok'] ? 'Preview — nothing was sent' : 'Preview failed' ?>
                <?php elseif ($deployKind === 'refused'): ?>
                    Not published
                <?php else: ?>
                    <?= $deploy['ok'] ? 'Published' : 'Publish failed' ?>
                <?php endif; ?>
            </h3>
            <?php if (!$deploy['ok'] && $deployKind === 'publish'): ?>
                <p class="small mb-2">
                    <strong>The live site may be inconsistent.</strong> Read the output below,
                    then re-run <code>sh bin/deploy.sh --go</code> once the cause is fixed.
                </p>
            <?php endif; ?>
            <pre class="admin-deploy-output mb-0"><?= $e($deploy['output']) ?></pre>
        </div>
    <?php endif; ?>
</section>

</main>

<script src="<?= assetv('assets/scripts/pages/admin.js') ?>"></script>
</body>
</html>
