<?php
// 1. CONFIG
include('db/config.php');

// 2. DATA: Ready to move in project detail (/ready-to-move-in/<slug>, see .htaccess) — design: ready-paradise-view-2-majan.html
// Admin > Manage Projects (tbl_proj, type 2): project, developer, community, gallery, amenities, downloads
$slug = trim(str_replace('/', '', (string) ($_GET['detail'] ?? '')));
if ($slug === '') {
    $slug = 'paradise-view-2-majan';
}

$property = get_ready_project($slug);
if (!$property) {
    // Cross-link fallback: check if it belongs to another category before redirecting
    if ($slug !== '' && get_offplan_project($slug)) {
        header('Location: ' . BASE_URL . 'property/' . rawurlencode($slug), true, 301);
        exit;
    }
    if ($slug !== '' && get_buy_project($slug)) {
        header('Location: ' . BASE_URL . 'buy-property/' . rawurlencode($slug), true, 301);
        exit;
    }
    if ($slug !== '' && get_rent_project($slug)) {
        header('Location: ' . BASE_URL . 'rent-property/' . rawurlencode($slug), true, 301);
        exit;
    }
    if ($slug !== '' && get_international_project($slug)) {
        header('Location: ' . BASE_URL . 'international-properties/' . rawurlencode($slug), true, 301);
        exit;
    }
    // Genuinely unknown slug (not just moved to another listing type): a real 404.
    http_response_code(404);
    if (is_file(__DIR__ . '/404.php')) {
        include __DIR__ . '/404.php';
    } else {
        echo '<h1>Property Not Found</h1>';
    }
    exit;
}

// 3. SEO: the project's own meta fields (Admin > Manage Projects > SEO); header falls back to photos[0] as og:image
$meta_tags = $property['meta'];
$page = [
    'active' => 'properties',
    'title' => $property['name'] . ' | DRE Homes',
    'description' => $property['meta']['meta_description'],
    'css' => ['assets/css/pages/ready-to-move-in-single.css?v=3'],
];

include('common/header.php');
?>
    <!-- ===== PROPERTY DETAIL ===== -->
    <header class="pd-hero">
      <div class="wrap">
        <div class="crumbs" role="navigation" aria-label="Breadcrumb">
          <a href="<?= BASE_URL ?>">Home</a><span>/</span><a href="<?= BASE_URL ?>ready-to-move-in">Ready To Move In</a><span>/</span
          ><span aria-current="page"><?= e($property['name']) ?></span>
        </div>
        <div class="pd-gal">
          <button type="button" class="pd-fav oc-fav" data-u="<?= e($property['slug']) ?>" aria-pressed="false" aria-label="Save <?= e($property['name']) ?> to your wishlist">♡</button>
<?php if (!empty($property['photos'])) { ?>
          <button class="pg-main" data-g="0" aria-label="Open gallery">
            <img src="<?= e($property['photos'][0]['src']) ?>" alt="<?= e($property['photos'][0]['title']) ?>" fetchpriority="high" loading="eager" />
          </button>
<?php } ?>
<?php if (!empty($property['side_photos'])) { ?>
          <div class="pg-side">
            <button data-g="1" aria-label="Open photo 2">
              <img src="<?= e($property['side_photos'][0]['src']) ?>" alt="<?= e($property['side_photos'][0]['title']) ?>" />
            </button>
<?php if (isset($property['side_photos'][1])) { ?>
            <button data-g="2" aria-label="Open photo 3">
              <img src="<?= e($property['side_photos'][1]['src']) ?>" alt="<?= e($property['side_photos'][1]['title']) ?>" />
              <span class="pg-more glass on-img">⤢ View all <?= count($property['photos']) ?> photos</span>
            </button>
<?php } ?>
          </div>
<?php } ?>
          <div class="pd-title glass on-img">
            
            <h1 class="serif"><?= $property['title_html'] ?></h1>
            
          </div>
<?php if (!empty($property['photos'])) { ?>
          <ul class="pd-photos" id="pdPhotos" hidden="">
<?php foreach ($property['photos'] as $photo) { ?>
            <li data-src="<?= e($photo['src']) ?>" data-title="<?= e($photo['title']) ?>"></li>
<?php } ?>
          </ul>
<?php } ?>
        </div>
      </div>
    </header>

    <section class="pd-body">
      <div class="wrap pd-grid">
        <div class="pd-main">
