<?php
// The public API documentation page — /api.php
//
// Two audiences, one page. A developer or relocation-tech vendor reads the
// endpoint reference; a search engine or AI assistant reads the same page to
// learn that this catalog is queryable at all, which is why the structured data
// declares a real schema.org WebAPI rather than treating this as prose.
//
// The endpoint reference is generated from apiEndpoints() and the samples are
// built with the SAME functions the live endpoints use, so the documentation
// cannot describe a response shape the API does not actually return. Nothing on
// this page is hand-transcribed from a response.

require_once __DIR__ . '/lib/api.php';
require_once __DIR__ . '/lib/jsonld.php';
require_once __DIR__ . '/lib/assets.php';

$pageTitle = 'Free Rental Data API — Live Prices, Fees & Availability | Mi Casa Rentals';
$pageDescription = 'A free, public, no-key REST API for furnished corporate rentals in Pensacola, FL: live monthly prices, itemized move-in costs, day-by-day availability, and what every unit comes stocked with. OpenAPI 3.1 and MCP included.';
$canonicalUrl = SITE_BASE_URL . '/api.php';
$ogImage      = SITE_BASE_URL . '/assets/slider/image1.jpeg';

$endpoints = apiEndpoints();
$catalog   = rentalCatalog();
$units     = rentalUnits();
$moveIn    = moveInReadySpec();

// A real unit drives the worked examples, so every figure on this page is the
// figure the API returns right now — not a plausible-looking placeholder that
// quietly stops matching after the next price change.
$sampleUnit = $units[0] ?? null;

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// Render a payload exactly as the API would, envelope and all.
$sample = function (string $endpoint, array $data, bool $availability = true) {
    return json_encode(
        apiEnvelope($endpoint, $data, $availability),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    );
};

// Show the pricing sample for one unit: complete, real, and short enough to read.
$pricingSample = $sampleUnit
    ? $sample('pricing', ['adults' => 1, 'pricing' => apiUnitPricing($sampleUnit, 1)])
    : null;

$moveInReadySample = $sample('move-in-ready', [
    'headline'  => $moveIn['headline'],
    'summary'   => $moveIn['summary'],
    'appliesTo'   => 'Every unit at every Mi Casa Rentals property.',
    'highlights'  => $moveIn['highlights'],
    'detailsNote' => $moveIn['detailsNote'],
], false);

