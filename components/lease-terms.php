<?php
// The "Lease terms & pricing" banner — one box, used by the home page and the
// property pages. The sentences come from lib/rental-model.php.
require_once __DIR__ . '/../lib/rental-model.php';
?>
<div class="pricing-info">
    <span class="pricing-info__title">Lease terms &amp; pricing:</span>
    <?= htmlspecialchars(leaseTermsStatement()) ?> <?= htmlspecialchars(screeningStatement()) ?>
</div>
