<?php
/**
 * Reusable phone link component with conversion tracking
 *
 * Usage: <?php include_phone_link(['class' => 'btn btn-primary', 'icon' => true]); ?>
 *
 * Options:
 *   class - CSS classes for the link (default: '')
 *   icon  - Show phone icon (default: true)
 *   text  - Custom text (default: phone number)
 */

function include_phone_link($options = []) {
    $phone = '(850) 912-9225';
    $phoneHref = 'tel:+1-850-912-9225';
    $class = $options['class'] ?? '';
    $showIcon = $options['icon'] ?? true;
    $text = $options['text'] ?? $phone;

    $icon = $showIcon ? '<span class="me-2">📞</span>' : '';

    echo '<a href="' . $phoneHref . '" class="' . $class . '" onclick="return trackConversion(conversionTags.phoneCall, \'' . $phoneHref . '\')">' . $icon . $text . '</a>';
}
?>
