<?php
// Admin-only tool: bulk-translates every blog into 6 languages using Chrome's own built-in,
// on-device Translator API (window.Translator) — this runs in the admin's browser, not on the
// server, so it never hits the rate limits that block the free translation APIs when called
// from this server's own IP (confirmed earlier). Open this page in desktop Google Chrome
// (version 138+) while logged in to the admin panel, then press "Translate everything" and
// leave the tab open until it says Done — each blog+language is saved to the server as soon as
// it finishes, so closing the tab partway through only leaves the rest for next time.
require_once('db/config.php');

if (empty($_SESSION['email_id'])) {
    http_response_code(403);
    echo '<h1>Not logged in</h1><p>Log in to the admin panel first, then open this page again.</p>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Translate blogs — DRE Homes admin tool</title>
<style>
  body { font-family: -apple-system, Segoe UI, Arial, sans-serif; max-width: 820px; margin: 40px auto; padding: 0 20px; color: #1c1c1c; }
  h1 { font-size: 22px; }
  .note { background: #fff8e1; border: 1px solid #f0d888; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; }
  button { font-size: 15px; padding: 10px 18px; border-radius: 8px; border: 1px solid #333; background: #1c1c1c; color: #fff; cursor: pointer; }
  button:disabled { opacity: .5; cursor: default; }
  #prepare { margin-bottom: 16px; }
  #prepare .lang-btn { font-size: 13px; padding: 7px 12px; margin: 0 8px 8px 0; background: #fff; color: #1c1c1c; border: 1px solid #ccc; }
  #prepare .lang-btn.done { background: #e8f5e9; border-color: #4caf50; color: #2e7d32; cursor: default; }
  #prepare .lang-btn.failed { background: #ffebee; border-color: #f44336; color: #c62828; }
  #bar { height: 10px; background: #eee; border-radius: 6px; overflow: hidden; margin: 16px 0; }
  #bar i { display: block; height: 100%; background: #2e7d32; width: 0%; transition: width .2s; }
  #log { font-family: ui-monospace, Menlo, monospace; font-size: 13px; background: #0d1117; color: #c9d1d9; padding: 14px; border-radius: 8px; height: 360px; overflow-y: auto; white-space: pre-wrap; }
  .ok { color: #4caf50; } .err { color: #f44336; } .skip { color: #888; }
</style>
</head>
<body>
<h1>Translate all blogs (6 languages)</h1>
<div class="note">
  Must be opened in <b>desktop Google Chrome (138+)</b>. Translation happens inside this tab —
  keep it open until it says <b>Done</b>. Each blog+language is saved to the server the moment
  it finishes, so it's safe to close early and resume later.
  <br><br>
  <b>First, click each language button below once</b> (in any order, a second or two apart).
  Chrome only lets a brand-new language's voice/model start downloading from a real, direct
  click — clicking them one at a time, rather than all at once, is what makes every language
  download instead of only the first one or two. A button turns green once that language is
  ready. Once all 6 are green, "Translate everything" below will start working.
</div>
<p id="status">Checking browser support…</p>
<div id="prepare"></div>
<button id="start" disabled>Translate everything</button>
<div id="bar"><i></i></div>
<div id="log"></div>

<script>
var LANGS = { ar: 'Arabic', hi: 'Hindi', ur: 'Urdu', fr: 'French', es: 'Spanish', ru: 'Russian' };
var statusEl = document.getElementById('status');
var startBtn = document.getElementById('start');
var logEl = document.getElementById('log');
var barEl = document.querySelector('#bar i');
var translators = {};
var unsupported = {};

function log(line, cls) {
  var d = document.createElement('div');
  if (cls) d.className = cls;
  d.textContent = line;
  logEl.appendChild(d);
  logEl.scrollTop = logEl.scrollHeight;
}

var prepareEl = document.getElementById('prepare');
var langButtons = {};

// Both earlier approaches — one Translator.create() after another with await, and firing all
// 6 at once from a single click — ran into the same wall: Chrome only lets a new language
// model actually start downloading when the call is still inside a *direct* click, and either
// starting several downloads from one click, or waiting through an earlier download before
// starting the next, uses up that click's "freshness" for the languages after the first one or
// two. The fix is one real button, one real click, per language: each button below calls
// Translator.create() for just its own language, directly inside its own click handler, so
// every language gets a fresh, genuine gesture to download from.
function buildPrepareButtons() {
  Object.keys(LANGS).forEach(function (lang) {
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'lang-btn';
    btn.textContent = 'Prepare ' + LANGS[lang];
    btn.addEventListener('click', function () {
      btn.disabled = true;
      btn.textContent = 'Downloading ' + LANGS[lang] + '…';
      Translator.create({ sourceLanguage: 'en', targetLanguage: lang }).then(function (t) {
        translators[lang] = t;
        btn.className = 'lang-btn done';
        btn.textContent = '✓ ' + LANGS[lang] + ' ready';
        checkAllPrepared();
      }).catch(function (e) {
        unsupported[lang] = e.message || 'not supported';
        btn.disabled = false;
        btn.className = 'lang-btn failed';
        btn.textContent = LANGS[lang] + ' failed — click to retry';
        checkAllPrepared();
      });
    });
    langButtons[lang] = btn;
    prepareEl.appendChild(btn);
  });
}

function checkAllPrepared() {
  var langs = Object.keys(LANGS);
  var settled = langs.every(function (lang) { return translators[lang] || unsupported[lang]; });
  startBtn.disabled = !settled || !('Translator' in window);
  if (settled) {
    statusEl.textContent = 'Languages prepared. Ready to translate.';
  }
}

async function getTranslator(lang) {
  if (unsupported[lang]) {
    throw new Error(unsupported[lang]);
  }
  if (!translators[lang]) {
    translators[lang] = await Translator.create({ sourceLanguage: 'en', targetLanguage: lang });
  }
  return translators[lang];
}

// Translates the plain text inside each top-level heading/paragraph/list-item block, keeping
// the tag itself (and its id, for table-of-contents anchors) — same approach as the server's
// own translate_html_blocks(), just run by the browser's own model instead of a network call.
async function translateHtmlBlocks(html, lang) {
  var t = await getTranslator(lang);
  var div = document.createElement('div');
  div.innerHTML = html;
  var blocks = div.querySelectorAll('h1,h2,h3,h4,h5,h6,p,li');
  for (var i = 0; i < blocks.length; i++) {
    var el = blocks[i];
    var plain = (el.textContent || '').trim();
    if (!plain) continue;
    try {
      el.textContent = await t.translate(plain);
    } catch (e) { /* leave this block in English rather than fail the whole article */ }
  }
  return div.innerHTML;
}

async function translateText(text, lang) {
  text = (text || '').trim();
  if (!text) return text;
  var t = await getTranslator(lang);
  try { return await t.translate(text); } catch (e) { return text; }
}

async function translateBlog(slug, lang) {
  var r = await fetch('ajax/translate-tool-data.php?slug=' + encodeURIComponent(slug));
  var j = await r.json();
  if (j.status !== 'success') throw new Error(j.msg || 'fetch failed');
  var base = j.data;

  var heading_t = await translateText(base.heading, lang);
  var short_t = await translateText(base.short_descp, lang);
  var content_t = await translateHtmlBlocks(base.content_html, lang);

  var toc_t = [];
  for (var i = 0; i < (base.toc || []).length; i++) {
    var t = Object.assign({}, base.toc[i]);
    t.title = await translateText(t.title, lang);
    toc_t.push(t);
  }
  var related_t = [];
  for (var i = 0; i < (base.related || []).length; i++) {
    var r2 = Object.assign({}, base.related[i]);
    r2.heading = await translateText(r2.heading, lang);
    related_t.push(r2);
  }
  var prev_t = base.prev ? Object.assign({}, base.prev, { heading: await translateText(base.prev.heading, lang) }) : null;
  var next_t = base.next ? Object.assign({}, base.next, { heading: await translateText(base.next.heading, lang) }) : null;
  var meta_title_t = await translateText((base.meta_tags || {}).meta_title, lang);
  var meta_descp_t = await translateText((base.meta_tags || {}).meta_description, lang);

  var save = await fetch('ajax/translate-tool-save.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      slug: slug, lang_code: lang,
      heading_t: heading_t, short_t: short_t, content_t: content_t,
      toc_t: toc_t, related_t: related_t, prev_t: prev_t, next_t: next_t,
      meta_title_t: meta_title_t, meta_descp_t: meta_descp_t,
    }),
  });
  var sj = await save.json();
  if (sj.status !== 'success') throw new Error(sj.msg || 'save failed');
}

if (!('Translator' in window)) {
  statusEl.textContent = 'This browser cannot translate (no window.Translator). Open this page in desktop Google Chrome 138 or newer.';
} else {
  statusEl.textContent = 'Click each language button below to prepare it.';
  buildPrepareButtons();
}

startBtn.addEventListener('click', async function () {
  startBtn.disabled = true;
  log('Fetching list of blogs that still need translating…');
  var r = await fetch('ajax/translate-tool-data.php?list=1');
  var j = await r.json();
  if (j.status !== 'success') { log('Could not get blog list: ' + j.msg, 'err'); return; }

  var jobs = [];
  j.blogs.forEach(function (b) {
    b.needed.forEach(function (lang) { jobs.push({ slug: b.slug, heading: b.heading, lang: lang }); });
  });
  log(jobs.length + ' blog+language jobs to do.');

  var done = 0, skipped = 0;
  for (var i = 0; i < jobs.length; i++) {
    var job = jobs[i];
    if (unsupported[job.lang]) {
      log('SKIP  ' + job.slug + '  [' + LANGS[job.lang] + '] — language unavailable in this browser', 'skip');
      skipped++;
      done++;
      barEl.style.width = Math.round(done / jobs.length * 100) + '%';
      continue;
    }
    try {
      await translateBlog(job.slug, job.lang);
      log('OK    ' + job.slug + '  [' + LANGS[job.lang] + ']', 'ok');
    } catch (e) {
      log('FAIL  ' + job.slug + '  [' + LANGS[job.lang] + ']: ' + e.message, 'err');
    }
    done++;
    barEl.style.width = Math.round(done / jobs.length * 100) + '%';
  }
  log('Done: ' + done + '/' + jobs.length + ' jobs (' + skipped + ' skipped: language unsupported).', 'ok');
  statusEl.textContent = 'Done.';
});
</script>
</body>
</html>
