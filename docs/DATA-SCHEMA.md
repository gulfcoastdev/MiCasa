# Rental data schema

One shape for every property and every unit, defined in three places that must
move together:

| File | What it defines |
|---|---|
| `schema/property-data.schema.json` | The **authoring** file, `assets/data/property-data.json`, as it sits on disk. |
| `schema/rental-catalog.schema.json` | The **served** shape — what `lib/rental-model.php` emits and what the MCP server returns. |
| `lib/rental-model.php` | The code that turns the first into the second. |

Check all of it with:

```
php bin/validate-data.php            # source + served shape + uniformity
php bin/validate-data.php --source   # source only, no Hospitable calls
```

## The two layers

```
assets/data/property-data.json      hand-authored, versioned, the source of truth
        │
        │  lib/property-store.php   overwrites availableDate / availableNow per
        │                           unit from the live Hospitable calendar
        ▼
   merged store
        │
        │  lib/rental-model.php     resolves fees, derives move-in costs and
        │                           URLs, normalizes availability, fills nulls
        ▼
  canonical catalog  ──► mcp.php (MCP server)
                     ──► api/*.php (public REST API, see docs/API.md)
                     ──► unit.php, listing.php, corporate-housing.php, api.php
                     ──► llms.txt / llms-full.txt, sitemap.xml, JSON-LD
```

Everything downstream reads the canonical catalog. Nothing should re-read
`property-data.json` directly and re-derive its own version of a fee or a URL —
that is exactly the drift the schema exists to prevent.

### Where availability comes from

`availableDate` in the source file is a **seed value only**. For any unit with a
`hospitableId`, `lib/property-store.php` overwrites it on every request from the
live Hospitable calendar, so editing it by hand changes nothing the site shows.
Freshness is governed by one file — `cache/hospitable/availability_map.json` —
and one setting, `HOSPITABLE_CALENDAR_TTL`. To force a refresh:

```
php bin/refresh-availability.php --force
```

Every canonical record carries an `availability` block reporting `refreshedAt`,
`ageSeconds`, and `stale`, so a consumer can always say how current its answer is.

`availability.live` is the distinction that matters: `false` means the unit has
no Hospitable calendar at all, so a null date means **unknown**, not fully booked.

## The uniformity rule

Every property carries every property key; every unit carries every unit key.
**`null` means "not applicable or unknown" — a key is never omitted.** Consumers
test for `null`, never for key presence.

`bin/validate-data.php` enforces this directly: it collects the key set of every
canonical unit and fails if more than one distinct shape exists.

Both schemas set `"additionalProperties": false`, so a typo'd or stray key is a
validation failure rather than a field that silently does nothing.

## Fees

Fees are authored **once per property** under `fees`. Every unit inherits them,
and `lib/rental-model.php` resolves them so each unit in the served output
carries a complete, explicit fee set — no inheritance is left for a consumer to
work out.

A unit may override individual fees by adding its own optional `fees` object.
Overriding is per-fee, not all-or-nothing: a unit that sets only `cleaningFee`
still uses the property's deposit and application fee. No unit currently
overrides anything.

### `amount: null` vs `amount: 0`

These mean different things and must not be collapsed:

| Value | Meaning | How to render |
|---|---|---|
| `null` | Not published yet | "Contact us" — **never** `$0` |
| `0` | This fee genuinely does not apply | "None" or omit |

Each resolved fee carries a `disclosed` boolean so a consumer never has to infer
this. Fee amounts are published: security deposit $750, cleaning $150,
application $50 per adult, pet $100. After changing any of them, re-run
`bin/validate-data.php`.

### `basis`

| `basis` | `amount` means | Resolved amount |
|---|---|---|
| `flat` | the whole charge | as stored |
| `per_adult` | the charge **per applicant** | `amount × adults` |
| `one_month_rent` | *(ignored)* | the unit's own rent |

`one_month_rent` is the quickest way to publish a deposit: set the basis and the
amount resolves from each unit's rent, so the fee counts as disclosed with no
number to maintain per unit.

### `dueAt` and the move-in total

`dueAt` decides which bucket a fee lands in:

- `application`, `lease_signing`, `move_in` → **`dueAtMoveIn`**, and counted in `total`
- `move_out` → **`dueLater`** (owed under the lease, but not to get the keys)
- `petFee`, whatever its `dueAt` → **`conditional`** (only if a pet is approved)

`moveInCost.total` is `null` whenever **any** `dueAtMoveIn` line is undisclosed,
with the missing keys listed in `undisclosed`. This is deliberate: a partial sum
reads as a complete quote and would understate the real cost. The utility bundle
is a recurring monthly charge, so it is reported under `monthlyOnTop` rather than
added to the move-in total.

## Move-in-ready

`moveInReady` is authored **once, site-wide** (next to `universalAmenities`),
because it is true of every unit at every property. `moveInReadySpec()` in
`lib/rental-model.php` reads it and memoizes the result. It is surfaced on the
catalog *and* on every property, so a consumer holding one property record can
answer "what comes with it" without fetching the whole catalog.

