<?php
require_once __DIR__ . '/../lib/seo-route.php';   // propertyHref()
// Detect current page
$current_page = basename($_SERVER['PHP_SELF']);
$is_home = ($current_page === 'index.php');

// Set base URL for navigation
$nav_base = $is_home ? '' : '/index.php';   // root-relative: unit pages sit a directory deep

// Include contact link components
require_once __DIR__ . '/phone-link.php';
require_once __DIR__ . '/email-link.php';
?>

<!-- Bootstrap Navbar -->
<nav class="navbar navbar-expand-lg navbar-light sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="/index.php">
            <span style="width:36px;height:36px;border-radius:10px;background:#0B8266;display:inline-flex;align-items:center;justify-content:center;flex:none;">
                <span style="font-family:'Cormorant Garamond',Georgia,serif;font-size:22px;font-weight:700;color:#F4F1E8;line-height:1;">M</span>
            </span>
            <span class="logo-text">Mi Casa Rentals</span>
        </a>

        <div class="d-none d-lg-flex header-contact">
            <?php include_phone_link(['class' => 'text-decoration-none']); ?>
            <?php include_email_link(['class' => 'text-decoration-none']); ?>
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
                        <li><a class="dropdown-item" href="<?= propertyHref('pensacola-rebecca-street-one-bedroom') ?>">1 Bedroom - Near UWF & Navy Federal</a></li>
                        <li><a class="dropdown-item" href="<?= propertyHref('pensacola-west-florida-hospital-two-bedroom') ?>">2 Bedroom - West Florida Hospital Area</a></li>
                        <li><a class="dropdown-item" href="<?= propertyHref('pensacola-downtown-gated-three-bedroom') ?>">Gated 3 Bedroom - Downtown & NAS</a></li>
                        <li><a class="dropdown-item" href="<?= propertyHref('pensacola-downtown-three-bedroom') ?>">3 Bedroom - Downtown & NAS</a></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?php echo $current_page === 'corporate-housing.php' ? ' active' : ''; ?>" href="/corporate-housing.php">Corporate</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?php echo $current_page === 'about.php' ? ' active' : ''; ?>" href="/about.php">About</a>
                </li>
                <?php // In the main nav, not just the footer: the API was invisible to
                      // people and crawlers alike because nothing above the fold ever
                      // mentioned it. ?>
                <li class="nav-item">
                    <a class="nav-link<?php echo $current_page === 'api.php' ? ' active' : ''; ?>" href="/api.php">API</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $nav_base; ?>#contact">Contact</a>
                </li>
            </ul>
            <div class="d-lg-none mt-3 border-top pt-3">
                <?php include_phone_link(['class' => 'd-block mb-2 text-decoration-none']); ?>
                <?php include_email_link(['class' => 'd-block text-decoration-none']); ?>
            </div>
        </div>
    </div>
</nav>
