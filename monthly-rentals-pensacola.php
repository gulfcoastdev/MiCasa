<?php
// Monthly rentals landing page — /monthly-rentals-pensacola
//
// The home page sells the company; this page answers one specific search:
// "monthly rentals Pensacola". Someone typing that has already decided on the
// city and the term length and wants to know what is open and what it costs.
// So the page leads with live pricing and availability rather than with copy.
//
// Everything here is SERVER-RENDERED from lib/rental-model.php. That is the
// point: a page built to rank cannot put its prices behind JavaScript, because
// the crawler that decides whether to rank it does not run any.
//
// Units are grouped by bedroom count rather than by building. "1-bedroom
// furnished apartments in Pensacola" is how people search; "Rebecca Street" is
// not, and the property pages already cover that axis.

require_once __DIR__ . '/lib/rental-model.php';
require_once __DIR__ . '/lib/seo-content.php';   // unitDescriptor(), propertyLinkLabel()
require_once __DIR__ . '/lib/jsonld.php';
require_once __DIR__ . '/lib/assets.php';
require_once __DIR__ . '/lib/api.php';           // apiPriceRange()

$catalog = rentalCatalog();
$units   = rentalUnits();
$range   = apiPriceRange($units);
$contact = $catalog['contact'] ?? [];

$availableNow = count(array_filter($units, fn($u) => $u['availability']['availableNow']));

// Grouped by bedroom count, cheapest first inside each group.
$byBedrooms = [];
foreach ($units as $u) $byBedrooms[(int) $u['bedrooms']][] = $u;
ksort($byBedrooms);
foreach ($byBedrooms as &$group) {
    usort($group, fn($a, $b) => ($a['rent']['amount'] ?? 0) <=> ($b['rent']['amount'] ?? 0));
}
unset($group);

$pageTitle = 'Monthly Rentals Pensacola | Furnished Apartments | Mi Casa';
$pageDescription = sprintf(
    'Monthly furnished rentals in Pensacola FL from $%s/month. %d apartments and homes with live availability, utilities options and a military discount — move in with a suitcase.',
    number_format((int) $range['allIn']['min']), count($units)
);
if (mb_strlen($pageDescription) > 158) {
    $pageDescription = rtrim(mb_substr($pageDescription, 0, 155), ' ,.—-') . '…';
}

$canonicalUrl = SITE_BASE_URL . '/monthly-rentals-pensacola.php';
$ogImage      = SITE_BASE_URL . '/assets/slider/image1.jpeg';
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$faqs = [
    'How short a stay can you book?' =>
        'There is no six-month minimum. The rates listed here are priced for stays of six months or longer, but shorter furnished stays are available and are usually booked through our direct booking site or Airbnb. Send us your dates and we will quote them.',
    'How much are monthly rentals in Pensacola?' => $range['statement'],
    'Are utilities included in the monthly rent?' =>
        'It depends on the property. Rebecca Street includes power, water, trash, sanitation and internet in the rent. The other properties offer the same bundle for a stated monthly figure on top — every listing on this page shows both numbers, so the all-in cost is never a surprise.',
    'Do the monthly rentals come furnished?' =>
        'Yes, and stocked as well as furnished. The kitchen has plates, glasses, cutlery, pots and pans; the beds are made up with linens and bath towels; and there is a starter pack of toiletries and household supplies. You can arrive with a suitcase.',
    'Can I see live availability?' =>
        'Yes. Every date on this page comes from our live booking calendar, and the same data is published as a free public API at /api.php if you want to query it directly.',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($pageTitle) ?></title>
    <meta name="description" content="<?= $e($pageDescription) ?>">
    <link rel="canonical" href="<?= $e($canonicalUrl) ?>">
    <?php include __DIR__ . '/components/favicon.php'; ?>
<?php include __DIR__ . '/components/origin-trial.php'; ?>
    <?php include __DIR__ . '/components/api-discovery.php'; ?>

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Mi Casa Rentals">
    <meta property="og:title" content="<?= $e($pageTitle) ?>">
    <meta property="og:description" content="<?= $e($pageDescription) ?>">
    <meta property="og:url" content="<?= $e($canonicalUrl) ?>">
    <meta property="og:image" content="<?= $e($ogImage) ?>">
    <meta name="twitter:card" content="summary_large_image">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= assetv('assets/styles/custom.css') ?>">

<?php
renderJsonLd(['@context' => 'https://schema.org', '@graph' => [jsonLdOrganization()]]);

// An ItemList of the actual units, with prices. This is what lets a search
// engine show "12 monthly rentals from $1,550" rather than guessing from prose.
renderJsonLd([
    '@context'        => 'https://schema.org',
    '@type'           => 'ItemList',
    '@id'             => $canonicalUrl . '#listings',
    'name'            => 'Monthly furnished rentals in Pensacola, Florida',
    'numberOfItems'   => count($units),
    'itemListElement' => array_values(array_map(function ($u, $i) {
        return [
            '@type'    => 'ListItem',
            'position' => $i + 1,
            'item'     => array_filter([
                '@type'            => 'Apartment',
                'name'             => $u['propertyName'] . ' — ' . $u['shortName'],
                'url'              => $u['url'],
                'numberOfBedrooms' => $u['bedrooms'],
                'numberOfBathroomsTotal' => $u['bathrooms'],
                'image'            => $u['media']['images'][0]['src'] ?? null,
                'offers'           => [
                    '@type'         => 'Offer',
                    'price'         => $u['rent']['amount'],
                    'priceCurrency' => $u['rent']['currency'],
                    'businessFunction' => 'http://purl.org/goodrelations/v1#LeaseOut',
                    'availability'  => $u['availability']['availableDate']
                        ? 'https://schema.org/InStock'
                        : 'https://schema.org/LimitedAvailability',
                ],
            ]),
        ];
    }, $units, array_keys($units))),
]);

renderJsonLd([
    '@context' => 'https://schema.org',
    '@type'    => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => SITE_BASE_URL . '/'],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Monthly rentals in Pensacola', 'item' => $canonicalUrl],
    ],
]);

