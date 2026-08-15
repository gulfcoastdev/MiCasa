// Rental data admin — browser behaviour. LOCAL ONLY, never deployed.
//
// Everything essential works WITHOUT this file. Editing rents, featured flags
// and status is a plain form POST, so the admin is fully usable with JavaScript
// disabled or broken. This adds conveniences only.
//
// Keep it that way. The moment a field only saves via JS, a scripting error
// becomes silent data loss.
(function () {
  'use strict';

  var form = document.getElementById('admin-form');
  if (!form) return;

  // ── Unsaved-changes guard ──────────────────────────────────────────
  //
  // Publishing sends what is ON DISK. Edits sitting in the form are not on
  // disk, so publishing with a dirty form silently ships the OLD values while
  // the operator watches their new ones on screen — the most confusing possible
  // outcome. Block it here, and warn on navigation away.
  var dirty = false;

  form.addEventListener('input', function () { dirty = true; });
  form.addEventListener('submit', function () { dirty = false; });

  document.querySelectorAll('.admin-publish-form').forEach(function (publishForm) {
    publishForm.addEventListener('submit', function (event) {
      if (dirty) {
        event.preventDefault();
        window.alert(
          'You have unsaved changes.\n\n' +
          'Publishing sends what is saved on disk, not what is in the form. ' +
          'Save first, then publish.'
        );
        return;
      }
      var button = publishForm.querySelector('[data-confirm]');
      if (button && !window.confirm(button.getAttribute('data-confirm'))) {
        event.preventDefault();
      }
    });
  });

  window.addEventListener('beforeunload', function (event) {
    if (!dirty) return;
    event.preventDefault();
    event.returnValue = '';
  });

  // ── Photo reordering ───────────────────────────────────────────────
  //
  // Drag to reorder. WITHOUT this, the order[] hidden fields still submit in
  // document order, so "Save order" keeps working — it just cannot be changed
  // by dragging. That is the whole point of putting the order in real form
  // fields rather than computing it here.
  var list = document.getElementById('photo-list');
  if (!list) return;

  var dragging = null;

  list.addEventListener('dragstart', function (event) {
    dragging = event.target.closest('.admin-photo');
    if (dragging) dragging.classList.add('is-dragging');
  });

  list.addEventListener('dragend', function () {
    if (dragging) dragging.classList.remove('is-dragging');
    dragging = null;
  });

  list.addEventListener('dragover', function (event) {
    if (!dragging) return;
    event.preventDefault();

    var over = event.target.closest('.admin-photo');
    if (!over || over === dragging) return;

    // Insert before or after depending on which half of the target we are on,
    // so the card does not jitter between two positions mid-drag.
    var box = over.getBoundingClientRect();
    var after = (event.clientX - box.left) > box.width / 2;
    list.insertBefore(dragging, after ? over.nextSibling : over);
    dirty = true;
  });
})();