```
moveInReady
├── headline, summary
├── highlights[]     a handful of concrete claims (max 8)
└── detailsNote      how to get the full per-unit picture
```

**It is deliberately a summary, not an inventory.** This began as a 40-item list
grouped by room, and the list was the problem:

- Itemizing to the teaspoon is not how rentals are advertised. It reads as
  defensive rather than generous.
- Every line is a specific claim a tenant can arrive and disprove. Four of the
  original forty were wrong.
- It dates the moment a unit changes, in four places at once.
- An exhaustive-looking list makes an AI assistant answer "is there a X?" with
  "no" for anything simply unlisted.

So the surfaces that render it — the page component, the API, the JSON-LD, and
`llms.txt` — all state explicitly that these are highlights and point at
`detailsNote`. Keep that qualification if you edit them. Anyone who genuinely
needs the full picture (a relocation coordinator, usually) is invited to ask,
which is also how the trade normally handles it.

Keep the highlights factually accurate: they are published in the API, the
structured data and `llms.txt`, and they are a promise to a prospective tenant.

Consumers: `components/move-in-ready.php` (home, listing and unit pages),
`corporate-housing.php`, `api/move-in-ready.php`, `lib/mcp-tools.php`,
`lib/llms.php`, `jsonLdSiteFAQ()`.

## Screening

`screening` holds the tenant-screening and application terms.

`ratesPricedForMonths` is `6` site-wide, and `shorterStaysAvailable` is `true`.
Read them together: **six months is the term the advertised rates are priced
for — a promotion, not a minimum stay.** Shorter stays are allowed and quoted
separately, usually through Airbnb or the direct booking site.

This field was called `minimumLeaseMonths` until 2026-08-13. The name was the
bug: every consumer that read it repeated it back as a rule, so the site, the
API and the MCP server all told people they had to commit to six months when
they did not. `shorterStaysAvailable` exists so the fact is structural rather
than something each surface has to remember to say in prose.

**Every other screening field is `null`** pending confirmation; consumers render
"contact us" rather than asserting a requirement that may not exist.

## Who writes this data

Until the admin existed, `assets/data/property-data.json` had exactly one
writer: a person with an editor. It now has two.

`admin.php` writes rent, `featured`, `status` and the `images` array, and writes
`assets/data/unit-photos.json` alongside it. Both files change together or
neither does, because `photoAltIndex()` joins them on the file path — if they
drift, alt text silently degrades to a generated fallback and the gallery
quietly becomes inaccessible.

The admin validates with the same `schemaValidate()` this document describes and
regenerates the derived files on every save, so nothing about the contract
changes. But two consequences follow:

- **Editing the file by hand while the admin is open can lose that edit.** The
  admin re-reads from disk on save, so only the fields it submits are
  overwritten — but a change to one of those fields will be lost. This is an
  accepted risk, recorded in `BACKLOG.md`.
- **A schema change must consider the admin too.** Adding a required field means
  the admin must supply it, or every save it makes will fail validation.

## Identifiers

| Field | Rule |
|---|---|
| `property.id` | Stable. Never change or reuse. |
| `property.slug` | Public URL. Changing it breaks inbound links and the sitemap. |
| `unit.id` | **Globally unique across all properties**, not just within one. It keys the flat Hospitable availability map — a collision would silently swap two units' calendars. `bin/validate-data.php` checks this. |
| `unit.slug` | Derived from the property slug and unit name at read time, never stored, so it cannot drift. Display only — key off `id`. |
| `hospitableId` | Hospitable's UUID. Must not be a combined/parent listing; see `HOSPITABLE_BLOCKLIST` in `config/hospitable.php`. |

## Adding a field

1. Add it to `schema/property-data.schema.json`, including it in `required`.
2. Add it to every property or unit in `assets/data/property-data.json`, using
   `null` where it does not apply.
3. Surface it in `lib/rental-model.php` and add it to
   `schema/rental-catalog.schema.json`.
4. Run `php bin/validate-data.php`.
5. Bump `RENTAL_SCHEMA_VERSION` in `lib/rental-model.php` — minor for an added
   field, major for a removed or retyped one.

Skipping step 2 is caught by the validator, not by a runtime error, which is the
point of running it before deploying.

## MCP server

`mcp.php` exposes the canonical catalog over the Model Context Protocol
(Streamable HTTP transport, JSON-RPC 2.0) at
`https://www.micasa.rentals/mcp.php`. See `docs/MCP.md`.

## Public REST API

`api/*.php` serves the same catalog over plain HTTP at
`https://www.micasa.rentals/api/v1`, with an OpenAPI 3.1 spec and a public
documentation page at `/api.php`. See `docs/API.md`.

A change to the canonical shape therefore reaches four consumers at once — the
website, the MCP server, the REST API and `llms.txt`. That is the point of the
single model, but it does mean `php bin/validate-data.php` and `sh bin/test.sh`
are both worth running before deploying a data change, not just one of them.
