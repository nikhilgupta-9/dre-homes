<?php
// Keeps the Arabic blog translation cache warm: run on a schedule (cPanel cron) so a new or
// edited blog is already translated by the time a visitor opens its /our-blogs/ar/<slug> page,
// instead of that first visitor waiting for the translation call.
// get_single_blog_data_translated() already skips any blog whose cache still matches its
// current content hash, so an unchanged blog costs nothing here beyond one cache-file read.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../../db/config.php';
while (ob_get_level() > 0) {
    ob_end_flush();
}

$slugs = db_all("SELECT TRIM(blog_slug) AS slug FROM tbl_blog WHERE is_active = '1' AND TRIM(blog_slug) <> ''");

$warmed = 0;
$failed = 0;
foreach ($slugs as $row) {
    $slug = $row['slug'];
    $data = get_single_blog_data_translated($slug, 'ar');
    if (empty($data)) {
        $failed++;
        echo "FAIL  $slug\n";
        continue;
    }
    $warmed++;
    // Be gentle with the free translation API: a short pause between articles only matters
    // for blogs that actually needed translating (cached ones return instantly above).
    usleep(300000);
}

echo "Done: $warmed warmed, $failed failed, " . count($slugs) . " total.\n";
