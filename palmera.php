<?php
require_once __DIR__ . '/lib/jsonld.php';
require_once __DIR__ . '/lib/assets.php';

$pmTitle = 'Mi Casa Palmera · Private 3BR Community · Downtown Pensacola, FL';
$pmDescription = 'Modern private 4-home community in downtown Pensacola. Four furnished 3-bed, 2-bath homes with a resort-style shared backyard. Built 2022–2023. Minutes from Pensacola Beach.';
$pmUrl = 'https://www.micasa.rentals/palmera.php';
$pmProperty = getPropertyBySlugPHP('gadsden-community');
$pmImage = absUrl($pmProperty['image'] ?? 'assets/slider/image8.jpeg');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($pmTitle); ?></title>
<meta name="description" content="<?php echo htmlspecialchars($pmDescription); ?>">
<link rel="canonical" href="<?php echo $pmUrl; ?>">
<?php include __DIR__ . '/components/favicon.php'; ?>
<?php include __DIR__ . '/components/api-discovery.php'; ?>

<!-- Open Graph / Twitter (link previews in AI chats & social) -->
<meta property="og:type" content="website">
<meta property="og:site_name" content="Mi Casa Rentals">
<meta property="og:title" content="<?php echo htmlspecialchars($pmTitle); ?>">
<meta property="og:description" content="<?php echo htmlspecialchars($pmDescription); ?>">
<meta property="og:url" content="<?php echo $pmUrl; ?>">
<meta property="og:image" content="<?php echo htmlspecialchars($pmImage); ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?php echo htmlspecialchars($pmTitle); ?>">
<meta name="twitter:description" content="<?php echo htmlspecialchars($pmDescription); ?>">
<meta name="twitter:image" content="<?php echo htmlspecialchars($pmImage); ?>">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Hanken+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?php echo assetv('assets/styles/palmera.css'); ?>">

<!-- Structured data: premium property + guest reviews (server-rendered) -->
<?php
renderJsonLd(['@context' => 'https://schema.org', '@graph' => [jsonLdOrganization()]]);
if ($pmProperty) {
    renderJsonLd(jsonLdProperty($pmProperty, 'palmera.php'));
    renderJsonLd(jsonLdBreadcrumb($pmProperty, 'palmera.php'));
    if ($faq = jsonLdPropertyFAQ($pmProperty)) renderJsonLd($faq);
}
?>

<?php include 'components/analytics.php'; ?>
</head>
<body>
<div style="overflow-x:hidden;">

<!-- ─── HEADER ─────────────────────────────────────────────────── -->
<header id="site-header">
  <div class="pm-header-inner">

    <a href="index.php" class="pm-brand">
      <div class="pm-logo-circle">MC</div>
      <div class="pm-logo-text">
        <span class="pm-logo-name">Mi Casa Palmera</span>
        <span class="pm-logo-sub">Downtown Pensacola</span>
      </div>
    </a>

    <nav class="pm-nav" id="pm-nav" aria-label="Site navigation">
      <a href="index.php#hero" class="pm-nav-link">Home</a>
      <a href="index.php#properties" class="pm-nav-link">All Properties</a>
      <div class="pm-dropdown" id="pm-dropdown">
        <button class="pm-nav-link pm-dropdown-toggle" aria-expanded="false" aria-haspopup="true">
          Properties <span class="pm-caret">&#8964;</span>
        </button>
        <ul class="pm-dropdown-menu" role="menu">
          <li><a href="listing.php?slug=pensacola-rebecca-street-one-bedroom" role="menuitem">1 Bedroom &ndash; Near UWF &amp; Navy Federal</a></li>
          <li><a href="listing.php?slug=pensacola-west-florida-hospital-two-bedroom" role="menuitem">2 Bedroom &ndash; West Florida Hospital Area</a></li>
          <li><a href="listing.php?slug=pensacola-downtown-gated-three-bedroom" role="menuitem">Gated 3 Bedroom &ndash; Downtown &amp; NAS</a></li>
          <li><a href="listing.php?slug=pensacola-downtown-three-bedroom" role="menuitem">3 Bedroom &ndash; Downtown &amp; NAS</a></li>
        </ul>
      </div>
      <a href="corporate-housing.php" class="pm-nav-link">Corporate</a>
      <a href="api.php" class="pm-nav-link">API</a>
      <a href="index.php#contact" class="pm-nav-link">Contact</a>
    </nav>

    <div class="pm-header-actions">
      <a href="tel:+18509129225" class="pm-phone">(850) 912-9225</a>
      <a href="#availability" class="btn-orange pm-cta">Check Availability</a>
      <button class="pm-hamburger" id="pm-hamburger" aria-label="Toggle menu" aria-expanded="false" aria-controls="pm-mobile-nav">
        <span></span><span></span><span></span>
      </button>
    </div>

  </div>

  <!-- Mobile nav panel -->
  <div class="pm-mobile-nav" id="pm-mobile-nav" aria-hidden="true">
    <a href="index.php#hero" class="pm-mobile-link">Home</a>
    <a href="index.php#properties" class="pm-mobile-link">All Properties</a>
    <span class="pm-mobile-section-label">Properties</span>
    <a href="listing.php?slug=pensacola-rebecca-street-one-bedroom" class="pm-mobile-sub">1 Bedroom &ndash; Near UWF &amp; Navy Federal</a>
    <a href="listing.php?slug=pensacola-west-florida-hospital-two-bedroom" class="pm-mobile-sub">2 Bedroom &ndash; West Florida Hospital Area</a>
    <a href="listing.php?slug=pensacola-downtown-gated-three-bedroom" class="pm-mobile-sub">Gated 3 Bedroom &ndash; Downtown &amp; NAS</a>
    <a href="listing.php?slug=pensacola-downtown-three-bedroom" class="pm-mobile-sub">3 Bedroom &ndash; Downtown &amp; NAS</a>
    <a href="index.php#contact" class="pm-mobile-link" style="border-top:1px solid #F0ECE2;">Contact</a>
    <div class="pm-mobile-contact">
      <a href="tel:+18509129225" class="pm-mobile-phone">(850) 912-9225</a>
      <a href="#availability" class="btn-orange" style="padding:12px 22px;font-size:14.5px;">Check availability</a>
    </div>
  </div>
</header>

