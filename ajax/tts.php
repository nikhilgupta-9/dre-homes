<?php
// Text-to-speech audio proxy for the "Listen" button on blog-single.php (and any future page).
// Uses Microsoft Edge's free "Read Aloud" neural voices (via the afaya/edge-tts Composer
// package) — same no-API-key approach as the browser's own Edge Read Aloud feature, but
// callable from the server, with a proper male voice per language instead of a generic one.

require __DIR__ . '/../db/config.php';
require __DIR__ . '/../vendor/autoload.php';

use Afaya\EdgeTTS\Exception\EdgeTTSException;
use Afaya\EdgeTTS\Service\EdgeTTS;

// Male neural voice per language offered in the "Listen" language picker — picked for a
// stronger, more authoritative tone (news-anchor style voices where available), with the
// pitch nudged down a little further below for extra weight.
$voice_map = [
    'en-US' => 'en-US-ChristopherNeural',
    'ar-SA' => 'ar-SA-HamedNeural',
    'hi-IN' => 'hi-IN-MadhurNeural',
    'ur-PK' => 'ur-PK-AsadNeural',
    'fr-FR' => 'fr-FR-YvesNeural',
    'es-ES' => 'es-ES-AlvaroNeural',
    'ru-RU' => 'ru-RU-DmitryNeural',
    'zh-CN' => 'zh-CN-YunyangNeural',
];

// Google Translate's code per language, used only to translate non-English article text
// before it is spoken — the Edge voice above still reads whatever language it is given.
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
$voice = $voice_map[$lang_param] ?? $voice_map['en-US'];

$text = trim((string) ($_GET['text'] ?? ''));
if ($text === '') {
    http_response_code(400);
    exit;
}
$text = mb_substr($text, 0, 1000);

// Translate the (English) article text into the picked language before speaking it — otherwise
// the TTS voice just reads the English words with that language's accent, which is not what
// visitors expect from a language picker. MyMemory (mymemory.translated.net) is a free, keyless
// translation API meant for exactly this kind of use; on any failure, falls back to speaking the
// original English text instead of erroring out.
if ($tl !== 'en') {
    $translate_url = 'https://api.mymemory.translated.net/get?langpair=en|' . rawurlencode($tl)
        . '&q=' . rawurlencode($text);

    $tch = curl_init($translate_url);
    curl_setopt_array($tch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
        CURLOPT_TIMEOUT => 8,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $translate_raw = curl_exec($tch);
    $translate_status = curl_getinfo($tch, CURLINFO_HTTP_CODE);
    curl_close($tch);

    if ($translate_status === 200 && $translate_raw !== false) {
        $translate_json = json_decode($translate_raw, true);
        $translated = trim((string) ($translate_json['responseData']['translatedText'] ?? ''));
        if ($translated !== '' && stripos($translated, 'MYMEMORY WARNING') === false) {
            $text = mb_substr(html_entity_decode($translated, ENT_QUOTES, 'UTF-8'), 0, 1000);
        }
    } else {
        error_log('tts.php translate failed: status=' . $translate_status);
    }
}

// The Listen button fires one request per chunk in quick succession, and Microsoft's free
// endpoint occasionally refuses a request (429/connection reset) under that burst — retry
// once after a short pause before giving up, instead of breaking playback mid-article.
$audio = '';
$last_error = null;
for ($attempt = 1; $attempt <= 2; $attempt++) {
    try {
        // No pitch/rate override: Edge's neural voices already sound natural at their default
        // settings — shifting pitch artificially is what made the previous version sound synthetic.
        $tts = new EdgeTTS();
        $tts->synthesize($text, $voice);
        $audio = $tts->toRaw();
        $last_error = null;
        break;
    } catch (EdgeTTSException | \Throwable $e) {
        $last_error = $e;
        if ($attempt < 2) {
            usleep(400000);
        }
    }
}

if ($last_error !== null) {
    error_log('tts.php edge-tts failed: ' . $last_error->getMessage());
    http_response_code(502);
    exit;
}

if ($audio === '') {
    http_response_code(502);
    exit;
}

header('Content-Type: audio/mpeg');
header('Cache-Control: public, max-age=86400');
header('Content-Length: ' . strlen($audio));
echo $audio;
