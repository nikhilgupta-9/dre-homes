<?php
// Browser-triggerable version of warm_blog_audio.php, for hosts where the user doesn't want to
// touch the command line / cPanel cron fields. Open this page's URL (with the secret key) in a
// browser instead of running anything on a terminal. generate_blog_audio() already skips any
// article+language whose MP3 is already cached, so this is safe to open again and again — it
// only ever does the work that is still missing, and picks up where the last run left off if a
// shared-hosting request time limit cuts it off partway through.

// Secret comes from .env (AUDIO_WARM_KEY) or the secrets file, never hardcoded here.
require_once __DIR__ . '/config/load.php';
$secret = secret('audio_warm_key');

if (!$secret || ($_GET['key'] ?? '') !== $secret) {
    http_response_code(403);
    echo 'Forbidden. Add ?key=... with the correct secret to the URL.';
    exit;
}

header('Content-Type: text/plain; charset=utf-8');
ini_set('display_errors', '1');
error_reporting(E_ALL);

// Shared hosts sometimes disable these in php.ini; call them only if allowed, instead of a fatal error.
if (function_exists('set_time_limit')) {
    @set_time_limit(0);
}
if (function_exists('ignore_user_abort')) {
    @ignore_user_abort(true);
}

require __DIR__ . '/db/config.php';
while (ob_get_level() > 0) {
    ob_end_flush();
}

$slugs = db_all("SELECT TRIM(blog_slug) AS slug FROM tbl_blog WHERE is_active = '1' AND TRIM(blog_slug) <> ''");
$langs = ['en-US', 'ar-SA', 'hi-IN', 'ur-PK', 'fr-FR', 'es-ES', 'ru-RU'];

$warmed = 0;
$skipped = 0;
$failed = 0;
foreach ($slugs as $row) {
    $slug = $row['slug'];
    foreach ($langs as $lang) {
        $lang_code = blog_audio_lang_code($lang);
        if ($lang_code !== 'en' && !is_file(blog_translation_cache_path($slug, $lang_code))) {
            $skipped++;
            continue;
        }
        $url = generate_blog_audio($slug, $lang);
        if ($url === null) {
            $failed++;
            echo "FAIL  $slug ($lang)\n";
        } else {
            $warmed++;
        }
        @ob_flush();
        @flush();
        usleep(300000);
    }
}

echo "Done: $warmed warmed, $skipped skipped (not translated yet), $failed failed.\n";
