<?php
require_once __DIR__ . '/phone-link.php';
require_once __DIR__ . '/email-link.php';
require_once __DIR__ . '/../lib/rental-model.php';   // screeningStatement()
?>
<!-- Contact + booking rules. The one #contact on every page; the nav's Contact pill lands here. -->
<section id="contact" class="section section--white contact-block">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-5 d-flex flex-column gap-3">
                <span class="eyebrow">Book your furnished rental</span>
                <h2 class="section-title">Questions or ready to book?</h2>
                <p class="text-muted mb-2">Contact us for details, questions, and availability.</p>
                <div class="row g-2">
                    <div class="col-sm-6">
                        <div class="contact-tile">
                            <span class="contact-tile__label">Call us</span>
                            <?php include_phone_link(['class' => 'contact-tile__value', 'icon' => false]); ?>
                            <span class="contact-tile__note">Available for immediate assistance</span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="contact-tile">
                            <span class="contact-tile__label">Email us</span>
                            <?php include_email_link(['class' => 'contact-tile__value', 'icon' => false]); ?>
                            <span class="contact-tile__note">We'll respond within 24 hours</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-7 d-flex flex-column gap-2">
                <div class="rule-card">
                    <strong>First-time guests — shorter stays</strong>
                    <p>For convenience, we generally recommend booking through Airbnb, VRBO, or another booking platform linked on the individual unit page. If you have any questions, feel free to contact us.</p>
                </div>
                <div class="rule-card">
                    <strong>Returning guests</strong>
                    <p>Guests who have stayed with us before are welcome to contact us about direct booking options.</p>
                </div>
                <div class="rule-card">
                    <strong>Leases</strong>
                    <p>Listed prices are for 6+ month leases; shorter lease terms are available on inquiry. Contact us for availability, pricing, screening, and lease information.</p>
                </div>
                <p class="small text-muted mb-0 mt-1"><?= htmlspecialchars(screeningStatement()) ?></p>
                <p class="small text-muted text-center mt-2 mb-0">Special discounts for military &amp; veterans · Equal Housing Opportunity</p>
            </div>
        </div>
    </div>
</section>
