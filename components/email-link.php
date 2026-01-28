<?php
/**
 * Reusable email link component with conversion tracking
 *
 * Usage: <?php include_email_link(['class' => 'btn btn-primary', 'icon' => true]); ?>
 *
 * Options:
 *   class - CSS classes for the link (default: '')
 *   icon  - Show email icon (default: true)
 *   text  - Custom text (default: email address)
 */

function include_email_link($options = []) {
    $email = 'rentalspcola@gmail.com';
    $emailHref = 'mailto:' . $email;
    $class = $options['class'] ?? '';
    $showIcon = $options['icon'] ?? true;
    $text = $options['text'] ?? $email;

    $icon = $showIcon ? '<span class="me-2">✉️</span>' : '';

    echo '<a href="' . $emailHref . '" class="' . $class . '" onclick="return trackConversion(conversionTags.emailClick, \'' . $emailHref . '\')">' . $icon . $text . '</a>';
}
?>
