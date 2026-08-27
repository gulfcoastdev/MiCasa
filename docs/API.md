# Public REST API

A free, read-only, unauthenticated HTTP API over the same canonical catalog the
website and the MCP server read. Documented for the public at
[`/api.php`](https://www.micasa.rentals/api.php).

```
lib/rental-model.php          the canonical catalog (see DATA-SCHEMA.md)
        │
        │  lib/api.php        envelope, CORS, caching, errors, endpoint registry
        ▼
   api/*.php                  one thin file per endpoint
```

Nothing in `api/` re-reads `property-data.json` or re-derives a fee. Every
endpoint answers from `lib/rental-model.php`, so an API consumer and a visitor to
the site always see the same number.

## The registry is the single description of the surface

`apiEndpoints()` in `lib/api.php` holds every endpoint: its pretty path, the file
that answers it, its summary, and its parameters. Four things read it:

| Reader | What it produces |
|---|---|
| `api/index.php` | the machine-readable discovery document |
| `api/openapi.php` | the OpenAPI 3.1 spec |
| `api.php` | the human documentation page |
| `apiRoutes()` | the pretty-URL table for `.htaccess` and `bin/router.php` |

So **adding an endpoint is one registry entry plus one file.** The docs, the
spec, the discovery document and the dev-server route follow automatically.
`tests/api-test.php` then fails until `.htaccess` is updated to match.

## Endpoints

| Path | File | Returns |
|---|---|---|
| `/api/v1` | `api/index.php` | discovery: every endpoint, contracts, catalog summary |
| `/api/v1/properties` | `api/properties.php` | buildings; `?property=` for one with its units |
| `/api/v1/units` | `api/units.php` | unit search; `?unit=` for one with property context |
| `/api/v1/pricing` | `api/pricing.php` | rent, utilities, fees and move-in totals for every unit |
| `/api/v1/move-in-costs` | `api/move-in-costs.php` | itemized move-in cost for one unit (`unit` required) |
| `/api/v1/availability` | `api/availability.php` | portfolio summary, or a day calendar with `?unit=` |
| `/api/v1/calendar.ics` | `api/ical.php` | building availability as iCalendar; index of feeds without `?property=` |
| `/api/v1/move-in-ready` | `api/move-in-ready.php` | the included inventory, grouped by room |
| `/api/v1/catalog` | `api/catalog.php` | the whole canonical catalog |
| `/api/v1/contact` | `api/contact.php` | phone, email, booking links |
| `/api/v1/openapi.json` | `api/openapi.php` | OpenAPI 3.1 spec |

### Pretty URLs

The versioned `/api/v1/...` paths are the URLs to publish. Production supports
mod_rewrite and serves them — verified against the live site, e.g.
`https://www.micasa.rentals/api/v1/availability` returns 200.

`.htaccess` restates `apiRoutes()` for Apache; `bin/router.php` reads it directly
for `php -S`, so the same URLs resolve locally. The endpoint files are also real
files, so `/api/units.php` keeps working as a fallback.

## Response envelope

```json
{
  "meta": {
    "api": "micasa-rentals",
    "apiVersion": "1",
    "schemaVersion": "1.1.0",
    "endpoint": "pricing",
    "generatedAt": "2026-08-13T02:19:54+00:00",
    "availability": { "refreshedAt": "…", "ageSeconds": 275, "stale": false }
  },
  "data": { }
}
```

`meta` and `data` are kept apart so a payload key can never collide with a
metadata key, and so `data` can be handed straight to a schema validator.

Errors replace `data` with `error`:

```json
{ "meta": { }, "error": { "status": 404, "code": "unit_not_found",
  "message": "No unit with id or slug \"nope\".", "knownUnitIds": ["…"] } }
```

Error bodies carry whatever lets the caller fix the request — the list of valid
ids, the parameter that was wrong. A 404 that only says "not found" costs the
caller a round trip to the documentation.

| Code | Status |
|---|---|
| `missing_parameter` | 400 |
| `invalid_parameter` | 400 |
| `unit_not_found` | 404 |
| `property_not_found` | 404 |
| `method_not_allowed` | 405 |

## Caching

Responses carry `Cache-Control: public, max-age=300` and a weak `ETag`. The ETag
is computed over `data` **only** — `meta.generatedAt` changes every request, so
hashing the whole body would make every ETag unique and conditional requests
pointless. `If-None-Match` gets a 304 with no body.

Errors are sent `Cache-Control: no-store`, so a client cannot keep replaying a
mistake out of its own cache.

## The iCalendar feeds

`/api/v1/calendar.ics?property=<id|slug>` publishes one **building's** availability
as a subscribable `.ics`. It is the only endpoint that does not answer in the JSON
envelope; `lib/ical.php` holds the logic, and `tests/ical-test.php` covers it.

One feed per building, four in total:

| Building | `property` | Units |
|---|---|---|
| 1625 Rebecca Street | `rebecca-street` | 4 |
| 1810–1818 W Gadsden St | `gadsden-community` | 4 |
| 4969 Yacht Harbor Drive | `yacht-harbor` | 2 |
| 1918 W Gadsden St | `gadsden-duplex` | 2 |

Three rules decide what a feed says, and each exists because breaking it costs
something specific:

1. **An event means NOT available.** That is the polarity every importer assumes
   — Airbnb, Vrbo, Hospitable, Google Calendar all read a VEVENT as busy. A date
   with no event is bookable. Inverting it would publish our vacancies to a
   channel as blocked dates, which is the worst possible way to be wrong.

2. **Buildings are pooled.** A building can take a booking while any one of its
   units is open, so a day is blocked only when *every* unit is booked. Rebecca
   Street with three of four units gone is still an available building. A
   consequence worth stating: the feed never discloses which unit is free, only
   that the address has something.

3. **Unknown is not booked.** A day nobody can vouch for produces no event
   rather than a blocked one — a fabricated block costs a real booking. This
   applies past the edge of a calendar's fetched window too: ask for `endDate`
   two years out and the uncovered tail is silent, not busy. If *no* unit at a
   building has usable data the endpoint returns **503** with an explanation,
   rather than a year of invented blocks.

Units with no Hospitable calendar (both at 1918 W Gadsden) are derived from the
authored `availableDate` — booked until then, open after. That date is read
straight from `assets/data/property-data.json`, **not** from the canonical model:
`getPropertyStore()` overwrites `availableDate` for every unit from the live
Hospitable map, so an unlinked unit's authored date is `null` by the time it
reaches `rentalCatalog()`.

Errors stay JSON even though success is `text/calendar` — `apiFail()` restores the
content type, because a `text/calendar` error body is unreadable to both a parser
and a person.

## Two answers that must never be wrong

These are enforced by `tests/api-test.php` against every unit in the live
catalog, not just asserted in prose:

1. **An undisclosed fee has `amount: null` and `disclosed: false`.** Never `0`.
   Zero means the fee genuinely does not apply; null means it is not published
   yet. Collapsing them tells a tenant a charge does not exist.
   `moveInCost.total` is `null` whenever any component is undisclosed, with the
   missing keys named in `undisclosed` — a partial sum reads as a complete quote.

2. **`availability.live: false` means there is no booking calendar at all**, so a
   null date is *unknown*, not *fully booked*. Every response reports
   `meta.availability.refreshedAt` and `stale` so a consumer can say how current
   its answer is rather than implying it is live.

See `docs/DATA-SCHEMA.md#fees` for the underlying rules.

## Adding an endpoint

1. Add an entry to `apiEndpoints()` in `lib/api.php`.
2. Create the file it names under `api/`. Start with `apiBegin()`, end with
   `apiSend()`. If it does not answer in JSON, pass the media type to
   `apiBegin()` and add a `produces` key to the registry entry so the OpenAPI
   spec describes it correctly — see `api/ical.php`.
3. Add the rewrite rule to `.htaccess` (the test insists).
4. Run `php tests/api-test.php`.

## Testing

```
php tests/api-test.php      # needs php-cgi on PATH; no web server required
sh bin/test.sh              # runs it as part of everything else
```

Each endpoint runs in its own process, because `apiSend()` calls `exit()` by
design and including the files in-process would end the suite on the first
assertion. `php-cgi` also gives the real status line and headers, which is the
only way to test the 304, 405 and CORS behaviour at all.

Without `php-cgi` the suite reports a **skip with the reason** rather than
passing — a silently-skipped API suite is how a broken endpoint stays green.

## Related surfaces

The same catalog is published four ways. They must not disagree:

| Surface | For |
|---|---|
| `/api/v1/...` | programs and HTTP clients |
| `/mcp.php` | MCP clients — see `docs/MCP.md` |
| `/llms.txt`, `/llms-full.txt` | LLMs reading plain markdown |
| `/schema/rental-catalog.schema.json` | validating the record shapes |

All four derive from `lib/rental-model.php`, which is what keeps them consistent.
