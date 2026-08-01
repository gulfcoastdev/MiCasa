<?php
// Server-rendered "what's nearby" list for a property.
//
// Usage:
//   $nearbyProperty = rentalProperty('gadsden-community');
//   include 'components/nearby.php';
//
// Rendered server-side rather than by the map script, so the distances are in
// the HTML for search and AI crawlers and survive with JavaScript off. It also
// means this must live OUTSIDE #property-detail-container on listing.php, which
// property-detail.js replaces wholesale.

require_once __DIR__ . '/../lib/landmarks.php';

$nearbyProperty = $nearbyProperty ?? null;
$nearbyItems    = $nearbyProperty['nearby'] ?? [];

if (empty($nearbyItems)) return;
?>
<ul class="micasa-nearby">
    <?php foreach ($nearbyItems as $item): ?>
        <li class="micasa-nearby__item">
            <span class="micasa-nearby__icon" aria-hidden="true"><?= htmlspecialchars($item['icon']) ?></span>
            <span class="micasa-nearby__name"><?= htmlspecialchars($item['name']) ?></span>
            <span class="micasa-nearby__distance"><?= htmlspecialchars($item['distanceLabel']) ?></span>
        </li>
    <?php endforeach; ?>
</ul>
<p class="micasa-nearby__note">
    Distances are straight-line from the property, not driving distance.
</p>
