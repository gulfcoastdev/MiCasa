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

require_once __DIR__ . '/../lib/seo-route.php';     // unitLinkLabel()
require_once __DIR__ . '/../lib/rental-model.php';  // utilityBilling()

$e = static fn($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

// Rent excludes utilities at some properties and includes them at others, so
// the sentence is drawn once here and printed on every unit row.
$billing = utilityBilling($property['utilityBundle']);
$allIn   = $property['utilityBundle']['includedInRent'] ? null : $property['utilityBundle']['price'];
?>
<div class="col-12" data-building data-property="<?= $e($property['id']) ?>">
  <div id="<?= $e($property['id']) ?>-details" class="card mb-4">
    <div class="card-body">
      <div class="row">
        <div class="col-md-4 mb-3 mb-md-0">
          <a href="<?= $e($property['url']) ?>">
            <img src="<?= $e($property['media']['imagePath']) ?>" alt="<?= $e($property['name']) ?>"
                 class="img-fluid rounded" loading="lazy"
                 style="width: 100%; height: 200px; object-fit: cover; display: block;">
          </a>
        </div>
        <div class="col-md-8">
          <h4 class="card-title"><?= $e($property['shortName']) ?></h4>
          <p class="text-muted mb-2"><?= $e($property['description']['short']) ?></p>
          <p class="small text-muted mb-2"><?= $e($property['address']['display']) ?></p>
          <p class="small mb-3"><?= $e(number_format($property['squareFootage'])) ?> sq ft per unit</p>
          <div class="d-flex flex-wrap gap-2">
            <?php // Says what the page on the other end actually is: the place,
                  // not a list. The unit rows are right below this button, so
                  // "see all N rentals" was pointing at what the reader was
                  // already looking at. ?>
            <a href="<?= $e($property['url']) ?>" class="btn btn-primary btn-sm">
              More details about <?= $e($property['shortName']) ?>
            </a>
          </div>
        </div>
      </div>

      <div class="units-list mt-4">
        <?php foreach ($property['units'] as $unit): ?>
          <?php
          // The two attributes the filter reads. Everything it needs to decide
          // whether a row belongs in a result is on the row itself.
          $available = $unit['availability']['availableDate'];
          ?>
          <div class="unit-card" data-unit
               data-bedrooms="<?= $e($unit['bedrooms']) ?>"
               data-available="<?= $e($available) ?>">
            <div class="unit-card-head has-thumb">
              <a class="unit-card__photo unit-card__thumb" href="<?= $e($unit['links']['unit']) ?>" tabindex="-1">
                <img src="<?= $e($unit['media']['images'][0]['path']) ?>"
                     alt="<?= $e($unit['shortName']) ?>"
                     width="128" height="96" loading="lazy" decoding="async">
              </a>
              <span class="unit-name"><?= $e($unit['name']) ?></span>
              <span class="unit-specs"><?= $e($unit['bedrooms']) ?> bed / <?= $e($unit['bathrooms']) ?> bath</span>
              <span class="unit-rent">$<?= $e(number_format($unit['rent']['amount'])) ?>/mo</span>
              <?php if ($allIn): ?>
                <span class="unit-allin">
                  <strong>$<?= $e(number_format($unit['rent']['amount'] + $allIn)) ?>/mo</strong> with utilities<span
                    class="unit-allin__math"> ($<?= $e(number_format($unit['rent']['amount'])) ?> + $<?= $e(number_format($allIn)) ?>)</span>
                </span>
              <?php endif; ?>
              <span class="unit-avail<?= $available ? ' has-dot' : '' ?>">
                <?php if ($available): ?>
                  <span class="text-success fw-semibold"><?= $e($unit['availability']['label']) ?></span>
                <?php else: ?>
                  <span class="text-muted">Inquire for availability</span>
                <?php endif; ?>
                <span class="unit-match-badge" hidden></span>
              </span>
            </div>

            <?php if ($billing): ?>
              <div class="unit-utilities<?= $billing['included'] ? ' included' : '' ?>">
                <?= $billing['included'] ? '&#9989; ' : '&#128161; ' ?><?= $e($billing['full']) ?>
              </div>
            <?php endif; ?>

            <?php // Bootstrap's grid, not a hand-rolled one: two columns on phones,
                  // content-width and right-aligned from md up. `col d-grid` makes
                  // each button fill its column, so four buttons or two lay out the
                  // same without a breakpoint rule per count. ?>
            <div class="unit-card-actions">
              <span class="unit-match-inline" hidden><span class="unit-check"></span>Matches your search</span>
              <div class="row row-cols-2 row-cols-md-auto g-2 justify-content-md-end align-items-stretch">
                <?php // The sub-label carries the descriptor so the twelve links do
                      // not all read "More details". ?>
                <div class="col d-grid">
                  <a class="unit-btn unit-btn-details" href="<?= $e($unit['links']['unit']) ?>">
                    <span class="unit-btn-main">More details</span>
                    <span class="unit-btn-sub"><?= $e(unitDescriptor($unit)) ?></span>
                  </a>
                </div>
                <?php if ($unit['media']['tourUrl']): ?>
                  <div class="col d-grid">
                    <button class="unit-btn unit-btn-video"
                            onclick="openVideoTour(<?= $e(json_encode($unit['media']['tourUrl'])) ?>, <?= $e(json_encode($unit['name'])) ?>)">
                      <span class="unit-btn-icon">&#127909;</span>Video tour
                    </button>
                  </div>
                <?php endif; ?>
                <?php if ($unit['links']['airbnb']): ?>
                  <div class="col d-grid">
                    <a href="<?= $e($unit['links']['airbnb']) ?>" class="unit-btn unit-btn-airbnb"
                       onclick="return trackConversion(conversionTags.bookNow, <?= $e(json_encode($unit['links']['airbnb'])) ?>, 'airbnb_click', <?= $e(json_encode(['unit_id' => $unit['id'], 'unit_name' => $unit['name'], 'property_name' => $property['name'], 'price' => $unit['rent']['amount'], 'booking_platform' => 'airbnb'])) ?>)">
                      <span class="unit-btn-main">View on Airbnb</span><span class="unit-btn-sub">Under 6 months</span>
                    </a>
                  </div>
                <?php endif; ?>
                <?php if ($unit['links']['booking']): ?>
                  <div class="col d-grid">
                    <a href="<?= $e($unit['links']['booking']) ?>" class="unit-btn unit-btn-apply"
                       onclick="return trackConversion(conversionTags.bookNow, <?= $e(json_encode($unit['links']['booking'])) ?>, 'apply_click', <?= $e(json_encode(['unit_id' => $unit['id'], 'unit_name' => $unit['name'], 'property_name' => $property['name'], 'price' => $unit['rent']['amount'], 'booking_platform' => 'direct_apply'])) ?>)">
                      <span class="unit-btn-main">Apply now</span><span class="unit-btn-sub">6 months or longer</span>
                    </a>
                  </div>
                <?php endif; ?>
              </div>
            </div>

            <div class="unit-match-bar" hidden><span class="unit-check light"></span>Matches your search</div>
          </div>
        <?php endforeach; ?>
      </div>

      <?php
      // Sits directly under the Airbnb / Apply buttons, because that is where a
      // visitor is standing when one of them is stale. Says the two things that
      // help at that moment: the application can be made elsewhere, and the
      // broken link can be reported. The marketplace list is data, not copy —
      // see listedOn in assets/data/property-data.json.
      $listedOn = rentalCatalog()['listedOn'];
      $contactEmail = rentalCatalog()['contact']['email'] ?? null;
      $reportSubject = rawurlencode('Broken link: ' . $property['shortName']);
      $reportBody = rawurlencode("Which link is broken?\n\nProperty: {$property['name']}\nPage: " . $property['url'] . "\n");
      ?>
      <p class="unit-listing-note small text-muted mb-3">
        Also listed on <?= $e(implode(', ', array_slice($listedOn, 0, -1))) ?>
        and <?= $e(end($listedOn)) ?> &mdash; and more. We can take your application on any of them.
        <?php if ($contactEmail): ?>
          <br>Found a link that no longer works?
          <a href="mailto:<?= $e($contactEmail) ?>?subject=<?= $reportSubject ?>&amp;body=<?= $reportBody ?>">Tell us</a>
          and we will fix it.
        <?php endif; ?>
      </p>

      <div class="mb-3">
        <strong>Property Features:</strong>
        <div class="mt-2">
          <?php foreach ($property['ownAmenities'] as $amenity): ?>
            <span class="amenity-badge"><?= $e($amenity) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>
