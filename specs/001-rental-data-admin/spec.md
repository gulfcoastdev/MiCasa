# Feature Specification: Rental Data Admin

**Feature Branch**: `001-rental-data-admin`

**Created**: 2026-08-14

**Status**: Draft

**Input**: A local-only admin page for editing rental prices, featured flags and unit photos through a form rather than by hand, which validates the data and rebuilds everything derived from it on save.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Change a price in seconds (Priority: P1)

The operator is on the phone with a prospective tenant and agrees a different rent for one
unit. They open the admin page, see all twelve units in one list with their current rents,
type the new figure, and save. The site, the data feed and the AI-facing files all reflect the
new price immediately, and the operator never opens a text editor.

**Why this priority**: This is the change made most often and the one whose current process is
most error-prone — a mistyped comma in a thousand-line file breaks the whole site, and
forgetting the regeneration step silently leaves stale prices published to AI crawlers. It is
also the smallest slice that delivers standalone value: shipped alone, it removes the majority
of the pain.

**Independent Test**: Change one unit's rent through the interface, save, and confirm the new
figure appears on the public pages, in the pricing data feed, and in the AI-facing text files
— without any other tool being run.

**Acceptance Scenarios**:

1. **Given** twelve units are listed with their current rents, **When** the operator changes
   one rent and saves, **Then** the change is stored and every derived file is rebuilt in the
   same action.
2. **Given** the operator has typed a rent that is not a whole number of dollars, **When** they
   save, **Then** nothing is written, the offending field is identified, and the reason is
   shown in plain language.
3. **Given** a successful save, **When** the operator looks at the result, **Then** they are
   shown exactly which values changed, old value to new value.
4. **Given** the operator changes several units at once, **When** they save, **Then** all
   changes are applied together or none are.

---

### User Story 2 - Retire and feature units (Priority: P2)

A unit is taken off the market for renovation, and a different one should be promoted on the
home page. The operator toggles the status of the first and the featured flag of the second,
saves, and the home page updates.

**Why this priority**: Less frequent than a price change but equally awkward today, and it
rides on exactly the same list and save mechanism as Story 1 — so it is cheap once that
exists. Kept separate because it is independently useful and independently testable.

**Independent Test**: Toggle one unit's featured flag, save, and confirm the featured cards on
the home page change accordingly.

**Acceptance Scenarios**:

1. **Given** a unit is not featured, **When** the operator marks it featured and saves,
   **Then** it appears among the featured listings on the home page.
2. **Given** a unit's status is changed, **When** the operator saves, **Then** the change is
   reflected wherever status is published.

---

### User Story 3 - Publish the change (Priority: P3)

Having changed a rent and seen what changed, the operator presses one button to put it live.
They are shown what will change on the public site, confirm, and it publishes — then they are
told whether the live site came back healthy.

**Why this priority**: Editing without publishing only removes half the work; the operator
still has to leave the page and run something. This is also the cheapest story to build,
because a safe publishing routine already exists — this exposes it rather than reinventing it.
Sequenced after Stories 1 and 2 so that editing is proven before it can reach the public site.

**Independent Test**: Change one rent, press publish, and confirm the new figure is live on the
public site without any other tool being run.

**Acceptance Scenarios**:

1. **Given** unsaved changes exist, **When** the operator tries to publish, **Then** they are
   required to save first.
2. **Given** saved changes, **When** the operator asks to publish, **Then** they are shown what
   would change on the public site BEFORE anything is sent.
3. **Given** the operator confirms, **When** publishing completes, **Then** they are told
   whether the live site is answering correctly.
4. **Given** publishing fails partway, **When** the operator looks at the result, **Then** they
   are told plainly that the live site may be inconsistent and what to do next.

---

### User Story 4 - Manage a unit's photos (Priority: P4)

The operator has new photographs of a unit. They open that unit, add the images, write a short
description of what each one shows, drag them into the order they should appear, remove one
that is now out of date, and save.

**Why this priority**: The highest-effort change today — eight manual steps spanning two data
files and a folder of images — but less frequent than a price change, and by far the largest
slice to build. Deferred to last so the cheaper stories ship first.

