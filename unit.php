<?php
// Unit detail page — implements the "Unit Page" design from the Claude Design
// project "Downtown Pensacola Rental Community".
//
//   /rebecca-apartments-pensacola/1-bedroom-unit-a    canonical, readable
//   /unit.php?unit=rebecca-unit-a                     legacy, 301s to the above
//
// unitCanonicalUrl() advertised the query form for as long as it existed, so
// those links are in the wild and in the index; they still resolve, by redirect.
//
// Built on the site's existing design system, not a parallel one: Bootstrap for
// layout plus custom.css for the tokens and components (.unit-btn-apply,
// .unit-btn-airbnb, .unit-btn-video, .amenity-badge, .property-card,
// .unit-avail, .unit-check). assets/styles/unit.css adds only what did not
// already exist — the photo grid, fee table, sticky booking column and
// lightbox — and redeclares no colours.
//
// Every VALUE comes from rentalUnitDetail(), not from the design's mock content.
// The mock carried specific fee amounts ($1,595 deposit, $50 application, $100
// cleaning, a $3,340 total) that are not in the real data, plus an "internet
// billed separately" line and a "pets not permitted" line that contradict it.
// Publishing invented charges, or terms that contradict the property record,
// would misinform prospective tenants. Undisclosed figures render as
// "Contact us". See docs/DATA-SCHEMA.md#fees.

require_once __DIR__ . '/lib/rental-model.php';
require_once __DIR__ . '/lib/jsonld.php';
require_once __DIR__ . '/lib/assets.php';
require_once __DIR__ . '/lib/seo-content.php';   // propertyLinkLabel()
require_once __DIR__ . '/lib/seo-route.php';

// Two ways in, and only one of them renders.
//
//   ?path=<property>/<unit>   the readable URL — canonical, renders here
//   ?unit=<id|slug>           the old URL, indexed and linked from the wild —
//                             301s to the readable one rather than serving a
//                             second copy at a second address
$path      = isset($_GET['path']) ? trim((string) $_GET['path']) : '';
$requested = isset($_GET['unit']) ? trim((string) $_GET['unit']) : '';

if ($path !== '') {
    $unitId = seoUnitIdForPath($path);
    $unit   = $unitId !== null ? rentalUnitDetail($unitId) : null;
} else {
    $unit = $requested !== '' ? rentalUnitDetail($requested) : null;
    if ($unit !== null) seoRedirect($unit['url']);
}

if ($unit === null) {
    http_response_code(404);
    $pageTitle = 'Unit not found | Mi Casa Rentals';
} else {
    $property  = $unit['property'];
    $contact   = $unit['contact'];
    $pricedFor = $property['policies']['ratesPricedForMonths'] ?? 6;
    $baths     = rtrim(rtrim(number_format((float) $unit['bathrooms'], 1), '0'), '.');

    // shortName, not name: the marketing name runs past 50 characters on its
    // own, which pushed every title past the ~60 characters a search result
    // shows before truncating.
    //
    // No "| Mi Casa Rentals" suffix here, unlike the property pages. Spending
    // 17 of ~60 characters on the brand pushed these back over the limit, and
    // the room buys "Furnished" instead — the term people actually search for
    // alongside "Pensacola". Search engines commonly append the site name to
    // the result anyway.
    $pageTitle = sprintf(
        '%s · %d Bed Furnished %s in Pensacola, FL',
        $unit['shortName'], $unit['bedrooms'], $unit['bedrooms'] === 1 ? 'Apartment' : 'Home'
    );

    // Kept under ~155 characters so it is not cut off mid-sentence in results.
    $pageDescription = sprintf(
        '%s at %s. %d bed / %s bath, %s sq ft, fully furnished, $%s per month. %s.',
        $unit['shortName'],
        $unit['address']['display'] ?? $property['address']['display'] ?? 'Pensacola, FL',
        $unit['bedrooms'], $baths,
        number_format((int) $unit['squareFootage']),
        number_format((int) $unit['rent']['amount']),
        $unit['availability']['label']
    );
    if (mb_strlen($pageDescription) > 155) {
        $pageDescription = rtrim(mb_substr($pageDescription, 0, 152), " ,.—-") . '…';
    }
}

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// Money, or the honest absence of it. Never renders a missing figure as $0.
$money = fn(?int $amount) => $amount === null ? null : '$' . number_format($amount);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($pageTitle) ?></title>
<?php if ($unit): ?>
    <meta name="description" content="<?= $e($pageDescription) ?>">
    <link rel="canonical" href="<?= $e($unit['url']) ?>">
    <?php include __DIR__ . '/components/favicon.php'; ?>
