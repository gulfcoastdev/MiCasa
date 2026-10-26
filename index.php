<?php
require_once __DIR__ . '/lib/jsonld.php';
require_once __DIR__ . '/lib/seo-content.php';
require_once __DIR__ . '/lib/assets.php';
require_once __DIR__ . '/lib/rental-model.php';   // featured cards render from the view model

// Title leads with the two phrases people actually search — "furnished rentals
// Pensacola" and "furnished apartments Pensacola" — and stays under ~60
// characters so it is not truncated in results (the old title ran 74). The
// brand goes last: it is the part a searcher already knows if they typed it,
// and the part they do not need if they did not.
$pageTitle = 'Furnished Rentals & Apartments Pensacola FL | Mi Casa';

// Under ~155 characters so it is not truncated. Carries the phrase plus the
// three things that decide a click: utilities, the military discount, and that
// it is genuinely move-in ready rather than merely furnished.
$pageDescription = 'Furnished apartments in Pensacola FL for monthly and corporate stays. Utilities available, military discount, fully stocked — arrive with a suitcase.';
$ogImage = DEFAULT_SHARE_IMAGE;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($pageDescription); ?>">
    <link rel="canonical" href="https://www.micasa.rentals/">
    <?php include __DIR__ . '/components/favicon.php'; ?>
<?php include __DIR__ . '/components/origin-trial.php'; ?>
    <?php include __DIR__ . '/components/api-discovery.php'; ?>

    <!-- Open Graph / Twitter (link previews in AI chats & social) -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Mi Casa Rentals">
    <meta property="og:title" content="<?php echo htmlspecialchars($pageTitle); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($pageDescription); ?>">
    <meta property="og:url" content="https://www.micasa.rentals/">
    <meta property="og:image" content="<?php echo htmlspecialchars($ogImage); ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($pageTitle); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($pageDescription); ?>">
    <meta name="twitter:image" content="<?php echo htmlspecialchars($ogImage); ?>">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo assetv('assets/styles/custom.css'); ?>">
    <link rel="stylesheet" href="<?php echo assetv('assets/styles/unit-card.css'); ?>">

    <!-- Structured data (server-rendered so no-JS AI crawlers see it) -->
    <?php
    renderJsonLd(['@context' => 'https://schema.org', '@graph' => [jsonLdOrganization()]]);
    renderJsonLd(jsonLdPropertyList());
    // The inventory is passed in, not fetched inside — see jsonLdSiteFAQ().
    renderJsonLd(jsonLdSiteFAQ(moveInReadySpec()));
    ?>

    <?php include 'components/analytics.php'; ?>
