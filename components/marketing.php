<?php
// Why Mi Casa, guest reviews, tenant requirements and the contact block —
// the closing run of sections shared by the home and property pages.

$mk_e = static fn($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$mk_why = [
    'Move-In Ready'      => 'Every unit includes furniture, kitchenware and linens — perfect for corporate housing.',
    'Trusted Management' => 'Years of successful rental management with excellent tenant reviews.',
    'Flexible Terms'     => 'From weekend getaways to annual leases — corporate housing and extended stay options.',
    'Prime Locations'    => 'Centrally located near beaches and business districts.',
    'Pet-Friendly'       => 'Select pet-friendly furnished rentals available.',
    'Corporate Housing'  => 'Extended stay solutions for business travelers and relocating employees.',
    'High-Speed WiFi'    => 'High-speed internet available for all apartments.',
    'Military Discount'  => 'Special discounts for active military and veterans.',
];

// [quote, name, where/when]. The first six show; the rest sit behind "Show more".
$mk_reviews = [
    ['Host was very helpful. Loved the place and would definitely stay again.', 'Eric', 'Memphis, TN · December 2025'],
    ['We really enjoyed our stay here. The location is convenient to nearby amenities, and they were flexible with our work schedule.', 'Allison', 'Compton, AR · November 2025'],
    ['I recently spent 99 nights at this wonderful Airbnb with my wife and son, and it was perfect for us. The place was spotless!', 'Shawn', 'November 2025'],
    ['Truly beautiful and cozy!!!! Host was very accessible kind and accommodating. Very professional.', 'Anca', 'August 2025'],
    ['Incredible stay where I really enjoyed my time. The hosts were fantastic and very kind during my entire stay.', 'Darnell', 'August 2025'],
    ["Janusz's place was perfect for our stay. Spotless, cute, comfortable, and friendly host. Would definitely stay again!", 'Hannah', 'Pensacola, FL · August 2025'],
    ['Awesome weeklong stay with plenty of supplies for accommodation excellent host!', 'Paul', 'August 2025'],
    ["This was the perfect place for our vacation. I can't wait to stay here again!", 'Memory', 'August 2025'],
    ["Wow, just wow! The Airbnb was the cleanest I've stayed in this far in all my travels!", 'Sherli', 'Somerset, KY · July 2025'],
];
?>
<section id="benefits" class="section section--green">
    <div class="container">
        <div class="section-head text-center">
            <span class="eyebrow eyebrow--light">Why Choose Mi Casa</span>
            <h2 class="section-title">A reliable, stress-free home base.</h2>
            <?php // Utilities are included in the rent at some properties and a paid
                  // bundle at others, so this shared block cannot claim either. ?>
            <p>Utilities are included in the rent at some properties and available as an optional monthly bundle at others; each listing says which. With years of successful hosting and consistently excellent guest reviews, we specialize in both short-term furnished rentals and long-term leases throughout Pensacola.</p>
        </div>
        <div class="row g-3">
            <?php foreach ($mk_why as $title => $text): ?>
                <div class="col-sm-6 col-lg-3">
                    <div class="why-card">
                        <span class="diamond"></span>
                        <h3><?= $mk_e($title) ?></h3>
                        <p><?= $mk_e($text) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section id="testimonials" class="section section--teal">
    <div class="container">
        <div class="section-head text-center">
            <span class="eyebrow eyebrow--dark">Guest reviews</span>
            <h2 class="section-title">What Our Guests Say</h2>
        </div>
        <div class="row g-3">
            <?php foreach ($mk_reviews as $i => [$quote, $name, $meta]): ?>
                <div class="col-md-6 col-lg-4<?= $i >= 6 ? ' hidden-testimonial' : '' ?>">
                    <div class="testimonial-card">
                        <div class="testimonial-rating" aria-label="5 stars"><?= str_repeat('<span class="diamond"></span>', 5) ?></div>
                        <p class="testimonial-quote">&ldquo;<?= $mk_e($quote) ?>&rdquo;</p>
                        <div class="mt-auto">
                            <strong><?= $mk_e($name) ?></strong>
                            <span class="d-block small text-muted"><?= $mk_e($meta) ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4">
            <button id="show-more-testimonials" class="btn btn-pill-outline">Show More Reviews</button>
        </div>
    </div>
</section>

<?php
require_once __DIR__ . '/tenant-requirements.php';
include_tenant_requirements();
include __DIR__ . '/cta-section.php';
