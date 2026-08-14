<?php
// GET /api/v1  —  discovery document.
//
// The entry point an agent or a developer hits first: what this API is, every
// endpoint it offers with its parameters, and where the machine-readable
// contracts live. Built from apiEndpoints() so it can never list an endpoint
// that does not exist, or miss one that does.

require_once __DIR__ . '/../lib/api.php';

apiBegin();

$endpoints = [];
foreach (apiEndpoints() as $key => $endpoint) {
    $params = [];
    foreach ($endpoint['params'] as $name => [$type, $description, $example]) {
        $params[$name] = [
            'type'        => $type,
            'required'    => in_array($name, $endpoint['required'] ?? [], true),
            'description' => $description,
            'example'     => $example,
        ];
    }
    $endpoints[$key] = [
        'title'      => $endpoint['title'],
        'url'        => SITE_BASE_URL . $endpoint['path'],
        'method'     => 'GET',
        'summary'    => $endpoint['summary'],
        'parameters' => (object) $params,
    ];
}

$catalog = rentalCatalog();

apiSend('index', [
    'name'        => 'Mi Casa Rentals public API',
    'description' => 'Live prices, fees, move-in costs, availability and full property detail for furnished, move-in-ready corporate and long-stay rentals in Pensacola, Florida. Read-only, unauthenticated, CORS-enabled, and free to use.',
    'authentication' => 'None. No key, no signup, no rate limit — please cache responses for a few minutes rather than polling in a loop.',
    'conventions' => [
        'envelope'    => 'Every response is { "meta": {...}, "data": {...} }. Errors replace "data" with "error".',
        'money'       => 'All amounts are whole US dollars. Rent is monthly. The 6-month term is what the published rates are priced for, NOT a minimum stay — shorter stays are available and quoted separately.',
        'nulls'       => 'null means "not applicable or unknown" and is never a missing key. A fee with disclosed=false has no published amount — report it as "contact us", never as $0.',
        'caching'     => 'Responses carry an ETag and Cache-Control: max-age=' . API_CACHE_SECONDS . '. Send If-None-Match to get a 304.',
        'freshness'   => 'meta.availability reports when the booking calendar behind the response was last refreshed, and whether it is stale.',
        'pretty'      => 'Output is pretty-printed by default; append ?pretty=0 for the compact form.',
    ],
    'endpoints' => $endpoints,
    'contracts' => [
        'openapi'       => apiEndpointUrl('openapi'),
        'recordSchema'  => SITE_BASE_URL . '/schema/rental-catalog.schema.json',
        'documentation' => SITE_BASE_URL . '/api.php',
        'mcpServer'     => SITE_BASE_URL . '/mcp.php',
        'llmsTxt'       => SITE_BASE_URL . '/llms.txt',
    ],
    'catalogSummary' => [
        'properties'  => count($catalog['properties']),
        'units'       => count(rentalUnits()),
        'priceRange'  => apiPriceRange(rentalUnits()),
        'moveInReady' => [
            'summary'    => $catalog['moveInReady']['summary'],
            'highlights' => $catalog['moveInReady']['highlights'],
            'detail'     => apiEndpointUrl('move-in-ready'),
        ],
    ],
    'contact' => $catalog['contact'],
]);
