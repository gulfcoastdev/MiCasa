// Modal photo gallery, used by the unit page and the property listing page.
//
// The photo list is read from the tiles already in the page, so there is one
// source of truth — the markup — and nothing to keep in sync. A caller that
// shows only some of its photos inline (listing.php, which has dozens across
// several units) can pass the complete list to init() instead; tile data-index
// values then index into that list.
//
// Progressive enhancement: the tiles are real <button> elements and every photo
// is visible inline before this runs. If the script never loads, the page is
// still complete; you just do not get the full-size viewer.

(function () {
  'use strict';

  // Binds once per page. unit.php's tiles are server-rendered, so the call at
  // the bottom of this file finds them and wires up immediately. listing.php
  // renders its tiles from JS, so that call finds nothing and returns; the
  // renderer calls init() itself once the markup is in the document.
  function init(options) {
  var viewer = document.getElementById('unitpage-viewer');
  if (!viewer) return;

  var tiles = Array.prototype.slice.call(document.querySelectorAll('.unitpage-shot'));
  if (tiles.length === 0) return;

  var supplied = options && options.photos;
  var photos = (supplied && supplied.length) ? supplied : tiles.map(function (tile) {
    var img = tile.querySelector('img');
    return { src: tile.getAttribute('data-full'), alt: img ? img.alt : '' };
  });

  var stage    = viewer.querySelector('.unitpage-viewer__stage img');
  var counter  = viewer.querySelector('.unitpage-viewer__counter');
  var strip    = viewer.querySelector('.unitpage-viewer__strip');
  var closeBtn = viewer.querySelector('.unitpage-viewer__close');
  var prevBtn  = viewer.querySelector('.unitpage-viewer__nav--prev');
  var nextBtn  = viewer.querySelector('.unitpage-viewer__nav--next');

  var current = 0;
  var lastFocused = null;
  var single = photos.length < 2;

  // With one photo there is nothing to navigate between.
  if (single) {
    prevBtn.hidden = true;
    nextBtn.hidden = true;
  }

  // Thumbnail strip, built once.
  var stripButtons = [];
  if (!single) {
    photos.forEach(function (photo, index) {
      var thumb = document.createElement('button');
      thumb.type = 'button';
      thumb.className = 'unitpage-viewer__thumb';
      thumb.setAttribute('aria-label', 'Photo ' + (index + 1));
      thumb.innerHTML = '<img src="' + photo.src + '" alt="" loading="lazy">';
      thumb.addEventListener('click', function () { show(index); });
      strip.appendChild(thumb);
      stripButtons.push(thumb);
    });
  } else {
    strip.hidden = true;
  }

  function preload(index) {
    if (index < 0 || index >= photos.length) return;
    var img = new Image();
    img.src = photos[index].src;
  }

  function show(index) {
    // Wrap around so the arrows never dead-end.
    current = (index + photos.length) % photos.length;
    var photo = photos[current];

    stage.src = photo.src;
    stage.alt = photo.alt;
    counter.textContent = (current + 1) + ' of ' + photos.length;

    stripButtons.forEach(function (thumb, i) {
      thumb.classList.toggle('is-current', i === current);
      if (i === current) thumb.setAttribute('aria-current', 'true');
      else thumb.removeAttribute('aria-current');
    });

    // Make the neighbours instant.
    preload(current + 1);
    preload(current - 1);
  }

  function open(index) {
    lastFocused = document.activeElement;
    viewer.hidden = false;
    // Force a frame before adding the class so the transition runs.
    requestAnimationFrame(function () { viewer.classList.add('is-open'); });
    document.body.style.overflow = 'hidden';
    show(index);
    closeBtn.focus();
  }

  function close() {
    viewer.classList.remove('is-open');
    viewer.hidden = true;
    document.body.style.overflow = '';
    // Release the image so a large photo is not held in memory.
    stage.src = '';
    if (lastFocused && lastFocused.focus) lastFocused.focus();
  }

  function isOpen() { return !viewer.hidden; }

  tiles.forEach(function (tile) {
    tile.addEventListener('click', function () {
      open(parseInt(tile.getAttribute('data-index'), 10) || 0);
    });
  });

  var viewAll = document.querySelector('.unitpage-viewall');
  if (viewAll) {
    viewAll.addEventListener('click', function (event) {
      // The button sits on top of the hero tile; don't let both fire.
      event.stopPropagation();
      open(parseInt(viewAll.getAttribute('data-index'), 10) || 0);
    });
  }

  prevBtn.addEventListener('click', function () { show(current - 1); });
  nextBtn.addEventListener('click', function () { show(current + 1); });
  closeBtn.addEventListener('click', close);

  // Clicking the backdrop closes; clicking a control or the photo does not.
  viewer.addEventListener('click', function (event) {
    if (event.target === viewer) close();
  });

  document.addEventListener('keydown', function (event) {
    if (!isOpen()) return;
    if (event.key === 'Escape') { close(); return; }
    if (single) return;
    if (event.key === 'ArrowLeft')  { show(current - 1); event.preventDefault(); }
    if (event.key === 'ArrowRight') { show(current + 1); event.preventDefault(); }
  });

  // Keep tab focus inside the dialog while it is open.
  viewer.addEventListener('keydown', function (event) {
    if (event.key !== 'Tab') return;
    var focusable = Array.prototype.slice
      .call(viewer.querySelectorAll('button:not([hidden])'))
      .filter(function (el) { return el.offsetParent !== null; });
    if (focusable.length === 0) return;

    var first = focusable[0];
    var last = focusable[focusable.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      last.focus();
      event.preventDefault();
    } else if (!event.shiftKey && document.activeElement === last) {
      first.focus();
      event.preventDefault();
    }
  });

  // Swipe, which is how most people will page through this on a phone.
  var touchX = null;
  var touchY = null;
  viewer.addEventListener('touchstart', function (event) {
    touchX = event.changedTouches[0].clientX;
    touchY = event.changedTouches[0].clientY;
  }, { passive: true });

  viewer.addEventListener('touchend', function (event) {
    if (touchX === null || single) return;
    var dx = event.changedTouches[0].clientX - touchX;
    var dy = event.changedTouches[0].clientY - touchY;
    // Horizontal intent only — otherwise a vertical scroll flips the photo.
    if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) {
      show(current + (dx < 0 ? 1 : -1));
    }
    touchX = null;
    touchY = null;
  }, { passive: true });
  }

  window.MiCasaUnitGallery = { init: init };
  init();
})();
