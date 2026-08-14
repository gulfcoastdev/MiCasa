# Tasks: Rental Data Admin

**Input**: Design documents from `/specs/001-rental-data-admin/`

**Prerequisites**: [plan.md](./plan.md), [spec.md](./spec.md), [research.md](./research.md),
[data-model.md](./data-model.md), [contracts/admin-actions.md](./contracts/admin-actions.md)

**Tests**: INCLUDED. Required by research R9 and constitution X — a suite that cannot corrupt
the real data file and that guards the deploy exclusion.

**Organization**: Grouped by user story so each is independently implementable and testable.

## Format: `[ID] [P?] [Story] Description`

- **[P]** — parallelizable: different file, no dependency on an incomplete task
- **[US1..US4]** — the user story this serves. Absent on Setup, Foundational and Polish.

## Path Conventions

Repository root is `/Users/gulfcoastdev/Documents/Code/MiCasa`. All paths below are
repo-relative. This is a flat PHP site: root-level `.php` entry points over `lib/` modules,
matching `index.php`/`lib/seo-content.php` and `api.php`/`lib/api.php`.

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Create the files the feature lives in. No framework, no package manager, no build
step — this phase is deliberately thin.

- [X] T001 [P] Create `lib/admin.php` with a file-header comment stating that the admin is local-only, why (a write endpoint on a public host with no auth anywhere in the codebase), and that `admin.php` is excluded from deployment
- [X] T002 [P] Create `assets/styles/admin.css` importing no colours of its own — every value from the tokens already in `assets/styles/custom.css`
- [X] T003 [P] Create `assets/scripts/pages/admin.js` as an empty IIFE with a comment recording that price and flag editing MUST work without it (progressive enhancement, research R8)
- [X] T004 Create `admin.php` rendering an empty shell: `<head>` with `noindex`, Bootstrap CDN + `custom.css` + `admin.css` via `assetv()`, and a heading

**Checkpoint**: `http://localhost:8000/admin.php` renders an empty page. Nothing is editable and
nothing is protected yet — that is the next phase and it is not optional.

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Make it impossible for the admin to reach production, and prove it. Everything
after this phase adds ways to write data; none of it is safe to build until this is done.

**⚠️ CRITICAL**: No user story work may begin until this phase is complete. `bin/` is currently
**not** excluded from deployment, so an admin file placed the obvious way ships to a public host
(research R1). This is the highest-risk detail in the feature.

- [X] T005 Implement `adminAssertLocal()` in `lib/admin.php`: require `REMOTE_ADDR` in `127.0.0.1`/`::1` AND `SERVER_SOFTWARE` containing `Development Server`; on failure send 403 with a bare sentence, no page chrome, no data, and no hint about what would satisfy the check
- [X] T006 Call `adminAssertLocal()` as the first executable statement in `admin.php`, before any file read
- [X] T007 Add `--exclude=admin.php`, `--exclude=lib/admin*.php`, `--exclude=assets/styles/admin.css`, `--exclude=assets/scripts/pages/admin.js` to `RSYNC_ARGS` in `bin/deploy.sh`, with a comment naming the risk
- [X] T008 [P] Create `tests/admin-test.php` using `tests/harness.php`; assert the guard rejects a non-local `REMOTE_ADDR` and a non-dev `SERVER_SOFTWARE`, and that a forged `X-Forwarded-For` does not change the outcome
- [X] T009 [P] Extend `tests/deploy-test.php` to assert every admin path appears in the deploy exclusion list, mirroring the existing `config/`/`cache/`/`.well-known/` assertions
- [X] T010 Register `php tests/admin-test.php` in `bin/test.sh` beside the other unit suites

**Checkpoint**: `sh bin/test.sh --fast` passes; `sh bin/deploy.sh | grep -c admin` returns 0.
The admin cannot be published, and a future edit that removes the exclusion fails the suite.

---

## Phase 3: User Story 1 - Change a price in seconds (Priority: P1) 🎯 MVP

**Goal**: Edit any unit's rent through a form; validate, write atomically, regenerate derived
files, and show what changed — all in one action.

**Independent Test**: Change one rent, save, and confirm the new figure appears on the public
pages, in `/api/v1/pricing`, and in `llms-full.txt`, with no other tool run.

### Tests for User Story 1

