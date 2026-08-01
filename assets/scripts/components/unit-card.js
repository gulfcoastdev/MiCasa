// Shared unit-card pieces.
//
// Defined once here and used by every page that lists units — index.php via
// pages/main-page.js and listing.php via property-detail.js — so the markup for
// a unit cannot drift between them. lib/seo-content.php renders the same call to
// action server-side for crawlers and the no-JS path.
//
// Palmera is deliberately excluded: palmera.php has its own design system and
// its own cards.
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

  window.MiCasaUnitCard = {
    unitUrl: unitUrl,
    unitDetailsCta: unitDetailsCta,
  };
})();
