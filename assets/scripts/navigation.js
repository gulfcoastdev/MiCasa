// Navigation Handler for Bootstrap navbar
document.addEventListener('DOMContentLoaded', function() {
    // Expose the navbar height as a CSS variable so the sticky search bar can
    // pin itself directly beneath the navbar on every breakpoint.
    function setNavbarHeightVar() {
        const navbar = document.querySelector('.navbar');
        if (navbar) {
            document.documentElement.style.setProperty('--navbar-height', navbar.offsetHeight + 'px');
        }
    }
    setNavbarHeightVar();
    window.addEventListener('resize', setNavbarHeightVar);

    // Smooth scroll for navigation links with hash
    const navLinks = document.querySelectorAll('.nav-link[href*="#"]');

    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const href = this.getAttribute('href');

            // Skip if it's just "#" (dropdown toggle) or empty
            if (!href || href === '#' || href === '') {
                return;
            }

            // Extract the hash part
            const hashIndex = href.indexOf('#');
            if (hashIndex === -1) return;

            const hash = href.substring(hashIndex);
            if (!hash || hash === '#') return;

            // If it's a same-page hash link
            if (href.startsWith('#') || href.includes(window.location.pathname + '#')) {
                e.preventDefault();

                try {
                    const targetSection = document.querySelector(hash);
                    if (targetSection) {
                        const navbar = document.querySelector('.navbar');
                        const navbarHeight = navbar ? navbar.offsetHeight : 0;
                        const targetPosition = targetSection.offsetTop - navbarHeight;

                        window.scrollTo({
                            top: targetPosition,
                            behavior: 'smooth'
                        });

                        // Close mobile menu if open
                        const navbarCollapse = document.querySelector('.navbar-collapse');
                        if (navbarCollapse && navbarCollapse.classList.contains('show')) {
                            const bsCollapse = bootstrap.Collapse.getInstance(navbarCollapse);
                            if (bsCollapse) bsCollapse.hide();
                        }
                    }
                } catch (err) {
                    // Invalid selector, let browser handle normally
                    console.log('Navigation: letting browser handle link');
                }
            }
        });
    });

    // Close mobile menu when clicking outside
    document.addEventListener('click', function(event) {
        const navbar = document.querySelector('.navbar');
        const navbarCollapse = document.querySelector('.navbar-collapse');

        if (navbarCollapse && navbarCollapse.classList.contains('show')) {
            if (!event.target.closest('.navbar')) {
                const bsCollapse = bootstrap.Collapse.getInstance(navbarCollapse);
                if (bsCollapse) bsCollapse.hide();
            }
        }
    });
});
