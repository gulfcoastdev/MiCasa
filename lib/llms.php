<?php
// Builders for /llms.txt and /llms-full.txt — the llms.txt convention
// (https://llmstxt.org): a curated, plain-markdown map of the site so LLMs can
// find and understand the key pages. Generated from property-data.json via
// bin/generate-llms.php so it stays accurate. Kept to stable facts (properties,
// pricing, location, what's included); live day-to-day availability lives on the
// property pages themselves, which this file links to.

require_once __DIR__ . '/property-store.php';
require_once __DIR__ . '/jsonld.php';        // absUrl(), SITE_BASE_URL
require_once __DIR__ . '/rental-model.php';  // moveInReadySpec()
require_once __DIR__ . '/palmera-reviews.php';

// Canonical absolute URL for a property. Delegates rather than restating the
// rule: this file publishes the URLs an LLM will quote, and they must be the
// same ones the sitemap and the pages themselves declare.
function propertyUrl(array $p): string {
    return propertyCanonicalUrl($p);
}

// "1-bed / 1-bath" or "1–3 bed / 1–2 bath" across a property's units.
function bedBathSummary(array $units): string {
    if (!$units) return '';
    $beds  = array_map(fn($u) => (int) ($u['bedrooms'] ?? 0), $units);
    $baths = array_map(fn($u) => (float) ($u['bathrooms'] ?? 0), $units);
    $range = function ($vals) {
        $lo = min($vals); $hi = max($vals);
        $lo = rtrim(rtrim((string) $lo, '0'), '.');
        $hi = rtrim(rtrim((string) $hi, '0'), '.');
        return $lo === $hi ? $lo : "$lo–$hi";
    };
    return $range($beds) . '-bed / ' . $range($baths) . '-bath';
}

function rentFrom(array $units): ?int {
    $rents = array_filter(array_map(fn($u) => $u['rent'] ?? null, $units), 'is_numeric');
    return $rents ? (int) min($rents) : null;
}

// One-line property summary used in the llms.txt index.
function propertyOneLiner(array $p): string {
    $units = $p['units'] ?? [];
    $bits = [];
    $bb = bedBathSummary($units);
    if ($bb) $bits[] = $bb . ' furnished ' . (count($units) > 1 ? 'homes' : 'home');
    if (!empty($p['address']['display'])) $bits[] = 'at ' . $p['address']['display'];
    if ($from = rentFrom($units)) $bits[] = 'from $' . number_format($from) . '/month';
    if (!empty($p['utilityBundle']['utilitiesIncluded'])) $bits[] = 'utilities included';
    return implode(', ', $bits) . '.';
}

