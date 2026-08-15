# Phase 1 Data Model: Rental Data Admin

The admin introduces **no new persisted entity**. It edits a subset of fields in two files that
already exist, and derives one transient object (the change summary) that is displayed and then
discarded.

Field paths below are given against the authoring file, `assets/data/property-data.json`, which
is what the admin writes. Everything the admin *displays* comes from the canonical model, which
resolves fees, URLs and availability on top of that file.

---

## Property

Read-only in this feature. Provides grouping and context for its units.

| Field | Shown | Editable | Notes |
|---|---|---|---|
| `id`, `name` | yes | no | Groups the unit rows |
| `address.display` | yes | no | Disambiguates similarly-named units |
| `utilityBundle` | yes | no | Drives the all-in figure beside each rent (constitution III) |

Creating or deleting a property is out of scope — a rare structural change better made
deliberately in the file.

---

## Unit

The only entity with editable fields.

| Field | Path | Editable | Type | Rule |
|---|---|---|---|---|
| Rent | `units[].rent` | **yes** | integer | Positive whole dollars. Required. |
| Featured | `units[].featured` | **yes** | boolean | Any number may be featured; zero is allowed. |
| Status | `units[].status` | **yes** | string | One of the values already present in the data. |
| Images | `units[].images` | **yes** (via photos) | array of paths | Ordered; position 0 is the lead image. |
| Availability | `availableDate`, `availableNow` | **no** | — | Supplied by the booking system and overwritten on every request. Displayed read-only (FR-006). |
| Identity | `id`, `slug`, `name`, `shortName` | no | — | `id` keys the availability map and the photo manifest; changing it silently swaps two units' calendars. |
| Everything else | `bedrooms`, `bathrooms`, `sleeps`, `description`, … | no | — | Out of scope for v1. |

### Validation rules

Enforced **before any write** (FR-013). Each produces a message naming the unit and the field.

| Rule | Message the operator sees |
|---|---|
| Rent is present | "Unit D: rent is required. Leave the existing value if it has not changed." |
| Rent is a whole number | "Unit D: rent must be a whole number of dollars — got '1,590.50'." |
| Rent is positive | "Unit D: rent must be greater than zero. A rent of 0 would publish this unit as free." |
| Rent is plausible | "Unit D: $159 is far below the other units. Confirm this is intended." *(warning, not a block)* |
| Status is a known value | "Unit D: '<value>' is not a status this site publishes." |
| Schema still passes | The validator's own message, verbatim, with its JSON path. |
| Unit ids stay unique | "Two units share the id 'x' — ids must be unique across all properties." |

The rent rules exist because of constitution II: `0` means "no charge" and `null` means "not
published". Neither can be produced here by a slip.

---

## Photo

Exists in **two records that must stay in agreement** (FR-009). This is the feature's main
integrity constraint.

### In `property-data.json`

`units[].images` — an ordered array of site-relative paths. **Order is meaning**: index 0 is
the unit's lead image, used as the card thumbnail and the Open Graph image.

### In `unit-photos.json`

`units.<unit-id>.photos[]` — one record per photo:

| Field | Editable | Purpose |
|---|---|---|
| `file` | no | Site-relative path; joins this record to the `images` array |
| `alt` | **yes** | Accessible text. The whole reason this file exists |
| `order` | **yes** | Mirrors position in `images` |
| `status` | **yes** | `kept` (published) or `dropped` (retained but unpublished) |
| `sourceId`, `sourceUrl`, `stagedAs`, `caption`, `reason` | no | Provenance — where the photo came from. Cannot be reconstructed once lost |

`photoAltIndex()` indexes only `status: kept`, so flipping to `dropped` unpublishes without
destroying provenance (research R5).

### Files on disk

Three variants per photo, all required (research R2):

| File | Dimensions | Consumed by |
|---|---|---|
| `<stem>.webp` | 1200×900 | Gallery, lightbox, JSON-LD, the API |
| `<stem>-600.webp` | 600×450 | Cards and thumbnails |
| `<stem>-600.jpg` | 600×450 | Fallback where WebP is unsupported |

**The `-600` pair is not optional.** `unit.php:196` and `property-detail.js:157` derive the
thumbnail path from the full path by string replacement. A photo without them renders a broken
image on every card, and nothing logs an error.

### Photo validation rules

| Rule | Message |
|---|---|
| File is an image the site serves | "'notes.pdf' is not an image. Accepted: JPEG, PNG, WebP, HEIC." |
| Alt text is present | "Photo 3 has no description. Screen readers will announce nothing." *(warning before save, FR-011)* |
| Alt text is not boilerplate | "Photo 3's description repeats the unit name. Describe what the photo shows." *(warning)* |
| Both records agree | Internal invariant; a mismatch is a bug, not operator error. Save aborts. |
| A unit keeps at least one photo | "Removing this leaves the unit with no photos." *(warning)* |

---

## Derived publication

Not editable, never edited directly, rebuilt on every successful save (FR-016, constitution IX):

`llms.txt`, `llms-full.txt`, `sitemap.xml` — produced by `bin/generate-static.php` from the
property data. The class of bug this feature exists to eliminate is a price changing while
these still carry the old one.

---

## Change summary *(transient)*

Built during a save, shown afterwards (FR-018), never persisted.

| Field | Example |
|---|---|
| Scope | `rebecca-unit-d` |
| Label | `Unit D — Cozy Furnished One Bedroom Apartments` |
| Field | `rent` |
| Before | `1595` |
| After | `1590` |

Photo changes appear as `added` / `removed` / `reordered` / `alt changed` against a filename.
Git history remains the durable record (spec Assumptions); this exists so the operator can see
the effect immediately without another tool.

---

## Entity relationships

```text
Property (4)  ──1:N──▶  Unit (12)  ──1:N──▶  Photo (~190)
    │                      │                    │
    │                      │                    ├── property-data.json  units[].images[]
    │                      │                    ├── unit-photos.json    units.<id>.photos[]
    │                      │                    └── assets/images/units/<id>/  ×3 variants
    │                      │
    │                      └── rent, featured, status   ← the only editable scalars
    │
    └── utilityBundle → the all-in figure shown beside each rent

                    ▼ every successful save
        llms.txt · llms-full.txt · sitemap.xml   (regenerated, never edited)
```

The one relationship the admin must actively maintain is the join between `units[].images[]`
and `units.<id>.photos[].file`. Everything else it either reads or leaves alone.