<!-- ─── HERO ──────────────────────────────────────────────────── -->
<section id="top" style="position:relative;min-height:clamp(580px,93vh,880px);display:flex;align-items:flex-end;background:#0B8266 url('assets/images/palmera/ddf9e77d-57ea-45ff-bdac-2c9d552c3456.jpg') center 38%/cover no-repeat;overflow:hidden;">
  <div style="position:absolute;inset:0;background:linear-gradient(178deg,rgba(6,52,41,.28) 0%,rgba(6,52,41,.04) 26%,rgba(5,44,35,.58) 72%,rgba(5,42,33,.92) 100%),linear-gradient(90deg,rgba(5,44,35,.64) 0%,rgba(5,44,35,.22) 48%,rgba(5,44,35,0) 76%);"></div>
  <div style="position:relative;max-width:1200px;margin:0 auto;width:100%;padding:0 clamp(18px,4vw,40px) clamp(44px,6vw,78px);">
    <div style="display:inline-flex;align-items:center;gap:9px;background:rgba(244,241,232,.14);border:1px solid rgba(244,241,232,.28);backdrop-filter:blur(4px);padding:7px 14px;border-radius:999px;margin-bottom:22px;">
      <span style="width:7px;height:7px;border-radius:50%;background:#F2A578;display:inline-block;flex:none;"></span>
      <span style="font-size:12px;letter-spacing:1.6px;text-transform:uppercase;color:#EEF3F0;font-weight:600;">Built 2022–2023 · Private 4-Home Community</span>
    </div>
    <h1 style="font-family:'Cormorant Garamond',serif;color:#F7F4EC;font-size:clamp(42px,7vw,84px);line-height:1.0;font-weight:600;max-width:15ch;margin:0;letter-spacing:-.5px;">A furnished downtown retreat, minutes from the beach.</h1>
    <p style="color:rgba(242,239,229,.9);font-size:clamp(16px,1.7vw,20px);line-height:1.55;max-width:55ch;margin:22px 0 0;">Four spacious 3-bed, 2-bath fully furnished homes in a secure, resort-style setting — in the heart of downtown Pensacola, under 20 minutes from the sand.</p>
    <div style="display:flex;flex-wrap:wrap;gap:14px;margin-top:30px;">
      <a href="#availability" class="btn-orange" style="padding:16px 30px;font-size:16px;box-shadow:0 10px 28px rgba(224,122,82,.38);">Check availability</a>
      <a href="#amenities" style="background:rgba(244,241,232,.10);border:1px solid rgba(244,241,232,.4);color:#F4F1E8;padding:16px 28px;border-radius:999px;text-decoration:none;font-size:16px;font-weight:600;backdrop-filter:blur(4px);transition:background .2s;" onmouseover="this.style.background='rgba(244,241,232,.18)'" onmouseout="this.style.background='rgba(244,241,232,.10)'">Watch the backyard tour</a>
    </div>
    <div class="hero-stats" style="display:flex;flex-wrap:wrap;align-items:center;gap:clamp(16px,3vw,38px);margin-top:42px;padding-top:26px;border-top:1px solid rgba(244,241,232,.18);">
      <div><div style="font-family:'Cormorant Garamond',serif;font-size:30px;font-weight:600;color:#F4F1E8;line-height:1;">4</div><div style="font-size:13px;color:rgba(238,243,240,.72);margin-top:5px;">Furnished homes</div></div>
      <div class="stat-div" style="width:1px;height:34px;background:rgba(244,241,232,.2);"></div>
      <div><div style="font-family:'Cormorant Garamond',serif;font-size:30px;font-weight:600;color:#F4F1E8;line-height:1;">3BR · 2BA</div><div style="font-size:13px;color:rgba(238,243,240,.72);margin-top:5px;">Each spacious home</div></div>
      <div class="stat-div" style="width:1px;height:34px;background:rgba(244,241,232,.2);"></div>
      <div><div style="font-family:'Cormorant Garamond',serif;font-size:30px;font-weight:600;color:#F4F1E8;line-height:1;">Resort</div><div style="font-size:13px;color:rgba(238,243,240,.72);margin-top:5px;">Garden backyard</div></div>
      <div class="stat-div" style="width:1px;height:34px;background:rgba(244,241,232,.2);"></div>
      <div><div style="font-family:'Cormorant Garamond',serif;font-size:30px;font-weight:600;color:#F4F1E8;line-height:1;">~20 min</div><div style="font-size:13px;color:rgba(238,243,240,.72);margin-top:5px;">To Pensacola Beach</div></div>
    </div>
  </div>
</section>

<!-- ─── FEATURE BAR ───────────────────────────────────────────── -->
<section style="background:#0B8266;padding:22px clamp(18px,4vw,40px);">
  <div style="max-width:1200px;margin:0 auto;display:flex;flex-wrap:wrap;justify-content:center;gap:clamp(14px,3vw,46px);">
    <span style="color:#E6EFEC;font-size:14.5px;font-weight:600;display:flex;align-items:center;gap:9px;"><span style="width:6px;height:6px;border-radius:50%;background:#F2A578;flex:none;"></span>Lush garden backyard</span>
    <span style="color:#E6EFEC;font-size:14.5px;font-weight:600;display:flex;align-items:center;gap:9px;"><span style="width:6px;height:6px;border-radius:50%;background:#F2A578;flex:none;"></span>Grills, fire pit &amp; pergola</span>
    <span style="color:#E6EFEC;font-size:14.5px;font-weight:600;display:flex;align-items:center;gap:9px;"><span style="width:6px;height:6px;border-radius:50%;background:#F2A578;flex:none;"></span>Fenced &amp; private</span>
    <span style="color:#E6EFEC;font-size:14.5px;font-weight:600;display:flex;align-items:center;gap:9px;"><span style="width:6px;height:6px;border-radius:50%;background:#F2A578;flex:none;"></span>Minutes to Pensacola Beach</span>
  </div>
</section>

