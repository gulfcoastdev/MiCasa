<?php
// A flat grid of the shared unit card, for lists that cross properties.
// Takes $gridUnits (rentalCatalog() units). The including page also needs
// components/video-modal.php and video-modal.js for the tour buttons.
require_once __DIR__ . '/../lib/seo-content.php';   // unitDescriptor()
require_once __DIR__ . '/../lib/rental-model.php';  // utilityBilling()

$e = static fn($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$propertiesById = array_column(rentalCatalog()['properties'], null, 'id');
$showProperty = true;   // "Unit A" alone is ambiguous outside its building
?>
<div class="units-list units-list--bare">
  <?php foreach ($gridUnits as $unit):
      $property = $propertiesById[$unit['propertyId']];
      $billing  = utilityBilling($property['utilityBundle']);
      $allIn    = $property['utilityBundle']['includedInRent'] ? null : $property['utilityBundle']['price'];
      include __DIR__ . '/unit-row.php';
  endforeach; ?>
</div>
