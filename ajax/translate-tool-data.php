<?php
// Read endpoint for translate-tool.php (the admin's in-browser bulk translation tool).
// Lists blogs needing translation, or returns one blog's full data to translate.
// Gated by the same admin login session the admin panel itself uses — no token, no
// public access, unlike the temporary dump-blog-data.php this replaces.

require __DIR__ . '/../db/config.php';

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['email_id'])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'msg' => 'Not logged in to the admin panel.']);
    exit;
}

$langs = ['ar', 'hi', 'ur', 'fr', 'es', 'ru'];

if (($_GET['list'] ?? '') === '1') {
    $blogs = select_all('tbl_blog', "is_active = '1' ORDER BY blog_id DESC");
    $out = [];
    foreach ($blogs as $b) {
        $slug = trim(str_replace('/', '', (string) $b['blog_slug']));
        if ($slug === '') {
            continue;
        }
        $base = get_single_blog_data($slug);
        if (!$base) {
            continue;
        }
        $hash = md5($base['heading'] . '|' . $base['short_descp'] . '|' . $base['content_html']);
        $needed = [];
        foreach ($langs as $lang_code) {
            $cache_path = blog_translation_cache_path($slug, $lang_code);
            $cached = is_file($cache_path) ? json_decode((string) file_get_contents($cache_path), true) : null;
            $ok = is_array($cached) && ($cached['hash'] ?? '') === $hash && !empty($cached['data']);
            if (!$ok) {
                $needed[] = $lang_code;
            }
        }
        if ($needed) {
            $out[] = ['slug' => $slug, 'heading' => $base['heading'], 'needed' => $needed];
        }
    }
    echo json_encode(['status' => 'success', 'blogs' => $out]);
    exit;
}

$slug = trim((string) ($_GET['slug'] ?? ''));
if ($slug === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => 'slug required']);
    exit;
}

$data = get_single_blog_data($slug);
if (!$data) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'msg' => 'blog not found']);
    exit;
}

unset($data['blog']);

echo json_encode(['status' => 'success', 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
