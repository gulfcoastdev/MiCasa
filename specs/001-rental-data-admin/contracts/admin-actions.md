# Contract: Admin Actions

The admin is a local, server-rendered page. Its contract is the set of HTTP actions it accepts
and what each guarantees — not a published API. Nothing here is reachable from the deployed
site, and no part of it is versioned for external consumers.

**Base**: `http://localhost:8000/admin.php`

**Every request, without exception**, is subject to the access gate below. A request that fails
it is refused before any handler runs, before any file is read, and before anything is logged.

---

## Access gate

| Condition | Requirement |
|---|---|
| `REMOTE_ADDR` | MUST be `127.0.0.1` or `::1` |
| `SERVER_SOFTWARE` | MUST contain `Development Server` |
| File present in production | MUST NOT be — excluded from deployment, asserted by a test |

Failure response: **403**, a plain sentence, no page chrome, no data. The message MUST NOT
describe how the check works or what would satisfy it.

Rationale in [research R1](../research.md). All three are required; any one alone is defeatable.

---

## `GET /admin.php`

The editing surface.

**Returns**: every unit across every property in one grid — property, unit, bedrooms, current
rent, the all-in monthly figure, featured, status, availability (read-only), and photo count.

**Guarantees**:
- Reads through the canonical model, so displayed values equal published values (FR-020).
- Availability is rendered as text, never as an input (FR-006).
- Works with JavaScript disabled.

---

## `POST /admin.php` — `action=save`

Applies edits to rent, featured and status for any number of units in one atomic operation.

**Input**: `units[<unit-id>][rent]`, `[featured]`, `[status]` for each changed unit.

**Sequence** (abandoned at the first failure — [research R4](../research.md)):

1. Re-read `property-data.json` from disk — the browser's copy is never trusted
2. Apply submitted values in memory
3. `schemaValidate()` against `property-data.schema.json`
4. Cross-record rules (unique unit ids, no blocklisted Hospitable id)
5. **On any error: write nothing**
6. Atomic write — temp file, then rename
7. Regenerate `llms.txt`, `llms-full.txt`, `sitemap.xml`
8. Build the change summary

**Guarantees**:

| | |
|---|---|
| FR-013 | Validation precedes every write |
| FR-015 | All submitted changes apply, or none do |
| FR-016 | Derived files rebuilt in the same action as the data |
| FR-018 | Operator is shown field-level before → after |

**Outcomes**:

| Outcome | Response |
|---|---|
| Success | Grid re-rendered with a change summary |
| Validation failed | Grid re-rendered, submitted values preserved, offending field marked, plain-language reason. **Data file byte-identical.** |
| Written but regeneration failed | Success **with a prominent warning**: data saved, published files stale, and the command to fix it (FR-017) |

---

## `POST /admin.php` — `action=photo-add`

Adds one or more photos to a unit.

**Input**: `unit` (id), uploaded files, optional `alt[]` per file.

**Behaviour**:
1. Reject anything not an image the site serves — JPEG, PNG, WebP, HEIC
2. Produce three variants: `<stem>.webp` (1200×900), `<stem>-600.webp`, `<stem>-600.jpg`
3. Append the path to `units[].images`
4. Append a record to `units.<id>.photos[]` with `alt`, `order`, `status: kept`
5. Validate, write both files atomically, regenerate

**Guarantees**:
- **All three variants exist, or the photo is not added at all.** The `-600` pair is derived by
  string replacement in `unit.php:196`; a missing one is a broken image with nothing logged
  ([research R2](../research.md)).
- Quality is preserved over filesize where they conflict (FR-010). A source already at or below
  target is not re-encoded — re-encoding a lossy image always degrades it.
- Both data files are updated together or neither is (FR-009).
- A photo with no description triggers a warning before it is published (FR-011).

---

## `POST /admin.php` — `action=photo-remove`

Unpublishes one photo.

**Input**: `unit` (id), `file` (path).

**Behaviour**: remove the path from `units[].images`; set the manifest entry's `status` to
`dropped`; **leave the image files on disk**.

**Guarantees**:
- The photo disappears from everywhere it was published — `photoAltIndex()` indexes only `kept`.
- Provenance (`sourceId`, `sourceUrl`, `stagedAs`) survives; it cannot be reconstructed once
  deleted, and a mis-click should not destroy it ([research R5](../research.md)).
- Removing the last photo warns first.

---

## `POST /admin.php` — `action=photo-reorder`

Changes the display order of a unit's photos.

**Input**: `unit` (id), `order[]` (paths in the intended sequence).

**Guarantees**:
- Position 0 becomes the lead image — card thumbnail and Open Graph image.
- `units[].images` and each manifest `order` are updated together.
- Degrades without JavaScript to a numeric order field per photo.

---

## `POST /admin.php` — `action=publish-preview`

Shows what publishing would change, without changing anything.

**Behaviour**: runs `bin/deploy.sh` with no arguments (its dry-run default) and returns the
output verbatim.

**Guarantees**:
- **Nothing on the live site is modified.**
- Refuses if the browser holds unsubmitted edits (FR-021).
- The script's own guards apply — target fingerprinting, and refusal of any directory that is
  not this project.

---

## `POST /admin.php` — `action=publish`

Publishes to the live site.

**Input**: `confirm` — must be explicitly present. A preview must have been shown first (FR-020).

**Behaviour**: runs `bin/deploy.sh --go` and streams its output.

**Guarantees**:
- The admin adds **no flags of its own** beyond `--go`, so every guard the script has — and
  every guard it later grows — applies automatically ([research R6](../research.md)).
- The script validates, regenerates, runs the test suite, refuses the wrong directory, excludes
  server-only paths, stamps the commit, and smoke-tests the result.
- Reports whether the live site answered correctly, and says so plainly if it did not (FR-022).
- On partial failure, states that the live site may be inconsistent and what to do next.

---

## Failure modes

| Failure | Behaviour |
|---|---|
| Request is not local | 403, no data, no explanation of the check |
| Rent is invalid | Nothing written; field marked; entered values preserved |
| Data file unwritable | Nothing written; the OS error shown plainly |
| Regeneration fails after a good write | Success + prominent stale-files warning |
| Image tool missing or fails | Photo not added; no partial variant set left behind |
| Deploy script missing or unconfigured | Publish refused; points at `config/deploy.conf.example` |
| Deploy fails partway | Its output shown verbatim; live site flagged as possibly inconsistent |

---

## Explicit non-goals

Named so a future reader does not mistake their absence for oversight:

- **No authentication.** Local-only is the security model. Adding a password would imply the
  page is safe to expose, which it is not.
- **No API, no JSON responses.** Server-rendered HTML only. The public API is read-only and
  stays that way.
- **No concurrent-edit detection.** Accepted risk, recorded in `BACKLOG.md`.
- **No undo.** Git history is the undo, and the data file is version-controlled.
