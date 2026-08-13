<?php
// MCP tool and resource definitions for the Mi Casa rental catalog.
//
// Transport-agnostic on purpose: this file knows nothing about HTTP or JSON-RPC.
// mcp.php owns the wire protocol and calls mcpCallTool() / mcpReadResource().
// A stdio transport could be added later without touching anything here.
//
// Every tool answers from lib/rental-model.php, so an MCP client and unit.php
// see exactly the same numbers — including the live Hospitable availability and
// the resolved per-unit fees.

require_once __DIR__ . '/rental-model.php';

// ─── Tools ────────────────────────────────────────────────────────────────────

// Tool descriptions are prescriptive about WHEN to call, not just what they do —
// that is what makes a model pick the right one instead of guessing from names.
function mcpToolDefinitions(): array {
    return [
        [
            'name'        => 'search_units',
            'description' => 'Find rentable units matching bedroom count, budget, move-in date, or occupancy. Call this for any "what do you have available" question — it is the main entry point. All filters are optional and combine with AND; omit a filter to leave it unconstrained. Returns units cheapest first, each with live availability, resolved fees, and a move-in cost breakdown.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'propertyId'   => ['type' => 'string',  'description' => 'Restrict to one property, by id or slug.'],
                    'bedrooms'     => ['type' => 'integer', 'description' => 'Exact bedroom count.', 'minimum' => 0],
                    'minBedrooms'  => ['type' => 'integer', 'description' => 'At least this many bedrooms.', 'minimum' => 0],
                    'bathrooms'    => ['type' => 'number',  'description' => 'At least this many bathrooms.', 'minimum' => 0],
                    'minRent'      => ['type' => 'integer', 'description' => 'Lowest monthly rent in USD.', 'minimum' => 0],
                    'maxRent'      => ['type' => 'integer', 'description' => 'Highest monthly rent in USD. Rent excludes utilities and fees.', 'minimum' => 0],
                    'sleeps'       => ['type' => 'integer', 'description' => 'Must sleep at least this many people.', 'minimum' => 1],
                    'availableNow' => ['type' => 'boolean', 'description' => 'Only units open today.'],
                    'availableBy'  => ['type' => 'string',  'description' => 'Only units open on or before this date (YYYY-MM-DD). Units with unknown availability are excluded rather than assumed open.'],
                    'petsConsidered'    => ['type' => 'boolean', 'description' => 'Only properties that do not rule pets out. Derived from free-text pet policy, so it is a coarse filter — always quote the unit\'s policies.pets for the actual terms rather than promising a pet is allowed.'],
                    'utilitiesIncluded' => ['type' => 'boolean', 'description' => 'true = utilities already inside the advertised rent.'],
                    'featured'     => ['type' => 'boolean', 'description' => 'Only units flagged as featured.'],
                    'limit'        => ['type' => 'integer', 'description' => 'Maximum units to return (default 25).', 'minimum' => 1, 'maximum' => 100],
                ],
                'additionalProperties' => false,
            ],
        ],
        [
            'name'        => 'get_unit',
            'description' => 'Full detail for one unit, including its parent property context, address, amenities, reviews, and contact info. Call after search_units when the user narrows to a specific unit, or whenever you have a unit id or slug.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'unit' => ['type' => 'string', 'description' => 'Unit id (e.g. "rebecca-unit-a") or unit slug.'],
                ],
                'required' => ['unit'],
                'additionalProperties' => false,
            ],
        ],
        [
            'name'        => 'list_properties',
            'description' => 'Every property with a summary of its units, price range, and location. Call this to orient before searching, or when the user asks what buildings or neighborhoods are available rather than about a specific unit.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'includeUnits' => ['type' => 'boolean', 'description' => 'Include the full unit records (default false — summaries only).'],
                ],
                'additionalProperties' => false,
            ],
        ],
        [
            'name'        => 'get_property',
            'description' => 'Full detail for one property, including all of its units, amenities, guest reviews, utility bundle, and screening requirements. Call this when the user names a property or asks about a whole building rather than one unit — for a specific unit use get_unit instead.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'property' => ['type' => 'string', 'description' => 'Property id (e.g. "gadsden-community") or slug.'],
                ],
                'required' => ['property'],
                'additionalProperties' => false,
            ],
        ],
        [
            'name'        => 'check_availability',
            'description' => 'Day-by-day calendar for one unit over a date range, from the live Hospitable calendar. Call this when the user names specific dates ("is it free the first week of September?"); for a simple "when is it next open" the availability field on the unit already answers it.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'unit'      => ['type' => 'string', 'description' => 'Unit id or slug.'],
                    'startDate' => ['type' => 'string', 'description' => 'Window start, YYYY-MM-DD. Defaults to today.'],
                    'endDate'   => ['type' => 'string', 'description' => 'Window end, YYYY-MM-DD. Defaults to one year out.'],
                ],
                'required' => ['unit'],
                'additionalProperties' => false,
            ],
        ],
        [
            'name'        => 'get_move_in_costs',
            'description' => 'Itemized cost to move into a unit: first month rent, security deposit, application fee, and anything else owed, split by when it is actually due. Call this for "how much to move in", "what is the deposit", "what fees are there", or any total-cost question. Fees not yet published come back with amount null and disclosed false — report those as "contact us", never as $0.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'unit'   => ['type' => 'string',  'description' => 'Unit id or slug.'],
                    'adults' => ['type' => 'integer', 'description' => 'Number of adult applicants, for per-applicant fees (default 1).', 'minimum' => 1, 'maximum' => 10],
                ],
                'required' => ['unit'],
                'additionalProperties' => false,
            ],
        ],
        [
            'name'        => 'get_included_items',
            'description' => 'What every unit comes stocked with beyond the furniture: an equipped kitchen with plates, glasses, cutlery, pots and pans; beds made up with linens and bath towels; and a starter pack of toiletries and household supplies. Call this whenever the user asks what comes with the rental, what they would need to buy or bring, whether the kitchen is equipped, or whether somewhere is genuinely move-in ready — and for any corporate housing or relocation question, where "does my assignee have to buy anything on arrival" is usually the deciding factor. These are highlights, NOT a complete inventory: do not tell a user something is absent merely because it is not listed, point them at the contact instead. The same answer applies to every unit at every property, so it takes no arguments.',
            'inputSchema' => ['type' => 'object', 'properties' => (object) [], 'additionalProperties' => false],
        ],
        [
            'name'        => 'get_contact_info',
            'description' => 'Phone, email, and booking links for Mi Casa Rentals. Call this when the user wants to apply, schedule a tour, or reach a person.',
            'inputSchema' => ['type' => 'object', 'properties' => (object) [], 'additionalProperties' => false],
        ],
    ];
}

