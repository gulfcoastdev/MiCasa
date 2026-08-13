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
//     $moveInReadyBg = 'bg-light';   // optional, alternates against the section above
//     include __DIR__ . '/components/move-in-ready.php';

require_once __DIR__ . '/../lib/rental-model.php';

$mir = moveInReadySpec();

// Nothing authored means nothing to promise. Rendering an empty shell here would
// advertise a benefit with no content behind it.
if (empty($mir['highlights'])) return;

$mirBg      = $moveInReadyBg ?? '';
$mirHeading = $moveInReadyHeading ?? $mir['headline'];
$mirE       = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<section id="move-in-ready" class="py-5 <?= $mirE($mirBg) ?>">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9 text-center">
                <h2 class="mb-3"><?= $mirE($mirHeading) ?></h2>
                <p class="lead text-muted mb-5"><?= $mirE($mir['summary']) ?></p>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-9">
                <ul class="list-unstyled row row-cols-1 row-cols-md-2 g-3 mb-0">
                    <?php foreach ($mir['highlights'] as $highlight): ?>
                        <li class="col d-flex gap-2">
                            <span aria-hidden="true" style="color:var(--primary-color);">&check;</span>
                            <span><?= $mirE($highlight) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if (!empty($mir['detailsNote'])): ?>
                    <p class="text-center text-muted small mt-4 mb-0"><?= $mirE($mir['detailsNote']) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php
// Scoped to this include so a page rendering the section twice — or rendering
// another component afterwards — does not inherit these settings.
unset($moveInReadyBg, $moveInReadyHeading, $mir, $mirBg, $mirHeading, $mirE);
