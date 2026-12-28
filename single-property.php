<?php
include('db/config.php');

// Off-plan project detail (/property/<slug>, see .htaccess) — design: property-palace-residences-hillside.html
// Admin > Projects: project, developer, community, gallery, payment plan, amenities, more from the developer
$slug = trim(str_replace('/', '', (string) ($_GET['detail'] ?? '')));
$property = get_offplan_project($slug);
if (!$property) {
  // Check if it's a Buy/Ready property (tbl_proj type 7)
  if ($slug !== '' && get_buy_project($slug)) {
    header('Location: ' . BASE_URL . 'buy-property/' . rawurlencode($slug), true, 301);
    exit;
  }
  // Check if it's a Rent property (tbl_proj type 8)
  if ($slug !== '' && get_rent_project($slug)) {
    header('Location: ' . BASE_URL . 'rent-property/' . rawurlencode($slug), true, 301);
    exit;
  }
  // Check if it's an International property (tbl_proj type 3)
  if ($slug !== '' && get_international_project($slug)) {
    header('Location: ' . BASE_URL . 'international-properties/' . rawurlencode($slug), true, 301);
    exit;
  }
  // Check if it's a Ready to move in property (tbl_proj type 2)
  if ($slug !== '' && get_ready_project($slug)) {
    header('Location: ' . BASE_URL . 'ready-to-move-in/' . rawurlencode($slug), true, 301);
    exit;
  }
  // Genuinely unknown slug (not just moved to another listing type): a real 404, not a
  // soft redirect to the listing page — see rule.md and db/functions.php's http_response_code() note.
  http_response_code(404);
  if (is_file(__DIR__ . '/404.php')) {
    include __DIR__ . '/404.php';
  } else {
    echo '<h1>Property Not Found</h1>';
  }
  exit;
}


// SEO: the project's own meta fields (Admin > Projects > SEO); the header falls back to the thumbnail as og:image
$meta_tags = $property['meta'];
// Cached downloadable MP4 state (ajax/property-video-tour.php builds/refreshes with local ffmpeg)
$video_tour = get_property_video_tour((int) $property['meta']['prj_id']);
$main_photo_src = $property['photos'][0]['src'] ?? '';
$main_photo_dims = $main_photo_src !== '' ? dre_image_dimensions($main_photo_src, 1200, 800) : ['width' => 1200, 'height' => 800];

// Build synchronized chapter highlights & instant narration script from shared helper (0ms startup!)
$ct_raw_files = array_slice(get_property_gallery_filenames((int) $property['meta']['prj_id']), 0, 10);
$ct_photos = [];
foreach ($ct_raw_files as $idx => $fname) {
  $ct_photos[] = [
    'src' => BASE_URL_IMG . 'project/gallery/' . rawurlencode($fname),
    'title' => $property['photos'][$idx]['title'] ?? $property['name'],
  ];
}
if (empty($ct_photos)) {
  $ct_photos = array_values(array_filter($property['photos'] ?? [], function ($p) {
    return !empty(trim((string) ($p['src'] ?? '')));
  }));
  $ct_photos = array_slice($ct_photos, 0, 10);
}
$ct_script = build_cinema_tour_script($property, count($ct_photos));
$ct_initial_vo = !empty($ct_script['lines']) ? get_cached_cinema_tour_voiceover($property['slug'], $ct_script['lines'], 'en-US') : null;

$ct_scenes = [];
foreach ($ct_photos as $i => $photo) {
  $cap = $ct_script['captions'][$i] ?? null;
  $ct_scenes[] = [
    'src' => $photo['src'],
    'eyebrow' => $cap ? $cap['eyebrow'] : ($property['location'] !== '' ? $property['location'] : 'Gallery'),
    'title' => $cap ? $cap['title'] : ($photo['title'] !== '' ? $photo['title'] : $property['name']),
    'sub' => $cap ? $cap['sub'] : ($property['developer'] !== '' ? 'By ' . $property['developer'] : ''),
    'line' => $ct_script['lines'][$i] ?? '',
  ];
}
$ct_ambient_rel = 'assets/audio/tour-ambient.mp3';
$ct_ambient_url = is_file(__DIR__ . '/' . $ct_ambient_rel) ? asset_url($ct_ambient_rel) : '';
$cinema_tour_payload = [
  'slug' => $property['slug'],
  'name' => $property['name'],
  'endpoint' => 'ajax/property-video-tour.php',
  'voiceEndpoint' => 'ajax/cinema-tour-voiceover.php',
  'videoUrl' => ($video_tour && $video_tour['status'] === 'done') ? $video_tour['video_url'] : '',
  'videoIsStale' => !empty($video_tour['is_stale']),
  'ambientUrl' => $ct_ambient_url,
  'initialVoice' => $ct_initial_vo,
  'scenes' => $ct_scenes,
];
$cinema_css_ver = @filemtime(__DIR__ . '/assets/css/cinema-tour.css') ?: '1';
$cinema_js_ver = @filemtime(__DIR__ . '/assets/js/cinema-tour.js') ?: '1';
$page = [
  'active' => 'properties',
  'title' => $property['name'] . ' | DRE Homes',
  'description' => $property['overview'][0] ?? '',
  'css' => ['assets/css/pages/property-palace-residences-hillside.css?v=2'],
  'css_bundle' => 'assets/css/pages/single-property.bundle.min.css',
  'site_js' => 'assets/js/pages/single-property.min.js',
  'font_awesome' => false,
  'jquery' => false,
  'defer_css' => false,
  'lazy_intl_tel_input' => true,
  'gtm_after_interaction' => true,
  'gtm_interaction_fallback' => true,
  'preload_image' => $main_photo_src,
  'font_fallback' => true,
];

