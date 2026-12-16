<?php
// One unit's row: thumbnail, name, rent, availability, a link to its page, and
// the video / Airbnb / apply buttons. Shared by components/building-card.php
// (home page) and palmera.php so every page shows the same, clickable card.
//
// Also used by components/unit-grid.php for cross-property lists, which sets
// $showProperty to name the building in the header.
//
// Expects, from the including scope: $unit and $property (rentalCatalog()
// shapes), $e (escaper), $billing (utilityBilling() of the property) and
// $allIn (bundle price when utilities are extra, else null).
?>
<?php
require_once __DIR__ . '/../lib/assets.php';   // rootRel(): unit pages sit two levels deep

// The two attributes the filter reads. Everything it needs to decide
// whether a row belongs in a result is on the row itself.
$available = $unit['availability']['availableDate'];
?>
<div class="unit-card" data-unit
     data-bedrooms="<?= $e($unit['bedrooms']) ?>"
     data-available="<?= $e($available) ?>">
  <a class="unit-card__link" href="<?= $e($unit['links']['unit']) ?>">
    <?php include __DIR__ . '/card-header.php'; ?>
    <div class="unit-card-head">
      <span class="unit-card__thumb">
        <img src="<?= $e(rootRel($unit['media']['images'][0]['path'])) ?>" alt="<?= $e($unit['shortName']) ?>"
             width="76" height="76" loading="lazy" decoding="async">
      </span>
      <div class="unit-card__text">
        <div class="unit-card__titlebar">
          <span class="unit-name"><?= $e($unit['shortName']) ?></span>
          <span class="unit-rent">$<?= $e(number_format($unit['rent']['amount'])) ?>/mo*</span>
        </div>
        <span class="unit-title"><?= $e($unit['name']) ?></span>
        <?php if ($allIn): ?>
          <span class="unit-allin">
            <strong>$<?= $e(number_format($unit['rent']['amount'] + $allIn)) ?>/mo</strong> with utilities
          </span>
        <?php endif; ?>
        <?php include __DIR__ . '/price-note.php'; ?>
        <span class="unit-specs">
          <span class="unit-avail<?= $available ? ' has-dot' : '' ?>"><?= $e($unit['availability']['label']) ?></span>
          <span class="unit-match-badge" hidden></span>
        </span>
      </div>
    </div>
    <div class="unit-card__cta">
      View this <?= $e(unitDescriptor($unit)) ?> — photos, fees &amp; map <span class="chev"></span>
    </div>
  </a>

  <?php if ($billing): ?>
    <div class="unit-utilities<?= $billing['included'] ? ' included' : '' ?>"><?= $e($billing['full']) ?></div>
  <?php endif; ?>

  <div class="unit-match-bar" hidden><span class="unit-check light"></span>Matches your search</div>

  <div class="unit-card-actions">
    <span class="unit-match-inline" hidden><span class="unit-check"></span>Matches your search</span>
    <?php if ($unit['media']['tourUrl']): ?>
      <button class="unit-btn unit-btn-video"
              onclick="openVideoTour(<?= $e(json_encode($unit['media']['tourUrl'])) ?>, <?= $e(json_encode($unit['name'])) ?>)">
        <span class="play-icon"></span>Video tour
      </button>
    <?php endif; ?>
    <div class="unit-card__buttons">
      <?php if ($unit['links']['airbnb']): ?>
        <a href="<?= $e($unit['links']['airbnb']) ?>" class="unit-btn unit-btn-airbnb"
           onclick="return trackConversion(conversionTags.bookNow, <?= $e(json_encode($unit['links']['airbnb'])) ?>, 'airbnb_click', <?= $e(json_encode(['unit_id' => $unit['id'], 'unit_name' => $unit['name'], 'property_name' => $property['name'], 'price' => $unit['rent']['amount'], 'booking_platform' => 'airbnb'])) ?>)">
          <span class="unit-btn-main">View on Airbnb</span><span class="unit-btn-sub">Recommended for shorter stays</span>
        </a>
      <?php endif; ?>
      <?php if ($unit['links']['booking']): ?>
        <a href="<?= $e($unit['links']['booking']) ?>" class="unit-btn unit-btn-apply"
           onclick="return trackConversion(conversionTags.bookNow, <?= $e(json_encode($unit['links']['booking'])) ?>, 'apply_click', <?= $e(json_encode(['unit_id' => $unit['id'], 'unit_name' => $unit['name'], 'property_name' => $property['name'], 'price' => $unit['rent']['amount'], 'booking_platform' => 'direct_apply'])) ?>)">
          <span class="unit-btn-main">Apply now</span><span class="unit-btn-sub">Lease application</span>
        </a>
      <?php endif; ?>
    </div>
  </div>
</div>
