<?php
// Server-rendered from the view model, so the links are on every page and cost
// no JavaScript.
require_once __DIR__ . '/../lib/rental-model.php';
require_once __DIR__ . '/../lib/seo-route.php';   // navPropertyLinks()
require_once __DIR__ . '/phone-link.php';
require_once __DIR__ . '/email-link.php';
$footerSocial = rentalCatalog()['contact']['socialMedia'] ?? [];
$footer_e = static fn($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
?>
<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-sm-6 col-lg-3">
                <div class="site-footer__brand">Mi Casa Rentals</div>
                <p>Furnished monthly and corporate rentals in Pensacola, Florida.</p>
                <div class="d-flex gap-2">
                    <?php if (!empty($footerSocial['facebook'])): ?>
                        <a class="site-footer__pill" href="<?= $footer_e($footerSocial['facebook']) ?>" target="_blank" rel="noopener">Facebook</a>
                    <?php endif; ?>
                    <?php if (!empty($footerSocial['instagram'])): ?>
                        <a class="site-footer__pill" href="<?= $footer_e($footerSocial['instagram']) ?>" target="_blank" rel="noopener">Instagram</a>
                    <?php endif; ?>
                </div>
            </div>
            <nav class="col-sm-6 col-lg-3 footer-links" aria-label="Explore">
                <div class="site-footer__head">Explore</div>
                <a href="/monthly-rentals-pensacola.php">Monthly Rentals Pensacola</a>
                <a href="/#properties">All Properties</a>
                <a href="/corporate-housing.php">Corporate Housing</a>
                <a href="/travel-nurse-housing-pensacola">Travel Nurse Housing</a>
                <a href="/military-housing-nas-pensacola">Near NAS Pensacola</a>
                <a href="/furnished-rentals-near-uwf">Near UWF</a>
                <a href="/api.php">API / Developer Access</a>
                <a href="/about.php">About</a>
            </nav>
            <nav class="col-sm-6 col-lg-3 footer-links" aria-label="Properties">
                <div class="site-footer__head">Properties</div>
                <?php foreach (navPropertyLinks() as $label => $href): ?>
                    <a href="<?= $footer_e($href) ?>"><?= $footer_e($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="col-sm-6 col-lg-3 footer-links">
                <div class="site-footer__head">Contact</div>
                <?php include_phone_link(['icon' => false]); ?>
                <?php include_email_link(['icon' => false]); ?>
                <span>Pensacola, Florida</span>
            </div>
        </div>
        <div class="site-footer__legal">
            <span>&copy; <?= date('Y') ?> Mi Casa Rentals - Pensacola, Florida. All rights reserved.</span>
            <span>Part of the <a href="/about.php#network">Gulf Coast Dev network</a> · Equal Housing Opportunity</span>
        </div>
    </div>
</footer>

<?php if (empty($hideCtaBar)): ?>
<div class="cta-bar" role="region" aria-label="Browse availability">
    <span class="cta-bar__text">See our current prices and availability first. It saves everyone time.</span>
    <a class="btn btn-accent btn-sm" href="/#properties">Browse availability</a>
    <?php include_phone_link(['class' => 'cta-bar__link', 'icon' => false, 'text' => 'Questions? Call (850) 912-9225']); ?>
</div>
<?php endif; ?>
