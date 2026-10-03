# Mi Casa Rentals — project structure

Furnished short- and long-term rentals in Pensacola, FL.

**PHP 8 + vanilla JS. No build step, no framework, no `composer`, no `vendor/`.**
Edit a file, reload the page. The only npm dependency is Playwright for tests;
the site itself needs none.

```sh
php -S localhost:8000 bin/router.php   # run it
php bin/validate-data.php              # check the data
sh bin/deploy.sh                       # dry run — see what would change
sh bin/deploy.sh --go                  # deploy it
```

Pass the router. `php -S` ignores `.htaccess` and serves `index.php` for any
path it cannot resolve, so without it the short ad routes (`/one-bedroom` and
friends) answer 200 with the home page instead of the property they name.

---

## Where things live

```
/
├── index.php                  Home — hero, property grid, map
├── listing.php                Property detail (?slug=…), one per property
├── unit.php                   Unit detail (?unit=…), gallery + live availability
├── palmera.php                Downtown Palmera landing page (bespoke design)
├── corporate-housing.php      Corporate / relocation landing page (data-driven)
├── api.php                    Public API documentation page
├── admin.php                  Rental data admin — LOCAL ONLY, never deployed
├── about.php                  About + Gulf Coast Dev network (live feed, lib/network.php)
├── property.php               Legacy URL 301 redirector
├── mcp.php                    MCP server (JSON-RPC) — an API, not a page
│
├── api/                       Public REST API, one file per endpoint — see docs/API.md
│   ├── index.php              /api/v1 discovery document
│   ├── pricing.php  units.php  properties.php  catalog.php
│   ├── availability.php  move-in-costs.php  move-in-ready.php  contact.php
│   └── openapi.php            OpenAPI 3.1 spec, generated from the registry
│
├── llms.txt  llms-full.txt  sitemap.xml     GENERATED — never hand-edit
├── robots.txt                               hand-maintained
│
├── assets/
│   ├── data/
│   │   ├── property-data.json    ★ source of truth: properties, units, fees
│   │   └── landmarks.json        ★ map points of interest
│   ├── scripts/                  12 plain JS files, no bundler
│   │   ├── data/property-data.php   emits the merged data as a JS global
│   │   ├── pages/                   per-page renderers
│   │   └── utils/
│   ├── styles/                   custom.css · palmera.css · unit.css · api-docs.css
│   ├── images/  (units/ · palmera/ · share/ = link-preview images)  logo/
│
├── lib/                       server-side logic
├── components/                reusable page parts
├── bin/                       maintenance scripts
├── schema/                    JSON Schema contracts
├── docs/                      DATA-SCHEMA.md · MCP.md · API.md
├── config/                    secrets (gitignored)
├── cache/hospitable/          API cache (gitignored, regenerated at runtime)
└── tests/
```

## `lib/` — the logic

| File | Role |
|---|---|
| `property-store.php` | **The join.** Loads the JSON and merges live Hospitable availability. |
| `rental-model.php` | **The canonical model.** Resolves fees, move-in costs, URLs, distances. Everything downstream reads this. |
| `hospitable.php` | Hospitable API client, concurrent fetch, TTL file cache, stale fallback. |
| `landmarks.php` | Map landmarks + straight-line distance from a property. |
| `jsonld.php` | schema.org JSON-LD, server-rendered for crawlers. |
| `seo-content.php` | Server-rendered HTML for content JS would otherwise inject. |
| `llms.php` / `sitemap.php` | Builders for the generated static files. |
| `api.php` | **The public REST API's shared layer** — envelope, CORS, ETag caching, errors, and the endpoint registry every `api/*.php` file, the docs page and the OpenAPI spec read. |
| `mcp-tools.php` | MCP tool + resource definitions (transport-agnostic). |
| `schema-validate.php` | Dependency-free JSON Schema validator. |
| `assets.php` | `assetv()` — cache-busting for local CSS/JS. |
| `admin.php` / `admin-photos.php` | **The admin's logic.** Localhost guard, save pipeline, photo variants. Excluded from deployment. |
| `palmera-reviews.php` | Reads Palmera reviews out of the shared store. |

## `bin/` — maintenance

