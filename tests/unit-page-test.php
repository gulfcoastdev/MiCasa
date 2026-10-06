<?php
// Tests for unit.php — the unit detail page implementing the Claude Design
// "Unit Page" design.
//
//   php tests/unit-page-test.php
//
// Renders the page in-process (no server) by capturing its output, so this runs
// in the same offline suite as everything else.
//
// The central rule under test: the design shipped with mock fee figures
// ($1,595 deposit, $50 application, $100 cleaning, a $3,340 total) and two
// lines that contradict the property record ("internet billed separately",
// "pets not permitted"). None of that may reach a rendered page — the real fee
// data is undisclosed, and inventing charges misinforms prospective tenants.

require_once __DIR__ . '/harness.php';
require_once __DIR__ . '/../lib/rental-model.php';

// renderUnitPage() lives in harness.php — more than one suite renders the page.

$units = rentalUnits();
if (!$units) {
    echo "     note: no units loaded, cannot render\n";
    testReport('unit page');
}

$unitId = 'rebecca-unit-a';
$unit   = rentalUnitDetail($unitId);
$html   = renderUnitPage($unitId);

// ─── structure ───────────────────────────────────────────────────────────────

checkContains('renders a document', $html, '<!DOCTYPE html>');
checkContains('the unit name is the heading', $html, $unit['name']);
checkContains('the address is shown', $html, $unit['property']['address']['display']);
checkContains('the rent is shown', $html, number_format((int) $unit['rent']['amount']));

foreach (['About this unit', "What's included", 'Pricing &amp; fees', 'The neighborhood'] as $heading) {
    checkContains("section \"$heading\" is present", $html, $heading);
}
checkContains('the booking sidebar is present', $html, 'id="book"');
checkContains('the map component is embedded', $html, 'micasa-map');
checkContains('the closing band is present', $html, 'Interested in another unit');

// ─── uses the site's design system, not a parallel one ───────────────────────

// The page must be built on the existing system: Bootstrap for layout, custom.css
// for tokens and components. The first version of this page reimplemented both,
// duplicating the colour tokens and the buttons under new names.
checkContains('Bootstrap is loaded, as on listing.php', $html, 'bootstrap@5.3.3');
checkContains('custom.css is loaded', $html, 'assets/styles/custom.css');
checkContains('the page-specific layout sheet is loaded', $html, 'assets/styles/unit.css');
checkContains('the shared site header is used', $html, 'navbar');

// Existing components, reused rather than rebuilt.
foreach ([
    'unit-btn'        => 'the shared button base',
    'unit-btn-apply'  => 'the apply button',
    'unit-btn-airbnb' => 'the Airbnb button',
    'amenity-badge'   => 'the amenity chip',
    'unit-card'       => 'the shared unit card (components/unit-row.php)',
    'unit-avail'      => 'the availability treatment',
] as $class => $what) {
    checkContains("reuses $what (.$class)", $html, $class);
}

// The stylesheet must not fork the palette — every colour comes from custom.css.
$unitCss = (string) file_get_contents(__DIR__ . '/../assets/styles/unit.css');
checkFalse('unit.css declares no colour tokens of its own', (bool) preg_match('/--u-[a-z-]+\s*:/', $unitCss));
checkFalse('unit.css does not redefine :root variables', str_contains($unitCss, ':root'));
checkTrue('unit.css consumes the shared tokens', str_contains($unitCss, 'var(--primary-color)'));

// ─── breadcrumb ──────────────────────────────────────────────────────────────

// Property names are written for search — the longest runs past 50 characters —
// so the trail must truncate rather than wrap to three lines on a phone.
$longest = renderUnitPage('yacht-harbor-b');
checkContains('the trail collapses on small screens', $longest, 'breadcrumb--collapse');
checkContains('the long crumb is marked for truncation', $longest, 'breadcrumb-item--long');
checkContains('...and keeps the full name in a title attribute', $longest, 'title="Harbor Villas 2BR/1BA');

// Breadcrumb styling belongs with the other Bootstrap overrides, not in a
// page-local sheet.
$customCss = (string) file_get_contents(__DIR__ . '/../assets/styles/custom.css');
checkContains('breadcrumbs are styled in custom.css', $customCss, '.breadcrumb-item--long');
checkFalse('...and not duplicated in unit.css', str_contains(
    (string) file_get_contents(__DIR__ . '/../assets/styles/unit.css'), '.breadcrumb'
));