- [X] T011 [P] [US1] In `tests/admin-test.php`, assert an invalid rent leaves `property-data.json` **byte-identical** (hash before and after), covering FR-013 and FR-015
- [X] T012 [P] [US1] In `tests/admin-test.php`, assert a valid save rewrites the data AND regenerates `llms.txt`, `llms-full.txt` and `sitemap.xml` in the same call, covering FR-016
- [X] T013 [P] [US1] In `tests/admin-test.php`, assert the change summary reports unit id, field, before and after, covering FR-018

### Implementation for User Story 1

- [X] T014 [US1] Implement `adminLoadUnits()` in `lib/admin.php` reading through `rentalCatalog()` so displayed values equal published ones (FR-020, constitution I)
- [X] T015 [US1] Implement `adminValidateRent()` in `lib/admin.php` per the rules table in `data-model.md`: required, whole number, positive, with the exact operator-facing message for each; a blank or `0` MUST be refused because `0` and "not published" mean different things (constitution II)
- [X] T016 [US1] Implement `adminApplyEdits()` in `lib/admin.php` mutating a decoded copy of `property-data.json` in place — never rebuilding a record from form fields, so no key can be dropped (constitution VII)
- [X] T017 [US1] Implement `adminValidateAll()` in `lib/admin.php` calling `schemaValidate()` against `property-data.schema.json` plus the cross-record rules from `bin/validate-data.php` (unique unit ids, no blocklisted `hospitableId`)
- [X] T018 [US1] Implement `adminWriteAtomic()` in `lib/admin.php` using the temp-file-then-rename pattern from `lib/network.php:43`, returning false rather than throwing on failure
- [X] T019 [US1] Implement `adminRegenerate()` in `lib/admin.php` invoking `bin/generate-static.php` and capturing its result, so a failure can be reported as "saved, but published files are stale" (FR-017)
- [X] T020 [US1] Implement `adminDiff()` in `lib/admin.php` producing the change summary described in `data-model.md`
- [X] T021 [US1] Implement `adminSave()` in `lib/admin.php` sequencing T016→T017→T018→T019→T020 exactly as research R4 specifies, abandoning at the first failure and re-reading from disk rather than trusting the browser's copy
- [X] T022 [US1] Render the unit grid in `admin.php`: property, unit, bedrooms, rent input, the all-in figure from `utilityBilling()` beside it (constitution III), and availability as read-only text (FR-006)
- [X] T023 [US1] Handle `POST action=save` in `admin.php` per `contracts/admin-actions.md`, re-rendering the grid with either the change summary or the field-level errors with submitted values preserved
- [X] T024 [P] [US1] Style the grid in `assets/styles/admin.css` — rent inputs, error state, change summary — using only existing tokens

**Checkpoint**: A price change takes one form submit and reaches every surface. An invalid one
writes nothing. This is the MVP: shipped alone it removes most of the pain.

---

## Phase 4: User Story 2 - Retire and feature units (Priority: P2)

**Goal**: Toggle featured and status in the same grid and the same save.

**Independent Test**: Mark a unit featured, save, and confirm the home page featured cards change.

### Tests for User Story 2

- [X] T025 [P] [US2] In `tests/admin-test.php`, assert a featured toggle survives the save/reload round trip and appears in `searchRentalUnits(['featured' => true])`
- [X] T026 [P] [US2] In `tests/admin-test.php`, assert an unknown status value is refused with a message naming the unit

### Implementation for User Story 2

- [X] T027 [US2] Implement `adminValidateStatus()` in `lib/admin.php` accepting only values already present in the data, per `data-model.md`
- [X] T028 [US2] Extend `adminApplyEdits()` in `lib/admin.php` to handle `featured` (boolean) and `status`, coercing the checkbox's absent-means-false correctly
- [X] T029 [US2] Add featured checkbox and status control to the grid row in `admin.php`, saved by the existing `action=save`
- [X] T030 [P] [US2] Extend `adminDiff()` in `lib/admin.php` to render boolean changes readably (`featured: no → yes`) rather than `false → true`

**Checkpoint**: Rent, featured and status all edit and save together. Stories 1 and 2 both work
independently.

---

## Phase 5: User Story 3 - Publish the change (Priority: P3)

**Goal**: Preview and publish to the live site without leaving the page.

**Independent Test**: Change a rent, publish, and confirm the new figure is live on
micasa.rentals with no other tool run.

### Tests for User Story 3

