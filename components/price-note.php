<?php
// The footnote that explains the "*" after a listed price. One template, included
// by every card that prints a price (featured card, building card), so the
// wording comes from priceFromStatement() in lib/rental-model.php and cannot drift.
require_once __DIR__ . '/../lib/rental-model.php';
?>
<p class="price-note"><?= htmlspecialchars(priceFromStatement(), ENT_QUOTES, 'UTF-8') ?></p>