</head>
<body>
    <?php
    require_once 'components/phone-link.php';
    require_once 'components/email-link.php';
    include 'components/header.php';
    ?>

    <main>
        <div class="search-card" id="search-bar"><div class="container d-flex flex-wrap align-items-center gap-3">
                    <span class="search-card__label">Browse prices &amp; availability</span>
                    <div class="d-flex flex-wrap gap-2">
                        <button class="filter-btn active" data-bedrooms="all">All</button>
                        <button class="filter-btn" data-bedrooms="1">1 Bed</button>
                        <button class="filter-btn" data-bedrooms="2">2 Bed</button>
                        <button class="filter-btn" data-bedrooms="3">3 Bed</button>
                    </div>
                    <label class="search-card__date ms-md-auto">
                        Move-in
                        <input type="date" id="availability-date">
                    </label>
                    <button id="clear-date" class="search-card__clear">Clear</button>
                    <p class="search-card__note">Please check availability and book using one of the links. If you have questions, message us with the property, move-in date and length of stay. Due to call volume, we respond to text messages the fastest. Thank you!
                        <?php include_phone_link(['class' => 'search-card__phone', 'text' => 'Text (850) 912-9225']); ?></p>
                </div></div>

        <!-- Hero: headline, filters and the listings themselves, on one teal band -->
        <section id="top" class="hero">
            <div class="container">
                <div class="hero__intro">
                    <span class="eyebrow eyebrow--dark">Monthly &amp; corporate rentals · Move-in ready</span>
                    <h1>Furnished Apartments in Pensacola, FL</h1>
                    <p>Monthly and corporate rentals, fully stocked and move-in ready &mdash; <a href="monthly-rentals-pensacola.php">browse all monthly rentals in Pensacola</a></p>
                    <span class="hero__pill"><span class="dot"></span>Proud to serve those who served — special discounts for Military &amp; Veterans</span>
                </div>

                <p id="filter-results" class="hero__results"></p>

                <div id="featured" class="hero__block">
                    <div class="block-head">
                        <h2>Featured Listings</h2>
                        <span>Our top picks for you</span>
                    </div>
                    <div id="featured-container" class="row g-3">
                        <?php foreach (rentalUnits() as $u): ?>
                            <?php if (!$u['featured']) continue; ?>
                            <?php $unit = rentalUnitDetail($u['id']); include 'components/featured-card.php'; ?>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div id="properties" class="hero__block">
                    <div class="block-head">
                        <h2>Property Details, Amenities &amp; Availability</h2>
                    </div>
                    <?php include 'components/lease-terms.php'; ?>

                    <?php // One copy of these, server-rendered. The filter controls above
                          // only toggle visibility on them — they are never re-rendered,
                          // so what a crawler reads is what a visitor sees. ?>
                    <div id="properties-container" class="d-flex flex-column gap-4">
                        <?php foreach (rentalCatalog()['properties'] as $property): ?>
                            <?php include 'components/building-card.php'; ?>
                        <?php endforeach; ?>
                    </div>

                    <p id="filter-empty" class="panel text-center py-5" hidden>
                        No rentals match your search right now. Contact us &mdash; new openings come up often.
                    </p>
                </div>
            </div>
        </section>

        <!-- What's actually in the unit. "Furnished" is a claim every competitor
             makes; the itemized inventory is the one that separates us. -->
        <?php
        $moveInReadyNote = 'Ideal for <a href="corporate-housing.php">corporate housing and relocation in Pensacola</a>, travel nurses and medical professionals, military personnel, contractors, and extended stays.';
        include 'components/move-in-ready.php';
        ?>

        <!-- Corporate housing — the highest-value enquiry we take. -->
        <section id="corporate" class="section section--dark">
            <div class="container">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-5">
                        <span class="eyebrow eyebrow--light">For companies &amp; agencies</span>
                        <h2 class="section-title">Corporate housing &amp; relocation</h2>
                    </div>
                    <div class="col-lg-7">
                        <p>Placing a transferring employee, a travel nurse on a 13-week contract, a project crew, or a family displaced by a claim? We house all of them — with monthly rates, flexible terms, and units stocked well enough that an assignee arrives with a suitcase and needs nothing else.</p>
                        <p>Booking at volume? Our live pricing and availability are published as a free public API, so you can pull them straight into your own systems.</p>
                        <div class="d-flex flex-wrap gap-2 mt-3">
                            <a href="corporate-housing.php" class="btn btn-accent">Corporate housing</a>
                            <a href="api.php" class="btn btn-ghost-light">Our public API</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="map" class="section section--sand">
            <div class="container">
                <div class="section-head text-center">
                    <span class="eyebrow">Property Locations</span>
                    <h2 class="section-title">Every property, plus the hospitals, campuses, and bases nearby.</h2>
                </div>
                <?php include 'components/map.php'; ?>
            </div>
        </section>

        <?php include 'components/marketing.php'; ?>
    </main>

    <?php include 'components/video-modal.php'; ?>
    <?php
include __DIR__ . '/components/webmcp.php';
?>
<?php $hideCtaBar = true; // the sticky filter bar is this page's CTA ?>
<?php include 'components/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo assetv('assets/scripts/navigation.js'); ?>"></script>
    <script src="<?php echo assetv('assets/scripts/video-modal.js'); ?>"></script>
    <script src="<?php echo assetv('assets/scripts/testimonials.js'); ?>"></script>
    <script src="<?php echo assetv('assets/scripts/utils/formatters.js'); ?>"></script>
    <script src="<?php echo assetv('assets/scripts/components/unit-card.js'); ?>"></script>
    <script src="<?php echo assetv('assets/scripts/pages/main-page.js'); ?>"></script>
</body>
</html>