<?php include __DIR__ . '/components/origin-trial.php'; ?>
    <?php include __DIR__ . '/components/api-discovery.php'; ?>

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Mi Casa Rentals">
    <meta property="og:title" content="<?= $e($pageTitle) ?>">
    <meta property="og:description" content="<?= $e($pageDescription) ?>">
    <meta property="og:url" content="<?= $e($unit['url']) ?>">
    <?php
    // A hand-cropped 1200×630 share image when there is one, else the first photo.
    $sharePath = 'assets/images/share/' . $unit['id'] . '.jpg';
    $hasShare  = is_file(__DIR__ . '/' . $sharePath);
    $ogImage   = $hasShare ? absUrl($sharePath) : ($unit['media']['images'][0]['src'] ?? null);
    ?>
    <?php if ($ogImage): ?>
    <meta property="og:image" content="<?= $e($ogImage) ?>">
    <?php if ($hasShare): ?>
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <?php endif; ?>
    <?php endif; ?>
    <meta name="twitter:card" content="summary_large_image">
<?php else: ?>
    <meta name="robots" content="noindex">
<?php endif; ?>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= assetv('assets/styles/custom.css') ?>">
    <link rel="stylesheet" href="<?= assetv('assets/styles/unit.css') ?>">

<?php
if ($unit) {
    renderJsonLd(['@context' => 'https://schema.org', '@graph' => [jsonLdOrganization()]]);
    renderJsonLd(jsonLdCanonicalUnit($unit));
    renderJsonLd(jsonLdUnitBreadcrumb($unit));
}
include __DIR__ . '/components/analytics.php';
?>
</head>
<body>
<?php include __DIR__ . '/components/header.php'; ?>

<?php if (!$unit): ?>
    <main class="container py-5 text-center">
        <h1 class="mb-3">Unit not found</h1>
        <p class="text-muted mb-4">We couldn't find a unit called &ldquo;<?= $e($requested) ?>&rdquo;.</p>
        <a class="btn btn-primary px-4 py-2" href="/index.php">Browse all rentals</a>
    </main>
