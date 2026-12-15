<?php
// One building: the property, then a row per unit in it.
//
// Takes $property — a rentalCatalog() property, units included — and prints it.
// Every value arrives resolved: addresses joined, rents and all-in totals
// computed, links canonical, availability labelled. There are no fallbacks in
// here, because a field this section needs and the data does not carry is a
// data bug — bin/validate-data.php fails the deploy and names it.
//
// Filtering does NOT re-render this. The bedroom and move-in controls only
// toggle visibility on the data-* attributes below, so there is exactly one
// copy of this markup and it is the one a crawler sees.

require_once __DIR__ . '/../lib/seo-content.php';   // unitDescriptor()
require_once __DIR__ . '/../lib/rental-model.php';  // utilityBilling()
require_once __DIR__ . '/booking-note.php';

$e = static fn($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

// Rent excludes utilities at some properties and includes them at others, so
// the sentence is drawn once here and printed on every unit row.
$billing = utilityBilling($property['utilityBundle']);
$allIn   = $property['utilityBundle']['includedInRent'] ? null : $property['utilityBundle']['price'];
?>
<article class="building-card" data-building data-property="<?= $e($property['id']) ?>" id="<?= $e($property['id']) ?>-details">
  <div class="building-card__top">
    <a class="building-card__photo" href="<?= $e($property['url']) ?>">
      <img src="<?= $e($property['media']['imagePath']) ?>" alt="<?= $e($property['name']) ?>" loading="lazy">
    </a>
    <div class="building-card__info">
      <h3><?= $e($property['shortName']) ?></h3>
      <p class="building-card__sub"><?= $e($property['description']['short']) ?></p>
      <div class="building-card__facts">
        <span><?= $e($property['address']['display']) ?></span>
        <span><?= $e(number_format($property['squareFootage'])) ?> sq ft per unit</span>
      </div>
      <div>
        <?php foreach ($property['ownAmenities'] as $amenity): ?>
          <span class="amenity-badge"><?= $e($amenity) ?></span>
        <?php endforeach; ?>
      </div>
      <?php // Says what the page on the other end actually is: the place, not a
            // list — the unit rows are right below. ?>
      <a href="<?= $e($property['url']) ?>" class="btn btn-soft align-self-start mt-2">
        More details about <?= $e($property['shortName']) ?> &rsaquo;
      </a>
    </div>
  </div>

  <div class="units-list">
    <?php foreach ($property['units'] as $unit): ?>
      <?php include __DIR__ . '/unit-row.php'; ?>
    <?php endforeach; ?>
  </div>

  <?php include __DIR__ . '/price-note.php'; ?>
  <?php include_booking_note($property['shortName'], $property['url']); ?>
</article>
