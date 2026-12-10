<?php
// Any unmatched /api/ path: a JSON 404 that lists the real endpoints, instead of
// the host's HTML error page — an agent that guesses a URL can recover from this.

require_once __DIR__ . '/../lib/api.php';

apiBegin();

apiFail(404, 'not_found', 'No such endpoint. See the listed paths, or the OpenAPI spec.', [
    'openapi'   => apiEndpointUrl('openapi'),
    'endpoints' => array_values(array_map(fn($e) => SITE_BASE_URL . $e['path'], apiEndpoints())),
]);
