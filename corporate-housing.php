<?php
// Corporate housing landing page — /corporate-housing.php
//
// The site's other pages sell a unit to a person who will live in it. This one
// sells a programme to whoever signs for it: a relocation manager, a travel
// healthcare recruiter, a project lead housing a crew, an adjuster placing a
// family after a claim. Different buyer, different objection — they are not
// choosing between apartments, they are choosing between us and an extended-stay
// hotel, and the questions they have to answer to their own finance team are
// what does the month actually cost, when can someone move in, and will the
// assignee complain.
//
// So the page leads with total monthly cost stated honestly (rent AND what
// utilities add), real availability, and the itemized move-in-ready inventory —
// and then offers the API, because at any scale the buyer wants the numbers in
// their own system rather than in an email thread.
//
// Every figure comes from lib/rental-model.php. Nothing here is hand-typed
// marketing arithmetic that stops being true after the next price change.

require_once __DIR__ . '/lib/rental-model.php';
require_once __DIR__ . '/lib/seo-route.php';   // unitHref()
require_once __DIR__ . '/lib/jsonld.php';
require_once __DIR__ . '/lib/assets.php';
require_once __DIR__ . '/lib/api.php';

$catalog = rentalCatalog();
$units   = rentalUnits();
$moveIn  = moveInReadySpec();
$contact = $catalog['contact'] ?? [];
$range   = apiPriceRange($units);

$availableNow = count(array_filter($units, fn($u) => $u['availability']['availableNow']));

// The description quotes the ALL-IN low, not the advertised-rent low. They
// happen to be the same figure here (the cheapest property bundles utilities),
// but quoting the rent field would silently start understating the moment that
// changes.
$pageTitle = 'Corporate Housing Pensacola FL | Furnished, Fully Stocked Monthly Rentals';
$pageDescription = sprintf(
    'Corporate housing in Pensacola, FL from $%s/month all-in. Fully furnished and completely stocked — cookware, dishware, cutlery, linens and starter supplies included, so an assignee moves in with a suitcase. %d units, flexible terms, live availability.',
    number_format((int) $range['allIn']['min']),
    count($units)
);
$canonicalUrl = SITE_BASE_URL . '/corporate-housing.php';
$ogImage      = SITE_BASE_URL . '/assets/slider/image1.jpeg';

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// Who actually books this, and the reason each one gives. Kept concrete: a
// relocation manager recognises their own problem in a sentence, not in a
// keyword list.
$audiences = [
    'Corporate relocation' => 'Somewhere for a transferring employee to land for three to twelve months while they learn the city and choose where to buy. A real kitchen and a separate bedroom beat a hotel room by the second week.',
    'Travel nurses & allied health' => 'Contracts run 13 weeks and start on a fixed date. We are minutes from West Florida Hospital, Baptist, Ascension Sacred Heart and Naval Hospital Pensacola, and our leases are built to match a contract rather than fight it.',
    'Military PCS & TDY' => 'A furnished place to land near NAS Pensacola or Corry Station while quarters are sorted or a house hunt runs. We offer discounts for military and veterans.',
    'Project teams & contractors' => 'Multiple units in one place, so a crew is housed together rather than scattered across three hotels. Ask about taking a whole building.',
    'Insurance & temporary housing' => 'A displaced family needs a home that works on day one, not a room with a mini-fridge. Everything they need to cook, sleep and do laundry is already there.',
    'Remote executives & consultants' => 'A quiet, furnished place with fast Wi-Fi and a desk, for an engagement measured in months rather than nights.',
];