<!-- ─── GALLERY ───────────────────────────────────────────────── -->
<section id="gallery" style="background:#F4F1E8;padding:clamp(60px,9vw,118px) clamp(18px,4vw,40px);">
  <div style="max-width:1200px;margin:0 auto;">
    <div style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:18px;margin-bottom:clamp(32px,5vw,54px);">
      <div>
        <span style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#E07A52;font-weight:700;">The Gallery</span>
        <h2 style="font-family:'Cormorant Garamond',serif;font-size:clamp(34px,5vw,58px);line-height:1.04;font-weight:600;color:#1E2A2A;margin:13px 0 0;max-width:16ch;letter-spacing:-.5px;">A garden to gather in, homes to unwind in.</h2>
      </div>
      <p style="font-size:15.5px;line-height:1.6;color:#67706E;max-width:34ch;margin:0;">The backyard is the heart of it all — bright, modern homes to come back to every evening.</p>
    </div>
    <div style="columns:268px;column-gap:18px;">

      <div class="gallery-tile" onclick="openLightbox('assets/images/palmera/ddf9e77d-57ea-45ff-bdac-2c9d552c3456.jpg','image')">
        <div style="position:relative;height:380px;border-radius:15px;overflow:hidden;border:1px solid #0c6657;">
          <div class="tile-inner" style="position:absolute;inset:0;background:url('assets/images/palmera/ddf9e77d-57ea-45ff-bdac-2c9d552c3456.jpg') center/cover no-repeat;"></div>
          <div style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,0) 48%,rgba(5,44,35,.62));pointer-events:none;"></div>
          <span style="position:absolute;bottom:13px;left:13px;font-size:13px;font-weight:700;color:#fff;text-shadow:0 1px 3px rgba(0,0,0,.45);">Volleyball net &amp; gazebo</span>
        </div>
      </div>

      <div class="gallery-tile" onclick="openLightbox('assets/images/palmera/6cb4acd1-fbd8-4b8c-bd00-e37ff61c5b10.jpeg','image')">
        <div style="position:relative;height:260px;border-radius:15px;overflow:hidden;border:1px solid #E2D8C6;">
          <div class="tile-inner" style="position:absolute;inset:0;background:url('assets/images/palmera/6cb4acd1-fbd8-4b8c-bd00-e37ff61c5b10.jpeg') center/cover no-repeat;"></div>
          <div style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,0) 48%,rgba(5,44,35,.58));pointer-events:none;"></div>
          <span style="position:absolute;bottom:13px;left:13px;font-size:13px;font-weight:700;color:#fff;text-shadow:0 1px 3px rgba(0,0,0,.45);">Kitchen &amp; dining area</span>
        </div>
      </div>

      <div class="gallery-tile" onclick="openLightbox('assets/images/palmera/aa6eb02c-5982-4509-bf52-1ec809ef1763.jpeg','image')">
        <div style="position:relative;height:300px;border-radius:15px;overflow:hidden;border:1px solid #E2D8C6;">
          <div class="tile-inner" style="position:absolute;inset:0;background:url('assets/images/palmera/aa6eb02c-5982-4509-bf52-1ec809ef1763.jpeg') center/cover no-repeat;"></div>
          <div style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,0) 48%,rgba(5,44,35,.58));pointer-events:none;"></div>
          <span style="position:absolute;bottom:13px;left:13px;font-size:13px;font-weight:700;color:#fff;text-shadow:0 1px 3px rgba(0,0,0,.45);">Living room · open plan</span>
        </div>
      </div>

      <div class="gallery-tile" onclick="openLightbox('assets/images/palmera/ce5e0e96-97d4-47db-802a-38f127284bf4.jpeg','image')">
        <div style="position:relative;height:360px;border-radius:15px;overflow:hidden;border:1px solid #0c7d68;">
          <div class="tile-inner" style="position:absolute;inset:0;background:url('assets/images/palmera/ce5e0e96-97d4-47db-802a-38f127284bf4.jpeg') center/cover no-repeat;"></div>
          <div style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,0) 48%,rgba(5,44,35,.62));pointer-events:none;"></div>
          <span style="position:absolute;bottom:13px;left:13px;font-size:13px;font-weight:700;color:#fff;text-shadow:0 1px 3px rgba(0,0,0,.45);">Garden &amp; outdoor seating</span>
        </div>
      </div>

      <div class="gallery-tile" onclick="openLightbox('assets/images/palmera/ac46ac0a-0d2b-453a-ad15-29e1849c0f92.jpeg','image')">
        <div style="position:relative;height:268px;border-radius:15px;overflow:hidden;border:1px solid #E2D8C6;">
          <div class="tile-inner" style="position:absolute;inset:0;background:url('assets/images/palmera/ac46ac0a-0d2b-453a-ad15-29e1849c0f92.jpeg') center/cover no-repeat;"></div>
          <div style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,0) 48%,rgba(5,44,35,.58));pointer-events:none;"></div>
          <span style="position:absolute;bottom:13px;left:13px;font-size:13px;font-weight:700;color:#fff;text-shadow:0 1px 3px rgba(0,0,0,.45);">Gazebo lounge seating</span>
        </div>
      </div>

      <div class="gallery-tile" onclick="openLightbox('assets/images/palmera/82415871-3e28-4483-8298-7ec97a249531.jpeg','image')">
        <div style="position:relative;height:316px;border-radius:15px;overflow:hidden;border:1px solid #DBDBCB;">
          <div class="tile-inner" style="position:absolute;inset:0;background:url('assets/images/palmera/82415871-3e28-4483-8298-7ec97a249531.jpeg') center/cover no-repeat;"></div>
          <div style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,0) 48%,rgba(5,44,35,.58));pointer-events:none;"></div>
          <span style="position:absolute;bottom:13px;left:13px;font-size:13px;font-weight:700;color:#fff;text-shadow:0 1px 3px rgba(0,0,0,.45);">Furnished primary bedroom</span>
        </div>
      </div>

      <div class="gallery-tile" onclick="openLightbox('assets/images/palmera/76d5d81d-30a6-498f-abf0-f6e573eb9f45.jpeg','image')">
        <div style="position:relative;height:244px;border-radius:15px;overflow:hidden;border:1px solid #E2D8C6;">
          <div class="tile-inner" style="position:absolute;inset:0;background:url('assets/images/palmera/76d5d81d-30a6-498f-abf0-f6e573eb9f45.jpeg') center/cover no-repeat;"></div>
          <div style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,0) 48%,rgba(5,44,35,.58));pointer-events:none;"></div>
          <span style="position:absolute;bottom:13px;left:13px;font-size:13px;font-weight:700;color:#fff;text-shadow:0 1px 3px rgba(0,0,0,.45);">Gated entrance &amp; exterior</span>
        </div>
      </div>

      <div class="gallery-tile" onclick="openLightbox('assets/images/palmera/d467f0be-494a-48c2-8a0e-90d30b2f4a08.jpeg','image')">
        <div style="position:relative;height:288px;border-radius:15px;overflow:hidden;border:1px solid #DBDBCB;">
          <div class="tile-inner" style="position:absolute;inset:0;background:url('assets/images/palmera/d467f0be-494a-48c2-8a0e-90d30b2f4a08.jpeg') center/cover no-repeat;"></div>
          <div style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,0) 48%,rgba(5,44,35,.58));pointer-events:none;"></div>
          <span style="position:absolute;bottom:13px;left:13px;font-size:13px;font-weight:700;color:#fff;text-shadow:0 1px 3px rgba(0,0,0,.45);">Backyard &amp; volleyball net</span>
        </div>
      </div>

      <div class="gallery-tile" onclick="openLightbox('assets/images/palmera/4ec7367d-8a47-48bd-82cb-3f90d466acf9.jpg','image')">
        <div style="position:relative;height:340px;border-radius:15px;overflow:hidden;border:1px solid #E2D8C6;">
          <div class="tile-inner" style="position:absolute;inset:0;background:url('assets/images/palmera/4ec7367d-8a47-48bd-82cb-3f90d466acf9.jpg') center/cover no-repeat;"></div>
          <div style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,0) 48%,rgba(5,44,35,.58));pointer-events:none;"></div>
          <span style="position:absolute;bottom:13px;left:13px;font-size:13px;font-weight:700;color:#fff;text-shadow:0 1px 3px rgba(0,0,0,.45);">Pergola &amp; shaded seating</span>
        </div>
      </div>

      <div class="gallery-tile" onclick="openLightbox('assets/images/palmera/59268467-0189-4649-9578-d2548bc21fc8.jpeg','image')">
        <div style="position:relative;height:260px;border-radius:15px;overflow:hidden;border:1px solid #DBDBCB;">
          <div class="tile-inner" style="position:absolute;inset:0;background:url('assets/images/palmera/59268467-0189-4649-9578-d2548bc21fc8.jpeg') center/cover no-repeat;"></div>
          <div style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,0) 48%,rgba(5,44,35,.58));pointer-events:none;"></div>
          <span style="position:absolute;bottom:13px;left:13px;font-size:13px;font-weight:700;color:#fff;text-shadow:0 1px 3px rgba(0,0,0,.45);">Flex room · home office</span>
        </div>
      </div>

      <div class="gallery-tile" onclick="openLightbox('assets/images/palmera/8be17d43-95cc-4e17-a976-f2461e6d7a33.jpeg','image')">
        <div style="position:relative;height:300px;border-radius:15px;overflow:hidden;border:1px solid #E2D8C6;">
          <div class="tile-inner" style="position:absolute;inset:0;background:url('assets/images/palmera/8be17d43-95cc-4e17-a976-f2461e6d7a33.jpeg') center/cover no-repeat;"></div>
          <div style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,0) 48%,rgba(5,44,35,.58));pointer-events:none;"></div>
          <span style="position:absolute;bottom:13px;left:13px;font-size:13px;font-weight:700;color:#fff;text-shadow:0 1px 3px rgba(0,0,0,.45);">Garden at night · string lights</span>
        </div>
      </div>

      <div class="gallery-tile" onclick="openLightbox('assets/images/palmera/f31678a2-b9f9-4525-9b53-f17215b65f09.jpeg','image')">
        <div style="position:relative;height:280px;border-radius:15px;overflow:hidden;border:1px solid #DBDBCB;">
          <div class="tile-inner" style="position:absolute;inset:0;background:url('assets/images/palmera/f31678a2-b9f9-4525-9b53-f17215b65f09.jpeg') center/cover no-repeat;"></div>
          <div style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,0) 48%,rgba(5,44,35,.58));pointer-events:none;"></div>
          <span style="position:absolute;bottom:13px;left:13px;font-size:13px;font-weight:700;color:#fff;text-shadow:0 1px 3px rgba(0,0,0,.45);">Furnished bedroom</span>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- ─── AVAILABILITY ───────────────────────────────────────────── -->
