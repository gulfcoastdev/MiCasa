<?php
// The move-in-ready section — what makes a unit livable on the first night.
//
// "Furnished" is table stakes and every competitor claims it. What actually
// differentiates these units is that they are STOCKED: the kitchen has plates
// and pans, the beds are made, and there is a starter pack of toiletries. That
// is the whole claim, and it is deliberately made in five lines rather than
// forty — an exhaustive inventory reads as defensive, dates instantly, and turns
// every teaspoon into a promise a tenant can arrive and disprove. Anyone who
// needs the full picture is invited to ask.
//
// Every value comes from moveInReadySpec() in lib/rental-model.php — the same
// source the /api/v1/move-in-ready endpoint and llms.txt read, so the promise is
// worded identically on the page, in the API, and to an AI assistant.
//
// Usage, from any page that has already required lib/rental-model.php:
//
//     $moveInReadyBg = 'section--white';   // optional, alternates against the section above
//     include __DIR__ . '/components/move-in-ready.php';

require_once __DIR__ . '/../lib/rental-model.php';

$mir = moveInReadySpec();

// Nothing authored means nothing to promise. Rendering an empty shell here would
// advertise a benefit with no content behind it.
if (empty($mir['highlights'])) return;

$mirBg      = $moveInReadyBg ?? 'section--sand';
$mirHeading = $moveInReadyHeading ?? $mir['headline'];
$mirNote    = $moveInReadyNote ?? '';   // optional trusted HTML paragraph under the summary
$mirE       = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$mirAll     = rentalCatalog()['universalAmenities'];
?>
<section id="move-in-ready" class="section <?= $mirE($mirBg) ?>">
    <div class="container">
        <div class="row g-5 align-items-start">
            <div class="col-lg-6 d-flex flex-column gap-3">
                <span class="eyebrow">Stocked &amp; ready from day one</span>
                <h2 class="section-title"><?= $mirE($mirHeading) ?></h2>
                <p class="text-muted mb-0"><?= $mirE($mir['summary']) ?></p>
                <?php if ($mirNote): ?><p class="text-muted mb-0"><?= $mirNote ?></p><?php endif; ?>
            </div>
            <div class="col-lg-6 d-flex flex-column gap-3">
                <div class="panel">
                    <ul class="check-list">
                        <?php foreach ($mir['highlights'] as $highlight): ?>
                            <li><?= $mirE($highlight) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if (!empty($mir['detailsNote'])): ?>
                        <p class="small text-muted mt-3 mb-2"><?= $mirE($mir['detailsNote']) ?></p>
                    <?php endif; ?>
                </div>
                <?php if ($mirAll): ?>
                    <div class="panel">
                        <div class="panel__label">All properties include</div>
                        <div class="row row-cols-2 g-2 fw-semibold">
                            <?php foreach ($mirAll as $amenity): ?>
                                <span class="col"><?= $mirE($amenity) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php
// Scoped to this include so a page rendering the section twice — or rendering
// another component afterwards — does not inherit these settings.
unset($moveInReadyBg, $moveInReadyHeading, $moveInReadyNote, $mir, $mirBg, $mirHeading, $mirNote, $mirE, $mirAll);
