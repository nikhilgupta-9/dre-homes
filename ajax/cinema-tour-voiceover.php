<?php
// Generates (once, cached forever) ONE crystal-clear continuous neural voiceover MP3 per
// property & language for the Luxury Live Cinema Tour on single-property.php.
//
// Shares build_cinema_tour_script() and get_cached_cinema_tour_voiceover() with
// single-property.php so cached properties start instantly (0ms) and uncached properties
// warm up silently in the background with zero dead air.

require __DIR__ . '/../db/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'msg' => 'Method not allowed.']);
    exit;
}

$slug = trim((string) ($_POST['slug'] ?? ''));
$lang = trim((string) ($_POST['lang'] ?? 'en-US')) ?: 'en-US';
$allowed_langs = ['en-US', 'ar-SA', 'hi-IN', 'ur-PK', 'fr-FR', 'es-ES', 'ru-RU'];
if (!in_array($lang, $allowed_langs, true)) {
    $lang = 'en-US';
}
if ($slug === '') {
    echo json_encode(['status' => 'error', 'msg' => 'Missing property.']);
    exit;
}

$property = get_offplan_project($slug);
if (!$property) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'msg' => 'Property not found.']);
    exit;
}

$script = build_cinema_tour_script($property);
$lines = $script['lines'];
$captions = $script['captions'];

// Fast disk cache hit
$cached_pack = get_cached_cinema_tour_voiceover($slug, $lines, $lang);
if ($cached_pack !== null) {
    echo json_encode($cached_pack, JSON_UNESCAPED_UNICODE);
    exit;
}

$paths = cinema_tour_voiceover_paths($slug, $lines, $lang);
$lang_code = $paths['lang_code'];
$is_rtl = $paths['is_rtl'];
$cache_dir = $paths['cache_dir'];
$mp3_path = $paths['mp3_path'];
$mp3_url = $paths['mp3_url'];
$meta_path = $paths['meta_path'];

if (!is_dir($cache_dir) && !@mkdir($cache_dir, 0775, true) && !is_dir($cache_dir)) {
    echo json_encode(['status' => 'error', 'msg' => 'Audio cache folder is not writable.']);
    exit;
}

function tour_vo_bin($name)
{
    foreach (["/opt/homebrew/bin/{$name}", "/usr/local/bin/{$name}", "/usr/bin/{$name}"] as $c) {
        if (is_file($c) && is_executable($c)) {
            return $c;
        }
    }
    return $name;
}

function tour_vo_timestamps($mp3_path, array $lines)
{
    $n = count($lines);
    $duration = 0.0;
    $out = [];
    $code = 1;
    @exec(escapeshellarg(tour_vo_bin('ffprobe')) . ' -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 ' . escapeshellarg($mp3_path) . ' 2>/dev/null', $out, $code);
    if ($code === 0 && !empty($out[0])) {
        $duration = max(1.0, (float) trim($out[0]));
    }
    if ($duration <= 0) {
        $total_chars = max(1, array_sum(array_map(function ($s) { return mb_strlen($s, 'UTF-8'); }, $lines)));
        $duration = max($n * 4.5, $total_chars / 13.0);
    }

    $weights = [];
    foreach ($lines as $line) {
        $weights[] = max(12, mb_strlen($line, 'UTF-8') + 10);
    }
    $sum_w = array_sum($weights);

    $silences = [];
    $sout = [];
    $scode = 1;
    @exec(escapeshellarg(tour_vo_bin('ffmpeg')) . ' -hide_banner -i ' . escapeshellarg($mp3_path) . ' -af silencedetect=noise=-32dB:d=0.22 -f null - 2>&1', $sout, $scode);
    if ($scode === 0 && $sout) {
        $cur_start = null;
        foreach ($sout as $sline) {
            if (preg_match('/silence_start:\s*([0-9.]+)/', $sline, $m)) {
                $cur_start = (float) $m[1];
            } elseif (preg_match('/silence_end:\s*([0-9.]+)/', $sline, $m) && $cur_start !== null) {
                $mid = ($cur_start + (float) $m[1]) / 2.0;
                if ($mid > 0.8 && $mid < $duration - 0.5) {
                    $silences[] = $mid;
                }
                $cur_start = null;
            }
        }
    }

    $boundaries = [0.0];
    $acc = 0.0;
    for ($i = 0; $i < $n - 1; $i++) {
        $acc += $weights[$i];
        $est = ($acc / $sum_w) * $duration;
        $prev_b = $boundaries[$i];
        $best = $est;
        $best_dist = 2.2;
        foreach ($silences as $sp) {
            if ($sp <= $prev_b + 1.8 || $sp >= $duration - 1.5) {
                continue;
            }
            $d = abs($sp - $est);
            if ($d < $best_dist) {
                $best_dist = $d;
                $best = $sp;
            }
        }
        $boundaries[] = round($best, 2);
    }
    $boundaries[] = round($duration, 2);

    $segments = [];
    for ($i = 0; $i < $n; $i++) {
        $segments[] = [
            'start' => $boundaries[$i],
            'end' => max($boundaries[$i] + 2.0, $boundaries[$i + 1]),
        ];
    }
    return ['duration' => round($duration, 2), 'segments' => $segments];
}