- [X] T031 [P] [US3] In `tests/admin-test.php`, assert the publish handler refuses when `config/deploy.conf` is absent, pointing at the `.example`
- [X] T032 [P] [US3] In `tests/admin-test.php`, assert the admin invokes `bin/deploy.sh` with **no flags beyond `--go`**, so the script's guards cannot be bypassed (research R6)

### Implementation for User Story 3

- [X] T033 [US3] Implement `adminPublishPreview()` in `lib/admin.php` running `bin/deploy.sh` with no arguments and returning its output verbatim — its dry-run default changes nothing
- [X] T034 [US3] Implement `adminPublish()` in `lib/admin.php` running `bin/deploy.sh --go`, capturing output and exit status, adding no flags of its own
- [X] T035 [US3] Handle `POST action=publish-preview` and `action=publish` in `admin.php`; publish MUST require an explicit `confirm` and MUST follow a preview (FR-020)
- [X] T036 [US3] Render the deploy output in `admin.php` as preformatted text, and report plainly when the live site did not answer correctly (FR-022)
- [X] T037 [US3] Add an unsaved-changes guard in `assets/scripts/pages/admin.js` blocking publish while the form is dirty (FR-021), with a server-side check as the fallback for JS-disabled use
- [X] T038 [P] [US3] Style the publish panel and output block in `assets/styles/admin.css`

**Checkpoint**: Edit → save → preview → publish → verified live, all from one page. SC-008
(under two minutes end to end) is now measurable.

---

## Phase 6: User Story 4 - Manage a unit's photos (Priority: P4)

**Goal**: Add, describe, reorder and unpublish a unit's photos, keeping both data files in
agreement and producing every image variant the site requires.

**Independent Test**: Add a photo with a description, save, and confirm it appears in the
unit's gallery in the chosen position with that description as its accessible text.

### Tests for User Story 4

- [X] T039 [P] [US4] In `tests/admin-test.php`, assert adding a photo produces **all three** variants (`<stem>.webp` 1200×900, `<stem>-600.webp`, `<stem>-600.jpg`) and that a partial set is never left behind — the failure research R2 predicts
- [X] T040 [P] [US4] In `tests/admin-test.php`, assert `property-data.json` `images[]` and `unit-photos.json` `photos[]` agree after add, remove and reorder (FR-009)
- [X] T041 [P] [US4] In `tests/admin-test.php`, assert removal sets `status: dropped` and retains `sourceId`/`sourceUrl` rather than deleting the record (research R5)
- [X] T042 [P] [US4] In `tests/admin-test.php`, assert a non-image upload is refused and nothing is written

### Implementation for User Story 4

- [X] T043 [P] [US4] Create `lib/admin-photos.php` with a file header explaining that the `-600` variants are a correctness requirement, not an optimisation, because `unit.php:196` and `property-detail.js:157` derive the thumbnail path by string replacement
- [X] T044 [US4] Implement `adminPhotoAccept()` in `lib/admin-photos.php` verifying the upload is JPEG, PNG, WebP or HEIC by content, not by extension, refusing anything else with a plain message
- [X] T045 [US4] Implement `adminPhotoVariants()` in `lib/admin-photos.php` producing all three variants with ImageMagick; MUST NOT upscale a smaller source, MUST NOT re-encode an image already at or below target, and MUST favour quality over filesize where they conflict (FR-010)
- [X] T046 [US4] Implement `adminPhotoAdd()` in `lib/admin-photos.php` writing all three variants first and appending to both data files only if every variant succeeded — so a failure never leaves a broken card
- [X] T047 [US4] Implement `adminPhotoRemove()` in `lib/admin-photos.php` removing the path from `images[]`, setting the manifest `status` to `dropped`, and leaving files on disk
- [X] T048 [US4] Implement `adminPhotoReorder()` in `lib/admin-photos.php` updating `images[]` order and each manifest `order` together, with position 0 as the lead image
- [X] T049 [US4] Implement `adminPhotosWrite()` in `lib/admin-photos.php` writing both data files atomically, so they can never disagree (FR-009)
- [X] T050 [US4] Render the per-unit photo manager in `admin.php`: thumbnails, alt-text field per photo, remove control, file input
- [X] T051 [US4] Handle `POST action=photo-add`, `photo-remove` and `photo-reorder` in `admin.php` per `contracts/admin-actions.md`
- [X] T052 [US4] Add the warnings in `admin.php` — before saving a photo with no description, and before removing a unit's last photo (FR-011) — as confirmations rather than blocks
- [X] T053 [US4] Implement drag-to-reorder in `assets/scripts/pages/admin.js`, degrading to a numeric order field when JavaScript is unavailable
- [X] T054 [P] [US4] Style the photo manager grid in `assets/styles/admin.css`

