<?php
/*
 * Shared <head>, top navigation and mobile menu for dre-homes-new-ui.
 * Expects $meta_tags to be defined by the calling page:
 *   $meta_tags = select_row('tbl_tags', 'id=... and is_active=1');
 * Optional $page: ['active' => 'about', 'css' => [...], 'js' => [...]]
 * (the active menu item is worked out from the file name when not given).
 */
$header_details = select_row('tbl_header_info', 'is_active=1') ?: [];
$header_info = $header_details; // alias for compatibility
$home_meta = select_row('tbl_tags', 'id=7 and is_active=1') ?: [];
$footer_info = select_row('tbl_footer_info', 'is_active=1') ?: [];
$footer_details = $footer_info; // alias for compatibility
$meta_tags = $meta_tags ?? [];
$theme_settings = get_theme_settings();
$page = ($page ?? []) + ['active' => '', 'css' => [], 'js' => []];

$path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '', '/');
$slug = $path;
$page_url = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '');

// Initialize images array for schema
$images = [];
$prj_type = null;
if (!empty($proj_detail) && isset($proj_detail['prj_type_id'], $proj_detail['prj_id'])) {
    $prj_type = select_row('tbl_proj_type', 'prj_type_id=' . intval($proj_detail['prj_type_id']));
    $images = select_all('tbl_proj_gallery', 'proj_id=' . intval($proj_detail['prj_id']) . ' AND is_active=1');
}

if ($prj_type) {
    $category_name = $prj_type['proj_type_name'];
    $category_slug = slugify($prj_type['proj_type_slug']);
    $breadcrumbs = getBreadcrumbs($proj_detail, $category_name, $category_slug);
} else {
    $breadcrumbs = getBreadcrumbs(null, '', '', $slug);
}

// Active menu item from the page file name
if ($page['active'] === '') {
    $current = basename($_SERVER['SCRIPT_NAME'] ?? '', '.php');
    $sections = [
        'home' => ['index'],
        'properties' => ['offplan-properties', 'off-plans', 'buy-property', 'rent-property', 'international-properties', 'ready-to-move-in'],
        'developers' => ['developers'],
        'communities' => ['communities'],
        'blogs' => ['blogs', 'blog-single', 'our-blogs'],
        'services' => ['property-management', 'property-investment-consultancy', 'mortgage-advisory', 'relocation-service', 'bank-account-opening', 'business-licenses', 'book-valuation', 'mortgage-calculator', 'golden-visa'],
        'guide' => ['buyer-guide', 'seller-guide', 'tenant-guide', 'landlord-guide'],
        'about' => ['about', 'about-us', 'our-media', 'podcast', 'company-news', 'our-team', 'clients-testimonials', 'our-awards', 'careers', 'founders-note-ceo', 'founders-note-clo'],
    ];
    foreach ($sections as $key => $files) {
        if (in_array($current, $files, true)) {
            $page['active'] = $key;
            break;
        }
    }
}
$is_active = fn($key) => $page['active'] === $key ? ' active' : '';

// Page stylesheet: assets/css/pages/<page file name>.css is loaded automatically when it exists
$page_css = 'assets/css/pages/' . basename($_SERVER['SCRIPT_NAME'] ?? '', '.php') . '.css';
if (is_file(dirname(__DIR__) . '/' . $page_css) && !in_array($page_css, $page['css'], true)) {
    $page['css'][] = $page_css;
}

// Services menu: the admin's service pages (the new UI page when it exists)
$services = [];
foreach (select_all('tbl_service_section', 'is_active=1') as $srv_row) {
    $srv_slug = trim($srv_row['serv_sec_slug']);
    $srv_page = $srv_slug === 'property-and-investment-consultancy' ? 'property-investment-consultancy' : $srv_slug;
    $services[] = ['name' => $srv_row['serv_sec_name'], 'url' => page_link($srv_page, 'services/' . $srv_slug)];
}

$currencies = ['AED', 'USD', 'EUR', 'INR', 'GBP', 'AUD', 'CAD', 'CHF', 'CNY', 'JPY', 'NZD', 'ZAR', 'SGD', 'MYR', 'KRW', 'BRL', 'MXN', 'RUB', 'TRY', 'SAR', 'EGP', 'THB', 'IDR', 'PLN'];
$toll_free = $footer_info['footer_contact_number'] ?? '800 37373';
?>
<!doctype html>
<html lang="<?= e($page['lang'] ?? 'en') ?>" dir="<?= e($page['dir'] ?? 'ltr') ?>">
  <head>
    <?php foreach ($page['hreflang'] ?? [] as $hl): ?>
    <link rel="alternate" hreflang="<?= e($hl['lang']) ?>" href="<?= htmlspecialchars($hl['url']) ?>" />
    <?php endforeach; ?>
    <meta charset="utf-8" />
    <meta http-equiv="x-ua-compatible" content="ie=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <title><?= !empty($meta_tags['meta_title']) ? htmlspecialchars($meta_tags['meta_title']) : 'DRE Real Estate | Dubai Luxury Properties' ?></title>
    <meta name="description" content="<?= htmlspecialchars($meta_tags['meta_description'] ?? '') ?>" />
    <?php if (!empty($meta_tags['meta_keyword'])): ?>
    <meta name="keywords" content="<?= htmlspecialchars($meta_tags['meta_keyword']) ?>" />
    <?php endif; ?>
    <meta name="author" content="DRE Real Estate" />
    <meta name="robots" content="follow,index" />
    <meta http-equiv="Cache-control" content="public" />

    <!-- Canonical, OpenGraph & ARD Manifest -->
    <link rel="canonical" href="<?= htmlspecialchars($page_url) ?>" />
    <link rel="ard" href="<?= BASE_URL ?>.well-known/ard.json" />
    <meta property="og:url" content="<?= htmlspecialchars($page_url) ?>" />
    <meta property="og:title" content="<?= htmlspecialchars($meta_tags['meta_title'] ?? '') ?>" />
    <meta property="og:description" content="<?= htmlspecialchars($meta_tags['meta_description'] ?? '') ?>" />
