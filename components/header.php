<?php
require_once __DIR__ . '/../lib/seo-route.php';   // navPropertyLinks()
require_once __DIR__ . '/phone-link.php';

$current_page = basename($_SERVER['PHP_SELF']);
$active = static fn(string $page): string => $current_page === $page ? ' active' : '';
?>
<nav class="navbar navbar-expand-lg sticky-top site-nav">
    <div class="container">
        <a class="navbar-brand site-brand" href="/index.php">
            <span class="site-brand__mark">M</span>
            <span class="site-brand__text">
                <span class="logo-text">Mi Casa Rentals</span>
                <span class="site-brand__tag">Furnished · Pensacola, FL</span>
            </span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Properties</a>
                    <ul class="dropdown-menu">
                        <?php foreach (navPropertyLinks() as $label => $href): ?>
                            <li><a class="dropdown-item" href="<?= htmlspecialchars($href) ?>"><?= htmlspecialchars($label) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <li class="nav-item"><a class="nav-link<?= $active('corporate-housing.php') ?>" href="/corporate-housing.php">Corporate</a></li>
                <li class="nav-item"><a class="nav-link<?= $active('about.php') ?>" href="/about.php">About</a></li>
                <?php // In the main nav, not just the footer: the API was invisible to
                      // people and crawlers alike because nothing above the fold ever
                      // mentioned it. ?>
                <li class="nav-item"><a class="nav-link<?= $active('api.php') ?>" href="/api.php">API</a></li>
                <li class="nav-item"><?php include_phone_link(['class' => 'nav-link nav-phone', 'icon' => false]); ?></li>
                <li class="nav-item"><a class="btn btn-accent nav-cta" href="#contact">Contact</a></li>
            </ul>
        </div>
    </div>
</nav>