// Structured data keeps the real names — a crawler wants the full title even
// though the visible crumb is clipped.
checkContains('JSON-LD carries the untruncated property name', $longest, 'BreadcrumbList');

// ─── no invented money ───────────────────────────────────────────────────────

// The rule is that a figure on the page traces back to the data — not that any
// particular fee is undisclosed. Both directions are asserted, so filling in a
// fee (or clearing one) exercises the test rather than breaking it.
foreach (['securityDeposit', 'applicationFee', 'cleaningFee'] as $key) {
    $fee = $unit['fees'][$key];
    if ($fee['disclosed']) {
        checkContains("\"$key\" renders its published amount", $html, '$' . number_format($fee['amount']));
    } else {
        checkContains("\"$key\" is undisclosed and reads as \"Contact us\"", $html, 'Contact us');
    }
}
checkFalse('no fee is rendered as $0', str_contains($html, '>$0<'));

// The specific figures from the design mock must not appear.
foreach (['$3,340', '$65/mo', '20% month-to-month', 'veteran discount'] as $mock) {
    checkFalse("the mock value \"$mock\" did not leak through", str_contains($html, $mock));
}

// The total is first month + everything else due at signing, and appears only
// when every one of those parts is disclosed.
$moveIn = $unit['moveInCost'];
if ($moveIn['complete']) {
    check(
        'the move-in total sums exactly what is due at signing',
        $moveIn['total'],
        array_sum(array_column($moveIn['dueAtMoveIn'], 'amount'))
    );
    checkContains('...and the page shows it', $html, '$' . number_format($moveIn['total']));
} else {
    check('an incomplete total is not summed', $moveIn['total'], null);
    checkContains('...and the page says so', $html, 'Contact us for a full quote');
}

// A partial sum would read as a real quote and understate the cost, so the
// undisclosed path must hold whether or not any real unit is in that state.
$bare = ['id' => 'synthetic', 'rent' => 1000, 'images' => []];
$partial = unitMoveInCost([
    'id'   => 'synthetic-property',
    'fees' => [
        'currency'        => 'USD',
        'securityDeposit' => ['amount' => 750, 'basis' => 'flat', 'dueAt' => 'lease_signing'],
        'applicationFee'  => ['amount' => null, 'basis' => 'per_adult', 'dueAt' => 'application'],
        'cleaningFee'     => ['amount' => 150, 'basis' => 'flat', 'dueAt' => 'move_out'],
        'petFee'          => ['amount' => null, 'basis' => 'flat', 'dueAt' => 'lease_signing'],
    ],
], $bare);
check('one undisclosed fee makes the total unquotable', $partial['total'], null);
check('...and it names what is missing', $partial['undisclosed'], ['applicationFee']);

// A cleaning fee billed at move-out is owed, but not to get the keys.
$keys = array_column($partial['dueAtMoveIn'], 'key');
checkFalse('a move-out cleaning fee is not part of the move-in cost', in_array('cleaningFee', $keys, true));
checkFalse('...nor is the conditional pet fee', in_array('petFee', $keys, true));

// ─── the gallery is shared with listing.php ──────────────────────────────────

// listing.php dropped its hero banner for this same gallery, so the viewer
// markup, its stylesheet and its script are defined once and used twice.
$listing     = (string) file_get_contents(__DIR__ . '/../listing.php');
$unitSource  = (string) file_get_contents(__DIR__ . '/../unit.php');
$galleryJs   = (string) file_get_contents(__DIR__ . '/../assets/scripts/unit-gallery.js');
$detailJs    = (string) file_get_contents(__DIR__ . '/../assets/scripts/property-detail.js');
$galleryCss  = (string) file_get_contents(__DIR__ . '/../assets/styles/unit.css');

checkTrue('the viewer lives in a component', is_file(__DIR__ . '/../components/photo-viewer.php'));
foreach (['unit.php' => $unitSource, 'listing.php' => $listing] as $name => $src) {
    checkContains("$name includes the viewer component", $src, "components/photo-viewer.php");
    // The id is what unit-gallery.js looks for; hand-rolling it in a page is how
    // the two would drift.
    checkFalse("$name does not inline the viewer markup", str_contains($src, 'id="unitpage-viewer"'));
}
checkContains('listing.php loads the gallery stylesheet', $listing, 'assets/styles/unit.css');