$faqs = [
    'What is corporate housing, and how is it different from a hotel?' =>
        'Corporate housing is a fully furnished private residence rented by the month rather than the night. Compared with an extended-stay hotel you get a real kitchen, separate living and sleeping space, a full-size bathroom and laundry, and a monthly rate rather than a nightly one — which is why it is the standard choice for stays past a couple of weeks.',
    'How much does corporate housing in Pensacola cost?' => sprintf(
        '%s That all-in figure is the one to budget against: it is what a tenant actually pays each month, and it applies to leases of six months or longer. Each listing states its own utility arrangement with the exact monthly figure, and our public API returns both numbers so you never have to work it out yourself.',
        $range['statement']
    ),
    'Is everything really included, or just the furniture?' =>
        'Everything needed to start living there. Beyond the furniture, the kitchen is equipped with '
        . 'plates, glasses, cutlery, pots and pans; the beds are made up with linens and bath towels; '
        . 'and there is a starter pack of toiletries and household supplies. An assignee can arrive '
        . 'with a suitcase, cook dinner that night, and sleep in a made bed. If you need the full '
        . 'inventory for a specific unit before placing someone, just ask and we will go through it.',
    'How short a stay can you do?' =>
        'There is no six-month minimum — that is simply the term our published rates are priced for. Shorter furnished stays are available and are usually booked through our direct booking site or Airbnb. Tell us your dates and we will quote them and say honestly which route is cheaper.',
    'Can you house a whole team?' =>
        'Yes. Our Downtown Palmera community is a private gated group of four homes and our other properties hold multiple units, so a project crew can be housed together rather than split across hotels. Contact us with your headcount and dates.',
    'Can we pull your availability into our own systems?' =>
        'Yes — we publish a free, public, no-key REST API with live pricing, fees, move-in costs and availability, plus an OpenAPI 3.1 spec and an MCP server for AI tooling. Relocation platforms and housing brokers are welcome to integrate it.',
    'Do you offer military or government rates?' =>
        'We offer discounts for military and veterans. Contact us with your orders or dates and we will quote it directly.',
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

<?php
renderJsonLd(['@context' => 'https://schema.org', '@graph' => [jsonLdOrganization()]]);

// The offering itself as a Service, priced. This is the node that lets a search
// engine or assistant answer "who does corporate housing in Pensacola, and what
// does it cost" with a figure rather than a link.
renderJsonLd([
    '@context'    => 'https://schema.org',
    '@type'       => 'Service',
    '@id'         => $canonicalUrl . '#service',
    'name'        => 'Corporate housing in Pensacola, Florida',
    'serviceType' => 'Corporate housing',
    'description' => 'Fully furnished, fully stocked monthly rentals for corporate relocation, travel healthcare, military assignments, project teams and temporary housing in Pensacola, Florida.',
    'url'         => $canonicalUrl,
    'provider'    => ['@id' => SITE_BASE_URL . '/#organization'],
    'areaServed'  => [
        '@type'   => 'City',
        'name'    => 'Pensacola',
        'address' => [
            '@type'           => 'PostalAddress',
            'addressLocality' => 'Pensacola',
            'addressRegion'   => 'FL',
            'addressCountry'  => 'US',
        ],
    ],
    'audience' => array_values(array_map(
        fn($name) => ['@type' => 'Audience', 'audienceType' => $name],
        array_keys($audiences)
    )),
    // All-in, not advertised rent. A search engine may surface these as a bare
    // "from $X–$Y", with none of the page's surrounding qualification — so the
    // figures it quotes have to be the ones a tenant actually pays. Publishing
    // the rent range here would let Google state a top-of-range $400/month below
    // the real cost at three of the four properties.
    'offers' => [
        '@type'         => 'AggregateOffer',
        'priceCurrency' => 'USD',
        'lowPrice'      => $range['allIn']['min'],
        'highPrice'     => $range['allIn']['max'],
        'offerCount'    => count($units),
        'businessFunction' => 'http://purl.org/goodrelations/v1#LeaseOut',
        'url'           => $canonicalUrl,
        'description'   => $range['statement'],
    ],
    // The differentiator, stated as structured data rather than only as prose.
    // Highlights only — an OfferCatalog listing every teaspoon would read to a
    // crawler as an exhaustive contractual inventory, which is exactly what this
    // is not.
    'hasOfferCatalog' => [
        '@type' => 'OfferCatalog',
        'name'  => 'Included in every unit',
        'itemListElement' => array_values(array_map(
            fn($item) => ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $item]],
            $moveIn['highlights']
        )),
    ],
]);