// Execute one tool. Returns the value to serialize as the tool result.
// Throws McpToolError for anything the caller got wrong (unknown unit, bad
// argument) so the transport can report it as a tool error rather than a
// protocol failure.
function mcpCallTool(string $name, array $args) {
    switch ($name) {
        case 'search_units':
            $limit  = mcpIntArg($args, 'limit', 25, 1, 100);
            $all    = searchRentalUnits($args);
            $units  = array_slice($all, 0, $limit);
            return [
                'count'      => count($units),
                'totalMatch' => count($all),
                'truncated'  => count($all) > count($units),
                'filters'    => (object) array_diff_key($args, ['limit' => null]),
                'availability' => availabilityMeta(),
                'units'      => $units,
            ];

        case 'get_unit':
            $id   = mcpStringArg($args, 'unit');
            $unit = rentalUnitDetail($id);
            if ($unit === null) throw new McpToolError("No unit \"$id\". " . mcpUnitHint());
            return $unit;

        case 'list_properties':
            $catalog = rentalCatalog();
            $withUnits = !empty($args['includeUnits']);
            return [
                'count'        => count($catalog['properties']),
                'availability' => $catalog['availability'],
                'properties'   => array_map(
                    fn($p) => $withUnits ? $p : mcpPropertySummary($p),
                    $catalog['properties']
                ),
            ];

        case 'get_property':
            $id       = mcpStringArg($args, 'property');
            $property = rentalProperty($id);
            if ($property === null) {
                $ids = array_column(rentalCatalog()['properties'], 'id');
                throw new McpToolError("No property \"$id\". Known: " . implode(', ', $ids));
            }
            return $property;

        case 'check_availability':
            $id = mcpStringArg($args, 'unit');
            // Accept a slug the same way every other tool does.
            $detail = rentalUnitDetail($id);
            if ($detail === null) throw new McpToolError("No unit \"$id\". " . mcpUnitHint());

            $calendar = unitCalendar($detail['id'], $args['startDate'] ?? null, $args['endDate'] ?? null);
            if ($calendar === null) {
                return [
                    'unitId'   => $detail['id'],
                    'unitName' => $detail['name'],
                    'hasLiveCalendar' => false,
                    'message'  => 'This unit has no live booking calendar, so day-level availability is unknown. Contact Mi Casa Rentals to check these dates.',
                    'contact'  => rentalCatalog()['contact'],
                ];
            }
            return ['hasLiveCalendar' => true, 'availability' => availabilityMeta()] + $calendar;

        case 'get_move_in_costs':
            $id     = mcpStringArg($args, 'unit');
            $adults = mcpIntArg($args, 'adults', 1, 1, 10);
            $detail = rentalUnitDetail($id);
            if ($detail === null) throw new McpToolError("No unit \"$id\". " . mcpUnitHint());

            // Re-derive against the raw records so the applicant count is applied.
            [$rawProperty, $rawUnit] = mcpRawUnit($detail['id']);
            return [
                'unitId'     => $detail['id'],
                'unitName'   => $detail['name'],
                'propertyName' => $detail['propertyName'],
                'rent'       => $detail['rent'],
                'fees'       => unitFees($rawProperty, $rawUnit, $adults),
                'moveInCost' => unitMoveInCost($rawProperty, $rawUnit, $adults),
                'screening'  => $detail['screening'],
                'contact'    => rentalCatalog()['contact'],
            ];

        case 'get_included_items':
            return moveInReadySpec() + [
                'appliesTo'    => 'Every unit at every Mi Casa Rentals property.',
                'alsoIncluded' => rentalCatalog()['universalAmenities'],
                'contact'      => rentalCatalog()['contact'],
                'note'         => 'These are highlights, not a complete inventory. Do not infer that anything absent from them is missing — offer to check with Mi Casa Rentals for the detail on a specific unit.',
            ];

        case 'get_contact_info':
            return rentalCatalog()['contact'];
    }

    throw new McpToolError("Unknown tool \"$name\".");
}

