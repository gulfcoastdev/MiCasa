<?php
// Tests for the shared "View unit details" call to action on unit cards.
//
//   php tests/unit-card-test.php
//
// The cards on index.php and listing.php are rendered client-side, so these are
// structural checks over the sources plus the server-rendered fallback: the CTA
// is defined ONCE, every renderer uses that definition, the styling lives with
// the other shared components, and Palmera is left alone.

require_once __DIR__ . '/harness.php';
require_once __DIR__ . '/../lib/rental-model.php';

$root      = __DIR__ . '/..';
$component = (string) file_get_contents("$root/assets/scripts/components/unit-card.js");
$mainPage  = (string) file_get_contents("$root/assets/scripts/pages/main-page.js");
$detail    = (string) file_get_contents("$root/assets/scripts/property-detail.js");
$palmera   = (string) file_get_contents("$root/assets/scripts/pages/palmera.js");
$css       = (string) file_get_contents("$root/assets/styles/custom.css");
$unitCss   = (string) file_get_contents("$root/assets/styles/unit.css");

// ─── defined once ────────────────────────────────────────────────────────────

checkContains('the shared component exists', $component, 'unitDetailsCta');
checkContains('...and is exported for the page renderers', $component, 'window.MiCasaUnitCard');
checkContains('...linking to the unit page', $component, 'unit.php?unit=');

// The markup must not be written out a second time in either renderer — that is
// how two pages drift apart.
foreach (['main-page.js' => $mainPage, 'property-detail.js' => $detail] as $name => $src) {
    checkContains("$name uses the shared component", $src, 'MiCasaUnitCard.unitDetailsCta');
    checkFalse("$name does not hand-roll the markup", str_contains($src, 'unit-details-cta__label'));
}

// ─── loaded before the renderers that call it ────────────────────────────────

foreach (['index.php' => 'assets/scripts/pages/main-page.js',
          'listing.php' => 'assets/scripts/property-detail.js'] as $page => $renderer) {
    $html = (string) file_get_contents("$root/$page");
    checkContains("$page loads the shared component", $html, 'components/unit-card.js');

    // Match the asset paths, not bare filenames — both files mention the
    // renderer by name in a comment well before the script tag.
    $componentAt = strpos($html, 'assets/scripts/components/unit-card.js');
    $rendererAt  = strpos($html, $renderer);
    checkTrue(
        "$page loads it before " . basename($renderer),
        $componentAt !== false && $rendererAt !== false && $componentAt < $rendererAt
    );
}

// ─── styled with the other shared components ─────────────────────────────────

checkContains('the CTA is styled in custom.css', $css, '.unit-details-cta');
checkFalse('...and not duplicated in unit.css', str_contains($unitCss, 'unit-details-cta'));

// Two presentations, one element: a full-width bar on phones, a pill from md up.
checkContains('the header grid reserves a row for the mobile bar', $css, '"cta   cta"');
checkContains('the desktop pill is scoped to the header row', $css, '.unit-card-head .unit-details-cta');
checkContains('the row tints on hover', $css, '.unit-card-head:hover');

// The long half of the label only fits the mobile bar.
checkContains('the label has a mobile-only half', $component, 'unit-details-cta__more');
checkContains('...hidden on desktop', $css, '.unit-details-cta__more { display: none; }');

// ─── the card photo is a link too ────────────────────────────────────────────

// Clicking the picture is what people try first, so it goes where the card goes.
checkContains('the shared component exposes a photo link', $component, 'unitPhotoLink');
checkContains('...and it is exported', $component, 'unitPhotoLink: unitPhotoLink');
checkContains('...styled in custom.css', $css, '.unit-card__photo');

// The renderers must use the shared wrapper rather than hand-rolling an anchor,
// for the same reason the CTA is shared: two pages drifting apart.
checkContains('property-detail.js uses the shared photo link', $detail, 'MiCasaUnitCard.unitPhotoLink');

// listing.php shows both a single image and a Bootstrap carousel depending on
// how many photos a unit has. Both presentations must be clickable.
$cardFn = substr($detail, strpos($detail, 'function renderUnitCard'));
$cardFn = substr($cardFn, 0, strpos($cardFn, "\nfunction "));
check('both the carousel slide and the lone image are wrapped', substr_count($cardFn, 'photoLink('), 2);

// Wrapping the whole carousel would make the prev/next arrows navigate away
// instead of paging, so the controls must sit outside the link — only the slide
// is wrapped before the controls appear.
$slidesEnd = strpos($cardFn, 'carousel-control-prev');
checkTrue(
    'the carousel controls stay outside the photo link',
    $slidesEnd !== false && substr_count(substr($cardFn, 0, $slidesEnd), 'photoLink(') === 1
);

// Every card already carries the CTA to the same URL; a second tab stop to the
// same destination is noise for keyboard users.
checkContains('the photo link is out of the tab order', $component, 'tabindex="-1"');

// ─── Palmera is left alone ───────────────────────────────────────────────────

// palmera.php has its own design system and its own cards.
checkFalse('palmera.js does not use the shared CTA', str_contains($palmera, 'unitDetailsCta'));
checkFalse('palmera.php does not load the component', str_contains(
    (string) file_get_contents("$root/palmera.php"), 'components/unit-card.js'
));

// ─── featured cards point at the unit, not the building ──────────────────────

// A featured card is a UNIT card — its photo, price and availability are the
// unit's — so sending "View details" to the property page dropped the visitor
// on a page about the building instead of the thing they clicked.
$featuredFn = substr($mainPage, strpos($mainPage, 'function renderFeaturedUnit'));
$featuredFn = substr($featuredFn, 0, strpos($featuredFn, '// ─── Filtering'));

checkContains('the featured card resolves a unit URL', $featuredFn, 'unitUrl');
checkFalse('...and no longer links to the property page', str_contains($featuredFn, 'listingUrl'));
checkContains('...with wording matching the card CTA', $featuredFn, 'View unit details');

// Both the image and the button go to the same place — one linking to the
// building while the other goes to the unit would be incoherent.
check('every link in the card targets the unit', substr_count($featuredFn, 'href="${unitUrl}"'), 2);

// The subtitle uses the terse label; the marketing names are 50+ characters.
checkContains('the subtitle uses shortName', $featuredFn, 'unit.shortName');

// Whatever is flagged featured must have a page to land on.
$featured = array_filter(rentalUnits(), fn($u) => $u['featured']);
checkTrue('there are featured units to render', count($featured) > 0);
foreach ($featured as $unit) {
    checkTrue("featured unit \"{$unit['id']}\" has a page", rentalUnitDetail($unit['id']) !== null);
}

// ─── works without JavaScript ────────────────────────────────────────────────

// The cards are client-rendered, so the server-rendered fallback must carry the
// same link or the unit pages are unreachable to a crawler.
require_once "$root/lib/seo-content.php";
$property = getPropertyBySlugPHP('pensacola-rebecca-street-one-bedroom');
$ssr = renderPropertyContentSSR($property);

foreach ($property['units'] as $unit) {
    checkContains("the no-JS table links to \"{$unit['id']}\"", $ssr, 'unit.php?unit=' . rawurlencode($unit['id']));
}
checkContains('...with the same wording as the card', $ssr, 'View unit details');

// ─── the link resolves ───────────────────────────────────────────────────────

// A CTA pointing at a 404 is worse than no CTA. Every unit the cards link to
// must be one unit.php can actually render.
foreach (rentalUnits() as $unit) {
    checkTrue(
        "unit.php can render \"{$unit['id']}\"",
        rentalUnitDetail($unit['id']) !== null
    );
}

testReport('unit card CTA');