include('common/header.php');
?>
<link rel="stylesheet" href="<?= asset_url('assets/css/cinema-tour.css') ?>?v=<?= (int) $cinema_css_ver ?>" />
<style>
/* .ar-tool-btn / .ar-toolbar / .ar-tool-select-wrap: ported from blog-freehold-vs-leasehold.css
   (not loaded on this page) for the Arabic-page link + Listen button + language picker. */
.ar-toolbar{display:flex;align-items:center;gap:14px;flex-wrap:wrap;padding:10px 18px;border-radius:999px;margin-top:10px}
.ar-tool-btn{display:inline-flex;align-items:center;gap:7px;border:1px solid var(--stroke);background:rgba(var(--tint-rgb),.07);color:var(--faint);border-radius:999px;padding:7px 15px;font-size:13px;font-weight:500;cursor:pointer;transition:color .22s ease,border-color .22s ease,background .22s ease,transform .18s ease,box-shadow .22s ease}
.ar-tool-btn:hover,.ar-tool-btn:focus-visible{color:var(--text);background:linear-gradient(145deg,color-mix(in srgb,var(--acc) 28%,transparent),color-mix(in srgb,var(--acc) 10%,transparent));border-color:var(--stroke-acc);transform:translateY(-1px);box-shadow:0 8px 20px rgba(var(--bg-rgb),.25)}
.ar-tool-btn svg{width:14px;height:14px;flex:none}
.ar-tool-btn.is-loading{opacity:.85}
.ar-tool-btn.is-loading svg{animation:ar-tool-pulse 1s ease-in-out infinite}
@keyframes ar-tool-pulse{0%,100%{opacity:1}50%{opacity:.35}}
.ar-divider{width:1px;height:20px;background:var(--stroke-acc);flex:none}
.ar-tool-select-wrap{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--stroke);background:rgba(var(--tint-rgb),.07);color:var(--faint);border-radius:999px;padding:7px 12px 7px 14px;cursor:pointer;transition:border-color .22s ease,background .22s ease}
.ar-tool-select-wrap:hover,.ar-tool-select-wrap:focus-within{border-color:var(--stroke-acc);background:rgba(var(--tint-rgb),.12)}
.ar-tool-select-wrap svg{width:14px;height:14px;flex:none;color:var(--acc)}
.ar-tool-select{border:none;background:transparent;color:var(--faint);font-size:13px;font-weight:500;cursor:pointer}
.ar-tool-select:focus-visible{outline:none}
</style>
<!-- ===== PROPERTY DETAIL ===== -->
<header class="pd-hero">
  <div class="wrap">
    <div class="crumbs" role="navigation" aria-label="Breadcrumb">
      <a href="<?= BASE_URL ?>">Home</a><span>/</span><a href="<?= BASE_URL ?>offplan-properties">Off
        Plans</a><span>/</span><span aria-current="page"><?= e($property['name']) ?></span>
    </div>
    <div class="pd-gal">
      <button type="button" class="pd-fav oc-fav" data-u="<?= e($property['slug']) ?>" aria-pressed="false"
        aria-label="Save <?= e($property['name']) ?> to your wishlist">♡</button>
      <button class="pg-main" data-g="0" aria-label="Open gallery">
        <img class="pd-hero-img" src="<?= e($main_photo_src) ?>" alt="<?= e($property['photos'][0]['title'] ?? $property['name']) ?>"
          width="<?= (int) $main_photo_dims['width'] ?>" height="<?= (int) $main_photo_dims['height'] ?>"
          fetchpriority="high" decoding="sync" loading="eager" />
      </button>
      <?php if ($property['side_photos']) { ?>
        <div class="pg-side">
          <?php foreach ($property['side_photos'] as $photo) {
            $side_dims = dre_image_dimensions($photo['src'], 600, 400); ?>
            <button data-g="<?= $photo['index'] ?>" aria-label="Open image <?= $photo['index'] + 1 ?>">
              <img src="<?= e($photo['src']) ?>" alt="<?= e($photo['title']) ?>" width="<?= (int) $side_dims['width'] ?>"
                height="<?= (int) $side_dims['height'] ?>"
                decoding="async" /><?= $photo['show_all'] ? '<span class="pg-more glass on-img">⤢ View all ' . count($property['photos']) . ' photos</span>' : '' ?>

            </button>
          <?php } ?>
        </div>
      <?php } ?>
      <div class="pd-title glass on-img">
        <!-- <div class="pt-tags"><?= $property['type'] !== '' ? '<span>' . e($property['type']) . '</span>' : '' ?><?= $property['handover'] !== '' ? '<span>Handover ' . e($property['handover']) . '</span>' : '' ?></div> -->
        <h1 class="serif"><?= $property['title_html'] ?></h1>

      </div>
      <ul class="pd-photos" id="pdPhotos" hidden="">
        <?php foreach ($property['photos'] as $photo) { ?>
          <li data-src="<?= e($photo['src']) ?>" data-title="<?= e($photo['title']) ?>"
            data-cap="<?= e($photo['title']) ?>"></li>
        <?php } ?>
      </ul>
    </div>
    <div class="ar-by">
      <div class="ar-toolbar glass acc-edge">
        <a class="ar-tool-btn" href="<?= BASE_URL ?>property/ar/<?= rawurlencode($property['slug']) ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
            <circle cx="12" cy="12" r="9"></circle>
            <path d="M3 12h18M12 3a14 14 0 010 18M12 3a14 14 0 000 18"></path>
          </svg><span>العربية</span>
        </a>
        <span class="ar-divider" aria-hidden="true"></span>
        <button type="button" class="ar-tool-btn" id="arListenBtn" aria-pressed="false"
          data-slug="<?= e($property['slug']) ?>" data-audio-endpoint="ajax/property-audio.php">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
            <path d="M11 5 6 9H3v6h3l5 4V5z"></path>
            <path d="M16 8a5 5 0 0 1 0 8M19 5a9 9 0 0 1 0 14"></path>
          </svg><span id="arListenLabel">Listen</span>
        </button>
        <label class="ar-tool-select-wrap" title="Listen language">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
            <circle cx="12" cy="12" r="9"></circle>
            <path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"></path>
          </svg>
          <select class="ar-tool-select" id="arListenLang" aria-label="Listen language">
            <option value="en-US">English</option>
            <option value="ar-SA">العربية</option>
            <option value="hi-IN">हिन्दी</option>
            <option value="ur-PK">اردو</option>
            <option value="fr-FR">Français</option>
            <option value="es-ES">Español</option>
            <option value="ru-RU">Русский</option>
          </select>
        </label>
        <?php if (!empty($ct_scenes)) { ?>
        <span class="ar-divider" aria-hidden="true"></span>
        <button type="button" class="ar-tool-btn ct-trigger" id="cinemaTourBtn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <rect x="2.5" y="5" width="19" height="14" rx="2.5"></rect>
            <polygon points="10 9 16 12 10 15 10 9" fill="currentColor" stroke="none"></polygon>
          </svg><span>Watch Film</span>
        </button>
        <?php } ?>
      </div>
    </div>
  </div>
