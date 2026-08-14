<!--
SYNC IMPACT REPORT
==================
Version change: (template placeholders) → 1.0.0
Rationale: MAJOR/initial. First concrete ratification; every placeholder replaced with
principles already enforced by the codebase, its test suite, and its docs.

Principles defined (13):
  I.    One Canonical Model
  II.   Null Is Not Zero
  III.  Quote The Whole Cost
  IV.   Say Only What Is True
  V.    Facts Are Server-Rendered
  VI.   No Build Step
  VII.  Uniform Record Shape
  VIII. Schema Changes Move Together
  IX.   Generated Files Are Generated
  X.    Tests Gate Deploys
  XI.   Deploy Safely
  XII.  Secrets Never Enter Git
  XIII. Comments Explain Why

Sections added:
  - Core Principles (replacing PRINCIPLE_1..5 placeholders; expanded to 13)
  - Technology Constraints (was SECTION_2_NAME)
  - Development Workflow (was SECTION_3_NAME)
  - Governance

Sections removed: none (all template slots filled)

Deferred TODOs: none. RATIFICATION_DATE derived from the repository's first commit
(2025-07-28); amend if the project predates version control.

Templates requiring no change: plan/spec/tasks templates read this file at runtime.
-->

# Mi Casa Rentals Constitution

Mi Casa Rentals is a PHP 8 + vanilla JavaScript website for furnished rentals in Pensacola,
Florida, which also publishes its catalog as a public REST API, a Model Context Protocol
server, and the llms.txt convention. Its audience is therefore three-fold: prospective
tenants, search engines, and AI agents. Every principle below exists because the same data
must reach all three without disagreeing with itself, and because a rental listing is a
financial claim someone will act on.

## Core Principles

### I. One Canonical Model

Every consumer — the pages, the REST API, the MCP server, `llms.txt`, the sitemap, and the
JSON-LD — MUST read `lib/rental-model.php`. Nothing else may re-read
`assets/data/property-data.json` to re-derive a fee, a URL, or an availability date.

Rationale: four surfaces independently deriving the same figure is four chances to disagree,
and the disagreement surfaces to a tenant as a wrong price. Adding a consumer means calling
the model, never re-implementing it.

### II. Null Is Not Zero

An undisclosed figure MUST carry `amount: null` and `disclosed: false`, and MUST render as
"contact us" — never as `$0`, and never by silently omitting the row.
`moveInCost.total` MUST be `null` whenever any component of it is undisclosed, with the
missing keys named in `undisclosed`.

Rationale: `0` means "this charge does not apply"; `null` means "we have not published it".
Collapsing them tells someone a fee does not exist. A partial sum is worse than no sum: it
reads as a complete quote and understates what is owed.

### III. Quote The Whole Cost

Advertised rent that excludes utilities MUST be shown beside the all-in figure wherever a
price appears. `apiPriceRange()` MUST report `rent` and `allIn` separately and MUST NOT offer
a single `min`/`max`.

Rationale: one property bundles utilities and three do not, so a rent-derived range puts an
all-in figure at the bottom and a utilities-excluded one at the top — understating the real
ceiling by $400/month. A quote that quietly omits a required cost is the surprise that loses
a tenant at signing.

### IV. Say Only What Is True

Published claims MUST be verifiable against reality. A short claim that can be stood behind
is REQUIRED over an exhaustive list that cannot. Where a fact has nuance, the nuance MUST be
structural (a data field) rather than left to each surface to phrase carefully.

Rationale: the move-in-ready inventory shrank from 40 items to 5 highlights because four of
the forty were wrong. "Minimum lease: 6 months" was repeated across the site, the API and the
MCP server as a rule the business does not have — traceable to a field named
`minimumLeaseMonths`. Consumers repeat what the data calls things.

### V. Facts Are Server-Rendered

Crawlers and visitors without JavaScript MUST see real content, including prices and
availability. A page built to rank MUST NOT put its facts behind JavaScript.

Rationale: the crawler deciding whether to rank a page runs no JavaScript. `lib/seo-content.php`
exists for exactly this, and the client renderers replace its output for interactive visitors.

### VI. No Build Step

The stack is PHP 8.1+ (curl, json, mbstring) and vanilla JavaScript. There MUST be no
composer, no framework, no bundler, and no `vendor/`. Edit a file, reload the page.

Rationale: this is a small site maintained by one person. Every dependency is a future
migration. The only npm dependency is Playwright, and the site itself needs none.

### VII. Uniform Record Shape

Every property MUST carry every property key; every unit MUST carry every unit key. `null`
means "not applicable or unknown"; a key is NEVER omitted. Consumers MUST test for `null`,
never for key presence. `bin/validate-data.php` enforces this.

Rationale: uniformity is what lets a consumer render a complete table with no key checks, and
what makes a missing field a validation failure instead of a silent blank.

