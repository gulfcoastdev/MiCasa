<?php
// One featured unit card.
//
// Takes $unit — a rentalUnitDetail() record — and prints it. Nothing in here
// decides anything: the address is already joined, the booking link already
// falls back from unit to property, the rent is already resolved, the images
// already carry absolute URLs and alt text. Every fallback chain this file does
// not contain is a decision lib/rental-model.php made once, for every consumer.
//
// A field this card needs but the data does not carry is a data bug, not a
// display case to code around — bin/validate-data.php fails the deploy and
// names the unit and the field.

$e = static fn(?string $s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$rent      = $unit['rent']['amount'];
$utilities = $unit['utilityBundle']['includedInRent'] ? null : $unit['utilityBundle']['price'];
$months    = $unit['screening']['ratesPricedForMonths'];
$photo     = $unit['media']['images'][0];

// Garage is per unit — three Palmera homes have one and the fourth does not —
// so it cannot live in the property's shared amenity list.
$features = array_merge($unit['garage'] ? ['Garage parking'] : [], $unit['property']['ownAmenities']);
?>
<div class="col-lg-6">
  <div class="card featured-card h-100">
    <a href="<?= $e($unit['links']['unit']) ?>">
      <img src="<?= $e($photo['path']) ?>" class="card-img-top" alt="<?= $e($photo['alt']) ?>"
           style="height: 220px; object-fit: cover; display: block;" loading="lazy">
    </a>
    <div class="card-body d-flex flex-column">
      <h5 class="card-title mb-1"><?= $e($unit['property']['shortName']) ?></h5>
      <p class="text-muted small mb-2"><?= $e($unit['address']['display']) ?></p>
      <p class="mb-2">
        <?= $e($unit['bedrooms']) ?> Bed &middot; <?= $e($unit['bathrooms']) ?> Bath
        &middot; <?= $e(number_format($unit['squareFootage'])) ?> sq ft
      </p>

      <?php // Utilities are stated in BOTH directions. Silence on a $1,595 home
            // reads as "not included" to someone who just saw "+ $400". ?>
      <div class="fs-4 fw-bold text-primary mb-1">
        $<?= $e(number_format($rent)) ?><span class="fs-6 fw-normal text-muted">/month<?=
          $utilities ? ' + $' . $e(number_format($utilities)) . ' utilities' : ', utilities included'
        ?></span>
      </div>
      <div class="text-muted small mb-2">
        <?= $utilities ? '$' . $e(number_format($rent + $utilities)) . '/month total &middot; ' : '' ?>
        <?= $e($months) ?>+ month lease
      </div>

      <p class="small text-muted mb-3"><?= $e($unit['availability']['label']) ?></p>
      <div class="mb-3">
        <?php foreach ($features as $feature): ?>
          <span class="amenity-badge me-1 mb-1"><?= $e($feature) ?></span>
        <?php endforeach; ?>
      </div>

      <div class="mt-auto d-flex flex-column gap-2">
        <?php if ($unit['media']['tourUrl']): ?>
          <button class="video-tour-btn w-100"
                  onclick="openVideoTour(<?= $e(json_encode($unit['media']['tourUrl'])) ?>, <?= $e(json_encode($unit['name'])) ?>)">
            &#127909; Watch Video Tour
          </button>
        <?php endif; ?>
        <a href="<?= $e($unit['links']['unit']) ?>" class="btn btn-outline-primary w-100">More Details</a>
        <?php if ($unit['links']['booking']): ?>
          <a href="#" class="btn btn-primary w-100"
             onclick="return trackConversion(conversionTags.bookNow, <?= $e(json_encode($unit['links']['booking'])) ?>)">Book Now</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