<section id="availability" style="background:#84D2D8;padding:clamp(60px,9vw,118px) clamp(18px,4vw,40px);">
  <div style="max-width:1200px;margin:0 auto;">

    <!-- Check Availability header -->
    <div style="max-width:760px;margin:0 auto clamp(44px,6vw,68px);text-align:center;">
      <span style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#E07A52;font-weight:700;">Check Availability</span>
      <h2 style="font-family:'Cormorant Garamond',serif;font-size:clamp(34px,5vw,56px);line-height:1.03;font-weight:600;color:#1E2A2A;margin:13px 0 0;letter-spacing:-.5px;">Reserve your home in downtown Pensacola.</h2>
      <p style="font-size:16px;line-height:1.65;color:#33403F;margin:20px auto 32px;max-width:48ch;">Reach out directly — we'll get back to you with availability, pricing, and a private tour of the garden.</p>

      <div style="background:#FFFFFF;border:1px solid #E8E3D6;border-radius:18px;padding:28px 32px;margin-bottom:28px;text-align:left;">
        <div style="font-size:12px;letter-spacing:1.5px;text-transform:uppercase;color:#9A9F95;font-weight:700;margin-bottom:6px;">Furnished 3BR · 2BA</div>
        <div style="font-family:'Cormorant Garamond',serif;font-size:34px;font-weight:600;color:#0B8266;line-height:1;">From <span id="palmera-min-rent" style="font-family:ui-monospace,monospace;font-size:22px;color:#E07A52;">&hellip;</span> / mo</div>
        <?php // Same sentence as every other page; the price is filled in by palmera.js. ?>
        <p style="font-size:13.5px;color:#66706E;line-height:1.55;margin:14px 0 0;">Utilities are not included but available for an additional <strong style="color:#33403F;"><span id="palmera-util-price">&hellip;</span>/mo</strong> — covering power, water, trash, sanitation &amp; internet.</p>
      </div>

      <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:16px;">
        <a href="tel:+18509129225" class="btn-orange" style="display:inline-flex;align-items:center;gap:10px;padding:15px 28px;font-size:16px;border-radius:999px;box-shadow:0 8px 22px rgba(224,122,82,.28);">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81 19.79 19.79 0 01.09 1.22 2 2 0 012.08 0h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.27 7.64a16 16 0 006.09 6.09l1.01-1.01a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 14.92z"/></svg>
          (850) 912-9225
        </a>
        <a href="mailto:rentalspcola@gmail.com" style="display:inline-flex;align-items:center;gap:10px;padding:15px 28px;border-radius:999px;font-size:16px;font-weight:700;text-decoration:none;color:#1E2A2A;background:#FFFFFF;border:1.5px solid #D9D3C4;transition:border-color .2s;" onmouseover="this.style.borderColor='#0B8266'" onmouseout="this.style.borderColor='#D9D3C4'">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 7l-10 7L2 7"/></svg>
          rentalspcola@gmail.com
        </a>
      </div>
    </div>

    <!-- Units grid -->
    <div style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:18px;margin-bottom:clamp(32px,5vw,52px);">
      <h2 style="font-family:'Cormorant Garamond',serif;font-size:clamp(30px,4.4vw,50px);line-height:1.04;font-weight:600;color:#1E2A2A;margin:0;max-width:16ch;letter-spacing:-.5px;">Four homes. See what's open.</h2>
      <p style="font-size:15.5px;line-height:1.6;color:#56605E;max-width:32ch;margin:0;">Each home is a furnished 3-bed, 2-bath. Contact us about current availability and pricing.</p>
    </div>
    <div id="palmera-availability-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(248px,1fr));gap:18px;"></div>
  </div>
</section>

<!-- ─── VIDEO ─────────────────────────────────────────────────── -->
<section id="video" style="background:#0B8266;padding:clamp(60px,9vw,118px) clamp(18px,4vw,40px);">
  <div style="max-width:1100px;margin:0 auto;text-align:center;">
    <span style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#F2A578;font-weight:700;">Video Tour</span>
    <h2 style="font-family:'Cormorant Garamond',serif;font-size:clamp(34px,5vw,58px);line-height:1.04;font-weight:600;color:#F4F1E8;margin:13px auto 0;max-width:18ch;letter-spacing:-.5px;">Walk the garden before you visit.</h2>
    <p style="color:rgba(236,243,239,.78);font-size:16px;line-height:1.6;max-width:50ch;margin:18px auto 0;">A full walkthrough of the homes, the gated grounds, and the resort-style backyard.</p>
    <div id="video-thumb" onclick="openVideo()" style="position:relative;margin-top:clamp(34px,5vw,52px);aspect-ratio:16/9;border-radius:18px;overflow:hidden;background:#095E4A url('assets/images/palmera/ddf9e77d-57ea-45ff-bdac-2c9d552c3456.jpg') center/cover no-repeat;border:1px solid rgba(244,241,232,.14);cursor:pointer;box-shadow:0 30px 70px rgba(0,0,0,.35);">
      <div style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(7,36,42,.25),rgba(7,36,42,.6));"></div>
      <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:18px;">
        <div style="position:relative;width:84px;height:84px;">
          <span style="position:absolute;inset:0;border-radius:50%;background:#E07A52;animation:pmPulse 2.4s ease-out infinite;"></span>
          <div style="position:relative;width:84px;height:84px;border-radius:50%;background:#E07A52;display:flex;align-items:center;justify-content:center;box-shadow:0 10px 30px rgba(224,122,82,.5);">
            <div style="width:0;height:0;border-top:15px solid transparent;border-bottom:15px solid transparent;border-left:24px solid #FFF8EF;margin-left:6px;"></div>
          </div>
        </div>
        <span style="color:#EEF3EF;font-size:15px;font-weight:600;letter-spacing:.3px;">Play the tour</span>
      </div>
    </div>
    <div id="video-embed" style="display:none;margin-top:clamp(34px,5vw,52px);aspect-ratio:16/9;border-radius:18px;overflow:hidden;box-shadow:0 30px 70px rgba(0,0,0,.35);">
      <iframe id="yt-iframe" src="" title="Property Video Tour" frameborder="0" allow="accelerometer;autoplay;clipboard-write;encrypted-media;gyroscope;picture-in-picture" allowfullscreen style="width:100%;height:100%;display:block;"></iframe>
    </div>
  </div>
</section>