**Independent Test**: Add a photo to one unit with a description, save, and confirm it appears
in that unit's gallery on the public page in the chosen position, with the description used as
its accessible text.

**Acceptance Scenarios**:

1. **Given** a unit with existing photos, **When** the operator adds a new image and saves,
   **Then** it appears in that unit's gallery and its description is used as the image's
   accessible text everywhere the image is published.
2. **Given** photos in a given order, **When** the operator reorders them and saves, **Then**
   the first photo becomes the one used as that unit's lead image.
3. **Given** the operator removes a photo, **When** they save, **Then** it no longer appears
   anywhere it was published, and no record of it is left behind that would resurface it.
4. **Given** an image the operator adds is very large, **When** they save, **Then** the stored
   image is reduced to a size appropriate for the web without the operator preparing it
   beforehand.
5. **Given** the operator adds a photo but writes no description, **When** they save, **Then**
   they are warned before the photo is published without one.

---

### Edge Cases

- **A save fails partway.** Validation must happen before anything is written, and the write
  must be all-or-nothing, so a failure can never leave the rental data half-written and the
  public site broken.
- **Two files must agree.** A photo exists in two places — the unit's image list and the photo
  description record. Adding or removing a photo must update both, or descriptions silently
  degrade to a generic fallback.
- **A rent is set to zero or left blank.** Zero and "not published" mean different things in
  this system; the interface must not let the operator create an ambiguous value by accident.
- **The last photo of a unit is removed**, leaving a unit with no images at all.
- **An uploaded file is not an image**, or is an image type the site does not serve.
- **The admin is reached from somewhere other than the local machine.** It must refuse.
- **Derived-file regeneration fails** after the data was written successfully — the operator
  must be told that the data saved but the published files are now stale.

## Requirements *(mandatory)*

### Functional Requirements

**Access and safety**

- **FR-001**: The admin MUST be usable only from the operator's own machine and MUST refuse
  any request that does not originate locally.
- **FR-002**: The admin MUST NOT be published as part of the live site.
- **FR-003**: The admin MUST NOT expose any credential, key, or secret in what it displays or
  stores.

**Editing**

- **FR-004**: The admin MUST list every rentable unit across all properties in one view,
  showing at minimum its name, property, current rent, featured flag and status.
- **FR-005**: Operators MUST be able to edit rent, featured flag and status for any unit and
  save all edits in a single action.
- **FR-006**: The admin MUST NOT offer availability dates as editable, because they are
  supplied by the booking system and overwritten automatically; it MUST display them as
  read-only so the operator can see them.
- **FR-007**: The admin MUST reject a rent that is not a positive whole number of dollars, and
  MUST distinguish "no charge" from "not published" rather than letting one be entered as the
  other.

**Photos**

- **FR-008**: Operators MUST be able to add, remove and reorder the photos of a unit, and to
  write a short description for each.
- **FR-009**: Every photo change MUST update both the unit's image list and its photo
  description record together, so the two can never disagree.
- **FR-010**: The admin MUST reduce an added image to a size suitable for web delivery without
  requiring the operator to prepare it first, AND MUST preserve visual quality — these are
  marketing photographs, and a visibly soft or artefacted image costs more than the bytes it
  saves. Where the two conflict, quality wins.
- **FR-011**: The admin MUST warn before saving a photo that has no description, because a
  photo without one is invisible to anyone using a screen reader.
- **FR-012**: The admin MUST accept only image files it can serve, and MUST say so plainly
  when a file is rejected.

**Saving**

- **FR-013**: The admin MUST validate the whole dataset against the project's data contract
  BEFORE writing anything, and MUST write nothing if validation fails.
- **FR-014**: When validation fails, the admin MUST show which field is at fault and why, in
  language the operator can act on.
- **FR-015**: A save MUST be all-or-nothing: an interrupted save MUST NOT leave the rental
  data partially written.
- **FR-016**: After a successful save, the admin MUST rebuild every file derived from the
  rental data, so that published prices can never lag behind stored ones.
- **FR-017**: If the derived files cannot be rebuilt after a successful save, the admin MUST
  tell the operator that the data is saved but the published files are stale.
- **FR-018**: After a save, the admin MUST show which values changed, from what to what.

