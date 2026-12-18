<?php
// Save endpoint for translate-tool.php: accepts text already translated in the admin's own
// Chrome browser (via the built-in Translator API — no external translation service, so this
// never hits the rate limits that broke live, in-browser-free server-side translation) and
// writes it into the same cache file get_single_blog_data_translated() and generate_blog_audio()
// already read. The hash is always computed here from this server's own live blog row, so the
// cache is guaranteed to pass the hash check on the next real page view or cron run.
// Gated by the admin login session — no token, no public access.

require __DIR__ . '/../db/config.php';

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['email_id'])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'msg' => 'Not logged in to the admin panel.']);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'msg' => 'POST only']);
    exit;
}

$payload = json_decode((string) file_get_contents('php://input'), true) ?: [];

$slug = trim((string) ($payload['slug'] ?? ''));
if ($slug === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => 'slug required']);
    exit;
}

$lang_code = trim((string) ($payload['lang_code'] ?? '')) ?: '';
if (!in_array($lang_code, ['ar', 'hi', 'ur', 'fr', 'es', 'ru'], true)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => 'unsupported language']);
    exit;
}

$base = get_single_blog_data($slug);
if (!$base) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'msg' => 'blog not found']);
    exit;
}

$hash = md5($base['heading'] . '|' . $base['short_descp'] . '|' . $base['content_html']);

$data = [
    'heading' => $payload['heading_t'] ?? $base['heading'],
    'short_descp' => $payload['short_t'] ?? $base['short_descp'],
    'content_html' => $payload['content_t'] ?? $base['content_html'],
    'toc' => $payload['toc_t'] ?? ($base['toc'] ?? []),
    'related' => $payload['related_t'] ?? ($base['related'] ?? []),
    'prev' => $payload['prev_t'] ?? ($base['prev'] ?? null),
    'next' => $payload['next_t'] ?? ($base['next'] ?? null),
    'meta_tags' => [
        'meta_title' => $payload['meta_title_t'] ?? ($base['meta_tags']['meta_title'] ?? ''),
        'meta_description' => $payload['meta_descp_t'] ?? ($base['meta_tags']['meta_description'] ?? ''),
    ],
    'url' => BASE_URL . 'our-blogs/' . $lang_code . '/' . $base['slug'],
    'url_en' => BASE_URL . 'our-blogs/' . $base['slug'],
];

$cache_dir = blog_translation_cache_dir();
if (!is_dir($cache_dir) && !@mkdir($cache_dir, 0775, true) && !is_dir($cache_dir)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'cache dir not writable']);
    exit;
}

$cache_path = blog_translation_cache_path($base['slug'], $lang_code);
$tmp_path = $cache_path . '.' . bin2hex(random_bytes(4)) . '.tmp';
if (file_put_contents($tmp_path, json_encode(['hash' => $hash, 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) === false) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'could not write cache file']);
    exit;
}
rename($tmp_path, $cache_path);

echo json_encode(['status' => 'success', 'cache_file' => basename($cache_path), 'hash' => $hash]);
