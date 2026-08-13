<?php
// Machine-readable discovery links for the <head> of every page.
//
// The API, the OpenAPI spec and llms.txt all existed and were all reachable —
// and an agent asked to find them still came up empty, because nothing in the
// HTML said they were there. A crawler that has not indexed /api.php has no way
// to guess the paths, and searching the web for "<site> API" only works once
// someone else has already written about it.
//
// These links close that gap: any client parsing the page head is told, on
// every page, where the machine-readable version of this site lives.
//
// The relations are the registered ones rather than invented names, so a
// generic client understands them without special-casing this site:
//
//   alternate     + application/json  the same catalog, as data
//   service-desc                      the formal API description (OpenAPI)
//   service-doc                       the human documentation for that API
//   alternate     + text/plain        the llms.txt site guide
//
// Include inside <head>, just after the canonical link.
//
// WARNING for future edits: never write a PHP closing tag inside a comment in
// this file. PHP leaves code mode at that character pair even when it sits in
// a // comment, so an example usage line written out in full here silently
// turned the require_once below into literal page text on every page of the
// site. Describe the include in prose instead of pasting it.

require_once __DIR__ . '/../lib/jsonld.php';   // SITE_BASE_URL
?>
    <!-- Machine-readable versions of this site. Free, no key, CORS-enabled. -->
    <link rel="alternate" type="application/json"
          href="<?= SITE_BASE_URL ?>/api/v1"
          title="Mi Casa Rentals REST API — live prices, fees and availability">
    <link rel="service-desc" type="application/json"
          href="<?= SITE_BASE_URL ?>/api/v1/openapi.json"
          title="OpenAPI 3.1 specification">
    <link rel="service-doc" type="text/html"
          href="<?= SITE_BASE_URL ?>/api.php"
          title="API documentation">
    <link rel="alternate" type="text/plain"
          href="<?= SITE_BASE_URL ?>/llms.txt"
          title="Site guide for LLMs (llms.txt)">
    <meta name="api-documentation" content="<?= SITE_BASE_URL ?>/api.php">
