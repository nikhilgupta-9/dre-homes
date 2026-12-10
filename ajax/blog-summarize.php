<?php
// AI-free summary for a blog article (the "Summarize" button on blog-single.php, next to the date).
// Uses summarize_text() in db/functions.php — a local extractive summarizer, no external API/key needed.

require __DIR__ . '/../db/config.php';

header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'msg' => 'Method not allowed.']);
    exit;
}

$slug = trim((string) ($_POST['slug'] ?? ''));
if ($slug === '') {
    echo json_encode(['status' => 'error', 'msg' => 'Missing article.']);
    exit;
}

$blog = db_row("SELECT blog_heading, blog_short_descp, blog_long_descp FROM tbl_blog WHERE TRIM(blog_slug) = ? AND is_active = '1' LIMIT 1", [$slug]);
if (!$blog) {
    echo json_encode(['status' => 'error', 'msg' => 'Article not found.']);
    exit;
}

$text = trim(strip_tags((string) ($blog['blog_long_descp'] ?: $blog['blog_short_descp'])));
$text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');

$summary = summarize_text($text, 5);
if ($summary === '') {
    echo json_encode(['status' => 'error', 'msg' => 'Nothing to summarize.']);
    exit;
}

echo json_encode(['status' => 'success', 'summary' => $summary]);