// The script must be parsed before property-detail.js, which calls into it.
$galleryAt = strpos($listing, 'assets/scripts/unit-gallery.js');
$detailAt  = strpos($listing, 'assets/scripts/property-detail.js');
checkTrue('listing.php loads the gallery script before the renderer',
    $galleryAt !== false && $detailAt !== false && $galleryAt < $detailAt);

// unit.php's tiles are server-rendered, so the script self-starts; listing.php's
// are not, so the renderer starts it once the markup exists.
checkContains('the gallery script exposes an entry point', $galleryJs, 'window.MiCasaUnitGallery');
checkContains('...and still self-starts for server-rendered tiles', $galleryJs, "\n  init();");
checkContains('the renderer starts it after writing the tiles', $detailJs, 'MiCasaUnitGallery.init');

// The banner is gone — including the video variant, which no property used.
foreach (['renderHeroCarousel', 'renderHeroVideo', 'hero-section', 'hero-overlay'] as $banner) {
    checkFalse("listing.php no longer renders \"$banner\"", str_contains($detailJs, $banner));
}
checkContains('the property page renders the shared gallery instead', $detailJs, 'unitpage-gallery');

// A gallery of one or two photos is a single row, so the hero tile must not
// span two — the implicit second row doubled the height it declares.
checkContains('the collapsed gallery does not span two rows', $galleryCss,
    '.unitpage-gallery--pair .unitpage-shot--hero { grid-row: auto; }');

// ─── no contradicting the property record ────────────────────────────────────

// Rebecca Street includes utilities in the rent. The design's "internet billed
// separately" line would tell a tenant the opposite.
checkTrue('utilities are included at this property', $unit['utilityBundle']['includedInRent']);
checkContains('...and the page says Included', $html, 'Included');
checkFalse('...and does not bill internet separately', str_contains($html, 'billed separately'));

// The design said "Not permitted at this unit"; the record says otherwise.
checkContains('the real pet policy is shown', $html, $unit['property']['policies']['pets']);
checkFalse('the mock pet policy did not leak', str_contains($html, 'Not permitted at this unit'));

// ─── availability comes from the live calendar ───────────────────────────────

checkContains('the availability label is rendered', $html, $unit['availability']['label']);
// The design hardcoded "Aug 16, 2026"; the real date is whatever Hospitable says.
checkFalse('the mock availability date did not leak', str_contains($html, 'Aug 16, 2026'));

// ─── distances stay honest ───────────────────────────────────────────────────

if ($unit['property']['nearby']) {
    checkContains('nearby distances are qualified as straight-line', $html, 'straight-line');
    $approximate = array_filter(
        array_slice($unit['property']['nearby'], 0, 4),
        fn($n) => $n['approximate']
    );
    foreach ($approximate as $n) {
        checkContains("approximate landmark \"{$n['name']}\" is flagged", $html, 'approx.');
    }
}

// ─── every photo is reachable ────────────────────────────────────────────────

// Regression: the first version hid photos 2 and 3 below 992px with
// `display: none`. They were unreachable on exactly the devices most people
// browse on — the gallery silently lost photos on mobile. Every photo in the
// data must now render a tile, on every unit.
foreach ($units as $u) {
    $page  = renderUnitPage($u['id']);
    $tiles = substr_count($page, 'class="unitpage-shot ');
    check("\"{$u['id']}\" renders one tile per photo", $tiles, count($u['media']['images']));
}

// And nothing may hide a gallery tile at any breakpoint.
$unitCssRules = (string) file_get_contents(__DIR__ . '/../assets/styles/unit.css');
checkFalse(
    'no breakpoint hides gallery tiles',
    (bool) preg_match('/\.unitpage-(shot|gallery|thumbs)[^{}]*\{[^}]*display:\s*none/i', $unitCssRules)
);

$many      = renderUnitPage('yacht-harbor-b');
// Derived, not hardcoded: curating the photo set is routine, and a test that
// pins the count fails on the edit rather than on the behaviour it guards.
$manyCount = count(rentalUnitDetail('yacht-harbor-b')['media']['images']);
checkFalse('a full gallery is not in solo mode', str_contains($many, 'unitpage-gallery--solo'));
checkContains('...and does render thumbnails', $many, 'unitpage-thumbs');
checkContains("...and offers \"View all $manyCount photos\"", $many, "View all $manyCount photos");

