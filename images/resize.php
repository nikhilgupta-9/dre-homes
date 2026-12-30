<?php
// On-demand image resize + cache. dre_img() (db/functions.php) points <img> tags here
// whenever a resized copy doesn't exist yet, instead of generating it inline while the
// page itself is being built. That keeps a page with many images (e.g. a developer
// profile with 100+ projects) fast even on a cold cache: the browser requests images
// in parallel, and each request resizes and caches only its own file.

require_once __DIR__ . '/../config/load.php';
define('BASE_URL', rtrim((string) secret('base_url', 'http://localhost/dre-homes-v3/'), '/') . '/');
require_once __DIR__ . '/../db/functions.php';

$root = __DIR__ . '/../';
$dir = $root . 'images/cache/';

$src_param = isset($_GET['src']) ? (string) $_GET['src'] : '';
$max_width = isset($_GET['w']) ? (int) $_GET['w'] : 800;
if ($max_width < 1 || $max_width > 4000) {
	$max_width = 800;
}

$rel = dre_img_resolve($src_param);
if ($rel === null) {
	http_response_code(404);
	exit;
}

$src = $root . $rel;
$webp = function_exists('imagewebp');
$key = md5($rel . '|' . filemtime($src) . '|' . $max_width);

// Another request may have generated this already (several <img> tags can share a
// source, or the browser can fire the same request more than once).
$name = '';
foreach ($webp ? ['webp'] : ['jpg', 'png'] as $try) {
	if (is_file($dir . $key . '.' . $try)) {
		$name = $key . '.' . $try;
		break;
	}
}

if ($name === '' && !is_file($dir . $key . '.skip')) {
	$name = (string) dre_img_generate($rel, $max_width);
}

$serve = $name !== '' ? $dir . $name : $src;
if (!is_file($serve)) {
	http_response_code(404);
	exit;
}

$mime = [
	'webp' => 'image/webp',
	'jpg' => 'image/jpeg',
	'png' => 'image/png',
	'jpeg' => 'image/jpeg',
][strtolower(pathinfo($serve, PATHINFO_EXTENSION))] ?? 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($serve));
header('Cache-Control: public, max-age=31536000, immutable');
readfile($serve);
