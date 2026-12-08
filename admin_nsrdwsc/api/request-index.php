<?php
// AJAX handler for both Admin > Instant Indexing (bulk submit) and the "Index now" quick
// action on Admin > SEO Meta Tags. Expects JSON POST: { urls: [...], type: 'URL_UPDATED' | 'URL_DELETED', csrf: '...' }.
// Returns JSON: { status: 'success', results: [{ url, ok, http_status, message }, ...] }.
include('../db/config.php');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (empty($_SESSION['email_id'])) {
	http_response_code(401);
	echo json_encode(['status' => 'error', 'message' => 'Please sign in again.']);
	exit;
}

$input = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($input)) {
	$input = $_POST;
}

$csrf = is_string($input['csrf'] ?? null) ? $input['csrf'] : '';
if (!hash_equals((string) ($_SESSION['admin_csrf'] ?? ''), $csrf)) {
	http_response_code(403);
	echo json_encode(['status' => 'error', 'message' => 'Your session has expired. Please reload the page and try again.']);
	exit;
}

if (!google_indexing_is_configured()) {
	http_response_code(422);
	echo json_encode(['status' => 'error', 'message' => 'Google Instant Indexing is not set up yet. Add the service account key path in config/secrets.php first.']);
	exit;
}

$type = ($input['type'] ?? '') === 'URL_DELETED' ? 'URL_DELETED' : 'URL_UPDATED';
$urls = is_array($input['urls'] ?? null) ? $input['urls'] : [];
$urls = array_values(array_unique(array_filter(array_map('trim', $urls), fn($u) => $u !== '')));

if (!$urls) {
	http_response_code(400);
	echo json_encode(['status' => 'error', 'message' => 'Paste at least one URL to submit.']);
	exit;
}
if (count($urls) > 100) {
	http_response_code(400);
	echo json_encode(['status' => 'error', 'message' => 'Submit at most 100 URLs at a time.']);
	exit;
}

$domain = (string) secret('google_indexing.domain', 'drehomes.com');
$submitted_by = (string) ($_SESSION['username'] ?? $_SESSION['email_id']);

$results = [];
foreach ($urls as $url) {
	if (!google_indexing_validate_url($url, $domain)) {
		$results[] = ['url' => $url, 'ok' => false, 'http_status' => 0, 'message' => 'Not a valid https://' . $domain . ' URL — skipped.'];
		continue;
	}

	$outcome = google_indexing_submit_url($url, $type);
	$results[] = ['url' => $url, 'ok' => $outcome['ok'], 'http_status' => $outcome['http_status'], 'message' => $outcome['message']];

	try {
		log_indexing_submission($conn, $url, $type, $outcome['http_status'], $outcome['message'], $submitted_by);
	} catch (mysqli_sql_exception $error) {
		// The log table may not exist yet on a fresh install (migration 019 not run). The
		// submission to Google already happened either way, so this never blocks the result.
		error_log('Google Indexing: could not write the log row - ' . $error->getMessage());
	}
}

echo json_encode(['status' => 'success', 'results' => $results]);
