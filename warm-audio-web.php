<?php
// Browser-safe version of ai/cron/warm_blog_audio.php — for hosts where the owner cannot (or
// will not) use SSH / cPanel cron. Opens one URL in a browser; the page itself reloads every few
// seconds to do a little more work each time, so no single request ever runs long enough to
// trip the host's execution-time limit (it never calls set_time_limit() to get around that limit
// — a much longer-running script that did this once made the whole shared-hosting account
// unresponsive). Protect this URL: anyone who knows the key can run it, so change the key below
// before first use and delete this file once every blog+language pair is warmed.

header('Content-Type: text/html; charset=utf-8');

// Secret comes from .env (AUDIO_WARM_KEY) or the secrets file, never hardcoded here.
require_once __DIR__ . '/config/load.php';
$secret = secret('audio_warm_key');
if (!$secret || ($_GET['key'] ?? '') !== $secret) {
    http_response_code(403);
    exit('Forbidden.');
}

require __DIR__ . '/db/config.php';

$slugs = array_column(
    db_all("SELECT TRIM(blog_slug) AS slug FROM tbl_blog WHERE is_active = '1' AND TRIM(blog_slug) <> '' ORDER BY blog_id ASC"),
    'slug'
);
$langs = ['en-US', 'ar-SA', 'hi-IN', 'ur-PK', 'fr-FR', 'es-ES', 'ru-RU'];

// Build the same (slug, lang) worklist the CLI cron uses, so the two never drift apart.
$pairs = [];
foreach ($slugs as $slug) {
    foreach ($langs as $lang) {
        $pairs[] = [$slug, $lang];
    }
}
$total = count($pairs);

$offset = max(0, (int) ($_GET['offset'] ?? 0));
$batch = 1; // one (slug, lang) pair per page load — safely under any shared-host time limit

$log = [];
$done = $offset >= $total;

if (!$done) {
    for ($i = $offset; $i < min($offset + $batch, $total); $i++) {
        [$slug, $lang] = $pairs[$i];
        $lang_code = blog_audio_lang_code($lang);

        if ($lang_code !== 'en' && !is_file(blog_translation_cache_path($slug, $lang_code))) {
            $log[] = "SKIP  $slug ($lang) — not translated yet";
            continue;
        }

        $cache_path = blog_audio_cache_path($slug, $lang);
        if (is_file($cache_path) && filesize($cache_path) > 0) {
            $log[] = "CACHED $slug ($lang)";
            continue;
        }

        $url = generate_blog_audio($slug, $lang);
        $log[] = $url !== null ? "OK    $slug ($lang)" : "FAIL  $slug ($lang)";
    }
    $next_offset = $offset + $batch;
    $done = $next_offset >= $total;
}

$percent = $total > 0 ? round(min($offset + $batch, $total) / $total * 100, 1) : 100;
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Blog audio warm-up</title>
<?php if (!$done): ?>
<meta http-equiv="refresh" content="2;url=?key=<?= urlencode($secret) ?>&offset=<?= (int) $next_offset ?>">
<?php endif; ?>
<style>body{font-family:monospace;padding:24px;background:#111;color:#eee}
.bar{background:#333;border-radius:6px;overflow:hidden;height:22px;width:100%;max-width:480px;margin:12px 0}
.bar div{background:#4caf50;height:100%}
.line{opacity:.8}</style>
</head>
<body>
<h2><?= $done ? 'Done' : 'Warming blog audio…' ?></h2>
<p><?= min($offset + $batch, $total) ?> / <?= $total ?> pairs processed (<?= $percent ?>%)</p>
<div class="bar"><div style="width:<?= $percent ?>%"></div></div>
<?php foreach ($log as $line): ?>
<p class="line"><?= htmlspecialchars($line) ?></p>
<?php endforeach; ?>
<?php if ($done): ?>
<p><strong>All pairs processed. You can close this tab now — delete this file (warm-audio-web.php) from the server next.</strong></p>
<?php else: ?>
<p>This page will keep reloading itself every 2 seconds until finished. Leave this tab open — do not open the URL again in another tab.</p>
<?php endif; ?>
</body>
</html>
