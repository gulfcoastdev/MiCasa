# Quickstart: Rental Data Admin

How to run the admin and verify each user story end to end. Written to be followed by someone
who did not build it.

Implementation detail lives in [plan.md](./plan.md) and [research.md](./research.md); field
rules in [data-model.md](./data-model.md); action behaviour in
[contracts/admin-actions.md](./contracts/admin-actions.md).

---

## Prerequisites

| Requirement | Check | Why |
|---|---|---|
| PHP 8.1+ | `php -v` | Project floor — `array_is_list`, enums |
| ImageMagick | `magick -version` | Photo variants (US4) |
| Clean data | `php bin/validate-data.php` | Start from a known-good state |
| Deploy configured | `config/deploy.conf` exists | Only needed for US3 |

**Back up before first use.** The admin writes to real data files:

```sh
git status --porcelain assets/data/    # ideally empty before you begin
```

Everything below is recoverable with `git checkout -- assets/data/` because the data is
version-controlled — which is the reason the accepted concurrent-edit risk is tolerable.

---

## Start

```sh
php -S localhost:8000 bin/router.php
```

Then open **http://localhost:8000/admin.php**

Pass the router. Without it, unmatched paths fall through to `index.php`, so a typo'd admin URL
would silently render the home page rather than a 404.

---

## Verify the access gate (do this first)

This is the one check whose failure is a security problem rather than a bug.

```sh
# 1. From this machine — expect the page
curl -s -o /dev/null -w '%{http_code}\n' http://localhost:8000/admin.php          # 200

# 2. Pretending to be remote — expect refusal
curl -s -o /dev/null -w '%{http_code}\n' -H 'X-Forwarded-For: 8.8.8.8' \
     http://localhost:8000/admin.php                                              # 200 — see note

# 3. Not shipped to production — the one that matters most
curl -s -o /dev/null -w '%{http_code}\n' https://www.micasa.rentals/admin.php     # 404

# 4. Excluded from deployment
sh bin/deploy.sh | grep -c admin                                                  # 0
```

**Note on (2)**: a forged header MUST NOT change the outcome — the gate reads `REMOTE_ADDR`,
which a client cannot set. The test asserts the header is ignored, not that the request fails.

Check (3) is the decisive one: the file should not exist in production at all.

---

## US1 — Change a price (P1)

1. Open the admin. All 12 units are listed with their current rent and all-in figure.
2. Change one rent, e.g. Rebecca Unit D to `1585`.
3. Save.

**Expect**: a change summary reading `rebecca-unit-d · rent · 1590 → 1585`.

Verify it reached everywhere, without running anything else:

```sh
curl -s "http://localhost:8000/api/v1/pricing?unit=rebecca-unit-d" | grep -o '"amount": [0-9]*'
grep -o 'Unit D:.*' llms-full.txt          # regenerated, not stale
git diff --stat assets/data/ llms*.txt sitemap.xml
```

**Now prove it refuses bad input** — the more important half:

| Enter | Expect |
|---|---|
| `1,590.50` | Rejected: whole dollars only |
| `0` | Rejected: would publish the unit as free |
| *(blank)* | Rejected: rent is required |
| `abc` | Rejected: not a number |

After each rejection:

```sh
git diff --stat assets/data/property-data.json    # MUST be empty — nothing written
```

That the file is byte-identical after a failed save is the acceptance criterion for FR-013 and
FR-015. A partially-written data file breaks the whole site.

---

## US2 — Feature and retire units (P2)

1. Mark a different unit featured; unmark the current one.
2. Save.

```sh
curl -s "http://localhost:8000/api/v1/units?featured=true" | grep -o '"id": "[^"]*"'
```

Expect exactly the units you flagged. The home page's featured cards read the same data, so
reload it and confirm they match.

---

## US3 — Publish (P3)

1. Make a change and save it.
2. Press **Preview** — expect the deploy dry run, showing only the files you touched.
3. Press **Publish** and confirm.

**Expect**: the deploy's own output — validation, regeneration, tests, sync, stamp, then six
live URLs returning 200.

```sh
curl -s https://www.micasa.rentals/api/v1/pricing?unit=rebecca-unit-d | grep amount
```

**Also verify it refuses when it should**:
- Edit a field but do **not** save, then press Publish → refused, told to save first (FR-021)
- Preview must show the file list **before** anything is sent (FR-020)

---

## US4 — Photos (P4)

1. Open a unit's photo manager.
2. Add an image straight from a camera or phone — deliberately large, no preparation.
3. Write a description of what it shows.
4. Drag it to first position. Save.

**Verify all three variants exist** — the check that catches the failure mode in research R2:

```sh
ls assets/images/units/rebecca-unit-a/ | tail -5
# every stem needs: <stem>.webp, <stem>-600.webp, <stem>-600.jpg
```

```sh
# Dimensions and quality
magick identify assets/images/units/rebecca-unit-a/<stem>.webp        # 1200x900
magick identify assets/images/units/rebecca-unit-a/<stem>-600.webp    # 600x450
```

Open the photo at full size and confirm it does not look soft or blocky. FR-010 puts quality
above filesize; if the image is visibly degraded, the pipeline is wrong regardless of how small
it got.

**Verify both files agree** — the integrity constraint:

```sh
php -r '
require "lib/rental-model.php";
$u = rentalUnitDetail("rebecca-unit-a");
$alts = array_filter(array_column($u["media"]["images"], "alt"));
printf("photos: %d, with real alt text: %d\n", count($u["media"]["images"]), count($alts));'
```

Both counts should match. A photo appearing in the gallery with a generic fallback alt means
`property-data.json` and `unit-photos.json` have drifted — exactly what FR-009 forbids.

**Then check the site**:
- The reordered photo is now the card thumbnail and the Open Graph image
- A removed photo appears nowhere, and its manifest entry reads `status: dropped` rather than
  being deleted

---

## Run the tests

```sh
php tests/admin-test.php     # this feature
sh bin/test.sh               # everything, including the deploy exclusion
```

---

## If something goes wrong

| Symptom | Cause | Fix |
|---|---|---|
| 403 on `admin.php` | Not served from localhost, or not via `php -S` | Use the dev server, not Apache |
| Blank page, no error | PHP fatal | Check the terminal running `php -S` |
| Save says stale files | Data written, regeneration failed | `php bin/generate-static.php` |
| Photo added, card broken | `-600` variants missing | The bug research R2 predicts — check the pipeline |
| Publish refused | `config/deploy.conf` missing | Copy the `.example` and fill it in |
| Anything unexpected | — | `git checkout -- assets/data/` restores the data |
