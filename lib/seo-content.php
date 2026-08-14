<?php
// Server-rendered, crawlable HTML for the content that is otherwise injected by
// JavaScript. Rendered into the same containers the client renderers target, so
// AI/search bots (which usually do not run JS) see real, factual content — while
// interactive visitors get the JS-enhanced version that replaces it on load.

require_once __DIR__ . '/property-store.php';
require_once __DIR__ . '/rental-model.php';   // utilityBilling()

function seo_e(?string $s): string {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

// ─── Descriptive link text ───────────────────────────────────────────────────
//
// "View unit details" tells a reader nothing they did not already know and
// tells a search engine nothing at all — every one of the twelve units had the
// identical anchor. These build the anchor from the unit itself, so the link
// says what is on the other end of it.
//
// Deliberately NOT stuffed: one natural phrase per link. "View 1-bedroom
// furnished apartment in Pensacola FL monthly rental" is the version that reads
// as spam to a person and gets discounted by the engine anyway.
//
// Mirrored by unitLinkLabel() in assets/scripts/components/unit-card.js, so the
// server-rendered anchor and the JavaScript-rendered one never disagree —
// tests/unit-card-test.php enforces that.

// "1-bedroom furnished apartment" / "3-bedroom furnished home".
// Matches unit.php's own title convention: one bedroom is an apartment, more
// than one is a home.
function unitDescriptor(array $unit): string {
    $beds = (int) ($unit['bedrooms'] ?? 0);
    $kind = $beds === 1 ? 'apartment' : 'home';
    return $beds > 0 ? "{$beds}-bedroom furnished {$kind}" : 'furnished rental';
}

// The anchor for a link to one unit's page.
function unitLinkLabel(array $unit): string {
    return 'View ' . unitDescriptor($unit);
}

// The anchor for a link to a whole property, naming what it contains rather
// than repeating the marketing name — which is already the heading above it.
function propertyLinkLabel(array $property): string {
    $units = $property['units'] ?? [];
    $beds  = array_values(array_unique(array_filter(
        array_map(fn($u) => (int) ($u['bedrooms'] ?? 0), $units)
    )));
    sort($beds);

    if (!$beds) return 'See this Pensacola rental';

    $kind = (count($beds) === 1 && $beds[0] === 1) ? 'apartments' : 'homes';
    $list = count($beds) === 1
        ? "{$beds[0]}-bedroom"
        : implode(' & ', array_map(fn($b) => "{$b}-bedroom", $beds));

    return "See all {$list} furnished {$kind}";
}

// Full property detail (name, address, description, features, per-unit pricing &
// live availability, contact). Mirrors the facts in property-detail.js.
function renderPropertyContentSSR(array $property): string {
    $addr    = $property['address'] ?? [];
    $units   = $property['units'] ?? [];
    $contact = getPropertyStore()['contact'] ?? [];
    $maxBeds  = $units ? max(array_map(fn($u) => $u['bedrooms'] ?? 0, $units)) : 0;
    $maxBaths = $units ? max(array_map(fn($u) => $u['bathrooms'] ?? 0, $units)) : 0;
    $maxSleep = $units ? max(array_map(fn($u) => $u['sleeps'] ?? 0, $units)) : 0;

    ob_start(); ?>
    <section class="container py-5">
        <h1 class="mb-2"><?= seo_e($property['name']) ?></h1>
        <?php if (!empty($addr['display'])): ?>
            <p class="text-muted mb-3"><?= seo_e($addr['display']) ?><?= !empty($property['squareFootage']) ? ' · ' . seo_e($property['squareFootage']) . ' sq ft' : '' ?></p>
        <?php endif; ?>

        <p class="lead"><?= seo_e($property['fullDescription'] ?? $property['description'] ?? '') ?></p>

        <ul class="list-unstyled row row-cols-1 row-cols-md-2 g-2 mt-3">
            <?php if ($maxBeds): ?><li class="col">🛏️ Up to <?= (int) $maxBeds ?> <?= $maxBeds === 1 ? 'bedroom' : 'bedrooms' ?></li><?php endif; ?>
            <?php if ($maxBaths): ?><li class="col">🚿 Up to <?= (int) $maxBaths ?> <?= $maxBaths === 1 ? 'bathroom' : 'bathrooms' ?></li><?php endif; ?>
            <?php if ($maxSleep): ?><li class="col">👥 Sleeps up to <?= (int) $maxSleep ?></li><?php endif; ?>
            <?php if (!empty($property['parking'])): ?><li class="col">🅿️ <?= seo_e($property['parking']) ?></li><?php endif; ?>
            <?php if (!empty($property['petPolicy'])): ?><li class="col">🐕 <?= seo_e($property['petPolicy']) ?></li><?php endif; ?>
            <?php if ($billing = utilityBilling($property['utilityBundle'] ?? null)): ?>
                <li class="col"><?= $billing['included'] ? '✅' : '💡' ?> <?= seo_e($billing['full']) ?></li>
            <?php endif; ?>
        </ul>

        <?php if (!empty($property['amenities'])): ?>
            <h2 class="h5 mt-4">Amenities</h2>
            <p><?= seo_e(implode(' · ', $property['amenities'])) ?></p>
        <?php endif; ?>

        <?php if ($units): ?>
            <h2 class="h5 mt-4">Available units</h2>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>Unit</th><th>Bed / Bath</th><th>Rent</th><th>Availability</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($units as $u): ?>
                            <tr>
                                <td><?= seo_e($u['name'] ?? 'Unit') ?></td>
                                <td><?= (int) ($u['bedrooms'] ?? 0) ?> bed / <?= (int) ($u['bathrooms'] ?? 0) ?> bath<?= !empty($u['sleeps']) ? ' · sleeps ' . (int) $u['sleeps'] : '' ?></td>
                                <td>$<?= number_format((int) ($u['rent'] ?? 0)) ?>/month</td>
                                <td><?= seo_e(unitAvailabilityLabel($u)) ?></td>
                                <td>
                                    <?php // Same destination as the card CTA, so the unit pages are
                                          // crawlable and reachable without JavaScript. ?>
                                    <a href="unit.php?unit=<?= seo_e(rawurlencode($u['id'])) ?>"><?= seo_e(unitLinkLabel($u)) ?></a>
                                    <?php if (!empty($u['airbnb'])): ?> · <a href="<?= seo_e($u['airbnb']) ?>" rel="nofollow">View on Airbnb</a><?php endif; ?>
                                    <?php if (!empty($u['bookingUrl'])): ?> · <a href="<?= seo_e($u['bookingUrl']) ?>" rel="nofollow">Apply now</a><?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if (!empty($contact['phone']) || !empty($contact['email'])): ?>
            <p class="mt-3">
                Contact Mi Casa Rentals:
                <?php if (!empty($contact['phone'])): ?><a href="tel:<?= seo_e(preg_replace('/[^0-9+]/', '', $contact['phone'])) ?>"><?= seo_e($contact['phone']) ?></a><?php endif; ?>
                <?php if (!empty($contact['email'])): ?> · <a href="mailto:<?= seo_e($contact['email']) ?>"><?= seo_e($contact['email']) ?></a><?php endif; ?>
            </p>
        <?php endif; ?>
    </section>
    <?php
    return ob_get_clean();
}

// Directory list of every property for the home page (into #properties-container).
function renderPropertyDirectorySSR(): string {
    ob_start(); ?>
    <div class="col-12">
        <ul class="list-unstyled">
            <?php foreach (getPropertyStore()['properties'] as $p):
                $url = !empty($p['pageUrl'])
                    ? $p['pageUrl']
                    : 'listing.php?slug=' . rawurlencode($p['slug'] ?? $p['id']);
                $count = count($p['units'] ?? []);
                $from  = $p['units'] ? min(array_map(fn($u) => $u['rent'] ?? PHP_INT_MAX, $p['units'])) : 0;
            ?>
                <li class="mb-3">
                    <a href="<?= seo_e($url) ?>"><strong><?= seo_e($p['name']) ?></strong></a>
                    — <?= seo_e($p['address']['display'] ?? '') ?>
                    <?= $count ? ' · ' . $count . ' ' . ($count === 1 ? 'unit' : 'units') : '' ?>
                    <?= $from && $from !== PHP_INT_MAX ? ' · from $' . number_format($from) . '/month' : '' ?>
                    <?php // A second, descriptive anchor to the same page. The bold one above
                          // carries the brand name, which is what a returning visitor scans
                          // for; this one says what the page actually contains, which is what
                          // a crawler and a first-time visitor need. ?>
                    <br><a class="small" href="<?= seo_e($url) ?>"><?= seo_e(propertyLinkLabel($p)) ?> in Pensacola</a>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="mt-3 mb-0">
            <a href="monthly-rentals-pensacola.php">Browse all monthly rentals in Pensacola</a>
            — live pricing and availability for every furnished apartment and home.
        </p>
    </div>
    <?php
    return ob_get_clean();
}
