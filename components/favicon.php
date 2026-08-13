<?php
// Site icon links for the <head> of every page.
//
// The mark is the same one in the site header: a capital M in Cormorant
// Garamond on the brand-green rounded square, so the browser tab and the navbar
// logo read as one brand rather than two. Corner radius matches the navbar's
// ratio (10/36); the glyph is set larger relative to the tile, because a favicon
// has no surrounding brand context to lean on.
//
// Regenerate from assets/logo/README.md if the mark ever changes.
//
// Three formats, because no single one covers every client:
//
//   favicon.ico          the automatic /favicon.ico request, and older Windows
//   favicon-32/16.png    browser tabs
//   apple-touch-icon     iOS home screen, and Android via the manifest
//
// PNG and ICO only, no SVG. The mark is the letter M set in Cormorant Garamond,
// and an SVG favicon is rendered in a context that does not load webfonts — it
// would silently fall back to Georgia, whose M is noticeably heavier and
// slab-serifed, so the tab icon would not match the navbar it is copying. The
// glyph is rasterised from the real font instead.
//
// The Apple and Android icons are flattened onto the brand green rather than
// keeping our own rounded corners: both platforms mask the icon themselves, so
// transparent corners come back as black on iOS or get double-rounded.
//
// Paths are root-relative so they resolve identically from /unit.php and from
// the extensionless ad routes (/one-bedroom), which sit at the same depth but
// are reached without a query string.
//
// Include inside <head>. Contains no closing PHP tag inside any comment — see
// components/api-discovery.php for what that costs.

require_once __DIR__ . '/../lib/assets.php';   // assetv()
?>
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" type="image/png" sizes="32x32" href="/<?= assetv('assets/logo/favicon-32.png') ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="/<?= assetv('assets/logo/favicon-16.png') ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="manifest" href="/site.webmanifest">
    <meta name="theme-color" content="#0B8266">
