<?php
/*
 * Runs the daily Arabic off-plan property translation batch in the background, fired by a
 * loopback HTTP request from trigger_daily_property_translation_warmup() (db/functions.php) so
 * it never runs inside — and therefore never delays — the actual visitor's page request.
 * Internal only: never reachable from outside this server (see the loopback check below).
 */
ignore_user_abort(true);
include __DIR__ . '/../db/config.php';

header('Content-Type: text/plain; charset=utf-8');

// The caller (fire_background_loopback_request()) always connects over 127.0.0.1, so a request
// arriving from any other address did not come from that trigger.
$remote_ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remote_ip, ['127.0.0.1', '::1'], true)) {
	http_response_code(403);
	echo 'Forbidden';
	exit;
}

$limit = max(1, (int) ($_GET['limit'] ?? 5));
$result = warm_property_translations_batch($limit, 'ar');

echo "warmed={$result['warmed']} checked={$result['checked']} total={$result['total']}";
