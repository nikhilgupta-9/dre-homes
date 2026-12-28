<?php
// Gradually warms the Arabic off-plan property cache (/property/ar/<slug>): with 1000+ active
// projects, translating all of them in one run would hammer the free translation API, so this
// only translates a small daily batch (default 5) of projects that do not have a current
// translation cached yet, oldest prj_id first. Run this once a day (cPanel cron) — each day it
// picks up where the last run left off, and an already-cached, unchanged project costs nothing
// beyond one cache-file read.
//
// This is the optional real-cron path. The site also self-warms without any server cron via
// trigger_daily_property_translation_warmup() (called from common/footer.php) — run this one
// too only if you want the batch to happen on a schedule even on a day with no site visitors.
//
//   php ai/cron/warm_property_translations.php                warm up to 5 untranslated projects
//   php ai/cron/warm_property_translations.php --limit=20      warm up to 20 instead
//   php ai/cron/warm_property_translations.php --dry-run       list what would be warmed, translate nothing

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../../db/config.php';
while (ob_get_level() > 0) {
    ob_end_flush();
}

$options = array_slice($argv, 1);
$dry_run = in_array('--dry-run', $options, true);
$limit = 5;
foreach ($options as $opt) {
    if (preg_match('/^--limit=(\d+)$/', $opt, $m)) {
        $limit = max(1, (int) $m[1]);
    }
}

if ($dry_run) {
    $slugs = db_all(
        "SELECT TRIM(proj_slug) AS slug FROM tbl_proj
            WHERE is_active = '1' AND prj_type_id IN (1, 4) AND TRIM(proj_slug) <> ''
            ORDER BY prj_id ASC"
    );
    $pending = array_values(array_filter($slugs, function ($row) {
        return !property_translation_is_cached($row['slug'], 'ar');
    }));
    foreach (array_slice($pending, 0, $limit) as $row) {
        echo "WOULD WARM  {$row['slug']}\n";
    }
    echo 'Done: ' . min($limit, count($pending)) . ' of ' . count($pending) . " pending would be warmed (dry run).\n";
    exit;
}

$result = warm_property_translations_batch($limit, 'ar');
echo "Done: {$result['warmed']} warmed, {$result['total']} active projects, " . ($result['total'] - $result['warmed']) . " still pending (or already cached).\n";
