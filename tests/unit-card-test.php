<?php
// Tests for the shared descriptive call to action on unit cards.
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
checkContains('...linking to the unit page by its readable path', $component, 'unit.urlPath');

// The markup must not be written out a second time by a JS renderer — that is
// how two pages drift apart. main-page.js is not in this list any more: it
// renders nothing at all now, it only shows and hides server-rendered cards.
foreach (['property-detail.js' => $detail] as $name => $src) {
    checkContains("$name uses the shared component", $src, 'MiCasaUnitCard.unitDetailsCta');
    checkFalse("$name does not hand-roll the markup", str_contains($src, 'unit-details-cta__label'));
}
checkFalse('main-page.js renders no cards at all', str_contains($mainPage, 'unit-details-cta__label'));

// components/building-card.php writes the same CTA server-side. It takes the
// LABEL from the shared PHP helper — which tests below hold to the JS one — so
// the wording cannot drift even though the wrapper markup is written twice.
// (The second copy goes when listing.php moves onto this component too.)
$building = (string) file_get_contents("$root/components/building-card.php");
checkContains('the building card takes its descriptor from the helper', $building, 'unitDescriptor($unit)');
checkContains('...and links to the unit', $building, "\$unit['links']['unit']");
checkFalse('...with no fallback chains in it', str_contains($building, '||'));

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

// It is one of the card's buttons, not a component of its own. As a bar and
// pill it had two presentations, its own colours and its own grid row, and at
// narrow widths it read as a stray banner rather than something the card
// offered — sitting apart from the three buttons directly beneath it.
checkContains('the CTA is one of the card buttons', $css, '.unit-btn-details');
checkContains('...sharing the shape of the booking buttons', $css, ".unit-btn-apply,\n.unit-btn-details");
checkFalse('...with no bar/pill component left behind', str_contains($css, '.unit-details-cta'));
checkFalse('...and none in unit.css either', str_contains($unitCss, 'unit-details-cta'));
checkFalse('...nor a grid row reserved for it', str_contains($css, '"cta   cta"'));

// Twelve links reading "More details" would say nothing, so the descriptor
// rides in the sub-label the booking buttons already use.
checkContains('the button carries a descriptor sub-label', $component, 'unit-btn-sub');
checkContains('...built from the unit', $component, 'unitDescriptor(unit)');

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

// ─── Palmera keeps its own cards ─────────────────────────────────────────────

// palmera.php has its own design system and its own cards, so none of the
// shared card markup may leak into it.
checkFalse('palmera.js does not use the shared CTA', str_contains($palmera, 'unitDetailsCta'));
checkFalse('palmera.js does not use the shared photo link', str_contains($palmera, 'unitPhotoLink'));
checkFalse('palmera.js does not use the shared card utility strip', str_contains($palmera, 'utilityNote'));

// It does load the component, but only for utilityInfo(): what rent covers is a
// fact about the property, not a styling choice, and it must read identically on
// every page. Phrasing it again here is how the two drift apart.
$palmeraPhp = (string) file_get_contents("$root/palmera.php");
checkContains('palmera.php loads the component for the shared facts', $palmeraPhp, 'components/unit-card.js');
checkContains('palmera.js takes its utility sentence from the shared helper', $palmera, 'utilityInfo');

// ─── featured cards are server-rendered and print, nothing more ──────────────

// The card used to be built in JavaScript from the raw JSON, which meant every
// value it showed was re-derived at display time behind a chain of `||`
// defaults — a second implementation of resolutions lib/rental-model.php had
// already made. It is now one PHP partial fed a rentalUnitDetail() record.
$card = (string) file_get_contents("$root/components/featured-card.php");

checkContains('the card prints the resolved address', $card, "\$unit['address']['display']");
checkContains('...the resolved rent', $card, "\$unit['rent']['amount']");
checkContains('...the resolved availability label', $card, "\$unit['availability']['label']");
checkContains('...and links to the unit, not the building', $card, "\$unit['links']['unit']");

// The point of the partial: no decisions in it. A `||` here is a fallback that
// belongs upstream in the model, or a field that belongs in the data.
checkFalse('the card contains no fallback chains', str_contains($card, '||'));
checkFalse('...and does not re-read raw property-data.json', str_contains($card, 'propertyVideoTour'));

