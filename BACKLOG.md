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

- **`docs/DATA-SCHEMA.md:94` is stale.** It states "All fee amounts are currently `null` —
  placeholders awaiting real figures." They are filled in: deposit $750, cleaning $150,
  application $50, pet $100. The paragraph explaining `null` vs `0` is still correct and worth
  keeping; only the claim about current values is wrong. **Small, do it next time the file is
  open.**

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

- **Descriptive unit URLs.** §4 of the SEO brief, deferred deliberately. Moving from
  `unit.php?unit=<id>` to something like `/1-bedroom-furnished-apartments-pensacola/` changes
  `unitCanonicalUrl()`, which the REST API's `links.unit`, the MCP server, the JSON-LD and the
  sitemap all publish. That means 301s from the old form, a `RENTAL_SCHEMA_VERSION` major bump,
  and re-publishing URLs consumers may already hold. Confirmed feasible — mod_rewrite works in
  production. **Worth a `/speckit-specify` of its own.**

- **Photos on the listing page unit cards.** The home page rows gained thumbnails; `listing.php`
  renders through a different renderer (`property-detail.js`) and was left alone. Same helper
  (`unitThumb()`) would serve it.

- **Palmera's move-in-ready section.** `palmera.php` carries its own design system and no
  Bootstrap, so the shared component does not fit. Needs the section hand-built in Palmera's
  own styling, or the component made style-agnostic.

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