<?= !empty($meta_tags['meta_og_img']) ?
        '<meta property="og:image" content="' . htmlspecialchars(preg_match('#^https?://#i', $meta_tags['meta_og_img']) ? $meta_tags['meta_og_img'] : BASE_URL_IMG . 'meta/' . $meta_tags['meta_og_img']) . '" />' :
        (!empty($meta_tags['prj_thumb_img']) ?
            '<meta property="og:image" content="' . htmlspecialchars(BASE_URL_IMG . 'project/thumb/' . trim(explode(',', $meta_tags['prj_thumb_img'])[0])) . '" />' :
            (!empty($meta_tags['dev_img']) ?
                '<meta property="og:image" content="' . htmlspecialchars(BASE_URL_IMG . 'developer/' . $meta_tags['dev_img']) . '" />' :
                (!empty($meta_tags['comm_thumb_img']) ?
                    '<meta property="og:image" content="' . htmlspecialchars(BASE_URL_IMG . 'community/thumb/' . trim(explode(',', $meta_tags['comm_thumb_img'])[0])) . '" />' :
                    (!empty($meta_tags['blog_thumb_img']) ?
                        '<meta property="og:image" content="' . htmlspecialchars(BASE_URL_IMG . 'blog/thumb/' . trim(explode(',', $meta_tags['blog_thumb_img'])[0])) . '" />' :
                        (!empty($meta_tags['team_img']) ?
                            '<meta property="og:image" content="' . htmlspecialchars(BASE_URL_IMG . 'team/' . $meta_tags['team_img']) . '" />' :
                            (!empty($meta_tags['news_inner_img']) ?
                                '<meta property="og:image" content="' . htmlspecialchars(BASE_URL_IMG . 'company-news/inner/' . $meta_tags['news_inner_img']) . '" />' : ''
                            )
                        )
                    )
                )
            )
        )
?>

    <!-- Favicon -->
    <?php if (!empty($header_details['favicon_logo'])): ?>
    <link rel="shortcut icon" href="<?= BASE_URL_IMG ?>header/<?= htmlspecialchars($header_details['favicon_logo']) ?>" />
    <link rel="icon" href="<?= BASE_URL_IMG ?>header/<?= htmlspecialchars($header_details['favicon_logo']) ?>" />
    <?php else: ?>
    <link rel="shortcut icon" href="<?= BASE_URL ?>images/favicon.ico" />
    <link rel="icon" href="<?= BASE_URL ?>images/favicon.ico" />
    <?php endif; ?>

    <!-- Base URL JS variable -->
    <script type="text/javascript">
        var base_url = '<?= BASE_URL ?>';
    </script>

    <!-- Google Tag Manager -->
    <script>
        window.dataLayer = window.dataLayer || [];
        (function() {
            var gtmLoaded = false;
            function loadGTM() {
                if (gtmLoaded) return;
                gtmLoaded = true;
                var s = document.createElement('script');
                s.async = true;
                s.src = 'https://www.googletagmanager.com/gtm.js?id=GTM-NDFF757K';
                document.head.appendChild(s);
            }
            <?php if (!empty($page['gtm_after_interaction'])): ?>
            <?php if (!empty($page['gtm_interaction_fallback'])): ?>
            var gtmInteractionTimer;
            var gtmTriggered = false;
            function loadGTMAfterInteraction() {
                if (gtmTriggered) return;
                gtmTriggered = true;
                ['scroll', 'mousemove', 'touchstart', 'keydown', 'pointerdown'].forEach(function(eventName) {
                    window.removeEventListener(eventName, loadGTMAfterInteraction);
                });
                window.clearTimeout(gtmInteractionTimer);
                window.dataLayer.push({'gtm.start': new Date().getTime(), event: 'gtm.js'});
                loadGTM();
            }
            ['scroll', 'mousemove', 'touchstart', 'keydown', 'pointerdown'].forEach(function(eventName) {
                window.addEventListener(eventName, loadGTMAfterInteraction, { once: true, passive: true });
            });
            function scheduleGTMFallback() {
                gtmInteractionTimer = window.setTimeout(loadGTMAfterInteraction, 3500);
            }
            if (document.readyState === 'complete') {
                scheduleGTMFallback();
            } else {
                window.addEventListener('load', scheduleGTMFallback, { once: true });
            }
            <?php else: ?>
            function loadGTMAfterInteraction() {
                ['pointerdown', 'keydown', 'scroll'].forEach(function(eventName) {
                    window.removeEventListener(eventName, loadGTMAfterInteraction);
                });
                window.dataLayer.push({'gtm.start': new Date().getTime(), event: 'gtm.js'});
                loadGTM();
            }
            ['pointerdown', 'keydown', 'scroll'].forEach(function(eventName) {
                window.addEventListener(eventName, loadGTMAfterInteraction, { once: true, passive: true });
            });
            <?php endif; ?>
            <?php else: ?>
            window.dataLayer.push({'gtm.start': new Date().getTime(), event: 'gtm.js'});
            function scheduleGTM() {
                if ('requestIdleCallback' in window) {
                    window.requestIdleCallback(loadGTM, { timeout: 3000 });
                } else {
                    window.setTimeout(loadGTM, 2000);
                }
            }
            if (document.readyState === 'complete') {
                scheduleGTM();
            } else {
                window.addEventListener('load', scheduleGTM, { once: true });
            }
            <?php endif; ?>
        })();
    </script>
    <!-- End Google Tag Manager -->

