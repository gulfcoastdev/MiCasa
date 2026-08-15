# Phase 0 Research: Rental Data Admin

Decisions taken before design, each resolving something the spec left open or the codebase
constrains. Every finding below was verified against the running project, not assumed.

---

## R1. How to guarantee the admin is unreachable in production

**Decision**: Three independent defences, all required.

1. **Refuse non-local requests at runtime.** `REMOTE_ADDR` MUST be `127.0.0.1` or `::1`.
2. **Refuse anything but the dev server.** `SERVER_SOFTWARE` MUST contain
   `Development Server`. Apache and LiteSpeed never report this.
3. **Never ship the file.** `bin/deploy.sh` MUST exclude the admin, enforced by a test.

**Rationale**: any one of these can be defeated in isolation. A reverse proxy can forge
`REMOTE_ADDR`; a misconfigured host could run PHP's built-in server; an exclusion can be
edited away. Together they fail closed, and the deploy exclusion means the file is not present
to be reached at all.

**Verified**: on `php -S`, `REMOTE_ADDR=127.0.0.1` and
`SERVER_SOFTWARE=PHP/8.5.3 (Development Server)`. Requests to `127.0.0.1` and to `localhost`
both report `127.0.0.1`.

**Critical current state**: `bin/` is **not** excluded from deployment today — the deploy
script syncs it. An admin file placed anywhere outside the existing exclusion list WOULD be
published. This is the single highest-risk detail in the feature.

**Alternatives rejected**:
- *HTTP Basic auth* — introduces a password to store and leak, for a page that should not be
  remotely reachable at all. Solves the wrong problem.
- *Deploy-time exclusion only* — one edit away from shipping a write endpoint to a public host.
- *Runtime check only* — leaves the file present in the web root, one server misconfiguration
  from being live.

---

## R2. Image variants are mandatory, not an optimisation

**Decision**: Adding one photo MUST produce three files, matching the existing convention:

| File | Size | Purpose |
|---|---|---|
| `NN.webp` | 1200×900 | Full view, gallery, lightbox |
| `NN-600.webp` | 600×450 | Cards and thumbnails |
| `NN-600.jpg` | 600×450 | Fallback for clients without WebP |

**Rationale**: this is not a performance nicety — it is a correctness requirement.
`unit.php:196` and `assets/scripts/property-detail.js:157` both derive the thumbnail path by
**string replacement** (`.webp` → `-600.webp`). A photo added without its `-600` pair produces
a broken image on every card that references it, with no error anywhere to notice it by.

**Verified**: `01.webp` is 1200×900 (97KB), `01-600.webp` is 600×450 (29KB),
`01-600.jpg` is 600×450 (42KB). The convention holds across every unit directory.

