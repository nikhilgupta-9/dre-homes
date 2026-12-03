<?php
include('db/config.php');

$sitemap_type = (string) ($_GET['type'] ?? 'pages');
$sitemap_feeds = [
	'blogs',
	'developers',
	'communities',
	'properties',
	'company-news',
	'services',
	'agents',
	'offplan-properties',
	'ready-properties',
	'international-properties',
	'buy-properties',
	'rent-properties',
];

if ($sitemap_type === 'pages') {
	render_other_sitemap();
} elseif (in_array($sitemap_type, $sitemap_feeds, true)) {
	render_sitemap($sitemap_type);
} else {
	http_response_code(404);
	header('Content-Type: text/plain; charset=UTF-8');
	echo 'Sitemap not found.';
}
