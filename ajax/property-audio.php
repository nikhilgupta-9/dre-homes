<?php
// Returns (generating it once, then reusing it forever) a real human-sounding narration MP3
// for an off-plan project — the "Listen" button on single-property.php / single-property-ar.php
// calls this first; if it fails (endpoint down, no text) custom.js falls back to the browser's
// own built-in voice instead. Mirrors ajax/blog-audio.php.

require __DIR__ . '/../db/config.php';

header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'msg' => 'Method not allowed.']);
    exit;
}

$slug = trim((string) ($_POST['slug'] ?? ''));
if ($slug === '') {
    echo json_encode(['status' => 'error', 'msg' => 'Missing property.']);
    exit;
}

$lang = trim((string) ($_POST['lang'] ?? 'en-US')) ?: 'en-US';

$url = generate_property_audio($slug, $lang);
if ($url === null) {
    echo json_encode(['status' => 'error', 'msg' => 'Could not generate audio right now.']);
    exit;
}

echo json_encode(['status' => 'success', 'url' => $url]);