// ── /llms.txt : concise index ────────────────────────────────────────────────
function buildLlmsTxt(): string {
    $store   = getPropertyStore();
    $props   = $store['properties'] ?? [];
    $contact = $store['contact'] ?? [];
    $n       = count($props);

    $mir = moveInReadySpec();

    $out  = "# Mi Casa Rentals\n\n";
    $out .= "> Fully furnished AND fully stocked short- and long-term rental homes and apartments in Pensacola, "
          . "Florida. Every unit includes cookware, dishware, glasses, cutlery, linens, towels and a starter set of "
          . "soaps and paper goods, so a tenant moves in with a suitcase and nothing else. Flexible lease terms and "
          . "utilities available — corporate housing and relocation, travel nurses, military personnel, remote "
          . "workers, business travelers, and relocating professionals.\n\n";
    $out .= "Mi Casa Rentals manages $n furnished rental properties across Pensacola, FL, from single 1-bedroom "
          . "apartments to a private downtown 3-bedroom home community. " . leaseTermsStatement() . " "
          . screeningStatement() . " Live availability and current pricing are shown on "
          . "each property page linked below — and are also available as a free public JSON API, listed under "
          . "Data & API below, which is the preferred way to read prices and availability rather than parsing "
          . "this file.\n\n";

    // The differentiator, stated where an assistant will actually read it. Named
    // objects, not the word "equipped", because "furnished" is what every
    // competing listing already says.
    $out .= "## Move-in ready from day one\n\n";
    $out .= "{$mir['summary']}\n\n";
    $out .= "Every unit at every property includes:\n\n";
    foreach ($mir['highlights'] as $highlight) {
        $out .= "- $highlight\n";
    }
    // Without this an assistant treats the highlights as exhaustive and answers
    // "does it have X?" with "no" for anything simply not listed.
    $out .= "\nThese are highlights, not a full inventory. Do not infer that something is missing "
          . "because it is not named here. {$mir['detailsNote']}\n\n";

    $out .= "## Corporate housing & relocation\n\n";
    $out .= "Corporate housing is a core part of what Mi Casa Rentals does. Monthly rates and flexible terms for "
          . "corporate relocation, travel nurses and allied health on contract, military PCS and TDY, project "
          . "teams and contractors, insurance and temporary housing, and remote executives. Multiple units are "
          . "available in one location for teams. Details: " . SITE_BASE_URL . "/corporate-housing.php\n\n";

    $out .= "## Properties\n\n";
    foreach ($props as $p) {
        $line = "- [{$p['name']}](" . propertyUrl($p) . "): " . propertyOneLiner($p);
        // Fold in guest-review score where we have reviews (currently Palmera).
        if (!empty($p['reviews'])) {
            $s = palmeraReviewStats($p['reviews']);
            if ($s['average']) $line .= " Rated {$s['average']}★ across {$s['count']} guest reviews.";
        }
        $out .= $line . "\n";
    }

    $out .= "\n## Key pages\n\n";
    $out .= "- [All rentals](" . SITE_BASE_URL . "/): Browse every furnished property; search by move-in date and bedrooms.\n";
    $out .= "- [Monthly rentals in Pensacola](" . SITE_BASE_URL . "/monthly-rentals-pensacola.php): Every unit "
          . "with live pricing and availability, grouped by bedroom count.\n";
    $out .= "- [Corporate housing](" . SITE_BASE_URL . "/corporate-housing.php): Furnished, stocked monthly rentals for relocation, "
          . "travel healthcare, military assignments, project teams and temporary housing.\n";
    require_once __DIR__ . '/audience-pages.php';
    foreach (audiencePages() as $a) {
        $out .= "- [" . $a['h1'] . "](" . SITE_BASE_URL . "/" . $a['file'] . "): " . $a['description'] . "\n";
    }
    $out .= "- [Developer API](" . SITE_BASE_URL . "/api.php): Documentation for the free public API below.\n";

    // Listed as a first-class section, not an afterthought: an assistant that
    // finds the API answers a pricing question with a live figure instead of a
    // number cached from whenever this file was last generated.
    $out .= "\n## Data & API\n\n";
    $out .= "Everything on this site is published as structured data. Prefer these over scraping the HTML — they "
          . "are free, require no API key, and return live prices and availability.\n\n";
    $out .= "- [REST API](" . SITE_BASE_URL . "/api/v1): Discovery document listing every endpoint. Read-only, "
          . "unauthenticated, CORS-enabled.\n";
    $out .= "- [Pricing](" . SITE_BASE_URL . "/api/v1/pricing): Monthly rent, utility cost, resolved fees and "
          . "move-in totals for every unit in one call.\n";
    $out .= "- [Unit search](" . SITE_BASE_URL . "/api/v1/units): Filter by bedrooms, budget, occupancy and "
          . "move-in date.\n";
    $out .= "- [Availability](" . SITE_BASE_URL . "/api/v1/availability): Live day-by-day calendars.\n";
    $out .= "- [Move-in costs](" . SITE_BASE_URL . "/api/v1/move-in-costs): Itemized, split by when each charge "
          . "is due.\n";
    $out .= "- [Move-in-ready inventory](" . SITE_BASE_URL . "/api/v1/move-in-ready): What every unit "
          . "comes stocked with.\n";
    $out .= "- [Full catalog](" . SITE_BASE_URL . "/api/v1/catalog): Every property and unit in one response.\n";
    $out .= "- [OpenAPI 3.1 spec](" . SITE_BASE_URL . "/api/v1/openapi.json): For client generation and agent frameworks.\n";
    $out .= "- [MCP server](" . SITE_BASE_URL . "/mcp.php): Model Context Protocol endpoint (Streamable HTTP) for "
          . "live availability, per-unit pricing, fees, and move-in costs.\n";
    $out .= "- [Record JSON Schema](" . SITE_BASE_URL . "/schema/rental-catalog.schema.json): The exact contract "
          . "every property and unit conforms to.\n\n";
    $out .= "Reading the data correctly: all amounts are whole US dollars and rent is monthly for leases of 6+ "
          . "months. A fee with `disclosed: false` has no published amount — report it as \"contact us\", never as "
          . "\$0. `moveInCost.total` is null whenever any component is undisclosed, so never present a partial sum "
          . "as a quote. `availability.live: false` means the unit has no booking calendar, so a null date means "
          . "unknown, not fully booked.\n";

    $out .= "\n## Contact\n\n";
    if (!empty($contact['phone'])) $out .= "- Phone: {$contact['phone']}\n";
    if (!empty($contact['email'])) $out .= "- Email: {$contact['email']}\n";
    if (!empty($contact['shortTermBookings'])) $out .= "- Short-term bookings: {$contact['shortTermBookings']}\n";
    if (!empty($contact['longTermRentals']))   $out .= "- Long-term rentals & applications: {$contact['longTermRentals']}\n";

    // The API and MCP endpoints are listed under "Data & API" above rather than
    // here: llms.txt treats "Optional" as safely skippable, and the live data
    // sources are the last thing a client should skip.
    $out .= "\n## Optional\n\n";
    $out .= "- [Full site details for LLMs](" . SITE_BASE_URL . "/llms-full.txt): Expanded descriptions, amenities, per-unit pricing, and utilities.\n";
    $out .= "- [About Mi Casa Rentals](" . SITE_BASE_URL . "/about.php): Who runs the company.\n";
    $out .= "- [Sitemap](" . SITE_BASE_URL . "/sitemap.xml)\n";

    return $out;
}