// index.php renders it server-side, so a crawler sees the cards without JS.
$index = (string) file_get_contents("$root/index.php");
checkContains('index.php renders the cards server-side', $index, "include 'components/featured-card.php'");

// The JS that used to build these is gone rather than left dormant.
checkFalse('main-page.js no longer builds featured cards', str_contains($mainPage, 'renderFeaturedUnit'));
checkFalse('...and no longer collects them', str_contains($mainPage, 'getFeaturedUnits'));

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
    checkContains("the no-JS table links to \"{$unit['id']}\"", $ssr, 'href="/' . $unit['urlPath'] . '"');
}
// Descriptive anchors, and the SERVER wording must equal the CLIENT wording —
// two renderers describing the same link differently is how a page ends up with
// "View unit details" in the crawlable HTML and something else for visitors.
foreach ($property['units'] as $unit) {
    checkContains("the no-JS table describes \"{$unit['id']}\"", $ssr, unitLinkLabel($unit));
}
checkFalse('...and no generic anchor survives', str_contains($ssr, 'View unit details'));

// The PHP and JS descriptors must agree, unit by unit, against the real data.
$componentJs = (string) file_get_contents("$root/assets/scripts/components/unit-card.js");
checkContains('the JS mirrors unitDescriptor()', $componentJs, 'function unitDescriptor');
checkContains('...and unitLinkLabel()', $componentJs, 'function unitLinkLabel');
foreach ([1 => 'apartment', 2 => 'home', 3 => 'home'] as $beds => $word) {
    check(
        "a {$beds}-bedroom unit is described as a {$word}",
        unitDescriptor(['bedrooms' => $beds]),
        "{$beds}-bedroom {$word}"
    );
}

// ─── what the rent does and does not cover ───────────────────────────────────

// A rent that quietly excludes $300/mo of power and water is the surprise that
// loses a tenant at signing. Every property that bills utilities separately must
// say so, name the price, and say it the same way everywhere.
foreach (rentalCatalog()['properties'] as $p) {
    $billing = utilityBilling($p['utilityBundle']);
    checkTrue("\"{$p['id']}\" states how utilities are billed", $billing !== null);
    if (!$billing || $billing['included']) continue;

    checkContains("...\"{$p['id']}\" says they are not included", $billing['short'], 'not included');
    checkContains("...and names the extra cost", $billing['short'], '$' . number_format($billing['price']));
    // The short form is what badges and price caveats show. If it can drop the
    // price, "utilities not included" degrades back into a shrug.
    checkTrue("...in the short form too", str_contains($billing['short'], '$'));
    checkContains("...and the full form agrees with it", $billing['full'], $billing['short']);
}

// One phrasing, one place. The old copy advertised "Utility bundle available",
// which reads as a perk rather than a cost the advertised rent excludes.
// main-page.js is absent deliberately: the featured card was its only caller of
// the helper, and that card is now components/featured-card.php, which takes the
// utility FACT from the view model instead of re-deriving it here.
foreach (['property-detail.js' => $detail,
          'palmera.js' => $palmera] as $name => $src) {
    checkContains("$name takes its utility wording from the helper", $src, 'utilityInfo');
    checkFalse("$name does not phrase it again", str_contains($src, 'utilitiesIncluded'));
    checkFalse("$name drops the old ambiguous copy", str_contains($src, 'bundle available'));
}

// The PHP surfaces read the same helper rather than mirroring the sentence.
$unitPhp = (string) file_get_contents("$root/unit.php");
$seoPhp  = (string) file_get_contents("$root/lib/seo-content.php");
checkContains('unit.php uses the shared billing helper', $unitPhp, 'utilityBilling(');
checkContains('the no-JS path uses it too', $seoPhp, 'utilityBilling(');

// The caveat has to ride with the headline figure — that is the number people
// remember, and a disclosure further down the page arrives too late.
$detailHtml = renderUnitPage('yacht-harbor-a');
checkContains('the unit page states it beside the rent', $detailHtml,
    'Utilities are not included but available for an additional $300/mo');
checkContains('...and in the fee table', $detailHtml, 'Utilities (not included)');

// A property whose rent DOES cover utilities must not inherit the caveat.
$includedHtml = renderUnitPage('rebecca-unit-a');
checkContains('an all-inclusive unit says so', $includedHtml, 'All utilities included in rent');
checkFalse('...and carries no not-included caveat',
    str_contains($includedHtml, 'Utilities are not included'));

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
