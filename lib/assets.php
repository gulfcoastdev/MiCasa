<?php
// Cache-busting for local CSS/JS assets.
//
// Appends "?v=<file-modified-time>" to an asset URL so the browser fetches the
// new file automatically after every deploy — no hard refresh / cache clearing
// needed. The query string changes only when the file itself changes, so
// unchanged assets stay cached.
//
// Usage:  echo the return value into an href/src, e.g. assetv('assets/styles/custom.css')
function assetv(string $path): string {
    $full = __DIR__ . '/../' . ltrim($path, '/');
    $v = @filemtime($full);
    return $v ? $path . '?v=' . $v : $path;
}