**Quality constraint (owner's, FR-010)**: where filesize and visual quality conflict, quality
wins. WebP quality 82 and JPEG quality 82 match the current files' character; the pipeline MUST
NOT upscale a smaller source, and MUST leave an image already at or below target untouched
rather than re-encoding it (re-encoding a lossy image always degrades it).

**Alternatives rejected**:
- *Store one size and resize on request* — needs a resizing endpoint in production, which
  contradicts the whole local-only design.
- *Generate variants at deploy time* — the deploy syncs a working tree; it does not transform
  it, and adding transformation there hides the failure until publish.

---

## R3. Where the admin's code lives

**Decision**: `admin.php` at the repository root as the only entry point, with the logic in
`lib/admin.php`. No new directory.

**Rationale**: every page in this project is a root-level `.php` file over a `lib/` module, and
the constitution forbids a build step or framework. One entry point is also one thing to
exclude from deployment — a directory invites a second file being added later and quietly
shipped.

**Alternatives rejected**:
- *An `admin/` directory* — mirrors `api/`, but multiplies the deploy-exclusion surface for no
  benefit at this size.
- *Extending `bin/`* — those are CLI scripts; this is a browser UI.

---

## R4. The save sequence

**Decision**: strictly ordered, and abandoned at the first failure.

```
1. Re-read property-data.json from disk        (never trust the browser's copy)
2. Apply the submitted changes in memory
3. schemaValidate() against property-data.schema.json
4. Cross-record rules (unique unit ids, blocklisted Hospitable ids)
5. If any error → write NOTHING, report which field and why
6. Atomic write: temp file + rename
7. Regenerate llms.txt, llms-full.txt, sitemap.xml
8. If regeneration fails → report "saved, but published files are stale"
9. Report the diff: unit, field, old → new
```

**Rationale**: FR-013 and FR-015 require validation before any write and an all-or-nothing
result. Re-reading at step 1 rather than trusting a browser-held copy also limits the blast
radius of the accepted concurrent-edit risk: only the fields actually submitted are overwritten,
so an unrelated edit made elsewhere survives.

**Reused verbatim**: `schemaValidate()` from `lib/schema-validate.php`, the cross-record rules
from `bin/validate-data.php`, the temp-then-rename pattern from `lib/network.php:43`, and
`bin/generate-static.php` for step 7.

---

## R5. Removing a photo

**Decision**: remove the path from the unit's `images` array, set the manifest entry's
`status` to `dropped`, and leave the image files on disk.

**Rationale**: `photoAltIndex()` in `lib/rental-model.php` only indexes entries whose `status`
is `kept`, so flipping the status is sufficient to unpublish. Keeping the manifest row
preserves the provenance already recorded there (`sourceId`, `sourceUrl`, `stagedAs`) — the
record of where the photo came from, which cannot be reconstructed once deleted. Leaving the
files makes removal reversible.

**Satisfies** the spec's "no record left behind that would resurface it": a `dropped` entry is
never published by any consumer.

**Alternatives rejected**:
- *Delete the manifest row and the files* — irreversible, and destroys provenance for a
  mis-click.
- *Delete files but keep the row* — leaves a manifest pointing at nothing, which is worse than
  either consistent option.

---

## R6. Publishing from the browser

**Decision**: shell out to the existing `bin/deploy.sh`. Preview runs it with no arguments
(dry run); publishing runs it with `--go`. Stream its output to the page verbatim.

**Rationale**: that script already validates, regenerates, tests, fingerprints the target
directory, refuses the wrong site, excludes server-only paths, stamps the commit and
smoke-tests the result. Reimplementing any of that in PHP would create a second, weaker
publishing path — and the dangerous half is exactly the half that would be reimplemented
badly.

**Constraint**: the admin MUST NOT add flags of its own beyond `--go`. Whatever safety the
script grows later applies automatically.

**Alternatives rejected**:
- *An rsync call from PHP* — duplicates the guards, and duplicating a guard is how one copy
  silently loses it.
- *Queue a deploy for later* — no daemon exists to run it, and none should be introduced.

---

## R7. Detecting unsaved changes before publishing

**Decision**: compare the on-disk `property-data.json` against `git status --porcelain`. If it
is listed as modified, changes exist that are saved but not committed — publishing is allowed
(that is the normal case) and the operator is told. If the browser holds unsubmitted edits, the
page blocks publishing client-side.

**Rationale**: FR-021 refuses to publish with *unsaved* changes — meaning changes in the form,
not uncommitted ones. Uncommitted-but-saved is the ordinary state after an edit, and
`bin/deploy.sh` already warns about it and stamps `dirty:N`.

---

## R8. Front end

**Decision**: server-rendered HTML forms, Bootstrap 5 from the CDN (as every other page),
vanilla JS only for reordering photos and the unsaved-changes guard. No framework, no bundler,
no npm dependency.

**Rationale**: constitution VI forbids a build step. The grid is twelve rows; a framework would
be more code than the feature.

**Progressive enhancement**: price and flag editing MUST work with JavaScript disabled — a
plain form POST. Only photo reordering requires JS, and it degrades to a numeric order field.

---

## R9. Testing

**Decision**: a new `tests/admin-test.php` in the existing harness, registered in
`bin/test.sh`. It runs the save pipeline as a function against a temporary copy of the data
file, never against the real one.

**What must be tested** — the failures that would matter:
- An invalid rent leaves the data file **byte-identical**.
- A valid save rebuilds every derived file.
- A photo addition updates both data files, and a removal unpublishes without losing provenance.
- The deploy exclusion covers the admin entry point (guarding the R1 risk).
- The localhost guard rejects a non-local `REMOTE_ADDR`.

**Rationale**: mirrors `tests/deploy-test.php`, which tests the dangerous parts of a shell
script rather than all of it. The dangerous parts here are "can it corrupt the data" and "can
it escape to production".