<?php else: ?>
<main>

  <div class="container pt-4">
    <nav aria-label="Breadcrumb">
      <?php
      // breadcrumb--collapse folds this to a single back link below 576px —
      // the property name is written for search and is far too long to sit in
      // a three-level trail on a phone.
      ?>
      <ol class="breadcrumb breadcrumb--collapse">
        <li class="breadcrumb-item"><a href="/index.php">Properties</a></li>
        <li class="breadcrumb-item breadcrumb-item--long">
          <a href="<?= $e($property['url']) ?>" title="<?= $e($property['name']) ?>"><?= $e($property['name']) ?></a>
        </li>
        <li class="breadcrumb-item active" aria-current="page"><?= $e($unit['shortName']) ?></li>
      </ol>
    </nav>
  </div>

  <section class="container pt-3 unitpage-title">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3">
      <div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
          <span class="unit-avail">
            <span class="unit-check" aria-hidden="true"></span><?= $e($unit['availability']['label']) ?>
          </span>
          <span class="amenity-badge">Fully furnished</span>
          <?php
          // Utilities are stated beside the price rather than as a badge here —
          // this row sits in the same flex line as the rent, and the sentence
          // would land twice in one glance.
          $utilityBilling = utilityBilling($unit['utilityBundle']);
          if ($utilityBilling && $utilityBilling['included']): ?>
            <span class="amenity-badge"><?= $e($utilityBilling['short']) ?></span>
          <?php endif; ?>
          <?php if ($unit['garage']): ?>
            <span class="amenity-badge">Garage included</span>
          <?php endif; ?>
        </div>
        <h1><?= $e($unit['name']) ?> &middot; <?= $e($unit['bedrooms']) ?> Bedroom <?= $unit['bedrooms'] === 1 ? 'Apartment' : 'Home' ?></h1>
        <p class="text-muted mb-0 mt-2">
          <?= $e($unit['address']['display'] ?? $property['address']['display']) ?>
          &middot; <?= $e(number_format((int) $unit['squareFootage'])) ?> sq ft
          &middot; <?= $e($unit['bedrooms']) ?> bed / <?= $e($baths) ?> bath
          <?php if ($unit['sleeps']): ?>&middot; sleeps <?= $e($unit['sleeps']) ?><?php endif; ?>
          <?php // Garage is per unit, and stated on BOTH answers. Saying it only
                // when true leaves the reader to guess from silence, and at this
                // property three homes have one and the fourth does not. ?>
          &middot; <?= $unit['garage'] ? 'garage' : 'no garage' ?>
        </p>
      </div>
      <?php // The h1 is large enough that this block always wraps to its own
            // line, so it reads left-aligned with the rest of the header rather
            // than right-aligned against a box that no longer sits on the right. ?>
      <div>
        <div class="unitpage-price">$<?= $e(number_format((int) $unit['rent']['amount'])) ?><small>/mo</small></div>
        <div class="text-muted small mt-1"><?= $e($pricedFor) ?>+ month lease pricing</div>
        <?php // The headline figure is the one people remember, so the caveat rides with it. ?>
        <?php if ($utilityBilling && !$utilityBilling['included']): ?>
          <div class="text-muted small"><?= $e($utilityBilling['short']) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <?php
  // The design lays out 1 tall + 2 stacked, then a row of 4. Units carry between
  // 1 and 7 photos, so the grid adapts. Nothing is ever hidden by a breakpoint —
  // on mobile the tiles reflow into two columns, because a photo you cannot
  // reach may as well not exist.
  $images   = $unit['media']['images'];   // each entry is { src, alt }
  $count    = count($images);
  $modifier = $count === 1 ? ' unitpage-gallery--solo' : ($count === 2 ? ' unitpage-gallery--pair' : '');

  // Each tile records its index so the modal gallery can open on it. The tiles
  // are the single source for the photo list — the modal reads them from the
  // DOM rather than duplicating the array.
  // Each photo carries its own alt text from the manifest. The grid tile loads
  // the 600px variant; the viewer swaps in the full-size one on open.
  $shot = function (array $photo, int $index, string $class = '') use ($e) {
      // Root-relative, not absolute: an absolute URL would point at production,
      // so a photo not yet deployed renders broken in local and staging. Not
      // bare-relative either — this page sits one directory deep, where
      // "assets/..." resolves inside the property folder and 404s.
      $full  = rootRel($photo['path']);
      $small = preg_replace('/\.webp$/', '-600.webp', $full);
      // The hero is the Largest Contentful Paint element — lazy-loading it
      // delays the very metric it defines. Everything below the fold stays lazy.
      $loading = $index === 0
          ? 'loading="eager" fetchpriority="high"'
          : 'loading="lazy" decoding="async"';
      printf(
          '<button type="button" class="unitpage-shot %s" data-full="%s" data-index="%d" aria-label="Open photo %d in gallery"><img src="%s" alt="%s" %s></button>',
          $e($class), $e($full), $index, $index + 1, $e($small), $e($photo['alt']), $loading
      );
  };
  ?>
  <?php if ($count > 0): ?>
  <section class="container pt-4">
    <div class="unitpage-gallery<?= $modifier ?>">
      <?php $shot($images[0], 0, 'unitpage-shot--hero'); ?>
      <?php foreach (array_slice($images, 1, 2) as $i => $photo) $shot($photo, $i + 1); ?>

      <?php if ($count > 1): ?>
        <button type="button" class="unitpage-viewall" data-index="0">
          <span aria-hidden="true">&#9635;</span> View all <?= $e($count) ?> photos
        </button>
      <?php endif; ?>
    </div>

    <?php $rest = array_slice($images, 3); ?>
    <?php if ($rest): ?>
      <div class="unitpage-thumbs">
        <?php foreach ($rest as $i => $photo) $shot($photo, $i + 3); ?>
      </div>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php
  // Video tour. Prefer the unit's own walkthrough, fall back to the property
  // tour, and drop the section entirely when neither exists (the Gadsden duplex
  // units have no video at all) rather than showing a dead player.
  $videoUrl   = $unit['media']['videoTour'] ?: ($property['media']['videoTour'] ?? null);
  $videoIsUnit = !empty($unit['media']['videoTour']);
  $videoTitle = $videoIsUnit
      ? $unit['name'] . ' — Video Tour'
      : $property['name'] . ' — Property Tour';
  $poster = $images[0]['path'] ?? ($property['media']['image'] ?? null);
  ?>
  <?php if ($videoUrl): ?>
  <section class="container pt-4">
    <button type="button"
            class="unitpage-video"
            <?php if ($poster): ?>style="background-image:url('<?= $e($poster) ?>');"<?php endif; ?>
            onclick="openVideoTour(<?= $e(json_encode($videoUrl)) ?>, <?= $e(json_encode($videoTitle)) ?>)">
      <span class="unitpage-video__scrim"></span>
      <span class="unitpage-video__play" aria-hidden="true"></span>
      <span class="unitpage-video__text">
        <span class="unitpage-video__title">Take the video tour</span>
        <span class="unitpage-video__sub">
          <?= $videoIsUnit
              ? 'Walk through ' . $e($unit['name']) . ' before you visit'
              : 'Walk the grounds and shared spaces at ' . $e($property['name']) ?>
        </span>
      </span>
    </button>
  </section>
  <?php endif; ?>

  <section class="container py-5">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-7 col-xl-8">

        <div class="mb-5">
          <h2 class="mb-3">About this unit</h2>
          <p class="text-body-secondary" style="line-height:1.72;"><?= $e($unit['description'] ?: $property['description']['full']) ?></p>
        </div>

        <?php // Same banner as the home and property pages. ?>
        <div class="lease-band mb-5"><?php include __DIR__ . '/components/lease-terms.php'; ?></div>

        <div class="mb-5">
          <h2 class="mb-3">What's included</h2>
          <div class="d-flex flex-wrap gap-2">
            <?php foreach ($unit['amenities'] as $amenity): ?>
              <span class="amenity-badge"><?= $e($amenity) ?></span>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="mb-5">
          <h2 class="mb-3">Pricing &amp; fees</h2>
          <div class="unitpage-fees">
            <?php
            // Rows come from the resolved fee set. A fee with disclosed=false has
            // no published amount and must read as "Contact us" — never $0, and
            // never a number carried over from the design mock.
            $rows = [[
                'label'  => 'Monthly rent',
                'note'   => $pricedFor . '+ month lease pricing',
                'amount' => $money((int) $unit['rent']['amount']),
                'good'   => true,
            ]];

            foreach (['securityDeposit', 'applicationFee', 'cleaningFee', 'petFee'] as $key) {
                $fee   = $unit['fees'][$key];
                $notes = [
                    'securityDeposit' => $fee['refundable'] ? 'Refundable, due at signing' : 'Due at signing',
                    'applicationFee'  => 'Per adult, non-refundable',
                    'cleaningFee'     => ['move_out' => 'One-time, at move-out', 'move_in' => 'One-time, due at move-in'][$fee['dueAt']] ?? 'One-time, due at signing',
                    'petFee'          => $fee['notes'] ?? 'Only if a pet is approved',
                ];
                $rows[] = [
                    'label'  => $fee['label'],
                    'note'   => $notes[$key],
                    'amount' => $fee['disclosed'] ? $money($fee['amount']) : null,
                    'good'   => false,
                ];
            }

            // The label carries the billing state, because a bare "Utilities"
            // next to a list of what the bundle covers reads as an inclusion
            // list rather than a bill.
            $utilities = $unit['utilityBundle'];
            $covers    = implode(', ', $utilities['includes']) ?: 'Contact for details';
            $rows[] = [
                'label'  => $utilities['includedInRent'] ? 'Utilities' : 'Utilities (not included)',
                'note'   => $utilities['includedInRent'] ? $covers : "Available for an additional charge · covers $covers",
                'amount' => $utilities['includedInRent'] ? 'Included' : $money((int) $utilities['price']) . '/mo',
                'good'   => $utilities['includedInRent'],
            ];
            $rows[] = [
                'label'  => 'Pets',
                'note'   => $property['policies']['pets'] ?? 'Contact for details',
                'amount' => $unit['fees']['petFee']['disclosed'] ? $money($unit['fees']['petFee']['amount']) : null,
                'good'   => false,
            ];

            foreach ($rows as $row): ?>
              <div class="unitpage-fee">
                <div class="min-w-0">
                  <div class="unitpage-fee__label"><?= $e($row['label']) ?></div>
                  <div class="unitpage-fee__note"><?= $e($row['note']) ?></div>
                </div>
                <?php if ($row['amount'] === null): ?>
                  <div class="unitpage-fee__amount unitpage-fee__amount--unknown">Contact us</div>
                <?php else: ?>
                  <div class="unitpage-fee__amount<?= $row['good'] ? ' unitpage-fee__amount--good' : '' ?>"><?= $e($row['amount']) ?></div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>

            <?php $moveIn = $unit['moveInCost']; ?>
            <?php if ($moveIn['complete']): ?>
              <div class="unitpage-total">
                <div class="unitpage-total__label">Estimated move-in total</div>
                <div class="unitpage-total__figure"><?= $e($money($moveIn['total'])) ?></div>
              </div>
            <?php else: ?>
              <?php // A partial sum would read as a real quote and understate the cost. ?>
              <div class="unitpage-total unitpage-total--unquotable">
                <div class="unitpage-total__label">Estimated move-in total</div>
                <div class="unitpage-total__figure">Contact us for a full quote</div>
              </div>
            <?php endif; ?>
          </div>
          <?php if (!$moveIn['complete']): ?>
            <p class="text-muted small mt-2 mb-0">
              Some charges are not published yet — call or email and we'll give you the full figure.
            </p>
          <?php endif; ?>
        </div>

        <div>
          <h2 class="mb-2">The neighborhood</h2>
          <p class="text-muted mb-3"><?= $e($unit['address']['display'] ?? $property['address']['display']) ?></p>
          <div class="unitpage-mapcard">
            <?php
            // The design embedded a standalone Leaflet page in an iframe. The
            // site already has that map as a component — same library, same
            // pinned version — with a legend and focus mode, reading the same
            // data as the listings, so it is used here rather than a second
            // implementation.
            $mapFocusProperty = $unit['propertyId'];
            $mapHeight = '330px';
            include __DIR__ . '/components/map.php';
            ?>
            <?php if (!empty($property['nearby'])): ?>
              <div class="unitpage-nearby">
                <?php foreach (array_slice($property['nearby'], 0, 4) as $place): ?>
                  <div class="unitpage-nearby__cell">
                    <div class="unitpage-nearby__dist"><?= $e(number_format($place['distanceMiles'], 1)) ?> mi</div>
                    <div class="unitpage-nearby__place"><?= $e($place['icon']) ?> <?= $e($place['name']) ?></div>
                    <div class="unitpage-nearby__qualifier">straight-line<?= $place['approximate'] ? ' · approx.' : '' ?></div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

      </div>

      <div class="col-lg-5 col-xl-4">
        <div class="property-card unitpage-aside p-4" id="book">
          <div class="d-flex align-items-baseline justify-content-between gap-2">
            <div>
              <div class="unit-rent" style="font-size:2rem;">$<?= $e(number_format((int) $unit['rent']['amount'])) ?><small class="text-muted fw-semibold" style="font-size:1rem;">/mo</small></div>
              <div class="text-muted small mt-1"><?= $e($pricedFor) ?>+ month lease pricing</div>
            </div>
            <span class="amenity-badge"><?= $unit['availability']['availableNow'] ? 'Available now' : 'Enquire' ?></span>
          </div>

          <div class="unitpage-specs my-3">
            <div class="unitpage-spec"><span class="unitpage-spec__key">Bed / bath</span><span class="unitpage-spec__val"><?= $e($unit['bedrooms']) ?> / <?= $e($baths) ?></span></div>
            <div class="unitpage-spec"><span class="unitpage-spec__key">Size</span><span class="unitpage-spec__val"><?= $e(number_format((int) $unit['squareFootage'])) ?> sq ft</span></div>
            <?php if ($unit['sleeps']): ?>
            <div class="unitpage-spec"><span class="unitpage-spec__key">Sleeps</span><span class="unitpage-spec__val"><?= $e($unit['sleeps']) ?></span></div>
            <?php endif; ?>
            <div class="unitpage-spec">
              <span class="unitpage-spec__key">Available</span>
              <span class="unitpage-spec__val text-success"><?= $e($unit['availability']['label']) ?></span>
            </div>
          </div>

          <div class="d-grid gap-2">
            <?php if ($videoUrl): ?>
              <?php // Opens in the site's shared video modal, same as listing.php. ?>
              <button type="button" class="unit-btn unit-btn-video w-100"
                      onclick="openVideoTour(<?= $e(json_encode($videoUrl)) ?>, <?= $e(json_encode($videoTitle)) ?>)">
                <span class="unit-btn-icon" aria-hidden="true">&#9654;</span> Video tour
              </button>
            <?php endif; ?>
            <?php if (!empty($unit['links']['airbnb'])): ?>
              <a class="unit-btn unit-btn-airbnb" href="<?= $e($unit['links']['airbnb']) ?>" target="_blank" rel="noopener">
                <span class="unit-btn-main">View on Airbnb</span>
                <span class="unit-btn-sub">Recommended for shorter stays</span>
              </a>
            <?php endif; ?>
            <?php $apply = $unit['links']['booking'] ?? $contact['longTermRentals'] ?? null; ?>
            <?php if ($apply): ?>
              <a class="unit-btn unit-btn-apply" href="<?= $e($apply) ?>" target="_blank" rel="noopener">
                <span class="unit-btn-main">Apply now</span>
                <span class="unit-btn-sub">Lease application · priced for <?= $e($pricedFor) ?>+ months</span>
              </a>
            <?php endif; ?>
          </div>
          <?php require_once __DIR__ . '/components/booking-note.php';
                include_booking_note($property['name'], $unit['links']['unit'] ?? $property['url'], 'small text-muted mt-3 mb-0'); ?>

          <div class="mt-4 pt-3 border-top d-flex flex-column gap-2">
            <a class="d-flex align-items-center gap-2 text-decoration-none fw-semibold" style="color:var(--text-mid);" href="tel:<?= $e(preg_replace('/\D/', '', $contact['phone'])) ?>">
              <span aria-hidden="true">&#9742;</span><?= $e($contact['phone']) ?>
            </a>
            <a class="d-flex align-items-center gap-2 text-decoration-none fw-semibold" style="color:var(--text-mid);" href="mailto:<?= $e($contact['email']) ?>">
              <span aria-hidden="true">&#9993;</span><?= $e($contact['email']) ?>
            </a>
          </div>
          <p class="text-center text-muted small mt-3 mb-0">Equal Housing Opportunity.</p>
        </div>
      </div>
    </div>
  </section>

  <?php
  // The itemized inventory. The "What's included" block above covers amenities
  // and what the rent buys; this answers the different question a tenant has on
  // the night they arrive — is there a pan, a plate, a towel, any soap.
  $moveInReadyBg = 'section--white';
  include __DIR__ . '/components/move-in-ready.php';
  ?>

  <section class="py-4">
    <div class="container">
      <p class="mb-0 small">
        <a href="/monthly-rentals-pensacola.php#<?= (int) $unit['bedrooms'] ?>-bedroom">View all
          <?= (int) $unit['bedrooms'] ?>-bedroom furnished
          <?= $unit['bedrooms'] === 1 ? 'apartments' : 'homes' ?> in Pensacola</a>
        &middot;
        <a href="/monthly-rentals-pensacola.php">Browse all monthly rentals in Pensacola</a>
        &middot;
        <a href="<?= $e($property['url']) ?>"><?= $e(propertyLinkLabel($property + ['units' => [$unit]])) ?> at <?= $e($property['name']) ?></a>
      </p>
    </div>
  </section>

  <?php
  // ── Community floor plan + site layout ──────────────────────────────────
  //
  // Shown for any property whose record carries a `community` block, i.e. one
  // that HAS this artwork — not because a property id is named here. A second
  // community gains both sections by getting images, with no edit to this page.
  //
  // Same components palmera.php renders, so the two can never drift.
  $unitCommunity = getPropertyBySlugPHP($unit['propertyId'])['community'] ?? null;

  if (!empty($unitCommunity['floorPlanImage'])) {
      $floorPlanProperty = $unit['propertyId'];
      $floorPlanImage    = $unitCommunity['floorPlanImage'];
      include __DIR__ . '/components/community-floor-plan.php';
  }
  if (!empty($unitCommunity['siteLayoutImage'])) {
      $siteLayoutProperty = $unit['propertyId'];
      $siteLayoutImage    = $unitCommunity['siteLayoutImage'];
      include __DIR__ . '/components/community-site-layout.php';
  }
  ?>

  <?php include __DIR__ . '/components/api-note.php'; ?>

  <section class="cta-section py-5">
    <div class="container d-flex flex-wrap align-items-center justify-content-between gap-3">
      <div>
        <h2 class="mb-2">Interested in another unit?</h2>
        <p class="text-muted mb-0">
          <?php $others = max(0, ($property['unitCount'] ?? 1) - 1); ?>
          <?= $others > 0
              ? $e(sprintf('%d other %s at %s %s their own availability and pricing.',
                  $others, $others === 1 ? 'unit' : 'units', $property['name'],
                  $others === 1 ? 'has' : 'have'))
              : 'Browse every furnished rental we manage in Pensacola.' ?>
        </p>
      </div>
      <a class="btn btn-primary px-4 py-2" href="<?= $e($property['url']) ?>">See all units</a>
    </div>
  </section>

  <?php include __DIR__ . '/components/cta-section.php'; ?>

</main>

<?php include __DIR__ . '/components/photo-viewer.php'; ?>
<?php include __DIR__ . '/components/video-modal.php'; ?>
<?php endif; ?>

<?php
// Publish this page's tools to a browser AI agent. Stamped with the unit on
// screen so "this unit" resolves without the agent guessing.
$webmcpUnitId     = $unit['id'] ?? null;
$webmcpPropertyId = $unit['propertyId'] ?? null;
include __DIR__ . '/components/webmcp.php';
?>
<?php include __DIR__ . '/components/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= assetv('assets/scripts/navigation.js') ?>"></script>
<?php if ($unit): ?>
<script src="<?= assetv('assets/scripts/video-modal.js') ?>"></script>
<script src="<?= assetv('assets/scripts/unit-gallery.js') ?>"></script>
<?php endif; ?>
</body>
</html>