<!-- ─── AMENITIES ─────────────────────────────────────────────── -->
<section id="amenities" style="background:#F4F1E8;padding:clamp(60px,9vw,118px) clamp(18px,4vw,40px);">
  <div style="max-width:1200px;margin:0 auto;">
    <div style="text-align:center;margin-bottom:clamp(34px,5vw,56px);">
      <span style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#E07A52;font-weight:700;">What Sets Us Apart</span>
      <h2 style="font-family:'Cormorant Garamond',serif;font-size:clamp(34px,5vw,58px);line-height:1.04;font-weight:600;color:#1E2A2A;margin:13px auto 0;max-width:20ch;letter-spacing:-.5px;">A resort-style garden backyard.</h2>
      <p style="font-size:16px;line-height:1.6;color:#67706E;max-width:54ch;margin:16px auto 0;">Mature palms, a fire pit beneath the pergola, and room for everyone — the shared backyard is what makes this community feel like a getaway.</p>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:20px;">

      <div style="background:#0B8266;border:1px solid #0B8266;border-radius:20px;padding:clamp(26px,3vw,38px);box-shadow:0 18px 44px rgba(11,130,102,.18);color:#EEF3EF;">
        <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(242,165,120,.18);border:1px solid rgba(242,165,120,.4);color:#F2A578;padding:5px 12px;border-radius:999px;font-size:11px;letter-spacing:1.2px;text-transform:uppercase;font-weight:700;margin-bottom:18px;">The difference</div>
        <h3 style="font-family:'Cormorant Garamond',serif;font-size:27px;font-weight:600;color:#F7F4EC;margin:0 0 16px;">Garden resort backyard</h3>
        <div style="display:flex;flex-direction:column;gap:11px;">
          <span style="display:flex;align-items:center;gap:11px;font-size:15px;color:#DDE9E5;"><span style="width:5px;height:5px;background:#F2A578;transform:rotate(45deg);flex:none;"></span>Two grills &amp; fire pit</span>
          <span style="display:flex;align-items:center;gap:11px;font-size:15px;color:#DDE9E5;"><span style="width:5px;height:5px;background:#F2A578;transform:rotate(45deg);flex:none;"></span>Pergola &amp; shaded gazebo</span>
          <span style="display:flex;align-items:center;gap:11px;font-size:15px;color:#DDE9E5;"><span style="width:5px;height:5px;background:#F2A578;transform:rotate(45deg);flex:none;"></span>Volleyball net &amp; cornhole</span>
          <span style="display:flex;align-items:center;gap:11px;font-size:15px;color:#DDE9E5;"><span style="width:5px;height:5px;background:#F2A578;transform:rotate(45deg);flex:none;"></span>Multiple outdoor dining areas</span>
          <span style="display:flex;align-items:center;gap:11px;font-size:15px;color:#DDE9E5;"><span style="width:5px;height:5px;background:#F2A578;transform:rotate(45deg);flex:none;"></span>Mature palms &amp; full privacy fencing</span>
        </div>
      </div>

      <div style="background:#FFFFFF;border:1px solid #E8E3D6;border-radius:20px;padding:clamp(26px,3vw,38px);box-shadow:0 1px 0 rgba(0,0,0,.02);">
        <div style="width:46px;height:46px;border-radius:13px;background:#84D2D8;display:flex;align-items:center;justify-content:center;margin-bottom:20px;"><span style="width:16px;height:16px;border:3px solid #0B8266;border-radius:3px;"></span></div>
        <h3 style="font-family:'Cormorant Garamond',serif;font-size:27px;font-weight:600;color:#1E2A2A;margin:0 0 16px;">Inside each home</h3>
        <div style="display:flex;flex-direction:column;gap:11px;">
          <span style="display:flex;align-items:center;gap:11px;font-size:15px;color:#48514F;"><span style="width:5px;height:5px;background:#E07A52;transform:rotate(45deg);flex:none;"></span>High ceilings &amp; natural light</span>
          <span style="display:flex;align-items:center;gap:11px;font-size:15px;color:#48514F;"><span style="width:5px;height:5px;background:#E07A52;transform:rotate(45deg);flex:none;"></span>Modern furnishings &amp; smart TVs</span>
          <span style="display:flex;align-items:center;gap:11px;font-size:15px;color:#48514F;"><span style="width:5px;height:5px;background:#E07A52;transform:rotate(45deg);flex:none;"></span>Fully equipped kitchen</span>
          <span style="display:flex;align-items:center;gap:11px;font-size:15px;color:#48514F;"><span style="width:5px;height:5px;background:#E07A52;transform:rotate(45deg);flex:none;"></span>Stainless steel appliances</span>
          <span style="display:flex;align-items:center;gap:11px;font-size:15px;color:#48514F;"><span style="width:5px;height:5px;background:#E07A52;transform:rotate(45deg);flex:none;"></span>Keurig coffee maker</span>
        </div>
      </div>

      <div style="background:#FFFFFF;border:1px solid #E8E3D6;border-radius:20px;padding:clamp(26px,3vw,38px);box-shadow:0 1px 0 rgba(0,0,0,.02);">
        <div style="width:46px;height:46px;border-radius:13px;background:#84D2D8;display:flex;align-items:center;justify-content:center;margin-bottom:20px;"><span style="width:18px;height:13px;border:3px solid #0B8266;border-radius:4px 4px 0 0;border-bottom:none;"></span></div>
        <h3 style="font-family:'Cormorant Garamond',serif;font-size:27px;font-weight:600;color:#1E2A2A;margin:0 0 16px;">Parking &amp; security</h3>
        <div style="display:flex;flex-direction:column;gap:11px;">
          <span style="display:flex;align-items:center;gap:11px;font-size:15px;color:#48514F;"><span style="width:5px;height:5px;background:#E07A52;transform:rotate(45deg);flex:none;"></span>Private, controlled entry</span>
          <span style="display:flex;align-items:center;gap:11px;font-size:15px;color:#48514F;"><span style="width:5px;height:5px;background:#E07A52;transform:rotate(45deg);flex:none;"></span>Secure rear parking</span>
          <span style="display:flex;align-items:center;gap:11px;font-size:15px;color:#48514F;"><span style="width:5px;height:5px;background:#E07A52;transform:rotate(45deg);flex:none;"></span>Up to 3 vehicles per unit</span>
          <span style="display:flex;align-items:center;gap:11px;font-size:15px;color:#48514F;"><span style="width:5px;height:5px;background:#E07A52;transform:rotate(45deg);flex:none;"></span>Off-street parking</span>
          <span style="display:flex;align-items:center;gap:11px;font-size:15px;color:#48514F;"><span style="width:5px;height:5px;background:#E07A52;transform:rotate(45deg);flex:none;"></span>Garage access (select units)</span>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- ─── FLOOR PLAN ─────────────────────────────────────────────── -->
