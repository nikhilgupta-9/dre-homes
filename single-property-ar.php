<?php
include('db/config.php');

// Off-plan project detail, Arabic (/property/ar/<slug>, see .htaccess) — same tbl_proj row as
// single-property.php, only the display language differs. Translated with
// get_offplan_project_translated() (db/functions.php), cached to a JSON file per project.
$slug = trim(str_replace('/', '', (string) ($_GET['detail'] ?? '')));
$property = get_offplan_project_translated($slug, 'ar');
if (!$property) {
  http_response_code(404);
  if (is_file(__DIR__ . '/404.php')) {
    include __DIR__ . '/404.php';
  } else {
    echo '<h1>Property Not Found</h1>';
  }
  exit;
}

$meta_tags = $property['meta'];
$main_photo_src = $property['photos'][0]['src'] ?? '';
$main_photo_dims = $main_photo_src !== '' ? dre_image_dimensions($main_photo_src, 1200, 800) : ['width' => 1200, 'height' => 800];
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
  'hreflang' => [
    ['lang' => 'ar', 'url' => $property['url']],
    ['lang' => 'en', 'url' => $property['url_en']],
  ],
];

include('common/header.php');
?>
<style>
/* .ar-tool-btn / .ar-toolbar: ported from blog-freehold-vs-leasehold.css (not loaded on this
   page) just for the "Read in English" pill, so its SVG icon isn't left at full default size. */
.ar-toolbar{display:flex;align-items:center;gap:14px;flex-wrap:wrap;padding:10px 18px;border-radius:999px;margin-top:4px}
.ar-tool-btn{display:inline-flex;align-items:center;gap:7px;border:1px solid var(--stroke);background:rgba(var(--tint-rgb),.07);color:var(--faint);border-radius:999px;padding:7px 15px;font-size:13px;font-weight:500;cursor:pointer;transition:color .22s ease,border-color .22s ease,background .22s ease,transform .18s ease,box-shadow .22s ease}
.ar-tool-btn:hover,.ar-tool-btn:focus-visible{color:var(--text);background:linear-gradient(145deg,color-mix(in srgb,var(--acc) 28%,transparent),color-mix(in srgb,var(--acc) 10%,transparent));border-color:var(--stroke-acc);transform:translateY(-1px);box-shadow:0 8px 20px rgba(var(--bg-rgb),.25)}
.ar-tool-btn svg{width:14px;height:14px;flex:none}
.ar-divider{width:1px;height:20px;background:var(--stroke-acc);flex:none}
.ar-tool-select-wrap{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--stroke);background:rgba(var(--tint-rgb),.07);color:var(--faint);border-radius:999px;padding:7px 12px 7px 14px;cursor:pointer;transition:border-color .22s ease,background .22s ease}
.ar-tool-select-wrap:hover,.ar-tool-select-wrap:focus-within{border-color:var(--stroke-acc);background:rgba(var(--tint-rgb),.12)}
.ar-tool-select-wrap svg{width:14px;height:14px;flex:none;color:var(--acc)}
.ar-tool-select{border:none;background:transparent;color:var(--faint);font-size:13px;font-weight:500;cursor:pointer}
.ar-tool-select:focus-visible{outline:none}
/* .pd-title (project name over the hero photo) is positioned left/bottom with a fixed
   max-width in property-palace-residences-hillside.css (shared with the English page), which
   doesn't flip for RTL — move it to the right and right-align its text on this Arabic page. */
