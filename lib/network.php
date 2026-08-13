<?php
// The Gulf Coast Dev network feed — the other sites and apps built by the same
// developer as Mi Casa Rentals. Rendered on about.php.
//
// The feed lives on another host, so it is fetched lazily on page load and cached
// on disk (no cron — see the site's refresh conventions). A page view whose cache
// is still fresh makes no network call at all; an expired one refetches, and a
// fetch that fails falls back to the stale copy rather than dropping the section.

const NETWORK_FEED_URL = 'https://cryptodev.info/network.php?format=json';
const NETWORK_CACHE_TTL = 21600;  // 6h — this list changes a few times a year.
const NETWORK_TIMEOUT   = 4;      // seconds; a slow feed must not stall the page.

function networkCacheFile(): string {
    $dir = __DIR__ . '/../cache/network';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    return $dir . '/network.json';
}

// The cached payload, or null if there is none / it is unreadable.
// $maxAge of null means "any age" — used for the stale fallback when the fetch fails.
function networkReadCache(?int $maxAge): ?array {
    $file = networkCacheFile();
    if (!file_exists($file)) return null;
    $data = json_decode((string) file_get_contents($file), true);
    if (!is_array($data) || !isset($data['projects'])) return null;

    if ($maxAge !== null) {
        // The stamp lives inside the file, not on it, so a deploy or an rsync
        // that touches the file can't silently grant it another full TTL.
        $stamped = isset($data['refreshedAt']) ? strtotime((string) $data['refreshedAt']) : false;
        if ($stamped === false || time() - $stamped > $maxAge) return null;
    }
    return $data;
}

function networkWriteCache(array $data): void {
    $file = networkCacheFile();
    $data = ['refreshedAt' => date('c')] + $data;
    // Encode to a temp file then rename, so a concurrent reader never sees a
    // half-written file.
    $tmp = $file . '.tmp.' . getmypid();
    if (file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) !== false) {
        rename($tmp, $file);
    } else {
        @unlink($tmp);
    }
}

// One GET of the feed. Returns the decoded body, or null on any failure
// (transport error, non-2xx, unparseable body, unexpected shape).
function networkFetchFeed(): ?array {
    $ch = curl_init(NETWORK_FEED_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => NETWORK_TIMEOUT,
        CURLOPT_CONNECTTIMEOUT => NETWORK_TIMEOUT,
        CURLOPT_USERAGENT      => 'MiCasaRentals/1.0 (+https://www.micasa.rentals)',
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
    ]);
    $body   = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);   // curl_close() is a no-op and deprecated as of PHP 8.5.

    if ($body === false || $status < 200 || $status >= 300) return null;
    $data = json_decode((string) $body, true);
    if (!is_array($data) || !isset($data['projects']) || !is_array($data['projects'])) return null;
    return $data;
}

// Only http(s) links are rendered. The feed is someone else's document, so a
// javascript:/data: URL arriving in it must never reach an href or src.
function networkSafeUrl(?string $url): ?string {
    $url = trim((string) $url);
    if ($url === '') return null;
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? $url : null;
}

// Normalized network data for rendering:
//   ['title','description','source','updated','projects'=>[…], 'stale'=>bool]
// Returns null when there is nothing to show — no cache and the feed is down.
// Projects missing a name or a usable URL are dropped; everything else is
// passed through as text for the template to escape.
function gulfCoastDevNetwork(): ?array {
    $data  = networkReadCache(NETWORK_CACHE_TTL);
    $stale = false;

    if ($data === null) {
        $data = networkFetchFeed();
        if ($data !== null) {
            networkWriteCache($data);
        } else {
            // Feed unreachable: show the last good copy rather than nothing.
            $data  = networkReadCache(null);
            $stale = $data !== null;
        }
    }
    if ($data === null) return null;

    $projects = [];
    foreach ($data['projects'] as $p) {
        if (!is_array($p)) continue;
        $name = trim((string) ($p['name'] ?? ''));
        $url  = networkSafeUrl($p['url'] ?? null);
        if ($name === '' || $url === null) continue;

        $categories = [];
        foreach ((array) ($p['categories'] ?? []) as $c) {
            if (is_string($c) && trim($c) !== '') $categories[] = trim($c);
        }

        $projects[] = [
            'name'        => $name,
            'url'         => $url,
            'description' => trim((string) ($p['description'] ?? '')),
            'categories'  => $categories,
            'image'       => networkSafeUrl($p['image'] ?? null),
        ];
    }
    if (!$projects) return null;

    return [
        'title'       => trim((string) ($data['title'] ?? '')) ?: "Gulf Coast Dev's Network",
        'description' => trim((string) ($data['description'] ?? '')),
        'source'      => networkSafeUrl($data['source'] ?? null) ?? 'https://cryptodev.info/network.php',
        'updated'     => trim((string) ($data['updated'] ?? '')),
        'projects'    => $projects,
        'stale'       => $stale,
    ];
}

// True when a project's URL points at this site — that card is "you are here"
// rather than a link out.
function networkIsThisSite(string $url): bool {
    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
    return $host === 'micasa.rentals' || $host === 'www.micasa.rentals';
}