### VIII. Schema Changes Move Together

`schema/property-data.schema.json`, `schema/rental-catalog.schema.json` and
`lib/rental-model.php` MUST change as one unit. `php bin/validate-data.php` MUST pass
afterwards. `RENTAL_SCHEMA_VERSION` MUST be bumped — minor to add a field, major to remove or
rename one.

Rationale: both schemas set `additionalProperties: false`, so a change to one without the
others fails loudly rather than drifting quietly. The version is how a consumer knows.

### IX. Generated Files Are Generated

`llms.txt`, `llms-full.txt` and `sitemap.xml` are built from the property data by
`bin/generate-static.php` and MUST be regenerated whenever that data changes. They MUST NOT
be hand-edited.

Rationale: they are served as static files, so a stale one is invisible — the site looks
correct while every AI crawler reads last month's prices.

### X. Tests Gate Deploys

`sh bin/test.sh` MUST pass before shipping. A suite that cannot run MUST be reported as a
skip with its reason and MUST NEVER be counted as a pass.

Rationale: a silently-skipped suite is how a broken test stays green for months.

### XI. Deploy Safely

`bin/deploy.sh` MUST dry-run by default. It MUST NOT touch `config/`, `cache/`,
`.well-known/` or `.deployed` on the server, and MUST refuse any directory that does not
fingerprint as this project.

Rationale: `rsync --delete` is one wrong path from emptying a live web root, and the hosting
account carries several unrelated sites. `.well-known/` holds the host's certificate
validation — deleting it breaks renewal silently and takes HTTPS down months later.

### XII. Secrets Never Enter Git

`config/hospitable.php` and `config/deploy.conf` MUST remain gitignored, each with a committed
`.example` template. Credentials MUST NOT be embedded in scripts, workflows, or documentation.

Rationale: the deploy authenticates with an SSH key precisely so no password exists to leak.

### XIII. Comments Explain Why

Non-obvious decisions MUST carry a comment explaining the reasoning, especially where a naive
change would reintroduce a fixed bug.

Rationale: most rules above were learned from a specific failure. A comment recording that
failure is what stops the next edit from undoing it.

## Technology Constraints

- **Runtime**: PHP 8.1+ with `curl`, `json`, `mbstring`. No other extensions may be assumed.
- **Data store**: `assets/data/property-data.json`, version-controlled. There is no database;
  introducing one requires an amendment under Governance.
- **Filesystem**: the host MUST provide a persistent writable disk. `lib/hospitable.php` and
  `lib/network.php` cache to disk, so ephemeral-filesystem platforms are disqualified.
- **Front end**: Bootstrap 5 via CDN plus `assets/styles/custom.css`. `palmera.php` is the one
  sanctioned exception, carrying its own design system.
- **External services**: Hospitable (availability, server-side PAT) and the Gulf Coast Dev
  network feed. Both MUST degrade gracefully when unreachable.
- **Assets**: local CSS and JS MUST be wrapped in `assetv()` for cache-busting.

## Development Workflow

1. Change the data or the code.
2. `php bin/validate-data.php` — schemas, cross-record rules, and shape uniformity.
3. `php bin/generate-static.php` — rebuild the derived files (Principle IX).
4. `sh bin/test.sh` — the full suite (Principle X).
5. `sh bin/deploy.sh` — dry run, review what would change.
6. `sh bin/deploy.sh --go` — deploy, which repeats 2–4 and then smoke-tests the live site.

Commits SHOULD explain why a change was made, not merely what changed. Work that adds a
consumer of the rental data MUST state which principle governs it.

## Governance

This constitution supersedes ad-hoc practice. Where an existing file conflicts with it, the
constitution wins and the file is a defect to be fixed.

**Amendments** require: a written rationale, a version bump per the policy below, and an
update to any documentation the amendment contradicts (`docs/DATA-SCHEMA.md`, `docs/API.md`,
`docs/MCP.md`, `PROJECT_STRUCTURE.md`).

**Versioning policy** — semantic:
- **MAJOR**: a principle is removed or redefined in a backward-incompatible way.
- **MINOR**: a principle or section is added, or guidance materially expanded.
- **PATCH**: clarifications, wording, and typo fixes that do not change meaning.

**Compliance review**: every specification and implementation plan MUST be checked against
these principles before implementation begins. Any deviation MUST be justified in writing in
the plan's Complexity Tracking section, or the plan MUST be revised. Reviewers SHOULD treat an
unexplained deviation as a blocking defect.

**Runtime guidance** for day-to-day development lives in `PROJECT_STRUCTURE.md`, with the data
contract in `docs/DATA-SCHEMA.md`, the REST surface in `docs/API.md`, and the MCP surface in
`docs/MCP.md`.

**Version**: 1.0.0 | **Ratified**: 2025-07-28 | **Last Amended**: 2026-08-14
