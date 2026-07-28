<?php
require_once __DIR__ . '/phone-link.php';
require_once __DIR__ . '/email-link.php';
?>
<!-- Questions or Ready to Book? CTA + Booking Rules -->
<section class="contact-section py-5">
    <div class="container text-center">
        <h2 class="mb-3">Questions or Ready to Book?</h2>
        <p class="opacity-75 mb-4">Contact us for details, questions, and availability</p>
        <div class="d-flex flex-wrap justify-content-center gap-4">
            <?php include_phone_link(['class' => 'contact-link']); ?>
            <?php include_email_link(['class' => 'contact-link']); ?>
        </div>

        <div class="row justify-content-center mt-5 pt-4" style="border-top: 1px solid rgba(255,255,255,0.15);">
            <div class="col-md-4 mb-3 mb-md-0">
                <strong class="d-block mb-1">First-time guests — stays under 6 months</strong>
                <p class="small opacity-75 mb-0">For convenience, we generally recommend booking through Airbnb, VRBO, or another booking platform linked on the individual unit page. If you have any questions, feel free to contact us.</p>
            </div>
            <div class="col-md-4 mb-3 mb-md-0">
                <strong class="d-block mb-1">Returning guests</strong>
                <p class="small opacity-75 mb-0">Guests who have stayed with us before are welcome to contact us about direct booking options.</p>
            </div>
            <div class="col-md-4">
                <strong class="d-block mb-1">Stays of 6 months or longer</strong>
                <p class="small opacity-75 mb-0">Contact us for availability, pricing, screening, and lease information.</p>
            </div>
        </div>
    </div>
</section>
