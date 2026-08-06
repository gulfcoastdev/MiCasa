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
  function unitUrl(unit) {
    return 'unit.php?unit=' + encodeURIComponent(unit.id);
  }

  // "View unit details" call to action.
  //
  // One element, two presentations, no duplicated markup: CSS turns it into a
  // full-width tappable bar on phones and an inline pill in the row on desktop.
  // It is a real <a>, so it is keyboard-reachable, opens in a new tab on
  // middle-click, and works with JavaScript disabled.
  function unitDetailsCta(unit) {
    if (!unit || !unit.id) return '';
    return (
      '<a class="unit-details-cta" href="' + escapeAttr(unitUrl(unit)) + '">' +
        '<span class="unit-details-cta__label">View unit details' +
          '<span class="unit-details-cta__more"> — photos, fees &amp; map</span>' +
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
  function unitPhotoLink(unit, innerHtml) {
    if (!unit || !unit.id) return innerHtml;
    return (
      '<a class="unit-card__photo" href="' + escapeAttr(unitUrl(unit)) + '" tabindex="-1">' +
        innerHtml +
      '</a>'
    );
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
    unitDetailsCta: unitDetailsCta,
    unitPhotoLink: unitPhotoLink,
    utilityInfo: utilityInfo,
    utilityNote: utilityNote,
  };
})();
