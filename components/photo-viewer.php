<?php
// Full-screen photo viewer, opened by any .unitpage-shot tile on the page.
//
// Shared by unit.php (server-rendered tiles) and listing.php (tiles injected by
// property-detail.js) so the two galleries cannot drift apart. Driven by
// assets/scripts/unit-gallery.js, which finds this by id. Purely an
// enhancement — every photo is already visible inline without it.
?>
<div class="unitpage-viewer" id="unitpage-viewer" role="dialog" aria-modal="true" aria-label="Photo gallery" hidden>
  <button type="button" class="unitpage-viewer__close" aria-label="Close gallery">&times;</button>

  <button type="button" class="unitpage-viewer__nav unitpage-viewer__nav--prev" aria-label="Previous photo">&lsaquo;</button>
  <figure class="unitpage-viewer__stage">
    <img src="" alt="">
  </figure>
  <button type="button" class="unitpage-viewer__nav unitpage-viewer__nav--next" aria-label="Next photo">&rsaquo;</button>

  <div class="unitpage-viewer__bar">
    <p class="unitpage-viewer__counter" aria-live="polite"></p>
    <div class="unitpage-viewer__strip"></div>
  </div>
</div>
