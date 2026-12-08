<?php
// AJAX handler called in the background (assets/js/custom.js) to refresh the green/red
// "already indexed on Google?" dot on Admin > Manage Projects / Manage Properties / SEO Meta
// Tags. Expects JSON POST: { urls: [...], csrf: '...' }. Checks the tbl_gsc_index_status
// cache first and only calls the Search Console URL Inspection API for URLs that are
// missing or older than 24 hours, to stay well under Google's daily quota.
// Returns JSON: { status: 'success', results: [{ url, ok, verdict, coverage_state, message }, ...] },
// one entry per URL given, in the same order — ok is null when the check itself could not run.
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

$urls = is_array($input['urls'] ?? null) ? $input['urls'] : [];
$urls = array_values(array_unique(array_filter(array_map('trim', $urls), fn($u) => $u !== '')));
$urls = array_slice($urls, 0, 15);

if (!$urls) {
	echo json_encode(['status' => 'success', 'results' => []]);
	exit;
}

$domain = (string) secret('google_indexing.domain', 'drehomes.com');
$cached = get_gsc_status_map($conn, $urls);

$results = [];
foreach ($urls as $url) {
	if (!google_indexing_validate_url($url, $domain)) {
		$results[] = ['url' => $url, 'ok' => null, 'verdict' => '', 'coverage_state' => '', 'message' => 'Not a valid https://' . $domain . ' URL.'];
		continue;
	}

	if (isset($cached[$url]) && $cached[$url]['fresh']) {
		$results[] = ['url' => $url, 'ok' => $cached[$url]['ok'], 'verdict' => $cached[$url]['verdict'], 'coverage_state' => $cached[$url]['coverage_state'], 'message' => $cached[$url]['coverage_state'] ?: $cached[$url]['verdict']];
		continue;
	}

	$outcome = google_inspect_url($url);
	if ($outcome['ok'] !== null) {
		try {
			save_gsc_status($conn, $url, $outcome['verdict'], $outcome['coverage_state']);
		} catch (mysqli_sql_exception $error) {
			// The cache table may not exist yet (migration 020 not run). The check result is
			// still returned to the browser; it just won't be cached for next time.
			error_log('Google Search Console status: could not write the cache row - ' . $error->getMessage());
		}
	}
	$results[] = ['url' => $url, 'ok' => $outcome['ok'], 'verdict' => $outcome['verdict'], 'coverage_state' => $outcome['coverage_state'], 'message' => $outcome['message']];
}

echo json_encode(['status' => 'success', 'results' => $results]);
