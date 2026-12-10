<?php
include('db/config.php');
$meta_tags = select_row("tbl_tags", "id=7 and is_active=1");

// Hero media: resolve Desktop View and optional Mobile View (Preloader Image, Video, Image)
$hero = ['desktop' => null, 'tablet' => null, 'mobile' => null];
foreach (select_all('tbl_hero_section', 'is_active=1 ORDER BY display_order ASC, id ASC') as $row) {
  $hero[$row['img_screen_size']] = $row;
}
$hero_media_url = function ($rel) {
  $rel = trim((string) $rel);
  if ($rel === '') {
    return '';
  }
  return BASE_URL_IMG . implode('/', array_map('rawurlencode', explode('/', $rel)));
};
$hero_resolve_slot = function ($row) use ($hero_media_url) {
  if (!$row) {
    return ['mode' => 'image', 'preloader' => '', 'image' => '', 'video' => ''];
  }
  $mode = ($row['media_type'] ?? 'video') === 'image' ? 'image' : 'video';
  $legacy = trim((string) ($row['media_path'] ?? ''));
  $video = trim((string) ($row['video_path'] ?? ''));
  if ($video === '' && $mode === 'video' && $legacy !== '') {
    $video = $legacy;
  }
  $image = trim((string) ($row['image_path'] ?? ''));
  if ($image === '' && $mode === 'image' && $legacy !== '') {
    $image = $legacy;
  }
  $preloader = trim((string) ($row['preloader_image'] ?? ''));
  if ($preloader === '' && $video !== '') {
    $legacy_poster = preg_replace('/(\.web)?\.[^.]+$/', '.poster.jpg', $video);
    if ($legacy_poster !== '' && is_file(__DIR__ . '/admin_nsrdwsc/assets/media/' . $legacy_poster)) {
      $preloader = $legacy_poster;
    }
  }
  return [
    'mode' => $mode,
    'preloader' => $hero_media_url($preloader),
    'image' => $hero_media_url($image),
    'video' => $hero_media_url($video),
  ];
};
$desktop_slot = $hero_resolve_slot($hero['desktop'] ?? null);
$mobile_raw_slot = !empty($hero['mobile']) ? $hero_resolve_slot($hero['mobile']) : null;

$desktop_mode = ($desktop_slot['mode'] === 'video' && $desktop_slot['video'] !== '') ? 'video' : 'image';
$desktop_video_url = $desktop_mode === 'video' ? $desktop_slot['video'] : '';
$fallback_hero_img = BASE_URL . 'images/home-sec/offplan-property.jpg';
$desktop_bg_raw = $desktop_mode === 'image'
  ? ($desktop_slot['image'] ?: ($desktop_slot['preloader'] ?: $fallback_hero_img))
  : ($desktop_slot['preloader'] ?: ($desktop_slot['image'] ?: $fallback_hero_img));
$hero_img_desktop = dre_img($desktop_bg_raw, 1600);
$desktop_poster_url = $desktop_slot['preloader'] !== '' ? dre_img($desktop_slot['preloader'], 1600) : $hero_img_desktop;

if ($mobile_raw_slot !== null) {
  $mobile_mode = ($mobile_raw_slot['mode'] === 'video' && $mobile_raw_slot['video'] !== '') ? 'video' : 'image';
  $mobile_video_url = $mobile_mode === 'video' ? $mobile_raw_slot['video'] : '';
  $mobile_bg_raw = $mobile_mode === 'image'
    ? ($mobile_raw_slot['image'] ?: ($mobile_raw_slot['preloader'] ?: $desktop_bg_raw))
    : ($mobile_raw_slot['preloader'] ?: ($mobile_raw_slot['image'] ?: $desktop_bg_raw));
  $hero_img_mobile = dre_img($mobile_bg_raw, 768);
  $mobile_poster_url = $mobile_raw_slot['preloader'] !== '' ? dre_img($mobile_raw_slot['preloader'], 768) : $hero_img_mobile;
} else {
  $mobile_mode = $desktop_mode;
  $mobile_video_url = $desktop_video_url;
  $hero_img_mobile = dre_img($desktop_bg_raw, 768);
  $mobile_poster_url = $desktop_slot['preloader'] !== '' ? dre_img($desktop_slot['preloader'], 768) : $hero_img_mobile;
}
$has_hero_video = ($desktop_mode === 'video' && $desktop_video_url !== '') || ($mobile_mode === 'video' && $mobile_video_url !== '');

