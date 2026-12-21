<?php
// Builds one ~25s cinematic property film MP4 per project straight from its gallery photos
// using local ffmpeg (zero AI API cost).
//
// Upgrades included:
// - Aspect-ratio safe cover crop (zero stretching on 2:1, 4:3, portrait, or square photos)
// - No -loop 1 snap-back glitch (exact duration, clean fade-in & fade-out)
// - Cosine-eased luxury Ken Burns camera moves (6 varied directions)
// - Subtle warm architectural color grade + soft edge vignette
// - Standard TV-range yuv420p (BT.709) + CRF compression for crisp, Safari/iOS/WhatsApp-safe MP4
// - Optional royalty-free ambient track at assets/audio/tour-ambient.mp3 (silently skipped if absent)
//
// Called from db/functions.php (run_property_video_tour_build) — never directly from a page.

class VideoTourBuilder
{
    private $config;
    private $media_dir; // admin_nsrdwsc/assets/media/, trailing slash
    private $root_dir;  // project root, trailing slash

    public function __construct(array $config, $media_dir, $root_dir = null)
    {
        $this->config = $config;
        $this->media_dir = rtrim($media_dir, '/') . '/';
        $this->root_dir = rtrim($root_dir ?? dirname(__DIR__), '/') . '/';
    }

    public static function fromConfig(array $config)
    {
        return new self(
            $config,
            dirname(__DIR__) . '/admin_nsrdwsc/assets/media/',
            dirname(__DIR__) . '/'
        );
    }

    public function isConfigured()
    {
        return $this->ffmpegAvailable();
    }

    public function ffmpegAvailable()
    {
        static $ok = null;
        if ($ok === null) {
            $out = [];
            $code = 1;
            @exec(escapeshellarg($this->ffmpegBin()) . ' -version 2>&1', $out, $code);
            $ok = ($code === 0);
        }
        return $ok;
    }

    // Configured path (ai/config.php ffmpeg_bin), else common install paths, else "ffmpeg".
    private function ffmpegBin()
    {
        static $bin = null;
        if ($bin !== null) {
            return $bin;
        }
        $configured = trim((string) ($this->config['ffmpeg_bin'] ?? ''));
        if ($configured !== '') {
            return $bin = $configured;
        }
        foreach (['/usr/bin/ffmpeg', '/usr/local/bin/ffmpeg', '/opt/homebrew/bin/ffmpeg'] as $candidate) {
            if (is_file($candidate) && is_executable($candidate)) {
                return $bin = $candidate;
            }
        }
        return $bin = 'ffmpeg';
    }

    // Returns ['video_file' => string, 'source_images' => string] on success.
    // Throws RuntimeException on any failure (leaves no partial file behind).
    public function build(array $gallery_images)
    {
        if (!$this->ffmpegAvailable()) {
            throw new RuntimeException('ffmpeg is not available on this server.');
        }

        $max = max(2, (int) ($this->config['video_tour_max_photos'] ?? 10));
        $chosen = array_slice(array_values(array_filter($gallery_images)), 0, $max);
        $image_paths = [];
        foreach ($chosen as $filename) {
            $path = $this->media_dir . 'project/gallery/' . $filename;
            if (is_file($path)) {
                $image_paths[] = $path;
            }
        }
        if (count($image_paths) < 2) {
            throw new RuntimeException('At least 2 gallery photos are needed to build a video tour.');
        }

        $storage_rel = trim((string) ($this->config['video_tour_storage_dir'] ?? 'project/video-tour/'), '/') . '/';
        $out_dir = $this->media_dir . $storage_rel;
        if (!is_dir($out_dir) && !mkdir($out_dir, 0755, true) && !is_dir($out_dir)) {
            throw new RuntimeException('Could not create the video output folder.');
        }

        // Prefer a temp subfolder under media (Apache-safe on hosts that restrict /tmp),
        // falling back to the system temp dir if the existing tmp folder is owned by another user
        // (e.g., Apache daemon vs CLI cron).
        $work_dir = null;
        $tmp_candidates = [
            $out_dir . 'tmp/',
            rtrim(sys_get_temp_dir(), '/') . '/dre_video_tour/',
        ];
        foreach ($tmp_candidates as $tmp_root) {
            if (!is_dir($tmp_root)) {
                @mkdir($tmp_root, 0755, true);
            }
            if (is_dir($tmp_root) && is_writable($tmp_root)) {
                $candidate = $tmp_root . bin2hex(random_bytes(8));
                if (@mkdir($candidate, 0755, true)) {
                    $work_dir = $candidate;
                    break;
                }
            }
        }
        if ($work_dir === null) {
            throw new RuntimeException('Could not create a writable build workspace.');
        }

        try {
            $final_path = $work_dir . '/final.mp4';
            $this->runFfmpeg($image_paths, $final_path);

            $out_name = 'tour_' . bin2hex(random_bytes(8)) . '.mp4';
            $dest = $out_dir . $out_name;
            if (!@rename($final_path, $dest)) {
                if (!@copy($final_path, $dest)) {
                    throw new RuntimeException('Could not save the finished video.');
                }
                @unlink($final_path);
            }

            return [
                'video_file' => $out_name,
                'source_images' => implode(',', array_map('basename', $image_paths)),
            ];
        } finally {
            $this->removeDir($work_dir);
        }
    }