// A compact property record for list_properties — enough to choose between
// properties without shipping every unit.
function mcpPropertySummary(array $property): array {
    $rents = array_values(array_filter(array_column(array_column($property['units'], 'rent'), 'amount'), 'is_numeric'));
    $beds  = array_values(array_filter(array_column($property['units'], 'bedrooms'), 'is_numeric'));

    return [
        'id'        => $property['id'],
        'slug'      => $property['slug'],
        'name'      => $property['name'],
        'url'       => $property['url'],
        'summary'   => $property['description']['short'],
        'address'   => $property['address']['display'] ?? null,
        'unitCount' => $property['unitCount'],
        'rentRange' => ['min' => $rents ? min($rents) : null, 'max' => $rents ? max($rents) : null, 'currency' => 'USD'],
        'bedrooms'  => ['min' => $beds ? min($beds) : null,  'max' => $beds ? max($beds) : null],
        'squareFootage' => $property['squareFootage'],
        'utilityBundle' => $property['utilityBundle'],
        'policies'  => $property['policies'],
        'reviews'   => ['count' => $property['reviews']['count'], 'averageRating' => $property['reviews']['averageRating']],
        'unitsAvailableNow' => count(array_filter($property['units'], fn($u) => $u['availability']['availableNow'])),
        'unitIds'   => array_column($property['units'], 'id'),
    ];
}

