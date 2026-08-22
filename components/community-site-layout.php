<?php
/**
 * Community site-layout section — the whole property at a glance.
 *
 * Extracted from palmera.php so the aerial site plan can appear on that page and
 * on every unit page in the community from one source.
 *
 * Usage:
 *   $siteLayoutProperty = 'gadsden-community';
 *   include 'components/community-site-layout.php';
 *
 * Optional overrides: $siteLayoutHeading, $siteLayoutBody, $siteLayoutImage
 * (base path without extension), $siteLayoutAlt, $siteLayoutFeatures.
 *
 * Inline styles, no CSS dependency — that is what lets it drop onto the
 * Bootstrap unit pages and onto palmera.php's standalone design unchanged.
 */

require_once __DIR__ . '/../lib/rental-model.php';
require_once __DIR__ . '/../lib/assets.php';   // rootRel()

$slProperty = rentalProperty($siteLayoutProperty ?? 'gadsden-community');

if ($slProperty !== null):
    $slE    = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $slBase = rootRel($siteLayoutImage ?? 'assets/images/palmera/site-layout');

    // Unit labels come from the catalog, so a renamed or added unit updates the
    // caption instead of leaving "1810, 1812, 1816 & 1818" frozen in the markup.
    $slLabels = array_map('unitShortLabel', $slProperty['units']);
    $slList   = joinWithAnd($slLabels, '&amp;');

    $slGarage      = array_values(array_filter($slProperty['units'], fn($u) => !empty($u['garage'])));
    $slGarageNames = joinWithAnd(array_map('unitShortLabel', $slGarage));

    $slFeatures = $siteLayoutFeatures ?? [
        ['Gated entrance',   'Private, controlled access'],
        [count($slProperty['units']) . ' private homes', joinWithAnd($slLabels)],
        ['Rear parking',     'Up to three cars per unit'],
        ['Gazebo & pergola', 'Shaded seating and dining'],
        ['Fire pit & grills','Two grills, seated fire pit'],
        ['Lawn games',       'Volleyball and cornhole'],
    ];
    // Stated here too, because this grid is the part a reader skims.
    if ($slGarage && count($slGarage) < count($slProperty['units'])) {
        $slFeatures[] = ['Garage parking', $slGarageNames . ' only'];
    }
?>
<section id="layout" style="background:#0B8266;padding:clamp(60px,9vw,118px) clamp(18px,4vw,40px);">
  <div style="max-width:1100px;margin:0 auto;text-align:center;">
    <span style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#F2A578;font-weight:700;">Site Layout</span>
    <h2 style="font-family:'Cormorant Garamond',serif;font-size:clamp(34px,5vw,58px);line-height:1.04;font-weight:600;color:#F4F1E8;margin:13px auto 0;max-width:18ch;letter-spacing:-.5px;"><?= $slE($siteLayoutHeading ?? 'The whole property, at a glance.') ?></h2>
    <p style="color:rgba(236,243,239,.78);font-size:16px;line-height:1.6;max-width:52ch;margin:18px auto 0;"><?= $slE($siteLayoutBody ?? 'Four private homes behind one gate, arranged around a shared garden with the gazebo, fire pit, and grills at its centre.') ?></p>

    <figure style="margin:clamp(34px,5vw,52px) 0 0;">
      <div onclick="window.openLightbox ? openLightbox('<?= $slE($slBase) ?>.jpg','image') : window.open('<?= $slE($slBase) ?>.jpg','_blank','noopener')"
           style="position:relative;max-width:900px;margin:0 auto;border-radius:18px;overflow:hidden;border:1px solid rgba(244,241,232,.14);cursor:zoom-in;box-shadow:0 30px 70px rgba(0,0,0,.35);">
        <picture>
          <source type="image/webp"
                  srcset="<?= $slE($slBase) ?>-720.webp 720w,
                          <?= $slE($slBase) ?>.webp 1310w"
                  sizes="(max-width: 940px) 92vw, 900px">
          <img src="<?= $slE($slBase) ?>.jpg"
               srcset="<?= $slE($slBase) ?>-720.jpg 720w,
                       <?= $slE($slBase) ?>.jpg 1310w"
               sizes="(max-width: 940px) 92vw, 900px"
               width="1310" height="1200"
               loading="lazy" decoding="async"
               alt="<?= $slE($siteLayoutAlt ?? 'Aerial site plan of Downtown Palmera: four three-bedroom homes numbered 1818, 1816, 1812 and 1810 facing a central paved drive, behind a gated entrance, with a shared rear garden containing a gazebo, pergola, grills, fire pit and volleyball net, framed by palm trees.') ?>"
               style="display:block;width:100%;height:auto;transition:transform .55s ease;"
               onmouseover="this.style.transform='scale(1.03)'"
               onmouseout="this.style.transform='scale(1)'">
        </picture>
      </div>
      <figcaption style="color:rgba(236,243,239,.62);font-size:13px;margin-top:14px;">
        Tap to enlarge &middot; Units <?= $slList ?>
      </figcaption>
    </figure>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-top:clamp(30px,4vw,44px);text-align:left;">
      <?php foreach ($slFeatures as [$slTitle, $slDetail]): ?>
        <div style="background:rgba(244,241,232,.08);border:1px solid rgba(244,241,232,.22);border-radius:14px;padding:15px 17px;">
          <div style="color:#F4F1E8;font-size:15px;font-weight:600;line-height:1.3;"><?= $slE($slTitle) ?></div>
          <div style="color:rgba(236,243,239,.7);font-size:13px;margin-top:5px;line-height:1.45;"><?= $slE($slDetail) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