renderJsonLd([
    '@context'   => 'https://schema.org',
    '@type'      => 'FAQPage',
    'mainEntity' => array_values(array_map(fn($q, $a) => faqQuestion($q, $a),
        array_keys($faqs), array_values($faqs))),
]);

include __DIR__ . '/components/analytics.php';
?>
</head>
<body>
<?php
require_once __DIR__ . '/components/phone-link.php';
require_once __DIR__ . '/components/email-link.php';
include __DIR__ . '/components/header.php';
?>

<main>
    <!-- ── Hero ────────────────────────────────────────────────────── -->
    <section class="py-5" style="background:var(--bg-sand);border-bottom:1px solid var(--border-warm);">
        <div class="container">
            <nav aria-label="Breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Furnished apartments Pensacola</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Monthly rentals</li>
                </ol>
            </nav>

            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <h1 class="mb-3">Monthly Furnished Rentals in Pensacola</h1>
                    <p class="lead mb-3">
                        Every monthly rental we manage, with live pricing and real availability
                        dates &mdash; <?= count($units) ?> furnished apartments and homes across
                        <?= count($catalog['properties']) ?> Pensacola properties. The rates shown are
                        priced for stays of six months or longer; shorter stays are available and
                        quoted separately.
                    </p>
                    <p class="mb-4">
                        All of them are stocked, not just furnished: cookware, dishware, linens,
                        towels and a starter pack of toiletries, so you arrive with a suitcase and
                        nothing else. Military and veteran discounts available.
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <?php include_phone_link(['class' => 'btn btn-primary btn-lg']); ?>
                        <?php include_email_link(['class' => 'btn btn-outline-primary btn-lg']); ?>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card">
                        <div class="card-body">
                            <h2 class="h6 text-uppercase text-muted mb-3" style="letter-spacing:.06em;">
                                Monthly rentals at a glance
                            </h2>
                            <dl class="row mb-0 small">
                                <dt class="col-7 fw-normal text-muted">Advertised rent</dt>
                                <dd class="col-5 text-end fw-bold mb-2">
                                    $<?= number_format((int) $range['rent']['min']) ?>&ndash;$<?= number_format((int) $range['rent']['max']) ?>
                                </dd>
                                <?php if ($range['utilitiesExcludedFromSomeRents']): ?>
                                <dt class="col-7 fw-normal text-muted">All-in with utilities</dt>
                                <dd class="col-5 text-end fw-bold mb-2" style="color:var(--primary-color);">
                                    $<?= number_format((int) $range['allIn']['min']) ?>&ndash;$<?= number_format((int) $range['allIn']['max']) ?>
                                </dd>
                                <?php endif; ?>
                                <dt class="col-7 fw-normal text-muted">Rentals listed</dt>
                                <dd class="col-5 text-end fw-bold mb-2"><?= count($units) ?></dd>
                                <dt class="col-7 fw-normal text-muted">Available now</dt>
                                <dd class="col-5 text-end fw-bold mb-2"><?= $availableNow ?></dd>
                                <?php // See the note in corporate-housing.php: six months is a
                                      // pricing basis, not a minimum we enforce. ?>
                                <dt class="col-7 fw-normal text-muted">Rates priced for</dt>
                                <dd class="col-5 text-end fw-bold mb-0">6+ month stays</dd>
                            </dl>
                        </div>
                    </div>
                    <p class="small text-muted mt-2 mb-0"><?= $e($range['statement']) ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Listings, grouped by bedroom count ──────────────────────── -->
    <?php $bg = false; foreach ($byBedrooms as $beds => $group):
        $bg = !$bg;
        $kind    = $beds === 1 ? 'Apartments' : 'Homes';
        $anchor  = $beds . '-bedroom';
        $lowRent = min(array_map(fn($u) => (int) $u['rent']['amount'], $group)); ?>
    <section class="py-5<?= $bg ? '' : ' bg-light' ?>" id="<?= $e($anchor) ?>">
        <div class="container">
            <h2 class="mb-2"><?= (int) $beds ?>-Bedroom Furnished <?= $kind ?> in Pensacola</h2>
            <p class="text-muted mb-4">
                <?= count($group) ?> monthly <?= count($group) === 1 ? 'rental' : 'rentals' ?>
                from $<?= number_format($lowRent) ?>/month.
            </p>

            <div class="row g-4">
                <?php foreach ($group as $u):
                    $img      = $u['media']['images'][0] ?? null;
                    $included = (bool) $u['utilityBundle']['includedInRent'];
                    $extra    = $included ? 0 : (int) $u['utilityBundle']['price'];
                    $rent     = (int) $u['rent']['amount'];
                    $baths    = rtrim(rtrim(number_format((float) $u['bathrooms'], 1), '0'), '.'); ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 unit-card">
                            <?php if ($img): ?>
                                <a href="<?= $e($u['url']) ?>" tabindex="-1" class="unit-card__photo">
                                    <img src="<?= $e($img['path']) ?>" alt="<?= $e($img['alt']) ?>"
                                         class="card-img-top" style="height:180px;object-fit:cover;"
                                         loading="lazy" decoding="async">
                                </a>
                            <?php endif; ?>
                            <div class="card-body d-flex flex-column">
                                <h3 class="h6 card-title mb-1"><?= $e($u['shortName']) ?></h3>
                                <p class="small text-muted mb-2"><?= $e($u['propertyName']) ?></p>
                                <p class="small mb-2">
                                    <?= (int) $u['bedrooms'] ?> bed / <?= $e($baths) ?> bath
                                    <?php if ($u['sleeps']): ?> &middot; sleeps <?= (int) $u['sleeps'] ?><?php endif; ?>
                                </p>
                                <p class="mb-1">
                                    <span class="fs-5 fw-bold" style="color:var(--primary-color);">$<?= number_format($rent) ?></span>
                                    <span class="text-muted small">/month</span>
                                </p>
                                <?php if ($extra): ?>
                                    <p class="unit-allin mb-2">
                                        <strong>$<?= number_format($rent + $extra) ?>/mo</strong> with utilities
                                        <span class="unit-allin__math">(+$<?= number_format($extra) ?>)</span>
                                    </p>
                                <?php else: ?>
                                    <p class="unit-allin mb-2"><strong>Utilities included</strong> in the rent</p>
                                <?php endif; ?>
                                <p class="small mb-3"><?= $e($u['availability']['label']) ?></p>

                                <?php // Descriptive anchor, not "view details" — see unitLinkLabel(). ?>
                                <a class="btn btn-outline-primary btn-sm mt-auto" href="<?= $e($u['url']) ?>">
                                    <?= $e(unitLinkLabel($u)) ?> &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endforeach; ?>

    <!-- ── Properties, with descriptive links ──────────────────────── -->
    <section class="py-5">
        <div class="container">
            <h2 class="mb-4">Monthly Rentals by Pensacola Neighbourhood</h2>
            <div class="row g-4">
                <?php foreach ($catalog['properties'] as $p):
                    $near   = $p['nearby'][0] ?? null;
                    $rents  = array_filter(array_column(array_column($p['units'], 'rent'), 'amount'), 'is_numeric');
                    $billing = utilityBilling($p['utilityBundle']); ?>
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-body">
                                <h3 class="h6 card-title mb-1"><?= $e($p['name']) ?></h3>
                                <p class="small text-muted mb-2"><?= $e($p['address']['display'] ?? '') ?></p>
                                <p class="small mb-2">
                                    <?= (int) $p['unitCount'] ?> monthly
                                    <?= $p['unitCount'] === 1 ? 'rental' : 'rentals' ?>
                                    <?php if ($rents): ?> from $<?= number_format((int) min($rents)) ?>/month<?php endif; ?>
                                    <?php if ($near): ?> &middot; <?= $e($near['distanceLabel']) ?> from <?= $e($near['name']) ?><?php endif; ?>
                                </p>
                                <?php if ($billing): ?>
                                    <p class="small text-muted mb-3"><?= $e($billing['short']) ?></p>
                                <?php endif; ?>
                                <a href="<?= $e($p['url']) ?>"><?= $e(propertyLinkLabel($p)) ?> &rarr;</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php $moveInReadyBg = 'section--white';
          $moveInReadyHeading = 'What comes with every monthly rental';
          include __DIR__ . '/components/move-in-ready.php'; ?>

    <!-- ── FAQ ─────────────────────────────────────────────────────── -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <h2 class="mb-4">Monthly Rentals in Pensacola &mdash; Questions</h2>
                    <?php foreach ($faqs as $q => $a): ?>
                        <h3 class="h6 fw-bold mb-1"><?= $e($q) ?></h3>
                        <p class="mb-4"><?= $e($a) ?></p>
                    <?php endforeach; ?>

                    <p class="mb-0">
                        Placing an employee or a contract nurse?
                        <a href="corporate-housing.php">See corporate housing in Pensacola</a>
                        for terms, team bookings and volume enquiries.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <?php include __DIR__ . '/components/api-note.php'; ?>
    <?php include __DIR__ . '/components/cta-section.php'; ?>
</main>

<?php
include __DIR__ . '/components/webmcp.php';
?>
<?php include __DIR__ . '/components/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
