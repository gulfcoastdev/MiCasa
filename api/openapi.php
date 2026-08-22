<?php
// GET /api/v1/openapi.json  —  this API described as OpenAPI 3.1.
//
// Generated from apiEndpoints() rather than hand-maintained, so the spec cannot
// describe an endpoint that does not exist or omit a parameter that does. Hand
// it to a client generator, an agent framework, or an API explorer.
//
// Response bodies are described down to the envelope and then left open: the
// record shapes inside `data` are already specified, far more precisely than is
// worth restating here, by schema/rental-catalog.schema.json — which is linked
// from every response description.

require_once __DIR__ . '/../lib/api.php';

apiBegin();

const OPENAPI_RECORD_SCHEMA = SITE_BASE_URL . '/schema/rental-catalog.schema.json';

$paths = [];
foreach (apiEndpoints() as $key => $endpoint) {
    // The spec's own document has no business being an operation in it.
    if ($key === 'openapi') continue;

    $parameters = [];
    foreach ($endpoint['params'] as $name => [$type, $description, $example]) {
        $parameters[] = [
            'name'        => $name,
            'in'          => 'query',
            'required'    => in_array($name, $endpoint['required'] ?? [], true),
            'description' => $description,
            'schema'      => ['type' => $type === 'number' ? 'number' : $type],
            'example'     => $example,
        ];
    }

    $paths[$endpoint['path']] = [
        'get' => [
            'operationId' => 'get' . str_replace(' ', '', ucwords(str_replace('-', ' ', $key))),
            'summary'     => $endpoint['title'],
            'description' => $endpoint['summary'],
            'tags'        => ['Rentals'],
            'parameters'  => $parameters,
            'responses'   => [
                // An endpoint that declares `produces` answers in that media type
                // instead of the JSON envelope — today only the iCalendar feed,
                // which is a plain text/calendar body with no envelope at all.
                '200' => isset($endpoint['produces'])
                    ? [
                        'description' => 'Success. Returns ' . $endpoint['produces'] . '.',
                        'content'     => [$endpoint['produces'] => ['schema' => ['type' => 'string']]],
                    ]
                    : [
                        'description' => 'Success. Record shapes inside `data` are specified by ' . OPENAPI_RECORD_SCHEMA,
                        'content'     => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Response']]],
                    ],
                '304' => ['description' => 'Not modified — the ETag sent in If-None-Match still matches.'],
                '400' => [
                    'description' => 'A parameter was missing or malformed.',
                    'content'     => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]],
                ],
                '404' => [
                    'description' => 'No such unit or property. The error body lists the valid ids.',
                    'content'     => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]],
                ],
                '405' => [
                    'description' => 'This API is read-only; only GET, HEAD and OPTIONS are accepted.',
                    'content'     => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]],
                ],
            ],
        ],
    ];
}

$meta = [
    'type'       => 'object',
    'required'   => ['api', 'apiVersion', 'schemaVersion', 'endpoint', 'generatedAt'],
    'properties' => [
        'api'           => ['type' => 'string'],
        'apiVersion'    => ['type' => 'string'],
        'schemaVersion' => ['type' => 'string', 'description' => 'Version of the record shapes, per ' . OPENAPI_RECORD_SCHEMA],
        'endpoint'      => ['type' => 'string'],
        'generatedAt'   => ['type' => 'string', 'format' => 'date-time'],
        'site'          => ['type' => 'string', 'format' => 'uri'],
        'documentation' => ['type' => 'string', 'format' => 'uri'],
        'license'       => ['type' => 'string'],
        'availability'  => [
            'type'        => 'object',
            'description' => 'Provenance of the booking-calendar data behind this response.',
            'properties'  => [
                'source'      => ['type' => 'string'],
                'refreshedAt' => ['type' => ['string', 'null'], 'format' => 'date-time'],
                'ageSeconds'  => ['type' => ['integer', 'null']],
                'ttlSeconds'  => ['type' => 'integer'],
                'stale'       => ['type' => 'boolean'],
            ],
        ],
    ],
];

apiSend('openapi', [
    'openapi' => '3.1.0',
    'info' => [
        'title'       => 'Mi Casa Rentals API',
        'version'     => API_VERSION . '.' . RENTAL_SCHEMA_VERSION,
        'summary'     => 'Live prices, fees, move-in costs and availability for furnished, move-in-ready rentals in Pensacola, Florida.',
        'description' =>
            "A free, read-only, unauthenticated API over the Mi Casa Rentals catalog — the same data the website shows.\n\n" .
            "**What it covers.** Monthly rent and the full resolved fee set for every unit, itemized move-in costs, live " .
            "day-by-day availability, property detail with geo coordinates and amenities, and the move-in-ready inventory " .
            "(cookware, dishware, cutlery, linens, towels and starter supplies) that lets a tenant live in a unit from the " .
            "first night.\n\n" .
            "**Reading prices correctly.** All amounts are whole US dollars. Rent is monthly and applies to leases of six " .
            "months or longer. A fee carrying `disclosed: false` has no published amount — present it as \"contact us\", " .
            "never as \$0. `moveInCost.total` is null whenever any of its components is undisclosed, because a partial sum " .
            "reads as a complete quote.\n\n" .
            "**Reading availability correctly.** `availability.live: false` means the unit has no booking calendar at all, " .
            "so a null date is unknown rather than fully booked.\n\n" .
            "There is also an MCP server at " . SITE_BASE_URL . "/mcp.php exposing the same catalog to agent clients.",
        'contact' => [
            'name'  => 'Mi Casa Rentals',
            'url'   => SITE_BASE_URL . '/api.php',
            'email' => rentalCatalog()['contact']['email'] ?? null,
        ],
    ],
    'servers' => [['url' => SITE_BASE_URL, 'description' => 'Production']],
    'externalDocs' => [
        'description' => 'Human-readable API documentation',
        'url'         => SITE_BASE_URL . '/api.php',
    ],
    'tags'  => [['name' => 'Rentals', 'description' => 'Furnished rental properties, units, prices and availability.']],
    'paths' => $paths,
    'components' => [
        'schemas' => [
            'Meta'     => $meta,
            'Response' => [
                'type'        => 'object',
                'description' => 'Every successful response. `data` holds the payload; its record shapes are specified by ' . OPENAPI_RECORD_SCHEMA,
                'required'    => ['meta', 'data'],
                'properties'  => [
                    'meta' => ['$ref' => '#/components/schemas/Meta'],
                    'data' => ['type' => 'object', 'additionalProperties' => true],
                ],
            ],
            'Error' => [
                'type'       => 'object',
                'required'   => ['meta', 'error'],
                'properties' => [
                    'meta'  => ['$ref' => '#/components/schemas/Meta'],
                    'error' => [
                        'type'       => 'object',
                        'required'   => ['status', 'code', 'message'],
                        'properties' => [
                            'status'  => ['type' => 'integer'],
                            'code'    => ['type' => 'string', 'description' => 'Stable machine-readable code, e.g. unit_not_found.'],
                            'message' => ['type' => 'string'],
                            'knownUnitIds' => [
                                'type'        => 'array',
                                'items'       => ['type' => 'string'],
                                'description' => 'Present on a unit lookup failure, so the caller can correct the request without a second round trip.',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],
], false);