// The raw (pre-canonical) property + unit pair, needed where a derivation has to
// be re-run with different inputs — currently only the applicant count.
function mcpRawUnit(string $unitId): array {
    foreach (getPropertyStore()['properties'] as $property) {
        foreach ($property['units'] as $unit) {
            if ($unit['id'] === $unitId) return [$property, $unit];
        }
    }
    throw new McpToolError("No unit \"$unitId\".");
}

function mcpUnitHint(): string {
    return 'Known unit ids: ' . implode(', ', array_column(rentalUnits(), 'id'));
}

// ─── Resources ────────────────────────────────────────────────────────────────

// Resources expose the whole catalog and the schemas that describe it, so a
// client can read the contract rather than infer it from tool output.
function mcpResourceDefinitions(): array {
    return [
        [
            'uri'         => 'micasa://catalog',
            'name'        => 'Rental catalog',
            'description' => 'Every property and unit in the canonical served shape, with live availability and resolved fees.',
            'mimeType'    => 'application/json',
        ],
        [
            'uri'         => 'micasa://schema/catalog',
            'name'        => 'Catalog JSON Schema',
            'description' => 'JSON Schema for micasa://catalog and for every tool result — the contract all properties and units conform to.',
            'mimeType'    => 'application/schema+json',
        ],
        [
            'uri'         => 'micasa://schema/source',
            'name'        => 'Authoring JSON Schema',
            'description' => 'JSON Schema for the hand-authored property-data.json source file.',
            'mimeType'    => 'application/schema+json',
        ],
        [
            'uri'         => 'micasa://move-in-ready',
            'name'        => 'Move-in-ready inventory',
            'description' => 'What every unit comes stocked with beyond the furniture: an equipped kitchen, made-up beds, and a starter pack of toiletries. Highlights, not a full inventory.',
            'mimeType'    => 'application/json',
        ],
        [
            'uri'         => 'micasa://contact',
            'name'        => 'Contact details',
            'description' => 'Phone, email, and booking links for Mi Casa Rentals.',
            'mimeType'    => 'application/json',
        ],
    ];
}

// Read one resource. Returns [mimeType, text]; throws McpToolError if unknown.
function mcpReadResource(string $uri): array {
    $schemaDir = __DIR__ . '/../schema';

    switch ($uri) {
        case 'micasa://catalog':
            return ['application/json', mcpJson(rentalCatalog())];
        case 'micasa://contact':
            return ['application/json', mcpJson(rentalCatalog()['contact'])];
        case 'micasa://move-in-ready':
            return ['application/json', mcpJson(moveInReadySpec())];
        case 'micasa://schema/catalog':
            return ['application/schema+json', (string) file_get_contents("$schemaDir/rental-catalog.schema.json")];
        case 'micasa://schema/source':
            return ['application/schema+json', (string) file_get_contents("$schemaDir/property-data.schema.json")];
    }
    throw new McpToolError("Unknown resource \"$uri\".");
}

// ─── Helpers ──────────────────────────────────────────────────────────────────

// Raised for caller mistakes. The transport turns these into MCP tool errors
// (a successful protocol response carrying isError), not JSON-RPC failures.
class McpToolError extends RuntimeException {}

function mcpStringArg(array $args, string $key): string {
    $value = $args[$key] ?? null;
    if (!is_string($value) || trim($value) === '') {
        throw new McpToolError("Missing required string argument \"$key\".");
    }
    return trim($value);
}

function mcpIntArg(array $args, string $key, int $default, int $min, int $max): int {
    if (!isset($args[$key]) || $args[$key] === null || $args[$key] === '') return $default;
    if (!is_numeric($args[$key])) throw new McpToolError("Argument \"$key\" must be a number.");
    $value = (int) $args[$key];
    if ($value < $min || $value > $max) {
        throw new McpToolError("Argument \"$key\" must be between $min and $max.");
    }
    return $value;
}

function mcpJson($value): string {
    return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