<section id="floorplan" style="background:#84D2D8;padding:clamp(60px,9vw,118px) clamp(18px,4vw,40px);">
  <div style="max-width:1200px;margin:0 auto;display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:clamp(28px,4vw,56px);align-items:center;">
    <div>
      <span style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#E07A52;font-weight:700;">Floor Plan</span>
      <h2 style="font-family:'Cormorant Garamond',serif;font-size:clamp(32px,4.6vw,54px);line-height:1.05;font-weight:600;color:#1E2A2A;margin:13px 0 0;max-width:16ch;letter-spacing:-.5px;">Four homes around the garden.</h2>
      <p style="font-size:16px;line-height:1.65;color:#56605E;margin:20px 0 0;max-width:42ch;">Each of the four units offers three bedrooms and two baths with an open living and dining area, all opening onto the shared private backyard.</p>
      <div style="display:flex;flex-wrap:wrap;gap:26px;margin-top:28px;">
        <div><div style="font-family:'Cormorant Garamond',serif;font-size:34px;font-weight:600;color:#0B8266;line-height:1;">4</div><div style="font-size:13.5px;color:#66706E;margin-top:5px;">Units total</div></div>
        <div><div style="font-family:'Cormorant Garamond',serif;font-size:34px;font-weight:600;color:#0B8266;line-height:1;">3 / 2</div><div style="font-size:13.5px;color:#66706E;margin-top:5px;">Beds / baths each</div></div>
        <div><div style="font-family:'Cormorant Garamond',serif;font-size:34px;font-weight:600;color:#0B8266;line-height:1;">~1,600</div><div style="font-size:13.5px;color:#66706E;margin-top:5px;">Sq ft per unit</div></div>
      </div>
    </div>
    <div onclick="openLightbox('assets/images/palmera/floorplan.jpeg','image')" style="position:relative;aspect-ratio:4/3;border-radius:18px;overflow:hidden;border:1px solid #D7CDB7;cursor:pointer;box-shadow:0 20px 50px rgba(11,130,102,.12);">
      <div style="position:absolute;inset:0;background:url('assets/images/palmera/floorplan.jpeg') center/cover no-repeat;transition:transform .55s ease;" onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'"></div>
    </div>
  </div>
</section>

<!-- ─── SITE LAYOUT ────────────────────────────────────────────── -->
<!-- Green, sitting between the teal floor-plan section and the sand location
     section, so the page keeps its sand / teal / green rotation with no two
     adjacent sections sharing a background. -->
<section id="layout" style="background:#0B8266;padding:clamp(60px,9vw,118px) clamp(18px,4vw,40px);">
  <div style="max-width:1100px;margin:0 auto;text-align:center;">
    <span style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#F2A578;font-weight:700;">Site Layout</span>
    <h2 style="font-family:'Cormorant Garamond',serif;font-size:clamp(34px,5vw,58px);line-height:1.04;font-weight:600;color:#F4F1E8;margin:13px auto 0;max-width:18ch;letter-spacing:-.5px;">The whole property, at a glance.</h2>
    <p style="color:rgba(236,243,239,.78);font-size:16px;line-height:1.6;max-width:52ch;margin:18px auto 0;">Four private homes behind one gate, arranged around a shared garden with the gazebo, fire pit, and grills at its centre.</p>

    <figure style="margin:clamp(34px,5vw,52px) 0 0;">
      <div onclick="openLightbox('assets/images/palmera/site-layout.jpg','image')"
           style="position:relative;max-width:900px;margin:0 auto;border-radius:18px;overflow:hidden;border:1px solid rgba(244,241,232,.14);cursor:zoom-in;box-shadow:0 30px 70px rgba(0,0,0,.35);">
        <picture>
          <source type="image/webp"
                  srcset="assets/images/palmera/site-layout-720.webp 720w,
                          assets/images/palmera/site-layout.webp 1310w"
                  sizes="(max-width: 940px) 92vw, 900px">
          <img src="assets/images/palmera/site-layout.jpg"
               srcset="assets/images/palmera/site-layout-720.jpg 720w,
                       assets/images/palmera/site-layout.jpg 1310w"
               sizes="(max-width: 940px) 92vw, 900px"
               width="1310" height="1200"
               loading="lazy" decoding="async"
               alt="Aerial site plan of Downtown Palmera: four three-bedroom homes numbered 1818, 1816, 1812 and 1810 facing a central paved drive, behind a gated entrance, with a shared rear garden containing a gazebo, pergola, grills, fire pit and volleyball net, framed by palm trees."
               style="display:block;width:100%;height:auto;transition:transform .55s ease;"
               onmouseover="this.style.transform='scale(1.03)'"
               onmouseout="this.style.transform='scale(1)'">
        </picture>
      </div>
      <figcaption style="color:rgba(236,243,239,.62);font-size:13px;margin-top:14px;">
        Tap to enlarge &middot; Units 1810, 1812, 1816 &amp; 1818
      </figcaption>
    </figure>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-top:clamp(30px,4vw,44px);text-align:left;">
      <?php
      // Drawn from the site plan above and the property's own amenity list.
      $palmeraLayoutFeatures = [
          ['Gated entrance',      'Private, controlled access'],
          ['Four 3-bed homes',    '1810 · 1812 · 1816 · 1818'],
          ['Rear parking',        'Up to three cars per unit'],
          ['Gazebo & pergola',    'Shaded seating and dining'],
          ['Fire pit & grills',   'Two grills, seated fire pit'],
          ['Lawn games',          'Volleyball and cornhole'],
      ];
      foreach ($palmeraLayoutFeatures as [$title, $detail]): ?>
        <div style="background:rgba(244,241,232,.08);border:1px solid rgba(244,241,232,.22);border-radius:14px;padding:15px 17px;">
          <div style="color:#F4F1E8;font-size:15px;font-weight:600;line-height:1.3;"><?= htmlspecialchars($title) ?></div>
          <div style="color:rgba(236,243,239,.7);font-size:13px;margin-top:5px;line-height:1.45;"><?= htmlspecialchars($detail) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ─── LOCATION ───────────────────────────────────────────────── -->
<section id="location" style="background:#F4F1E8;padding:clamp(60px,9vw,118px) clamp(18px,4vw,40px);">
  <div style="max-width:1200px;margin:0 auto;display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:clamp(28px,4vw,56px);align-items:center;">

    <div style="order:2;">
      <?php
      // Leaflet + CARTO rather than a Google Maps embed: no API key anywhere,
      // and the pins come from the same data as the listings.
      $mapFocusProperty = 'gadsden-community';
      $mapHeight = '440px';
      include 'components/map.php';
      ?>
    </div>

    <div style="order:1;">
      <span style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#E07A52;font-weight:700;">The Location</span>
      <h2 style="font-family:'Cormorant Garamond',serif;font-size:clamp(32px,4.6vw,54px);line-height:1.05;font-weight:600;color:#1E2A2A;margin:13px 0 0;max-width:15ch;letter-spacing:-.5px;">Downtown living, beach within reach.</h2>
      <p style="font-size:16px;line-height:1.65;color:#56605E;margin:18px 0 26px;max-width:44ch;">Steps from the downtown dining, Blue Wahoos, and Bruce Beach with Pensacola Beach and NAS both under 20 minutes away.</p>
      <div style="display:flex;flex-direction:column;gap:0;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;padding:14px 0;border-top:1px solid #E2DFD2;"><span style="font-size:15.5px;color:#33403F;font-weight:600;">Downtown Pensacola dining &amp; bars</span><span style="font-size:14px;color:#7E8B89;font-weight:600;white-space:nowrap;">Minutes away</span></div>
       <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;padding:14px 0;border-top:1px solid #E2DFD2;"><span style="font-size:15.5px;color:#33403F;font-weight:600;">Blue Wahoos Stadium</span><span style="font-size:14px;color:#7E8B89;font-weight:600;white-space:nowrap;">Minutes away</span></div>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;padding:14px 0;border-top:1px solid #E2DFD2;"><span style="font-size:15.5px;color:#33403F;font-weight:600;">Oar House Marina &amp; waterfront</span><span style="font-size:14px;color:#7E8B89;font-weight:600;white-space:nowrap;">Minutes away</span></div>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;padding:14px 0;border-top:1px solid #E2DFD2;"><span style="font-size:15.5px;color:#33403F;font-weight:600;">Pensacola Beach</span><span style="font-size:14px;color:#7E8B89;font-weight:600;white-space:nowrap;">~20 min</span></div>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;padding:14px 0;border-top:1px solid #E2DFD2;"><span style="font-size:15.5px;color:#33403F;font-weight:600;">NAS Pensacola</span><span style="font-size:14px;color:#7E8B89;font-weight:600;white-space:nowrap;">~18 min</span></div>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;padding:14px 0;border-top:1px solid #E2DFD2;border-bottom:1px solid #E2DFD2;"><span style="font-size:15.5px;color:#33403F;font-weight:600;">University of West Florida</span><span style="font-size:14px;color:#7E8B89;font-weight:600;white-space:nowrap;">~25 min</span></div>
      </div>
    </div>

  </div>
