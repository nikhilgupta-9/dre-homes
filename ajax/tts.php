<?php
// Text-to-speech audio proxy for the "Listen" button on blog-single.php (and any future page).
// Uses the same public Google Translate TTS endpoint that the popular open-source gTTS library
// (https://github.com/pndurette/gTTS) relies on — no API key, and a far more natural voice than
// the browser's built-in SpeechSynthesis voices.

require __DIR__ . '/../db/config.php';

// Only languages offered in the "Listen" language picker.
$lang_map = [
    'en-US' => 'en',
    'ar-SA' => 'ar',
    'hi-IN' => 'hi',
    'ur-PK' => 'ur',
    'fr-FR' => 'fr',
    'es-ES' => 'es',
    'ru-RU' => 'ru',
    'zh-CN' => 'zh-CN',
];

$lang_param = (string) ($_GET['lang'] ?? 'en-US');
$tl = $lang_map[$lang_param] ?? 'en';

$text = trim((string) ($_GET['text'] ?? ''));
if ($text === '') {
    http_response_code(400);
    exit;
}
$text = mb_substr($text, 0, 200);

$url = 'https://translate.google.com/translate_tts?ie=UTF-8&tl=' . rawurlencode($tl)
    . '&client=tw-ob&q=' . rawurlencode($text);

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
    CURLOPT_TIMEOUT => 10,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_HTTPHEADER => ['Referer: https://translate.google.com/'],
]);
$audio = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_error($ch);
curl_close($ch);

if ($status !== 200 || $audio === false || $audio === '') {
    error_log('tts.php proxy failed: status=' . $status . ' error=' . $curl_error);
    http_response_code(502);
    exit;
}

header('Content-Type: audio/mpeg');
header('Cache-Control: public, max-age=86400');
header('Content-Length: ' . strlen($audio));
echo $audio;
