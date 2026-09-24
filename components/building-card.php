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
      <?php
      // The two attributes the filter reads. Everything it needs to decide
      // whether a row belongs in a result is on the row itself.
      $available = $unit['availability']['availableDate'];
      ?>
      <div class="unit-card" data-unit
           data-bedrooms="<?= $e($unit['bedrooms']) ?>"
           data-available="<?= $e($available) ?>">
        <a class="unit-card__link" href="<?= $e($unit['links']['unit']) ?>">
          <div class="unit-card-head">
            <span class="unit-card__thumb">
              <img src="<?= $e($unit['media']['images'][0]['path']) ?>" alt="<?= $e($unit['shortName']) ?>"
                   width="76" height="76" loading="lazy" decoding="async">
            </span>
            <div class="unit-card__text">
              <div class="d-flex align-items-baseline gap-2">
                <span class="unit-name"><?= $e($unit['shortName']) ?></span>
                <span class="unit-rent ms-auto">$<?= $e(number_format($unit['rent']['amount'])) ?>/mo</span>
              </div>
              <span class="unit-title"><?= $e($unit['name']) ?></span>
              <?php if ($allIn): ?>
                <span class="unit-allin">
                  <strong>$<?= $e(number_format($unit['rent']['amount'] + $allIn)) ?>/mo</strong> with utilities
                </span>
              <?php endif; ?>
              <span class="unit-specs">
                <?= $e($unit['bedrooms']) ?> bed / <?= $e($unit['bathrooms']) ?> bath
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
          <div class="d-flex gap-2">
            <?php if ($unit['links']['airbnb']): ?>
              <a href="<?= $e($unit['links']['airbnb']) ?>" class="unit-btn unit-btn-airbnb"
                 onclick="return trackConversion(conversionTags.bookNow, <?= $e(json_encode($unit['links']['airbnb'])) ?>, 'airbnb_click', <?= $e(json_encode(['unit_id' => $unit['id'], 'unit_name' => $unit['name'], 'property_name' => $property['name'], 'price' => $unit['rent']['amount'], 'booking_platform' => 'airbnb'])) ?>)">
                <span class="unit-btn-main">View on Airbnb</span><span class="unit-btn-sub">Under 6 months</span>
              </a>
            <?php endif; ?>
            <?php if ($unit['links']['booking']): ?>
              <a href="<?= $e($unit['links']['booking']) ?>" class="unit-btn unit-btn-apply"
                 onclick="return trackConversion(conversionTags.bookNow, <?= $e(json_encode($unit['links']['booking'])) ?>, 'apply_click', <?= $e(json_encode(['unit_id' => $unit['id'], 'unit_name' => $unit['name'], 'property_name' => $property['name'], 'price' => $unit['rent']['amount'], 'booking_platform' => 'direct_apply'])) ?>)">
                <span class="unit-btn-main">Apply now</span><span class="unit-btn-sub">6 months or longer</span>
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <?php
  // Sits directly under the Airbnb / Apply buttons, because that is where a
  // visitor is standing when one of them is stale. The marketplace list is
  // data, not copy — see listedOn in assets/data/property-data.json.
  $listedOn = rentalCatalog()['listedOn'];
  $contactEmail = rentalCatalog()['contact']['email'] ?? null;
  $reportSubject = rawurlencode('Broken link: ' . $property['shortName']);
  $reportBody = rawurlencode("Which link is broken?\n\nProperty: {$property['name']}\nPage: " . $property['url'] . "\n");
  ?>
  <p class="unit-listing-note">
    Also listed on <?= $e(implode(', ', array_slice($listedOn, 0, -1))) ?>
    and <?= $e(end($listedOn)) ?> &mdash; and more. We can take your application on any of them.
    <?php if ($contactEmail): ?>
      Found a link that no longer works?
      <a href="mailto:<?= $e($contactEmail) ?>?subject=<?= $reportSubject ?>&amp;body=<?= $reportBody ?>">Tell us</a>
      and we will fix it.
    <?php endif; ?>
  </p>
</article>