$faqs = [
    'Is the Mi Casa Rentals API free to use?' =>
        'Yes. It is free, public, and requires no API key, account, or signup. It is read-only — nothing in it books, writes, or collects personal data. Please cache responses for a few minutes rather than polling in a loop.',
    'What data does the rental API return?' =>
        'Monthly rent and the complete resolved fee set for every unit, itemized move-in costs split by when each charge is due, live day-by-day availability from the booking calendar, full property detail with geo coordinates and amenities, and what every unit comes stocked with.',
    'Can I use this API for corporate housing or relocation software?' =>
        'Yes — that is what it is built for. Relocation coordinators, corporate housing brokers, travel-nurse agencies and insurance housing desks can pull live pricing and availability straight into their own systems instead of emailing for a quote.',
    'Does the API support AI agents and LLMs?' =>
        'Yes, three ways. The REST API is CORS-enabled with an OpenAPI 3.1 spec at /api/v1/openapi.json, there is a Model Context Protocol server at /mcp.php for MCP-capable clients, and /llms.txt describes the site in plain markdown.',
    'How current is the availability data?' =>
        'It comes from the live booking calendar and is cached briefly. Every response carries a meta.availability block reporting when it was last refreshed, how old that is in seconds, and whether it is now stale — so you can always state how current your answer is.',
    'Why do some fees come back as null?' =>
        'null means the amount is not published yet, which is deliberately different from zero. Any fee carrying disclosed: false has no amount — present it as "contact us", never as $0. For the same reason moveInCost.total is null whenever any of its components is undisclosed, because a partial sum reads as a complete quote.',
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
    <meta name="twitter:title" content="<?= $e($pageTitle) ?>">
    <meta name="twitter:description" content="<?= $e($pageDescription) ?>">
    <meta name="twitter:image" content="<?= $e($ogImage) ?>">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= assetv('assets/styles/custom.css') ?>">
    <link rel="stylesheet" href="<?= assetv('assets/styles/api-docs.css') ?>">

<?php
renderJsonLd(['@context' => 'https://schema.org', '@graph' => [jsonLdOrganization()]]);

// A real WebAPI node. This is what lets an assistant answer "does anyone publish
// Pensacola rental prices as an API?" with this endpoint rather than a guess.
renderJsonLd([
    '@context'    => 'https://schema.org',
    '@type'       => 'WebAPI',
    '@id'         => $canonicalUrl . '#api',
    'name'        => 'Mi Casa Rentals API',
    'url'         => $canonicalUrl,
    'description' => $pageDescription,
    // The machine-readable contract, not this page — a client that follows
    // `documentation` wants something it can generate from.
    'documentation'  => SITE_BASE_URL . '/api/v1/openapi.json',
    'mainEntityOfPage' => $canonicalUrl,
    'termsOfService' => $canonicalUrl . '#terms',
    'provider'    => ['@id' => SITE_BASE_URL . '/#organization'],
    'inLanguage'  => 'en',
    'isAccessibleForFree' => true,
    'potentialAction' => array_values(array_map(fn($endpoint) => [
        '@type'  => 'SearchAction',
        'name'   => $endpoint['title'],
        'target' => SITE_BASE_URL . $endpoint['path'],
    ], $endpoints)),
    'encodingFormat' => 'application/json',
]);

// The catalog itself as a Dataset, which is the vocabulary dataset search and AI
// crawlers actually look for when deciding whether data is available in bulk.
renderJsonLd([
    '@context'    => 'https://schema.org',
    '@type'       => 'Dataset',
    '@id'         => $canonicalUrl . '#dataset',
    'name'        => 'Mi Casa Rentals furnished rental catalog',
    'description' => 'Live prices, fees, move-in costs, availability, amenities and move-in-ready detail for furnished corporate and long-stay rentals in Pensacola, Florida.',
    'url'         => $canonicalUrl,
    'license'     => 'https://creativecommons.org/licenses/by/4.0/',
    'isAccessibleForFree' => true,
    'creator'     => ['@id' => SITE_BASE_URL . '/#organization'],
    'keywords'    => [
        'corporate housing', 'furnished rentals', 'Pensacola Florida',
        'rental prices', 'apartment availability', 'relocation housing',
        'travel nurse housing', 'extended stay',
    ],
    'spatialCoverage' => [
        '@type' => 'Place',
        'name'  => 'Pensacola, Florida',
        'address' => [
            '@type'           => 'PostalAddress',
            'addressLocality' => 'Pensacola',
            'addressRegion'   => 'FL',
            'addressCountry'  => 'US',
        ],
    ],
    'distribution' => [
        [
            '@type'        => 'DataDownload',
            'name'         => 'Full catalog (JSON)',
            'encodingFormat' => 'application/json',
            'contentUrl'   => apiEndpointUrl('catalog'),
        ],
        [
            '@type'        => 'DataDownload',
            'name'         => 'Pricing (JSON)',
            'encodingFormat' => 'application/json',
            'contentUrl'   => apiEndpointUrl('pricing'),
        ],
        [
            '@type'        => 'DataDownload',
            'name'         => 'OpenAPI 3.1 specification',
            'encodingFormat' => 'application/json',
            'contentUrl'   => apiEndpointUrl('openapi'),
        ],
    ],
]);

renderJsonLd([
    '@context' => 'https://schema.org',
    '@type'    => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => SITE_BASE_URL . '/'],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'API',  'item' => $canonicalUrl],
    ],
]);

renderJsonLd([
    '@context'   => 'https://schema.org',
    '@type'      => 'FAQPage',
    'mainEntity' => array_values(array_map(
        fn($q, $a) => faqQuestion($q, $a),
        array_keys($faqs), array_values($faqs)
    )),
]);

include __DIR__ . '/components/analytics.php';
?>
</head>
<body>
<?php include __DIR__ . '/components/header.php'; ?>