</header>

<?php if (!empty($ct_scenes)) {
  $ct_brand_logo = '';
  if (!empty($header_details['header_logo'])) {
    $ct_brand_logo = dre_img(BASE_URL_IMG . 'header/' . $header_details['header_logo'], 300);
  } elseif (!empty($footer_info['footer_logo'])) {
    $ct_brand_logo = dre_img(BASE_URL_IMG . 'footer/' . $footer_info['footer_logo'], 300);
  } else {
    $ct_brand_logo = asset_url('assets/img/bee-sign.png');
  }
  $ct_brand_alt = !empty($header_details['header_logo_alt']) ? $header_details['header_logo_alt'] : 'DRE Real Estate logo';
?>
<dialog class="ct-modal" id="cinemaTourModal" aria-label="<?= e($property['name']) ?> property film">
  <div class="ct-shell">
    <div class="ct-topbar">
      <div class="ct-brand-line">
        <span class="ct-dot" aria-hidden="true"></span>
        <span>Private Screening<?= $property['location'] !== '' ? ' · ' . e($property['location']) : '' ?></span>
      </div>
      <div class="ct-top-actions">
        <label class="ct-lang-wrap" title="Tour narration language">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="13" height="13">
            <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"></path>
            <path d="M19 10v2a7 7 0 0 1-14 0v-2M12 19v3"></path>
          </svg>
          <select id="ctVoiceLang" aria-label="Narration language">
            <option value="en-US">English</option>
            <option value="ar-SA">العربية</option>
            <option value="hi-IN">हिन्दी</option>
            <option value="ur-PK">اردو</option>
            <option value="fr-FR">Français</option>
            <option value="es-ES">Español</option>
            <option value="ru-RU">Русский</option>
          </select>
        </label>
        <?php if (count($ct_scenes) >= 2) { ?>
        <button type="button" class="ct-dl-btn" id="ctDownloadBtn" title="Download Full HD MP4 film">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
            <path d="M12 3v12M7 10l5 5 5-5M4 21h16"></path>
          </svg><span id="ctDownloadLabel">Download MP4</span>
        </button>
        <?php } ?>
        <button type="button" class="ct-close" id="ctCloseBtn" aria-label="Close film">×</button>
      </div>
    </div>

    <div class="ct-stage" id="ctStage">
      <!-- Subtle Light Snowfall Overlay (crisp, transparent, zero blur) -->
      <canvas class="ct-particles" id="ctParticles" aria-hidden="true"></canvas>

      <div class="ct-media-box" id="ctMediaBox">
        <img class="ct-layer" id="ctLayerA" alt="" decoding="async" />
        <img class="ct-layer" id="ctLayerB" alt="" decoding="async" />
        <div class="ct-vignette" aria-hidden="true"></div>
        <div class="ct-letterbox ct-lb-top" aria-hidden="true"></div>
        <div class="ct-letterbox ct-lb-bot" aria-hidden="true"></div>
        <div class="ct-flash" id="ctFlash" aria-hidden="true"></div>

        <div class="ct-hud-top">
          <div class="ct-counter">
            <b id="ctCounterIdx">01</b> / <span id="ctCounterTotal">01</span>
            <span class="ct-counter-line" aria-hidden="true"></span>
            <span id="ctCounterLabel">Gallery</span>
          </div>
          <img class="ct-watermark" src="<?= e($ct_brand_logo) ?>" alt="<?= e($ct_brand_alt) ?>" />
        </div>

        <div class="ct-pause-flash" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="currentColor" width="24" height="24">
            <polygon points="8 5 19 12 8 19 8 5"></polygon>
          </svg>
        </div>
      </div>

      <div class="ct-caption" id="ctCaption">
        <span class="ct-cap-eyebrow" id="ctCapEyebrow"></span>
        <h3 class="serif ct-cap-title" id="ctCapTitle"></h3>
        <p class="ct-cap-sub" id="ctCapSub"></p>
      </div>

      <div class="ct-subtitle" id="ctSubtitle" aria-live="polite"></div>

      <!-- Opening Title Curtain -->
      <div class="ct-intro" id="ctIntro">
        <?php if (!empty($property['logo'])) { ?>
          <img class="ct-intro-logo" src="<?= e($property['logo']) ?>" alt="<?= e($property['developer'] ?: $property['name']) ?>" />
        <?php } ?>
        <span class="ct-intro-eyebrow">Private Screening<?= $property['location'] !== '' ? ' · ' . e($property['location']) : '' ?></span>
        <div class="ct-intro-rule" aria-hidden="true"></div>
        <h2 class="serif"><?= e($property['name']) ?></h2>
        <p><?= e(implode(' · ', array_filter([$property['developer'] !== '' ? 'By ' . $property['developer'] : '', $property['type']]))) ?></p>
      </div>

      <!-- Signature Closing CTA Card -->
      <div class="ct-outro" id="ctOutro">
        <img class="ct-outro-logo" src="<?= e($ct_brand_logo) ?>" alt="<?= e($ct_brand_alt) ?>" />
        <span class="eyebrow">Curated &amp; Represented by DRE Homes</span>
        <h3 class="serif"><?= e($property['name']) ?></h3>
        <p>This residence is thoughtfully represented and guided by DRE Homes — from your first private viewing to handover and beyond.</p>
        <div class="ct-outro-ctas">
          <a class="btn btn-gold" href="<?= e($property['whatsapp']) ?>" target="_blank" rel="noopener">WhatsApp Specialist</a>
          <button type="button" class="btn btn-glass" id="ctEnquireBtn">Book Private Viewing</button>
        </div>
        <button type="button" class="ct-replay-link" id="ctReplayBtn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="14" height="14">
            <path d="M3 12a9 9 0 1 0 3-6.7L3 8"></path>
            <path d="M3 3v5h5"></path>
          </svg>Replay Film
        </button>
      </div>

      <div class="ct-toast" id="ctToast" role="status" aria-live="polite"></div>

      <!-- Interactive Room Filmstrip Preview Drawer -->
      <div class="ct-filmstrip" id="ctFilmstrip" role="list" aria-label="Tour scenes" hidden></div>

      <!-- Minimalist Bottom Cinema Controls -->
      <div class="ct-controls">
        <div class="ct-chapters" id="ctChapters" role="group" aria-label="Film chapters"></div>
        <div class="ct-bar-row">
          <div class="ct-bar-group">
            <button type="button" class="ct-ctrl" id="ctPrevBtn" aria-label="Previous scene">
              <svg viewBox="0 0 24 24" fill="currentColor"><polygon points="19 20 9 12 19 4 19 20"></polygon><rect x="5" y="4" width="2" height="16"></rect></svg>
            </button>
            <button type="button" class="ct-ctrl" id="ctPlayBtn" aria-label="Pause film">
              <svg id="ctPlayIcon" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="4" width="4" height="16" rx="1"></rect><rect x="14" y="4" width="4" height="16" rx="1"></rect></svg>
            </button>
            <button type="button" class="ct-ctrl" id="ctNextBtn" aria-label="Next scene">
              <svg viewBox="0 0 24 24" fill="currentColor"><polygon points="5 4 15 12 5 20 5 4"></polygon><rect x="17" y="4" width="2" height="16"></rect></svg>
            </button>
            <span class="ct-time" id="ctTime">0:00 / 0:00</span>
          </div>
          <div class="ct-bar-group">
            <button type="button" class="ct-ctrl" id="ctStripBtn" aria-label="Toggle scene thumbnails" aria-pressed="false" title="Browse scenes">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="7" height="6" rx="1"></rect><rect x="14" y="5" width="7" height="6" rx="1"></rect><rect x="3" y="13" width="7" height="6" rx="1"></rect><rect x="14" y="13" width="7" height="6" rx="1"></rect></svg>
            </button>
            <button type="button" class="ct-ctrl ct-sound-btn" id="ctMuteBtn" aria-label="Mute sound and voiceover" aria-pressed="false">
              <svg id="ctMuteIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M11 5 6 9H3v6h3l5 4V5z"></path><path d="M15.5 8.5a5 5 0 0 1 0 7M19 5a9.5 9.5 0 0 1 0 14"></path></svg>
              <span class="ct-eq" aria-hidden="true"><i></i><i></i><i></i></span>
            </button>
            <button type="button" class="ct-ctrl" id="ctFsBtn" aria-label="Toggle fullscreen">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"></path></svg>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</dialog>
<script type="application/json" id="cinemaTourData"><?= json_encode($cinema_tour_payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= asset_url('assets/js/cinema-tour.js') ?>?v=<?= (int) $cinema_js_ver ?>" defer></script>
<?php } ?>

<section class="pd-body">
  <div class="wrap pd-grid">
    <div class="pd-main" id="arBody">
      <?php
      $faq_items = !empty($property['faqs']) ? $property['faqs'] : array_values(array_filter([
        $property['location'] !== '' ? [
          'q' => 'Where is ' . $property['name'] . ' located?',
          'a' => $property['name'] . ' is located in ' . $property['place'] . '.',
        ] : null,
        $property['bedrooms'] !== '' || $property['type'] !== '' ? [
          'q' => 'What types of units are available at ' . $property['name'] . '?',
          'a' => $property['name'] . ' offers ' . ($property['bedrooms'] ? $property['bedrooms'] : ($property['type'] ?: 'luxury residences')) . ($property['price'] ? ', starting from ' . $property['price_label'] : '') . '.',
        ] : null,
        $property['developer'] !== '' ? [
          'q' => 'Who is the developer of ' . $property['name'] . '?',
          'a' => $property['name'] . ' is developed by ' . $property['developer'] . '.',
        ] : null,
        !empty($property['amenities']) ? [
          'q' => 'What amenities are available to residents?',
          'a' => 'Residents can enjoy amenities including ' . implode(', ', array_slice(array_column($property['amenities'], 'name'), 0, 5)) . (count($property['amenities']) > 5 ? ', and more.' : '.'),
        ] : null,
        [
          'q' => 'How can I enquire or download the brochure and payment plan?',
          'a' => 'You can submit the enquiry form below or use the Brochure, Payment Plan, and Floor Plan buttons to receive full project details from a DRE off-plan specialist.',
        ],
      ]));
      $nav_sections = [];
      foreach ($property['sections'] as $sid => $slabel) {
        if ($sid === 'enquire' && !empty($faq_items)) {
          $nav_sections['faq'] = 'FAQ';
        }
        $nav_sections[$sid] = $slabel;
      }
      ?>
      <div class="pd-tabs glass" id="pdTabs">
        <?php foreach ($nav_sections as $id => $label) { ?>
          <a href="#<?= $id ?>" <?= $id === array_key_first($nav_sections) ? ' class="on"' : '' ?>><?= $label ?></a>
        <?php } ?>
      </div>

      <!-- <div class="facts reveal">
            <div class="glass"><small>Starting from</small><b><?= $property['price'] ? e($property['price_label']) : 'Price on request' ?></b></div>
<?php if ($property['bedrooms'] !== '') { ?>
            <div class="glass"><small>Bedrooms</small><b><?= e($property['bedrooms']) ?></b></div>
<?php } ?>
<?php if ($property['payment_plan'] !== '') { ?>
            <div class="glass"><small>Payment plan</small><b><?= e($property['payment_plan']) ?></b></div>
<?php } elseif ($property['handover'] !== '') { ?>
            <div class="glass"><small>Handover</small><b><?= e($property['handover']) ?></b></div>
<?php } ?>
<?php if ($property['developer'] !== '') { ?>
            <div class="glass"><small>Developer</small><b><?= e($property['developer']) ?></b></div>
<?php } ?>
          </div> -->

      <?php if ($property['overview']) { ?>
        <article id="overview" class="pd-sec reveal">
          <span class="eyebrow">Property Overview</span>
          <h2 class="serif"><?= $property['overview_title_html'] ?></h2>
          <div class="lead"><?= $property['overview_first_html'] ?></div>
          <?php if ($property['overview_rest_html'] !== '') { ?>
            <div class="more-txt lead" id="ovMore">
              <?= $property['overview_rest_html'] ?>
            </div>
            <button class="rm" data-t="ovMore">Read more ↓</button>
          <?php } ?>
        </article>
      <?php } ?>

      <?php if (isset($property['sections']['amenities'])) { ?>
        <article id="amenities" class="pd-sec reveal">
          <span class="eyebrow">Property Amenities</span>
          <h2 class="serif">Designed for <em class="gold-text">better living.</em></h2>
          <?php if ($property['amenities']) { ?>
            <div class="am-grid">
              <?php foreach ($property['amenities'] as $a) { ?>
                <div class="am glass">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                    stroke-linejoin="round"><?= $a['icon'] ?></svg><span><?= e($a['name']) ?></span>
                </div>
              <?php } ?>
            </div>
          <?php } ?>
          <?php foreach ($property['amenities_text'] as $p) { ?>
            <p class="lead"><?= e($p) ?></p>
          <?php } ?>
        </article>
      <?php } ?>

      <?php if (isset($property['sections']['location'])) { ?>
        <article id="location" class="pd-sec reveal">
          <span class="eyebrow">Property Location</span>
          <h2 class="serif">At the heart of <em class="gold-text"><?= e($property['location'] ?: 'the UAE') ?>.</em></h2>
          <?php foreach ($property['location_text'] as $p) { ?>
            <p class="lead"><?= e($p) ?></p>
          <?php } ?>
          <?php if ($property['map_url'] || $property['location_img']) { ?>
            <div class="loc-grid">
              <?php if ($property['map_url']) { ?>
                <div class="map-wrap glass" id="mapWrap">
                  <iframe src="<?= e($property['map_url']) ?>" referrerpolicy="no-referrer-when-downgrade" allowfullscreen
                    title="<?= e($property['name']) ?> location map"></iframe>
                </div>
              <?php } ?>
              <?php if ($property['location_img']) {
                $loc_dims = dre_image_dimensions($property['location_img'], 800, 460); ?>
                <button class="loc-img" aria-label="Open location map">
                  <img src="<?= e($property['location_img']) ?>" alt="<?= e($property['name']) ?> location map"
                    width="<?= (int) $loc_dims['width'] ?>" height="<?= (int) $loc_dims['height'] ?>" loading="lazy"
                    decoding="async" />
                </button>
              <?php } ?>
            </div>
          <?php } ?>
        </article>
      <?php } ?>

      <?php if (isset($property['sections']['masterplan'])) { ?>
        <article id="masterplan" class="pd-sec reveal">
          <span class="eyebrow">Property Masterplan</span>
          <h2 class="serif">Designed to <em class="gold-text">blend in.</em></h2>
          <?php if ($property['masterplan_img']) {
            $mp_dims = dre_image_dimensions($property['masterplan_img'], 1000, 520); ?>
            <button class="mp-img" aria-label="Open masterplan">
              <img src="<?= e($property['masterplan_img']) ?>" alt="<?= e($property['name']) ?> masterplan"
                width="<?= (int) $mp_dims['width'] ?>" height="<?= (int) $mp_dims['height'] ?>" loading="lazy"
                decoding="async" /><span class="glass on-img">⤢ Zoom</span>
            </button>
          <?php } ?>
          <?php foreach ($property['masterplan_text'] as $p) { ?>
            <p class="lead"><?= e($p) ?></p>
          <?php } ?>
        </article>
      <?php } ?>

      <?php if (isset($property['sections']['mortgage'])) { ?>
        <article id="mortgage" class="pd-sec reveal">
          <span class="eyebrow">Mortgage estimate</span>
          <h2 class="serif">What could you <em class="gold-text">pay monthly?</em></h2>
          <div class="mort glass">
            <div class="mg-in">
              <label><span>Property price</span>
                <div class="mv"><span>AED</span><input id="mPrice" inputmode="numeric"
                    value="<?= $property['price'] ? number_format($property['price']) : '1,000,000' ?>" /></div>
              </label>
              <label><span>Down payment <b id="mDpV">20%</b></span><input type="range" id="mDp" min="20" max="80" step="5"
                  value="20" /></label>
              <label><span>Interest rate <b id="mRtV">4.5%</b></span><input type="range" id="mRt" min="2" max="9"
                  step="0.1" value="4.5" /></label>
              <label><span>Loan term <b id="mYrV">25 years</b></span><input type="range" id="mYr" min="5" max="25"
                  step="1" value="25" /></label>
            </div>
            <div class="m-out">
              <small>Estimated monthly payment</small>
              <div class="m-big " id="mOut">—</div>
              <ul>
                <li><span>Loan amount</span><b id="mLoan">—</b></li>
                <li><span>Down payment</span><b id="mDown">—</b></li>
                <li><span>Total interest</span><b id="mInt">—</b></li>
              </ul>
              <p>Indicative only — excludes DLD fees and bank charges. Our mortgage advisors can get you a pre-approval.
              </p>
              <a class="btn btn-glass" href="<?= page_link('mortgage-advisory') ?>">Talk to a mortgage advisor →</a>
            </div>
          </div>
        </article>
      <?php } ?>

      <?php if (!empty($faq_items)) { ?>
        <article id="faq" class="pd-sec reveal">
          <span class="eyebrow">Frequently Asked Question</span>
          <h2 class="serif">Your Questions, <em class="gold-text">Answered.</em></h2>
          <div class="dre-faq-section">
            <div class="dre-faq-container">
              <div class="dre-faq-list">
                <?php foreach ($faq_items as $fq) { ?>
                  <details class="dre-faq-item">
                    <summary>
                      <span><?= e($fq['q']) ?></span>
                      <span class="dre-faq-icon"></span>
                    </summary>
                    <div class="dre-faq-answer"><?= nl2br(e($fq['a'])) ?></div>
                  </details>
                <?php } ?>
              </div>
            </div>
          </div>
        </article>
      <?php } ?>

      <span id="contact" aria-hidden="true"></span>
      <article id="enquire" class="pd-sec reveal pd-sec-n">
        <div class="enq glass acc-edge">
          <div>
            <span class="eyebrow">Need more details?</span>
            <h2 class="serif">Let’s <em class="gold-text">talk.</em></h2>
            <p class="lead">Floor plans, availability and the latest payment plan — sent to you by a DRE off-plan
              specialist.</p>
          </div>
          <form class="form" id="ctaForm" novalidate="">
            <input name="name" placeholder="Your name" autocomplete="name" required="" />
            <input id="ctaPhone" name="phone" type="tel" placeholder="Your phone" autocomplete="tel" required="" />
            <input type="hidden" name="phone_full" id="ctaPhoneFull" />
            <div class="err" id="ctaPhoneErr" role="alert">Please enter a valid phone number.</div>
            <input name="email" type="email" placeholder="Your email" autocomplete="email" />
            <input name="message" placeholder="Your message" value="I'm interested in <?= e($property['name']) ?>." />
            <input type="hidden" name="prop_name" value="<?= e($property['name']) ?>" />
            <input type="hidden" name="prop_location" value="<?= e($property['location']) ?>" />
            <input type="hidden" name="prop_bedroom"
              value="<?= e($property['bedrooms_list'] ?: $property['bedrooms']) ?>" />
            <input type="hidden" name="developer" value="<?= e($property['developer']) ?>" />
            <input type="hidden" name="download_type" value="Property Enquiry Form" />
            <input type="hidden" name="page_url" value="<?= e($property['url']) ?>" />
            <div class="err" id="ctaFormErr" role="alert"></div>
            <button class="btn btn-gold" style="justify-content: center">Send enquiry</button>
          </form>
        </div>
      </article>
    </div>

    <aside class="pd-side">
      <div class="side-card glass acc-edge">
        <?php if ($property['logo']) {
          $logo_dims = dre_image_dimensions($property['logo'], 200, 56); ?>
          <img class="dev-logo" src="<?= e($property['logo']) ?>" alt="<?= e($property['name']) ?> logo"
            width="<?= (int) $logo_dims['width'] ?>" height="<?= (int) $logo_dims['height'] ?>" decoding="async" />
        <?php } ?>
        <small>Starting from</small>
        <div class="sc-price "><?= $property['price'] ? e($property['price_label']) : 'Price on request' ?></div>
        <ul class="sc-facts">
          <?php if ($property['developer'] !== '') { ?>
            <li>
              <span>Developer</span><?= $property['developer_url'] ? '<a href="' . e($property['developer_url']) . '">' . e($property['developer']) . ' </a>' : '<b>' . e($property['developer']) . '</b>' ?>
            </li>
          <?php } ?>
          <?php if ($property['location'] !== '') { ?>
            <li><span>Location</span><b><?= e($property['location']) ?></b></li>
          <?php } ?>
          <?php if ($property['type'] !== '') { ?>
            <li><span>Type</span><b><?= e($property['type']) ?></b></li>
          <?php } ?>
          <?php if ($property['bedrooms_list'] !== '') { ?>
            <li><span>Bedrooms</span><b><?= e($property['bedrooms_list']) ?></b></li>
          <?php } ?>
          <?php if ($property['handover'] !== '') { ?>
            <li><span>Handover</span><b><?= e($property['handover']) ?></b></li>
          <?php } ?>
          <?php if ($property['payment_plan'] !== '') { ?>
            <li><span>Payment plan</span><b><?= e($property['payment_plan']) ?></b></li>
          <?php } ?>
        </ul>
        <?php
        $has_brochure = true;
        $has_payplan = !empty($property['payplan_url']) || $property['payment_plan'] !== '';
        $has_floorplan = !empty($property['floorplan_url']);
        $dl_count = ($has_brochure ? 1 : 0) + ($has_payplan ? 1 : 0) + ($has_floorplan ? 1 : 0);
        if ($dl_count > 0) { ?>
          <div class="sc-dl" <?= $dl_count === 1 ? ' style="grid-template-columns:1fr"' : '' ?>>
            <?php if ($has_brochure) { ?>
              <button type="button" class="btn btn-gold" data-dl="Brochure" <?= !empty($property['brochure_url']) ? ' data-file="' . e($property['brochure_url']) . '"' : '' ?>>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                  <path d="M12 3v12M7 10l5 5 5-5M4 21h16"></path>
                </svg>Brochure
              </button>
            <?php } ?>
            <?php if ($has_payplan) { ?>
              <button type="button" class="btn btn-glass" data-dl="Payment Plan" <?= !empty($property['payplan_url']) ? ' data-file="' . e($property['payplan_url']) . '"' : '' ?>>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                  <path d="M12 3v12M7 10l5 5 5-5M4 21h16"></path>
                </svg>Payment plan
              </button>
            <?php } ?>
            <?php if ($has_floorplan) { ?>
              <button type="button" class="btn btn-glass" data-dl="Floor Plan"
                data-file="<?= e($property['floorplan_url']) ?>" <?= $dl_count === 3 ? ' style="grid-column:1 / -1"' : '' ?>>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                  <path d="M12 3v12M7 10l5 5 5-5M4 21h16"></path>
                </svg>Floor plan
              </button>
            <?php } ?>
          </div>
        <?php } ?>
        <div class="sc-ct">
          <a class="btn btn-glass sc-wa" href="<?= e($property['whatsapp']) ?>" target="_blank" rel="noopener"><svg
              viewBox="0 0 24 24" fill="currentColor">
              <path
                d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm4.5 12.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 01-3.3-2.9c-.3-.4.3-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.4.1-.6.3-.2.2-.8.8-.8 2s.8 2.3.9 2.5c.1.2 1.6 2.5 4 3.5 1.5.6 2.1.7 2.8.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.1-1.2l-.4-.2z">
              </path>
            </svg>WhatsApp</a>
          <button class="btn btn-glass" id="pdVideo">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="16" height="16">
              <rect x="2.5" y="6" width="13" height="12" rx="3"></rect>
              <path d="M15.5 10.5l6-3.5v10l-6-3.5z"></path>
            </svg>Video call
          </button>
        </div>
        <a class="sc-call"
          href="tel:<?= e(preg_replace('/[^0-9+]/', '', $footer_info['footer_contact_number'] ?? '80037373')) ?>">Or
          call <b><?= e($footer_info['footer_contact_number'] ?? '800 37373') ?></b></a>
      </div>
    </aside>
  </div>
</section>

<?php if ($property['similar']) { ?>
  <section id="similar" style="padding-top: 40px">
    <div class="wrap">
      <div class="head-row reveal">
        <div>
          <span class="eyebrow">More like this</span>
          <h2 class="serif">More from <em class="gold-text"><?= e($property['developer_short']) ?></em></h2>
        </div>
        <div class="car-nav">
          <button id="simPrev" aria-label="Previous">←</button><button id="simNext" aria-label="Next">→</button>
        </div>
      </div>
      <div class="sim-track" id="simTrack">
        <?php foreach ($property['similar'] as $s) {
          $sim_dims = dre_image_dimensions($s['img'], 480, 360); ?>
          <article class="oc sim">
            <a class="oc-img" href="<?= e($s['url']) ?>"><img src="<?= e($s['img']) ?>" alt="<?= e($s['name']) ?>"
                width="<?= (int) $sim_dims['width'] ?>" height="<?= (int) $sim_dims['height'] ?>" loading="lazy"
                decoding="async" /><span
                class="badge"><?= e($s['badge']) ?></span><?= $s['location'] !== '' ? '<span class="oc-loc"><svg viewBox="0 0 24 24" fill="currentColor" width="14" height="14"><path d="M12 2a7 7 0 00-7 7c0 5.3 7 13 7 13s7-7.7 7-13a7 7 0 00-7-7zm0 9.5A2.5 2.5 0 1112 6.5a2.5 2.5 0 010 5z"></path></svg>' . e($s['location']) . '</span>' : '' ?></a>
            <div class="oc-b">
              <span class="oc-dev">By <?= e($property['developer']) ?></span>
              <h3><a href="<?= e($s['url']) ?>"><?= e($s['name']) ?></a></h3>
              <div class="oc-meta">
                <div><small>Bedrooms</small><b><?= e($s['beds']) ?></b></div>
                <div class="pr" style="text-align: right"><small>Starting
                    price</small><b><?= $s['price'] !== '' ? e($s['price']) : '<em>Price on request</em>' ?></b></div>
              </div>
            </div>
          </article>
        <?php } ?>
      </div>
    </div>
  </section>
<?php } ?>

<!-- Lightbox -->
<dialog class="lb" id="lb" aria-label="Photo gallery">
  <button class="lb-x" id="lbX" aria-label="Close">×</button><button class="lb-n lb-p" id="lbP"
    aria-label="Previous">←</button><img id="lbImg" alt="" /><button class="lb-n lb-nx" id="lbN"
    aria-label="Next">→</button>
  <p id="lbC"></p>
</dialog>

<!-- Download modal -->
<dialog class="dl glass" id="dl" aria-label="Download">
  <form class="form" id="dlForm" data-done="A DRE off-plan specialist will send it to you shortly." novalidate="">
    <button type="button" class="sv-x" id="dlX" aria-label="Close">×</button>
    <div class="dl-fields" id="dlFields">
      <span class="eyebrow" id="dlEy">Download</span>
      <h2 class="serif">Get the <em class="gold-text" id="dlT">brochure</em></h2>
      <p class="lead">
        <?= e($property['name']) ?><?= $property['developer'] !== '' ? ' · ' . e($property['developer']) : '' ?></p>
      <input name="name" placeholder="Your name" autocomplete="name" required="" />
      <input id="dlPhone" name="phone" type="tel" placeholder="Your phone" autocomplete="tel" required="" />
      <input type="hidden" name="phone_full" id="dlPhoneFull" />
      <div class="err" id="dlPhoneErr" role="alert">Please enter a valid phone number.</div>
      <input name="email" type="email" placeholder="Your email" autocomplete="email" required="" />
      <div class="err" id="dlFormErr" role="alert"></div>
      <input type="hidden" name="item" id="dlItem" value="Brochure" />
      <input type="hidden" name="project" value="<?= e($property['name']) ?>" />
      <input type="hidden" name="prop_location" value="<?= e($property['location']) ?>" />
      <input type="hidden" name="prop_bedroom" value="<?= e($property['bedrooms_list'] ?: $property['bedrooms']) ?>" />
      <input type="hidden" name="developer" value="<?= e($property['developer']) ?>" />
      <input type="hidden" name="page_url" value="<?= e($property['url']) ?>" />
      <button type="submit" class="btn btn-gold" style="justify-content: center">Send it to me</button>
    </div>
    <div class="dl-done" id="dlDone" hidden></div>
  </form>
</dialog>

<?php include('common/footer.php'); ?>