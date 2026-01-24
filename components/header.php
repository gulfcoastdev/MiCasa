<?php
// Detect current page
$current_page = basename($_SERVER['PHP_SELF']);
$is_home = ($current_page === 'index.php');

// Set base URL for navigation
$nav_base = $is_home ? '' : 'index.php';
?>

<!-- Bootstrap Navbar -->
<nav class="navbar navbar-expand-lg navbar-light sticky-top">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <img id="site-logo" src="" alt="Mi Casa Rentals" class="d-none" style="max-height: 40px;">
            <span class="logo-text">Mi Casa Rentals</span>
        </a>

        <div class="d-none d-lg-flex header-contact">
            <a href="tel:+1-850-912-9225" class="text-decoration-none">
                <span>📞</span> (850) 912-9225
            </a>
            <a href="mailto:rentalspcola@gmail.com" class="text-decoration-none">
                <span>✉️</span> rentalspcola@gmail.com
            </a>
        </div>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $nav_base; ?>#hero">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $nav_base; ?>#properties">All Properties</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Properties
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="listing.php?slug=pensacola-rebecca-street-one-bedroom">1 Bedroom - Near UWF & Navy Federal</a></li>
                        <li><a class="dropdown-item" href="listing.php?slug=pensacola-west-florida-hospital-two-bedroom">2 Bedroom - West Florida Hospital Area</a></li>
                        <li><a class="dropdown-item" href="listing.php?slug=pensacola-downtown-gated-three-bedroom">Gated 3 Bedroom - Downtown & NAS</a></li>
                        <li><a class="dropdown-item" href="listing.php?slug=pensacola-downtown-three-bedroom">3 Bedroom - Downtown & NAS</a></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $nav_base; ?>#contact">Contact</a>
                </li>
            </ul>
            <div class="d-lg-none mt-3 border-top pt-3">
                <a href="tel:+1-850-912-9225" class="d-block mb-2 text-decoration-none">
                    📞 (850) 912-9225
                </a>
                <a href="mailto:rentalspcola@gmail.com" class="d-block text-decoration-none">
                    ✉️ rentalspcola@gmail.com
                </a>
            </div>
        </div>
    </div>
</nav>
