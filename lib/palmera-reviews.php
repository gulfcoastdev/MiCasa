<?php
// Palmera guest reviews. Single source of truth: the "reviews" array on the
// gadsden-community property in assets/data/property-data.json (read via the
// shared store, so it also carries live availability for the rest of the page).

require_once __DIR__ . '/property-store.php';

function getPalmeraReviews(): array {
    $property = getPropertyBySlugPHP('gadsden-community');
    return $property['reviews'] ?? [];
}

// Aggregate stats over the reviews.
function palmeraReviewStats(array $reviews): array {
    $ratings = array_filter(array_map(fn($r) => $r['rating'] ?? null, $reviews), 'is_numeric');
    $count   = count($ratings);
    return [
        'count'   => $count,
        'average' => $count ? round(array_sum($ratings) / $count, 1) : null,
        'best'    => $count ? max($ratings) : null,
        'worst'   => $count ? min($ratings) : null,
    ];
}

// Convert a loose review date like "July 2025" to an ISO-ish "2025-07" for
// datePublished; returns null if it can't be parsed.
function palmeraReviewDateIso(?string $date): ?string {
    if (!$date) return null;
    $ts = strtotime($date);
    return $ts ? date('Y-m', $ts) : null;
}
