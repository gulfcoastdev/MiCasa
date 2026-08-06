<?php
// Include contact link components
require_once __DIR__ . '/phone-link.php';
require_once __DIR__ . '/email-link.php';
?>
<!-- Call to Action Section -->
<section class="cta-section py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2>Book Your Furnished Rental Today</h2>
            <p class="text-muted">Ready to book your furnished apartment in Pensacola? We're here to help!</p>
        </div>
        <div class="row justify-content-center g-4">
            <div class="col-md-5">
                <div class="contact-card text-center p-4 bg-white rounded shadow-sm h-100">
                    <div class="contact-icon mb-3">📞</div>
                    <h4>Call Us</h4>
                    <?php include_phone_link(['class' => 'contact-link d-block mb-2 fs-5 text-decoration-none', 'icon' => false]); ?>
                    <p class="text-muted mb-0">Available for immediate assistance</p>
                </div>
            </div>
            <div class="col-md-5">
                <div class="contact-card text-center p-4 bg-white rounded shadow-sm h-100">
                    <div class="contact-icon mb-3">✉️</div>
                    <h4>Email Us</h4>
                    <?php include_email_link(['class' => 'contact-link d-block mb-2 fs-5 text-decoration-none', 'icon' => false]); ?>
                    <p class="text-muted mb-0">We'll respond within 24 hours</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Benefits Section -->
<section id="benefits" class="benefits-section py-5">
    <div class="container">
        <h2 class="text-center mb-3">Why Choose Mi Casa Rentals in Pensacola?</h2>
        <div class="row justify-content-center mb-5">
            <div class="col-lg-10">
                <?php // Utilities are included in the rent at some properties and a paid
                      // bundle at others, so this shared block cannot claim either. The
                      // per-property line states which one applies. ?>
                <p class="text-muted text-center">Each fully furnished apartment includes modern furnishings and everything needed for a seamless stay—perfect for temporary assignments or longer-term living. Utilities are included in the rent at some properties and available as an optional monthly bundle at others; each listing says which. With years of successful hosting and consistently excellent guest reviews, we specialize in both short-term furnished rentals and long-term leases throughout Pensacola.</p>
                <p class="text-muted text-center">Whether you're relocating, on assignment, or simply looking for a high-quality furnished apartment in Pensacola, our professionally managed rentals provide a reliable, stress-free housing solution in great locations.</p>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 text-center p-3">
                    <div class="benefit-icon">✨</div>
                    <h5>Move-In Ready</h5>
                    <p class="text-muted small mb-0">Every unit includes furniture, kitchenware and linens - perfect for corporate housing</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 text-center p-3">
                    <div class="benefit-icon">🏆</div>
                    <h5>Trusted Management</h5>
                    <p class="text-muted small mb-0">Years of successful rental management with excellent tenant reviews</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 text-center p-3">
                    <div class="benefit-icon">🔄</div>
                    <h5>Flexible Terms</h5>
                    <p class="text-muted small mb-0">From weekend getaways to annual leases - corporate housing and extended stay options</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 text-center p-3">
                    <div class="benefit-icon">🏡</div>
                    <h5>Prime Locations</h5>
                    <p class="text-muted small mb-0">Centrally located near beaches and business districts</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 text-center p-3">
                    <div class="benefit-icon">🐕</div>
                    <h5>Pet-Friendly</h5>
                    <p class="text-muted small mb-0">Select pet-friendly furnished rentals available</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 text-center p-3">
                    <div class="benefit-icon">💼</div>
                    <h5>Corporate Housing</h5>
                    <p class="text-muted small mb-0">Extended stay solutions for business travelers and relocating employees</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 text-center p-3">
                    <div class="benefit-icon">📶</div>
                    <h5>High-Speed WiFi</h5>
                    <p class="text-muted small mb-0">High-speed internet available for all apartments</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 text-center p-3 border-warning">
                    <div class="benefit-icon">🇺🇸</div>
                    <h5>Military Discount</h5>
                    <p class="text-muted small mb-0">Special discounts for active military and veterans</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section id="testimonials" class="py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-2">What Our Guests Say</h2>
        <p class="text-center text-muted mb-5">Read reviews from our satisfied guests</p>

        <div class="row g-4">
            <!-- Testimonial 1 -->
            <div class="col-md-6 col-lg-4">
                <div class="testimonial-card card h-100 p-4">
                    <div class="testimonial-rating mb-2">★★★★★</div>
                    <p class="mb-3">"Host was very helpful. Loved the place and would definitely stay again."</p>
                    <div class="mt-auto">
                        <strong>Eric</strong>
                        <span class="text-muted d-block small">Memphis, TN - December 2025</span>
                    </div>
                </div>
            </div>

            <!-- Testimonial 2 -->
            <div class="col-md-6 col-lg-4">
                <div class="testimonial-card card h-100 p-4">
                    <div class="testimonial-rating mb-2">★★★★★</div>
                    <p class="mb-3">"We really enjoyed our stay here. The location is convenient to nearby amenities, and they were flexible with our work schedule."</p>
                    <div class="mt-auto">
                        <strong>Allison</strong>
                        <span class="text-muted d-block small">Compton, AR - November 2025</span>
                    </div>
                </div>
            </div>

            <!-- Testimonial 3 - Featured -->
            <div class="col-md-6 col-lg-4">
                <div class="testimonial-card featured card h-100 p-4">
                    <div class="testimonial-rating mb-2">★★★★★</div>
                    <p class="mb-3">"I recently spent 99 nights at this wonderful Airbnb with my wife and son, and it was perfect for us. The place was spotless!"</p>
                    <div class="mt-auto">
                        <strong>Shawn</strong>
                        <span class="text-muted d-block small">November 2025</span>
                    </div>
                </div>
            </div>

            <!-- Testimonial 4 -->
            <div class="col-md-6 col-lg-4">
                <div class="testimonial-card card h-100 p-4">
                    <div class="testimonial-rating mb-2">★★★★★</div>
                    <p class="mb-3">"Truly beautiful and cozy!!!! Host was very accessible kind and accommodating. Very professional."</p>
                    <div class="mt-auto">
                        <strong>Anca</strong>
                        <span class="text-muted d-block small">August 2025</span>
                    </div>
                </div>
            </div>

            <!-- Testimonial 5 -->
            <div class="col-md-6 col-lg-4">
                <div class="testimonial-card card h-100 p-4">
                    <div class="testimonial-rating mb-2">★★★★★</div>
                    <p class="mb-3">"Incredible stay where I really enjoyed my time. The hosts were fantastic and very kind during my entire stay."</p>
                    <div class="mt-auto">
                        <strong>Darnell</strong>
                        <span class="text-muted d-block small">August 2025</span>
                    </div>
                </div>
            </div>

            <!-- Testimonial 6 -->
            <div class="col-md-6 col-lg-4">
                <div class="testimonial-card card h-100 p-4">
                    <div class="testimonial-rating mb-2">★★★★★</div>
                    <p class="mb-3">"Janusz's place was perfect for our stay. Spotless, cute, comfortable, and friendly host. Would definitely stay again!"</p>
                    <div class="mt-auto">
                        <strong>Hannah</strong>
                        <span class="text-muted d-block small">Pensacola, FL - August 2025</span>
                    </div>
                </div>
            </div>

            <!-- Hidden testimonials -->
            <div class="col-md-6 col-lg-4 hidden-testimonial">
                <div class="testimonial-card card h-100 p-4">
                    <div class="testimonial-rating mb-2">★★★★★</div>
                    <p class="mb-3">"Awesome weeklong stay with plenty of supplies for accommodation excellent host!"</p>
                    <div class="mt-auto">
                        <strong>Paul</strong>
                        <span class="text-muted d-block small">August 2025</span>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4 hidden-testimonial">
                <div class="testimonial-card card h-100 p-4">
                    <div class="testimonial-rating mb-2">★★★★★</div>
                    <p class="mb-3">"This was the perfect place for our vacation. I can't wait to stay here again!"</p>
                    <div class="mt-auto">
                        <strong>Memory</strong>
                        <span class="text-muted d-block small">August 2025</span>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4 hidden-testimonial">
                <div class="testimonial-card card h-100 p-4">
                    <div class="testimonial-rating mb-2">★★★★★</div>
                    <p class="mb-3">"Wow, just wow! The Airbnb was the cleanest I've stayed in this far in all my travels!"</p>
                    <div class="mt-auto">
                        <strong>Sherli</strong>
                        <span class="text-muted d-block small">Somerset, KY - July 2025</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center mt-4">
            <button id="show-more-testimonials" class="btn btn-outline-primary">Show More Reviews</button>
        </div>
    </div>
