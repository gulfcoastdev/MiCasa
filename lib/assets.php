<?php
// Cache-busting for local CSS/JS assets.
//
// Appends "?v=<file-modified-time>" to an asset URL so the browser fetches the
// new file automatically after every deploy — no hard refresh / cache clearing
// needed. The query string changes only when the file itself changes, so
// unchanged assets stay cached.
//
// Paths come back ROOT-RELATIVE ("/assets/..."), not relative ("assets/...").
//
// Unit pages live one directory deep (/rebecca-apartments-pensacola/1-bedroom-unit-a),
// where a relative path resolves inside the property folder — every stylesheet,
// script and image would 404 and the page would render unstyled. Root-relative
// is correct at any depth, and still host-agnostic, so it works on localhost and
// in production alike. An absolute URL would not: it would point a not-yet-deployed
// asset at production and render broken locally.
//
// Usage:  echo the return value into an href/src, e.g. assetv('assets/styles/custom.css')
function assetv(string $path): string {
    $full = __DIR__ . '/../' . ltrim($path, '/');
    $rel  = '/' . ltrim($path, '/');
    $v = @filemtime($full);
    return $v ? $rel . '?v=' . $v : $rel;
}

// Root-relative form of a site path, for references that are not versioned
// assets — data-driven image paths, in-site links. Same depth-safety as assetv().
function rootRel(?string $path): string {
    $path = (string) $path;
    return $path === '' ? '' : '/' . ltrim($path, '/');
}