<?php
$faq_items = !empty($property['faqs']) ? $property['faqs'] : array_values(array_filter([
  $property['location'] !== '' ? [
    'q' => 'Where is ' . $property['name'] . ' located?',
    'a' => $property['name'] . ' is located in ' . $property['location'] . '.',
  ] : null,
  ($property['beds'] !== '' || $property['type'] !== '') ? [
    'q' => 'What types of units are available at ' . $property['name'] . '?',
    'a' => $property['name'] . ' offers ready-to-move-in ' . ($property['beds'] !== '' ? $property['beds'] : ($property['type'] ?: 'residences')) . ($property['price'] > 1000 ? ', starting from ' . $property['price_label'] : '') . '.',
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
    'q' => 'Is ' . $property['name'] . ' ready for immediate handover?',
    'a' => 'Yes, ' . $property['name'] . ' is ready to move in. You can schedule a private viewing or request the brochure using the form below.',
  ],
]));
?>
          <div class="pd-tabs glass" id="pdTabs">
            <a href="#overview" class="on">Overview</a>
            <?php if (!empty($property['amenities'])) { ?><a href="#amenities">Amenities</a><?php } ?>
            <?php if (!empty($property['location_available'])) { ?><a href="#location">Location</a><?php } ?>
            <?php if (!empty($faq_items)) { ?><a href="#faq">FAQ</a><?php } ?>
            <a href="#enquire">Enquire</a>
          </div>

          <!-- <div class="facts reveal">
            <div class="glass"><small>Starting from</small><b><?= e($property['price_label']) ?></b></div>
            <div class="glass"><small>Handover</small><b>Ready</b></div>
            <div class="glass"><small>Type</small><b><?= e($property['type']) ?></b></div>
<?php if ($property['developer'] !== '') { ?>
            <div class="glass"><small>Developer</small><b><?= e($property['developer']) ?></b></div>
<?php } ?>
          </div> -->

<?php if (!empty($property['overview'])) { ?>
          <article id="overview" class="pd-sec reveal">
            <span class="eyebrow">About this property</span>
            <div class="lead"><?= $property['overview_first_html'] ?></div>
<?php if ($property['overview_rest_html'] !== '') { ?>
            <div class="more-txt lead" id="ovMore">
              <?= $property['overview_rest_html'] ?>
            </div>
            <button class="rm" data-t="ovMore">Read more ↓</button>
<?php } ?>
          </article>
<?php } ?>

<?php if (!empty($property['amenities'])) { ?>
          <article id="amenities" class="pd-sec reveal">
            <span class="eyebrow">Property Amenities</span>
            <h2 class="serif">Quality living, <em class="gold-text">ready today.</em></h2>
            <div class="am-grid">
<?php foreach ($property['amenities'] as $a) { ?>
              <div class="am glass">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><?= $a['icon'] ?></svg>
                <span><?= e($a['name']) ?></span>
              </div>
<?php } ?>
            </div>
          </article>
<?php } ?>

