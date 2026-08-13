<?php
// Property + landmark map.
//
// Usage:
//   $mapFocusProperty = 'gadsden-community';  // optional: centre on one property
//   $mapHeight        = '420px';              // optional
//   include 'components/map.php';
//
// Emits the container, the data payload, and the Leaflet assets. Include it once
// per page — a second include would collide on the #micasa-map element id.
//
// Leaflet is pinned to an exact version with Subresource Integrity hashes, so a
// compromised or swapped CDN file is refused by the browser rather than executed.
// If you bump the version you MUST recompute both hashes:
//   curl -sfL https://unpkg.com/leaflet@<v>/dist/leaflet.js \
//     | openssl dgst -sha384 -binary | openssl base64 -A

require_once __DIR__ . '/../lib/landmarks.php';
require_once __DIR__ . '/../lib/assets.php';

$mapFocusProperty = $mapFocusProperty ?? null;
$mapHeight        = $mapHeight ?? null;

$mapData = mapPayload($mapFocusProperty);

// Nothing to draw and nothing to say — skip the section entirely rather than
// render an empty grey box.
if (empty($mapData['properties'])) return;

// Locals, not constants: this file is an include, and a file-scope `const` is
// redefined on a second include — a warning today and a fatal error in PHP 9.
$leafletVersion = '1.9.4';
$leafletJsSri   = 'sha384-cxOPjt7s7Iz04uaHJceBmS+qpjv2JkIHNVcuOrM+YHwZOmJGBXI00mdUXEq65HTH';
$leafletCssSri  = 'sha384-sHL9NAb7lN7rfvG5lfHpm643Xkcjzp4jFvuavGOndn6pjVqS6ny56CAt3nsEVT4H';
?>
<link rel="stylesheet"
      href="https://unpkg.com/leaflet@<?= $leafletVersion ?>/dist/leaflet.css"
      integrity="<?= $leafletCssSri ?>"
      crossorigin="anonymous"
      referrerpolicy="no-referrer">
<link rel="stylesheet" href="<?= assetv('assets/styles/property-map.css') ?>">

<div id="micasa-map"
     class="micasa-map"
     <?php if ($mapHeight): ?>style="height: <?= htmlspecialchars($mapHeight, ENT_QUOTES) ?>"<?php endif; ?>>
    <!-- Shown until the map initializes, and left in place if it never does
         (no JavaScript, Leaflet blocked, or bad data). -->
    <div class="micasa-map__fallback">
        <strong>Property locations in Pensacola, FL</strong>
        <span>
            <?= count($mapData['properties']) ?> propert<?= count($mapData['properties']) === 1 ? 'y' : 'ies' ?>
            near hospitals, UWF, NAS Pensacola, and downtown.
        </span>
        <span>Interactive map requires JavaScript.</span>
    </div>
</div>

<script>
window.miCasaMapData = <?= json_encode(
    $mapData,
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
) ?>;
</script>
<script src="https://unpkg.com/leaflet@<?= $leafletVersion ?>/dist/leaflet.js"
        integrity="<?= $leafletJsSri ?>"
        crossorigin="anonymous"
        referrerpolicy="no-referrer"></script>
<script src="<?= assetv('assets/scripts/property-map.js') ?>"></script>
