<?php
require_once __DIR__ . '/lib/jsonld.php';
require_once __DIR__ . '/lib/seo-content.php';
require_once __DIR__ . '/lib/assets.php';
require_once __DIR__ . '/lib/rental-model.php';   // rentalProperty() for the map + nearby list
require_once __DIR__ . '/lib/seo-route.php';

// Two ways in, and they must not both render.
//
//   ?path=<urlSlug>   the readable URL (/rebecca-apartments-pensacola) — canonical
//   ?slug=<slug>      the old URL, still indexed — 301s to the readable one
//
// Serving both would put the same page at two addresses and split its ranking,
// which is the exact problem the readable URLs are meant to fix.
$path = isset($_GET['path']) ? trim((string) $_GET['path']) : '';
$slug = isset($_GET['slug']) ? trim((string) $_GET['slug']) : '';

if ($path !== '') {
    $propertyId = seoPropertyIdForPath($path);
    $property   = $propertyId ? getPropertyBySlugPHP($propertyId) : null;

    // A property with a bespoke landing page (palmera.php) is canonical THERE,
    // so its readable path forwards rather than rendering a duplicate.
    if ($property && !empty($property['pageUrl'])) {
        seoRedirect(propertyCanonicalUrl($property));
    }
} else {
    $property = $slug !== '' ? getPropertyBySlugPHP($slug) : null;
    // Reached by the legacy URL: hand the caller the canonical one.
    if ($property) seoRedirect(propertyCanonicalUrl($property));
}

$canonical_url = $property
    ? propertyCanonicalUrl($property)
    : 'https://www.micasa.rentals/';

// What property-detail.js looks the property up by, stamped onto the container.
// Taken from the resolved record rather than the query string: a readable URL
// carries no ?slug=, and reading the query there stamped an empty value and
// rendered "No property specified" on every one of these pages.
$detailSlug = $property['slug'] ?? $property['id'] ?? '';

// Get property-specific SEO data
$pageTitle = 'Property Details | Mi Casa Rentals';
$pageDescription = 'View detailed information about this furnished rental property in Pensacola, FL';
$ogImage = DEFAULT_SHARE_IMAGE;

