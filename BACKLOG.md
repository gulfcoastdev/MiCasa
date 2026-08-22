# Backlog

Known work that is not currently specified. Anything substantial should graduate to a Spec Kit
feature (`/speckit-specify`) rather than being implemented straight from a line here.

Active feature work lives in `specs/`. Project principles that govern any of this are in
`.specify/memory/constitution.md`.

---

## Accepted risks

Things we know about and have deliberately chosen not to fix. Listed so the decision is a
record rather than an oversight.

- **Concurrent edits are not detected.** The admin (`specs/001-rental-data-admin`) does not
  check whether `assets/data/property-data.json` changed since the page was loaded. Editing it
  in a text editor while the admin is open, or switching branches, can lose that edit on save.
  Accepted 2026-08-14 in exchange for simplicity: one operator, and the file is
  version-controlled, so a lost edit is recoverable from history. Revisit if a second person
  ever edits data, or if the admin becomes remotely reachable.

- **Availability can read as "available" across a one-day turnover gap.** Known and accepted;
  see the note in the availability model. Do not "fix" without understanding why.

---

## Correctness

- **Verify the move-in-ready claims against a real unit.** Two of the five published highlights
  are still my inference rather than confirmed fact: "Furniture throughout, plus a desk or work
  surface" and, within the summary, the spare linen set. Every other line was confirmed. These
  are published in the API, the structured data and `llms.txt`, so an inaccurate one is a
  promise a tenant can arrive and disprove. **Needs the owner to walk a unit.**

- **Nine screening fields are `null`** — credit check, background check, eviction check, income
  requirement, minimum credit score, government ID, processing time, application URL, notes.
  Consumers correctly render "contact us", so nothing is broken, but the application terms are
  unpublished. **Needs the owner to confirm the real policy.**

---

## Features

- **Photos on the listing page unit cards.** The home page rows gained thumbnails; `listing.php`
  renders through a different renderer (`property-detail.js`) and was left alone. Same helper
  (`unitThumb()`) would serve it.

- **Palmera's move-in-ready section.** `palmera.php` carries its own design system and no
  Bootstrap, so the shared component does not fit. Needs the section hand-built in Palmera's
  own styling, or the component made style-agnostic.

- **Unit designators in addresses.** Six units carry their own house number
  (`streetNumber` in `assets/data/property-data.json`): 1810/1812/1816/1818 W Gadsden and
  4969/4971 Yacht Harbor Dr — those are live. The remaining six share a street number and need
  a UNIT DESIGNATOR instead, which `streetNumber` cannot express on its own:

  | Units | Should read |
  |---|---|
  | `rebecca-unit-a`…`d` | 1625 Rebecca Street, Apt A / Unit A (…B, C, D) |
  | `gadsden-duplex-a`/`b` | 1918 W Gadsden St #A / Unit A (and B) |

  Today all four Rebecca units show a bare "1625 Rebecca Street" and both duplex units show
  "1918 W Gadsden St", so a tenant cannot tell from the page which door is theirs. Deliberately
  left null rather than guessed: a wrong house number on a rental listing is worse than a
  shared one.

  Needs a second optional field (`unitDesignator`, e.g. "Apt A") that `unitAddress()` in
  `lib/rental-model.php` appends after the street line. The exact form — "Apt A" vs "Unit A"
  vs "#A" — is the open question, and USPS prefers the abbreviated secondary designator ("Apt
  A", "Unit A") over "#". Whatever is chosen must flow to the JSON-LD `PostalAddress`, which is
  what a crawler quotes: `streetAddress` should carry the designator too.

- **An `/api/listings` alias.** The catalog is at `/api/v1/units`, but `/api/listings` is the
  path a stranger guesses first. Cheap, and the endpoint registry makes it a one-entry change.

---

## Housekeeping

- **`.github/workflows/deploy.yml` is untracked.** Written, never committed: the GitHub token
  in use lacks the `workflow` scope, so pushing it is rejected. Largely redundant now that
  `bin/deploy.sh` does the job locally. Either grant the scope and commit it, or delete the
  file and stop carrying a decision that was never made.

- **The deploy stamp on the server lags the current commit.** `.deployed` reads whatever SHA
  last shipped; a deploy that ran before later commits shows as `dirty:N`. Self-correcting on
  the next `sh bin/deploy.sh --go`.