// Every photo carries its own alt text — an unlabelled photo is invisible to a
// screen reader, and a generic repeated label is barely better.
$alts = [];
preg_match_all('/<img src="[^"]*unitpage[^"]*"[^>]*alt="([^"]*)"/', $many, $alts);
$detail = rentalUnitDetail('yacht-harbor-b');
foreach ($detail['media']['images'] as $photo) {
    checkTrue('photo alt is non-empty', is_string($photo['alt']) && trim($photo['alt']) !== '');
}
$altTexts = array_column($detail['media']['images'], 'alt');
check('alt text is not a repeated placeholder', count(array_unique($altTexts)), count($altTexts));

// ─── search-result metadata fits ─────────────────────────────────────────────

// Regression: the title was built from unit.name, and the Hospitable rename made
// that 50+ characters on its own — every unit title ran to ~106 and was cut off
// in results. shortName is what that field exists for.
foreach ($units as $u) {
    $page = renderUnitPage($u['id']);
    preg_match('/<title>(.*?)<\/title>/s', $page, $m);
    $title = html_entity_decode(trim($m[1] ?? ''));
    // Owner's format (2026-10-05): keywords first, unit last — "Furnished 2BR
    // Near UWF Pensacola | Laundry | Fenced Yard | 4969". Past ~60 characters a
    // result truncates; the cap keeps any loss to the unit tag.
    checkTrue("title for \"{$u['id']}\" is the hand-written seoTitle", $title === $u['seoTitle']);
    checkTrue("...and stays reasonable (" . mb_strlen($title) . ' chars)', mb_strlen($title) <= 65);

    preg_match('/name="description" content="([^"]*)"/', $page, $m);
    $desc = html_entity_decode(trim($m[1] ?? ''));
    checkTrue("description for \"{$u['id']}\" fits (" . mb_strlen($desc) . ' chars)', mb_strlen($desc) <= 160);
}

// "Furnished" is the term people search alongside "Pensacola", so every unit
// title leads with it.
foreach ($units as $u) {
    checkTrue("title for \"{$u['id']}\" leads with Furnished", str_starts_with($u['seoTitle'], 'Furnished '));
}

// ─── the hero image is not lazy-loaded ───────────────────────────────────────

// The first gallery photo IS the Largest Contentful Paint element. Lazy-loading
// it delays the metric it defines.
$gallery = renderUnitPage('yacht-harbor-b');
check('exactly one image is eager', substr_count($gallery, 'loading="eager"'), 1);
check('...and flagged high priority', substr_count($gallery, 'fetchpriority="high"'), 1);
// Gallery photos minus the eager hero, plus the booking card's thumbnail.
checkTrue('every other photo stays lazy', substr_count($gallery, 'loading="lazy"') === ($manyCount - 1) + 1);

// The eager one must be the hero, not an arbitrary tile.
$firstShot = rentalUnitDetail('yacht-harbor-b')['media']['images'][0]['path'];
preg_match('/<img[^>]*loading="eager"[^>]*>/', $gallery, $m);
checkContains('the eager image is the first photo', $m[0] ?? '', str_replace('.webp', '-600.webp', $firstShot));

// ─── image URLs are relative on the page, absolute off it ────────────────────

// Regression: media.images carried only an absolute URL, so every <img src>
// pointed at production. Photos that existed locally but were not yet deployed
// rendered as broken images in dev and staging.
preg_match_all('/<img src="([^"]+)"/', $many, $srcs);
foreach ($srcs[1] as $src) {
    checkFalse("page image \"$src\" is not an absolute URL", str_starts_with($src, 'http'));
}
preg_match_all('/data-full="([^"]+)"/', $many, $fulls);
foreach ($fulls[1] as $src) {
    checkFalse("lightbox target \"$src\" is not an absolute URL", str_starts_with($src, 'http'));
}

// Off-site consumers cannot resolve a relative path, so these must stay absolute.
preg_match('/og:image" content="([^"]+)"/', $many, $og);
checkTrue('og:image is absolute', isset($og[1]) && str_starts_with($og[1], 'https://'));