| Script | What it does |
|---|---|
| `validate-data.php` | Validates both data files + cross-record rules + shape uniformity. **Run before deploying.** |
| `generate-static.php` | Rebuilds `llms.txt`, `llms-full.txt`, `sitemap.xml`. **Run after editing data.** |
| `refresh-availability.php` | Forces a Hospitable refresh (`--force`). |
| `geocode-landmarks.php` | Fills landmark coordinates from OpenStreetMap. |
| `mcp-smoke.sh` | End-to-end test of the MCP endpoint (16 checks). |
| `deploy.sh` | **Deploys to the live server over SSH.** Validates, regenerates, tests, syncs, then smoke-tests the live site. Dry run by default. |

## External dependencies

| What | Where from | Key needed? |
|---|---|---|
| Bootstrap 5.3.3 | jsDelivr — `index.php`, `listing.php` only | No |
| Leaflet 1.9.4 | unpkg, SRI-pinned | No |
| CARTO Positron tiles | CARTO CDN | **No** |
| Google Fonts | Palmera only | No |
| Hospitable API | server-side, PAT in `config/` | Yes (server-side only) |

No mapping API key exists anywhere in this project — that is deliberate. A key in
front-end code is a key that leaks, and a leaked key on a metered mapping service
is a billing incident.

`palmera.php` deliberately does **not** load Bootstrap. It has its own design
system: Cormorant Garamond + Hanken Grotesk, and a sand / teal / green section
rotation where no two adjacent sections share a background. Its unit cards are
the same `components/unit-row.php` as the home page, styled by
`assets/styles/unit-card.css` (no Bootstrap, so palmera can load it).

---

## The data flow

Everything routes through one path, which is what stops the website, the AI
files, and the MCP server from disagreeing with each other:

```
assets/data/property-data.json          hand-authored source of truth
        │
        ├─ lib/property-store.php       merges LIVE Hospitable availability
        │
        ├─ lib/rental-model.php         resolves fees, costs, URLs, distances
        │
        └──►  index.php · listing.php · unit.php · palmera.php
              corporate-housing.php · api.php
              api/*.php (REST) · mcp.php (MCP)
              llms.txt · llms-full.txt · sitemap.xml · JSON-LD
```

Nothing should re-read `property-data.json` and derive its own version of a fee
or a URL. That is exactly the drift `schema/` exists to prevent.

---

## Updating content

### Properties, units, pricing, reviews

Edit `assets/data/property-data.json`, then:

```sh
php bin/validate-data.php      # catches typos, wrong types, missing keys
php bin/generate-static.php    # rebuilds llms.txt, llms-full.txt, sitemap.xml
```

Or just run `sh bin/deploy.sh --go`, which does both of those, runs the tests,
syncs, and then checks the live site answered. `sh bin/deploy.sh` on its own is
a dry run and changes nothing.

Both steps matter on their own too: `llms.txt`, `llms-full.txt` and `sitemap.xml`
are real static files built from the property data, and they go stale silently
if you edit prices and skip the regeneration.

### The admin

`admin.php` edits rents, featured flags, status and photos through a form
instead of by hand, validating before it writes and rebuilding `llms.txt`,
`llms-full.txt` and `sitemap.xml` in the same action. It can also publish.

```sh
php -S localhost:8000 bin/router.php   # then open http://localhost:8000/admin.php
```

**It is local only and is never deployed.** It writes data from a web request
and has no authentication, because its security model is that it is
unreachable. Three defences keep it that way: it refuses a non-loopback
`REMOTE_ADDR`, it refuses anything that is not PHP's built-in server, and
`bin/deploy.sh` excludes it. `tests/admin-test.php` and `tests/deploy-test.php`
both fail if the exclusion is removed.

Availability is not editable there — Hospitable overwrites it on every request.

### Deploying

`bin/deploy.sh` rsyncs over SSH, with settings in `config/deploy.conf`
(gitignored — copy `config/deploy.conf.example`). It authenticates with an SSH
key, so no password is stored anywhere.

`config/` and `cache/` on the server are **never** touched: the Hospitable PAT
lives only in the former and is gitignored, so a sync from a clean checkout
would delete it and take availability down sitewide. `tests/deploy-test.php`
fails if either exclusion is removed.

### Availability — you don't update this

Move-in dates come from **Hospitable automatically**, keyed on each unit's
`hospitableId`. The `availableDate` in the JSON is a dead seed value; editing it
changes nothing. It refreshes itself hourly. To push a change live now:

```sh
php bin/refresh-availability.php --force
```

### Map landmarks

Edit `assets/data/landmarks.json`, then `php bin/geocode-landmarks.php`. It only
fills entries with `coordinates: null`, so hand-corrections survive a re-run. Set
`"approximate": true` on any pin you place by hand — it surfaces to visitors as
"(approx.)" automatically.