.pd-title{left:auto;right:18px;text-align:right}
@media (max-width:1080px){.pd-title{right:auto;text-align:right}}
.ar-tool-btn.is-loading{opacity:.85}
.ar-tool-btn.is-loading svg{animation:ar-tool-pulse 1s ease-in-out infinite}
@keyframes ar-tool-pulse{0%,100%{opacity:1}50%{opacity:.35}}
</style>
<div dir="rtl" lang="ar">
  <!-- ===== PROPERTY DETAIL (Arabic) ===== -->
  <header class="pd-hero">
    <div class="wrap">
      <div class="crumbs" role="navigation" aria-label="Breadcrumb">
        <a href="<?= page_link('index') ?>">الرئيسية</a><span>/</span><a href="<?= BASE_URL ?>offplan-properties">مشاريع
          قيد الإنشاء</a><span>/</span><span aria-current="page"><?= e($property['name']) ?></span>
      </div>
      <div class="pd-gal">
        <button type="button" class="pd-fav oc-fav" data-u="<?= e($property['slug']) ?>" aria-pressed="false"
          aria-label="أضف <?= e($property['name']) ?> إلى المفضلة">♡</button>
        <button class="pg-main" data-g="0" aria-label="فتح معرض الصور">
          <img src="<?= e($main_photo_src) ?>" alt="<?= e($property['photos'][0]['title']) ?>"
            width="<?= (int) $main_photo_dims['width'] ?>" height="<?= (int) $main_photo_dims['height'] ?>"
            fetchpriority="high" decoding="sync" loading="eager" />
        </button>
        <?php if ($property['side_photos']) { ?>
          <div class="pg-side">
            <?php foreach ($property['side_photos'] as $photo) {
              $side_dims = dre_image_dimensions($photo['src'], 600, 400); ?>
              <button data-g="<?= $photo['index'] ?>" aria-label="فتح الصورة <?= $photo['index'] + 1 ?>">
                <img src="<?= e($photo['src']) ?>" alt="<?= e($photo['title']) ?>" width="<?= (int) $side_dims['width'] ?>"
                  height="<?= (int) $side_dims['height'] ?>"
                  decoding="async" /><?= $photo['show_all'] ? '<span class="pg-more glass on-img">⤢ عرض كل ' . count($property['photos']) . ' صورة</span>' : '' ?>
              </button>
            <?php } ?>
          </div>
        <?php } ?>
        <div class="pd-title glass on-img">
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
          <a class="ar-tool-btn" href="<?= htmlspecialchars($property['url_en']) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
              <circle cx="12" cy="12" r="9"></circle>
              <path d="M3 12h18M12 3a14 14 0 010 18M12 3a14 14 0 000 18"></path>
            </svg><span>Read in English</span>
          </a>
          <span class="ar-divider" aria-hidden="true"></span>
          <button type="button" class="ar-tool-btn" id="arListenBtn" aria-pressed="false"
            data-slug="<?= htmlspecialchars($property['slug']) ?>" data-audio-endpoint="ajax/property-audio.php">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
              <path d="M11 5 6 9H3v6h3l5 4V5z"></path>
              <path d="M16 8a5 5 0 0 1 0 8M19 5a9 9 0 0 1 0 14"></path>
            </svg><span id="arListenLabel">استماع</span>
          </button>
          <label class="ar-tool-select-wrap" title="لغة الاستماع">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
              <circle cx="12" cy="12" r="9"></circle>
              <path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"></path>
            </svg>
            <select class="ar-tool-select" id="arListenLang" aria-label="لغة الاستماع">
              <option value="ar-SA" selected>العربية</option>
              <option value="en-US">English</option>
              <option value="hi-IN">हिन्दी</option>
              <option value="ur-PK">اردو</option>
              <option value="fr-FR">Français</option>
              <option value="es-ES">Español</option>
              <option value="ru-RU">Русский</option>
            </select>
          </label>
        </div>
      </div>
    </div>
  </header>

  <section class="pd-body">
    <div class="wrap pd-grid">
      <div class="pd-main" id="arBody">
        <?php
        $faq_items = !empty($property['faqs']) ? $property['faqs'] : array_values(array_filter([
          $property['location'] !== '' ? [
            'q' => 'أين يقع ' . $property['name'] . '؟',
            'a' => $property['name'] . ' يقع في ' . $property['place'] . '.',
          ] : null,
          $property['bedrooms'] !== '' || $property['type'] !== '' ? [
            'q' => 'ما أنواع الوحدات المتوفرة في ' . $property['name'] . '؟',
            'a' => $property['name'] . ' يقدم ' . ($property['bedrooms'] ? $property['bedrooms'] : ($property['type'] ?: 'وحدات سكنية فاخرة')) . ($property['price'] ? '، ابتداءً من ' . $property['price_label'] : '') . '.',
          ] : null,
          $property['developer'] !== '' ? [
            'q' => 'من هو مطور ' . $property['name'] . '؟',
            'a' => $property['name'] . ' من تطوير ' . $property['developer'] . '.',
          ] : null,
          !empty($property['amenities']) ? [
            'q' => 'ما هي المرافق المتاحة للسكان؟',
            'a' => 'يمكن للسكان الاستمتاع بمرافق تشمل ' . implode('، ', array_slice(array_column($property['amenities'], 'name'), 0, 5)) . (count($property['amenities']) > 5 ? '، والمزيد.' : '.'),
          ] : null,
          [
            'q' => 'كيف يمكنني الاستفسار أو تحميل الكتيب وخطة الدفع؟',
            'a' => 'يمكنك إرسال نموذج الاستفسار أدناه أو استخدام أزرار الكتيب وخطة الدفع والمخطط لتلقي التفاصيل الكاملة للمشروع من أحد مختصي DRE.',
          ],
        ]));
        $section_labels_ar = [
          'overview' => 'نظرة عامة',
          'amenities' => 'المرافق',
          'location' => 'الموقع',
          'masterplan' => 'المخطط العام',
          'mortgage' => 'الرهن العقاري',
          'faq' => 'الأسئلة الشائعة',
          'enquire' => 'استفسار',
        ];
        $nav_sections = [];
        foreach ($property['sections'] as $sid => $slabel) {
          if ($sid === 'enquire' && !empty($faq_items)) {
            $nav_sections['faq'] = $section_labels_ar['faq'];
          }
          $nav_sections[$sid] = $section_labels_ar[$sid] ?? $slabel;
        }
        ?>
        <div class="pd-tabs glass" id="pdTabs">
          <?php foreach ($nav_sections as $id => $label) { ?>
            <a href="#<?= $id ?>" <?= $id === array_key_first($nav_sections) ? ' class="on"' : '' ?>><?= $label ?></a>
          <?php } ?>
        </div>

        <?php if ($property['overview']) { ?>
          <article id="overview" class="pd-sec reveal">
            <span class="eyebrow">نظرة عامة على العقار</span>
            <h2 class="serif"><?= $property['overview_title_html'] ?></h2>
            <div class="lead"><?= $property['overview_first_html'] ?></div>
            <?php if ($property['overview_rest_html'] !== '') { ?>
              <div class="more-txt lead" id="ovMore">
                <?= $property['overview_rest_html'] ?>
              </div>
              <button class="rm" data-t="ovMore">قراءة المزيد ↓</button>
            <?php } ?>
          </article>
        <?php } ?>

        <?php if (isset($property['sections']['amenities'])) { ?>
          <article id="amenities" class="pd-sec reveal">
            <span class="eyebrow">مرافق العقار</span>
            <h2 class="serif">مصمم من أجل <em class="gold-text">حياة أفضل.</em></h2>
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
            <span class="eyebrow">موقع العقار</span>
            <h2 class="serif">في قلب <em class="gold-text"><?= e($property['location'] ?: 'الإمارات') ?>.</em></h2>
            <?php foreach ($property['location_text'] as $p) { ?>
              <p class="lead"><?= e($p) ?></p>
            <?php } ?>
            <?php if ($property['map_url'] || $property['location_img']) { ?>
              <div class="loc-grid">
                <?php if ($property['map_url']) { ?>
                  <div class="map-wrap glass" id="mapWrap">
                    <iframe src="<?= e($property['map_url']) ?>" referrerpolicy="no-referrer-when-downgrade" allowfullscreen
                      title="خريطة موقع <?= e($property['name']) ?>"></iframe>
                  </div>
                <?php } ?>
                <?php if ($property['location_img']) {
                  $loc_dims = dre_image_dimensions($property['location_img'], 800, 460); ?>
                  <button class="loc-img" aria-label="فتح خريطة الموقع">
                    <img src="<?= e($property['location_img']) ?>" alt="خريطة موقع <?= e($property['name']) ?>"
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
            <span class="eyebrow">المخطط العام للعقار</span>
            <h2 class="serif">مصمم ليتناغم <em class="gold-text">مع محيطه.</em></h2>
            <?php if ($property['masterplan_img']) {
              $mp_dims = dre_image_dimensions($property['masterplan_img'], 1000, 520); ?>
              <button class="mp-img" aria-label="فتح المخطط العام">
                <img src="<?= e($property['masterplan_img']) ?>" alt="المخطط العام لـ <?= e($property['name']) ?>"
                  width="<?= (int) $mp_dims['width'] ?>" height="<?= (int) $mp_dims['height'] ?>" loading="lazy"
                  decoding="async" /><span class="glass on-img">⤢ تكبير</span>
              </button>
            <?php } ?>
            <?php foreach ($property['masterplan_text'] as $p) { ?>
              <p class="lead"><?= e($p) ?></p>
            <?php } ?>
          </article>
        <?php } ?>

        <?php if (isset($property['sections']['mortgage'])) { ?>
          <article id="mortgage" class="pd-sec reveal">
            <span class="eyebrow">تقدير الرهن العقاري</span>
            <h2 class="serif">كم قد <em class="gold-text">تدفع شهرياً؟</em></h2>
            <div class="mort glass">
              <div class="mg-in">
                <label><span>سعر العقار</span>
                  <div class="mv"><span>درهم</span><input id="mPrice" inputmode="numeric"
                      value="<?= $property['price'] ? number_format($property['price']) : '1,000,000' ?>" /></div>
                </label>
                <label><span>الدفعة الأولى <b id="mDpV">20%</b></span><input type="range" id="mDp" min="20" max="80" step="5"
                    value="20" /></label>
                <label><span>معدل الفائدة <b id="mRtV">4.5%</b></span><input type="range" id="mRt" min="2" max="9"
                    step="0.1" value="4.5" /></label>
                <label><span>مدة القرض <b id="mYrV">25 سنة</b></span><input type="range" id="mYr" min="5" max="25"
                    step="1" value="25" /></label>
              </div>
              <div class="m-out">
                <small>القسط الشهري التقديري</small>
                <div class="m-big " id="mOut">—</div>
                <ul>
                  <li><span>مبلغ القرض</span><b id="mLoan">—</b></li>
                  <li><span>الدفعة الأولى</span><b id="mDown">—</b></li>
                  <li><span>إجمالي الفائدة</span><b id="mInt">—</b></li>
                </ul>
                <p>للاسترشاد فقط — لا يشمل رسوم دائرة الأراضي والأمور المصرفية. يمكن لمستشاري الرهن العقاري لدينا
                  مساعدتك في الحصول على موافقة مبدئية.</p>
                <a class="btn btn-glass" href="<?= page_link('mortgage-advisory') ?>">تحدث مع مستشار رهن عقاري ←</a>
              </div>
            </div>
          </article>
        <?php } ?>

        <?php if (!empty($faq_items)) { ?>
          <article id="faq" class="pd-sec reveal">
            <span class="eyebrow">الأسئلة الشائعة</span>
            <h2 class="serif">أسئلتك، <em class="gold-text">مُجابة.</em></h2>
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
              <span class="eyebrow">هل تحتاج إلى مزيد من التفاصيل؟</span>
              <h2 class="serif">دعنا <em class="gold-text">نتحدث.</em></h2>
              <p class="lead">المخططات والتوافر وأحدث خطة دفع — يرسلها إليك مختص DRE لمشاريع قيد الإنشاء.</p>
            </div>
            <form class="form" id="ctaForm" novalidate="">
              <input name="name" placeholder="الاسم الكامل" autocomplete="name" required="" />
              <input id="ctaPhone" name="phone" type="tel" placeholder="رقم الهاتف" autocomplete="tel" required="" />
              <input type="hidden" name="phone_full" id="ctaPhoneFull" />
              <div class="err" id="ctaPhoneErr" role="alert">يرجى إدخال رقم هاتف صحيح.</div>
              <input name="email" type="email" placeholder="بريدك الإلكتروني" autocomplete="email" />
              <input name="message" placeholder="رسالتك" value="أنا مهتم بـ <?= e($property['name']) ?>." />
              <input type="hidden" name="prop_name" value="<?= e($property['name']) ?>" />
              <input type="hidden" name="prop_location" value="<?= e($property['location']) ?>" />
              <input type="hidden" name="prop_bedroom"
                value="<?= e($property['bedrooms_list'] ?: $property['bedrooms']) ?>" />
              <input type="hidden" name="developer" value="<?= e($property['developer']) ?>" />
              <input type="hidden" name="download_type" value="Property Enquiry Form" />
              <input type="hidden" name="page_url" value="<?= e($property['url']) ?>" />
              <div class="err" id="ctaFormErr" role="alert"></div>
              <button class="btn btn-gold" style="justify-content: center">إرسال الاستفسار</button>
            </form>
          </div>
        </article>
      </div>

      <aside class="pd-side">
        <div class="side-card glass acc-edge">
          <?php if ($property['logo']) {
            $logo_dims = dre_image_dimensions($property['logo'], 200, 56); ?>
            <img class="dev-logo" src="<?= e($property['logo']) ?>" alt="شعار <?= e($property['name']) ?>"
              width="<?= (int) $logo_dims['width'] ?>" height="<?= (int) $logo_dims['height'] ?>" decoding="async" />
          <?php } ?>
          <small>ابتداءً من</small>
          <div class="sc-price "><?= $property['price'] ? e($property['price_label']) : 'السعر عند الطلب' ?></div>
          <ul class="sc-facts">
            <?php if ($property['developer'] !== '') { ?>
              <li>
                <span>المطور</span><?= $property['developer_url'] ? '<a href="' . e($property['developer_url']) . '">' . e($property['developer']) . ' </a>' : '<b>' . e($property['developer']) . '</b>' ?>
              </li>
            <?php } ?>
            <?php if ($property['location'] !== '') { ?>
              <li><span>الموقع</span><b><?= e($property['location']) ?></b></li>
            <?php } ?>
            <?php if ($property['type'] !== '') { ?>
              <li><span>النوع</span><b><?= e($property['type']) ?></b></li>
            <?php } ?>
            <?php if ($property['bedrooms_list'] !== '') { ?>
              <li><span>غرف النوم</span><b><?= e($property['bedrooms_list']) ?></b></li>
            <?php } ?>
            <?php if ($property['handover'] !== '') { ?>
              <li><span>التسليم</span><b><?= e($property['handover']) ?></b></li>
            <?php } ?>
            <?php if ($property['payment_plan'] !== '') { ?>
              <li><span>خطة الدفع</span><b><?= e($property['payment_plan']) ?></b></li>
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
                  </svg>الكتيب
                </button>
              <?php } ?>
              <?php if ($has_payplan) { ?>
                <button type="button" class="btn btn-glass" data-dl="Payment Plan" <?= !empty($property['payplan_url']) ? ' data-file="' . e($property['payplan_url']) . '"' : '' ?>>
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                    <path d="M12 3v12M7 10l5 5 5-5M4 21h16"></path>
                  </svg>خطة الدفع
                </button>
              <?php } ?>
              <?php if ($has_floorplan) { ?>
                <button type="button" class="btn btn-glass" data-dl="Floor Plan"
                  data-file="<?= e($property['floorplan_url']) ?>" <?= $dl_count === 3 ? ' style="grid-column:1 / -1"' : '' ?>>
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                    <path d="M12 3v12M7 10l5 5 5-5M4 21h16"></path>
                  </svg>المخطط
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
              </svg>واتساب</a>
            <button class="btn btn-glass" id="pdVideo">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="16" height="16">
                <rect x="2.5" y="6" width="13" height="12" rx="3"></rect>
                <path d="M15.5 10.5l6-3.5v10l-6-3.5z"></path>
              </svg>مكالمة فيديو
            </button>
          </div>
          <a class="sc-call"
            href="tel:<?= e(preg_replace('/[^0-9+]/', '', $footer_info['footer_contact_number'] ?? '80037373')) ?>">أو
            اتصل على <b><?= e($footer_info['footer_contact_number'] ?? '800 37373') ?></b></a>
        </div>
      </aside>
    </div>
  </section>

  <?php if ($property['similar']) { ?>
    <section id="similar" style="padding-top: 40px">
      <div class="wrap">
        <div class="head-row reveal">
          <div>
            <span class="eyebrow">مشاريع مشابهة</span>
            <h2 class="serif">المزيد من <em class="gold-text"><?= e($property['developer_short']) ?></em></h2>
          </div>
          <div class="car-nav">
            <button id="simPrev" aria-label="السابق">→</button><button id="simNext" aria-label="التالي">←</button>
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
                <span class="oc-dev">من تطوير <?= e($property['developer']) ?></span>
                <h3><a href="<?= e($s['url']) ?>"><?= e($s['name']) ?></a></h3>
                <div class="oc-meta">
                  <div><small>غرف النوم</small><b><?= e($s['beds']) ?></b></div>
                  <div class="pr" style="text-align: right"><small>السعر
                      الابتدائي</small><b><?= $s['price'] !== '' ? e($s['price']) : '<em>السعر عند الطلب</em>' ?></b></div>
                </div>
              </div>
            </article>
          <?php } ?>
        </div>
      </div>
    </section>
  <?php } ?>

  <!-- Lightbox -->
  <dialog class="lb" id="lb" aria-label="معرض الصور">
    <button class="lb-x" id="lbX" aria-label="إغلاق">×</button><button class="lb-n lb-p" id="lbP"
      aria-label="السابق">→</button><img id="lbImg" alt="" /><button class="lb-n lb-nx" id="lbN"
      aria-label="التالي">←</button>
    <p id="lbC"></p>
  </dialog>

  <!-- Download modal -->
  <dialog class="dl glass" id="dl" aria-label="تحميل">
    <form class="form" id="dlForm" data-done="سيقوم مختص DRE لمشاريع قيد الإنشاء بإرسالها إليك قريباً." novalidate="">
      <button type="button" class="sv-x" id="dlX" aria-label="إغلاق">×</button>
      <div class="dl-fields" id="dlFields">
        <span class="eyebrow" id="dlEy">تحميل</span>
        <h2 class="serif">احصل على <em class="gold-text" id="dlT">الكتيب</em></h2>
        <p class="lead">
          <?= e($property['name']) ?><?= $property['developer'] !== '' ? ' · ' . e($property['developer']) : '' ?></p>
        <input name="name" placeholder="الاسم الكامل" autocomplete="name" required="" />
        <input id="dlPhone" name="phone" type="tel" placeholder="رقم الهاتف" autocomplete="tel" required="" />
        <input type="hidden" name="phone_full" id="dlPhoneFull" />
        <div class="err" id="dlPhoneErr" role="alert">يرجى إدخال رقم هاتف صحيح.</div>
        <input name="email" type="email" placeholder="بريدك الإلكتروني" autocomplete="email" required="" />
        <div class="err" id="dlFormErr" role="alert"></div>
        <input type="hidden" name="item" id="dlItem" value="Brochure" />
        <input type="hidden" name="project" value="<?= e($property['name']) ?>" />
        <input type="hidden" name="prop_location" value="<?= e($property['location']) ?>" />
        <input type="hidden" name="prop_bedroom" value="<?= e($property['bedrooms_list'] ?: $property['bedrooms']) ?>" />
        <input type="hidden" name="developer" value="<?= e($property['developer']) ?>" />
        <input type="hidden" name="page_url" value="<?= e($property['url']) ?>" />
        <button type="submit" class="btn btn-gold" style="justify-content: center">أرسلها لي</button>
      </div>
      <div class="dl-done" id="dlDone" hidden></div>
    </form>
  </dialog>
</div>
<?php include('common/footer.php'); ?>
