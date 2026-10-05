<?php
// A one-line pointer to the public API, for the pages that carry the data it
// serves — property and unit pages.
//
// The API was invisible to humans and machines alike for the same reason: the
// only pages that mention prices and availability said nothing about the
// endpoint that returns them. A visitor evaluating whether to integrate is
// reading a listing page, not hunting through the footer.
//
// Deliberately quiet: one line, no card, no colour block. It is a signpost for
// the small fraction of readers who want data, and it must not compete with the
// booking calls to action around it.
//
// Include on any page that shows unit pricing, OUTSIDE any container the client
// renderers replace on load.

require_once __DIR__ . '/../lib/jsonld.php';   // SITE_BASE_URL
?>
<div class="api-note-strip">
    <div class="container">
        <p class="mb-0">
            <span aria-hidden="true">&#123;&#125;</span>
            Building something with this data? Every price, fee and availability date on
            this page is also available as
            <a href="/api.php">a free public API</a> &mdash; no key, no signup, with an
            <a href="<?= SITE_BASE_URL ?>/api/v1/openapi.json">OpenAPI spec</a> and an
            <a href="<?= SITE_BASE_URL ?>/mcp.php" rel="nofollow">MCP server</a> for AI agents.
        </p>
    </div>
</div>
