// Testimonials Show More/Less functionality - Bootstrap version

document.addEventListener('DOMContentLoaded', function() {
    const showMoreBtn = document.getElementById('show-more-testimonials');

    if (showMoreBtn) {
        showMoreBtn.addEventListener('click', function() {
            const hiddenTestimonials = document.querySelectorAll('.hidden-testimonial');
            const isShowing = hiddenTestimonials[0].classList.contains('show');

            hiddenTestimonials.forEach(testimonial => {
                if (isShowing) {
                    testimonial.classList.remove('show');
                } else {
                    testimonial.classList.add('show');
                }
            });

            // Update button text
            this.textContent = isShowing ? 'Show More Reviews' : 'Show Fewer Reviews';

            // Scroll to testimonials section if closing
            if (isShowing) {
                document.getElementById('testimonials').scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    }
});
