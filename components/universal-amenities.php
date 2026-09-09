<?php
// "All Properties Include" — the facts true of every unit on every property.
//
// Server-rendered from the view model, like every other card on the page. It
// used to be built in JavaScript off window.propertyData, which was the last
// thing on the home page keeping that 52KB raw blob alive.

require_once __DIR__ . '/../lib/rental-model.php';

$ua_e = static fn($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

// Was getAmenityIcon() in formatters.js. Decoration for four fixed strings —
// anything unmatched falls back to the house, so a new amenity still renders.
$ua_icon = static function (string $amenity): string {
    $a = strtolower($amenity);
    if (str_contains($a, 'internet') || str_contains($a, 'wifi')) return '📶';
    if (str_contains($a, 'tv'))       return '📺';
    if (str_contains($a, 'landscap')) return '🌿';
    if (str_contains($a, 'pest'))     return '🐛';
    return '🏡';
};

$ua_amenities = rentalCatalog()['universalAmenities'];
?>
<?php if ($ua_amenities): ?>
<div class="card mt-4">
  <div class="card-body text-center">
    <h4 class="card-title mb-4">All Properties Include</h4>
    <div class="d-flex flex-wrap justify-content-center">
      <?php foreach ($ua_amenities as $amenity): ?>
        <span class="amenity-badge me-2 mb-2"><?= $ua_icon($amenity) ?> <?= $ua_e($amenity) ?></span>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php endif; ?>
