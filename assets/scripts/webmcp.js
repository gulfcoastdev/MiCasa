/**
 * WebMCP — expose this site's catalog as callable tools to a browser AI agent.
 *
 * The same eight tools the HTTP MCP server publishes at /mcp.php, plus two that
 * only make sense in a browser: what page the user is actually looking at, and
 * moving them to a unit page.
 *
 * WHY THESE CALL THE REST API
 * Every tool fetches /api/v1/... rather than filtering window.propertyData here.
 * The filtering, fee resolution and availability rules live in lib/rental-model.php
 * and are already exercised by the test suite; a second copy in JS would be a
 * second set of answers to the same question, and the two would drift. The cost
 * is a same-origin request the browser caches for API_CACHE_SECONDS.
 *
 * TWO API SURFACES ON PURPOSE
 * The spec puts this on `document.modelContext`. Chrome shipped it on
 * `navigator.modelContext` first and deprecated that in 150. Verified 2026-08-27:
 * on Chrome 152 `navigator.modelContext` is `undefined` — REMOVED, not merely
 * deprecated — while older builds still in the origin trial have only that one.
 * So we bind whichever exists, preferring the spec'd one. Do not drop either
 * branch: `navigator`-only is dead on a current Chrome, and `document`-only is
 * dead on the trial builds. See docs/WEBMCP.md.
 *
 * Registration is a no-op where neither exists, which is most browsers today.
 */