### Photos

Drop files in `assets/images/`, reference the path in the
JSON. **Optimize first** — that folder is already ~64 MB, the single biggest
performance problem on the site. Roughly:

```sh
magick in.png -strip -quality 82 out.jpg
cwebp -q 78 in.png -o out.webp
```

### CSS / JS

Edit directly. Any new local CSS/JS **must** be wrapped in `assetv()` from
`lib/assets.php` — it appends the file's mtime so browsers pick up changes with
no hard refresh. Skip it and users get stale cached copies.

### Secrets

`config/hospitable.php` holds the Hospitable PAT and is gitignored. Copy
`config/hospitable.example.php` to create it.

---

## Testing

One command runs everything:

```sh
sh bin/test.sh            # every suite that can run here
sh bin/test.sh --fast     # pure tests only — no server, no network
```

Stages that need something absent are reported as **skip with the reason**,
never as a pass. The script exits non-zero if anything fails, so it can gate a
deploy.

| Suite | Covers | Needs |
|---|---|---|
| `bin/validate-data.php` | Both data files against their schemas, cross-record rules, unit-shape uniformity | — |
| `tests/availability-test.php` | Hospitable date maths, cache freshness | — |
| `tests/fees-test.php` | Fee resolution, move-in totals, disclosed vs zero | — |
| `tests/landmarks-test.php` | Haversine distances, honest labelling, map payload | — |
| `tests/schema-test.php` | The validator itself — mostly negative cases | — |
| `tests/deploy-test.php` | The deploy script's exclusion list — that `config/` and `cache/` on the server survive an rsync `--delete` | — |
| `tests/api-test.php` | Every REST endpoint: envelope, status codes, ETag/304, CORS, filters, error codes, and that no undisclosed fee ever surfaces as `$0` | `php-cgi` |
| `tests/mcp-test.php` | MCP tool contract, argument validation, error behaviour | reads the catalog |
| `bin/mcp-smoke.sh` | The MCP endpoint over real HTTP | server on :8000 |
| `tests/unit-card-js-test.mjs` | The shared client-side helpers, actually executed | Node |
| `tests/*.spec.js` | Rendered pages, the map, the nearby list | Node + Playwright browsers |

The PHP suites use a small shared harness (`tests/harness.php`) rather than
PHPUnit, because there is no composer in this project.

Node is installed via fnm, which is activated in `~/.zshrc` — read only by
interactive shells. `bin/test.sh` therefore runs `fnm env` itself when `node` is
absent from `PATH`, so the JS stages do not silently skip under an editor or CI.

`tests/api-test.php` drives each endpoint through `php-cgi` in its own process.
It needs no web server, but it does need `php-cgi` on `PATH`: `apiSend()` calls
`exit()` by design, so including the endpoints in-process would end the suite on
the first assertion, and only a real CGI request exposes the status line and
headers the 304/405/CORS checks assert against.

`tests/unit-card-js-test.mjs` needs no `npm install` — plain node, no packages.
It exists because the PHP suites can only check that the renderers *call* the
shared helpers; they cannot catch a helper and its callers disagreeing about the
shape of a result, which is how a featured card once rendered `$NaN/mo`. It runs
the helpers over the real property data and rejects `NaN`/`undefined` in any
rendered string, then checks every key each renderer reads actually exists.

**The Playwright specs additionally need the browser binaries:**

```sh
npm install && npx playwright install
npm run test:browser
```

`tests/basic-functionality.spec.js` and `tests/property-details.spec.js` still
target a `file://index.html` that no longer exists and need rewriting before
they will pass.

### Writing a new PHP test

```php
require_once __DIR__ . '/harness.php';
require_once __DIR__ . '/../lib/thing.php';

check('what it should do', actual(), 'expected');   // strict ===
checkNear('a float', $miles, 4.4, 0.05);
checkThrows('bad input is rejected', fn() => f(null), 'McpToolError');

testReport('my suite');
```

Then add a `run` line to `bin/test.sh`. Prefer synthetic fixtures over live data
so a suite asserts behaviour rather than whatever today's figures happen to be.

## Further reading

- `docs/DATA-SCHEMA.md` — the data contract, fees, and how the join works
- `docs/MCP.md` — the MCP server, its tools, and how to connect a client
- `docs/API.md` — the public REST API, its registry, envelope, and route table