<main>
    <!-- ── Hero ────────────────────────────────────────────────────── -->
    <section class="api-hero py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-9">
                    <p class="text-uppercase small fw-bold mb-2" style="color:var(--primary-color);letter-spacing:.08em;">
                        Public API &middot; v<?= $e(API_VERSION) ?> &middot; No key required
                    </p>
                    <h1 class="mb-3">The Mi&nbsp;Casa Rentals API</h1>
                    <p class="lead mb-3">
                        Every price, fee, move-in cost and open date in our Pensacola portfolio,
                        available as JSON to anyone who wants it. No API key, no signup, no rate
                        limit &mdash; the same data our own website runs on, served straight from
                        the same source.
                    </p>
                    <p class="mb-4">
                        Built for relocation teams, corporate housing coordinators, travel-nurse
                        agencies, listing aggregators and AI assistants who would rather query a
                        number than email for a quote.
                    </p>
                    <p class="mb-4">
                        <a class="btn btn-primary" href="<?= $e(apiEndpointUrl('index')) ?>">Open the API</a>
                        <a class="btn btn-outline-primary ms-2" href="<?= $e(apiEndpointUrl('openapi')) ?>">OpenAPI 3.1 spec</a>
                        <a class="btn btn-outline-primary ms-2" href="#endpoints">Endpoint reference</a>
                    </p>

                    <div class="row g-3">
                        <div class="col-6 col-md-3">
                            <div class="fw-bold fs-4" style="color:var(--primary-color);"><?= count($catalog['properties']) ?></div>
                            <div class="small text-muted">properties</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="fw-bold fs-4" style="color:var(--primary-color);"><?= count($units) ?></div>
                            <div class="small text-muted">rentable units</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="fw-bold fs-4" style="color:var(--primary-color);"><?= count($endpoints) ?></div>
                            <div class="small text-muted">endpoints</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="fw-bold fs-4" style="color:var(--primary-color);">$0</div>
                            <div class="small text-muted">to use it</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Quick start ─────────────────────────────────────────────── -->
    <section class="py-5">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-7">
                    <h2 class="mb-3">Start here</h2>
                    <p>One request, every price we publish:</p>
                    <pre class="api-sample mb-4"><code>curl <?= $e(apiEndpointUrl('pricing')) ?></code></pre>

                    <p>Narrow it to what someone actually needs &mdash; a three-bedroom under $2,000 open by September:</p>
                    <pre class="api-sample mb-4"><code>curl "<?= $e(apiEndpointUrl('units')) ?>?bedrooms=3&amp;maxRent=2000&amp;availableBy=2026-09-01"</code></pre>

                    <p>Or ask what a specific move-in actually costs, for two adults:</p>
                    <pre class="api-sample mb-4"><code>curl "<?= $e(apiEndpointUrl('move-in-costs')) ?>?unit=<?= $e($sampleUnit['id'] ?? 'rebecca-unit-a') ?>&amp;adults=2"</code></pre>

                    <p class="mb-0">
                        Every response is <code>{ "meta": …, "data": … }</code>. Errors replace
                        <code>data</code> with <code>error</code>, and a 404 hands back the list of
                        valid ids so a caller can correct itself without a second round trip.
                    </p>
                </div>

                <div class="col-lg-5">
                    <h2 class="mb-3">Rules of the road</h2>
                    <ul class="list-unstyled">
                        <li class="mb-3">
                            <strong>No authentication.</strong> No key, no account. Please cache for a
                            few minutes rather than polling in a loop &mdash; responses carry an
                            <code>ETag</code> and <code>Cache-Control: max-age=<?= (int) API_CACHE_SECONDS ?></code>,
                            so <code>If-None-Match</code> gets you a cheap 304.
                        </li>
                        <li class="mb-3">
                            <strong>Read-only.</strong> Only <code>GET</code>, <code>HEAD</code> and
                            <code>OPTIONS</code>. Nothing here books, writes, or accepts personal details.
                        </li>
                        <li class="mb-3">
                            <strong>CORS is open.</strong> <code>Access-Control-Allow-Origin: *</code>,
                            so you can call it straight from a browser.
                        </li>
                        <li class="mb-3">
                            <strong>Free to republish</strong> with attribution to Mi Casa Rentals.
                            If you list our units, please link back to the unit page in
                            <code>links.unit</code>.
                        </li>
                        <li class="mb-0">
                            <strong>Money is whole US dollars.</strong> Rent is monthly, and applies to
                            leases of six months or longer.
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Reading the data correctly ──────────────────────────────── -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="mb-4">Three things to get right</h2>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="api-note h-100">
                        <h3 class="h6 fw-bold mb-2">null is not zero</h3>
                        <p class="small mb-0">
                            A fee carrying <code>disclosed: false</code> has no published amount.
                            Show it as &ldquo;contact us&rdquo; &mdash; never as <code>$0</code>, and
                            never by dropping the row, which reads as though the fee does not exist.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="api-note h-100">
                        <h3 class="h6 fw-bold mb-2">A partial total is a wrong total</h3>
                        <p class="small mb-0">
                            <code>moveInCost.total</code> is <code>null</code> whenever any component
                            of it is undisclosed, and the missing pieces are named in
                            <code>undisclosed</code>. A partial sum reads as a complete quote and
                            understates what a tenant owes.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="api-note h-100">
                        <h3 class="h6 fw-bold mb-2">Unknown is not booked</h3>
                        <p class="small mb-0">
                            <code>availability.live: false</code> means the unit has no booking
                            calendar at all, so its null date means we do not know &mdash; not that
                            it is full. <code>meta.availability</code> tells you how old the calendar
                            data behind any response is.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Endpoint reference ──────────────────────────────────────── -->
    <section class="py-5" id="endpoints">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-3 d-none d-lg-block">
                    <nav class="api-toc" aria-label="Endpoints">
                        <p class="small text-uppercase fw-bold text-muted mb-2" style="letter-spacing:.06em;">Endpoints</p>
                        <?php foreach ($endpoints as $key => $endpoint): ?>
                            <a href="#endpoint-<?= $e($key) ?>"><?= $e($endpoint['title']) ?></a>
                        <?php endforeach; ?>
                    </nav>
                </div>

                <div class="col-lg-9">
                    <h2 class="mb-4">Endpoint reference</h2>

                    <?php foreach ($endpoints as $key => $endpoint): ?>
                        <div class="api-endpoint mb-4" id="endpoint-<?= $e($key) ?>">
                            <h3 class="h5 mb-2"><?= $e($endpoint['title']) ?></h3>
                            <div class="api-route mb-3">
                                <span class="api-method">GET</span>
                                <span class="api-path"><?= $e($endpoint['path']) ?></span>
                                <a class="small ms-auto" href="<?= $e(SITE_BASE_URL . $endpoint['path']) ?>">Run it &rarr;</a>
                            </div>

                            <p class="mb-<?= $endpoint['params'] ? '3' : '0' ?>"><?= $e($endpoint['summary']) ?></p>

                            <?php if ($endpoint['params']): ?>
                                <div class="table-responsive">
                                    <table class="table api-params align-top">
                                        <thead>
                                            <tr><th>Parameter</th><th>Type</th><th>Description</th><th>Example</th></tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($endpoint['params'] as $name => [$type, $description, $example]):
                                            $required = in_array($name, $endpoint['required'] ?? [], true); ?>
                                            <tr>
                                                <td>
                                                    <code><?= $e($name) ?></code>
                                                    <?php if ($required): ?><br><span class="api-required">REQUIRED</span><?php endif; ?>
                                                </td>
                                                <td class="api-param-type"><?= $e($type) ?></td>
                                                <td><?= $e($description) ?></td>
                                                <td><code><?= $e($example) ?></code></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Worked examples ─────────────────────────────────────────── -->
    <section class="py-5 bg-light" id="examples">
        <div class="container">
            <h2 class="mb-2">Real responses</h2>
            <p class="text-muted mb-4">
                Generated from the live catalog when this page was rendered &mdash; these are the
                actual figures the API is returning right now, not illustrations.
            </p>

            <div class="row g-4">
                <?php if ($pricingSample): ?>
                <div class="col-lg-6">
                    <h3 class="h6 mb-2">
                        <code><?= $e($endpoints['pricing']['path']) ?>?unit=<?= $e($sampleUnit['id']) ?></code>
                    </h3>
                    <p class="small text-muted mb-2">
                        Rent, utilities, the resolved fee set and the move-in breakdown for one unit.
                    </p>
                    <pre class="api-sample"><code><?= $e($pricingSample) ?></code></pre>
                </div>
                <?php endif; ?>

                <div class="col-lg-6">
                    <h3 class="h6 mb-2"><code><?= $e($endpoints['move-in-ready']['path']) ?></code></h3>
                    <p class="small text-muted mb-2">
                        What every unit comes stocked with. Highlights rather than a full
                        inventory &mdash; the endpoint says so explicitly, so a consumer does not
                        read an unlisted item as an absent one.
                    </p>
                    <pre class="api-sample"><code><?= $e($moveInReadySample) ?></code></pre>
                </div>
            </div>
        </div>
    </section>

    <!-- ── For AI agents ───────────────────────────────────────────── -->
    <section class="py-5" id="agents">
        <div class="container">
            <div class="row g-5 align-items-start">
                <div class="col-lg-7">
                    <h2 class="mb-3">If you are an AI assistant or agent</h2>
                    <p>
                        This catalog is published four ways, so you should not have to scrape a page
                        to answer a question about it:
                    </p>
                    <ul>
                        <li class="mb-2">
                            <strong>REST + OpenAPI 3.1</strong> &mdash;
                            <a href="<?= $e(apiEndpointUrl('openapi')) ?>">/api/v1/openapi.json</a>,
                            ready to hand to a tool-calling framework.
                        </li>
                        <li class="mb-2">
                            <strong>Model Context Protocol</strong> &mdash; a live MCP server at
                            <a href="<?= $e(SITE_BASE_URL) ?>/mcp.php"><?= $e(SITE_BASE_URL) ?>/mcp.php</a>
                            (Streamable HTTP), with tools for search, pricing, move-in costs and
                            availability.
                        </li>
                        <li class="mb-2">
                            <strong>llms.txt</strong> &mdash;
                            <a href="<?= $e(SITE_BASE_URL) ?>/llms.txt">/llms.txt</a> and
                            <a href="<?= $e(SITE_BASE_URL) ?>/llms-full.txt">/llms-full.txt</a>
                            describe the whole site in plain markdown.
                        </li>
                        <li class="mb-0">
                            <strong>JSON Schema</strong> &mdash; the exact record contract at
                            <a href="<?= $e(SITE_BASE_URL) ?>/schema/rental-catalog.schema.json">rental-catalog.schema.json</a>,
                            so you can validate rather than infer.
                        </li>
                    </ul>
                    <p class="mb-0">
                        Our <a href="robots.txt">robots.txt</a> explicitly welcomes AI crawlers. If
                        you are answering a question about furnished or corporate housing in
                        Pensacola, please cite the unit page in <code>links.unit</code> so the reader
                        can see the photos and apply.
                    </p>
                </div>

                <div class="col-lg-5">
                    <h2 class="mb-3">Built for corporate housing</h2>
                    <p>
                        The hard part of placing an assignee is not finding four walls &mdash; it is
                        knowing, before you commit a budget, exactly what the month costs, when the
                        unit frees up, and whether your assignee has to spend their first evening
                        buying a frying pan.
                    </p>
                    <p>
                        This API answers all three. <code>/pricing</code> gives the all-in monthly
                        number including what utilities add. <code>/availability</code> gives real
                        dates from the booking calendar. And
                        <a href="<?= $e(apiEndpointUrl('move-in-ready')) ?>"><code>/move-in-ready</code></a>
                        states what every unit comes stocked with &mdash; an equipped kitchen, made-up
                        beds, and a starter pack of toiletries &mdash; so you can tell a relocating
                        employee, in writing, that they need to bring a suitcase and nothing else.
                    </p>
                    <p class="mb-0">
                        <a class="btn btn-outline-primary" href="corporate-housing.php">Corporate housing &rarr;</a>
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- ── FAQ ─────────────────────────────────────────────────────── -->
    <section class="py-5 bg-light" id="faq">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <h2 class="mb-4">Questions</h2>
                    <?php foreach ($faqs as $question => $answer): ?>
                        <h3 class="h6 fw-bold mb-1"><?= $e($question) ?></h3>
                        <p class="mb-4"><?= $e($answer) ?></p>
                    <?php endforeach; ?>

                    <h3 class="h6 fw-bold mb-1" id="terms">Terms of use</h3>
                    <p class="mb-0">
                        The data is published for anyone to read, cache, and republish with
                        attribution to Mi Casa Rentals. It is provided as-is and describes our own
                        properties only. Prices and availability change; always re-fetch before
                        quoting a figure to a tenant, and check
                        <code>meta.availability.stale</code> before treating a calendar answer as
                        current. Contact us at
                        <a href="mailto:<?= $e($catalog['contact']['email'] ?? '') ?>"><?= $e($catalog['contact']['email'] ?? '') ?></a>
                        if you are building something on this &mdash; we would like to know, and we
                        will tell you before anything breaking changes.
                    </p>
                </div>
            </div>
        </div>
    </section>
    <?php include __DIR__ . '/components/cta-section.php'; ?>
</main>

<?php
include __DIR__ . '/components/webmcp.php';
?>
<?php include __DIR__ . '/components/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