// Hero search: popular locations shown before typing (the box also calls
// ajax/hero-location-suggestions.php live as the visitor types further).
$hero_locations = [];
$res = mysqli_query($conn, "SELECT c.comm_heading, c.comm_location, COUNT(p.prj_id) AS proj_count
  FROM tbl_community c
  LEFT JOIN tbl_proj p ON p.prj_comm_id = c.comm_id AND p.is_active = '1'
  WHERE c.is_active = '1'
  GROUP BY c.comm_id
  ORDER BY proj_count DESC, c.comm_heading ASC
  LIMIT 12");
while ($res && $row = mysqli_fetch_assoc($res)) {
  $hero_locations[] = $row;
}

// Hot property launches, with their community and emirate (the hero project below is never one of these)
$home_projects = [];
$res = mysqli_query($conn, "SELECT p.*, c.comm_location FROM tbl_proj p
  LEFT JOIN tbl_community c ON c.comm_id = p.prj_comm_id
  WHERE p.proj_showonhomepage=1 AND p.is_active=1 AND p.is_home_hero<>'1'
  ORDER BY p.home_card_order_no IS NULL, p.home_card_order_no ASC");
while ($res && $row = mysqli_fetch_assoc($res)) {
  $home_projects[] = $row;
}

// The one project featured in the homepage hero banner. Admin > Manage Projects > Homepage hero banner.
// Falls back to the first hot-launch card until a hero project is picked there.
$hero_row = select_row('tbl_proj', "is_home_hero='1' AND is_active='1'");
if ($hero_row) {
  $hero_comm = (int) $hero_row['prj_comm_id'] > 0 ? select_row('tbl_community', 'comm_id=' . (int) $hero_row['prj_comm_id']) : [];
  $hero_row['comm_location'] = $hero_comm['comm_location'] ?? '';
  $home_projects[] = $hero_row;
}
foreach ($home_projects as &$p) {
  $p['card_name'] = !empty($p['proj_name_on_card']) ? $p['proj_name_on_card'] : $p['proj_name'];
  $p['card_city'] = !empty($p['emirate']) ? $p['emirate'] : (!empty($p['comm_location']) ? $p['comm_location'] : 'Dubai');
  $loc = trim($p['proj_location']);
  $p['card_loc'] = ($loc === '' ? $p['card_city'] : (stripos($loc, $p['card_city']) === false ? $loc . ', ' . $p['card_city'] : $loc));
  $p['card_price'] = (is_numeric($p['proj_price']) && $p['proj_price'] != 0) ? 'AED ' . number_format($p['proj_price']) : 'On request';
  $p['card_handover'] = trim(preg_replace('/^\s*handover\s*:?\s*/i', '', (string) $p['proj_handover']));
  if ($p['card_handover'] === '')
    $p['card_handover'] = '—';
  $p['card_img'] = dre_img(!empty($p['home_card_img'])
    ? BASE_URL_IMG . 'project/home-card-img/' . $p['home_card_img']
    : BASE_URL_IMG . 'project/thumb/' . explode(',', $p['prj_thumb_img'])[0], !empty($p['is_home_hero']) && $p['is_home_hero'] == '1' ? 800 : 600);
  $p['card_url'] = BASE_URL . 'property/' . rawurlencode(trim((string) $p['proj_slug']));
}
unset($p);
$hero_project = $hero_row ? array_pop($home_projects) : ($home_projects[0] ?? null);

// Signature neighbourhoods: the grid holds 5 tiles, the first one is tall
$home_comms = select_all('tbl_community', 'comm_showonhomepage=1 AND is_active=1');
$comm_counts = [];
$cnt_res = mysqli_query($conn, "SELECT prj_comm_id, COUNT(*) AS cnt FROM tbl_proj WHERE is_active=1 GROUP BY prj_comm_id");
while ($cnt_res && $cnt_row = mysqli_fetch_assoc($cnt_res)) {
  $comm_counts[(int) $cnt_row['prj_comm_id']] = (int) $cnt_row['cnt'];
}
foreach ($home_comms as &$c) {
  $c['proj_count'] = $comm_counts[(int) $c['comm_id']] ?? 0;
}
unset($c);
usort($home_comms, fn($a, $b) => $b['proj_count'] <=> $a['proj_count']);
$home_comms = array_slice($home_comms, 0, 5);

$home_counters = select_all('tbl_abt_counter', 'is_active=1 ORDER BY abt_countr_id DESC');
$home_devs = select_all('tbl_developer', 'dev_showonhomepage=1 AND is_active=1 ORDER BY dev_order_no ASC');
$insta_items = select_all('tbl_instagram_content', 'is_active=1 ORDER BY display_order ASC');

$home_critical_css = implode('', [
  ':root{--font:"Giga Sans",Urbanist,system-ui,sans-serif;--r:26px;--blur:blur(22px) saturate(150%);--dev-filter:brightness(0) invert(1);--bg:#5f574c;--bg-rgb:95,87,76;--fg-rgb:248,246,242;--tint-rgb:255,255,255;--m:.74;--f:.5;--acc:#E8C9A8;--acc-2:#F5E9DC;--acc-3:#DCC5A9;--btn:#ab7752;--btn-fg:#fff;--logo:#fff;--o1:#ab7752;--o2:#ab9889;--o3:#3e3931;--orb:.5;--shadow:rgba(30,26,20,.35);--text:rgb(var(--fg-rgb));--muted:rgba(var(--fg-rgb),var(--m));--faint:rgba(var(--fg-rgb),.8);--stroke:rgba(var(--tint-rgb),.22);--stroke-acc:color-mix(in srgb,var(--acc) 55%,transparent)}',
  'html[data-mode="night"]{--bg:#14110e;--bg-rgb:20,17,14;--fg-rgb:244,239,233;--acc:#bfab95;--orb:.32;--shadow:rgba(0,0,0,.55)}',
  '*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}',
  'body{font:400 16px/1.6 var(--font);background:var(--bg);color:var(--text);-webkit-font-smoothing:antialiased;overflow-x:hidden}',
  'a{color:inherit;text-decoration:none}button{font:inherit;color:inherit}',
  '.wrap{max-width:1280px;margin:0 auto;padding:0 28px}',
  '.ambient{position:fixed;inset:0;z-index:-1;overflow:hidden;background:var(--bg)}',
  '.glass{background:linear-gradient(145deg,rgba(var(--tint-rgb),.16),rgba(var(--tint-rgb),.04)),rgba(var(--bg-rgb),.22);backdrop-filter:var(--blur);-webkit-backdrop-filter:var(--blur);border:1px solid var(--stroke);border-radius:var(--r);box-shadow:inset 0 1px 0 rgba(255,255,255,.28),0 30px 80px var(--shadow);position:relative}',
  '.glass.acc-edge{border-color:var(--stroke-acc)}',
  '.serif{font-family:var(--font);font-weight:200;letter-spacing:-.025em}',
  '.gold-text{background:linear-gradient(100deg,var(--acc-3),var(--acc-2) 50%,var(--acc) 75%,var(--acc-3));-webkit-background-clip:text;background-clip:text;color:transparent}',
  '.btn{display:inline-flex;align-items:center;gap:12px;padding:10px 18px;border-radius:999px;font-weight:600;font-size:12.5px;letter-spacing:.1em;text-transform:uppercase;border:1px solid transparent;cursor:pointer}',
  '.btn-gold{background:var(--btn);color:var(--btn-fg);box-shadow:0 10px 30px var(--shadow)}',
  'nav{position:fixed;top:18px;left:0;right:0;z-index:50}',
  '.nav-in{display:flex;align-items:center;justify-content:space-between;height:68px;padding:0 14px 0 26px;border-radius:999px}',
  '.brand{display:flex;align-items:center;gap:14px}.brand .sep{width:1px;height:28px;background:var(--stroke)}',
  '.logo{display:flex;align-items:center}.site-logo{height:54px;width:auto;display:block;filter:var(--dev-filter)}.logo .site-logo{margin:0 -6px}',
  '.gptw{position:relative;flex:none;display:block;width:50px;height:62px;margin:-20px 0 -30px;z-index:2}',
  '.gptw-badge,.gptw-badge img{display:block;width:100%;height:100%;border-radius:6px;object-fit:cover;object-position:top}',
  '.gptw-pop,.dd,.mmenu{display:none}',
  '.menu{display:flex;gap:2px;list-style:none;font-size:13.5px;font-weight:500}.menu>li{position:relative}',
  '.mi{display:flex;align-items:center;gap:5px;padding:9px 13px;border-radius:999px;color:#fff;background:none;border:0;font:inherit}.chev{width:12px;height:12px}',
  '.nav-r{display:flex;gap:10px;align-items:center}',
  '.nav-wish{position:relative;display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:50%;border:1px solid var(--stroke);background:rgba(var(--tint-rgb),.08);flex-shrink:0}.nav-wish svg{width:17px;height:17px}',
  '.cur{background:transparent;border:1px solid var(--stroke);border-radius:999px;padding:9px 12px;color:var(--text);font:600 12px var(--font)}.currency-wrap{position:relative}.currency-wrap .cur{width:88px;height:100%;padding:10px 18px 10px 12px}',
  '.burger{display:none;width:46px;height:46px;border-radius:50%;border:1px solid var(--stroke);background:rgba(var(--tint-rgb),.08);flex-direction:column;align-items:center;justify-content:center;gap:4px}.burger span{width:18px;height:1.6px;background:var(--text);border-radius:2px}',
  '.hero{min-height:100vh;display:flex;align-items:center;padding:150px 0 80px;position:relative;overflow:hidden}',
  '.hero-bg,.hero-bg picture,.hero-bg .hm{position:absolute;inset:0;width:100%;height:100%}',
  '.hero-bg{z-index:-1;overflow:hidden;background:var(--bg)}.hero-bg picture{display:block}.hero-bg .hm{object-fit:cover}.hero-bg img.hm{transform:scale(1.05);animation:kb 26s ease-out forwards}@keyframes kb{to{transform:scale(1)}}.hero-bg video.hm{opacity:0}',
  '.hero-bg::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(var(--bg-rgb),.45),rgba(var(--bg-rgb),.2) 40%,var(--bg) 98%),linear-gradient(90deg,rgba(var(--bg-rgb),.88),rgba(var(--bg-rgb),.15) 70%)}',
  '.vid-ctl{position:absolute;right:28px;bottom:28px;z-index:3;width:46px;height:46px;border-radius:50%;display:grid;place-items:center;border:1px solid var(--stroke);background:rgba(var(--bg-rgb),.35)}.hero[data-bg="image"] .vid-ctl{display:none}',
  '.hero-grid{display:grid;grid-template-columns:1.35fr 1fr;gap:60px;align-items:center}',
  '.hero h1{font-size:clamp(54px,5vw,120px);line-height:.95;margin:22px 0 28px}',
  '.search{padding:10px;border-radius:30px;max-width:760px}',
  '.tabs{display:inline-flex;padding:5px;margin:6px 6px 12px;border-radius:999px;background:rgba(var(--bg-rgb),.35);border:1px solid var(--stroke)}',
  '.tabs button{border:0;background:none;padding:9px 22px;border-radius:999px;font-size:12px;font-weight:600;letter-spacing:.12em;text-transform:uppercase;color:var(--muted)}',
  '.tabs button.on{background:var(--btn);color:var(--btn-fg)}',
  '.fields{display:grid;grid-template-columns:1.3fr 1fr 1fr auto;gap:6px}',
  '.field{padding:12px 18px;border-radius:20px;background:rgba(var(--tint-rgb),.1);border:1px solid rgba(var(--tint-rgb),.12)}',
  '.field label{display:block;font-size:10px;font-weight:600;letter-spacing:.2em;text-transform:uppercase;color:var(--faint)}',
  '.field input,.field select{border:0;background:none;font:500 15px var(--font);color:var(--text);width:100%;outline:none;margin-top:3px}',
  '.go{border:0;border-radius:20px;padding:0 28px;background:var(--btn);color:var(--btn-fg);font-weight:600;font-size:14px;display:flex;align-items:center;gap:8px}',
  '.hero-stats{display:flex;margin-top:40px;border-radius:24px;max-width:760px;overflow:hidden}',
  '.hero-stats div{flex:1;padding:20px 24px;font-size:12px;color:var(--muted);border-right:1px solid var(--stroke)}.hero-stats div:last-child{border:0}',
  '.hero-stats strong{display:block;font-weight:300;font-size:34px;line-height:1.1}',
  '.feature{display:block;position:relative;padding:14px;border-radius:30px}.feature .ph{height:300px;border-radius:20px;background:#888 center/cover;position:relative}.fav{position:absolute;top:14px;right:14px;z-index:2;width:42px;height:42px;border-radius:50%;display:grid;place-items:center;background:rgba(var(--bg-rgb),.5);color:var(--text);border:1px solid var(--stroke)}',
  '.badge{position:absolute;top:14px;left:14px;padding:7px 14px;border-radius:999px;font-size:10px;font-weight:600;letter-spacing:.2em;text-transform:uppercase;background:rgba(var(--bg-rgb),.55);color:var(--text);border:1px solid var(--stroke);z-index:2}',
  '.feature .info{padding:20px 10px 8px;display:flex;justify-content:space-between;align-items:end;gap:10px}.feature h3,.feature .h3n{font-size:34px;line-height:1}.feature small{color:var(--muted);font-size:13px}',
  '.price{text-align:right}.price span{display:block;font-size:10px;font-weight:600;letter-spacing:.2em;color:var(--faint);text-transform:uppercase}.price b{font-weight:300;font-size:26px}.price.banner-price .aed{display:inline-block;font-size:24px;color:#fff}',
  '.mini-stat{position:absolute;left:-32px;bottom:130px;z-index:2;padding:16px 20px;border-radius:20px;font-size:12px;color:var(--muted)}.mini-stat strong{font-weight:300;font-size:30px;display:block;line-height:1}',
  '[hidden]{display:none!important}section{padding:100px 0;position:relative}.pcard{position:relative;height:500px;border-radius:var(--r);overflow:hidden;display:flex;align-items:flex-end;padding:14px}.reveal{opacity:0;transform:translateY(40px)}',
  '.dock{position:fixed;right:18px;top:50%;transform:translateY(-50%);z-index:110;display:flex;flex-direction:column;gap:8px;padding:8px;border-radius:999px}.dk{position:relative;width:52px;height:52px;border-radius:50%;border:1px solid var(--stroke);background:rgba(var(--tint-rgb),.1);display:grid;place-items:center;color:var(--text)}.dk svg{width:22px;height:22px}.dk .tip{display:none}.dk-grip{display:grid;place-items:center;height:14px}.dk.ai{background:linear-gradient(135deg,var(--acc-3),var(--acc));color:#fff;border-color:transparent}.dk.mode .i-sun{position:absolute;opacity:0}',
  '.ai-panel{position:fixed;right:96px;top:50%;z-index:115;width:390px;height:min(600px,calc(100vh - 120px));display:flex;flex-direction:column;border-radius:28px;overflow:hidden;opacity:0;transform:translate(20px,-50%) scale(.98);pointer-events:none}',
  '@media(max-width:1360px){.nav-cta{display:none}}',
  '@media(max-width:1080px){.menu{display:none}.burger{display:flex}.hero-grid{grid-template-columns:1fr}.feature{max-width:520px}.mini-stat{left:auto;right:16px;bottom:auto;top:-24px}.fields{grid-template-columns:1fr 1fr}.go{padding:16px;justify-content:center}}',
  '@media(max-width:980px){.gptw{width:40px;height:50px;margin:-14px 0 -22px}}',
  '@media(max-width:768px){.currency-wrap .cur{width:73px}}',
  '@media(max-width:640px){.wrap{padding:0 16px}nav{top:10px}.cur,.brand .sep{display:none}.brand{gap:10px}.logo .site-logo{height:44px}.nav-in .btn{padding:11px 16px;font-size:11px}.vid-ctl{right:16px;bottom:auto;top:96px;width:40px;height:40px}.fields{grid-template-columns:1fr}.hero-stats{flex-wrap:wrap}.hero-stats div{flex:1 1 50%;border-bottom:1px solid var(--stroke)}.dock{top:auto;bottom:16px;right:16px;flex-direction:row;padding:6px}.dk{width:46px;height:46px}.ai-panel{right:10px;left:10px;width:auto;top:auto;bottom:84px;transform:translateY(20px)}}',
  '@media(max-width:420px){.feature .info{display:block}.price.banner-price{text-align:left;margin-top:20px}}',
  '@media(max-width:370px){.mini-stat{top:-63px}.nav-in{padding:0 13px}}',
]);

$page = [
  'active' => 'home',
  'title' => 'DRE Homes Real Estate | Dubai Property Brokerage',
  'description' => 'Curated off-plan launches, signature resales and premium residences — guided by RERA-certified advisors.',
  'css' => ['assets/css/suggest.css'],
  'js' => ['assets/js/suggest.js'],
  'preload_image' => $hero_img_desktop,
  'preload_image_mobile' => $hero_img_mobile,
  'defer_css' => true,
  'critical_css' => $home_critical_css,
  'font_awesome' => false,
  'jquery' => false,
  'lazy_intl_tel_input' => true,
  'gtm_after_interaction' => true,
  'gtm_interaction_fallback' => true,
];
include('common/header.php');
?>
<header class="hero" id="hero" data-bg="<?= e($desktop_mode) ?>">
  <div class="hero-bg" aria-hidden="true">
    <picture class="hero-pic">
      <source media="(max-width: 768px)" srcset="<?= e($hero_img_mobile) ?>" />
      <img class="hm" src="<?= e($hero_img_desktop) ?>" alt="" fetchpriority="high" />
    </picture>
    <?php if ($has_hero_video) { ?>
      <!-- HERO VIDEO: managed from the admin (Hero Section) for Desktop & Mobile views -->
      <video class="hm" id="heroVideo" autoplay="" muted="" loop="" playsinline="" webkit-playsinline="" preload="none"
        poster="<?= e($desktop_poster_url) ?>"
        data-desktop-mode="<?= e($desktop_mode) ?>"
        data-mobile-mode="<?= e($mobile_mode) ?>"
        data-desktop-src="<?= e($desktop_video_url) ?>"
        data-desktop-poster="<?= e($desktop_poster_url) ?>"
        data-mobile-src="<?= e($mobile_video_url) ?>"
        data-mobile-poster="<?= e($mobile_poster_url) ?>"
        data-src="<?= e($desktop_video_url ?: $mobile_video_url) ?>">
      </video>
    <?php } ?>
  </div>
  <?php if ($has_hero_video) { ?>
  <button class="vid-ctl" id="vidCtl" aria-label="Pause background video"></button>
  <?php } ?>
  <div class="wrap hero-grid">
    <div>

      <h1 class="serif">Find your <em class="gold-text">DREam</em><br />address in Dubai.</h1>

      <div class="search glass">
        <div class="tabs"><button class="on">Off Plan</button><button>Buy</button><button>Rent</button></div>
        <div class="fields">
          <div class="field">
            <label for="heroLoc">Location</label><input id="heroLoc" placeholder="Palm Jumeirah, Dubai Hills…" aria-label="Location"
              data-suggest="heroLocList" data-ajax="<?= BASE_URL ?>ajax/hero-location-suggestions.php"
              data-pop-title="Popular areas" data-min-w="360" data-per="8"
              data-max="8" /><datalist id="heroLocList">
              <?php foreach ($hero_locations as $location): ?>
                <option value="<?= e($location['comm_heading']) ?>"><?= e($location['proj_count'] > 0 ? $location['proj_count'] . ' ' . ($location['proj_count'] == 1 ? 'listing' : 'listings') : $location['comm_location']) ?></option>
              <?php endforeach; ?>
            </datalist>
          </div>
          <div class="field">
            <label for="heroType">Residence</label><select id="heroType" aria-label="Residence type">
              <option value="">Any type</option>
              <option value="Apartment">Apartment</option>
              <option value="Villa">Villa</option>
              <option value="Penthouse">Penthouse</option>
              <option value="Mansion">Mansion</option>
            </select>
          </div>
          <div class="field">
            <label for="heroBudget">Budget</label><select id="heroBudget" aria-label="Budget">
              <option value="">Any budget</option>
              <option value="1000000-3000000">AED 1M – 3M</option>
              <option value="3000000-10000000">AED 3M – 10M</option>
              <option value="10000000-30000000">AED 10M – 30M</option>
              <option value="30000000-">AED 30M+</option>
            </select>
          </div>
          <button class="go" type="button" id="heroGo">Search <span>→</span></button>
        </div>
      </div>
      <div class="hero-stats glass">
        <div><strong class="gold-text">2,400+</strong>Live listings</div>
        <div><strong class="gold-text">650+</strong>Off-plan projects</div>
        <div><strong class="gold-text">4.5★</strong>Google rating</div>
      </div>
    </div>
    <div style="position: relative">
      <?php if ($hero_project) { ?>
        <a class="feature glass acc-edge" href="<?= e($hero_project['card_url']) ?>">
          <button type="button" class="fav oc-fav" data-u="<?= e(trim((string) $hero_project['proj_slug'])) ?>" aria-pressed="false" aria-label="Save <?= e($hero_project['card_name']) ?> to your wishlist">♡</button>
          <div class="ph" style="background-image: url(<?= e($hero_project['card_img']) ?>)"><span class="badge">Featured
              · Off plan</span></div>
          <div class="info">
            <div>
              <p class="serif h3n"><?= e($hero_project['card_name']) ?></p>
              <small><?= e($hero_project['card_loc']) ?></small>
            </div>
            <div class="price banner-price"><span>From</span><b class=""><?= e($hero_project['card_price']) ?></b></div>
          </div>
        </a>
        <div class="mini-stat glass"><strong class="gold-text"><?= e($hero_project['card_handover']) ?></strong>Handover
        </div>
      <?php } ?>
    </div>
  </div>
</header>

<section id="props">
  <div class="wrap">
    <div class="head-row reveal">
      <div>
        <span class="eyebrow">The Collection</span>
        <h2 class="serif">Hot property <em class="gold-text">launches</em></h2>
        <p class="lead">The newest and most sought-after projects, fresh on the UAE market.</p>
      </div>
      <div class="chips glass">
        <button class="chip on" data-city="">All</button><button class="chip" data-city="Dubai">Dubai</button><button
          class="chip" data-city="Abu Dhabi">Abu Dhabi</button><button class="chip" data-city="Sharjah">Sharjah</button>
      </div>
    </div>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3" id="cards">
      <?php foreach ($home_projects as $p) { ?>
        <div class="col" data-c="<?= e($p['card_city']) ?>">
          <a class="pcard" href="<?= e($p['card_url']) ?>">
            <div class="bg" style="background-image: url(<?= e($p['card_img']) ?>)"></div>
            <span class="badge">Off plan</span><button type="button" class="fav oc-fav" data-u="<?= e(trim((string) $p['proj_slug'])) ?>" aria-pressed="false" aria-label="Save <?= e($p['card_name']) ?> to your wishlist">♡</button>
            <div class="pinfo glass on-img">
              <h3><?= e($p['card_name']) ?></h3>
              <p class="loc"><?= e($p['card_loc']) ?></p>
              <div class="prow">
                <div>Starting from<strong><?= e($p['card_price']) ?></strong></div>
                <div style="text-align: right">Handover<strong><?= e($p['card_handover']) ?></strong></div>
              </div>
            </div>
          </a>
        </div>
      <?php } ?>
    </div>
    <div style="text-align: center; margin-top: 56px">
      <a class="btn btn-glass" href="<?= page_link('offplan-properties') ?>">View the full collection →</a>
    </div>
  </div>
</section>

<section id="areas" style="padding-top: 20px">
  <div class="wrap">
    <div class="head-row reveal">
      <div>
        <span class="eyebrow">Signature Neighborhoods</span>
        <h2 class="serif">Addresses that <em class="gold-text">define</em> you</h2>
      </div>
      <a class="btn btn-glass" href="<?= page_link('communities') ?>">All communities →</a>
    </div>
    <div class="areas reveal">
      <?php foreach ($home_comms as $i => $c) {
        $comm_img = dre_img(!empty($c['comm_home_img'])
          ? BASE_URL_IMG . 'community/home/' . $c['comm_home_img']
          : BASE_URL_IMG . 'community/thumb/' . $c['comm_thumb_img'], $i === 0 ? 800 : 500); ?>
        <a class="area<?= $i === 0 ? ' tall' : '' ?>" href="<?= BASE_URL ?>community/<?= e($c['comm_slug']) ?>">
          <div class="bg" style="background-image: url(<?= e($comm_img) ?>)"></div>
          <div class="lbl glass on-img">
            <div>
              <h3><?= e($c['comm_heading']) ?></h3>
              <p><?= (int) $c['proj_count'] ?> residences</p>
            </div>
            <span class="arrow">→</span>
          </div>
        </a>
      <?php } ?>
    </div>
  </div>
</section>

<section id="paths" style="padding-top: 20px">
  <div class="wrap">
    <div class="head-row reveal">
      <div>
        <span class="eyebrow">Your Journey</span>
        <h2 class="serif">Three ways <em class="gold-text">in</em></h2>
      </div>
    </div>
    <div class="paths reveal">
      <div class="path glass">
        <span class="num gold-text">i.</span>
        <h3>Off-plan launches</h3>
        <p>Priority access to new projects, with flexible developer payment plans.</p>
        <a href="<?= page_link('offplan-properties') ?>">Explore launches →</a>
      </div>
      <div class="path glass">
        <span class="num gold-text">ii.</span>
        <h3>Signature resales</h3>
        <p>Handpicked ready homes with verified pricing and full DLD transfer support.</p>
        <a href="<?= page_link('buy-property') ?>">View resales →</a>
      </div>
      <div class="path glass">
        <span class="num gold-text">iii.</span>
        <h3>Premium rentals</h3>
        <p>In-demand residences across prime communities, matched to your lifestyle.</p>
        <a href="<?= page_link('rent-property') ?>">Find a rental →</a>
      </div>
    </div>
  </div>
</section>

<section id="visa" style="padding-top: 20px">
  <div class="wrap">
    <div class="visa-box glass acc-edge reveal">
      <div>
        <span class="eyebrow">Golden Visa</span>
        <h2 class="serif">Own a home.<br />Earn a <em class="gold-text">decade</em> in the UAE.</h2>
        <p class="lead">
          Property investments of AED 2M and above can qualify you and your family for 10-year residency. We manage
          it end to end.
        </p>
        <ul class="checks">
          <li>10-year renewable residency for your family</li>
          <li>Off-plan &amp; mortgaged properties may qualify</li>
          <li>No local sponsor required</li>
        </ul>
        <div style="display: flex; gap: 10px; flex-wrap: wrap">
          <a class="btn btn-gold" href="#contact">Free Golden Visa consultation →</a><a class="btn btn-glass"
            href="<?= page_link('golden-visa') ?>">Explore Golden Visa</a>
        </div>
      </div>
      <div class="calc glass correct-aed">
        <p class="h4n">Eligibility check</p>
        <small>Slide to your planned investment</small>
        <label for="budget" class="visually-hidden">Planned investment budget</label>
        <div class="val " id="bval">AED 2,500,000</div>
        <input type="range" id="budget" min="500000" max="10000000" step="50000" value="2500000" aria-label="Planned investment budget" />
        <div class="scale"><span>AED 0.5M</span><span>AED 10M+</span></div>
        <div class="result" id="bres"></div>
      </div>
    </div>
  </div>
</section>

<section id="about">
  <div class="wrap about">
    <div class="about-img reveal" style="background-image: url('<?= e(dre_img(BASE_URL . 'images/dre-tree.jpg', 800)) ?>')">
      <a class="play glass on-img" href="<?= page_link('about') ?>"><i>→</i>More about DRE</a>
    </div>
    <div class="reveal">
      <span class="eyebrow">About DRE</span>
      <h2 class="serif">Built on trust.<br />Defined by <em class="gold-text">excellence</em>.</h2>
      <p class="lead">
        From our headquarters in Dubai Hills Estate and our Town Square branch, we connect buyers, investors and
        tenants with the UAE's finest properties.
      </p>
      <div class="stats">
        <?php foreach ($home_counters as $row) { ?>
          <div class="stat glass">
            <strong class="gold-text"
              data-n="<?= (int) $row['abt_countr_counter'] ?>">0</strong><span><?= e($row['abt_countr_heading']) ?></span>
          </div>
        <?php } ?>
      </div>
    </div>
  </div>
</section>

<section id="vision" style="padding-top: 20px">
  <div class="wrap duo">
    <article class="dcard reveal">
      <div class="bg" style="background-image: url('<?= e(dre_img(BASE_URL . 'images/Qurat-&-Mudasir-c.webp', 800)) ?>')"></div>
      <div class="dc-in glass on-img">
        <span class="eyebrow">Meet the vision behind DRE</span>
        <h3>Built on relationships, <em class="gold-text">driven by results.</em></h3>

        <a class="btn btn-gold" href="<?= page_link('brand-video') ?>"><i>▶</i>&nbsp; Watch our story</a>
      </div>
    </article>
    <article class="dcard reveal">
      <div class="bg" style="background-image: url('<?= e(dre_img(BASE_URL . 'images/Townsquare-Branch_image-c.webp', 800)) ?>')"></div>
      <div class="dc-in glass on-img">
        <span class="eyebrow">Town Square Branch</span>
        <h3>Making property decisions <em class="gold-text">easier across Dubai.</em></h3>

        <a class="btn btn-gold" href="<?= page_link('town-square-team') ?>">Connect with our team →</a>
      </div>
    </article>
  </div>
</section>

<section style="padding-top: 20px">
  <div class="wrap">
    <div class="head-row reveal">
      <div>
        <span class="eyebrow">Beyond the Sale</span>
        <h2 class="serif">A complete <em class="gold-text">concierge</em></h2>
      </div>
      <a class="btn btn-glass" href="#">All services →</a>
    </div>
    <div class="svc-grid reveal">
      <a href="<?= BASE_URL ?>property-management">
        <div class="svc glass">
          <div class="ic">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3">
              <path d="M3 11l9-7 9 7v9H3z"></path>
              <path d="M9 20v-6h6v6"></path>
            </svg>
          </div>
          <h3>Property management</h3>
          <p>Tenants, maintenance, rent collection and reporting — handled.</p>
        </div>
      </a>

      <a href="<?= BASE_URL ?>property-investment-consultancy">
        <div class="svc glass">
          <div class="ic">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3">
              <path d="M3 17l6-6 4 4 8-8"></path>
              <path d="M15 7h6v6"></path>
            </svg>
          </div>
          <h3>Investment advisory</h3>
          <p>Yield analysis and market insight before you commit.</p>
        </div>
      </a>

      <a href="<?= BASE_URL ?>mortgage-advisory">
      <div class="svc glass">
        <div class="ic">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3">
            <path d="M3 10l9-6 9 6"></path>
            <path d="M5 10v8M10 10v8M14 10v8M19 10v8M3 20h18"></path>
          </svg>
        </div>
        <h3>Mortgage support</h3>
        <p>Pre-approvals and preferred rates from leading UAE banks.</p>
      </div>
      </a>

      <a href="<?= BASE_URL ?>golden-visa">
      <div class="svc glass">
        <div class="ic">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3">
            <rect x="5" y="3" width="14" height="18" rx="2"></rect>
            <circle cx="12" cy="10" r="3"></circle>
            <path d="M8.5 17h7"></path>
          </svg>
        </div>
        <h3>Golden Visa</h3>
        <p>Document preparation and submission, start to finish.</p>
      </div>
      </a>
      
    </div>
  </div>
</section>

<section style="padding-top: 20px">
  <div class="wrap">
    <div class="reviews reveal">
      <div class="rv-intro glass acc-edge">
        <span class="eyebrow">Words That Build Trust</span>
        <h2 class="serif">Our clients, <em class="gold-text">in their words</em></h2>
        <p class="lead">We take pride in creating smooth and rewarding real estate experiences across Dubai.</p>
        <!-- Trustindex rating badge (same as live site). Loaded lazily by site.js, only
             once this section nears the viewport, so its script work never competes
             with the page's first paint. -->
        <div class="rv-badge">
          <script data-src="https://cdn.trustindex.io/loader.js?5e862a8729ae637df016bbd0ae2"></script>
        </div>
      </div>
      <!-- Trustindex Google reviews widget (same as live site), lazy-loaded likewise. -->
      <div class="rv-widget glass">
        <script data-src="https://cdn.trustindex.io/loader.js?e5ad343727cf637b4d36c8ac53d"></script>
      </div>
    </div>
  </div>
</section>

<section class="devs" id="developers">
  <div class="wrap">
    <div class="head-row reveal" style="margin-bottom: 40px">
      <div>
        <span class="eyebrow">Leading Developer Partners</span>
        <h2 class="serif">Backed by Dubai's most <em class="gold-text">iconic</em> developers</h2>
      </div>
      <a class="btn btn-glass" href="<?= page_link('developers') ?>">View all developers →</a>
    </div>
  </div>
  <div class="dev-track">
    <div class="dev-row">
      <?php
      // The row is printed twice so the marquee loops seamlessly; the copy is hidden from screen readers
      foreach ([false, true] as $dup) {
        foreach ($home_devs as $row) {
          $dev_name = $row['dev_homp_img_alt'] ?: $row['dev_heading']; ?>
          <a class="dev glass<?= $row['dev_slug'] === 'beyond' ? ' dev-beyond' : '' ?>" href="<?= BASE_URL ?>developer/<?= e($row['dev_slug']) ?>" <?= $dup ? 'aria-hidden="true" tabindex="-1"' : '' ?> title="<?= e($dev_name) ?> projects"><img
              src="<?= e(dre_img(BASE_URL_IMG . 'developer/homepage-image/' . $row['dev_homp_img'], 200)) ?>"
              alt="<?= $dup ? '' : e($dev_name) ?>" loading="lazy" width="180" height="60" /><span>View projects →</span></a>
        <?php }
      } ?>
    </div>
  </div>
  <div class="wrap">
    <?php
    $partner_bg = function ($webp_rel, $jpeg_rel) {
      return is_file(__DIR__ . '/' . $webp_rel)
        ? BASE_URL . $webp_rel
        : dre_img(BASE_URL . $jpeg_rel, 800);
    };
    ?>
    <div class="excl reveal">
      <a class="ex glass"
        href="<?= BASE_URL ?>company-news/sharafi-development-unveils-marea-residences-with-dre-x-as-exclusive-sales-partner">
        <div class="phw">
          <div class="ph" style="background-image: url('<?= e($partner_bg('images/home-partner/Sharafi-deal1.webp', 'images/home-partner/Sharafi-deal1.jpeg')) ?>')">
          </div>
        </div>
        <div class="tx">
          <small>Exclusive Sales Partner</small><img src="<?= e(dre_img(BASE_URL . 'images/home-partner/sharafi-logo1.png', 200)) ?>"
            alt="Sharafi Developments" loading="lazy" />
          <h3>Shaping coastal living with Sharafi Developments</h3>
          <em>Read the story →</em>
        </div>
      </a>
      <a class="ex glass"
        href="<?= BASE_URL ?>company-news/dubai-tonino-lamborghini-residences-unveils-final-phase">
        <div class="phw">
          <div class="ph" style="background-image: url('<?= e($partner_bg('images/home-partner/gulf-deal1.webp', 'images/home-partner/gulf-deal1.jpeg')) ?>')"></div>
        </div>
        <div class="tx">
          <small>Exclusive Sales Partner</small><img src="<?= e(dre_img(BASE_URL . 'images/home-partner/gulf-logo1.png', 200)) ?>"
            alt="Gulf Land Property Developers" loading="lazy" />
          <h3>Elevating luxury living with Gulf Land Property Developers</h3>
          <em>Read the story →</em>
        </div>
      </a>
    </div>
  </div>
</section>

<section id="instagram" style="padding-top: 20px">
  <div class="wrap">
    <div class="head-row reveal">
      <div>
        <span class="eyebrow">Follow Along</span>
        <h2 class="serif">Life at <em class="gold-text">DRE</em>, on Instagram</h2>
        <a class="ig-handle" href="https://www.instagram.com/drehomes_realestate/" target="_blank" rel="noopener">
          <span class="ig-av"><span><span class="logo-mark"></span></span></span>
          <span><b>@drehomes_realestate</b><small>New launches, market updates &amp; behind the scenes</small></span>
        </a>
      </div>
      <a class="btn btn-gold" href="https://www.instagram.com/drehomes_realestate/" target="_blank" rel="noopener">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
          <rect x="3" y="3" width="18" height="18" rx="5"></rect>
          <circle cx="12" cy="12" r="4"></circle>
          <circle cx="17.5" cy="6.5" r="1" fill="currentColor"></circle>
        </svg>
        Follow us
      </a>
    </div>
    <div class="ig-grid reveal" id="igGrid">
      <?php
      // 5 columns of 2; tall (reel) and short (post) tiles alternate from column to column
      $ig_svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="5"></rect><circle cx="12" cy="12" r="4"></circle><circle cx="17.5" cy="6.5" r="1" fill="currentColor"></circle></svg>';
      foreach (array_chunk(array_slice($insta_items, 0, 10), 2) as $col => $pair) { ?>
        <div class="ig-col">
          <?php foreach ($pair as $k => $item) {
            $tall = ($col + $k) % 2 === 0;
            $img = !empty($item['thumbnail_url']) ? $item['thumbnail_url'] : $item['media_url'];
            $img = dre_img(preg_match('#^https?://#', $img) ? $img : BASE_URL_IMG . $img, 400); ?>
            <a class="ig <?= $tall ? 'reel' : 'post' ?>"
              href="<?= e($item['instagram_url'] ?: 'https://www.instagram.com/drehomes_realestate/') ?>" target="_blank"
              rel="noopener" aria-label="<?= $tall ? 'Watch reel' : 'View post' ?> on Instagram">
              <img src="<?= e($img) ?>" alt="<?= e($item['caption']) ?>" loading="lazy" />
              <?php if ($tall) { ?>
                <span class="type"><svg viewBox="0 0 24 24" fill="currentColor">
                    <path d="M8 5v14l11-7z"></path>
                  </svg></span>
                <span class="hov glass on-img">Watch reel<?= $ig_svg ?></span>
              <?php } else { ?>
                <span class="type"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="18" height="18" rx="5"></rect>
                    <circle cx="12" cy="12" r="4"></circle>
                  </svg></span>
                <span class="hov glass on-img">View post<?= $ig_svg ?></span>
              <?php } ?>
            </a>
          <?php } ?>
        </div>
      <?php } ?>
    </div>
    <a class="btn btn-gold ig-more" href="https://www.instagram.com/drehomes_realestate/" target="_blank" rel="noopener"
      style="display: none; justify-content: center; margin-top: 20px"><svg width="18" height="18" viewBox="0 0 24 24"
        fill="none" stroke="currentColor" stroke-width="1.8">
        <rect x="3" y="3" width="18" height="18" rx="5"></rect>
        <circle cx="12" cy="12" r="4"></circle>
        <circle cx="17.5" cy="6.5" r="1" fill="currentColor"></circle>
      </svg>Follow @drehomes_realestate</a>
  </div>
</section>

<section id="contact" style="padding-top: 20px">
  <div class="wrap">
    <div class="cta glass acc-edge reveal">
      <div>
        <span class="eyebrow">Private Consultation</span>
        <h2 class="serif">Your advisor is<br /><em class="gold-text">one call</em> away.</h2>
        <p class="lead">Toll free 800 37373 · Hotline +971 52 754 3243</p>
      </div>
      <form class="form" id="ctaForm" novalidate="">
        <input class="form-control" name="name" placeholder="Full name" autocomplete="name" required="" aria-label="Full name" />
        <input class="form-control" id="ctaPhone" name="phone" type="tel" placeholder="Phone / WhatsApp"
          autocomplete="tel" required="" aria-label="Phone number or WhatsApp" />
        <input type="hidden" name="phone_full" id="ctaPhoneFull" />
        <div class="err" id="ctaPhoneErr" role="alert">Please enter a valid phone number.</div>
        <input class="form-control" name="email" type="email" placeholder="Email address" autocomplete="email" aria-label="Email address" />
        <input class="form-control" name="message" placeholder="What are you looking for?" aria-label="What are you looking for?" />
        <input type="hidden" name="download_type" value="Home Consultation Form" />
        <input type="hidden" name="page_url" value="<?= e(BASE_URL) ?>" />
        <div class="err" id="ctaFormErr" role="alert"></div>
        <div class="ok" id="ctaFormOk" role="status"></div>
        <button type="submit" class="btn btn-gold" style="justify-content: center; margin-top: 6px">Request a call back</button>
      </form>
    </div>
  </div>
</section>

<?php include('common/footer.php'); ?>