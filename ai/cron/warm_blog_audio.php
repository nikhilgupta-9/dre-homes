<?php
// Pre-generates the "Listen" narration MP3 for every active blog in every Listen-menu language
// so a visitor's first click plays an already-cached file instead of waiting for text-to-speech.
// generate_blog_audio() already skips any article+language whose MP3 is already cached, so
// re-running this costs nothing for blogs that haven't changed. For any language other than
// English, it now reads the already-translated text from translate-tool.php's cache (filled in
// the admin's own Chrome browser) instead of calling a translation API itself — so this cron
// is never blocked by the free translation APIs' rate limit, only text-to-speech runs here.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../../db/config.php';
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
        // For anything but English, only generate audio once translate-tool.php has actually
        // translated this blog into this language — otherwise this would fall back to a live
        // translation API call here, which just fails (rate-limited) and wastes a cron run.
        if ($lang_code !== 'en' && !is_file(blog_translation_cache_path($slug, $lang_code))) {
            $skipped++;
            continue;
        }
        $url = generate_blog_audio($slug, $lang);
        if ($url === null) {
            $failed++;
            echo "FAIL  $slug ($lang)\n";
            continue;
        }
        $warmed++;
        usleep(300000);
    }
}

echo "Done: $warmed warmed, $skipped skipped (not translated yet), $failed failed.\n";
