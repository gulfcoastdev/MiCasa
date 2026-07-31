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
  canonical catalog  ──► mcp.php (MCP server)   ──► unit.php (planned)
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
this. **All fee amounts are currently `null`** — placeholders awaiting real
figures. Fill them in, then re-run `bin/validate-data.php`.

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

## Screening

`screening` holds the tenant-screening and application terms. `minimumLeaseMonths`
is `6` site-wide — that is the lease length the advertised rents apply to, and it
is a known fact, not a placeholder. **Every other screening field is `null`**
pending confirmation; consumers render "contact us" rather than asserting a
requirement that may not exist.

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
