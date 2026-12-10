<?php
// Per-IP request limit for the public API and MCP endpoint.
//
// Fixed one-minute window, one small file per client in cache/ratelimit/.
// Keyed on REMOTE_ADDR only: X-Forwarded-For is client-supplied and would let
// anyone dodge the limit by changing a header.
// ponytail: fixed window allows a 2x burst across a boundary; swap in a token
// bucket if that ever matters. Behind a shared proxy all clients share one IP.

const RATE_LIMIT_PER_MINUTE = 60;

// True if this request is allowed; false once the client is over the limit.
// Sends X-RateLimit-* headers either way, plus Retry-After when refusing.
function rateLimitAllow(string $scope): bool {
    // No client address = CLI / php-cgi test run, not a web request: nothing to limit.
    if (($_SERVER['REMOTE_ADDR'] ?? '') === '') return true;

    $dir = __DIR__ . '/../cache/ratelimit';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);

    $window = intdiv(time(), 60);
    $file   = $dir . '/' . $scope . '_' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '') . '.txt';

    $fh = @fopen($file, 'c+');
    if (!$fh) return true;               // can't track → fail open, never block real users
    flock($fh, LOCK_EX);
    [$w, $n] = array_map('intval', explode(' ', (string) stream_get_contents($fh)) + [0, 0]);
    $n = ($w === $window) ? $n + 1 : 1;
    ftruncate($fh, 0); rewind($fh); fwrite($fh, "$window $n");
    flock($fh, LOCK_UN); fclose($fh);

    // Housekeeping: ~1 request in 200 drops files idle for over an hour.
    if (random_int(1, 200) === 1) {
        foreach (glob($dir . '/*.txt') ?: [] as $f) if (filemtime($f) < time() - 3600) @unlink($f);
    }

    header('X-RateLimit-Limit: ' . RATE_LIMIT_PER_MINUTE);
    header('X-RateLimit-Remaining: ' . max(0, RATE_LIMIT_PER_MINUTE - $n));
    if ($n <= RATE_LIMIT_PER_MINUTE) return true;
    header('Retry-After: ' . (60 - time() % 60));
    return false;
}
