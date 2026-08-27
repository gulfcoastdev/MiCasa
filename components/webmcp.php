<?php
/**
 * WebMCP — publish this page's tools to a browser AI agent.
 *
 * Include once per page, before </body>:
 *
 *   $webmcpUnitId     = 'rebecca-unit-a';      // optional, on a unit page
 *   $webmcpPropertyId = 'rebecca-street';      // optional, on a property page
 *   include __DIR__ . '/components/webmcp.php';
 *
 * The page context is stamped server-side rather than parsed out of the URL in
 * JS. The readable URLs mean a unit page's path is /<property>/<unit>, and
 * re-deriving ids from that in the browser would be a second URL parser to keep
 * in step with lib/seo-route.php.
 *
 * Nothing here runs in a browser without WebMCP; the script feature-detects and
 * returns. It is deferred, so it never blocks rendering for the humans.
 */

require_once __DIR__ . '/../lib/assets.php';

$webmcpUnit = $webmcpUnitId ?? null;
$webmcpProp = $webmcpPropertyId ?? null;

$webmcpContext = array_filter([
    'pageType'   => $webmcpUnit ? 'unit' : ($webmcpProp ? 'property' : 'other'),
    'unitId'     => $webmcpUnit,
    'propertyId' => $webmcpProp,
], fn($v) => $v !== null && $v !== '');
?>
<script>window.MiCasaPageContext = <?= json_encode($webmcpContext, JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= assetv('assets/scripts/webmcp.js') ?>" defer></script>
