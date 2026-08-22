<?php
/**
 * Community floor-plan section — the unit mix at one property.
 *
 * Extracted from palmera.php so the same section can appear on that page AND on
 * every unit page belonging to the property, without the two copies drifting.
 *
 * Usage (all optional except the property):
 *   $floorPlanProperty = 'gadsden-community';
 *   $floorPlanImage    = 'assets/images/palmera/floorplan.jpeg';
 *   include 'components/community-floor-plan.php';
 *
 * The numbers are READ FROM THE CATALOG, not typed in. The original section had
 * "4", "3 / 2" and "~1,600" hard-coded in the markup; that is exactly the sort of
 * figure that silently stops being true when a unit is added.
 *
 * Styling is inline, matching palmera.php's standalone design. That is what makes
 * the component portable: it carries no CSS dependency, so it renders identically
 * on the Bootstrap unit pages without importing palmera.css.
 */

require_once __DIR__ . '/../lib/rental-model.php';
require_once __DIR__ . '/../lib/assets.php';   // rootRel()

$fpProperty = rentalProperty($floorPlanProperty ?? 'gadsden-community');

if ($fpProperty !== null):
    $fpUnits  = $fpProperty['units'];
    $fpCount  = count($fpUnits);
    $fpImage  = rootRel($floorPlanImage ?? 'assets/images/palmera/floorplan.jpeg');
    $fpE      = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

    // Bed/bath shown as a single figure only when every unit agrees; otherwise a
    // range, so a mixed community cannot be described as if it were uniform.
    $fpRange = function (array $values): string {
        $values = array_values(array_unique(array_filter($values, fn($v) => $v !== null)));
        if ($values === []) return '—';
        sort($values);
        $fmt = fn($v) => rtrim(rtrim(number_format((float) $v, 1), '0'), '.');
        return count($values) === 1 ? $fmt($values[0]) : $fmt($values[0]) . '–' . $fmt(end($values));
    };

    $fpBeds  = $fpRange(array_column($fpUnits, 'bedrooms'));
    $fpBaths = $fpRange(array_column($fpUnits, 'bathrooms'));
    $fpSqFt  = $fpProperty['squareFootage'] ?? null;

    // Garage is per unit. Naming the units that have one is the whole point:
    // "garage parking available" reads as a promise to every tenant.
    $fpGarage  = array_values(array_filter($fpUnits, fn($u) => !empty($u['garage'])));
    $fpWithout = array_values(array_filter($fpUnits, fn($u) => empty($u['garage'])));
    $fpNames   = joinWithAnd(array_map('unitShortLabel', $fpGarage));
    $fpNoNames = joinWithAnd(array_map('unitShortLabel', $fpWithout));

    $fpStats = [
        [(string) $fpCount, $fpCount === 1 ? 'Unit total' : 'Units total'],
        ["$fpBeds / $fpBaths", 'Beds / baths each'],
    ];
    if ($fpSqFt) $fpStats[] = ['~' . number_format((int) $fpSqFt), 'Sq ft per unit'];
    if ($fpGarage) $fpStats[] = [count($fpGarage) . ' of ' . $fpCount, 'With a garage'];
?>
<section id="floorplan" style="background:#84D2D8;padding:clamp(60px,9vw,118px) clamp(18px,4vw,40px);">
  <div style="max-width:1200px;margin:0 auto;display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:clamp(28px,4vw,56px);align-items:center;">
    <div>
      <span style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#E07A52;font-weight:700;">Floor Plan</span>
      <h2 style="font-family:'Cormorant Garamond',serif;font-size:clamp(32px,4.6vw,54px);line-height:1.05;font-weight:600;color:#1E2A2A;margin:13px 0 0;max-width:16ch;letter-spacing:-.5px;"><?= $fpE($floorPlanHeading ?? 'Four homes around the garden.') ?></h2>
      <p style="font-size:16px;line-height:1.65;color:#56605E;margin:20px 0 0;max-width:42ch;"><?= $fpE($floorPlanBody ?? 'Each of the four units offers three bedrooms and two baths with an open living and dining area, all opening onto the shared private backyard.') ?></p>

      <div style="display:flex;flex-wrap:wrap;gap:26px;margin-top:28px;">
        <?php foreach ($fpStats as [$figure, $label]): ?>
          <div>
            <div style="font-family:'Cormorant Garamond',serif;font-size:34px;font-weight:600;color:#0B8266;line-height:1;font-variant-numeric:lining-nums;"><?= $fpE($figure) ?></div>
            <div style="font-size:13.5px;color:#66706E;margin-top:5px;"><?= $fpE($label) ?></div>
          </div>
        <?php endforeach; ?>
      </div>

      <?php // Named, not summarised: "garage parking available" reads as a
            // promise to every tenant, and one of these homes does not have one.
            if ($fpGarage && $fpWithout): ?>
        <p style="font-size:14px;line-height:1.6;color:#33403F;margin:22px 0 0;max-width:42ch;background:rgba(244,241,232,.55);border:1px solid rgba(11,130,102,.18);border-radius:12px;padding:12px 14px;">
          <strong style="font-weight:700;">Garage parking</strong> is included with <?= $fpE($fpNames) ?> only&nbsp;&mdash; <?= $fpE($fpNoNames) ?> <?= count($fpWithout) === 1 ? 'uses' : 'use' ?> the shared rear parking.
        </p>
      <?php endif; ?>
    </div>

    <?php // Falls back to a new tab where no lightbox exists, so the component
          // does not depend on the host page defining openLightbox(). ?>
    <div onclick="window.openLightbox ? openLightbox('<?= $fpE($fpImage) ?>','image') : window.open('<?= $fpE($fpImage) ?>','_blank','noopener')"
         style="position:relative;aspect-ratio:4/3;border-radius:18px;overflow:hidden;border:1px solid #D7CDB7;cursor:zoom-in;box-shadow:0 20px 50px rgba(11,130,102,.12);">
      <img src="<?= $fpE($fpImage) ?>"
           alt="<?= $fpE($floorPlanAlt ?? 'Floor plan of a three-bedroom, two-bath home at ' . $fpProperty['name'] . ', showing the open living and dining area opening onto the shared backyard.') ?>"
           loading="lazy" decoding="async"
           style="display:block;width:100%;height:100%;object-fit:cover;transition:transform .55s ease;"
           onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'">
    </div>
  </div>
</section>
<?php endif; ?>
