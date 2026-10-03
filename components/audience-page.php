<?php
// Shared markup for the intent landing pages. Set $audienceKey (a key of
// audiencePages()) and include this file; see lib/audience-pages.php for why.
//
// Server-rendered end to end, like monthly-rentals-pensacola.php: the answer,
// the distance table and the prices must be in the HTML a crawler receives.

require_once __DIR__ . '/../lib/audience-pages.php';
require_once __DIR__ . '/../lib/seo-content.php';   // unitLinkLabel()
require_once __DIR__ . '/../lib/jsonld.php';
require_once __DIR__ . '/../lib/assets.php';

$page    = audiencePages()[$audienceKey];
$catalog = rentalCatalog();
$table   = audienceDistanceTable($page['landmarks'], $catalog['properties']);

// Units in the same order as the distance table, so the closest homes come first.
$units = [];
foreach ($table['rows'] as $row) {
    foreach ($row['property']['units'] as $u) $units[] = $u;
}

$pageTitle       = $page['title'];
$pageDescription = $page['description'];
$canonicalUrl    = SITE_BASE_URL . '/' . $page['path'];
$ogImage         = DEFAULT_SHARE_IMAGE;
$faqs            = $page['faqs'];
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($pageTitle) ?></title>
    <meta name="description" content="<?= $e($pageDescription) ?>">
    <link rel="canonical" href="<?= $e($canonicalUrl) ?>">
    <?php include __DIR__ . '/favicon.php'; ?>
    <?php include __DIR__ . '/origin-trial.php'; ?>
    <?php include __DIR__ . '/api-discovery.php'; ?>

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Mi Casa Rentals">
    <meta property="og:title" content="<?= $e($pageTitle) ?>">
    <meta property="og:description" content="<?= $e($pageDescription) ?>">
    <meta property="og:url" content="<?= $e($canonicalUrl) ?>">
    <meta property="og:image" content="<?= $e($ogImage) ?>">
    <meta name="twitter:card" content="summary_large_image">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= assetv('assets/styles/custom.css') ?>">
    <link rel="stylesheet" href="<?= assetv('assets/styles/unit-card.css') ?>">
<?php
renderJsonLd(['@context' => 'https://schema.org', '@graph' => [jsonLdOrganization()]]);
renderJsonLd([
    '@context' => 'https://schema.org',
    '@type'    => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => SITE_BASE_URL . '/'],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $page['breadcrumb'], 'item' => $canonicalUrl],
    ],
]);
renderJsonLd([
    '@context'   => 'https://schema.org',
    '@type'      => 'FAQPage',
    'mainEntity' => array_values(array_map(fn($q, $a) => faqQuestion($q, $a),
        array_keys($faqs), array_values($faqs))),
]);
include __DIR__ . '/analytics.php';
?>
</head>
<body>
<?php
require_once __DIR__ . '/phone-link.php';
require_once __DIR__ . '/email-link.php';
include __DIR__ . '/header.php';
?>

<main>
    <section class="py-5" style="background:var(--bg-sand);border-bottom:1px solid var(--border-warm);">
        <div class="container">
            <nav aria-label="Breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Furnished rentals Pensacola</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $e($page['breadcrumb']) ?></li>
                </ol>
            </nav>
            <div class="row">
                <div class="col-lg-8">
                    <h1 class="mb-3"><?= $e($page['h1']) ?></h1>
                    <p class="lead mb-3"><?= $e($page['answer']) ?></p>
                    <p class="mb-4"><?= $e(leaseTermsStatement()) ?></p>
                    <div class="d-flex flex-wrap gap-3">
                        <?php include_phone_link(['class' => 'btn btn-primary btn-lg']); ?>
                        <?php include_email_link(['class' => 'btn btn-outline-primary btn-lg']); ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Distance table: the fact a directory listing cannot give. -->
    <section class="py-5">
        <div class="container">
            <h2 class="mb-2"><?= $e($page['distanceHeading']) ?></h2>
            <p class="text-muted small mb-3">Straight-line distance in miles; driving distance is longer.</p>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th scope="col">Property</th>
                            <?php foreach ($table['landmarks'] as $l): ?>
                                <th scope="col" class="text-end"><?= $e($l['name']) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($table['rows'] as $row): $p = $row['property']; ?>
                            <tr>
                                <th scope="row"><a href="<?= $e($p['url']) ?>"><?= $e($p['shortName']) ?></a>
                                    <span class="d-block small text-muted fw-normal"><?= $e($p['address']['street'] ?? '') ?></span></th>
                                <?php foreach ($table['landmarks'] as $l): ?>
                                    <td class="text-end"><?= number_format($row['miles'][$l['id']], 1) ?> mi</td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- Units, closest property first. -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="mb-4">Furnished rentals available</h2>
            <div class="row g-4">
                <?php foreach ($units as $u):
                    $img   = $u['media']['images'][0] ?? null;
                    $rent  = (int) $u['rent']['amount'];
                    $extra = $u['utilityBundle']['includedInRent'] ? 0 : (int) $u['utilityBundle']['price'];
                    $baths = rtrim(rtrim(number_format((float) $u['bathrooms'], 1), '0'), '.'); ?>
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

    <?php $moveInReadyBg = 'section--white';
          $moveInReadyHeading = 'What comes with every rental';
          include __DIR__ . '/move-in-ready.php'; ?>

    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <h2 class="mb-4">Questions</h2>
                    <?php foreach ($faqs as $q => $a): ?>
                        <h3 class="h6 fw-bold mb-1"><?= $e($q) ?></h3>
                        <p class="mb-4"><?= $e($a) ?></p>
                    <?php endforeach; ?>
                    <p class="mb-0">
                        See every unit and price on
                        <a href="monthly-rentals-pensacola.php">monthly rentals in Pensacola</a>, or
                        <a href="corporate-housing.php">corporate housing</a> for team placements.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <?php include __DIR__ . '/cta-section.php'; ?>
</main>

<?php include __DIR__ . '/webmcp.php'; ?>
<?php include __DIR__ . '/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