<?php if (!empty($property['location_available'])) { ?>
          <article id="location" class="pd-sec reveal">
            <span class="eyebrow">Property Location</span>
            <h2 class="serif">Location: <em class="gold-text"><?= e($property['location']) ?></em></h2>
            <div class="loc-grid">
<?php if ($property['map_url'] !== '') { ?>
              <div class="map-wrap glass" id="mapWrap">
                <iframe
                  src="<?= e($property['map_url']) ?>"
                  referrerpolicy="no-referrer-when-downgrade"
                  allowfullscreen
                  title="<?= e($property['name'] ?? 'Property') ?> location map"
                ></iframe>
              </div>
<?php } ?>
              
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
          <article id="enquire" class="pd-sec reveal<?= !empty($faq_items) ? ' pd-sec-n' : '' ?>">
            <div class="enq glass acc-edge">
              <div>
                <span class="eyebrow">Ready to view?</span>
                <h2 class="serif">Schedule a <em class="gold-text">private viewing.</em></h2>
                <p class="lead">Available units, keys and title deed paperwork — handled seamlessly by a DRE advisor.</p>
              </div>
              <form class="form" id="ctaForm" novalidate="">
                <input name="name" placeholder="Your name" autocomplete="name" required="" />
                <input id="ctaPhone" name="phone" type="tel" placeholder="Your phone" autocomplete="tel" required="" />
                <input type="hidden" name="phone_full" id="ctaPhoneFull" />
                <div class="err" id="ctaPhoneErr" role="alert">Please enter a valid phone number.</div>
                <input name="email" type="email" placeholder="Your email" autocomplete="email" />
                <input
                  name="message"
                  placeholder="Your message"
                  value="I'm interested in viewing <?= e($property['name']) ?>."
                />
                <input
                  type="hidden"
                  name="prop_name"
                  value="<?= e($property['name']) ?>"
                />
                <input
                  type="hidden"
                  name="prop_location"
                  value="<?= e($property['location'] ?? '') ?>"
                />
                <input
                  type="hidden"
                  name="prop_bedroom"
                  value="<?= e($property['beds'] ?? '') ?>"
                />
                <input
                  type="hidden"
                  name="developer"
                  value="<?= e($property['developer'] ?? '') ?>"
                />
                <input
                  type="hidden"
                  name="download_type"
                  value="Ready Property Enquiry"
                />
                <input
                  type="hidden"
                  name="page_url"
                  value="<?= e($property['url']) ?>"
                />
                <div class="err" id="ctaFormErr" role="alert"></div>
                <button type="submit" class="btn btn-gold" style="justify-content: center">Request viewing</button>
              </form>
            </div>
          </article>
        </div>

        <aside class="pd-side">
          <div class="side-card glass acc-edge">
            <small>Starting from</small>
            <div class="sc-price "><?= e($property['price_label']) ?></div>
            <ul class="sc-facts">
<?php if ($property['developer'] !== '') { ?>
              <li><span>Developer</span><b><?= e($property['developer']) ?></b></li>
<?php } ?>
              <li><span>Location</span><b><?= e($property['location']) ?></b></li>
              <li><span>Type</span><b><?= e($property['type']) ?></b></li>
              <li><span>Bedrooms</span><b><?= e($property['beds']) ?></b></li>
              <li><span>Handover</span><b>Ready to move in</b></li>
            </ul>
<?php
$has_brochure = true;
$has_payplan = !empty($property['payplan_url']);
$has_floorplan = !empty($property['floorplan_url']);
$dl_count = ($has_brochure ? 1 : 0) + ($has_payplan ? 1 : 0) + ($has_floorplan ? 1 : 0);
if ($dl_count > 0) { ?>
            <div class="sc-dl"<?= $dl_count === 1 ? ' style="grid-template-columns:1fr"' : '' ?>>
<?php if ($has_brochure) { ?>
              <button type="button" class="btn btn-gold" data-dl="Brochure"<?= !empty($property['brochure_url']) ? ' data-file="' . e($property['brochure_url']) . '"' : '' ?>>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                  <path d="M12 3v12M7 10l5 5 5-5M4 21h16"></path></svg
                >Brochure
              </button>
<?php } ?>
<?php if ($has_payplan) { ?>
              <button type="button" class="btn btn-glass" data-dl="Payment Plan" data-file="<?= e($property['payplan_url']) ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                  <path d="M12 3v12M7 10l5 5 5-5M4 21h16"></path></svg
                >Payment plan
              </button>
<?php } ?>
<?php if ($has_floorplan) { ?>
              <button type="button" class="btn btn-glass" data-dl="Floor Plan" data-file="<?= e($property['floorplan_url']) ?>"<?= $dl_count === 3 ? ' style="grid-column:1 / -1"' : '' ?>>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                  <path d="M12 3v12M7 10l5 5 5-5M4 21h16"></path></svg
                >Floor plan
              </button>
<?php } ?>
            </div>
<?php } ?>
            <div class="sc-ct">
              <a
                class="btn btn-glass sc-wa"
                href="<?= e($property['whatsapp']) ?>"
                target="_blank"
                rel="noopener"
                ><svg viewBox="0 0 24 24" fill="currentColor">
                  <path
                    d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm4.5 12.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 01-3.3-2.9c-.3-.4.3-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.4.1-.6.3-.2.2-.8.8-.8 2s.8 2.3.9 2.5c.1.2 1.6 2.5 4 3.5 1.5.6 2.1.7 2.8.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.1-1.2l-.4-.2z"
                  ></path></svg
                >WhatsApp</a
              >
              <button class="btn btn-glass" id="popinBtn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="16" height="16">
                  <rect x="2.5" y="6" width="13" height="12" rx="3"></rect>
                  <path d="M15.5 10.5l6-3.5v10l-6-3.5z"></path></svg
                >Video call
              </button>
            </div>
            <a class="sc-call" href="tel:<?= e($toll_free) ?>">Or call <b><?= e($toll_free) ?></b></a>
          </div>
        </aside>
      </div>
    </section>

<?php if (!empty($property['similar'])) { ?>
    <section id="similar" style="padding-top: 40px">
      <div class="wrap">
        <div class="head-row reveal">
          <div>
            <span class="eyebrow">More ready homes</span>
            <h2 class="serif">Similar <em class="gold-text">ready</em> properties</h2>
          </div>
          <div class="car-nav">
            <button id="simPrev" aria-label="Previous">←</button><button id="simNext" aria-label="Next">→</button>
          </div>
        </div>
        <div class="sim-track" id="simTrack">
<?php foreach ($property['similar'] as $sim) { ?>
          <article class="oc sim">
            <a class="oc-img" href="<?= e($sim['url']) ?>"
              ><img
                src="<?= e($sim['image']) ?>"
                alt="<?= e($sim['name']) ?>"
                loading="lazy"
              /><span class="oc-loc"><svg viewBox="0 0 24 24" fill="currentColor" width="14" height="14"><path d="M12 2a7 7 0 00-7 7c0 5.3 7 13 7 13s7-7.7 7-13a7 7 0 00-7-7zm0 9.5A2.5 2.5 0 1112 6.5a2.5 2.5 0 010 5z"></path></svg><?= e($sim['location']) ?></span></a
            >
            <div class="oc-b">
              <h3><a href="<?= e($sim['url']) ?>"><?= e($sim['name']) ?></a></h3>
              <div class="oc-meta">
                <div><small>Bedrooms</small><b><?= e($sim['beds']) ?></b></div>
                <div class="pr" style="text-align: right">
                  <small>Starting price</small><?= $sim['price_html'] ?>
                </div>
              </div>
            </div>
          </article>
<?php } ?>
        </div>
      </div>
    </section>
<?php } ?>

    <dialog class="lb" id="lb" aria-label="Photo gallery">
      <button class="lb-x" id="lbX" aria-label="Close">×</button
      ><button class="lb-n lb-p" id="lbP" aria-label="Previous">←</button><img id="lbImg" alt="" /><button
        class="lb-n lb-nx"
        id="lbN"
        aria-label="Next"
      >
        →
      </button>
      <p id="lbC"></p>
    </dialog>

    <dialog class="dl glass" id="dl" aria-label="Download">
      <form class="form" id="dlForm" data-done="A DRE advisor will send it to you shortly." novalidate="">
        <button type="button" class="sv-x" id="dlX" aria-label="Close">×</button>
        <div class="dl-fields" id="dlFields">
          <span class="eyebrow" id="dlEy">Download</span>
          <h2 class="serif">Get the <em class="gold-text" id="dlT">brochure</em></h2>
          <p class="lead"><?= e($property['name']) ?><?php if ($property['developer'] !== '') { ?> · <?= e($property['developer']) ?><?php } ?></p>
          <input name="name" placeholder="Your name" autocomplete="name" required="" />
          <input id="dlPhone" name="phone" type="tel" placeholder="Your phone" autocomplete="tel" required="" />
          <input type="hidden" name="phone_full" id="dlPhoneFull" />
          <div class="err" id="dlPhoneErr" role="alert">Please enter a valid phone number.</div>
          <input name="email" type="email" placeholder="Your email (we will send the file here)" autocomplete="email" required="" />
          <div class="err" id="dlFormErr" role="alert"></div>
          <input type="hidden" name="item" id="dlItem" value="Brochure" />
          <input type="hidden" name="project" value="<?= e($property['name']) ?>" />
          <input type="hidden" name="prop_location" value="<?= e($property['location'] ?? '') ?>" />
          <input type="hidden" name="prop_bedroom" value="<?= e($property['beds'] ?? '') ?>" />
          <input type="hidden" name="developer" value="<?= e($property['developer'] ?? '') ?>" />
          <input type="hidden" name="page_url" value="<?= e($property['url']) ?>" />
          <button type="submit" class="btn btn-gold" style="justify-content: center; margin-top: 6px">Send me the file</button>
        </div>
        <div class="dl-done" id="dlDone" hidden></div>
      </form>
    </dialog>

<?php include('common/footer.php'); ?>
