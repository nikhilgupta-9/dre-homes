<?php
// Generates (once, cached forever) ONE studio-mastered continuous neural voiceover MP3 per
// property & language for the Luxury Live Cinema Tour on single-property.php.
//
// Quality upgrades (v4):
// - Premium Multilingual/Neural Edge voices (AndrewMultilingual / BrianMultilingual /
//   AvaMultilingual for English, UAE Hamdan for Arabic, Madhur/Swara for Hindi, etc.)
// - Voice fallback rotation cuts transient HTTP 429 failures while keeping studio quality
// - Studio vocal mastering via ffmpeg (highpass + presence EQ + gentle de-ess + broadcast
//   compression + EBU R128 loudnorm at -16 LUFS, 44.1 kHz / 128 kbps MP3) for crystal-clear
//   voice on both laptop and phone speakers — ZERO API cost!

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

// Ordered list of clearest, warmest luxury narrator voices per language (tries next on 429)
function tour_vo_voice_candidates($lang_code)
{
    $map = [
        'en' => [
            ['en-US-AndrewMultilingualNeural', '-4%'],
            ['en-US-BrianMultilingualNeural', '-4%'],
            ['en-US-AvaMultilingualNeural', '-3%'],
        ],
        'ar' => [
            ['ar-AE-HamdanNeural', '-8%'],
            ['ar-AE-FatimaNeural', '-6%'],
        ],
        'hi' => [
            ['hi-IN-MadhurNeural', '-4%'],
            ['hi-IN-SwaraNeural', '-3%'],
        ],
        'ur' => [
            ['ur-PK-AsadNeural', '-4%'],
            ['ur-PK-UzmaNeural', '-3%'],
        ],
        'fr' => [
            ['fr-FR-HenriNeural', '-3%'],
            ['fr-FR-VivienneMultilingualNeural', '-3%'],
        ],
        'es' => [
            ['es-ES-AlvaroNeural', '-3%'],
            ['es-ES-ElviraNeural', '-3%'],
        ],
        'ru' => [
            ['ru-RU-DmitryNeural', '-3%'],
            ['ru-RU-SvetlanaNeural', '-3%'],
        ],
    ];
    return $map[$lang_code] ?? $map['en'];
}

// Clean punctuation for smooth, natural vocal pacing without slurring or robotic symbols
function tour_vo_clean_text($text, $lang_code)
{
    $t = trim(html_entity_decode(strip_tags((string) $text), ENT_QUOTES, 'UTF-8'));
    if ($lang_code === 'en') {
        $t = str_replace([' & ', '&', '|', '·', '—', '–'], [' and ', ' and ', ', ', ', ', ', ', ', '], $t);
    } else {
        $t = str_replace(['|', '·', '—', '–'], [', ', ', ', ', ', ', '], $t);
    }
    $t = preg_replace('/\s+/', ' ', $t);
    $t = preg_replace('/\s+([,.!?])/', '$1', $t);
    return trim($t);
}

// Synthesize with premium voice candidates (returns raw MP3 bytes or false)
function tour_vo_synthesize($text, $lang_code)
{
    $candidates = tour_vo_voice_candidates($lang_code);
    $format = \Afaya\EdgeTTS\Config\Constants::OUTPUT_FORMAT['AUDIO_24KHZ_96KBITRATE_MONO_MP3'];
    foreach ($candidates as $idx => [$voice, $rate]) {
        try {
            $tts = new \Afaya\EdgeTTS\Service\EdgeTTS();
            $tts->synthesize($text, $voice, [
                'rate' => $rate,
                'volume' => '+8%',
                'outputFormat' => $format,
            ]);
            $info = $tts->getAudioInfo();
            if (($info['size'] ?? 0) >= 800) {
                return ['bytes' => $tts->toRaw(), 'voice' => $voice];
            }
        } catch (\Throwable $e) {
            error_log('Cinema Tour TTS failed (' . $voice . '): ' . $e->getMessage());
        }
        if ($idx < count($candidates) - 1) {
            usleep(650000);
        }
    }
    return false;
}

// Broadcast vocal mastering chain via local ffmpeg for crisp, warm, clear playback
function tour_vo_master_mp3($raw_path, $out_path)
{
    $ffmpeg = tour_vo_bin('ffmpeg');
    $filter = implode(',', [
        'highpass=f=85',
        'equalizer=f=240:t=q:w=1.2:g=1.2',
        'equalizer=f=3200:t=q:w=1.1:g=3.2',
        'equalizer=f=6800:t=q:w=1.5:g=-1.6',
        'acompressor=threshold=-20dB:ratio=2.6:attack=12:release=120:makeup=2',
        'loudnorm=I=-16:TP=-1.5:LRA=9',
    ]);
    $cmd = escapeshellarg($ffmpeg)
        . ' -y -hide_banner -loglevel error -i ' . escapeshellarg($raw_path)
        . ' -af ' . escapeshellarg($filter)
        . ' -ar 44100 -ac 1 -c:a libmp3lame -b:a 128k '
        . escapeshellarg($out_path) . ' 2>&1';
    $out = [];
    $code = 1;
    @exec($cmd, $out, $code);
    return ($code === 0 && is_file($out_path) && filesize($out_path) > 800);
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
    @exec(escapeshellarg(tour_vo_bin('ffmpeg')) . ' -hide_banner -i ' . escapeshellarg($mp3_path) . ' -af silencedetect=noise=-34dB:d=0.22 -f null - 2>&1', $sout, $scode);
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

// Natural, crisp spoken script joined cleanly with natural sentence pauses
$spoken_lines = array_map(function ($s) use ($lang_code) {
    $clean = tour_vo_clean_text($s, $lang_code);
    return rtrim($clean, '.!?।۔, ') . '.';
}, $t_lines);
$full_script = implode('  ', $spoken_lines);

$synth = tour_vo_synthesize($full_script, $lang_code);
$has_mp3 = false;
$used_voice = '';
if (is_array($synth) && !empty($synth['bytes'])) {
    $used_voice = $synth['voice'];
    $raw_tmp = $mp3_path . '.raw.' . bin2hex(random_bytes(3)) . '.mp3';
    $out_tmp = $mp3_path . '.m.' . bin2hex(random_bytes(3)) . '.mp3';
    if (@file_put_contents($raw_tmp, $synth['bytes']) !== false) {
        if (tour_vo_master_mp3($raw_tmp, $out_tmp) && @rename($out_tmp, $mp3_path)) {
            $has_mp3 = true;
            @unlink($raw_tmp);
        } elseif (@rename($raw_tmp, $mp3_path)) {
            // Fallback to clean unmastered neural MP3 if ffmpeg isn't installed on host
            $has_mp3 = true;
            @unlink($out_tmp);
        } else {
            @unlink($raw_tmp);
            @unlink($out_tmp);
        }
    }
}

$timing = $has_mp3 ? tour_vo_timestamps($mp3_path, $t_lines) : ['duration' => count($t_lines) * 5.2, 'segments' => []];
$payload = [
    'voice' => $used_voice,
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
    'voice' => $used_voice,
    'audio_url' => $has_mp3 ? $mp3_url : '',
    'duration' => $payload['duration'],
    'segments' => $payload['segments'],
    'lines' => $payload['lines'],
    'captions' => $payload['captions'],
], JSON_UNESCAPED_UNICODE);