</section>

<!-- Tenant Requirements Section -->
<section id="requirements" class="requirements-section py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <h2 class="text-center mb-3">Tenant Requirements</h2>
                <p class="text-center text-muted mb-4">To maintain a safe and comfortable community for all residents, we have the following requirements:</p>

                <div class="card p-4">
                    <ul class="requirements-list mb-0">
                        <li>No evictions</li>
                        <li>No landlord or utility collections</li>
                        <li>No criminal record</li>
                        <li>Stable income required</li>
                        <li>Credit score of 640+ preferred, but decisions made on a case-by-case basis</li>
                        <li>No smoking on premises</li>
                        <li>Pets allowed upon approval</li>
                    </ul>
                </div>

                <p class="text-center text-muted mt-4 small">We evaluate each application individually. If you have questions about qualifications, please contact us.</p>
            </div>
        </div>
    </div>
</section>

<!-- Contact Section -->
<section id="contact" class="contact-section py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2>Get In Touch</h2>
            <p class="opacity-75">Ready to book your furnished apartment in Pensacola? We're here to help!</p>
        </div>
        <div class="row justify-content-center g-4">
            <div class="col-md-5">
                <div class="contact-card">
                    <div class="contact-icon">📞</div>
                    <h4>Call Us</h4>
                    <?php include_phone_link(['class' => 'contact-link', 'icon' => false]); ?>
                    <p class="opacity-75 mt-2 mb-0 small">Available for immediate assistance</p>
                </div>
            </div>
            <div class="col-md-5">
                <div class="contact-card">
                    <div class="contact-icon">✉️</div>
                    <h4>Email Us</h4>
                    <?php include_email_link(['class' => 'contact-link', 'icon' => false]); ?>
                    <p class="opacity-75 mt-2 mb-0 small">We'll respond within 24 hours</p>
                </div>
            </div>
        </div>
        <p class="text-center opacity-75 mt-5">Questions about availability, pricing, or booking? Don't hesitate to reach out!</p>
    </div>
</section>