$detailForUrls = rentalUnitDetail('yacht-harbor-b');
foreach (array_slice($detailForUrls['media']['images'], 0, 3) as $photo) {
    checkTrue('the model exposes a relative path', !str_starts_with($photo['path'], 'http'));
    checkTrue('...and an absolute src alongside it', str_starts_with($photo['src'], 'https://'));
    checkTrue('...that point at the same file', str_ends_with($photo['src'], $photo['path']));
}

// ─── modal gallery ───────────────────────────────────────────────────────────

checkContains('the viewer dialog is present', $many, 'id="unitpage-viewer"');
checkContains('the viewer is a modal dialog', $many, 'aria-modal="true"');
checkContains('the viewer has previous/next controls', $many, 'unitpage-viewer__nav--prev');
checkContains('the viewer has a thumbnail strip', $many, 'unitpage-viewer__strip');
checkContains('the gallery script is loaded', $many, 'unit-gallery.js');

// Each tile carries its index so the viewer opens on the photo that was clicked.
// The "view all" button reuses index 0, so the distinct set is one per photo.
preg_match_all('/data-index="(\d+)"/', $many, $indices);
$tileIndices = array_map('intval', array_values(array_unique($indices[1])));
sort($tileIndices);
check('tiles are indexed 0..n, one per photo', $tileIndices, range(0, $manyCount - 1));

// ─── video tour ──────────────────────────────────────────────────────────────

// 10 of 12 units have a walkthrough, either their own or the property's.
$withVideo = renderUnitPage('rebecca-unit-a');
checkContains('a prominent video section is rendered', $withVideo, 'unitpage-video');
checkContains('...with a call to action', $withVideo, 'Take the video tour');
checkContains('...opening the shared site modal', $withVideo, 'openVideoTour(');
checkContains('...which is included on the page', $withVideo, 'videoTourModal');
checkContains('...and its script is loaded', $withVideo, 'video-modal.js');

// The unit's own tour wins over the property's. The URL is json_encoded into an
// onclick attribute, so compare on the video id rather than the whole string.
$ownVideo = rentalUnitDetail('rebecca-unit-a')['media']['videoTour'];
checkContains('the unit\'s own video is used when it has one', $withVideo, basename($ownVideo));
checkFalse(
    '...rather than the property tour',
    str_contains($withVideo, basename(rentalProperty('rebecca-street')['media']['videoTour']))
);

// Falls back to the property tour when the unit has none.
$fallback = rentalUnitDetail('gadsden-1810');
check('this unit genuinely has no video of its own', $fallback['media']['videoTour'], null);
$page = renderUnitPage('gadsden-1810');
checkContains('...so the property tour is offered instead', $page, 'unitpage-video');
checkContains('...labelled as the property tour', $page, 'Property Tour');

// With neither, the section is dropped rather than showing a dead player.
$noVideo = rentalUnitDetail('gadsden-duplex-a');
check('this unit has no video', $noVideo['media']['videoTour'], null);
check('...and its property has none either', $noVideo['property']['media']['videoTour'], null);
checkFalse('...so no video section is rendered', str_contains(renderUnitPage('gadsden-duplex-a'), 'unitpage-video'));

// ─── identifiers and 404 ─────────────────────────────────────────────────────

// Every unit must render at its readable URL.
foreach ($units as $u) {
    $page = renderUnitPage($u['id']);
    checkContains("unit \"{$u['id']}\" renders", $page, $u['name']);
    checkFalse("unit \"{$u['id']}\" is not a 404", str_contains($page, 'Unit not found'));
}

checkContains('a unit is reachable by slug', renderUnitPage($units[0]['slug']), $units[0]['name']);
checkContains('an unknown unit renders a not-found page', renderUnitPage('no-such-unit'), 'Unit not found');
checkContains('...which is marked noindex', renderUnitPage('no-such-unit'), 'noindex');

// ─── escaping ────────────────────────────────────────────────────────────────

// The identifier is echoed back on the not-found page.
$injected = renderUnitPage('"><script>alert(1)</script>');
checkFalse('the requested id is escaped, not executed', str_contains($injected, '<script>alert(1)</script>'));

