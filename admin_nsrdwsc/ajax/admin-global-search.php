<?php
// Global quick search for the admin topbar (Cmd/Ctrl+K).
// Signed-in admins only, read-only, GET q (2+ characters).
include('../db/config.php');
while (ob_get_level() > 0) {
	ob_end_clean();
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

if (empty($_SESSION['email_id'])) {
	http_response_code(401);
	echo json_encode(['ok' => false, 'results' => []]);
	exit;
}

$q = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($q) < 2) {
	echo json_encode(['ok' => true, 'results' => []]);
	exit;
}

$q = mb_substr($q, 0, 80);
$like = '%' . addcslashes($q, '%_\\') . '%';
$results = [];

$run = function ($sql, $types, ...$params) use ($conn) {
	$stmt = @mysqli_prepare($conn, $sql);
	if (!$stmt) {
		return [];
	}
	mysqli_stmt_bind_param($stmt, $types, ...$params);
	if (!mysqli_stmt_execute($stmt)) {
		mysqli_stmt_close($stmt);
		return [];
	}
	$res = mysqli_stmt_get_result($stmt);
	$rows = [];
	while ($res && ($row = mysqli_fetch_assoc($res))) {
		$rows[] = $row;
	}
	mysqli_stmt_close($stmt);
	return $rows;
};

// Projects (Off-plan, Ready, Intl, Commercial, Buy, Rent)
foreach ($run(
	"SELECT prj_id, prj_type_id, proj_name, proj_location, is_active
	   FROM tbl_proj
	  WHERE proj_name LIKE ? OR proj_location LIKE ? OR proj_slug LIKE ?
	  ORDER BY is_active = '1' DESC, prj_id DESC
	  LIMIT 5",
	'sss',
	$like,
	$like,
	$like
) as $row) {
	$tid = (int) $row['prj_type_id'];
	$file = $tid === 7 ? 'edit-buy-project.php' : ($tid === 8 ? 'edit-rent-project.php' : 'edit-project.php');
	$results[] = [
		'group' => 'Projects',
		'title' => (string) $row['proj_name'],
		'sub' => trim((string) $row['proj_location']) ?: 'Project',
		'live' => $row['is_active'] === '1',
		'url' => BASE_URL . $file . '?edit=' . base64_encode((string) $row['prj_id']),
		'icon' => 'bi-buildings',
	];
}

// Developers
foreach ($run(
	"SELECT dev_id, dev_heading, dev_slug, is_active
	   FROM tbl_developer
	  WHERE dev_heading LIKE ? OR dev_slug LIKE ?
	  ORDER BY is_active = '1' DESC, dev_heading ASC
	  LIMIT 4",
	'ss',
	$like,
	$like
) as $row) {
	$results[] = [
		'group' => 'Developers',
		'title' => (string) $row['dev_heading'],
		'sub' => '/developer/' . $row['dev_slug'],
		'live' => $row['is_active'] === '1',
		'url' => BASE_URL . 'edit-developer.php?edit=' . base64_encode((string) $row['dev_id']),
		'icon' => 'bi-building',
	];
}

// Communities
foreach ($run(
	"SELECT comm_id, comm_heading, comm_slug, is_active
	   FROM tbl_community
	  WHERE comm_heading LIKE ? OR comm_slug LIKE ?
	  ORDER BY is_active = '1' DESC, comm_heading ASC
	  LIMIT 4",
	'ss',
	$like,
	$like
) as $row) {
	$results[] = [
		'group' => 'Communities',
		'title' => (string) $row['comm_heading'],
		'sub' => '/community/' . $row['comm_slug'],
		'live' => $row['is_active'] === '1',
		'url' => BASE_URL . 'edit-community.php?edit=' . base64_encode((string) $row['comm_id']),
		'icon' => 'bi-geo-alt',
	];
}

// Blogs
foreach ($run(
	"SELECT blog_id, blog_heading, blog_slug, is_active
	   FROM tbl_blog
	  WHERE blog_heading LIKE ? OR blog_slug LIKE ?
	  ORDER BY is_active = '1' DESC, blog_id DESC
	  LIMIT 3",
	'ss',
	$like,
	$like
) as $row) {
	$results[] = [
		'group' => 'Blogs',
		'title' => (string) $row['blog_heading'],
		'sub' => 'Blog post',
		'live' => $row['is_active'] === '1',
		'url' => BASE_URL . 'edit-blog.php?edit=' . base64_encode((string) $row['blog_id']),
		'icon' => 'bi-journal-text',
	];
}

echo json_encode(['ok' => true, 'results' => $results], JSON_UNESCAPED_UNICODE);
