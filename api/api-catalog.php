<?php
// GET /.well-known/api-catalog  —  RFC 9727 discovery document (linkset).
// One entry: the API, with its OpenAPI description and human docs.

require_once __DIR__ . '/../lib/api.php';

header('Content-Type: application/linkset+json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

echo json_encode(['linkset' => [[
    'anchor'       => SITE_BASE_URL . API_BASE_PATH,
    'service-desc' => [['href' => apiEndpointUrl('openapi'), 'type' => 'application/json']],
    'service-doc'  => [['href' => SITE_BASE_URL . '/api.php', 'type' => 'text/html']],
]]], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
