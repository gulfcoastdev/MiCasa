<?php
require_once __DIR__ . '/lib/jsonld.php';
require_once __DIR__ . '/lib/assets.php';
require_once __DIR__ . '/lib/network.php';

$pageTitle = 'About Mi Casa Rentals | Part of the Gulf Coast Dev Network';
$pageDescription = 'Mi Casa Rentals is a family-run furnished rental company in Pensacola, FL, and part of the Gulf Coast Dev network of independently built products and websites.';
$ogImage = DEFAULT_SHARE_IMAGE;
$canonical_url = 'https://www.micasa.rentals/about.php';

$network = gulfCoastDevNetwork();
require_once __DIR__ . '/lib/rental-model.php';
$owners = [];
foreach (rentalCatalog()['properties'] as $p) {
    if (!empty($p['ownerEntity'])) $owners[] = [$p['shortName'], $p['address']['display'] ?? '', $p['ownerEntity']];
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

    <!-- Structured data (server-rendered so no-JS AI crawlers see it) -->
    <?php
    renderJsonLd(['@context' => 'https://schema.org', '@graph' => [jsonLdOrganization()]]);
    renderJsonLd([
        '@context' => 'https://schema.org',
        '@type'    => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home',  'item' => SITE_BASE_URL . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'About', 'item' => $canonical_url],
        ],
    ]);
    // The network list, as a real ItemList so crawlers and AI assistants can see
    // the sibling sites rather than having to infer them from the links.
    if ($network) {
        renderJsonLd([
            '@context' => 'https://schema.org',
            '@type'    => 'ItemList',
            'name'     => $network['title'],
            'description' => $network['description'],
            'itemListElement' => array_map(function ($p, $i) {
                return [
                    '@type'    => 'ListItem',
                    'position' => $i + 1,
                    'item'     => array_filter([
                        '@type'       => 'WebSite',
                        'name'        => $p['name'],
                        'url'         => $p['url'],
                        'description' => $p['description'],
                    ]),
                ];
            }, $network['projects'], array_keys($network['projects'])),
        ]);
    }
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
        <section class="py-5">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <h1 class="mb-3">About Mi Casa Rentals</h1>
                        <p class="lead">
                            Mi Casa Rentals is a small, owner-operated furnished rental company in
                            Pensacola, Florida. We rent our own properties — no agency, no call center —
                            to travel nurses, military families, contractors, students, and anyone who
                            needs a move-in-ready place for a few weeks or a few years.
                        </p>
                        <p>
                            Every unit is fully furnished and equipped down to the kitchenware, with WiFi
                            and utilities handled where noted on the listing. Because we manage the
                            properties ourselves, the person who answers your message is the person who
                            can actually answer your question about the unit.
                        </p>
                        <p class="mb-0">
                            <a href="/#properties" class="btn btn-primary">Browse our rentals</a>
                            <a href="/#contact" class="btn btn-outline-primary ms-2">Get in touch</a>
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section id="ownership" class="py-5">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <h2 class="mb-3">Ownership</h2>
                        <ul>
                            <?php foreach ($owners as [$name, $addr, $llc]): ?>
                                <li><strong><?php echo htmlspecialchars($name); ?></strong>
                                    (<?php echo htmlspecialchars($addr); ?>) is owned by
                                    <?php echo htmlspecialchars($llc); ?>.</li>
                            <?php endforeach; ?>
                        </ul>
                        <h2 id="guest-id" class="mb-3 mt-4">Community security &amp; guest identification rule</h2>
                        <p class="text-muted small">Adopted <?php echo COMMUNITY_SECURITY_RULE_DATE; ?> by the owner of each building listed above.</p>
                        <p class="mb-0"><?php echo htmlspecialchars(guestIdPolicyStatement()); ?></p>
                    </div>
                </div>
            </div>
        </section>

        <?php if ($network): ?>
        <section id="network" class="py-5 bg-light">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8 text-center">
                        <h2 class="mb-3"><?php echo htmlspecialchars($network['title']); ?></h2>
                        <?php if ($network['description']): ?>
                            <p class="lead mb-2"><?php echo htmlspecialchars($network['description']); ?></p>
                        <?php endif; ?>
                        <p class="text-muted mb-5">
                            This site is built and maintained by Gulf Coast Dev, who also builds the
                            apps and websites below.
                        </p>
                    </div>
                </div>

                <div class="row g-4">
                    <?php foreach ($network['projects'] as $project):
                        $isThisSite = networkIsThisSite($project['url']); ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 network-card<?php echo $isThisSite ? ' network-card--current' : ''; ?>">
                                <?php if ($project['image']): ?>
                                    <img src="<?php echo htmlspecialchars($project['image']); ?>"
                                         class="card-img-top network-card__img"
                                         alt="<?php echo htmlspecialchars($project['name']); ?>"
                                         loading="lazy" decoding="async">
                                <?php endif; ?>
                                <div class="card-body d-flex flex-column">
                                    <h3 class="card-title h5 mb-2"><?php echo htmlspecialchars($project['name']); ?></h3>
                                    <?php if ($project['categories']): ?>
                                        <p class="mb-2">
                                            <?php foreach ($project['categories'] as $category): ?>
                                                <span class="network-tag"><?php echo htmlspecialchars($category); ?></span>
                                            <?php endforeach; ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($project['description']): ?>
                                        <p class="card-text small text-muted"><?php echo htmlspecialchars($project['description']); ?></p>
                                    <?php endif; ?>
                                    <p class="mt-auto mb-0">
                                        <?php if ($isThisSite): ?>
                                            <span class="network-current-label">You are here</span>
                                        <?php else: ?>
                                            <?php // Links leave the site, so they open in a new tab and
                                                  // carry rel=noopener (and no referrer leak). ?>
                                            <a href="<?php echo htmlspecialchars($project['url']); ?>"
                                               class="btn btn-sm btn-outline-primary"
                                               target="_blank" rel="noopener noreferrer">
                                                Visit <?php echo htmlspecialchars($project['name']); ?> &rarr;
                                            </a>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <p class="text-center text-muted small mt-4 mb-0">
                    <a href="<?php echo htmlspecialchars($network['source']); ?>" target="_blank" rel="noopener noreferrer">
                        See the full Gulf Coast Dev network
                    </a>
                    <?php if ($network['updated'] && ($ts = strtotime($network['updated']))): ?>
                        &middot; updated <?php echo date('F j, Y', $ts); ?>
                    <?php endif; ?>
                </p>
            </div>
        </section>
        <?php endif; ?>

        <?php include 'components/cta-section.php'; ?>
    </main>

    <?php
include __DIR__ . '/components/webmcp.php';
?>
<?php include 'components/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo assetv('assets/scripts/navigation.js'); ?>"></script>
</body>
</html>