if ($property) {
    $pageTitle = $property['seoTitle'] ?? $pageTitle;
    $pageDescription = $property['seoDescription'] ?? $pageDescription;
    $ogImage = shareImage($property['id']) ?? (!empty($property['image']) ? absUrl($property['image']) : $ogImage);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($pageDescription); ?>">
    <link rel="canonical" href="<?php echo $canonical_url; ?>">
    <?php include __DIR__ . '/components/favicon.php'; ?>
<?php include __DIR__ . '/components/origin-trial.php'; ?>
    <?php include __DIR__ . '/components/api-discovery.php'; ?>

    <!-- Open Graph / Twitter (link previews in AI chats & social) -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Mi Casa Rentals">
    <meta property="og:title" content="<?php echo htmlspecialchars($pageTitle); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($pageDescription); ?>">
    <meta property="og:url" content="<?php echo $canonical_url; ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($ogImage); ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($pageTitle); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($pageDescription); ?>">
    <meta name="twitter:image" content="<?php echo htmlspecialchars($ogImage); ?>">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo assetv('assets/styles/custom.css'); ?>">
    <link rel="stylesheet" href="<?php echo assetv('assets/styles/unit-card.css'); ?>">
    <?php // The photo gallery and viewer are the unit page's, reused here. ?>
    <link rel="stylesheet" href="<?php echo assetv('assets/styles/unit.css'); ?>">

    <!-- Structured data (server-rendered so no-JS AI crawlers see it) -->
    <?php
    renderJsonLd(['@context' => 'https://schema.org', '@graph' => [jsonLdOrganization()]]);
    if ($property) {
        renderJsonLd(jsonLdProperty($property));
        renderJsonLd(jsonLdBreadcrumb($property));
        if ($faq = jsonLdPropertyFAQ($property)) renderJsonLd($faq);
    }
    ?>

    <?php include 'components/analytics.php'; ?>
</head>
<body>
    <?php include 'components/header.php'; ?>

    <main>
        <?php if ($property): ?>
            <?php // Same banner as the home page. Outside #property-detail-container,
                  // which the renderer replaces. ?>
            <section id="lease-terms-band" class="section--teal py-4">
                <div class="container">
                    <?php include 'components/lease-terms.php'; ?>
                    <?php require_once 'components/booking-note.php';
                          include_booking_note($property['name'] ?? '', propertyCanonicalUrl($property), 'small mb-0'); ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Server-rendered content: real, factual HTML for AI/search crawlers and
             the no-JS fallback. property-detail.js replaces this in-place with the
             interactive version for visitors who have JavaScript. -->
        <?php // The slug comes from the server, not from window.location: the Ads
              // sitelink routes (one-bedroom.php and friends) serve this page
              // with no query string at all. ?>
        <div id="property-detail-container" data-slug="<?= htmlspecialchars($detailSlug, ENT_QUOTES, 'UTF-8') ?>">
            <?php
            if ($property) {
                echo renderPropertyContentSSR($property);
            } else {
                echo '<div class="container py-5"><p>Property not found. <a href="/">Browse all rentals</a>.</p></div>';
            }
            ?>
        </div>

        <?php if ($property): ?>
            <!-- Deliberately OUTSIDE #property-detail-container: property-detail.js
                 replaces that element wholesale, which would wipe this out. -->
            <section class="py-5 bg-light">
                <div class="container">
                    <h2 class="mb-2">Where you'll be</h2>
                    <p class="text-muted mb-4"><?= htmlspecialchars($property['address']['display'] ?? '') ?></p>
                    <div class="row g-4">
                        <div class="col-lg-8">
                            <?php
                            $mapFocusProperty = $property['id'];
                            $mapHeight = '420px';
                            include 'components/map.php';
                            ?>
                        </div>
                        <div class="col-lg-4">
                            <h3 class="h5 mb-3">Nearby</h3>
                            <?php
                            $nearbyProperty = rentalProperty($property['id']);
                            include 'components/nearby.php';
                            ?>
                        </div>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($property): ?>
            <?php // Contextual, descriptive cross-links. Outside
                  // #property-detail-container, which property-detail.js replaces. ?>
            <section class="py-4">
                <div class="container">
                    <p class="mb-0 small">
                        <?php require_once __DIR__ . '/lib/rental-model.php';
                              $beds = array_values(array_unique(array_map(
                                  fn($u) => (int) $u['bedrooms'], $property['units'] ?? []))); ?>
                        <a href="monthly-rentals-pensacola.php">See other monthly rentals in Pensacola</a>
                        <?php if ($beds): ?>
                            &middot;
                            <a href="monthly-rentals-pensacola.php#<?= (int) $beds[0] ?>-bedroom">View all
                                <?= (int) $beds[0] ?>-bedroom furnished
                                <?= $beds[0] === 1 ? 'apartments' : 'homes' ?> in Pensacola</a>
                        <?php endif; ?>
                        &middot;
                        <a href="corporate-housing.php">Compare corporate housing in Pensacola</a>
                    </p>
                </div>
            </section>
        <?php endif; ?>

        <?php include 'components/move-in-ready.php'; ?>

        <?php // Outside #property-detail-container, which the renderer replaces. ?>
        <?php include 'components/api-note.php'; ?>

        <!-- Why / reviews / requirements / contact -->
        <?php include 'components/marketing.php'; ?>
    </main>

    <?php include 'components/photo-viewer.php'; ?>
    <?php include 'components/video-modal.php'; ?>
    <?php
$webmcpPropertyId = $property['id'] ?? null;
include __DIR__ . '/components/webmcp.php';
?>
<?php include 'components/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo assetv('assets/scripts/navigation.js'); ?>"></script>
    <script src="<?php echo assetv('assets/scripts/video-modal.js'); ?>"></script>
    <script src="<?php echo assetv('assets/scripts/testimonials.js'); ?>"></script>
    <script>
<?php include 'assets/scripts/data/property-data.php'; ?>
</script>
    <script src="<?php echo assetv('assets/scripts/utils/formatters.js'); ?>"></script>
    <script src="<?php echo assetv('assets/scripts/components/unit-card.js'); ?>"></script>
    <?php // Loaded before the renderer, which calls MiCasaUnitGallery.init()
          // once its tiles are in the document. ?>
    <script src="<?php echo assetv('assets/scripts/unit-gallery.js'); ?>"></script>
    <script src="<?php echo assetv('assets/scripts/property-detail.js'); ?>"></script>
</body>
</html>
