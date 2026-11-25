<?php
// Header strip shared by both unit cards (unit-row.php, featured-card.php).
// Takes $unit, $e, and $showProperty (with $property) on cross-property lists.
?>
<div class="unit-card__header">
  <span><?= $e((string) $unit['bedrooms']) ?> Bed &middot; <?= $e((string) $unit['bathrooms']) ?> Bath<?php if (!empty($showProperty)): ?> &middot; <?= $e($property['shortName']) ?><?php endif; ?></span>
  <?php if ($unit['utilityBundle']['includedInRent']): ?>
    <span class="unit-card__flag">Utilities included</span>
  <?php endif; ?>
</div>