// ─── Garage is per unit ──────────────────────────────────────────────────────
//
// The claim that must not slip: at Downtown Palmera three homes have a garage
// and 1812 does not. A property-level answer would promise one tenant parking
// they are not getting, so this is asserted per unit and on BOTH answers —
// stating it only when true leaves the reader to infer "no" from silence.

check('1810 has a garage', rentalUnitDetail('gadsden-1810')['garage'], true);
check('1812 does NOT', rentalUnitDetail('gadsden-1812')['garage'], false);
check('1816 has a garage', rentalUnitDetail('gadsden-1816')['garage'], true);
check('1818 has a garage', rentalUnitDetail('gadsden-1818')['garage'], true);

$has = renderUnitPage('gadsden-1810');
$not = renderUnitPage('gadsden-1812');
checkContains('a unit with a garage says so in its facts line', $has, '&middot; garage');
checkContains('...and carries the badge', $has, 'Garage included');
checkContains('a unit without one says so explicitly', $not, '&middot; no garage');
checkFalse('...and carries no garage badge', str_contains($not, 'Garage included'));

// Every unit answers the question one way or the other.
foreach ($units as $u) {
    $page = renderUnitPage($u['id']);
    checkTrue("unit \"{$u['id']}\" states its garage either way",
        str_contains($page, '&middot; garage') || str_contains($page, '&middot; no garage'));
}

// ─── A unit's address is its own ─────────────────────────────────────────────
//
// 1810 W Gadsden is the COMMUNITY's address. Showing it on 1812's page — on the
// page and in the JSON-LD a crawler reads — puts the wrong house number in front
// of a tenant and in the search result.

foreach (['gadsden-1810' => '1810', 'gadsden-1812' => '1812',
          'gadsden-1816' => '1816', 'gadsden-1818' => '1818',
          'yacht-harbor-a' => '4969', 'yacht-harbor-b' => '4971'] as $id => $number) {
    $u = rentalUnitDetail($id);
    check("\"$id\" carries its own house number", $u['address']['number'], $number);
    checkContains("...in its display line", $u['address']['display'], $number . ' ');
    checkContains("...and on its page", renderUnitPage($id), $u['address']['display']);

    // The structured data must agree with the visible page.
    $ld = jsonLdCanonicalUnit($u);
    checkContains("...and in its JSON-LD", $ld['address']['streetAddress'], $number . ' ');
}

// Units that genuinely share one building keep the shared address.
foreach (['rebecca-unit-a' => '1625', 'gadsden-duplex-a' => '1918'] as $id => $number) {
    check("\"$id\" shares its building address", rentalUnitDetail($id)['address']['number'], $number);
}

// ─── Community sections ──────────────────────────────────────────────────────
//
// Driven by the property's `community` block, not by a property id written into
// unit.php — a second community gains these sections by getting artwork.

checkContains('a community unit page shows the floor plan', $has, 'id="floorplan"');
checkContains('...and the site layout', $has, 'id="layout"');
checkContains('...naming which units have a garage', $has, '1810, 1816 and 1818');
checkContains('...and which does not', $has, '1812 uses the shared rear parking');

$plain = renderUnitPage('rebecca-unit-a');
checkFalse('a property with no community artwork shows no floor plan',
    str_contains($plain, 'id="floorplan"'));
checkFalse('...and no site layout', str_contains($plain, 'id="layout"'));

// The same components render on palmera.php, so neither page can drift. Their
// images must be root-relative or they 404 from a unit URL one directory deep.
foreach (['floorplan.jpeg', 'site-layout.jpg'] as $img) {
    checkContains("the community artwork \"$img\" is root-relative", $has, '/assets/images/palmera/' . $img);
    checkFalse("...and never bare-relative", str_contains($has, '"assets/images/palmera/' . $img));
}

// ─── sitemap ─────────────────────────────────────────────────────────────────

require_once __DIR__ . '/../lib/sitemap.php';
$sitemap = buildSitemapXml();
// The sitemap must list the CANONICAL url, not one that redirects to it — a
// sitemap of 301s is a sitemap of addresses the site itself says are stale.
foreach ($units as $u) {
    checkContains("the sitemap lists \"{$u['id']}\"", $sitemap, '<loc>' . $u['url'] . '</loc>');
    checkFalse("...and not its legacy URL", str_contains($sitemap, 'unit.php?unit=' . rawurlencode($u['id'])));
}

testReport('unit page');
