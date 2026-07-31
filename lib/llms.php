<?php
// Builders for /llms.txt and /llms-full.txt — the llms.txt convention
// (https://llmstxt.org): a curated, plain-markdown map of the site so LLMs can
// find and understand the key pages. Generated from property-data.json via
// bin/generate-llms.php so it stays accurate. Kept to stable facts (properties,
// pricing, location, what's included); live day-to-day availability lives on the
// property pages themselves, which this file links to.

require_once __DIR__ . '/property-store.php';
require_once __DIR__ . '/jsonld.php';        // absUrl(), SITE_BASE_URL
require_once __DIR__ . '/palmera-reviews.php';

// Canonical absolute URL for a property (pageUrl override, else listing.php).
function propertyUrl(array $p): string {
    return !empty($p['pageUrl'])
        ? absUrl($p['pageUrl'])
        : absUrl('listing.php?slug=' . rawurlencode($p['slug'] ?? $p['id']));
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

    $out  = "# Mi Casa Rentals\n\n";
    $out .= "> Fully furnished short- and long-term rental homes and apartments in Pensacola, Florida. "
          . "Flexible lease terms, utilities available, and move-in-ready comfort — popular with travel nurses, "
          . "military personnel, remote workers, business travelers, and relocating professionals.\n\n";
    $out .= "Mi Casa Rentals manages $n furnished rental properties across Pensacola, FL, from single 1-bedroom "
          . "apartments to a private downtown 3-bedroom home community. Listed prices are for 6+ month leases; "
          . "shorter stays are typically booked via Airbnb. Live availability and current pricing are shown on "
          . "each property page linked below.\n\n";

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

    $out .= "\n## Contact\n\n";
    if (!empty($contact['phone'])) $out .= "- Phone: {$contact['phone']}\n";
    if (!empty($contact['email'])) $out .= "- Email: {$contact['email']}\n";
    if (!empty($contact['shortTermBookings'])) $out .= "- Short-term bookings: {$contact['shortTermBookings']}\n";
    if (!empty($contact['longTermRentals']))   $out .= "- Long-term rentals & applications: {$contact['longTermRentals']}\n";

    $out .= "\n## Optional\n\n";
    $out .= "- [Full site details for LLMs](" . SITE_BASE_URL . "/llms-full.txt): Expanded descriptions, amenities, per-unit pricing, and utilities.\n";
    // Static text can only ever be a snapshot; the MCP endpoint answers with
    // live availability and per-unit fees, so point capable clients at it.
    $out .= "- [MCP server](" . SITE_BASE_URL . "/mcp.php): Model Context Protocol endpoint (Streamable HTTP) for live availability, "
          . "per-unit pricing, fees, and move-in costs. Connect an MCP client to query it directly rather than parsing this file.\n";
    $out .= "- [Sitemap](" . SITE_BASE_URL . "/sitemap.xml)\n";

    return $out;
}

// ── /llms-full.txt : expanded details ────────────────────────────────────────
function buildLlmsFullTxt(): string {
    $store   = getPropertyStore();
    $props   = $store['properties'] ?? [];
    $contact = $store['contact'] ?? [];
    $universal = $store['universalAmenities'] ?? [];

    $out  = "# Mi Casa Rentals — Full Property Details\n\n";
    $out .= "> Fully furnished short- and long-term rentals in Pensacola, Florida. This file expands on "
          . "/llms.txt with descriptions, amenities, per-unit pricing, and what's included.\n\n";
    $out .= "Listed prices are for leases of 6 months or longer; shorter stays are typically booked via Airbnb. "
          . "Live availability is shown on each property page.\n\n";

    if ($universal) {
        $out .= "All properties include: " . implode(', ', $universal) . ".\n\n";
    }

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

    $out .= "## Contact\n\n";
    if (!empty($contact['phone'])) $out .= "- Phone: {$contact['phone']}\n";
    if (!empty($contact['email'])) $out .= "- Email: {$contact['email']}\n";
    if (!empty($contact['shortTermBookings'])) $out .= "- Short-term bookings: {$contact['shortTermBookings']}\n";
    if (!empty($contact['longTermRentals']))   $out .= "- Long-term rentals & applications: {$contact['longTermRentals']}\n";

    return $out;
}