</section>

<!-- ─── TESTIMONIALS ───────────────────────────────────────────── -->
<!-- Teal, not sand: the location section above is already sand, and two sand
     sections back to back read as one long block with no break. -->
<section id="testimonials" style="background:#84D2D8;padding:clamp(60px,9vw,118px) clamp(18px,4vw,40px);">
  <div style="max-width:1200px;margin:0 auto;">
    <div style="text-align:center;margin-bottom:clamp(34px,5vw,54px);">
      <span style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#E07A52;font-weight:700;">Guest Reviews · Airbnb</span>
      <h2 style="font-family:'Cormorant Garamond',serif;font-size:clamp(34px,5vw,58px);line-height:1.04;font-weight:600;color:#1E2A2A;margin:13px auto 0;max-width:18ch;letter-spacing:-.5px;">Loved by the people who stay.</h2>
    </div>
    <div id="testimonials-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:20px;"></div>
    <div style="text-align:center;margin-top:38px;">
      <button id="testimonials-more-btn" class="btn-orange" style="padding:14px 32px;border-radius:999px;font-size:15px;box-shadow:0 6px 18px rgba(224,122,82,.24);">Load more reviews</button>
    </div>
  </div>
</section>

<!-- ─── BUILT FOR ──────────────────────────────────────────────── -->
<section style="background:#0B8266;padding:clamp(54px,7vw,90px) clamp(18px,4vw,40px);">
  <div style="max-width:1100px;margin:0 auto;text-align:center;">
    <span style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#F2A578;font-weight:700;">Built For</span>
    <h2 style="font-family:'Cormorant Garamond',serif;font-size:clamp(30px,4.4vw,50px);line-height:1.06;font-weight:600;color:#F4F1E8;margin:13px auto 28px;max-width:20ch;letter-spacing:-.5px;">A flexible home base for the way you live.</h2>
    <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:12px;">
      <span style="background:rgba(244,241,232,.08);border:1px solid rgba(244,241,232,.22);color:#EAF0EC;padding:12px 22px;border-radius:999px;font-size:15px;font-weight:600;">Travel nurses</span>
      <span style="background:rgba(244,241,232,.08);border:1px solid rgba(244,241,232,.22);color:#EAF0EC;padding:12px 22px;border-radius:999px;font-size:15px;font-weight:600;">Military &amp; NAS personnel</span>
      <span style="background:rgba(244,241,232,.08);border:1px solid rgba(244,241,232,.22);color:#EAF0EC;padding:12px 22px;border-radius:999px;font-size:15px;font-weight:600;">Remote workers</span>
      <span style="background:rgba(244,241,232,.08);border:1px solid rgba(244,241,232,.22);color:#EAF0EC;padding:12px 22px;border-radius:999px;font-size:15px;font-weight:600;">Relocating professionals</span>
      <span style="background:rgba(244,241,232,.08);border:1px solid rgba(244,241,232,.22);color:#EAF0EC;padding:12px 22px;border-radius:999px;font-size:15px;font-weight:600;">Short- &amp; mid-term stays</span>
    </div>
  </div>
</section>

<!-- ─── TENANT REQUIREMENTS ────────────────────────────────────── -->
<section id="requirements" style="background:#84D2D8;padding:clamp(60px,9vw,118px) clamp(18px,4vw,40px);">
  <div style="max-width:1080px;margin:0 auto;">
    <div style="background:#FFFFFF;border:1px solid #E4E7E0;border-radius:24px;padding:clamp(28px,4vw,52px);box-shadow:0 20px 50px rgba(11,130,102,.08);">
      <div style="max-width:46ch;margin-bottom:clamp(26px,4vw,38px);">
        <span style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#E07A52;font-weight:700;">Tenant Requirements</span>
        <h2 style="font-family:'Cormorant Garamond',serif;font-size:clamp(30px,4.4vw,50px);line-height:1.06;font-weight:600;color:#1E2A2A;margin:13px 0 0;letter-spacing:-.5px;">A safe, comfortable community for everyone.</h2>
        <p style="font-size:15.5px;line-height:1.65;color:#56605E;margin:16px 0 0;">To keep the community welcoming for all residents, we ask that applicants meet the following:</p>
      </div>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px 32px;">
        <div style="display:flex;align-items:flex-start;gap:13px;padding:14px 0;border-top:1px solid #E8EBE4;"><span style="width:7px;height:7px;background:#0B8266;transform:rotate(45deg);margin-top:7px;flex:none;"></span><span style="font-size:15.5px;color:#33403F;font-weight:600;line-height:1.4;">No evictions</span></div>
        <div style="display:flex;align-items:flex-start;gap:13px;padding:14px 0;border-top:1px solid #E8EBE4;"><span style="width:7px;height:7px;background:#0B8266;transform:rotate(45deg);margin-top:7px;flex:none;"></span><span style="font-size:15.5px;color:#33403F;font-weight:600;line-height:1.4;">No landlord or utility collections</span></div>
        <div style="display:flex;align-items:flex-start;gap:13px;padding:14px 0;border-top:1px solid #E8EBE4;"><span style="width:7px;height:7px;background:#0B8266;transform:rotate(45deg);margin-top:7px;flex:none;"></span><span style="font-size:15.5px;color:#33403F;font-weight:600;line-height:1.4;">No criminal record</span></div>
        <div style="display:flex;align-items:flex-start;gap:13px;padding:14px 0;border-top:1px solid #E8EBE4;"><span style="width:7px;height:7px;background:#0B8266;transform:rotate(45deg);margin-top:7px;flex:none;"></span><span style="font-size:15.5px;color:#33403F;font-weight:600;line-height:1.4;">Stable income required</span></div>
        <div style="display:flex;align-items:flex-start;gap:13px;padding:14px 0;border-top:1px solid #E8EBE4;"><span style="width:7px;height:7px;background:#0B8266;transform:rotate(45deg);margin-top:7px;flex:none;"></span><span style="font-size:15.5px;color:#33403F;font-weight:600;line-height:1.4;">Credit score of 640+ preferred <span style="color:#7E8B89;font-weight:500;">— case-by-case</span></span></div>
        <div style="display:flex;align-items:flex-start;gap:13px;padding:14px 0;border-top:1px solid #E8EBE4;"><span style="width:7px;height:7px;background:#0B8266;transform:rotate(45deg);margin-top:7px;flex:none;"></span><span style="font-size:15.5px;color:#33403F;font-weight:600;line-height:1.4;">No smoking on premises</span></div>
        <div style="display:flex;align-items:flex-start;gap:13px;padding:14px 0;border-top:1px solid #E8EBE4;border-bottom:1px solid #E8EBE4;"><span style="width:7px;height:7px;background:#0B8266;transform:rotate(45deg);margin-top:7px;flex:none;"></span><span style="font-size:15.5px;color:#33403F;font-weight:600;line-height:1.4;">Pets allowed upon approval</span></div>
      </div>
      <p style="font-size:13.5px;line-height:1.6;color:#7E8B89;margin:24px 0 0;">Decisions are made on a case-by-case basis. Meeting these guidelines helps us respond to your inquiry faster.</p>
    </div>
  </div>
