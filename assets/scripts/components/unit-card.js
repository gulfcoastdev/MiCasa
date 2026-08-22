// Shared unit-card pieces.
//
// Defined once here and used by every page that lists units — index.php via
// pages/main-page.js and listing.php via property-detail.js — so the markup for
// a unit cannot drift between them. lib/seo-content.php renders the same call to
// action server-side for crawlers and the no-JS path.
//
// Palmera builds its own cards — palmera.php has its own design system — but it
// loads this file for utilityInfo(), so the one sentence about what rent does
// and does not cover is identical on every page.
//
// Loaded as a plain script (no modules anywhere in this project), so it hangs
// its exports off window.

(function () {
  'use strict';

  function escapeAttr(value) {
    return String(value === null || value === undefined ? '' : value)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  // Canonical URL for a unit's own page. Mirrors unitCanonicalUrl() in
  // lib/rental-model.php — relative, so it works on any host.
  //
  // urlPath is joined onto the unit server-side by getPropertyStore(), so this
  // reads the same value PHP does rather than re-deriving it. The query form is
  // the fallback for a record without one; it still resolves, via a 301.
  function unitUrl(unit) {
    return unit.urlPath
      ? unit.urlPath.split('/').map(encodeURIComponent).join('/')
      : 'unit.php?unit=' + encodeURIComponent(unit.id);
  }

  // "1-bedroom furnished apartment" / "3-bedroom furnished home".
  //
  // Mirrors unitDescriptor() in lib/seo-content.php — the server-rendered
  // anchor and this one must read identically, and tests/unit-card-test.php
  // fails if they drift. Matches unit.php's own convention: one bedroom is an
  // apartment, more than one is a home.
  function unitDescriptor(unit) {
    var beds = Number(unit && unit.bedrooms) || 0;
    if (!beds) return 'furnished rental';
    return beds + '-bedroom furnished ' + (beds === 1 ? 'apartment' : 'home');
  }

  // The anchor for a link to one unit's page.
  function unitLinkLabel(unit) {
    return 'View ' + unitDescriptor(unit);
  }

  // The call to action on a unit card.
  //
  // One element, two presentations, no duplicated markup: CSS turns it into a
  // full-width tappable bar on phones and an inline pill in the row on desktop.
  // It is a real <a>, so it is keyboard-reachable, opens in a new tab on
  // middle-click, and works with JavaScript disabled.
  //
  // The label says what is on the other end rather than "View unit details",
  // which was identical on all twelve links and told a reader — or a search
  // engine ranking the page — nothing at all.
  function unitDetailsCta(unit) {
    if (!unit || !unit.id) return '';
    return (
      '<a class="unit-details-cta" href="' + escapeAttr(unitUrl(unit)) + '">' +
        '<span class="unit-details-cta__label">' + escapeAttr(unitLinkLabel(unit)) +
          '<span class="unit-details-cta__more"> in Pensacola — photos &amp; fees</span>' +
        '</span>' +
        '<span class="unit-details-cta__chevron" aria-hidden="true">›</span>' +
      '</a>'
    );
  }

  // Wraps a card's photo in a link to that unit's page — clicking the picture
  // is the thing people try first, so it should go where the card goes.
  //
  // Kept out of the tab order: the card already carries a "View unit details"
  // link to the same URL, and a second tab stop to the same place is noise.
  // The image keeps its alt text, so it still reads normally to a screen reader.
  // Returns the markup untouched if there is no unit to link to.
  //
  // `modifier` adds a second class for callers that need different sizing from
  // the same link — the home page's small square thumb versus the full-width
  // photo on a property page.
  function unitPhotoLink(unit, innerHtml, modifier) {
    // Nothing to link to. The photo still renders, but a caller that asked for
    // a sized variant must still get the sizing — an unwrapped <img> in a fixed
    // grid column renders at its natural size and blows the row apart.
    if (!unit || !unit.id) {
      return modifier ? '<span class="' + modifier + '">' + innerHtml + '</span>' : innerHtml;
    }
    var cls = 'unit-card__photo' + (modifier ? ' ' + modifier : '');
    return (
      '<a class="' + cls + '" href="' + escapeAttr(unitUrl(unit)) + '" tabindex="-1">' +
        innerHtml +
      '</a>'
    );
  }

  // A small square photo of the unit, for the compact rows on the home page.
  //
  // Falls back to the property's own image when a unit has no photos of its
  // own, because a row with a gap where every sibling has a picture reads as a
  // broken image rather than a design choice. Returns '' when there is no
  // picture at all, so the caller renders the row without a hole in it.
  //
  // Dimensions are on the element as well as in CSS: without them the row
  // reflows as each thumbnail arrives, which on a list of twelve units is a
  // visible jolt on every page load.
  function unitThumb(unit, property) {
    var images = (unit && unit.images && unit.images.length) ? unit.images : [];
    var src = images[0] || (property && property.image) || '';
    if (!src) return '';

    // shortName first: "Unit A" is what the row is labelled, and the marketing
    // name runs past 50 characters as alt text.
    var alt = (unit && (unit.shortName || unit.name)) || 'Unit';

    var img =
      '<img src="' + escapeAttr(src) + '" alt="' + escapeAttr(alt) + '"' +
      ' width="128" height="96" loading="lazy" decoding="async">';

    return unitPhotoLink(unit, img, 'unit-card__thumb');
  }

  // How a property's utilities are billed, in one canonical phrasing.
  //
  // The "not included" case is the one that must never be ambiguous. An
  // advertised rent that quietly excludes $300/mo of power and water is exactly
  // the surprise that loses a tenant at signing, so this always leads with
  // "Utilities not included" and names what the optional bundle costs — rather
  // than only advertising that a bundle exists, which reads like a perk.
  // Mirrors utilityBilling() in lib/rental-model.php.
  //
  // Returns null when the property discloses nothing either way, so callers can
  // omit the line entirely rather than print a half-fact.
  //
  // `short` is the whole fact in one sentence and is what every surface shows —
  // badge, price caveat, card line. `full` appends what the bundle covers, for
  // the places with room for it. They never disagree, because a short form that
  // drops the price is how "utilities not included" turns back into a shrug.
  function utilityInfo(property) {
    var bundle = (property && property.utilityBundle) || {};
    var list = (bundle.includes || []).join(', ');
    // palmera.php loads this file without formatters.js, so the fallback still
    // has to group thousands — "$1200/mo" reads as a typo.
    var money = window.formatCurrency
      || function (n) { return '$' + Number(n).toLocaleString('en-US'); };

    if (bundle.utilitiesIncluded) {
      return {
        included: true,
        price: null,
        short: 'All utilities included in rent',
        full: 'All utilities included in rent' + (list ? ' — ' + list : ''),
      };
    }
    if (!bundle.price) return null;
    var short = 'Utilities are not included but available for an additional '
              + money(bundle.price) + '/mo';
    return {
      included: false,
      price: bundle.price,
      short: short,
      full: short + (list ? ' (covers ' + list + ')' : ''),
    };
  }

  // What a unit ACTUALLY costs per month: rent plus the utility bundle, for the
  // properties whose advertised rent excludes it.
  //
  // Returns null — meaning "there is no second number worth showing" — when
  // utilities are already inside the rent (the advertised figure is the whole
  // cost), when nothing is disclosed either way, or when either number is
  // missing. A caller can render the result unconditionally.
  //
  // Mirrors apiPriceRange() in lib/api.php, which draws the same distinction for
  // the API and the corporate page. Both exist because $1,595 with utilities and
  // $1,975 without are not comparable numbers, and showing only the advertised
  // rent invites someone to compare them anyway.
  function allInMonthly(unit, property) {
    var info = utilityInfo(property);
    if (!info || info.included) return null;

    var rent = Number(unit && unit.rent);
    var extra = Number(info.price);
    if (!isFinite(rent) || !rent || !isFinite(extra) || !extra) return null;

    return { rent: rent, utilities: extra, total: rent + extra };
  }

  // The all-in figure as one short line, or '' when there is nothing to add.
  //
  // Leads with the total rather than the surcharge: "$2,375/mo all-in" is the
  // number someone budgets against, and burying it behind "+$400" makes the
  // reader do the arithmetic that this line exists to save them.
  function allInNote(unit, property) {
    var allIn = allInMonthly(unit, property);
    if (!allIn) return '';

    var money = window.formatCurrency
      || function (n) { return '$' + Number(n).toLocaleString('en-US'); };

    return (
      '<span class="unit-allin">' +
        '<strong>' + money(allIn.total) + '/mo</strong> with utilities' +
        '<span class="unit-allin__math"> (' + money(allIn.rent) + ' + ' +
          money(allIn.utilities) + ')</span>' +
      '</span>'
    );
  }

  // The utility line as it appears on a unit card. Empty string when nothing is
  // disclosed.
  //
  // Two variants because the two pages seat it differently: index.php appends it
  // as a strip across the bottom of the card (its own padding and top rule),
  // while listing.php drops it inside a Bootstrap .card-body that already pads
  // its children — so the inline variant carries neither.
  function utilityNote(property, variant) {
    var info = utilityInfo(property);
    if (!info) return '';
    var cls = 'unit-utilities'
      + (variant === 'inline' ? ' unit-utilities--inline' : '')
      + (info.included ? ' included' : '');
    return '<div class="' + cls + '">' + (info.included ? '✅ ' : '💡 ') + info.full + '</div>';
  }

  window.MiCasaUnitCard = {
    unitUrl: unitUrl,
    unitDescriptor: unitDescriptor,
    unitLinkLabel: unitLinkLabel,
    unitDetailsCta: unitDetailsCta,
    unitPhotoLink: unitPhotoLink,
    unitThumb: unitThumb,
    allInMonthly: allInMonthly,
    allInNote: allInNote,
    utilityInfo: utilityInfo,
    utilityNote: utilityNote,
  };
})();
