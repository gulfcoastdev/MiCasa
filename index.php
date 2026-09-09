<?php
require_once __DIR__ . '/lib/jsonld.php';
require_once __DIR__ . '/lib/seo-content.php';
require_once __DIR__ . '/lib/assets.php';
require_once __DIR__ . '/lib/rental-model.php';   // featured cards render from the view model

// Title leads with the phrase people actually search — "furnished apartments
// Pensacola" — then the two intents that convert (monthly, corporate). The
// brand goes last: it is the part a searcher already knows if they typed it,
// and the part they do not need if they did not.
$pageTitle = 'Furnished Apartments Pensacola | Monthly & Corporate Rentals | Mi Casa';

// Under ~155 characters so it is not truncated. Carries the phrase plus the
// three things that decide a click: utilities, the military discount, and that
// it is genuinely move-in ready rather than merely furnished.
$pageDescription = 'Furnished apartments in Pensacola FL for monthly and corporate stays. Utilities available, military discount, fully stocked — arrive with a suitcase.';
$ogImage = 'https://www.micasa.rentals/assets/slider/image1.jpeg';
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

    <!-- Sticky Search / Filter Bar — stays visible so users can filter as they scroll -->
    <div class="search-bar-sticky" id="search-bar">
        <div class="container">
            <div class="search-bar-inner">
                <span class="search-bar-label">🔎 Find your rental</span>
                <div class="search-bar-pills">
                    <button class="btn filter-btn active" data-bedrooms="all">All</button>
                    <button class="btn filter-btn" data-bedrooms="1">1 Bed</button>
                    <button class="btn filter-btn" data-bedrooms="2">2 Bed</button>
                    <button class="btn filter-btn" data-bedrooms="3">3 Bed</button>
                </div>
                <div class="search-bar-date">
                    <label for="availability-date" class="search-bar-date-label">Move-in</label>
                    <input type="date" id="availability-date" class="form-control form-control-sm">
                    <button id="clear-date" class="btn btn-sm search-bar-clear">Clear</button>
                </div>
                <span id="filter-results" class="search-bar-results text-muted small"></span>
            </div>
        </div>
    </div>

    <main>
        <!-- Hero Section with Carousel -->
        <section class="hero-section with-image">
            <div id="heroCarousel" class="hero-carousel carousel slide" data-bs-ride="carousel" data-bs-interval="5000">
                <div class="carousel-inner" id="hero-carousel-inner">
                    <!-- Slides loaded by JavaScript -->
                </div>
            </div>
            <div class="hero-overlay"></div>
            <div class="container hero-content text-center py-5">
                <h1 class="display-4 fw-bold mb-3">Furnished Apartments in Pensacola, FL</h1>
                <p class="lead mb-4">Monthly and corporate rentals, fully stocked and move-in ready &mdash; <a href="monthly-rentals-pensacola.php" class="hero-inline-link">browse all monthly rentals in Pensacola</a></p>
                <div class="d-flex flex-wrap justify-content-center gap-3 mb-4">
                    <?php include_phone_link(['class' => 'btn btn-light btn-lg']); ?>
                    <?php include_email_link(['class' => 'btn btn-outline-light btn-lg']); ?>
                </div>
            </div>
        </section>

        <!-- Military Discount Banner -->
        <section class="military-banner">
            <div class="container">
                <span>🇺🇸 Proud to serve those who served! 🇺🇸 <strong>Special discounts for Military & Veterans</strong></span>
            </div>
        </section>

        <!-- Description Section -->
        <section class="py-5">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-10 text-center">
                        <h2 class="mb-4">Furnished Apartments in Pensacola, Stocked and Ready From Day One</h2>
                        <?php // The target phrase sits in the first sentence rather than being
                              // sprinkled through — one natural, early use is what reads well
                              // and what a search engine weighs; repetition past that reads as
                              // keyword stuffing to both. ?>
                        <p class="lead text-muted">Our furnished apartments in Pensacola are not just furnished &mdash; they are equipped. The kitchen already holds the plates, glasses, cutlery and cookware, the beds are made, the towels are folded, and there is soap by the sink. Arrive with a suitcase, cook dinner the same evening, and sleep in a made bed that night. Ideal for <a href="corporate-housing.php">corporate housing and relocation in Pensacola</a>, travel nurses and medical professionals, military personnel, contractors, and extended stays. We proudly offer military discounts as a thank-you to those who serve.</p>
                        <p class="text-muted mb-0">
                            Looking for a stay measured in months?
                            <a href="monthly-rentals-pensacola.php">Browse all monthly rentals in Pensacola</a>
                            &mdash; live pricing and availability for every unit.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Featured Units Section -->
        <section id="featured" class="py-5 bg-light">
            <div class="container">
                <h2 class="text-center mb-2">Featured Listings</h2>
                <p class="text-center text-muted mb-5">Our top picks for you</p>
                <div id="featured-container" class="row g-4">
                    <?php foreach (rentalUnits() as $u): ?>
                        <?php if (!$u['featured']) continue; ?>
                        <?php $unit = rentalUnitDetail($u['id']); include 'components/featured-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- What's actually in the unit. "Furnished" is a claim every competitor
             makes; the itemized inventory is the one that separates us, so it sits
             high on the page rather than buried in an amenities list. -->
        <?php include 'components/move-in-ready.php'; ?>

        <!-- Corporate housing — the highest-value enquiry we take, and the search
             term with the most intent behind it. Linked prominently rather than
             left to the nav. -->
        <section class="py-5 bg-light">
            <div class="container">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <h2 class="mb-3">Corporate housing &amp; relocation</h2>
                        <p class="lead text-muted mb-3">
                            Placing a transferring employee, a travel nurse on a 13-week contract, a
                            project crew, or a family displaced by a claim? We house all of them —
                            with monthly rates, flexible terms, and units stocked well enough that an
                            assignee arrives with a suitcase and needs nothing else.
                        </p>
                        <p class="text-muted mb-0">
                            Booking at volume? Our live pricing and availability are published as a
                            free public API, so you can pull them straight into your own systems.
                        </p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="corporate-housing.php" class="btn btn-primary btn-lg">Corporate housing</a>
                        <a href="api.php" class="btn btn-outline-primary mt-2 mt-lg-0 ms-lg-2">Our public API</a>
                    </div>
                </div>
            </div>
        </section>

        <?php include 'components/cta-section.php'; ?>

        <!-- Property Details Section -->
        <section id="properties" class="py-5 bg-light">

        <div class="container">
                            <!-- Lease Terms -->
                <div class="pricing-info mb-4">
                    <h5 class="mb-2">Lease Terms & Pricing</h5>
                    <p class="mb-0"><strong>Listed prices are for 6+ month leases.</strong> Shorter-term rentals are most often handled on platforms like Airbnb &mdash; please inquire for details.</p>
                </div>

                <h2 class="text-center mb-4">Property Details, Amenities & Availability</h2>

                <?php // One copy of these, server-rendered. The filter controls above
                      // only toggle visibility on them — they are never re-rendered,
                      // so what a crawler reads is what a visitor sees. ?>
                <div id="properties-container" class="row g-4">
                    <?php foreach (rentalCatalog()['properties'] as $property): ?>
                        <?php include 'components/building-card.php'; ?>
                    <?php endforeach; ?>
                </div>

                <p id="filter-empty" class="col-12 text-center text-muted py-5" hidden>
                    No rentals match your search right now. Contact us &mdash; new openings come up often.
                </p>

                <!-- Universal Amenities -->
                <div id="universal-amenities-container" class="mt-5">
                    <!-- Universal amenities loaded dynamically -->
                </div>
            </div>
        </section>

        <!-- Map Section -->
        <section class="py-5">
            <div class="container">
                <h2 class="text-center mb-2">Property Locations</h2>
                <p class="text-center text-muted mb-4">
                    Every property, plus the hospitals, campuses, and bases nearby.
                    Use the legend to show or hide each group.
                </p>
                <?php include 'components/map.php'; ?>
            </div>
        </section>

        <?php include 'components/marketing.php'; ?>
    </main>

    <?php include 'components/video-modal.php'; ?>
    <?php
include __DIR__ . '/components/webmcp.php';
?>
<?php include 'components/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo assetv('assets/scripts/navigation.js'); ?>"></script>
    <script src="<?php echo assetv('assets/scripts/hero-slider.js'); ?>"></script>
    <script src="<?php echo assetv('assets/scripts/logo-loader.js'); ?>"></script>
    <script src="<?php echo assetv('assets/scripts/video-modal.js'); ?>"></script>
    <script src="<?php echo assetv('assets/scripts/testimonials.js'); ?>"></script>
    <script>
<?php include 'assets/scripts/data/property-data.php'; ?>
</script>
    <script src="<?php echo assetv('assets/scripts/utils/formatters.js'); ?>"></script>
    <script src="<?php echo assetv('assets/scripts/components/unit-card.js'); ?>"></script>
    <script src="<?php echo assetv('assets/scripts/pages/main-page.js'); ?>"></script>
</body>
</html>
