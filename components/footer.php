<footer class="py-4">
    <div class="container">
        <?php
        // Server-rendered from the view model. This was filled in by
        // main-page.js off window.propertyData, which meant the links appeared
        // on the home page and nowhere else — every other page carried an empty
        // container. They are on every page now, and cost no JavaScript.
        require_once __DIR__ . '/../lib/rental-model.php';
        $footerSocial = rentalCatalog()['contact']['socialMedia'] ?? [];
        $footer_e = static fn($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        ?>
        <?php if (array_filter($footerSocial)): ?>
            <div id="social-media-container" class="d-flex justify-content-center gap-3 mb-3">
                <?php if (!empty($footerSocial['facebook'])): ?>
                    <a href="<?= $footer_e($footerSocial['facebook']) ?>" target="_blank" rel="noopener"
                       class="social-link" aria-label="Mi Casa Rentals on Facebook">&#128218;</a>
                <?php endif; ?>
                <?php if (!empty($footerSocial['instagram'])): ?>
                    <a href="<?= $footer_e($footerSocial['instagram']) ?>" target="_blank" rel="noopener"
                       class="social-link" aria-label="Mi Casa Rentals on Instagram">&#128247;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <nav class="footer-links d-flex flex-wrap justify-content-center gap-3 mb-3">
            <a href="/monthly-rentals-pensacola.php">Monthly Rentals Pensacola</a>
            <a href="/index.php#properties">All Properties</a>
            <a href="/corporate-housing.php">Corporate Housing</a>
            <a href="/api.php">API / Developer Access</a>
            <a href="/about.php">About</a>
            <a href="/about.php#network">Gulf Coast Dev Network</a>
            <a href="/index.php#contact">Contact</a>
        </nav>

        <p class="text-center mb-0 opacity-75">&copy; <?php echo date('Y'); ?> Mi Casa Rentals - Pensacola, Florida. All rights reserved.</p>
        <p class="text-center small mb-0 opacity-75">Part of the <a href="/about.php#network">Gulf Coast Dev network</a>.</p>
    </div>
</footer>
