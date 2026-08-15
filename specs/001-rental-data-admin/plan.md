# Implementation Plan: Rental Data Admin

**Branch**: `001-rental-data-admin` | **Date**: 2026-08-14 | **Spec**: [spec.md](./spec.md)

**Input**: Feature specification from `/specs/001-rental-data-admin/spec.md`

## Summary

A local-only page for editing unit rents, featured flags, status and photos through forms
instead of by hand, which validates before writing, writes atomically, rebuilds every derived
file in the same action, and can publish to the live site.

The technical approach is deliberately additive: no new dependency, no new data path. The admin
reads the same canonical model every other consumer reads, validates with the same validator
`bin/validate-data.php` uses, writes with the same temp-then-rename pattern already in
`lib/network.php`, regenerates with the existing `bin/generate-static.php`, and publishes by
shelling out to the existing `bin/deploy.sh`. It is a new *way to edit* the data, not a new
definition of it.

## Technical Context

**Language/Version**: PHP 8.1+ (server), vanilla ES2015+ (browser). Matches the project floor —
`array_is_list` and enums put it at 8.1.

**Primary Dependencies**: None added. Reuses `lib/rental-model.php`, `lib/schema-validate.php`,
`lib/property-store.php`, `bin/generate-static.php`, `bin/deploy.sh`. Bootstrap 5 from the CDN,
as every other page. ImageMagick (`magick`) invoked as an external binary for photo variants.

**Storage**: The existing JSON files — `assets/data/property-data.json` (the source of truth)
and `assets/data/unit-photos.json` (photo provenance and alt text). Images on disk under
`assets/images/units/<unit-id>/`. No database.

**Testing**: `tests/admin-test.php` in the project's own harness (`tests/harness.php`),
registered in `bin/test.sh`. Operates on a temporary copy of the data, never the real file.

**Target Platform**: The operator's own machine, served by `php -S localhost:8000 bin/router.php`.
Explicitly NOT the production host.

**Project Type**: Server-rendered web page in an existing multi-page PHP site.

**Performance Goals**: Not a factor at this scale — 4 properties, 12 units, ~190 photos. The one
number that matters is the operator's: a rent change live in under two minutes (SC-008), which
is dominated by the deploy, not the page.

**Constraints**: No composer, no framework, no bundler, no build step (constitution VI). Must be
unreachable from the deployed site (FR-001, FR-002). Must never write invalid data (FR-013).
Photo additions must produce the `-600` variants or existing pages 404 (research R2).

**Scale/Scope**: One operator, one browser tab, 12 editable units, 4 user stories.

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-checked after Phase 1 design.*

| # | Principle | How this design satisfies it | Status |
|---|---|---|---|
| I | One Canonical Model | Reads via `rentalCatalog()`/`rentalUnits()`; writes the authoring file and lets the model re-derive. Nothing re-implements fee or URL logic. | PASS |
| II | Null Is Not Zero | Rent input rejects blank and non-numeric; `0` and "not published" cannot be produced by accident (FR-007). Fees are out of scope, so no `disclosed` handling is added. | PASS |
| III | Quote The Whole Cost | The grid shows each unit's all-in figure beside its rent, read from `utilityBilling()`, so the operator edits with the real monthly cost in view. | PASS |
| IV | Say Only What Is True | Warns before publishing a photo with no description (FR-011); reports "saved but derived files stale" rather than implying success (FR-017). | PASS |
| V | Facts Are Server-Rendered | The admin is server-rendered and works without JS for price and flag edits. It publishes nothing public, so no crawler consideration. | PASS |
| VI | No Build Step | Plain PHP, Bootstrap via CDN, vanilla JS. No package added. | PASS |
| VII | Uniform Record Shape | Mutates values in a decoded copy of the authoring file and re-encodes; never rebuilds a record from form fields, so no key can be dropped. Validator enforces it regardless. | PASS |
| VIII | Schema Changes Move Together | No schema change. If one becomes necessary, it leaves this feature and follows the amendment path. | PASS |
| IX | Generated Files Are Generated | Every successful save runs `bin/generate-static.php` in the same action (FR-016). This is the single largest reason the feature exists. | PASS |
| X | Tests Gate Deploys | Publishing calls `bin/deploy.sh`, which runs the suite and aborts on failure. Not bypassed. | PASS |
| XI | Deploy Safely | Publishing shells out to the existing script unchanged; no flags beyond `--go`. Its target fingerprinting, exclusions and smoke test all apply. | PASS |
| XII | Secrets Never Enter Git | Touches no credential. The admin entry point is excluded from deployment and that exclusion is tested. | PASS |
| XIII | Comments Explain Why | The localhost guard, the `-600` variant requirement and the dropped-photo status each carry a comment stating the failure they prevent. | PASS |