**Checkpoint**: All four user stories work independently.

---

## Phase 7: Polish & Cross-Cutting Concerns

- [X] T055 [P] Add an "Admin" row to the `bin/` table in `PROJECT_STRUCTURE.md` and a short section stating it is local-only and never deployed
- [X] T056 [P] Note in `docs/DATA-SCHEMA.md` that `property-data.json` and `unit-photos.json` now have a second writer, and that both must be updated together
- [X] T057 [P] Remove the "Admin page" line from `BACKLOG.md` once shipped
- [X] T058 Run `sh bin/test.sh` in full and confirm every stage passes with no new skips
- [X] T059 Walk `quickstart.md` end to end as written, including every refusal case, and correct anything that does not match reality
- [X] T060 Verify against production that `https://www.micasa.rentals/admin.php` returns 404 — the decisive check that the admin never shipped

---

## Dependencies & Execution Order

### Phase Dependencies

```text
Phase 1 Setup
   └─▶ Phase 2 Foundational  ⚠️ BLOCKING — nothing may proceed past this
          └─▶ Phase 3 US1 (P1)  ── MVP
                 ├─▶ Phase 4 US2 (P2)   independent of US3/US4
                 ├─▶ Phase 5 US3 (P3)   independent of US2/US4
                 └─▶ Phase 6 US4 (P4)   independent of US2/US3
                        └─▶ Phase 7 Polish
```

- **Phase 2 blocks everything.** Until the guard and the deploy exclusion exist, every
  subsequent phase adds a way to write data that could be published to a public host.
- **US1 blocks US2, US3 and US4** because all three reuse its save pipeline (`adminSave`,
  `adminValidateAll`, `adminWriteAtomic`, `adminRegenerate`).
- **US2, US3 and US4 do not block each other** — after US1, they can be built in any order or
  concurrently.

### Task-Level Notes

- T005 → T006 (the guard must exist before it is called)
- T007 → T009 (exclusions must exist before they can be asserted)
- T016 → T021 (the sequencer needs its steps)
- T045 → T046 (variants must be produced before either data file is touched)
- T049 depends on T046, T047 and T048 — all three mutate what it writes

---

## Parallel Execution Examples

**Phase 1** — four independent files:

```text
T001  lib/admin.php
T002  assets/styles/admin.css
T003  assets/scripts/pages/admin.js
```

**Phase 2** — after T007 lands:

```text
T008  tests/admin-test.php
T009  tests/deploy-test.php
```

**Phase 3** — write all three tests together, then implement:

```text
T011, T012, T013   (same file, but independent assertions)
T024               (stylesheet, independent of the PHP)
```

**Phase 6** — the four test tasks are independent of each other:

```text
T039, T040, T041, T042
```

**After US1 completes**, three whole phases can proceed in parallel:

```text
Phase 4 (US2)  ──┐
Phase 5 (US3)  ──┼── independent
Phase 6 (US4)  ──┘
```

---

## Implementation Strategy

### MVP scope

**Phases 1–3 only** (T001–T024). That delivers a working price editor with validation, atomic
writes, automatic regeneration and a change summary — the six-step ritual reduced to one form
submit, and the class of bug where prices go live but `llms.txt` does not is eliminated.

Stop and use it before building more. If photo editing turns out to matter less than expected
in practice, Phase 6 is 16 of the 60 tasks that need not be spent.

### Incremental delivery

| Increment | Phases | Delivers |
|---|---|---|
| 1 | 1–2 | Nothing user-visible; the admin provably cannot reach production |
| 2 | 3 | **MVP** — price editing end to end |
| 3 | 4 | Featured and status in the same save |
| 4 | 5 | Publish without leaving the page |
| 5 | 6 | Photo management |
| 6 | 7 | Docs, full suite, production check |

### Why increment 1 ships nothing visible

It will look like wasted effort. It is the opposite: `bin/` is not excluded from deployment
today, so the first version of `admin.php` written without it would be published to a public
host as an unauthenticated write endpoint. Building it first means no later phase can leak,
and the test added in T009 means no later edit can quietly remove the protection.
