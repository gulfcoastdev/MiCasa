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
<div class="col-md-6 col-lg-4">
  <article class="featured-card">
    <?php include __DIR__ . '/card-header.php'; ?>
    <a class="featured-card__photo" href="<?= $e($unit['links']['unit']) ?>">
      <img src="<?= $e($photo['path']) ?>" alt="<?= $e($photo['alt']) ?>" loading="lazy">
    </a>
    <div class="featured-card__body">
      <div>
        <h3><?= $e($unit['property']['shortName']) ?></h3>
        <p class="featured-card__addr"><?= $e($unit['address']['display']) ?></p>
      </div>
      <span class="featured-card__specs">
        <?= $e(number_format($unit['squareFootage'])) ?> sq ft
      </span>

      <?php // Utilities are stated in BOTH directions. Silence on a $1,595 home
            // reads as "not included" to someone who just saw "+ $400". ?>
      <div>
        <div class="featured-card__price">
          $<?= $e(number_format($rent)) ?>/month*<?= $utilities ? ' + $' . $e(number_format($utilities)) . ' utilities' : '' ?>
        </div>
        <div class="featured-card__note">
          <?= $utilities ? '$' . $e(number_format($rent + $utilities)) . '/month total' : 'Utilities included' ?>
          &middot; <?= $e($months) ?>+ month lease
        </div>
        <?php include __DIR__ . '/price-note.php'; ?>
      </div>

      <span class="featured-card__avail"><?= $e($unit['availability']['label']) ?></span>
      <div>
        <?php foreach ($features as $feature): ?>
          <span class="amenity-badge"><?= $e($feature) ?></span>
        <?php endforeach; ?>
      </div>

      <div class="featured-card__actions">
        <?php if ($unit['media']['tourUrl']): ?>
          <button class="unit-btn unit-btn-video"
                  onclick="openVideoTour(<?= $e(json_encode($unit['media']['tourUrl'])) ?>, <?= $e(json_encode($unit['name'])) ?>)">
            <span class="play-icon"></span>Watch video tour
          </button>
        <?php endif; ?>
        <div class="d-flex gap-2">
          <a href="<?= $e($unit['links']['unit']) ?>" class="btn btn-primary flex-fill">More details</a>
          <?php if ($unit['links']['booking']): ?>
            <a href="#" class="btn btn-accent flex-fill"
               onclick="return trackConversion(conversionTags.bookNow, <?= $e(json_encode($unit['links']['booking'])) ?>)">Book now</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </article>
</div>
