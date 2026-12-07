<?php
// Set here too, not just by whoever includes this file, so a visit to this page is
// never answered with 200 — matters for SEO (a "soft 404" costs crawl budget/index quality).
http_response_code(404);
require_once('db/config.php');
$is_404_page = true;
$meta_tags = [
  'meta_title' => 'Page not found | DRE Homes',
  'meta_description' => 'The page may have been moved or deleted, or the URL may be incorrect.',
];
$page = ['css' => ['assets/css/pages/404.css']];

// A handful of real, always-available destinations instead of a dead end.
$nf_links = [
  ['label' => 'Off-Plan Properties', 'icon' => 'fa-city', 'href' => page_link('offplan-properties')],
  ['label' => 'Buy a Home', 'icon' => 'fa-key', 'href' => page_link('buy-property')],
  ['label' => 'Rent a Home', 'icon' => 'fa-house-chimney', 'href' => page_link('rent-property')],
  ['label' => 'Communities', 'icon' => 'fa-map-location-dot', 'href' => page_link('communities')],
  ['label' => 'Developers', 'icon' => 'fa-building', 'href' => page_link('developers')],
  ['label' => 'Our Team', 'icon' => 'fa-user-tie', 'href' => page_link('our-team')],
];

include('common/header.php');
?>

<!-- ===== 404: HERO ===== -->
<header class="nf-hero">
  <div class="wrap">
    <span class="eyebrow">Error 404</span>
    <div class="nf-code" aria-hidden="true"><em class="gold-text">404</em></div>
    <h1 class="serif">This page <em class="gold-text">took a wrong turn.</em></h1>
    <p class="sub">The link may be broken, the page may have moved, or the address was typed incorrectly. Let's get you back on track.</p>
    <div class="story-cta">
      <a class="btn btn-gold" href="<?= e(page_link('index')) ?>"><i class="fa-solid fa-house"></i> Back to homepage</a>
      <button class="btn btn-glass" type="button" onclick="window.Popin && Popin('open')">
        <i class="fa-solid fa-comments"></i> Talk to a live agent
      </button>
    </div>
  </div>
</header>

<!-- ===== 404: QUICK LINKS ===== -->
<section class="nf-links">
  <div class="wrap">
    <div class="head-row reveal">
      <div>
        <span class="eyebrow">Where to next</span>
        <h2 class="serif">Pick up <em class="gold-text">where it matters.</em></h2>
      </div>
    </div>
    <div class="nf-grid">
      <?php foreach ($nf_links as $link): ?>
        <a class="glass nf-card reveal" href="<?= e($link['href']) ?>">
          <span class="nf-card-icon"><i class="fa-solid <?= e($link['icon']) ?>"></i></span>
          <span class="nf-card-label"><?= e($link['label']) ?></span>
          <i class="fa-solid fa-arrow-right nf-card-arrow"></i>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include('common/footer.php'); ?>