**Publishing**

- **FR-019**: Operators MUST be able to publish saved changes to the live site from the admin,
  without running anything separately.
- **FR-020**: The admin MUST show what would change on the live site BEFORE publishing, and
  MUST require explicit confirmation.
- **FR-021**: The admin MUST refuse to publish while unsaved changes exist.
- **FR-022**: After publishing, the admin MUST report whether the live site is answering
  correctly, and MUST say plainly if it is not.

**Consistency with the rest of the system**

- **FR-023**: The admin MUST read the same canonical view of the data that the public site,
  the data feed and the AI-facing files read, so that what it shows is what visitors see.
- **FR-024**: Saved data MUST retain the uniform record shape the rest of the system depends
  on — every record carrying every field, with "unknown" expressed explicitly rather than by
  omission.

### Key Entities

- **Property**: A building with an address, several units, and terms that apply to all of
  them. Not editable in this feature.
- **Unit**: One rentable home. Carries the rent, the featured flag, the status, and an ordered
  list of photos. Rent, featured and status are editable here; availability is read-only.
- **Photo**: One image belonging to a unit, with a position in the unit's order and a short
  description used as its accessible text. Exists in two records that must stay in agreement.
- **Derived publication**: The AI-facing text files and the site map, generated from the
  rental data. Never edited directly; rebuilt on every save.
- **Change summary**: The record of what a single save altered — which unit, which field, old
  value and new value — shown to the operator afterwards.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Changing one unit's rent and having it live everywhere takes under 60 seconds
  and requires no tool other than the admin page — down from six manual steps today.
- **SC-002**: Adding a photo with a description takes under two minutes and requires no image
  preparation beforehand — down from eight manual steps spanning two files and a folder.
- **SC-003**: It is impossible to publish rental data that fails the project's data contract:
  100% of invalid saves are rejected before anything is written.
- **SC-004**: It is impossible to publish a price change without the derived files being
  rebuilt in the same action — the class of error where the site is correct but the AI-facing
  files are stale is eliminated entirely.
- **SC-005**: 100% of photo additions and removals leave the unit's image list and its photo
  descriptions in agreement.
- **SC-006**: The operator can state exactly what a save changed, without consulting any other
  tool.
- **SC-007**: The admin is unreachable from the public internet, verified by the live site
  returning nothing for it.
- **SC-008**: Changing a rent and having it live on the public site takes under two minutes
  end to end, without leaving the admin page.

## Assumptions

- **Single operator, no accounts.** One person edits this data. No login, roles or audit trail
  beyond the version history that already exists for the data file.
- **Local-only is acceptable.** The operator is willing to be at their own machine to make
  changes. Editing from a phone is out of scope for v1; if it becomes a requirement it changes
  the security model completely and should be specified separately.
- **Version history stays the record of change.** The data file remains version-controlled, so
  "what did we charge in March" is answered by its history. The admin does not maintain its own
  log.
- **Publishing is deliberate but immediate.** Saving and publishing remain two distinct
  actions, with a preview and a confirmation before anything reaches the public site — but both
  are available without leaving the admin.
- **Concurrent editing is an accepted risk, not a solved problem.** A single operator edits
  this data, so the admin does NOT detect that the underlying file changed since the page was
  loaded. Editing in a text editor while the admin is open, or switching branches, can lose
  that change on save. Deliberately traded for simplicity; recorded in the backlog. The data is
  version-controlled, so a lost edit is recoverable.
- **Scope is deliberately narrow.** Fees, screening terms, descriptions and marketing text
  change rarely and are excluded from v1; each would add surface without removing much pain.
- **Properties are not editable**, only their units. Adding or removing a property is a rare,
  structural change better made deliberately in the data file.
- **Image tooling is available** on the operator's machine for resizing added photos.
- **The existing data contract and its validator are reused**, not reimplemented — the admin
  is a new way to edit the same data, not a new definition of it.

## Out of Scope for v1

- Editing fees, screening terms, descriptions, SEO text or amenities
- Editing availability (supplied by the booking system)
- Creating or deleting properties or units
- Multi-user access, authentication, roles, or a change-approval flow
- Remote or mobile editing
- Bulk import or export