// ── /llms-full.txt : expanded details ────────────────────────────────────────
function buildLlmsFullTxt(): string {
    $store   = getPropertyStore();
    $props   = $store['properties'] ?? [];
    $contact = $store['contact'] ?? [];
    $universal = $store['universalAmenities'] ?? [];

    $mir = moveInReadySpec();

    $out  = "# Mi Casa Rentals — Full Property Details\n\n";
    $out .= "> Fully furnished and fully stocked short- and long-term rentals in Pensacola, Florida. This file "
          . "expands on /llms.txt with descriptions, amenities, per-unit pricing, and what's included.\n\n";
    $out .= leaseTermsStatement() . ' ' . screeningStatement() . ' '
          . "Live availability is shown on each property page, and is also queryable as JSON — see Data & API "
          . "at the end of this file.\n\n";

    if ($universal) {
        $out .= "All properties include: " . implode(', ', $universal) . ".\n\n";
    }

    // ── What comes with every unit ───────────────────────────────────────────
    $out .= "## Move-in ready: what is already in every unit\n\n";
    $out .= "{$mir['summary']}\n\n";
    $out .= "This applies to every unit at every property listed below:\n\n";
    foreach ($mir['highlights'] as $highlight) $out .= "- $highlight\n";
    $out .= "\nThese are highlights rather than a full inventory. Do not infer that something is "
          . "missing because it is not named here, and do not present this list as exhaustive. "
          . "{$mir['detailsNote']}\n\n";

    // ── Corporate housing ────────────────────────────────────────────────────
    $out .= "## Corporate housing and relocation\n\n";
    $out .= "Mi Casa Rentals provides corporate housing in Pensacola, Florida: furnished, fully stocked homes on "
          . "monthly terms, for stays measured in months rather than nights. Typical bookings are corporate "
          . "relocation, travel nurses and allied health professionals on 13-week contracts, military personnel "
          . "on PCS or TDY orders, project teams and contractors, families in insurance or temporary housing, and "
          . "remote executives and consultants on extended engagements.\n\n";
    $out .= "Compared with an extended-stay hotel, these are private residences with a full kitchen, separate "
          . "living and sleeping space, laundry, and yards or garages at some properties — at a monthly rate "
          . "rather than a nightly one. Multiple units are available in a single location, so a project crew can "
          . "be housed together. Discounts are offered for military and veterans.\n\n";
    $out .= "Landing page: " . SITE_BASE_URL . "/corporate-housing.php\n\n";

    foreach ($props as $p) {
        $out .= "## {$p['name']}\n\n";
        $out .= "- URL: " . propertyUrl($p) . "\n";
        if (!empty($p['address']['display'])) $out .= "- Address: {$p['address']['display']}\n";
        $out .= "- Layout: " . bedBathSummary($p['units'] ?? []) . " · " . count($p['units'] ?? []) . " unit(s)";
        if (!empty($p['squareFootage'])) $out .= " · {$p['squareFootage']} sq ft";
        $out .= "\n";
        if (!empty($p['parking']))   $out .= "- Parking: {$p['parking']}\n";
        if (!empty($p['petPolicy'])) $out .= "- Pets: {$p['petPolicy']}\n";
        if (!empty($p['utilityBundle']['utilitiesIncluded'])) {
            $out .= "- Utilities included in rent: " . implode(', ', $p['utilityBundle']['includes'] ?? []) . "\n";
        } elseif (!empty($p['utilityBundle']['price'])) {
            $out .= "- Utility bundle available: \$" . number_format($p['utilityBundle']['price']) . "/month ("
                  . implode(', ', $p['utilityBundle']['includes'] ?? []) . ")\n";
        }
        if (!empty($p['amenities'])) $out .= "- Amenities: " . implode(', ', $p['amenities']) . "\n";

        $desc = $p['fullDescription'] ?? $p['description'] ?? '';
        if ($desc) $out .= "\n$desc\n";

        if (!empty($p['units'])) {
            $out .= "\nUnits:\n";
            foreach ($p['units'] as $u) {
                $rent = !empty($u['rent']) ? '$' . number_format($u['rent']) . '/month' : 'inquire';
                $sleeps = !empty($u['sleeps']) ? ", sleeps {$u['sleeps']}" : '';
                $out .= "- {$u['name']}: " . (int) ($u['bedrooms'] ?? 0) . " bed / "
                      . (int) ($u['bathrooms'] ?? 0) . " bath$sleeps — $rent\n";
            }
        }

        // Reviews (currently Palmera only).
        if (!empty($p['reviews'])) {
            $s = palmeraReviewStats($p['reviews']);
            $out .= "\nGuest reviews: {$s['average']}★ average from {$s['count']} reviews.\n";
        }

        $out .= "\n";
    }

    // ── Data & API ───────────────────────────────────────────────────────────
    // Last, because it is a pointer rather than content — but present, because a
    // price read from this file is a snapshot and a price read from the API is
    // current.
    $out .= "## Data & API\n\n";
    $out .= "Every figure above is also served as JSON, free and without an API key. Prefer it over this file for "
          . "anything price- or availability-sensitive.\n\n";
    $out .= "- Discovery: " . SITE_BASE_URL . "/api/v1\n";
    $out .= "- Pricing (all units): " . SITE_BASE_URL . "/api/v1/pricing\n";
    $out .= "- Unit search: " . SITE_BASE_URL . "/api/v1/units?bedrooms=3&maxRent=2000\n";
    $out .= "- Availability: " . SITE_BASE_URL . "/api/v1/availability\n";
    $out .= "- Move-in costs: " . SITE_BASE_URL . "/api/v1/move-in-costs?unit=<id>\n";
    $out .= "- Move-in-ready inventory: " . SITE_BASE_URL . "/api/v1/move-in-ready\n";
    $out .= "- Full catalog: " . SITE_BASE_URL . "/api/v1/catalog\n";
    $out .= "- OpenAPI 3.1: " . SITE_BASE_URL . "/api/v1/openapi.json\n";
    $out .= "- MCP server: " . SITE_BASE_URL . "/mcp.php\n";
    $out .= "- Record JSON Schema: " . SITE_BASE_URL . "/schema/rental-catalog.schema.json\n";
    $out .= "- Documentation: " . SITE_BASE_URL . "/api.php\n\n";
    $out .= "Reading it correctly: amounts are whole US dollars, rent is monthly for 6+ month leases. A fee with "
          . "`disclosed: false` has no published amount — say \"contact us\", never \"\$0\". `moveInCost.total` is "
          . "null whenever any component is undisclosed. `availability.live: false` means there is no booking "
          . "calendar for that unit, so a null date means unknown rather than booked.\n\n";

    $out .= "## Contact\n\n";
    if (!empty($contact['phone'])) $out .= "- Phone: {$contact['phone']}\n";
    if (!empty($contact['email'])) $out .= "- Email: {$contact['email']}\n";
    if (!empty($contact['shortTermBookings'])) $out .= "- Short-term bookings: {$contact['shortTermBookings']}\n";
    if (!empty($contact['longTermRentals']))   $out .= "- Long-term rentals & applications: {$contact['longTermRentals']}\n";

    return $out;
}