(function () {
  'use strict';

  var ctx = (typeof document !== 'undefined' && document.modelContext)
         || (typeof navigator !== 'undefined' && navigator.modelContext)
         || null;

  if (!ctx || typeof ctx.registerTool !== 'function') return;

  var API = '/api/v1';

  // Build a query string, dropping anything the agent left undefined so an
  // omitted filter never reaches the API as the string "undefined".
  function qs(params) {
    var parts = [];
    Object.keys(params || {}).forEach(function (k) {
      var v = params[k];
      if (v === undefined || v === null || v === '') return;
      parts.push(encodeURIComponent(k) + '=' + encodeURIComponent(v));
    });
    return parts.length ? '?' + parts.join('&') : '';
  }

  // One request path for every tool, so errors are shaped the same way.
  //
  // An API error is RETURNED, not thrown: the error body names the valid unit or
  // property ids, which is exactly what lets an agent correct a wrong id without
  // a second round trip. Throwing would discard it.
  function call(path, params, signal) {
    return fetch(API + path + qs(params), {
      signal: signal,
      headers: { 'Accept': 'application/json' },
      credentials: 'omit'
    }).then(function (res) {
      return res.json().then(function (body) {
        if (!res.ok || body.error) {
          return { error: body.error || { status: res.status, message: res.statusText } };
        }
        // meta carries availability provenance — how fresh the calendar is. Kept
        // so an agent can say how current its answer is instead of implying live.
        return { data: body.data, meta: body.meta };
      });
    }).catch(function (err) {
      if (err && err.name === 'AbortError') throw err;
      return { error: { message: 'Request failed: ' + (err && err.message) } };
    });
  }

  var STRING = { type: 'string' };
  var INT    = { type: 'integer' };
  var BOOL   = { type: 'boolean' };

  function schema(props, required) {
    return {
      type: 'object',
      properties: props || {},
      required: required || [],
      additionalProperties: false
    };
  }

  // readOnlyHint lets an agent call these without asking permission first.
  // Everything here reads public marketing data; nothing books, writes, or takes
  // personal details — the one tool with a side effect (navigate_to_unit) says so.
  var READ_ONLY = { readOnlyHint: true };

  var TOOLS = [
    {
      name: 'search_units',
      title: 'Search rentals',
      description: 'Find rentable units matching bedroom count, budget, occupancy or move-in date. Returns rent, live availability, fees and a link to each unit page. Use this for "a 2 bedroom under $1800" style questions.',
      inputSchema: schema({
        bedrooms:          INT,
        minBedrooms:       INT,
        bathrooms:         { type: 'number' },
        minRent:           INT,
        maxRent:           INT,
        sleeps:            INT,
        propertyId:        STRING,
        availableNow:      BOOL,
        availableBy:       { type: 'string', description: 'YYYY-MM-DD. Units with unknown availability are excluded rather than assumed open.' },
        petsConsidered:    BOOL,
        utilitiesIncluded: BOOL,
        limit:             INT
      }),
      annotations: READ_ONLY,
      execute: function (input, options) { return call('/units', input, options && options.signal); }
    },
    {
      name: 'get_unit',
      title: 'Unit detail',
      description: 'Full detail for one unit by id or slug: address, rent, resolved fees, move-in cost, photos, availability and its property context.',
      inputSchema: schema({ unit: STRING }, ['unit']),
      annotations: READ_ONLY,
      execute: function (input, options) { return call('/units', { unit: input.unit }, options && options.signal); }
    },
    {
      name: 'list_properties',
      title: 'List buildings',
      description: 'Every building with a summary of its units, price range and location.',
      inputSchema: schema({ includeUnits: BOOL }),
      annotations: READ_ONLY,
      execute: function (input, options) { return call('/properties', input, options && options.signal); }
    },
    {
      name: 'get_property',
      title: 'Building detail',
      description: 'One building with all of its units, amenities, geo coordinates, policies and reviews.',
      inputSchema: schema({ property: STRING }, ['property']),
      annotations: READ_ONLY,
      execute: function (input, options) { return call('/properties', input, options && options.signal); }
    },
    {
      name: 'check_availability',
      title: 'Check availability',
      description: 'Day-by-day calendar for one unit, or a portfolio summary when no unit is named. IMPORTANT: hasLiveCalendar false means the unit has no booking calendar at all, so a null date is UNKNOWN, not fully booked — never report it as unavailable.',
      inputSchema: schema({
        unit:      STRING,
        startDate: { type: 'string', description: 'YYYY-MM-DD, defaults to today.' },
        endDate:   { type: 'string', description: 'YYYY-MM-DD, defaults to one year out.' }
      }),
      annotations: READ_ONLY,
      execute: function (input, options) { return call('/availability', input, options && options.signal); }
    },
    {
      name: 'get_move_in_costs',
      title: 'Move-in cost',
      description: 'Itemized cost to move into one unit, split by when each line is due. IMPORTANT: a line with disclosed false has no published amount — present it as "contact us", never as $0 — and total is null whenever any component is undisclosed, because a partial sum reads as a complete quote.',
      inputSchema: schema({ unit: STRING, adults: INT }, ['unit']),
      annotations: READ_ONLY,
      execute: function (input, options) { return call('/move-in-costs', input, options && options.signal); }
    },
    {
      name: 'get_included_items',
      title: "What's included",
      description: 'What every unit comes stocked with beyond the furniture: equipped kitchen, linens, towels and starter supplies.',
      inputSchema: schema({}),
      annotations: READ_ONLY,
      execute: function (input, options) { return call('/move-in-ready', {}, options && options.signal); }
    },
    {
      name: 'get_contact_info',
      title: 'Contact details',
      description: 'Phone, email, social profiles and the booking and application links. Call this when the visitor wants to enquire, apply, or book.',
      inputSchema: schema({}),
      annotations: READ_ONLY,
      execute: function (input, options) { return call('/contact', {}, options && options.signal); }
    },

    // ── Browser-only. The HTTP MCP server cannot answer either of these. ──

    {
      name: 'get_page_context',
      title: 'What is on screen',
      description: 'What the visitor is currently looking at: the unit or property whose page is open, and its canonical URL. Call this FIRST when the visitor says "this unit", "here" or "this place" — otherwise you are guessing which one they mean.',
      inputSchema: schema({}),
      annotations: READ_ONLY,
      execute: function () {
        var stamped = window.MiCasaPageContext || {};
        var canonical = document.querySelector('link[rel="canonical"]');
        return Promise.resolve({
          data: {
            pageType:   stamped.pageType || 'other',
            unitId:     stamped.unitId || null,
            propertyId: stamped.propertyId || null,
            title:      document.title,
            url:        canonical ? canonical.href : location.href,
            note: stamped.unitId
              ? 'The visitor is looking at this unit. Pass unitId to the other tools rather than searching.'
              : 'No single unit is on screen; ask which one they mean, or use search_units.'
          }
        });
      }
    },
    {
      name: 'navigate_to_unit',
      title: 'Open a unit page',
      description: 'Move the browser to a unit page. This CHANGES WHAT THE VISITOR SEES, so only call it when they have asked to be taken somewhere — to answer a question, use get_unit instead.',
      inputSchema: schema({ unit: STRING }, ['unit']),
      annotations: { readOnlyHint: false },
      execute: function (input, options) {
        // Resolve through the API rather than building a path here: the readable
        // URL is derived server-side, so a guessed one would 301 at best.
        return call('/units', { unit: input.unit }, options && options.signal).then(function (res) {
          if (res.error) return res;
          var unit = res.data && res.data.unit;
          if (!unit || !unit.url) return { error: { message: 'No page URL for "' + input.unit + '".' } };
          location.assign(unit.url);
          return { data: { navigatedTo: unit.url, unit: unit.name } };
        });
      }
    }
  ];

  // registerTool resolves a promise per tool. Failures are reported once, not
  // thrown: a browser that rejects one tool must not take the page down with it.
  var failed = [];
  Promise.all(TOOLS.map(function (tool) {
    try {
      return Promise.resolve(ctx.registerTool(tool)).catch(function (err) {
        failed.push(tool.name + ': ' + (err && err.message));
      });
    } catch (err) {
      failed.push(tool.name + ': ' + (err && err.message));
      return Promise.resolve();
    }
  })).then(function () {
    if (failed.length) {
      console.warn('[MiCasa WebMCP] ' + failed.length + ' tool(s) failed to register:', failed);
    } else {
      console.log('[MiCasa WebMCP] registered ' + TOOLS.length + ' tools on ' +
        (document.modelContext ? 'document' : 'navigator') + '.modelContext');
    }
  });
})();
