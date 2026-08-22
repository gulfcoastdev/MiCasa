<?php
// property.php (legacy redirector)
//
// The oldest URL shape the site ever published. It now 301s STRAIGHT to the
// readable canonical URL rather than to listing.php?slug=, which would be a
// redirect chain: every extra hop is one more chance for a crawler to stop
// following and one more place the ranking can leak.
//
// The map is by property id, resolved through the live catalog, so a renamed
// urlSlug updates this redirect automatically instead of silently pointing at
// a URL that no longer exists.
require_once __DIR__ . '/lib/rental-model.php';
require_once __DIR__ . '/lib/seo-route.php';

$old = strtolower(trim((string) ($_GET['slug'] ?? '')));

// Old slug -> property id. The old values were the property ids themselves.
$map = [
    'rebecca-street'    => 'rebecca-street',
    'gadsden-community' => 'gadsden-community',
    'gadsden-duplex'    => 'gadsden-duplex',
    'yacht-harbor'      => 'yacht-harbor',
];

$property = isset($map[$old]) ? rentalProperty($map[$old]) : null;

seoRedirect($property['url'] ?? 'https://www.micasa.rentals/');