</section>

<!-- ─── FOOTER ────────────────────────────────────────────────── -->
<footer style="background:#095E4A;padding:clamp(46px,6vw,72px) clamp(18px,4vw,40px) 36px;">
  <div style="max-width:1200px;margin:0 auto;">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:28px;align-items:start;">
      <div>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
          <div style="width:38px;height:38px;border-radius:50%;background:#0B8266;color:#F4F1E8;display:flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',serif;font-size:16px;font-weight:600;border:1px solid rgba(244,241,232,.18);flex:none;">MC</div>
          <span style="font-family:'Cormorant Garamond',serif;font-size:22px;font-weight:600;color:#F4F1E8;">Mi Casa Palmera</span>
        </div>
        <p style="font-size:14px;line-height:1.6;color:rgba(228,235,231,.6);max-width:30ch;margin:0;">A modern, private 4-home garden community in downtown Pensacola, Florida.</p>
      </div>
      <div>
        <div style="font-size:11.5px;letter-spacing:1.5px;text-transform:uppercase;color:rgba(242,165,120,.9);font-weight:700;margin-bottom:14px;">Visit</div>
        <p style="font-size:14.5px;line-height:1.7;color:rgba(235,242,238,.82);margin:0;">1810 W Gadsden St<br>Pensacola, FL 32501</p>
      </div>
      <div>
        <div style="font-size:11.5px;letter-spacing:1.5px;text-transform:uppercase;color:rgba(242,165,120,.9);font-weight:700;margin-bottom:14px;">Contact</div>
        <p style="font-size:14.5px;line-height:1.8;color:rgba(235,242,238,.82);margin:0;">
          <a href="tel:+18509129225" style="color:inherit;text-decoration:none;">(850) 912-9225</a><br>
          <a href="mailto:rentalspcola@gmail.com" style="color:inherit;text-decoration:none;">rentalspcola@gmail.com</a>
        </p>
      </div>
      <div>
        <div style="font-size:11.5px;letter-spacing:1.5px;text-transform:uppercase;color:rgba(242,165,120,.9);font-weight:700;margin-bottom:14px;">Ready?</div>
        <a href="#availability" class="btn-orange" style="display:inline-block;padding:12px 22px;border-radius:999px;font-size:14.5px;">Check availability</a>
      </div>
    </div>
    <div style="margin-top:38px;padding-top:22px;border-top:1px solid rgba(244,241,232,.12);display:flex;flex-wrap:wrap;justify-content:space-between;gap:12px;">
      <span style="font-size:12.5px;color:rgba(228,235,231,.45);">© 2026 Mi Casa Palmera · Downtown Pensacola. All rights reserved.</span>
      <span style="font-size:12.5px;color:rgba(228,235,231,.45);">Equal Housing Opportunity</span>
    </div>
  </div>
</footer>

<!-- ─── LIGHTBOX ───────────────────────────────────────────────── -->
<div id="lightbox" onclick="handleLightboxClick(event)">
  <div style="position:relative;width:min(920px,94vw);">
    <button onclick="closeLightbox()" style="position:absolute;top:-48px;right:0;background:rgba(244,241,232,.14);border:1px solid rgba(244,241,232,.3);color:#F4F1E8;width:40px;height:40px;border-radius:50%;font-size:22px;cursor:pointer;line-height:1;display:flex;align-items:center;justify-content:center;">×</button>
    <div id="lightbox-content" style="border-radius:18px;overflow:hidden;background:#0B2820;max-height:90vh;display:flex;align-items:center;justify-content:center;"></div>
  </div>
</div>

<script>
  // Header shadow on scroll
  const header = document.getElementById('site-header');
  window.addEventListener('scroll', () => {
    header.style.boxShadow = window.scrollY > 24
      ? '0 8px 28px rgba(11,130,102,.16)'
      : '0 0 0 rgba(0,0,0,0)';
  }, { passive: true });

  // Dropdown
  const dropdown = document.getElementById('pm-dropdown');
  const dropdownToggle = dropdown.querySelector('.pm-dropdown-toggle');
  dropdownToggle.addEventListener('click', (e) => {
    e.stopPropagation();
    const isOpen = dropdown.classList.toggle('open');
    dropdownToggle.setAttribute('aria-expanded', isOpen);
  });
  document.addEventListener('click', () => {
    dropdown.classList.remove('open');
    dropdownToggle.setAttribute('aria-expanded', 'false');
  });

  // Hamburger / mobile nav
  const hamburger = document.getElementById('pm-hamburger');
  const mobileNav = document.getElementById('pm-mobile-nav');
  hamburger.addEventListener('click', () => {
    const isOpen = hamburger.classList.toggle('active');
    mobileNav.classList.toggle('open');
    hamburger.setAttribute('aria-expanded', isOpen);
    mobileNav.setAttribute('aria-hidden', !isOpen);
  });

  // Lightbox
  function openLightbox(src, type) {
    const content = document.getElementById('lightbox-content');
    if (type === 'video') {
      content.style.aspectRatio = '16/9';
      content.innerHTML = `<iframe src="${src}?autoplay=1" frameborder="0" allow="autoplay; encrypted-media" allowfullscreen style="width:100%;height:100%;display:block;"></iframe>`;
    } else {
      content.style.aspectRatio = 'auto';
      content.innerHTML = `<img src="${src}" alt="" style="width:100%;max-height:88vh;object-fit:contain;display:block;">`;
    }
    document.getElementById('lightbox').classList.add('open');
    document.body.style.overflow = 'hidden';
  }

  function closeLightbox() {
    document.getElementById('lightbox').classList.remove('open');
    document.getElementById('lightbox-content').innerHTML = '';
    document.body.style.overflow = '';
  }

  function handleLightboxClick(e) {
    if (e.target === document.getElementById('lightbox')) closeLightbox();
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeLightbox();
  });

  // Video section — inline embed on play
  function openVideo() {
    document.getElementById('video-thumb').style.display = 'none';
    const embed = document.getElementById('video-embed');
    embed.style.display = 'block';
    document.getElementById('yt-iframe').src = 'https://www.youtube.com/embed/CV8CIkuKBWA?autoplay=1';
  }

  // Play the tour and scroll to the video section (used by the unit cards, which
  // sit above the video section).
  function watchTour() {
    openVideo();
    document.getElementById('video').scrollIntoView({ behavior: 'smooth' });
  }

</script>

<script><?php include 'assets/scripts/data/property-data.php'; ?></script>
<?php // Not for its cards — Palmera has its own — but for the shared utilityInfo(). ?>
<script src="<?php echo assetv('assets/scripts/components/unit-card.js'); ?>"></script>
<script src="<?php echo assetv('assets/scripts/pages/palmera.js'); ?>"></script>
</div>
</body>
</html>