    private function runFfmpeg(array $image_paths, $out_path)
    {
        $total = max(8.0, (float) ($this->config['video_tour_total_seconds'] ?? 25));
        $fade = max(0.4, (float) ($this->config['video_tour_crossfade_seconds'] ?? 1.0));
        $fps = max(24, (int) ($this->config['video_tour_fps'] ?? 30));
        $w = max(640, (int) ($this->config['video_tour_width'] ?? 1280));
        $h = max(360, (int) ($this->config['video_tour_height'] ?? 720));
        $zoom_to = max(1.04, (float) ($this->config['video_tour_zoom_to'] ?? 1.12));
        $crf = max(18, min(30, (int) ($this->config['video_tour_crf'] ?? 23)));
        $preset = preg_replace('/[^a-z]/', '', (string) ($this->config['video_tour_preset'] ?? 'fast')) ?: 'fast';
        $n = count($image_paths);

        // n clips overlapping by $fade seconds => n*clip - (n-1)*fade = total
        $clip_seconds = ($total + ($n - 1) * $fade) / $n;
        $clip_frames = max(2, (int) round($clip_seconds * $fps));
        $actual_clip_seconds = $clip_frames / $fps;
        $exact_total = ($n * $actual_clip_seconds) - (($n - 1) * $fade);
        $last_frame = max(1, $clip_frames - 1);

        // Optional ambient audio (single shared royalty-free MP3 file, zero API cost)
        $ambient_rel = ltrim((string) ($this->config['video_tour_ambient_audio'] ?? 'assets/audio/tour-ambient.mp3'), '/');
        $ambient_path = $this->root_dir . $ambient_rel;
        $has_audio = ($ambient_rel !== '' && is_file($ambient_path));

        $args = [escapeshellarg($this->ffmpegBin()), '-y', '-hide_banner', '-loglevel', 'error'];
        foreach ($image_paths as $path) {
            // Single still input (no -loop 1): zoompan generates exactly $clip_frames frames per photo,
            // preventing the extra-frame restart / snap-back glitch at the end of the video.
            $args[] = '-i';
            $args[] = escapeshellarg($path);
        }
        if ($has_audio) {
            $args[] = '-stream_loop';
            $args[] = '-1';
            $args[] = '-i';
            $args[] = escapeshellarg($ambient_path);
        }

        // Upscale to 2x canvas with cover crop so every photo preserves its natural aspect ratio
        // while giving zoompan clean sub-pixel headroom to glide without blur or distortion.
        $sw = $w * 2;
        $sh = $h * 2;
        $zoom_delta = $this->trimNumber($zoom_to - 1.0);
        $zoom_max = $this->trimNumber($zoom_to);
        $ease = "(0.5-0.5*cos(PI*on/$last_frame))";

        // Smooth cosine-eased camera choreography (no quadratic acceleration)
        $z_in = "1+$zoom_delta*$ease";
        $z_out = "$zoom_max-$zoom_delta*$ease";
        $x_center = '(iw-iw/zoom)/2';
        $y_center = '(ih-ih/zoom)/2';
        $x_lr = "(iw-iw/zoom)*$ease";
        $x_rl = "(iw-iw/zoom)*(1-$ease)";
        $y_tb = "(ih-ih/zoom)*$ease";
        $y_bt = "(ih-ih/zoom)*(1-$ease)";

        $motions = [
            ['z' => $z_in,  'x' => $x_center, 'y' => $y_center], // slow push-in
            ['z' => $z_in,  'x' => $x_lr,     'y' => $y_center], // glide right + push-in
            ['z' => $z_out, 'x' => $x_center, 'y' => $y_center], // grand pull-back
            ['z' => $z_in,  'x' => $x_rl,     'y' => $y_center], // glide left + push-in
            ['z' => $z_in,  'x' => $x_center, 'y' => $y_tb],     // tilt down + push-in
            ['z' => $z_out, 'x' => $x_center, 'y' => $y_bt],     // rise reveal + pull-back
        ];

        $filters = [];
        for ($i = 0; $i < $n; $i++) {
            $m = $motions[$i % count($motions)];
            $filters[] = sprintf(
                "[%d:v]scale=%d:%d:force_original_aspect_ratio=increase:flags=lanczos,crop=%d:%d," .
                "setsar=1,zoompan=z='%s':x='%s':y='%s':d=%d:s=%dx%d:fps=%d," .
                "setpts=PTS-STARTPTS,format=yuv420p[v%d]",
                $i, $sw, $sh, $sw, $sh,
                $m['z'], $m['x'], $m['y'], $clip_frames, $w, $h, $fps, $i
            );
        }

        // Chain clips with smooth dissolve crossfades
        $running = $actual_clip_seconds;
        $prev_label = 'v0';
        for ($i = 1; $i < $n; $i++) {
            $offset = max(0.0, $running - $fade);
            $out_label = 'vx' . $i;
            $filters[] = sprintf(
                '[%s][v%d]xfade=transition=fade:duration=%s:offset=%s[%s]',
                $prev_label, $i, $this->trimNumber($fade), number_format($offset, 3, '.', ''), $out_label
            );
            $running += $actual_clip_seconds - $fade;
            $prev_label = $out_label;
        }

        // Final luxury film polish: subtle sharpening to counteract zoompan resampling softness,
        // crisp contrast/warmth grade, light edge-only vignette, TV-range BT.709 yuv420p, and smooth fades.
        $fade_out_start = max(0.5, $exact_total - 0.85);
        $filters[] = sprintf(
            '[%s]unsharp=5:5:0.48:5:5:0.0,' .
            'eq=contrast=1.05:saturation=1.08:brightness=0.01,' .
            'colorbalance=rh=0.02:gh=0.008:bh=-0.015,' .
            'vignette=angle=PI/6,' .
            'fade=t=in:st=0:d=0.6,fade=t=out:st=%s:d=0.85,' .
            'scale=in_range=auto:out_range=tv:out_color_matrix=bt709,format=yuv420p[vout]',
            $prev_label,
            number_format($fade_out_start, 3, '.', '')
        );

        if ($has_audio) {
            $afade_out_start = max(0.5, $exact_total - 1.6);
            $filters[] = sprintf(
                '[%d:a]atrim=0:%s,asetpts=PTS-STARTPTS,volume=0.38,' .
                'afade=t=in:st=0:d=1.2,afade=t=out:st=%s:d=1.6[aout]',
                $n,
                number_format($exact_total, 3, '.', ''),
                number_format($afade_out_start, 3, '.', '')
            );
        }

        $args[] = '-filter_complex';
        $args[] = escapeshellarg(implode(';', $filters));
        $args[] = '-map';
        $args[] = escapeshellarg('[vout]');
        if ($has_audio) {
            $args[] = '-map';
            $args[] = escapeshellarg('[aout]');
            $args[] = '-c:a';
            $args[] = 'aac';
            $args[] = '-b:a';
            $args[] = '128k';
        } else {
            $args[] = '-an';
        }
        $args[] = '-c:v';
        $args[] = 'libx264';
        $args[] = '-preset';
        $args[] = escapeshellarg($preset);
        $args[] = '-crf';
        $args[] = (string) $crf;
        $args[] = '-profile:v';
        $args[] = 'high';
        $args[] = '-level';
        $args[] = '4.0';
        $args[] = '-pix_fmt';
        $args[] = 'yuv420p';
        $args[] = '-color_range';
        $args[] = 'tv';
        $args[] = '-colorspace';
        $args[] = 'bt709';
        $args[] = '-color_primaries';
        $args[] = 'bt709';
        $args[] = '-color_trc';
        $args[] = 'bt709';
        $args[] = '-movflags';
        $args[] = '+faststart';
        $args[] = '-t';
        $args[] = number_format($exact_total, 3, '.', '');
        $args[] = escapeshellarg($out_path);

        $out = [];
        $code = 1;
        exec(implode(' ', $args) . ' 2>&1', $out, $code);
        if ($code !== 0 || !is_file($out_path)) {
            throw new RuntimeException('ffmpeg could not build the video tour: ' . implode("\n", array_slice($out, -40)));
        }
    }

    private function trimNumber($n)
    {
        return rtrim(rtrim(number_format((float) $n, 6, '.', ''), '0'), '.');
    }

    private function removeDir($dir)
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            is_dir($path) ? $this->removeDir($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