// Translate narration + caption cards using the repo's existing translator
$t_lines = $lines;
$t_captions = $captions;
if ($lang_code !== 'en' && function_exists('translate_for_narration')) {
    foreach ($lines as $i => $line) {
        $tr = trim((string) translate_for_narration($line, $lang_code));
        if ($tr !== '') {
            $t_lines[$i] = $tr;
        }
    }
    $memo = [];
    $tr_one = function ($txt) use (&$memo, $lang_code) {
        $txt = trim((string) $txt);
        if ($txt === '') return '';
        if (isset($memo[$txt])) return $memo[$txt];
        $res = trim((string) translate_for_narration($txt, $lang_code));
        return $memo[$txt] = ($res !== '' ? $res : $txt);
    };
    foreach ($captions as $i => $cap) {
        $t_captions[$i] = [
            'eyebrow' => $tr_one($cap['eyebrow']),
            'title' => $tr_one($cap['title']),
            'sub' => $tr_one($cap['sub']),
        ];
    }
}

// ONE single Edge TTS request per language (avoids HTTP 429 burst throttling)
$full_script = implode(' ... ', array_map(function ($s) {
    return rtrim(trim($s), '.!?।۔') . '.';
}, $t_lines));

$mp3_bytes = false;
if (function_exists('fetch_tts_chunk_mp3')) {
    $mp3_bytes = fetch_tts_chunk_mp3($full_script, $lang_code);
}
$has_mp3 = false;
if (is_string($mp3_bytes) && strlen($mp3_bytes) > 500) {
    $tmp = $mp3_path . '.' . bin2hex(random_bytes(3)) . '.tmp';
    if (@file_put_contents($tmp, $mp3_bytes) !== false && @rename($tmp, $mp3_path)) {
        $has_mp3 = true;
    }
}

$timing = $has_mp3 ? tour_vo_timestamps($mp3_path, $t_lines) : ['duration' => count($t_lines) * 5.2, 'segments' => []];
$payload = [
    'duration' => $timing['duration'],
    'segments' => $timing['segments'],
    'lines' => $t_lines,
    'captions' => $t_captions,
];
if ($has_mp3) {
    @file_put_contents($meta_path, json_encode($payload, JSON_UNESCAPED_UNICODE));
}

echo json_encode([
    'status' => 'success',
    'lang' => $lang,
    'rtl' => $is_rtl,
    'audio_url' => $has_mp3 ? $mp3_url : '',
    'duration' => $payload['duration'],
    'segments' => $payload['segments'],
    'lines' => $payload['lines'],
    'captions' => $payload['captions'],
], JSON_UNESCAPED_UNICODE);