**Result: PASS, no deviations.** Complexity Tracking is therefore omitted.

**Re-check after Phase 1 design**: PASS. The design added no dependency, no schema change and no
second data path. The one risk it introduces — an admin file reaching production — is addressed
by three independent defences (research R1) and covered by a test.

## Project Structure

### Documentation (this feature)

```text
specs/001-rental-data-admin/
├── spec.md              # Feature specification
├── plan.md              # This file
├── research.md          # Phase 0 — decisions and their rationale
├── data-model.md        # Phase 1 — entities, fields, validation rules
├── quickstart.md        # Phase 1 — how to run and verify it
├── contracts/
│   └── admin-actions.md # Phase 1 — the HTTP actions the page exposes
├── checklists/
│   └── requirements.md  # Spec quality checklist
└── tasks.md             # Phase 2 — created by /speckit-tasks, NOT by this command
```

### Source Code (repository root)

```text
admin.php                      NEW  Sole entry point. Localhost guard, then routes to a view
                                    or an action handler in lib/admin.php.

lib/
├── admin.php                  NEW  All admin logic: load, mutate, validate, write, regenerate,
│                                   diff, publish. No output; admin.php renders.
├── admin-photos.php           NEW  Photo pipeline: accept an upload, produce the three
│                                   variants, update both data files, reorder, unpublish.
├── rental-model.php           USE  Canonical read path (rentalCatalog, rentalUnits).
├── schema-validate.php        USE  schemaValidate() — same validator bin/validate-data.php uses.
└── property-store.php         USE  Raw authoring data for mutation.

assets/styles/
└── admin.css                  NEW  Grid and photo-manager styling. Tokens from custom.css only.

assets/scripts/pages/
└── admin.js                   NEW  Photo reorder, unsaved-changes guard. Progressive: price
                                    and flag editing work without it.

bin/
├── deploy.sh                  EDIT Exclude admin.php, lib/admin*.php, assets/*/admin.*
├── generate-static.php        USE  Invoked after every successful save.
└── test.sh                    EDIT Register the new suite.

tests/
├── admin-test.php             NEW  Save pipeline, photo pipeline, guards, deploy exclusion.
└── deploy-test.php            EDIT Assert the admin exclusions exist.

assets/data/
├── property-data.json         WRITE  Rent, featured, status, image lists.
└── unit-photos.json           WRITE  Photo alt text, order, status.

assets/images/units/<unit-id>/  WRITE  New photo variants.
```

**Structure Decision**: One root entry point over `lib/` modules, matching every other page in
this project (`index.php` over `lib/seo-content.php`, `api.php` over `lib/api.php`). Rejected an
`admin/` directory — it would mirror `api/` but multiply the deploy-exclusion surface, and a
single file is a single thing to exclude and to test for. See research R3.

## Phase 0: Research

Complete — see [research.md](./research.md). Nine decisions recorded. The three that most shape
the implementation:

- **R1**: three independent defences keep the admin out of production, because `bin/` is
  currently deployed and an admin file would ship by default. Highest-risk detail in the feature.
- **R2**: photo variants (`NN.webp`, `NN-600.webp`, `NN-600.jpg`) are a correctness requirement,
  not an optimisation — `unit.php:196` derives the thumbnail path by string replacement, so a
  missing variant is a broken image with no error to notice it by.
- **R6**: publishing shells out to `bin/deploy.sh` unchanged, so its guards cannot drift from a
  second implementation.

No `NEEDS CLARIFICATION` items remain.

## Phase 1: Design

Complete. Artifacts:

- **[data-model.md](./data-model.md)** — the entities the admin reads and mutates, which fields
  are editable, and every validation rule with the error the operator sees.
- **[contracts/admin-actions.md](./contracts/admin-actions.md)** — the HTTP actions the page
  exposes, their inputs, outcomes and failure modes.
- **[quickstart.md](./quickstart.md)** — how to run it and verify each user story end to end.

## Implementation Sequence

Ordered by the spec's user-story priorities, each independently shippable.

| Step | Story | Delivers | Depends on |
|---|---|---|---|
| 1 | — | Localhost guard, deploy exclusion, empty page, tests for both | — |
| 2 | US1 (P1) | Unit grid, rent editing, validate → write → regenerate → diff | 1 |
| 3 | US2 (P2) | Featured and status toggles in the same grid and save | 2 |
| 4 | US3 (P3) | Publish: preview via dry run, confirm, `--go`, health report | 2 |
| 5 | US4 (P4) | Photo manager: add with variants, alt text, reorder, unpublish | 2 |

**Step 1 is not optional and is not merely scaffolding.** It is the step that makes every later
step safe to build, and the one whose absence would let an editing endpoint reach production.

## Complexity Tracking

Not applicable — the Constitution Check passed with no violations, both before research and
after design.