renderJsonLd([
    '@context' => 'https://schema.org',
    '@type'    => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => SITE_BASE_URL . '/'],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Corporate housing', 'item' => $canonicalUrl],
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
<?php
require_once __DIR__ . '/components/phone-link.php';
require_once __DIR__ . '/components/email-link.php';
include __DIR__ . '/components/header.php';
?>

<main>
    <!-- ── Hero ────────────────────────────────────────────────────── -->
    <section class="py-5" style="background:var(--bg-sand);border-bottom:1px solid var(--border-warm);">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <p class="text-uppercase small fw-bold mb-2" style="color:var(--primary-color);letter-spacing:.08em;">
                        Corporate housing &middot; Pensacola, Florida
                    </p>
                    <h1 class="mb-3">Furnished, stocked, and ready the day they land</h1>
                    <p class="lead mb-3">
                        Most furnished rentals give your assignee a bed and a sofa, then leave them
                        to spend their first weekend buying a frying pan, a set of towels and a bottle
                        of dish soap. Ours do not. Every Mi&nbsp;Casa unit arrives
                        <strong>stocked</strong> &mdash; an equipped kitchen with plates, glasses,
                        cutlery, pots and pans, beds made up with linens and towels, and a starter
                        pack of toiletries and household supplies.
                    </p>
                    <p class="mb-4">
                        Owner-operated, so the person who answers your email is the person who can
                        actually confirm the unit. Monthly rates, flexible terms, and live
                        availability you can query yourself.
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
                                Portfolio at a glance
                            </h2>
                            <dl class="row mb-0 small">
                                <?php // Both lines, always. The rent figure alone is the one a
                                      // coordinator would take to finance and then have to revise. ?>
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

                                <dt class="col-7 fw-normal text-muted">Rentable units</dt>
                                <dd class="col-5 text-end fw-bold mb-2"><?= count($units) ?></dd>

                                <dt class="col-7 fw-normal text-muted">Properties</dt>
                                <dd class="col-5 text-end fw-bold mb-2"><?= count($catalog['properties']) ?></dd>

                                <dt class="col-7 fw-normal text-muted">Available now</dt>
                                <dd class="col-5 text-end fw-bold mb-2"><?= $availableNow ?></dd>

                                <?php // NOT a minimum. Six months is the term the advertised
                                      // rate is priced for; shorter stays are available and are
                                      // quoted separately. Labelling it "minimum lease" turned a
                                      // pricing basis into a rule we do not have. ?>
                                <dt class="col-7 fw-normal text-muted">Rates priced for</dt>
                                <dd class="col-5 text-end fw-bold mb-0">6+ month stays</dd>
                            </dl>
                        </div>
                    </div>
                    <p class="small text-muted mt-2 mb-0">
                        <?= $e($range['statement']) ?>
                        Live figures, read from the same data as
                        <a href="api.php">our public API</a>.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Who books this ──────────────────────────────────────────── -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9 text-center">
                    <h2 class="mb-3">Who we house</h2>
                    <p class="lead text-muted mb-5">
                        Different reasons, one requirement: a real home, ready on a fixed date,
                        at a price that survives a finance review.
                    </p>
                </div>
            </div>
            <div class="row g-4">
                <?php foreach ($audiences as $name => $why): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h3 class="h6 card-title mb-2"><?= $e($name) ?></h3>
                                <p class="small text-muted mb-0"><?= $e($why) ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ── The move-in-ready inventory ─────────────────────────────── -->
    <?php
    $moveInReadyBg = 'section--white';
    $moveInReadyHeading = 'What your assignee walks into';
    include __DIR__ . '/components/move-in-ready.php';
    ?>

    <!-- ── Honest cost ─────────────────────────────────────────────── -->
    <section class="py-5">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-6">
                    <h2 class="mb-3">The number you can actually budget against</h2>
                    <p>
                        The quote that loses a placement at signing is the one that quietly excluded
                        $300 a month of power and water. So we state utilities on every listing,
                        either way, with the figure attached.
                    </p>
                    <ul class="list-unstyled">
                        <?php foreach ($catalog['properties'] as $property):
                            $billing = utilityBilling($property['utilityBundle']);
                            if (!$billing) continue; ?>
                            <li class="mb-3">
                                <strong><?= $e($property['name']) ?></strong><br>
                                <span class="small text-muted"><?= $e($billing['full']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="mb-0 small text-muted">
                        Fees work the same way. Where an amount is not published yet we say so
                        rather than printing $0 &mdash; and we will never hand you a move-in total
                        that is missing a component.
                    </p>
                </div>

                <div class="col-lg-6">
                    <h2 class="mb-3">Why not an extended-stay hotel</h2>
                    <p>
                        For a night or two, a hotel wins. Past about two weeks the arithmetic and the
                        experience both turn:
                    </p>
                    <ul>
                        <li class="mb-2">
                            <strong>A real kitchen</strong>, stocked with real cookware &mdash; not a
                            kitchenette with two plates. Assignees eat better and expense less.
                        </li>
                        <li class="mb-2">
                            <strong>Separate rooms.</strong> Somewhere to work that is not the end of
                            the bed, and a bedroom door that closes.
                        </li>
                        <li class="mb-2">
                            <strong>A monthly rate</strong>, not a nightly one that spikes with local
                            events and beach season.
                        </li>
                        <li class="mb-2">
                            <strong>Yards, grills, garages and laundry</strong> &mdash; the things
                            that make a long stay feel like living rather than waiting.
                        </li>
                        <li class="mb-0">
                            <strong>One accountable owner.</strong> No front desk, no escalation path,
                            no call center.
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Live inventory ──────────────────────────────────────────── -->
    <section class="py-5 bg-light" id="inventory">
        <div class="container">
            <h2 class="mb-2">Current inventory</h2>
            <p class="text-muted mb-4">
                Live rent and availability across all <?= count($units) ?> units. Prices are monthly
                and apply to leases of six months or longer.
            </p>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Unit</th>
                            <th>Property</th>
                            <th>Layout</th>
                            <th>Sleeps</th>
                            <th>Rent</th>
                            <th>Utilities</th>
                            <th class="text-nowrap">All-in / mo</th>
                            <th>Availability</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($units as $unit):
                            $baths    = rtrim(rtrim(number_format((float) $unit['bathrooms'], 1), '0'), '.');
                            $rent     = (int) $unit['rent']['amount'];
                            // The whole reason this column exists: a rent-only table lets
                            // someone compare $1,595 against $1,975 as though they were
                            // the same kind of number. They are not.
                            $included = (bool) $unit['utilityBundle']['includedInRent'];
                            $extra    = $included ? 0 : (int) $unit['utilityBundle']['price']; ?>
                            <tr>
                                <td><?= $e($unit['shortName'] ?? $unit['name']) ?></td>
                                <td class="small text-muted"><?= $e($unit['propertyName']) ?></td>
                                <td class="small"><?= (int) $unit['bedrooms'] ?> bed / <?= $e($baths) ?> bath</td>
                                <td class="small"><?= $unit['sleeps'] ? (int) $unit['sleeps'] : '&mdash;' ?></td>
                                <td>$<?= number_format($rent) ?></td>
                                <td class="small <?= $included ? '' : 'text-muted' ?>">
                                    <?= $included ? 'included' : '+$' . number_format($extra) ?>
                                </td>
                                <td class="fw-bold text-nowrap">$<?= number_format($rent + $extra) ?></td>
                                <td class="small"><?= $e($unit['availability']['label']) ?></td>
                                <td><a class="small" href="<?= $e(unitHref($unit)) ?>">Details &rarr;</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <p class="small text-muted mb-0">
                <strong>All-in</strong> is rent plus the utility bundle where the property does not
                already include it &mdash; the figure you actually pay each month. It still excludes
                one-off move-in fees, which are itemized on each unit page. Availability comes from
                our live booking calendar.
            </p>
        </div>
    </section>

    <!-- ── Where we are ────────────────────────────────────────────── -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9 text-center">
                    <h2 class="mb-3">Close to where your people work</h2>
                    <p class="lead text-muted mb-5">
                        Our properties sit near the employers that actually bring people to
                        Pensacola &mdash; the hospitals, the bases, the campuses and Navy Federal.
                    </p>
                </div>
            </div>

            <div class="row g-4">
                <?php foreach ($catalog['properties'] as $property): ?>
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-body">
                                <h3 class="h6 card-title mb-1">
                                    <a class="text-decoration-none" href="<?= $e($property['url']) ?>"><?= $e($property['name']) ?></a>
                                </h3>
                                <p class="small text-muted mb-2"><?= $e($property['address']['display'] ?? '') ?></p>
                                <?php if (!empty($property['nearby'])): ?>
                                    <ul class="list-unstyled small mb-0">
                                        <?php foreach (array_slice($property['nearby'], 0, 5) as $landmark): ?>
                                            <li class="mb-1">
                                                <?= $e($landmark['name']) ?>
                                                <span class="text-muted">&middot; <?= $e($landmark['distanceLabel'] ?? '') ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ── For housing platforms ───────────────────────────────────── -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <h2 class="mb-3">Placing at volume? Take the data.</h2>
                    <p>
                        If you are a relocation management company, a housing broker, a travel
                        healthcare agency or an insurance housing desk, you should not have to email
                        us for a rate sheet. Our entire catalog &mdash; live rent, resolved fees,
                        itemized move-in costs, day-by-day availability and the full included
                        inventory &mdash; is published as a free, public, no-key REST API.
                    </p>
                    <pre class="p-3 rounded" style="background:var(--text-dark);color:#E8EDEC;overflow-x:auto;"><code>curl <?= $e(apiEndpointUrl('pricing')) ?></code></pre>
                    <p class="mb-4">
                        There is an OpenAPI 3.1 spec for client generation, and an MCP server if you
                        are wiring this into AI tooling.
                    </p>
                    <a class="btn btn-primary" href="api.php">Read the API docs</a>
                    <a class="btn btn-outline-primary ms-2" href="<?= $e(apiEndpointUrl('openapi')) ?>">OpenAPI spec</a>
                </div>
            </div>
        </div>
    </section>

    <!-- ── FAQ ─────────────────────────────────────────────────────── -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <h2 class="mb-4">Questions from housing coordinators</h2>
                    <?php foreach ($faqs as $question => $answer): ?>
                        <h3 class="h6 fw-bold mb-1"><?= $e($question) ?></h3>
                        <p class="mb-4"><?= $e($answer) ?></p>
                    <?php endforeach; ?>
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
