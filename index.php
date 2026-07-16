<?php
require_once __DIR__ . '/lib/jsonld.php';
require_once __DIR__ . '/lib/seo-content.php';

$pageTitle = 'Furnished Rentals Pensacola FL | Mi Casa Rentals - Short & Long-Term';
$pageDescription = 'Fully furnished apartments in Pensacola FL for short-term stays and long-term leases. Move-in ready corporate housing with WiFi. Book online or apply today!';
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
    <link rel="stylesheet" href="assets/styles/custom.css">

    <!-- Structured data (server-rendered so no-JS AI crawlers see it) -->
    <?php
    renderJsonLd(['@context' => 'https://schema.org', '@graph' => [jsonLdOrganization()]]);
    renderJsonLd(jsonLdPropertyList());
    renderJsonLd(jsonLdSiteFAQ());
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
        <!-- Hero Section with Carousel -->
        <section class="hero-section with-image">
            <div id="heroCarousel" class="hero-carousel carousel slide" data-bs-ride="carousel" data-bs-interval="5000">
                <div class="carousel-inner" id="hero-carousel-inner">
                    <!-- Slides loaded by JavaScript -->
                </div>
            </div>
            <div class="hero-overlay"></div>
            <div class="container hero-content text-center py-5">
                <h1 class="display-4 fw-bold mb-3">Furnished Rentals in Pensacola, Florida</h1>
                <p class="lead mb-4">Move-in ready apartments for short-term stays and long-term leases in beautiful Pensacola</p>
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
                        <h2 class="mb-4">Premium Furnished Apartments in Pensacola</h2>
                        <p class="lead text-muted">Discover our collection of beautifully furnished apartments in Pensacola, Florida, designed for comfort, convenience, and flexibility. Our move-in ready monthly rentals are ideal for military personnel, travel nurses, medical professionals, corporate housing, and extended stays. We proudly offer military discounts as a thank-you to those who serve.</p>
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
                    <!-- Featured units loaded dynamically -->
                </div>
            </div>
        </section>

        <?php include 'components/cta-section.php'; ?>

        <!-- Bedroom Filter Section -->
        <section id="filter" class="py-5">
            <div class="container">
                <h2 class="text-center mb-2">Find Your Perfect Rental</h2>
                <p class="text-center text-muted mb-4">Filter by number of bedrooms and your move-in date</p>
                <div class="d-flex flex-wrap justify-content-center gap-2 mb-3">
                    <button class="btn filter-btn active" data-bedrooms="all">All Properties</button>
                    <button class="btn filter-btn" data-bedrooms="1">1 Bedroom</button>
                    <button class="btn filter-btn" data-bedrooms="2">2 Bedrooms</button>
                    <button class="btn filter-btn" data-bedrooms="3">3 Bedrooms</button>
                </div>
                <div class="d-flex flex-wrap justify-content-center align-items-center gap-2 mb-4">
                    <label for="availability-date" class="text-muted small mb-0">Move-in date:</label>
                    <input type="date" id="availability-date" class="form-control form-control-sm" style="max-width: 190px;">
                    <button id="clear-date" class="btn btn-sm btn-outline-secondary">Clear date</button>
                </div>
                <div id="filter-results" class="text-center text-muted"></div>
            </div>
        </section>

        <!-- Property Details Section -->
        <section id="properties" class="py-5 bg-light">

        <div class="container">
                            <!-- Lease Terms -->
                <div class="pricing-info mb-4">
                    <h5 class="mb-2">Lease Terms & Pricing</h5>
                    <p class="mb-0"><strong>Listed prices are for 6+ month leases.</strong> Shorter-term rentals are most often handled on platforms like Airbnb &mdash; please inquire for details.</p>
                </div>

                <h2 class="text-center mb-4">Property Details, Amenities & Availability</h2>

                <!-- Server-rendered directory for AI/search crawlers & no-JS fallback;
                     main-page.js replaces this with the interactive cards on load. -->
                <div id="properties-container" class="row g-4">
                    <?php echo renderPropertyDirectorySSR(); ?>
                </div>

                <!-- Universal Amenities -->
                <div id="universal-amenities-container" class="mt-5">
                    <!-- Universal amenities loaded dynamically -->
                </div>
            </div>
        </section>

        <!-- Map Section -->
        <section class="py-5">
            <div class="container">
                <h2 class="text-center mb-4">Property Locations</h2>
                <div class="map-container">
                    <img src="assets/images/map.png" alt="Map of property locations in Pensacola, FL" class="map-image">
                </div>
            </div>
        </section>

        <?php include 'components/marketing.php'; ?>
    </main>

    <?php include 'components/video-modal.php'; ?>
    <?php include 'components/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/scripts/navigation.js"></script>
    <script src="assets/scripts/hero-slider.js"></script>
    <script src="assets/scripts/logo-loader.js"></script>
    <script src="assets/scripts/video-modal.js"></script>
    <script src="assets/scripts/testimonials.js"></script>
    <script>
<?php include 'assets/scripts/data/property-data.php'; ?>
</script>
    <script src="assets/scripts/utils/formatters.js"></script>
    <script src="assets/scripts/pages/main-page.js"></script>
</body>
</html>
