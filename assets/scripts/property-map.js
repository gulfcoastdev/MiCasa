// Interactive property + landmark map.
//
// Leaflet over Esri's Light Gray Canvas. No API key is involved anywhere in this
// file — that is deliberate: a key in front-end code is a key that leaks, and a
// leaked key on a metered mapping service is a billing incident.
//
// This was CARTO Positron until CARTO began stamping "API KEY REQUIRED" across
// the tiles themselves. The tiles still returned HTTP 200 with a valid PNG, so
// nothing looked broken from the outside — the watermark was in the image.
//
// Reads window.miCasaMapData, emitted server-side by components/map.php from the
// same canonical model the rest of the site uses, so pins cannot drift from the
// listings.
//
// Degrades quietly: if Leaflet failed to load or there is no data, the container
// keeps whatever static fallback the page put inside it.

(function () {
  'use strict';

  // Esri serves the grey base and its place labels as two layers, so both are
  // stacked. Note the {y}/{x} order — Esri's is reversed from the usual scheme,
  // and swapping them silently returns tiles from the wrong hemisphere.
  var ESRI = 'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/';
  var BASE_TILES  = ESRI + 'World_Light_Gray_Base/MapServer/tile/{z}/{y}/{x}';
  var LABEL_TILES = ESRI + 'World_Light_Gray_Reference/MapServer/tile/{z}/{y}/{x}';

  // The Light Gray Canvas is published to zoom 16; past that Leaflet keeps
  // asking for tiles that do not exist and the map goes blank.
  var MAX_ZOOM = 16;

  // Roughly Escambia County — stops a bad coordinate from throwing the viewport
  // into the Atlantic and taking every other pin off screen with it.
  var SANE_BOUNDS = { minLat: 30.0, maxLat: 31.1, minLon: -87.9, maxLon: -86.6 };

  function isSane(lat, lon) {
    return (
      typeof lat === 'number' && typeof lon === 'number' &&
      isFinite(lat) && isFinite(lon) &&
      lat >= SANE_BOUNDS.minLat && lat <= SANE_BOUNDS.maxLat &&
      lon >= SANE_BOUNDS.minLon && lon <= SANE_BOUNDS.maxLon
    );
  }

  function escapeHtml(value) {
    return String(value === null || value === undefined ? '' : value)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  // Emoji markers via divIcon — no image assets, no sprite sheet, no build step.
  function landmarkIcon(landmark) {
    return L.divIcon({
      className: 'micasa-landmark-marker',
      html:
        '<span class="micasa-pin" style="--pin-color:' + escapeHtml(landmark.color) + '">' +
        '<span class="micasa-pin__glyph">' + escapeHtml(landmark.icon) + '</span></span>',
      iconSize: [32, 32],
      iconAnchor: [16, 32],
      popupAnchor: [0, -30]
    });
  }

  // Three states, not two: the focused property, the other properties on a
  // focused map (dimmed so they read as context), and the neutral state on the
  // all-properties map where nothing is singled out.
  function propertyIcon(state) {
    var modifier =
      state === 'focus' ? ' is-focus' :
      state === 'dimmed' ? ' is-dimmed' : '';

    return L.divIcon({
      className: 'micasa-property-marker' + modifier,
      html:
        '<span class="micasa-home">' +
        (state === 'focus' ? '<span class="micasa-home__pulse" aria-hidden="true"></span>' : '') +
        '<span class="micasa-home__glyph">🏠</span></span>',
      iconSize: state === 'focus' ? [46, 46] : [38, 38],
      iconAnchor: state === 'focus' ? [23, 46] : [19, 38],
      popupAnchor: [0, state === 'focus' ? -44 : -36]
    });
  }

  function propertyPopup(property) {
    var parts = ['<div class="micasa-popup">'];
    parts.push('<strong class="micasa-popup__title">' + escapeHtml(property.name) + '</strong>');
    if (property.address) {
      parts.push('<div class="micasa-popup__meta">' + escapeHtml(property.address) + '</div>');
    }

    var facts = [];
    if (property.rentFrom) {
      facts.push('From $' + Number(property.rentFrom).toLocaleString() + '/mo');
    }
    facts.push(property.unitCount + (property.unitCount === 1 ? ' unit' : ' units'));
    if (property.availableNow > 0) {
      facts.push('<span class="micasa-popup__now">' + property.availableNow + ' available now</span>');
    }
    parts.push('<div class="micasa-popup__facts">' + facts.join(' &middot; ') + '</div>');

    if (property.url) {
      parts.push('<a class="micasa-popup__link" href="' + escapeHtml(property.url) + '">View property &rarr;</a>');
    }
    parts.push('</div>');
    return parts.join('');
  }

  function landmarkPopup(landmark) {
    var parts = ['<div class="micasa-popup">'];
    parts.push(
      '<strong class="micasa-popup__title">' +
      escapeHtml(landmark.icon) + ' ' + escapeHtml(landmark.name) + '</strong>'
    );
    parts.push('<div class="micasa-popup__meta">' + escapeHtml(landmark.categoryLabel) + '</div>');
    if (landmark.blurb) {
      parts.push('<div class="micasa-popup__blurb">' + escapeHtml(landmark.blurb) + '</div>');
    }
    // Never let a stand-in pin read as an exact location.
    if (landmark.approximate) {
      parts.push('<div class="micasa-popup__approx">Approximate location</div>');
    }
    parts.push('</div>');
    return parts.join('');
  }

  function initMap(container, data) {
    var map = L.map(container, {
      scrollWheelZoom: false,          // don't hijack the page scroll
      attributionControl: true
    });

    // Attribution is a licence obligation, not decoration.
    L.tileLayer(BASE_TILES, {
      maxZoom: MAX_ZOOM,
      attribution: data.attribution.data + ' | ' + data.attribution.tiles
    }).addTo(map);

    // Place names ride above the base as a transparent overlay.
    L.tileLayer(LABEL_TILES, { maxZoom: MAX_ZOOM }).addTo(map);

    var bounds = [];
    var focusLatLng = null;
    var focusMarker = null;
    var hasFocus = Boolean(data.focusPropertyId);

    // Desaturating the basemap is what makes the focused pin obvious: the tiles
    // go monochrome while the marker pane keeps its colour, so the property the
    // visitor is actually looking at is the only saturated thing on screen.
    if (hasFocus) container.classList.add('is-focus-mode');

    // ── Properties ───────────────────────────────────────────────────────────
    (data.properties || []).forEach(function (property) {
      if (!isSane(property.latitude, property.longitude)) return;

      var isFocus = hasFocus && property.id === data.focusPropertyId;
      var state = isFocus ? 'focus' : (hasFocus ? 'dimmed' : 'plain');

      var marker = L.marker([property.latitude, property.longitude], {
        icon: propertyIcon(state),
        title: property.name,
        riseOnHover: true,
        // Properties sit above landmarks; the focused one above everything.
        zIndexOffset: isFocus ? 2000 : 1000
      });
      marker.bindPopup(propertyPopup(property));
      marker.addTo(map);

      bounds.push([property.latitude, property.longitude]);
      if (isFocus) {
        focusLatLng = [property.latitude, property.longitude];
        focusMarker = marker;
      }
    });

    // ── Landmarks, one toggleable layer per category ──────────────────────────
    var overlays = {};
    var defaultLayers = [];

    (data.categories || []).forEach(function (category) {
      var inCategory = (data.landmarks || []).filter(function (landmark) {
        return landmark.category === category.id && isSane(landmark.latitude, landmark.longitude);
      });
      if (inCategory.length === 0) return;   // no empty rows in the legend

      var layer = L.layerGroup();
      inCategory.forEach(function (landmark) {
        L.marker([landmark.latitude, landmark.longitude], {
          icon: landmarkIcon(landmark),
          title: landmark.name
        }).bindPopup(landmarkPopup(landmark)).addTo(layer);
      });

      var label =
        '<span class="micasa-legend__icon">' + escapeHtml(category.icon) + '</span> ' +
        escapeHtml(category.label);
      overlays[label] = layer;

      if (category.defaultOn) {
        layer.addTo(map);
        defaultLayers.push(layer);
        inCategory.forEach(function (landmark) {
          bounds.push([landmark.latitude, landmark.longitude]);
        });
      }
    });

    if (Object.keys(overlays).length > 0) {
      L.control.layers(null, overlays, { collapsed: false, position: 'topright' }).addTo(map);
    }

    // ── Viewport ─────────────────────────────────────────────────────────────
    if (focusLatLng) {
      // A single-property map centres on that property but stays zoomed out
      // enough that the nearby landmarks giving it context are still visible.
      map.setView(focusLatLng, 12);

      // A ring at roughly one mile, so "how far is that pin" has a reference
      // without the visitor having to read the scale bar.
      L.circle(focusLatLng, {
        radius: 1609,
        className: 'micasa-focus-ring',
        interactive: false
      }).addTo(map);

      if (focusMarker) focusMarker.openPopup();
    } else if (bounds.length > 0) {
      map.fitBounds(bounds, { padding: [40, 40], maxZoom: 13 });
    } else {
      map.setView([30.44, -87.22], 11);   // central Pensacola
    }

    // Scroll zoom only once the visitor has deliberately engaged with the map.
    map.on('click focus', function () { map.scrollWheelZoom.enable(); });
    map.on('mouseout', function () { map.scrollWheelZoom.disable(); });

    container.classList.add('is-ready');
    return map;
  }

  function start() {
    var container = document.getElementById('micasa-map');
    if (!container) return;

    if (typeof L === 'undefined') {
      // Leaflet blocked or offline — leave the container's fallback content.
      container.classList.add('is-unavailable');
      return;
    }

    var data = window.miCasaMapData;
    if (!data || !Array.isArray(data.properties)) {
      container.classList.add('is-unavailable');
      return;
    }

    try {
      initMap(container, data);
    } catch (error) {
      container.classList.add('is-unavailable');
      if (window.console && console.error) console.error('[micasa-map]', error);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
