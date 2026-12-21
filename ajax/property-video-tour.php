<?php
// Downloadable MP4 builder/status endpoint for single-property.php's Luxury Cinema Tour.
// Uses local ffmpeg (ai/VideoTourBuilder.php) — zero paid API cost.
//
// action=status   -> current MP4 state (none / processing / done / failed) + video_url
// action=generate -> builds or refreshes (if gallery changed / stale lock) the cached MP4

require __DIR__ . '/../db/config.php';

header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'msg' => 'Method not allowed.']);
    exit;
}

$slug = trim((string) ($_POST['slug'] ?? ''));
$action = trim((string) ($_POST['action'] ?? 'status'));
if ($slug === '') {
    echo json_encode(['status' => 'error', 'msg' => 'Missing property.']);
    exit;
}

$project = db_row("SELECT prj_id FROM tbl_proj WHERE TRIM(proj_slug) = ? AND is_active = '1'", [$slug]);
if (!$project) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'msg' => 'Property not found.']);
    exit;
}
$proj_id = (int) $project['prj_id'];

function video_tour_reply($tour)
{
    if (!$tour) {
        echo json_encode(['status' => 'success', 'tour_status' => 'none', 'video_url' => '', 'is_stale' => false]);
        exit;
    }
    echo json_encode([
        'status' => 'success',
        'tour_status' => $tour['status'],
        'video_url' => $tour['video_url'],
        'is_stale' => !empty($tour['is_stale']),
        'error' => $tour['status'] === 'failed' ? ($tour['error_message'] ?: 'The video could not be created.') : '',
    ]);
    exit;
}

if ($action === 'status') {
    video_tour_reply(get_property_video_tour($proj_id));
}

if ($action !== 'generate') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => 'Unknown action.']);
    exit;
}

$existing = get_property_video_tour($proj_id);
$needs_rebuild = ($existing && $existing['status'] === 'done' && !empty($existing['is_stale']));
if ($existing && $existing['status'] === 'processing') {
    video_tour_reply($existing);
}
if ($existing && $existing['status'] === 'done' && !$needs_rebuild) {
    video_tour_reply($existing);
}

$config = require __DIR__ . '/../ai/config.php';
$ip = get_client_ip();
$today = property_video_tour_builds_today($ip);
if ($today['total'] >= (int) $config['video_tour_max_builds_per_day']) {
    echo json_encode(['status' => 'error', 'msg' => 'Daily MP4 export limit reached. Please try again tomorrow.']);
    exit;
}
if ($today['from_ip'] >= (int) $config['video_tour_max_builds_per_ip_per_day']) {
    echo json_encode(['status' => 'error', 'msg' => 'You have reached today\'s MP4 export limit. Please try again tomorrow.']);
    exit;
}

if (!claim_property_video_tour_slot($proj_id, $needs_rebuild)) {
    video_tour_reply(get_property_video_tour($proj_id));
}
log_property_video_tour_build($proj_id, $ip);

if (function_exists('set_time_limit')) {
    @set_time_limit(0);
}
if (function_exists('ignore_user_abort')) {
    @ignore_user_abort(true);
}

video_tour_reply(run_property_video_tour_build($proj_id));