<?= empty($is_404_page) ? generateProjectDetailSchema($home_meta, $header_details, $footer_info, $breadcrumbs, $proj_detail ?? '', $images, $category_slug ?? '', $slug, $meta_tags ?: '') : '' ?>

    <!-- LCP Hero Image Preload -->
    <?php if (!empty($page['preload_image']) && !empty($page['preload_image_mobile']) && $page['preload_image_mobile'] !== $page['preload_image']): ?>
    <link rel="preload" as="image" href="<?= e($page['preload_image_mobile']) ?>" media="(max-width: 768px)" fetchpriority="high" />
    <link rel="preload" as="image" href="<?= e($page['preload_image']) ?>" media="(min-width: 769px)" fetchpriority="high" />
    <?php elseif (!empty($page['preload_image'])): ?>
    <link rel="preload" as="image" href="<?= e($page['preload_image']) ?>" fetchpriority="high" />
    <?php endif; ?>

    <!-- Fonts & Icons -->
    <?= get_theme_font_links($theme_settings) ?>
    <!-- Preconnect to CDN -->
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin />
    <?php if (!isset($page['font_awesome']) || $page['font_awesome']): ?>
    <!-- Font Awesome: loaded without blocking the first paint (icons pop in a moment after). -->
    <link rel="preload" as="style" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" onload="this.onload=null;this.rel='stylesheet'" />
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" /></noscript>
    <?php endif; ?>

    <meta name="theme-color" content="<?= !empty($theme_settings['night_bg_color']) ? htmlspecialchars($theme_settings['night_bg_color'], ENT_QUOTES, 'UTF-8') : '#14110e' ?>" />
    <script>
      /* Respect saved mode or default mode from theme settings before paint. */
      try {
        var defaultMode = "<?= !empty($theme_settings['default_mode']) ? $theme_settings['default_mode'] : 'night' ?>";
        var savedMode = localStorage.getItem("dre-mode") || defaultMode;
        if (savedMode !== "day") {
          document.documentElement.dataset.mode = "night";
          document.querySelector('meta[name="theme-color"]').content = "<?= !empty($theme_settings['night_bg_color']) ? htmlspecialchars($theme_settings['night_bg_color'], ENT_QUOTES, 'UTF-8') : '#14110e' ?>";
        } else {
          document.documentElement.dataset.mode = "day";
          document.querySelector('meta[name="theme-color"]').content = "<?= !empty($theme_settings['primary_color']) ? htmlspecialchars($theme_settings['primary_color'], ENT_QUOTES, 'UTF-8') : '#5f574c' ?>";
        }
      } catch (e) {
        document.documentElement.dataset.mode = "night";
      }
    </script>

    <!-- Stylesheets -->
    <?php
    $resolve_css = function ($path) {
        if (substr($path, -8) !== '.min.css' && substr($path, -4) === '.css' && strpos($path, '?') === false) {
            $min_path = substr($path, 0, -4) . '.min.css';
            if (is_file(dirname(__DIR__) . '/' . $min_path)) {
                return $min_path;
            }
        }
        return $path;
    };
    $main_css_path = $resolve_css('assets/css/main.css');
    $defer_style = !empty($page['defer_css']);
    $bs_abs = dirname(__DIR__) . '/assets/css/bootstrap.min.css';
    $bs_mtime = is_file($bs_abs) ? @filemtime($bs_abs) : false;
    $bs_head = $bs_mtime ? @file_get_contents($bs_abs) : '';
    $bs_has_main = $bs_head !== '' && strpos($bs_head, '/*main.css*/') !== false;
    $bs_has_suggest = $bs_head !== '' && strpos($bs_head, '/*suggestion*/') !== false;
    $bs_ver = $bs_mtime ? '?v=' . $bs_mtime : '';
    ?>
    <?php if (!empty($page['critical_css'])): ?>
    <style><?= $page['critical_css'] ?></style>
    <?php elseif ($defer_style): ?>
    <style>
      :root{--bg:#5f574c;--bg-rgb:95,87,76;--fg-rgb:248,246,242;--tint-rgb:255,255,255;--text:rgb(var(--fg-rgb));--stroke:rgba(var(--tint-rgb),.22);--acc:#E8C9A8;--dev-filter:brightness(0) invert(1)}
      *,*::before,*::after{box-sizing:border-box}
      html{scroll-behavior:smooth}
      body{margin:0;min-height:100vh;background:#14110e;color:#f5f0e9;font-family:Arial,Helvetica,sans-serif;line-height:1.6;-webkit-font-smoothing:antialiased;overflow-x:hidden}
      a{color:inherit;text-decoration:none}
      .glass{background:linear-gradient(145deg,rgba(var(--tint-rgb),.16),rgba(var(--tint-rgb),.04)),rgba(var(--bg-rgb),.22);backdrop-filter:blur(22px) saturate(150%);-webkit-backdrop-filter:blur(22px) saturate(150%);border:1px solid var(--stroke);border-radius:26px}
      nav{position:fixed;top:18px;left:0;right:0;z-index:50}
      nav>.wrap,.ph-hero>.wrap{width:100%;max-width:1280px;margin:0 auto;padding:0 28px}
      .nav-in{height:68px;padding:0 14px 0 26px;border:1px solid rgba(255,255,255,.14);border-radius:999px;background:rgba(22,19,17,.78);display:flex;align-items:center;justify-content:space-between}
      .brand{display:flex;align-items:center;gap:14px}
      .brand .sep{width:1px;height:28px;background:rgba(255,255,255,.2)}
      .logo{display:flex;align-items:center}
      .site-logo{display:block;width:auto;height:54px;filter:var(--dev-filter)}.logo .site-logo{margin:0 -6px}
      .gptw{position:relative;display:block;flex:none;width:50px;height:62px;margin:-20px 0 -30px;z-index:2}
      .gptw-badge,.gptw-badge img{display:block;width:100%;height:100%;border-radius:6px;object-fit:cover;object-position:top}
      .menu{display:flex;gap:2px;list-style:none;margin:0;padding:0;font-size:13.5px;font-weight:500}.menu>li{position:relative}
      .mi{display:flex;align-items:center;gap:5px;padding:9px 13px;border-radius:999px;color:#fff;background:none;border:0;font:inherit;cursor:pointer}.mi.on{background:rgba(var(--tint-rgb),.12)}.chev{width:12px;height:12px}
      .nav-r{display:flex;gap:10px;align-items:center}
      .nav-wish{position:relative;display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:50%;border:1px solid var(--stroke);background:rgba(var(--tint-rgb),.08);flex-shrink:0}.nav-wish svg{width:17px;height:17px}
      .currency-wrap{position:relative}.cur{background:transparent;border:1px solid var(--stroke);border-radius:999px;padding:9px 12px;color:var(--text);font:600 12px inherit}.currency-wrap .cur{appearance:none;-webkit-appearance:none;width:88px;height:100%;padding:10px 18px 10px 12px;border:1px solid rgba(255,255,255,.172);border-radius:40px;font-size:13px}
      .burger{display:none;width:46px;height:46px;border-radius:50%;border:1px solid var(--stroke);background:rgba(var(--tint-rgb),.08);flex-direction:column;align-items:center;justify-content:center;gap:4px}.burger span{width:18px;height:1.6px;background:var(--text);border-radius:2px}
      .ph-hero{position:relative;display:flex;align-items:flex-end;min-height:84vh;padding:170px 0 70px;overflow:hidden}
      .ph-bg{position:absolute;inset:0;z-index:0;overflow:hidden;transform:scale(1.06)}
      .ph-bg img{position:absolute;inset:0;display:block;width:100%;height:100%;object-fit:cover;object-position:center 35%}
      .ph-bg::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(20,17,14,.55),rgba(11,6,23,.45) 35%,#14110e 97%),linear-gradient(90deg,rgba(20,17,14,.85),rgba(20,17,14,.1) 75%)}
      .ph-hero>.wrap{position:relative;z-index:1}
      .crumbs{display:flex;gap:10px;margin-bottom:26px;color:#b9afa3;font-size:13px}
      .dp-head{display:grid;grid-template-columns:auto 1fr;gap:34px;align-items:end}
      .dp-logo{width:190px;height:190px;padding:30px;border:1px solid rgba(255,255,255,.15);border-radius:32px;background:rgba(255,255,255,.08);display:grid;place-items:center}
      .dp-logo img{display:block;width:auto;height:auto;max-width:100%;max-height:100%;object-fit:contain}
      .dp-hero h1{margin:14px 0 18px;font-size:clamp(52px,7vw,108px);line-height:.95;font-weight:300;letter-spacing:-.04em}
      .dp-hero .sub{max-width:640px;margin:0 0 26px;color:#cec4b8}
      .eyebrow{display:inline-flex;align-items:center;gap:12px;color:#c5a77f;font-size:11px;font-weight:600;letter-spacing:.32em;text-transform:uppercase}
      .eyebrow::before{content:"";width:34px;height:1px;background:linear-gradient(90deg,transparent,#c5a77f)}
      .serif{font-family:Georgia,"Times New Roman",serif;font-weight:200;letter-spacing:-.025em}
      .gold-text{color:#d2b58f}
      .story-cta{display:flex;flex-wrap:wrap;gap:12px}
      .btn{display:inline-flex;align-items:center;gap:12px;padding:10px 18px;border:1px solid transparent;border-radius:999px;font-size:12.5px;font-weight:600;letter-spacing:.1em;text-transform:uppercase}
      .btn-gold{background:#c5a77f;color:#17130f}
      .btn-glass{border-color:rgba(255,255,255,.2);background:rgba(255,255,255,.08)}
      [hidden]{display:none!important}.dd,.mmenu,.gptw-pop{display:none}.dv-hero{min-height:74vh;padding-bottom:50px}.ai-panel{position:fixed;right:96px;top:50%;width:390px;opacity:0;pointer-events:none;transform:translate(20px,-50%) scale(.98)}.dock{position:fixed;right:18px;top:50%;transform:translateY(-50%);z-index:110;display:flex;flex-direction:column;gap:8px;padding:8px;border-radius:999px}.dk{position:relative;width:52px;height:52px;border-radius:50%;border:1px solid var(--stroke);background:rgba(var(--tint-rgb),.1);display:grid;place-items:center;color:var(--text)}.dk svg{width:22px;height:22px}.dk.ai{background:linear-gradient(135deg,#DCC5A9,#E8C9A8);color:#fff;border-color:transparent}.dk .dot{position:absolute;top:6px;right:6px;width:10px;height:10px;border-radius:50%;background:#2ecc71;border:2px solid var(--bg)}.dk .tip{display:none}.dk.mode .i-sun{position:absolute;opacity:0}
      @media(max-width:1360px){.nav-cta{display:none}}
      @media(max-width:1080px){.menu{display:none}.burger{display:flex}}
      @media(max-width:980px){.gptw{width:40px;height:50px;margin:-14px 0 -22px}}
      @media(max-width:768px){nav{top:10px}.nav-in{height:60px;padding:0 14px}.site-logo{height:44px}.currency-wrap .cur{width:73px}.dp-head{grid-template-columns:1fr;gap:20px;align-items:start}.dp-logo{width:120px;height:120px;padding:18px}.dp-hero{min-height:0;padding:125px 0 46px}.dp-hero h1{font-size:clamp(42px,12vw,68px)}nav>.wrap,.ph-hero>.wrap{padding-right:18px;padding-left:18px}.crumbs{font-size:11px;gap:7px}}
      @media(max-width:640px){.cur,.brand .sep{display:none}.brand{gap:10px}.nav-in .btn{padding:11px 16px;font-size:11px}.dock{top:auto;bottom:16px;right:16px;flex-direction:row;padding:6px}.dk{width:46px;height:46px}.ai-panel{right:10px;left:10px;width:auto;top:auto;bottom:84px;transform:translateY(20px)}}
    </style>
    <?php endif; ?>
    <?php
    $custom_css_bundle = trim((string) ($page['css_bundle'] ?? ''));
    $custom_css_bundle_abs = $custom_css_bundle !== '' ? dirname(__DIR__) . '/' . ltrim($custom_css_bundle, '/') : '';
    if ($custom_css_bundle !== '' && is_file($custom_css_bundle_abs)):
        $bundle_ver = '?v=' . (@filemtime($custom_css_bundle_abs) ?: '1');
        $bundle_href = htmlspecialchars(asset_url($custom_css_bundle) . $bundle_ver);
    ?>
    <?php if ($defer_style): ?>
    <link rel="stylesheet" href="<?= $bundle_href ?>" media="print" onload="this.media='all';this.onload=null" />
    <noscript><link rel="stylesheet" href="<?= $bundle_href ?>" /></noscript>
    <?php else: ?>
    <link rel="stylesheet" href="<?= $bundle_href ?>" />
    <?php endif; ?>
    <!-- intl-tel-input styles: same non-blocking load as Font Awesome above. -->
    <?php if (empty($page['lazy_intl_tel_input'])): ?>
    <link rel="preload" as="style" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/21.2.7/css/intlTelInput.css" onload="this.onload=null;this.rel='stylesheet'" />
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/21.2.7/css/intlTelInput.css" /></noscript>
    <?php endif; ?>
    <?php else: ?>
    <?php if ($defer_style): ?>
    <link rel="stylesheet" href="<?= asset_url('assets/css/bootstrap.min.css') . $bs_ver ?>" media="print" onload="this.media='all';this.onload=null" />
    <noscript><link rel="stylesheet" href="<?= asset_url('assets/css/bootstrap.min.css') . $bs_ver ?>" /></noscript>
    <?php if (!$bs_has_main): ?>
    <link rel="stylesheet" href="<?= asset_url($main_css_path) ?>?v=8" media="print" onload="this.media='all';this.onload=null" />
    <noscript><link rel="stylesheet" href="<?= asset_url($main_css_path) ?>?v=8" /></noscript>
    <?php endif; ?>
    <?php else: ?>
    <link rel="stylesheet" href="<?= asset_url('assets/css/bootstrap.min.css') . $bs_ver ?>" />
    <?php if (!$bs_has_main): ?>
    <link rel="stylesheet" href="<?= asset_url($main_css_path) ?>?v=8" />
    <?php endif; ?>
    <?php endif; ?>
    <?php foreach ($page['css'] as $css): ?>
    <?php
    if ($bs_has_suggest && ($css === 'assets/css/suggest.css' || $css === 'assets/css/suggest.min.css')) {
        continue;
    }
    $resolved_page_css = $resolve_css($css);
    $page_css_version = $defer_style && $css === 'assets/css/pages/developers-single.css' ? '?v=4' : ($css === 'assets/css/pages/developers.css' ? '?v=2' : ($resolved_page_css === 'assets/css/suggest.min.css' ? '?v=2' : ($css === 'assets/css/pages/blog-freehold-vs-leasehold.css' ? '?v=2' : '')));
    ?>
    <?php if ($defer_style): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url($resolved_page_css) . $page_css_version) ?>" media="print" onload="this.media='all';this.onload=null" />
    <noscript><link rel="stylesheet" href="<?= htmlspecialchars(asset_url($resolved_page_css) . $page_css_version) ?>" /></noscript>
    <?php else: ?>
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url($resolved_page_css) . $page_css_version) ?>" />
    <?php endif; ?>
    <?php endforeach; ?>
    <!-- intl-tel-input styles: same non-blocking load as Font Awesome above. -->
    <?php if (empty($page['lazy_intl_tel_input'])): ?>
    <link rel="preload" as="style" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/21.2.7/css/intlTelInput.css" onload="this.onload=null;this.rel='stylesheet'" />
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/21.2.7/css/intlTelInput.css" /></noscript>
    <?php endif; ?>
    <?php if ($defer_style): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('assets/css/style.css')) ?>?v=2" media="print" onload="this.media='all';this.onload=null" />
    <noscript><link rel="stylesheet" href="<?= htmlspecialchars(asset_url('assets/css/style.css')) ?>?v=2" /></noscript>
    <?php else: ?>
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('assets/css/style.css')) ?>?v=2" />
    <?php endif; ?>
    <?php endif; ?>
    
    <!-- Dynamic Website Theme Overrides -->
    <?= render_theme_css($theme_settings) ?>
    <?php if (!empty($page['font_fallback'])): ?>
    <style>
      @font-face{font-family:"Urbanist Fallback";src:local("Arial"),local("Helvetica Neue");font-weight:100 900;size-adjust:96.8%;ascent-override:96%;descent-override:24%;line-gap-override:0%}
      :root{--font:"Urbanist","Urbanist Fallback",system-ui,sans-serif !important;--heading-font:"Urbanist","Urbanist Fallback",system-ui,sans-serif !important}
    </style>
    <?php endif; ?>
  </head>
  <body<?= !empty($page['lazy_intl_tel_input']) ? ' data-lazy-intl-tel-input="true" data-cwv-optimization="sharafi"' : '' ?>>
    <!-- Google Tag Manager (noscript) -->
    <noscript>
        <iframe src="https://www.googletagmanager.com/ns.html?id=GTM-NDFF757K" height="0" width="0" style="display:none;visibility:hidden;border:none;"></iframe>
    </noscript>

    <div class="ambient">
      <!-- <div class="orb o1"></div> -->
      <div class="orb o2"></div>
      <div class="orb o3"></div>
    </div>
    <div class="grain"></div>

    <!-- ===== TOP NAVIGATION ===== -->
    <nav>
      <div class="wrap">
        <div class="nav-in glass">
          <div class="brand">
            <?php if (!empty($header_details['greate_place_logo'])): ?>
            <a
              href="<?= page_link('our-awards') ?>"
              class="gptw"
              aria-label="Great Place To Work® Certified — Best Workplaces in Real Estate, Middle East 2026. View our awards"
            >
              <span class="gptw-rib" aria-hidden="true"></span>
              <span class="gptw-badge">
                <img
                  src="<?= htmlspecialchars(dre_img(BASE_URL_IMG . 'header/' . $header_details['greate_place_logo'], !empty($page['defer_css']) ? 60 : 200)) ?>"
                  alt="Great Place To Work — Best Workplaces in Real Estate, Middle East 2026"
                  width="<?= !empty($page['defer_css']) ? 60 : 200 ?>"
                  height="<?= !empty($page['defer_css']) ? 73 : 244 ?>"
                />
                <i class="gptw-shine" aria-hidden="true"></i>
              </span>
              <span class="gptw-pop glass" aria-hidden="true">
                <img
                  src="<?= htmlspecialchars(dre_img(BASE_URL_IMG . 'header/' . $header_details['greate_place_logo'], 200)) ?>"
                  alt=""
                  width="200"
                  height="244"
                />
                <span>
                  <small>Certified</small><b>Great Place To Work®</b>
                  <span>Best Workplaces™ in Real Estate · Middle East 2026</span>
                  <em>View our awards →</em>
                </span>
              </span>
            </a>
            <span class="sep"></span>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>" class="logo" aria-label="DRE Homes — home">
              <img
                class="site-logo"
                src="<?= e(dre_img(BASE_URL_IMG . 'header/' . ($header_details['header_logo'] ?? ''), 300)) ?>"
                alt="<?= htmlspecialchars($header_details['header_logo_alt'] ?? 'DRE Real Estate logo') ?>"
                width="250"
                height="110"
                fetchpriority="high"
              />
            </a>
          </div>

          <ul class="menu" role="menubar">
            <li><a class="mi<?= $is_active('home') ?>" href="<?= BASE_URL ?>">Home</a></li>
            <li class="has-dd dropdown">
              <button
                type="button"
                class="mi dropdown-toggle<?= $is_active('properties') ?>"
                data-bs-toggle="dropdown"
                data-bs-display="static"
                aria-expanded="false"
              >
                Properties<svg class="chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 4.5l3 3 3-3"></path></svg>
              </button>
              <div class="dd dropdown-menu">
                <div class="dd-in">
                  <a class="dropdown-item" href="<?= BASE_URL ?>offplan-properties"><b>Off Plan Property</b><small>New launches &amp; payment plans</small></a>
                  <a class="dropdown-item" href="<?= BASE_URL ?>buy-property"><b>Buy Property</b><small>Ready homes for sale</small></a>
                  <a class="dropdown-item" href="<?= BASE_URL ?>rent-property"><b>Rent Property</b><small>Apartments, villas &amp; more</small></a>
                  <a class="dropdown-item" href="<?= BASE_URL ?>international-properties"><b>International Properties</b><small>Beyond the UAE</small></a>
                  <a class="dropdown-item" href="<?= BASE_URL ?>ready-to-move-in"><b>Ready To Move In</b><small>Keys on transfer</small></a>
                </div>
              </div>
            </li>
            <li><a class="mi<?= $is_active('developers') ?>" href="<?= BASE_URL ?>developers">Developers</a></li>
            <li><a class="mi<?= $is_active('communities') ?>" href="<?= BASE_URL ?>communities">Communities</a></li>
            <li><a class="mi<?= $is_active('blogs') ?>" href="<?= BASE_URL ?>blogs">Blogs</a></li>
            <li class="has-dd dropdown">
              <button
                type="button"
                class="mi dropdown-toggle<?= $is_active('services') ?>"
                data-bs-toggle="dropdown"
                data-bs-display="static"
                aria-expanded="false"
              >
                Services<svg class="chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 4.5l3 3 3-3"></path></svg>
              </button>
              <div class="dd wide dropdown-menu">
                <div class="dd-in">
                  <a class="dropdown-item" href="<?= BASE_URL ?>property-management"><b>Property Management</b></a>
                  <?php foreach ($services as $srv): ?>
                  <a class="dropdown-item" href="<?= htmlspecialchars($srv['url']) ?>"><b><?= htmlspecialchars($srv['name']) ?></b></a>
                  <?php endforeach; ?>
                  <a class="dropdown-item" href="<?= BASE_URL ?>mortgage-calculator"><b>Mortgage Calculator</b></a>
                  <a class="dropdown-item" href="<?= BASE_URL ?>golden-visa"><b>Golden Visa</b></a>
                </div>
              </div>
            </li>
            <li class="has-dd dropdown">
              <button
                type="button"
                class="mi dropdown-toggle<?= $is_active('guide') ?>"
                data-bs-toggle="dropdown"
                data-bs-display="static"
                aria-expanded="false"
              >
                Guide<svg class="chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 4.5l3 3 3-3"></path></svg>
              </button>
              <div class="dd dropdown-menu">
                <div class="dd-in">
                  <a class="dropdown-item" href="<?= BASE_URL ?>buyer-guide"><b>Buyer Guide</b></a>
                  <a class="dropdown-item" href="<?= BASE_URL ?>seller-guide"><b>Seller Guide</b></a>
                  <a class="dropdown-item" href="<?= BASE_URL ?>tenant-guide"><b>Tenant Guide</b></a>
                  <a class="dropdown-item" href="<?= BASE_URL ?>landlord-guide"><b>Landlord Guide</b></a>
                </div>
              </div>
            </li>
            <li class="has-dd dropdown">
              <button
                type="button"
                class="mi dropdown-toggle<?= $is_active('about') ?>"
                data-bs-toggle="dropdown"
                data-bs-display="static"
                aria-expanded="false"
              >
                About<svg class="chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 4.5l3 3 3-3"></path></svg>
              </button>
              <div class="dd wide dropdown-menu">
                <div class="dd-in">
                  <a class="dropdown-item" href="<?= BASE_URL ?>about-us"><b>About Us</b></a>
                  <a class="dropdown-item" href="<?= BASE_URL ?>brand-video"><b>DRE Brand Film</b></a>
                  <a class="dropdown-item" href="<?= BASE_URL ?>our-media"><b>Media</b></a>
                  <a class="dropdown-item" href="<?= BASE_URL ?>podcast"><b>Podcast</b></a>
                  <a class="dropdown-item" href="<?= BASE_URL ?>company-news"><b>Company News</b></a>
                  <a class="dropdown-item" href="<?= BASE_URL ?>our-team"><b>Our Team</b></a>
                  <a class="dropdown-item" href="<?= BASE_URL ?>clients-testimonials"><b>Client Testimonial</b></a>
                  <a class="dropdown-item" href="<?= BASE_URL ?>our-awards"><b>Our Awards</b></a>
                  <a class="dropdown-item" href="<?= BASE_URL ?>careers"><b>Careers</b></a>
                  <a class="dropdown-item" href="<?= BASE_URL ?>message-from-co-founder-and-clo"><b>Message From CLO</b></a>
                  <a class="dropdown-item" href="<?= BASE_URL ?>message-from-co-founder-and-ceo"><b>Message From CEO</b></a>
                </div>
              </div>
            </li>
          </ul>

          <div class="nav-r currency-wrap">
            <a href="<?= BASE_URL ?>wishlist" class="nav-wish" aria-label="Your wishlist">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"></path>
              </svg>
              <span class="nav-wish-count" id="navWishCount" hidden>0</span>
            </a>
            <select class="cur" id="global-currency-select" aria-label="Currency">
              <?php foreach ($currencies as $cur): ?>
              <option value="<?= $cur ?>"><?= $cur ?></option>
              <?php endforeach; ?>
            </select>
            <a href="#contact" class="btn btn-gold nav-cta" style="padding: 7px 17px">Contact Us</a>
            <button
              class="burger"
              id="burger"
              type="button"
              data-bs-toggle="offcanvas"
              data-bs-target="#mmenu"
              aria-label="Open menu"
              aria-expanded="false"
              aria-controls="mmenu"
            >
              <span></span><span></span><span></span>
            </button>
          </div>
        </div>
      </div>
    </nav>

    <!-- ===== MOBILE OFFCANVAS MENU ===== -->
    <div class="mmenu glass offcanvas offcanvas-top" id="mmenu" tabindex="-1" aria-label="Menu">
      <div class="mm-list accordion" id="mmList">
        <a class="mm-link" href="<?= BASE_URL ?>">Home</a>
        <div class="mm-acc">
          <button
            type="button"
            class="mm-sum collapsed"
            data-bs-toggle="collapse"
            data-bs-target="#mmProperties"
            aria-expanded="false"
            aria-controls="mmProperties"
          >
            Properties<svg class="chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 4.5l3 3 3-3"></path></svg>
          </button>
          <div class="collapse" id="mmProperties" data-bs-parent="#mmList">
            <div class="mm-sub">
              <a href="<?= BASE_URL ?>offplan-properties"><b>Off Plan Property</b></a>
              <a href="<?= BASE_URL ?>buy-property"><b>Buy Property</b></a>
              <a href="<?= BASE_URL ?>rent-property"><b>Rent Property</b></a>
              <a href="<?= BASE_URL ?>international-properties"><b>International Properties</b></a>
              <a href="<?= BASE_URL ?>ready-to-move-in"><b>Ready To Move In</b></a>
            </div>
          </div>
        </div>
        <a class="mm-link" href="<?= BASE_URL ?>developers">Developers</a>
        <a class="mm-link" href="<?= BASE_URL ?>communities">Communities</a>
        <a class="mm-link" href="<?= BASE_URL ?>blogs">Blogs</a>
        <div class="mm-acc">
          <button
            type="button"
            class="mm-sum collapsed"
            data-bs-toggle="collapse"
            data-bs-target="#mmServices"
            aria-expanded="false"
            aria-controls="mmServices"
          >
            Services<svg class="chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 4.5l3 3 3-3"></path></svg>
          </button>
          <div class="collapse" id="mmServices" data-bs-parent="#mmList">
            <div class="mm-sub">
              <a href="<?= BASE_URL ?>property-management"><b>Property Management</b></a>
              <?php foreach ($services as $srv): ?>
              <a href="<?= htmlspecialchars($srv['url']) ?>"><b><?= htmlspecialchars($srv['name']) ?></b></a>
              <?php endforeach; ?>
              <a href="<?= BASE_URL ?>mortgage-calculator"><b>Mortgage Calculator</b></a>
              <a href="<?= BASE_URL ?>golden-visa"><b>Golden Visa</b></a>
            </div>
          </div>
        </div>
        <div class="mm-acc">
          <button
            type="button"
            class="mm-sum collapsed"
            data-bs-toggle="collapse"
            data-bs-target="#mmGuide"
            aria-expanded="false"
            aria-controls="mmGuide"
          >
            Guide<svg class="chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 4.5l3 3 3-3"></path></svg>
          </button>
          <div class="collapse" id="mmGuide" data-bs-parent="#mmList">
            <div class="mm-sub">
              <a href="<?= BASE_URL ?>buyer-guide"><b>Buyer Guide</b></a>
              <a href="<?= BASE_URL ?>seller-guide"><b>Seller Guide</b></a>
              <a href="<?= BASE_URL ?>tenant-guide"><b>Tenant Guide</b></a>
              <a href="<?= BASE_URL ?>landlord-guide"><b>Landlord Guide</b></a>
            </div>
          </div>
        </div>
        <div class="mm-acc">
          <button
            type="button"
            class="mm-sum collapsed"
            data-bs-toggle="collapse"
            data-bs-target="#mmAbout"
            aria-expanded="false"
            aria-controls="mmAbout"
          >
            About<svg class="chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 4.5l3 3 3-3"></path></svg>
          </button>
          <div class="collapse" id="mmAbout" data-bs-parent="#mmList">
            <div class="mm-sub">
              <a href="<?= BASE_URL ?>about-us"><b>About Us</b></a>
              <a href="<?= BASE_URL ?>brand-video"><b>DRE Brand Film</b></a>
              <a href="<?= BASE_URL ?>our-media"><b>Media</b></a>
              <a href="<?= BASE_URL ?>podcast"><b>Podcast</b></a>
              <a href="<?= BASE_URL ?>company-news"><b>Company News</b></a>
              <a href="<?= BASE_URL ?>our-team"><b>Our Team</b></a>
              <a href="<?= BASE_URL ?>clients-testimonials"><b>Client Testimonial</b></a>
              <a href="<?= BASE_URL ?>our-awards"><b>Our Awards</b></a>
              <a href="<?= BASE_URL ?>careers"><b>Careers</b></a>
              <a href="<?= BASE_URL ?>message-from-co-founder-and-clo"><b>Message From CLO</b></a>
              <a href="<?= BASE_URL ?>message-from-co-founder-and-ceo"><b>Message From CEO</b></a>
            </div>
          </div>
        </div>
      </div>
      <div class="mm-foot">
        <a class="btn btn-gold" href="#contact" style="justify-content: center">Private Viewing</a>
        <div class="mm-row">
          <select class="cur mm-cur" aria-label="Currency">
            <?php foreach ($currencies as $cur): ?>
            <option value="<?= $cur ?>"><?= $cur ?></option>
            <?php endforeach; ?>
          </select>
          <a class="btn btn-glass" href="tel:<?= preg_replace('/[^0-9+]/', '', $toll_free) ?>" style="flex: 1; justify-content: center">Call <?= htmlspecialchars($toll_free) ?></a>
        </div>
      </div>
    </div>
