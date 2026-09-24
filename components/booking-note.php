<?php
// "Also listed on … Found a link that no longer works? Tell us." — printed under
// every set of Airbnb / Apply buttons, because that is where a visitor is
// standing when one of them is stale. The marketplace list is data, not copy —
// see listedOn in assets/data/property-data.json.
//
// Usage: include_booking_note($property['name'], $pageUrl);
//        include_booking_note($name, $url, '', 'font-size:13px;…');   // palmera.php

require_once __DIR__ . '/../lib/rental-model.php';

function include_booking_note(string $name, string $pageUrl, string $class = 'unit-listing-note', string $style = ''): void {
    $e        = static fn($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    // Airbnb is left out: the note sits beside a "View on Airbnb" button and the
    // lease-terms sentence that recommends it, so naming it again is repetition.
    $listedOn = array_values(array_diff(rentalCatalog()['listedOn'], ['Airbnb']));
    $email    = rentalCatalog()['contact']['email'] ?? null;
    $subject  = rawurlencode("Broken link: $name");
    $body     = rawurlencode("Which link is broken?\n\nProperty: $name\nPage: $pageUrl\n");
    ?>
    <p class="<?= $e($class) ?>"<?= $style ? ' style="' . $e($style) . '"' : '' ?>>
      Also listed on <?= $e(implode(', ', array_slice($listedOn, 0, -1))) ?>
      and <?= $e(end($listedOn)) ?> &mdash; and more. We can take your application on any of them.
      <?php if ($email): ?>
        Found a link that no longer works?
        <a href="mailto:<?= $e($email) ?>?subject=<?= $subject ?>&amp;body=<?= $body ?>">Tell us</a>
        and we will fix it.
      <?php endif; ?>
    </p>
    <?php
}
