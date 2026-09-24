<?php
/**
 * Tenant requirements — the single source of truth for the screening rules we
 * publish. Both renderings (Bootstrap pages and palmera.php's bespoke design)
 * read this list, so the copy is edited in exactly one place.
 *
 * Usage: <?php include_tenant_requirements(); ?>                // Bootstrap
 *        <?php include_tenant_requirements(['style' => 'palmera']); ?>
 */

function tenant_requirements(): array {
    return [
        'No prior evictions',
        'No unpaid landlord or utility collections',
        'No significant recent collections, charge-offs, or past-due accounts',
        'Stable, verifiable household income',
        'Credit score of 640+ preferred',
        'Serious financial issues involving any applicant may disqualify the group',
        'Criminal history reviewed based on severity, recency, and relevance',
        'No smoking or vaping on the premises',
        'Pets allowed upon approval',
    ];
}

function tenant_requirements_intro(): string {
    require_once __DIR__ . '/../lib/rental-model.php';
    return screeningStatement() . ' All adult occupants must complete screening and sign the lease. '
         . 'Applications are evaluated consistently based on the entire household.';
}

function tenant_requirements_note(): string {
    return 'We evaluate each application individually. If you have questions about qualifications, please contact us.';
}

function include_tenant_requirements(array $options = []): void {
    $items = tenant_requirements();
    $e = static fn($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

    if (($options['style'] ?? 'bootstrap') === 'palmera') {
        $row  = 'display:flex;align-items:flex-start;gap:13px;padding:14px 0;border-top:1px solid #E8EBE4;';
        $last = count($items) - 1;
        ?>
        <section id="requirements" style="background:#84D2D8;padding:clamp(60px,9vw,118px) clamp(18px,4vw,40px);">
          <div style="max-width:1080px;margin:0 auto;">
            <div style="background:#FFFFFF;border:1px solid #E4E7E0;border-radius:24px;padding:clamp(28px,4vw,52px);box-shadow:0 20px 50px rgba(11,130,102,.08);">
              <div style="max-width:52ch;margin-bottom:clamp(26px,4vw,38px);">
                <span style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#E07A52;font-weight:700;">Tenant Requirements</span>
                <h2 style="font-family:'Cormorant Garamond',serif;font-size:clamp(30px,4.4vw,50px);line-height:1.06;font-weight:600;color:#1E2A2A;margin:13px 0 0;letter-spacing:-.5px;">A safe, comfortable community for everyone.</h2>
                <p style="font-size:15.5px;line-height:1.65;color:#56605E;margin:16px 0 0;"><?= $e(tenant_requirements_intro()) ?></p>
              </div>
              <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px 32px;">
                <?php foreach ($items as $i => $item): ?>
                <div style="<?= $row ?><?= $i === $last ? 'border-bottom:1px solid #E8EBE4;' : '' ?>"><span style="width:7px;height:7px;background:#0B8266;transform:rotate(45deg);margin-top:7px;flex:none;"></span><span style="font-size:15.5px;color:#33403F;font-weight:600;line-height:1.4;"><?= $e($item) ?></span></div>
                <?php endforeach; ?>
              </div>
              <p style="font-size:13.5px;line-height:1.6;color:#7E8B89;margin:24px 0 0;">Decisions are made on a case-by-case basis. Meeting these guidelines helps us respond to your inquiry faster.</p>
            </div>
          </div>
        </section>
        <?php
        return;
    }
    ?>
    <section id="requirements" class="section section--sand">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-5">
                    <span class="eyebrow">Every lease, any length</span>
                    <h2 class="section-title mb-3">Tenant Requirements</h2>
                    <p class="text-muted"><?= $e(tenant_requirements_intro()) ?></p>
                    <p class="small text-muted mb-0"><?= $e(tenant_requirements_note()) ?></p>
                </div>
                <div class="col-lg-7">
                    <ul class="requirements-list panel mb-0">
                        <?php foreach ($items as $item): ?>
                        <li><?= $e($item) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </section>
    <?php
}
