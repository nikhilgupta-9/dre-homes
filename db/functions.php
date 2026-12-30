<?php

function generateProjectDetailSchema($home_meta, $header_details, $footer_info, $breadcrumbs, $proj_detail, $images, $category_slug, $slug, $meta_tags)
{
	$home_meta = is_array($home_meta) ? $home_meta : [];
	$header_details = is_array($header_details) ? $header_details : [];
	$footer_info = is_array($footer_info) ? $footer_info : [];
	$breadcrumbs = is_array($breadcrumbs) ? $breadcrumbs : [];
	$proj_detail = is_array($proj_detail) ? $proj_detail : [];
	$images = is_array($images) ? $images : [];
	$meta_tags = is_array($meta_tags) ? $meta_tags : [];
	$slug = trim((string) $slug, '/');
	$organization_url = rtrim(BASE_URL, '/') . '/';
	$page_url = $slug === '' ? $organization_url : $organization_url . $slug;
	$organization_name = trim((string) ($home_meta['meta_title'] ?? '')) ?: 'DRE Homes Real Estate';
	$logo_url = $organization_url . 'images/dre-logo.png';

	$organization = [
		'@type' => 'Organization',
		'@id' => $organization_url . '#organization',
		'name' => $organization_name,
		'url' => $organization_url,
		'logo' => ['@type' => 'ImageObject', 'url' => $logo_url],
		'foundingDate' => '2007-01-01',
		'foundingLocation' => ['@type' => 'Place', 'name' => 'Dubai, United Arab Emirates'],
		'founder' => [
			['@type' => 'Person', 'name' => 'Qurat Ul Ain'],
			['@type' => 'Person', 'name' => 'Mudasir Wani'],
		],
		'employee' => [
			['@type' => 'Person', 'name' => 'Mudasir Wani', 'jobTitle' => 'Chief Executive Officer'],
			['@type' => 'Person', 'name' => 'Qurat Ul Ain', 'jobTitle' => 'Chief Learning Officer'],
		],
	];
	$organization_description = trim((string) ($home_meta['meta_description'] ?? ''));
	if ($organization_description !== '') {
		$organization['description'] = $organization_description;
	}

	$organization_addresses = [];
	foreach (['footer_address', 'footer_address2'] as $address_field) {
		$street_address = trim((string) ($footer_info[$address_field] ?? ''));
		if ($street_address !== '') {
			$organization_addresses[] = [
				'@type' => 'PostalAddress',
				'streetAddress' => $street_address,
				'addressLocality' => 'Dubai',
				'addressRegion' => 'Dubai',
				'addressCountry' => 'AE',
			];
		}
	}
	if ($organization_addresses) {
		$organization['address'] = count($organization_addresses) === 1
			? $organization_addresses[0]
			: $organization_addresses;
	}

	$same_as = array_values(array_filter([
		$header_details['header_instagram_link'] ?? '',
		$header_details['header_fb_link'] ?? '',
		$header_details['header_youtube_link'] ?? '',
		'https://www.linkedin.com/company/drehomes-real-estate-brokers/',
	], static function ($url) {
		return is_string($url) && filter_var($url, FILTER_VALIDATE_URL);
	}));
	if ($same_as) {
		$organization['sameAs'] = $same_as;
	}

	$contact = [];
	$telephone = trim((string) ($footer_info['footer_contact_number2'] ?? ''));
	$email = trim((string) ($footer_info['footer_email_id'] ?? ''));
	if ($telephone !== '') {
		$contact['telephone'] = $telephone;
	}
	if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$contact['email'] = $email;
	}
	if ($contact) {
		$organization['contactPoint'] = array_merge([
			'@type' => 'ContactPoint',
			'contactType' => 'customer service',
			'areaServed' => 'AE',
			'availableLanguage' => ['English', 'Arabic'],
		], $contact);
	}

	$graph = [$organization];
	$page_entity = null;
	$page_type = 'WebPage';
	$breadcrumb_items = [];
	foreach ($breadcrumbs as $breadcrumb) {
		if (!is_array($breadcrumb)) {
			continue;
		}
		$name = trim((string) ($breadcrumb['name'] ?? ''));
		$url = trim((string) ($breadcrumb['url'] ?? ''));
		if ($name === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
			continue;
		}
		$breadcrumb_items[] = [
			'@type' => 'ListItem',
			'position' => count($breadcrumb_items) + 1,
			'name' => $name,
			'item' => $url,
		];
	}
	if ($breadcrumb_items) {
		$graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $breadcrumb_items];
	}

	$page_name = trim((string) ($meta_tags['meta_title'] ?? '')) ?: $organization_name;
	$page_description = trim((string) ($meta_tags['meta_description'] ?? ''));
	$page_image = trim((string) ($meta_tags['meta_og_img'] ?? $home_meta['meta_og_img'] ?? ''));
	if ($page_image === '') {
		$page_image = trim((string) ($home_meta['meta_og_img'] ?? ''));
	}
	if ($page_image !== '' && !preg_match('#^https?://#i', $page_image)) {
		$page_image = BASE_URL_IMG . 'meta/' . rawurlencode(basename($page_image));
	}

	if ($slug === '') {
		$graph[] = [
			'@type' => 'WebSite',
			'@id' => $organization_url . '#website',
			'url' => $organization_url,
			'name' => $organization_name,
			'publisher' => ['@id' => $organization_url . '#organization'],
		];
		$page_name = $organization_name;
	} else {
		$static_slugs = [
			'offplan-properties', 'developer', 'developers', 'community', 'communities',
			'our-blogs', 'blogs', 'buy-property', 'rent-property', 'international-properties',
			'ready-to-move-in', 'residential-properties', 'commercial-properties', 'property-management',
			'property-investment-consultancy', 'mortgage-advisory', 'relocation-service',
			'bank-account-opening', 'business-licenses', 'book-valuation',
			'services/property-and-investment-consultancy',
			'services/mortgage-advisory', 'services/relocation-service', 'services/bank-account-opening',
			'services/business-licenses', 'services/book-valuation', 'mortgage-calculator',
			'golden-visa', 'buyer-guide', 'company-news', 'seller-guide', 'tenant-guide',
			'landlord-guide', 'about-us', 'brand-video', 'our-media', 'podcast', 'our-team',
			'our-agents', 'clients-testimonials', 'our-awards', 'careers',
			'message-from-co-founder-and-clo', 'message-from-co-founder-and-ceo',
		];
		$is_directory = in_array($slug, $static_slugs, true);

		if (preg_match('#^(developer|developers)/(.+)$#', $slug)) {
			$developer = [
				'@type' => 'Organization',
				'@id' => $page_url . '#developer',
				'name' => $page_name,
				'url' => $page_url,
			];
			if ($page_description !== '') {
				$developer['description'] = $page_description;
			}
			if ($page_image !== '') {
				$developer['image'] = $page_image;
			}
			$graph[] = $developer;
		} elseif (preg_match('#^(community|communities)/(.+)$#', $slug)) {
			$community = [
				'@type' => 'Place',
				'@id' => $page_url . '#community',
				'name' => $page_name,
				'url' => $page_url,
			];
			if ($page_description !== '') {
				$community['description'] = $page_description;
			}
			if ($page_image !== '') {
				$community['image'] = $page_image;
			}
			$graph[] = $community;
		} elseif (preg_match('#^(our-blogs|blogs|blog|company-news)/(.+)$#', $slug)) {
			$article = [
				'@type' => 'BlogPosting',
				'@id' => $page_url . '#article',
				'headline' => $page_name,
				'author' => ['@id' => $organization_url . '#organization'],
				'publisher' => ['@id' => $organization_url . '#organization'],
				'mainEntityOfPage' => ['@id' => $page_url],
			];
			if ($page_description !== '') {
				$article['description'] = $page_description;
			}
			if ($page_image !== '') {
				$article['image'] = $page_image;
			}
			$graph[] = $article;
		} elseif (preg_match('#^(property|offplan-properties|buy-property|rent-property|international-properties|ready-to-move-in)/(.+)$#', $slug)) {
			$project_name = trim((string) ($proj_detail['project_name'] ?? $proj_detail['proj_name'] ?? '')) ?: $page_name;
			$project_description = trim(strip_tags((string) ($proj_detail['project_description'] ?? $proj_detail['proj_description'] ?? '')));
			if ($project_description === '') {
				$project_description = $page_description;
			}
			$project_keywords = trim((string) ($meta_tags['meta_keyword'] ?? ''));
			$raw_price = $proj_detail['proj_price'] ?? $proj_detail['project_price'] ?? $proj_detail['price'] ?? '';
			$price_digits = preg_replace('/[^0-9.]/', '', (string) $raw_price);
			$project_price = is_numeric($price_digits) && (float) $price_digits > 0
				? (float) $price_digits
				: 0;

			$project_images = [];
			foreach ($images as $image) {
				if (!is_array($image)) {
					continue;
				}
				$file = trim((string) ($image['gallery_img'] ?? ''));
				if ($file !== '') {
					$project_images[] = BASE_URL_IMG . 'project/gallery/' . rawurlencode(basename($file));
				}
			}
			if (!$project_images && $page_image !== '') {
				$project_images[] = $page_image;
			}

			$residence = [
				'@type' => 'Residence',
				'@id' => $page_url . '#residence',
				'name' => $project_name,
				'url' => $page_url,
			];
			if ($project_description !== '') {
				$residence['description'] = $project_description;
			}
			if ($project_images) {
				$residence['image'] = array_values(array_unique($project_images));
			}
			$page_name = $project_name;
			$page_entity = $residence;
			$page_type = 'WebPage';
		} else {
			$page_type = $is_directory ? 'CollectionPage' : 'WebPage';
		}
	}

	$page = [
		'@type' => $page_type,
		'@id' => $page_url,
		'url' => $page_url,
		'name' => $page_name,
		'publisher' => ['@id' => $organization_url . '#organization'],
	];
	if ($page_description !== '') {
		$page['description'] = $page_description;
	}
	if ($page_image !== '') {
		$page['primaryImageOfPage'] = ['@type' => 'ImageObject', 'url' => $page_image];
	}
	$page_keywords = trim((string) ($meta_tags['meta_keyword'] ?? ''));
	if ($page_keywords !== '') {
		$page['keywords'] = $page_keywords;
	}
	if ($page_entity !== null) {
		$graph[] = $page_entity;
		if (!empty($project_price)) {
			$offer = [
				'@type' => 'Offer',
				'@id' => $page_url . '#offer',
				'url' => $page_url,
				'name' => $page_name,
				'price' => $project_price,
				'priceCurrency' => 'AED',
				'itemOffered' => ['@id' => $page_entity['@id']],
				'seller' => ['@id' => $organization_url . '#organization'],
			];
			$graph[] = $offer;
			$page['mainEntity'] = ['@id' => $page_url . '#offer'];
		} else {
			$page['mainEntity'] = $page_entity;
		}
	}
	$graph[] = $page;

	return generateProjectDetailSchemaJson($graph);
}

function generateProjectDetailSchemaJson(array $graph)
{
	$json = json_encode(
		['@context' => 'https://schema.org', '@graph' => $graph],
		JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
	);
	if ($json === false) {
		error_log('Could not encode project detail schema: ' . json_last_error_msg());
		return '';
	}

	return '<script type="application/ld+json">' . $json . '</script>';
}

function slugify($string)
{
	// Convert to lowercase
	$string = strtolower($string);

	// Remove special characters
	$string = preg_replace('/[^a-z0-9\s-]/', '', $string);

	// Replace multiple spaces or dashes with a single dash
	$string = preg_replace('/[\s-]+/', '-', $string);

	// Trim dashes from the beginning and end
	$string = trim($string, '-');

	return $string;
}

function getBreadcrumbs($proj_detail = null, $category_name = '', $category_slug = '', $slug = '')
{
	$breadcrumbs = [
		[
			'name' => 'Home',
			'url' => BASE_URL,
		],
	];

	if ($proj_detail && $category_name && $category_slug) {
		// Project detail breadcrumbs
		$breadcrumbs[] = [
			'name' => $category_name,
			'url' => rtrim(BASE_URL, '/') . '/' . trim($category_slug, '/') . '/',
		];
		$breadcrumbs[] = [
			'name' => $proj_detail['proj_name'],
			'url' => rtrim(BASE_URL, '/') . '/property/' . $proj_detail['proj_slug'] . '/',
		];
	} elseif ($slug) {
		// For non-project pages: build breadcrumb from slug parts
		$parts = explode('/', trim($slug, '/'));
		$accumulatedUrl = rtrim(BASE_URL, '/');

		foreach ($parts as $part) {
			$accumulatedUrl .= '/' . $part;
			$breadcrumbs[] = [
				'name' => ucwords(str_replace('-', ' ', $part)),
				'url' => $accumulatedUrl . '/',
			];
		}
	}

	return $breadcrumbs;
}


// // ---------------------------------------------------------------
// // Prepared-statement helpers. Use these for every query that includes
// // a variable: put ? in the SQL and pass the values in $params.
// // Integers are bound as integers, everything else as strings.
// // ---------------------------------------------------------------
function db_query($sql, $params = [])
{
	global $conn;

	$stmt = mysqli_prepare($conn, $sql);
	if (!$stmt) {
		error_log("MySQL Prepare Error: " . mysqli_error($conn) . " | Query: $sql");
		return false;
	}

	if (!empty($params)) {
		$types = '';
		$values = [];
		foreach ($params as $param) {
			if (is_int($param) || is_bool($param)) {
				$types .= 'i';
				$values[] = (int) $param;
			} elseif (is_float($param)) {
				$types .= 'd';
				$values[] = $param;
			} else {
				$types .= 's';
				$values[] = $param === null ? null : (string) $param;
			}
		}
		mysqli_stmt_bind_param($stmt, $types, ...$values);
	}

	if (!mysqli_stmt_execute($stmt)) {
		error_log("MySQL Execute Error: " . mysqli_stmt_error($stmt) . " | Query: $sql");
		mysqli_stmt_close($stmt);
		return false;
	}

	// Rows changed by the last INSERT, UPDATE or DELETE run through db_query().
	$GLOBALS['db_affected_rows'] = mysqli_stmt_affected_rows($stmt);

	// SELECT gives a mysqli_result, so existing mysqli_fetch_* loops keep working.
	$result = mysqli_stmt_get_result($stmt);
	mysqli_stmt_close($stmt);

	return $result === false ? true : $result;
}


function db_row($sql, $params = [])
{
	$result = db_query($sql, $params);
	if (!$result || $result === true) {
		return false;
	}
	$row = mysqli_fetch_array($result, MYSQLI_ASSOC);
	return $row ?: false;
}

function db_all($sql, $params = [])
{
	$result = db_query($sql, $params);
	if (!$result || $result === true) {
		return [];
	}
	$rows = [];
	while ($row = mysqli_fetch_assoc($result)) {
		$rows[] = $row;
	}
	return $rows;
}

/* ---- XML sitemaps ---- */

// Returns active public detail URLs for the requested sitemap feed.
function get_sitemap_urls($feed)
{
	$queries = [
		'blogs' => [
			"SELECT blog_slug AS slug, tstp AS lastmod FROM tbl_blog WHERE is_active = '1' ORDER BY blog_id DESC",
			'our-blogs/',
		],
		'developers' => [
			"SELECT dev_slug AS slug, tstp AS lastmod FROM tbl_developer WHERE is_active = '1' ORDER BY dev_id DESC",
			'developer/',
		],
		'communities' => [
			"SELECT comm_slug AS slug, tstp AS lastmod FROM tbl_community WHERE is_active = '1' ORDER BY comm_id DESC",
			'community/',
		],
		'company-news' => [
			"SELECT news_slug AS slug, tstp AS lastmod FROM tbl_news WHERE is_active = '1' ORDER BY news_id DESC",
			'company-news/',
		],
		'services' => [
			"SELECT serv_sec_slug AS slug, tstp AS lastmod FROM tbl_service_section WHERE is_active = '1' ORDER BY serv_sec_id ASC",
			'services/',
		],
		'agents' => [
			"SELECT team_slug AS slug, tstp AS lastmod FROM tbl_team
				WHERE is_active = '1' AND team_slug IS NOT NULL AND TRIM(team_slug) <> ''
				ORDER BY team_id ASC",
			'our-team/',
		],
	];

	$rows = [];
	if (isset($queries[$feed])) {
		[$sql, $path] = $queries[$feed];
		$rows = db_all($sql) ?: [];
		$urls = [];
		$landing_pages = [
			'blogs' => ['our-blogs'],
			'developers' => ['developer'],
			'communities' => ['community'],
			'company-news' => ['company-news'],
			'agents' => ['our-agents'],
		];
		$landing_timestamp_queries = [
			'blogs' => 'SELECT MAX(tstp) AS lastmod FROM tbl_blog',
			'developers' => 'SELECT MAX(tstp) AS lastmod FROM tbl_developer',
			'communities' => 'SELECT MAX(tstp) AS lastmod FROM tbl_community',
			'company-news' => 'SELECT MAX(tstp) AS lastmod FROM tbl_news',
			'agents' => 'SELECT MAX(tstp) AS lastmod FROM tbl_team',
		];
		$landing_update = isset($landing_timestamp_queries[$feed])
			? db_row($landing_timestamp_queries[$feed])
			: false;
		foreach ($landing_pages[$feed] ?? [] as $landing_page) {
			$urls[] = [
				'loc' => BASE_URL . $landing_page,
				'lastmod' => $landing_update['lastmod'] ?? null,
			];
		}
		foreach ($rows as $row) {
			$slug = trim((string) ($row['slug'] ?? ''));
			if ($slug !== '') {
				$url_slug = $slug;
				$url_path = $path;
				if ($feed === 'services') {
					$service_routes = [
						'property-and-investment-consultancy' => 'property-investment-consultancy',
						'mortgage-advisory' => 'mortgage-advisory',
						'relocation-service' => 'relocation-service',
						'bank-account-opening' => 'bank-account-opening',
						'business-licenses' => 'business-licenses',
						'property-management' => 'property-management',
					];
					if (isset($service_routes[$slug])) {
						$url_slug = $service_routes[$slug];
						$url_path = '';
					} else {
						$url_path = 'services/';
					}
				}
				$urls[] = [
					'loc' => BASE_URL . $url_path . rawurlencode($url_slug),
					'lastmod' => $row['lastmod'] ?? null,
				];
			}
		}
		if ($feed === 'services') {
			$content = db_row("SELECT MAX(tstp) AS lastmod FROM tbl_book_valuation_content");
			$topics = db_row("SELECT MAX(tstp) AS lastmod FROM tbl_book_valuation");
			$urls[] = [
				'loc' => BASE_URL . 'services/book-valuation',
				'lastmod' => sitemap_latest_timestamp([
					$content['lastmod'] ?? null,
					$topics['lastmod'] ?? null,
				]),
			];
			$unique_urls = [];
			foreach ($urls as $url) {
				$unique_urls[$url['loc']] = $url;
			}
			return array_values($unique_urls);
		}
		return $urls;
	}

	$property_feeds = [
		'properties' => [1, 2, 3, 7, 8],
		'offplan-properties' => [1],
		'ready-properties' => [2],
		'international-properties' => [3],
		'buy-properties' => [7],
		'rent-properties' => [8],
	];
	if (isset($property_feeds[$feed])) {
		$landing_pages = [
			'offplan-properties' => ['offplan-properties'],
			'ready-properties' => ['ready-to-move-in'],
			'international-properties' => ['international-properties'],
			'buy-properties' => ['buy-property'],
			'rent-properties' => ['rent-property'],
		];
		$types = implode(',', array_map('intval', $property_feeds[$feed]));
		$rows = db_all(
			"SELECT proj_slug, prj_type_id, tstp AS lastmod
				FROM tbl_proj
				WHERE is_active = '1' AND prj_type_id IN ($types)
				ORDER BY prj_id DESC"
		) ?: [];
		$landing_update = db_row(
			"SELECT MAX(tstp) AS lastmod
				FROM tbl_proj
				WHERE prj_type_id IN ($types)"
		);
		$paths = [
			1 => 'property/',
			2 => 'ready-to-move-in/',
			3 => 'international-properties/',
			7 => 'buy-property/',
			8 => 'rent-property/',
		];
		$urls = [];
		foreach ($landing_pages[$feed] ?? [] as $landing_page) {
			$urls[] = [
				'loc' => BASE_URL . $landing_page,
				'lastmod' => $landing_update['lastmod'] ?? null,
			];
		}
		foreach ($rows as $row) {
			$slug = trim((string) ($row['proj_slug'] ?? ''));
			$type = (int) ($row['prj_type_id'] ?? 0);
			if ($slug !== '' && isset($paths[$type])) {
				$urls[] = [
					'loc' => BASE_URL . $paths[$type] . rawurlencode($slug),
					'lastmod' => $row['lastmod'] ?? null,
				];
			}
		}
		return $urls;
	}

	return [];
}

// Returns the most recent valid timestamp from database datetime values.
function sitemap_latest_timestamp(array $timestamps)
{
	$latest = null;
	$latest_time = 0;
	foreach ($timestamps as $timestamp) {
		$time = strtotime((string) $timestamp);
		if ($time !== false && $time > $latest_time) {
			$latest = $timestamp;
			$latest_time = $time;
		}
	}
	return $latest;
}

// Formats a database datetime as an ISO 8601 sitemap timestamp.
function sitemap_iso_timestamp($timestamp)
{
	$time = strtotime((string) $timestamp);
	return $time !== false ? date('c', $time) : null;
}

// Writes a sitemap XML document for one of the known public feeds.
function render_sitemap($feed)
{
	$urls = get_sitemap_urls($feed);
	$weekly_urls = [
		BASE_URL . 'our-blogs',
		BASE_URL . 'our-agents',
		BASE_URL . 'company-news',
		BASE_URL . 'services/book-valuation',
	];
	header('Content-Type: application/xml; charset=UTF-8');
	echo '<?xml version="1.0" encoding="UTF-8"?>';
	echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
	foreach ($urls as $url) {
		echo '<url><loc>' . htmlspecialchars($url['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>';
		$lastmod = sitemap_iso_timestamp($url['lastmod'] ?? null);
		if ($lastmod !== null) {
			echo '<lastmod>' . htmlspecialchars($lastmod, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</lastmod>';
		}
		if (in_array($url['loc'], $weekly_urls, true)) {
			echo '<changefreq>weekly</changefreq>';
		}
		echo '</url>';
	}
	echo '</urlset>';
}

// Returns public pages that are not covered by the dedicated detail sitemaps.
function get_other_sitemap_urls()
{
	$paths = [
		'',
		'about-us',
		'clients-testimonials',
		'our-awards',
		'careers',
		'golden-visa',
		'our-media',
		'message-from-co-founder-and-clo',
		'message-from-co-founder-and-ceo',
		'mortgage-calculator',
	];

	$update_sources = [
		'' => [['tbl_hero_section', 'updated_at']],
		'about-us' => [
			['tbl_abt_content', 'tstp'],
			['tbl_abt_counter', 'tstp'],
			['tbl_abt_det', 'tstp'],
			['tbl_abt_service', 'tstp'],
		],
		'clients-testimonials' => [['tbl_testimonial_content', 'tstp'], ['tbl_testimonial', 'tstp']],
		'our-awards' => [['tbl_awards_content', 'tstp'], ['tbl_awards', 'tstp']],
		'careers' => [
			['tbl_career_content', 'tstp'],
			['tbl_position', 'tstp'],
			['tbl_focus_area', 'tstp'],
			['tbl_career_awards', 'tstp'],
			['tbl_career_gallery', 'tstp'],
		],
		'golden-visa' => [['tbl_golden_visa_content', 'tstp']],
		'our-media' => [['tbl_media_content', 'tstp'], ['tbl_media', 'tstp']],
		'message-from-co-founder-and-clo' => [['tbl_msg_from_foundr', 'tstp']],
		'message-from-co-founder-and-ceo' => [['tbl_msg_from_ceo', 'tstp']],
		'mortgage-calculator' => [['tbl_mortgage_content', 'tstp']],
	];

	$urls = [];
	foreach ($paths as $path) {
		$timestamps = [];
		foreach ($update_sources[$path] ?? [] as [$table, $column]) {
			$updated = db_row("SELECT MAX($column) AS lastmod FROM $table");
			$timestamps[] = $updated['lastmod'] ?? null;
		}
		$urls[] = [
			'loc' => BASE_URL . $path,
			'lastmod' => sitemap_latest_timestamp($timestamps),
		];
	}

	return $urls;
}

// Writes the remaining public pages as a standard sitemap URL set.
function render_other_sitemap()
{
	header('Content-Type: application/xml; charset=UTF-8');
	$weekly_paths = [
		'our-blogs',
		'about-us',
		'our-agents',
		'clients-testimonials',
		'our-awards',
		'careers',
		'golden-visa',
		'services/book-valuation',
		'company-news',
		'our-media',
		'message-from-co-founder-and-clo',
		'message-from-co-founder-and-ceo',
		'mortgage-calculator',
	];
	echo '<?xml version="1.0" encoding="UTF-8"?>';
	echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
	foreach (get_other_sitemap_urls() as $entry) {
		$relative_path = substr($entry['loc'], strlen(BASE_URL));
		$changefreq = in_array($relative_path, $weekly_paths, true) ? 'weekly' : 'daily';
		echo '<url>';
		echo '<loc>' . htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>';
		$lastmod = sitemap_iso_timestamp($entry['lastmod'] ?? null);
		if ($lastmod !== null) {
			echo '<lastmod>' . htmlspecialchars($lastmod, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</lastmod>';
		}
// 		echo '<changefreq>' . $changefreq . '</changefreq>';
		echo '</url>';
	}
	echo '</urlset>';
}

// Outputs a sitemap index for all category-specific XML sitemaps.
function render_sitemap_index()
{
	$sitemap_files = [
	    'page-sitemap.xml',
	    'offplan-property-sitemap.xml',
		'developer-sitemap.xml',
		'community-sitemap.xml',
		'ready-to-move-in-sitemap.xml',
		'international-property-sitemap.xml',
		'buy-property-sitemap.xml',
		'rent-property-sitemap.xml',
		'agent-sitemap.xml',
		'company-news-sitemap.xml',
		'blog-sitemap.xml',
		'services-sitemap.xml',
	];

	header('Content-Type: application/xml; charset=UTF-8');
	echo '<?xml version="1.0" encoding="UTF-8"?>';
	echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
	foreach ($sitemap_files as $sitemap_file) {
		$url = BASE_URL . $sitemap_file;
		echo '<sitemap><loc>' . htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc></sitemap>';
	}
	echo '</sitemapindex>';
}

function select_query($tbl_name, $cond)
{
	global $conn;
	$query = mysqli_query($conn, "select * from $tbl_name where $cond");
	if ($query) {
		return $query;
	}
	return false;
}


function truncateHeading($text, $maxLength = 60)
{
	if (strlen($text) > $maxLength) {
		return substr($text, 0, $maxLength) . '...';
	}
	return $text;
}

function truncateParagraph($text, $maxLength = 180)
{
	if (strlen($text) > $maxLength) {
		return substr($text, 0, $maxLength) . '...';
	}
	return $text;
}





function select_row($tbl_name, $cond)
{
	global $conn;

	$sql = "SELECT * FROM $tbl_name WHERE $cond";
	$result = mysqli_query($conn, $sql);

	if (!$result) {
		// Log the error for debugging
		error_log("MySQL Error: " . mysqli_error($conn) . " | Query: $sql");
		return false;
	}

	$row = mysqli_fetch_array($result, MYSQLI_ASSOC);
	return $row ?: false;
}
function select_all($tbl_name, $cond)
{
	global $conn;

	$sql = "SELECT * FROM $tbl_name WHERE $cond";
	$result = mysqli_query($conn, $sql);

	if (!$result) {
		error_log("MySQL Error: " . mysqli_error($conn) . " | Query: $sql");
		return [];
	}

	$rows = [];
	while ($row = mysqli_fetch_assoc($result)) {
		$rows[] = $row;
	}

	return $rows;
}

function select_project_detail($id, $type)
{
	global $conn;

	$query = mysqli_fetch_array(mysqli_query($conn, "select tp.*,td.dev_img as developer_image,td.dev_img_alt from tbl_proj as tp LEFT JOIN tbl_developer as td ON tp.prj_dev_id=td.dev_id where tp.proj_slug='$id' and tp.is_active=1 and prj_type_id=$type"));
	if ($query) {
		return $query;
	} else {
		header('Location: ' . BASE_URL . '404.php');
		exit;
	}
	return false;
}

function roundDownToHalf($number)
{
	$remainder = ($number * 10) % 10;
	$half = $remainder >= 5 ? 0.5 : 0;
	$value = floatval(intval($number) + $half);
	return number_format($value, 1, '.', '');
}
function star_rating($rating)
{

	$rating_round = roundDownToHalf($rating);


	// Determine the number of filled stars based on the rating value
	$filledStars = round($rating);


	for ($i = 1; $i <= 5; $i++) {
		$starClass = ($i <= $filledStars) ? 'fa-star' : 'fa-star-o';
		$result .= '<i class="fa ' . $starClass . '" aria-hidden="true"></i>';
	}

	return $result;


}



function star_home_rating($rating)
{
	$fullStars = floor($rating); // Get the integer part of the rating
	$halfStar = ($rating - $fullStars) >= 0.5; // Check if there's a half star
	$emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0); // Calculate the number of empty stars

	echo '<div class="rating">';

	// Display full stars
	for ($i = 0; $i < $fullStars; $i++) {
		echo '<i class="fa fa-star" aria-hidden="true" style="color:#ffd602;"></i>';
	}

	// Display half star (if needed)
	if ($halfStar) {
		echo '<i class="fa fa-star-half-o" aria-hidden="true" style="color:#ffd602;"></i>';
	}

	// Display empty stars
	for ($i = 0; $i < $emptyStars; $i++) {
		echo '<i class="fa fa-star-o" aria-hidden="true" style="color:#ffd602;"></i>';
	}

	echo '</div>';
}

function getDeveloper($dev_id)
{
	$dev_name = select_query("tbl_developer", "dev_id=" . (int) $dev_id);
	$dev_row = mysqli_fetch_assoc($dev_name);

	return $dev_row['dev_heading'] ?? ''; // ✅ return string
}


function get_client_ip()
{
	// Forwarded headers can be set by any visitor, so they are only read when the
	// request really comes from one of our own proxies (see 'trusted_proxies').
	$remote_addr = $_SERVER['REMOTE_ADDR'] ?? '';
	$trusted_proxies = (array) secret('trusted_proxies', []);

	if ($remote_addr !== '' && in_array($remote_addr, $trusted_proxies, true) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
		$forwarded = array_map('trim', explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']));
		for ($i = count($forwarded) - 1; $i >= 0; $i--) {
			if (filter_var($forwarded[$i], FILTER_VALIDATE_IP) && !in_array($forwarded[$i], $trusted_proxies, true)) {
				return $forwarded[$i];
			}
		}
	}
	return $remote_addr;
}

// Checks the admin-managed deny list and applies one shared limit to public form handlers.
function enforce_site_request_security()
{
	$ip = get_client_ip();
	$blocked = db_query('SELECT block_id FROM tbl_blocked_ips WHERE ip_address = ? LIMIT 1', [$ip]);
	if ($blocked === false) {
		http_response_code(503);
		exit('Site security settings are temporarily unavailable.');
	}
	if (mysqli_fetch_assoc($blocked)) {
		http_response_code(403);
		if (preg_match('~(?:^|/)ajax/~i', parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '')) {
			header('Content-Type: application/json; charset=utf-8');
			exit(json_encode(['status' => 'error', 'msg' => 'Request blocked.']));
		}
		exit('Access denied.');
	}

	$request_path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
	$is_form_post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
		&& preg_match('~(?:^|/)ajax/[^/]*_frm\.php$~i', $request_path);
	if (!$is_form_post) {
		return;
	}

	$recorded = db_query(
		"INSERT INTO tbl_form_rate_limits (ip_address, window_started_at, request_count, last_request_at)
			 VALUES (?, NOW(), 1, NOW())
			 ON DUPLICATE KEY UPDATE
			 request_count = IF(window_started_at <= NOW() - INTERVAL 10 MINUTE, 1, request_count + 1),
			 window_started_at = IF(window_started_at <= NOW() - INTERVAL 10 MINUTE, NOW(), window_started_at),
			 last_request_at = NOW()",
		[$ip]
	);
	if ($recorded === false) {
		http_response_code(503);
		header('Content-Type: application/json; charset=utf-8');
		exit(json_encode(['status' => 'error', 'msg' => 'Form security is temporarily unavailable.']));
	}

	$rate = db_row('SELECT request_count FROM tbl_form_rate_limits WHERE ip_address = ? LIMIT 1', [$ip]);
	if ($rate === false) {
		http_response_code(503);
		header('Content-Type: application/json; charset=utf-8');
		exit(json_encode(['status' => 'error', 'msg' => 'Form security is temporarily unavailable.']));
	}
	if ((int) $rate['request_count'] > 10) {
		http_response_code(429);
		header('Content-Type: application/json; charset=utf-8');
		exit(json_encode(['status' => 'error', 'msg' => 'Too many form submissions. Please try again in 10 minutes.']));
	}

	db_query('DELETE FROM tbl_form_rate_limits WHERE last_request_at < NOW() - INTERVAL 1 DAY');
}


function ip_details($IPaddress)
{
	$json = file_get_contents("http://ipinfo.io/{$IPaddress}");
	$details = json_decode($json);
	return $details;
}


function current_url()
{
	$actual_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

	return $actual_link;

}



function currency_dropdown_list($key)
{
	$record = '<select id="currencySelect"  name="to" data-id=' . $key . '>
		<option value="AED" selected>AED</option>
		<option value="AFN">AFN</option>
		<option value="ALL">ALL</option>
		<option value="AMD">AMD</option>
		<option value="ANG">ANG</option>
		<option value="AOA">AOA</option>
		<option value="ARS">ARS</option>
		<option value="AUD">AUD</option>
		<option value="AWG">AWG</option>
		<option value="AZN">AZN</option>
		<option value="BAM">BAM</option>
		<option value="BBD">BBD</option>
		<option value="BDT">BDT</option>
		<option value="BGN">BGN</option>
		<option value="BHD">BHD</option>
		<option value="BIF">BIF</option>
		<option value="BMD">BMD</option>
		<option value="BND">BND</option>
		<option value="BOB">BOB</option>
		<option value="BRL">BRL</option>
		<option value="BSD">BSD</option>
		<option value="BTN">BTN</option>
		<option value="BWP">BWP</option>
		<option value="BYN">BYN</option>
		<option value="BZD">BZD</option>
		<option value="CAD">CAD</option>
		<option value="CDF">CDF</option>
		<option value="CHF">CHF</option>
		<option value="CLP">CLP</option>
		<option value="CNY">CNY</option>
		<option value="COP">COP</option>
		<option value="CRC">CRC</option>
		<option value="CUP">CUP</option>
		<option value="CVE">CVE</option>
		<option value="CZK">CZK</option>
		<option value="DJF">DJF</option>
		<option value="DKK">DKK</option>
		<option value="DOP">DOP</option>
		<option value="DZD">DZD</option>
		<option value="EGP">EGP</option>
		<option value="ERN">ERN</option>
		<option value="ETB">ETB</option>
		<option value="EUR">EUR</option>
		<option value="FJD">FJD</option>
		<option value="FKP">FKP</option>
		<option value="FOK">FOK</option>
		<option value="GBP">GBP</option>
		<option value="GEL">GEL</option>
		<option value="GGP">GGP</option>
		<option value="GHS">GHS</option>
		<option value="GIP">GIP</option>
		<option value="GMD">GMD</option>
		<option value="GNF">GNF</option>
		<option value="GTQ">GTQ</option>
		<option value="GYD">GYD</option>
		<option value="HKD">HKD</option>
		<option value="HNL">HNL</option>
		<option value="HRK">HRK</option>
		<option value="HTG">HTG</option>
		<option value="HUF">HUF</option>
		<option value="IDR">IDR</option>
		<option value="ILS">ILS</option>
		<option value="IMP">IMP</option>
		<option value="INR">INR</option>
		<option value="IQD">IQD</option>
		<option value="IRR">IRR</option>
		<option value="ISK">ISK</option>
		<option value="JEP">JEP</option>
		<option value="JMD">JMD</option>
		<option value="JOD">JOD</option>
		<option value="JPY">JPY</option>
		<option value="KES">KES</option>
		<option value="KGS">KGS</option>
		<option value="KHR">KHR</option>
		<option value="KID">KID</option>
		<option value="KMF">KMF</option>
		<option value="KRW">KRW</option>
		<option value="KWD">KWD</option>
		<option value="KYD">KYD</option>
		<option value="KZT">KZT</option>
		<option value="LAK">LAK</option>
		<option value="LBP">LBP</option>
		<option value="LKR">LKR</option>
		<option value="LRD">LRD</option>
		<option value="LSL">LSL</option>
		<option value="LYD">LYD</option>
		<option value="MAD">MAD</option>
		<option value="MDL">MDL</option>
		<option value="MGA">MGA</option>
		<option value="MKD">MKD</option>
		<option value="MMK">MMK</option>
		<option value="MNT">MNT</option>
		<option value="MOP">MOP</option>
		<option value="MRU">MRU</option>
		<option value="MUR">MUR</option>
		<option value="MVR">MVR</option>
		<option value="MWK">MWK</option>
		<option value="MXN">MXN</option>
		<option value="MYR">MYR</option>
		<option value="MZN">MZN</option>
		<option value="NAD">NAD</option>
		<option value="NGN">NGN</option>
		<option value="NIO">NIO</option>
		<option value="NOK">NOK</option>
		<option value="NPR">NPR</option>
		<option value="NZD">NZD</option>
		<option value="OMR">OMR</option>
		<option value="PAB">PAB</option>
		<option value="PEN">PEN</option>
		<option value="PGK">PGK</option>
		<option value="PHP">PHP</option>
		<option value="PKR">PKR</option>
		<option value="PLN">PLN</option>
		<option value="PYG">PYG</option>
		<option value="QAR">QAR</option>
		<option value="RON">RON</option>
		<option value="RSD">RSD</option>
		<option value="RUB">RUB</option>
		<option value="RWF">RWF</option>
		<option value="SAR">SAR</option>
		<option value="SBD">SBD</option>
		<option value="SCR">SCR</option>
		<option value="SDG">SDG</option>
		<option value="SEK">SEK</option>
		<option value="SGD">SGD</option>
		<option value="SHP">SHP</option>
		<option value="SLE">SLE</option>
		<option value="SLL">SLL</option>
		<option value="SOS">SOS</option>
		<option value="SRD">SRD</option>
		<option value="SSP">SSP</option>
		<option value="STN">STN</option>
		<option value="SYP">SYP</option>
		<option value="SZL">SZL</option>
		<option value="THB">THB</option>
		<option value="TJS">TJS</option>
		<option value="TMT">TMT</option>
		<option value="TND">TND</option>
		<option value="TOP">TOP</option>
		<option value="TRY">TRY</option>
		<option value="TTD">TTD</option>
		<option value="TVD">TVD</option>
		<option value="TWD">TWD</option>
		<option value="TZS">TZS</option>
		<option value="UAH">UAH</option>
		<option value="UGX">UGX</option>
		<option value="USD">USD</option>
		<option value="UYU">UYU</option>
		<option value="UZS">UZS</option>
		<option value="VES">VES</option>
		<option value="VND">VND</option>
		<option value="VUV">VUV</option>
		<option value="WST">WST</option>
		<option value="XAF">XAF</option>
		<option value="XCD">XCD</option>
		<option value="XDR">XDR</option>
		<option value="XOF">XOF</option>
		<option value="XPF">XPF</option>
		<option value="YER">YER</option>
		<option value="ZAR">ZAR</option>
		<option value="ZMW">ZMW</option>
		<option value="ZWL">ZWL</option>
	</select>
	';

	return $record;

}

/**
 * Page speed helpers.
 *
 * dre_img() returns the URL of a smaller copy of a site image, made once and
 * kept in images/cache/. The copy is WebP when this PHP build can write it,
 * otherwise JPEG (or PNG when the picture has transparency). Anything it cannot handle (remote URL, missing
 * file, cache folder not writable) comes back unchanged, so the page never breaks.
 */
/**
 * Resolve an image URL/path to a relative path under the site root, or null when it
 * isn't a local, resizable image. Shared by dre_img() and images/cache.php.
 */
function dre_img_resolve($url)
{
	$root = dirname(__DIR__) . '/';
	if (!is_string($url) || $url === '') {
		return null;
	}
	$rel = $url;
	if (strpos($rel, BASE_URL) === 0) {
		$rel = substr($rel, strlen(BASE_URL));
	} else {
		// Strip absolute site URLs (drehomes.com or local paths) to treat them as local assets
		$rel = preg_replace('#^https?://(?:www\.)?drehomes\.com/(?:dre-homes-v3/|dre-homes-new-ui/)?#i', '', $rel);
		$rel = preg_replace('#^https?://[^/]+/dre-homes-v3/#i', '', $rel);
	}
	$rel = ltrim(rawurldecode(strtok($rel, '?')), '/');
	if (preg_match('#^[a-z]+://#i', $rel) || strpos($rel, '..') !== false) {
		return null;
	}
	$ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
	if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
		return null;
	}
	$src = $root . $rel;
	if (!is_file($src)) {
		return null;
	}
	return $rel;
}

/**
 * Resize $rel (already resolved by dre_img_resolve) to $max_width and cache it under
 * images/cache/, doing the actual decode/resize/encode work. Returns the cache file
 * name on success, '' when the original should be used as-is, or null on failure.
 */
function dre_img_generate($rel, $max_width)
{
	$root = dirname(__DIR__) . '/';
	$src = $root . $rel;
	if (!is_file($src)) {
		return null;
	}
	$webp = function_exists('imagewebp');
	$key = md5($rel . '|' . filemtime($src) . '|' . (int) $max_width);
	$dir = $root . 'images/cache/';

	$info = @getimagesize($src);
	// Skip very large pictures: decoding them needs more memory than a page request should use
	if (!$info || $info[0] * $info[1] > 30000000) {
		return null;
	}
	if ($info[2] === IMAGETYPE_WEBP && $info[0] <= $max_width) {
		return null;
	}
	if ($info[2] === IMAGETYPE_PNG) {
		$im = @imagecreatefrompng($src);
	} elseif ($info[2] === IMAGETYPE_JPEG) {
		$im = @imagecreatefromjpeg($src);
	} elseif (defined('IMAGETYPE_WEBP') && $info[2] === IMAGETYPE_WEBP && function_exists('imagecreatefromwebp')) {
		$im = @imagecreatefromwebp($src);
	} else {
		$im = false;
	}
	if (!$im) {
		return null;
	}
	imagepalettetotruecolor($im);
	if ($info[0] > $max_width) {
		// imagecopyresampled works on every PHP build; imagescale() fails on some of them.
		$height = max(1, (int) round($info[1] * $max_width / $info[0]));
		$scaled = imagecreatetruecolor((int) $max_width, $height);
		imagealphablending($scaled, false);
		imagesavealpha($scaled, true);
		if (imagecopyresampled($scaled, $im, 0, 0, 0, 0, (int) $max_width, $height, $info[0], $info[1])) {
			imagedestroy($im);
			$im = $scaled;
		} else {
			imagedestroy($scaled);
		}
	}
	imagealphablending($im, false);
	imagesavealpha($im, true);
	$type = 'webp';
	if (!$webp) {
		// JPEG has no transparency, so a PNG that uses it stays a PNG
		$type = 'jpg';
		if ($info[2] === IMAGETYPE_PNG) {
			$probe = imagescale($im, 24, 24, IMG_NEAREST_NEIGHBOUR);
			imagealphablending($probe, false);
			for ($y = 0; $y < 24 && $type === 'jpg'; $y++) {
				for ($x = 0; $x < 24; $x++) {
					if ((imagecolorat($probe, $x, $y) >> 24) & 0x7F) {
						$type = 'png';
						break;
					}
				}
			}
			imagedestroy($probe);
		}
	}
	$name = $key . '.' . $type;
	$out = $dir . $name;
	$tmp = $out . '.' . getmypid() . '.tmp';
	if ($type === 'webp') {
		$saved = @imagewebp($im, $tmp, 80);
	} elseif ($type === 'jpg') {
		imageinterlace($im, true);
		$saved = @imagejpeg($im, $tmp, 80);
	} else {
		$saved = @imagepng($im, $tmp, 9);
	}
	imagedestroy($im);
	if (!$saved || !@rename($tmp, $out)) {
		@unlink($tmp);
		return null;
	}
	// Keep the original when the copy did not come out smaller
	if (filesize($out) >= filesize($src) && $info[0] <= $max_width) {
		@unlink($out);
		@file_put_contents($dir . $key . '.skip', '');
		return '';
	}
	return $name;
}

/**
 * Build a (possibly resized) image URL. When no cached copy exists yet, this returns
 * images/cache.php?src=...&w=..., which generates and caches the file on the first
 * browser request for it instead of blocking the page's own PHP request — pages with
 * many images (e.g. a developer with 100+ projects) stay fast even on a cold cache,
 * because the resize work is spread across the browser's parallel image requests.
 */
function dre_img($url, $max_width = 800)
{
	static $root = null, $cache_ok = null;
	if ($root === null) {
		$root = dirname(__DIR__) . '/';
		$cache_ok = function_exists('imagecreatefromjpeg') && is_dir($root . 'images/cache') && is_writable($root . 'images/cache');
	}
	if (!$cache_ok) {
		return $url;
	}
	$rel = dre_img_resolve($url);
	if ($rel === null) {
		return $url;
	}
	$src = $root . $rel;
	$webp = function_exists('imagewebp');
	$key = md5($rel . '|' . filemtime($src) . '|' . (int) $max_width);
	$dir = $root . 'images/cache/';
	foreach ($webp ? ['webp'] : ['jpg', 'png'] as $try) {
		if (is_file($dir . $key . '.' . $try)) {
			return BASE_URL . 'images/cache/' . $key . '.' . $try;
		}
	}
	if (is_file($dir . $key . '.skip')) {
		return $url;
	}
	return BASE_URL . 'images/resize.php?src=' . rawurlencode($rel) . '&w=' . (int) $max_width;
}

/** Get local image dimensions for stable image layout, with caller-provided fallbacks. */
function dre_image_dimensions($url, $fallback_width = 800, $fallback_height = 400)
{
	static $cache = [];
	$key = (string) $url;
	if (isset($cache[$key])) {
		return $cache[$key];
	}

	$path = parse_url($key, PHP_URL_PATH);
	$base_path = parse_url(BASE_URL, PHP_URL_PATH) ?: '/';
	if (!is_string($path) || strpos($path, $base_path) !== 0) {
		return $cache[$key] = ['width' => (int) $fallback_width, 'height' => (int) $fallback_height];
	}

	$relative_path = ltrim(substr($path, strlen($base_path)), '/');
	$local_path = dirname(__DIR__) . '/' . $relative_path;
	$dimensions = is_file($local_path) ? getimagesize($local_path) : false;
	if (!$dimensions || empty($dimensions[0]) || empty($dimensions[1])) {
		return $cache[$key] = ['width' => (int) $fallback_width, 'height' => (int) $fallback_height];
	}

	return $cache[$key] = ['width' => (int) $dimensions[0], 'height' => (int) $dimensions[1]];
}

/** Local css/js URL with the file's change time appended, so browsers can cache it for long. */
function dre_asset($rel)
{
	$file = dirname(__DIR__) . '/' . $rel;
	return BASE_URL . $rel . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/* ---- New UI helpers (used by common/header.php, common/footer.php and the pages) ---- */

// Escape text for HTML; admin text is often stored with entities (&amp;), so decode first
if (!function_exists('e')) {
	function e($s)
	{
		return htmlspecialchars(trim(html_entity_decode((string) $s, ENT_QUOTES, 'UTF-8')), ENT_QUOTES, 'UTF-8');
	}
}

// Clean link to a page of the new UI (/page, served by page.php or page.html through .htaccess);
// when the new UI has no such page yet, the old site path is used
// (e.g. page_link('mortgage-advisory', 'services/mortgage-advisory'))
if (!function_exists('page_link')) {
	function page_link($page, $fallback_path = null)
	{
		$page = trim($page);
		$root = dirname(__DIR__) . '/';
		if (is_file($root . $page . '.php') || is_file($root . $page . '.html')) {
			return BASE_URL . $page;
		}
		return BASE_URL . ltrim($fallback_path ?? $page, '/');
	}
}

// Asset path relative to the site root, so it also works on nested URLs
if (!function_exists('asset_url')) {
	function asset_url($path)
	{
		return preg_match('#^(https?:)?//#', $path) ? $path : BASE_URL . ltrim($path, '/');
	}
}

/* =====================================================================
New UI: shared helpers (rule.md 9.1a — pages call these, they never define their own)
===================================================================== */

// SEO row from Admin > Manage Tags (tbl_tags), or [] when it is missing or switched off
function get_seo_tags($id)
{
	return db_row("SELECT * FROM tbl_tags WHERE id = ? AND is_active = '1'", [(int) $id]) ?: [];
}

// Admin rich text (TinyMCE HTML) -> plain text: tags removed, entities decoded, spaces collapsed
function plain_text($html)
{
	$text = str_replace(['<br>', '<br/>', '<br />', '</p>'], ' ', (string) $html);
	$text = html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8');
	return trim(preg_replace('/\s+/u', ' ', str_replace("\xC2\xA0", ' ', $text)));
}

// Admin rich text (TinyMCE HTML) -> safe HTML for direct output (9.3: the one exception
// to e() on every printed value). Keeps paragraphs, basic emphasis, lists and links, so
// a paragraph's alignment (e.g. "justify", set from the editor's toolbar) survives; every
// other attribute — style, class, on*, javascript: links — is stripped.
function clean_admin_html($html)
{
	$html = html_entity_decode((string) $html, ENT_QUOTES, 'UTF-8');
	$html = strip_tags($html, '<p><b><strong><em><i><a><ul><ol><li><br>');

	$html = preg_replace_callback('/<(p|a)\b([^>]*)>/i', function ($m) {
		$tag = strtolower($m[1]);
		$attrs = $m[2];
		$safe = '';
		if (
			$tag === 'p' && preg_match('/style\s*=\s*"([^"]*)"/i', $attrs, $sm)
			&& preg_match('/text-align\s*:\s*(left|right|center|justify)/i', $sm[1], $am)
		) {
			$safe = ' style="text-align:' . strtolower($am[1]) . '"';
		}
		if ($tag === 'a' && preg_match('/href\s*=\s*"([^"]*)"/i', $attrs, $hm) && preg_match('#^https?://#i', $hm[1])) {
			$safe = ' href="' . htmlspecialchars($hm[1], ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener"';
		}
		return '<' . $tag . $safe . '>';
	}, $html);

	// Every other allowed tag keeps no attributes at all (b, strong, em, i, ul, ol, li, br)
	$html = preg_replace('/<(b|strong|em|i|ul|ol|li|br)\b[^>]*>/i', '<$1>', $html);

	return trim(preg_replace('/(<p[^>]*>)\s*(<\/p>)/i', '', $html));
}

// Admin rich text -> its <p> paragraphs as plain text (empty ones dropped)
function text_paragraphs($html)
{
	preg_match_all('#<p[^>]*>(.*?)</p>#is', (string) $html, $m);
	return array_values(array_filter(array_map('plain_text', $m[1] ?: [(string) $html])));
}

// "Palace Residences Hillside" -> "Palace Residences <em class="gold-text">Hillside</em>" (escaped)
function gold_last_word($text, $lowercase_last = false)
{
	$words = preg_split('/\s+/u', trim((string) $text), -1, PREG_SPLIT_NO_EMPTY);
	if (count($words) < 2) {
		return e($text);
	}
	$last = array_pop($words);
	return e(implode(' ', $words)) . ' <em class="gold-text">' . e($lowercase_last ? mb_strtolower($last) : $last) . '</em>';
}

// URL of a project image uploaded in the admin (project/<folder>/<file>), or '' when not set or the file is missing
function project_media_url($folder, $file)
{
	$file = trim((string) $file);
	$path = dirname(__DIR__) . '/admin_nsrdwsc/assets/media/project/' . $folder . '/' . $file;
	if ($file === '' || !is_file($path)) {
		return '';
	}
	return BASE_URL_IMG . 'project/' . $folder . '/' . rawurlencode($file);
}

// Price typed in the admin -> number: "1678000", "777,777", "AED 6,795,888", "1.81 Million", "13.47 Mn".
// "Call Us", "Announcing soon", empty -> 0 (shown as "Price on request")
function parse_price($raw)
{
	$text = preg_replace('/^aed+/', '', strtolower(str_replace([',', ' '], '', trim((string) $raw))));
	if (preg_match('/^(\d+(?:\.\d+)?)(m|mn|million+|millionn)$/', $text, $m)) {
		return (int) round($m[1] * 1000000);
	}
	if (preg_match('/^(\d+(?:\.\d+)?)(k|thousand)$/', $text, $m)) {
		return (int) round($m[1] * 1000);
	}
	return ctype_digit($text) ? (int) $text : 0;
}

// "AED 1,710,000", or '' for 0
function price_label($price)
{
	return $price ? 'AED ' . number_format($price) : '';
}

// 1.0 -> "1", 1.5 -> "1.5"
function bed_number($value)
{
	return rtrim(rtrim(number_format((float) $value, 1, '.', ''), '0'), '.');
}

// Bedrooms "1,2,STD" -> [0, 1, 2] (0 = studio), sorted, no duplicates
function bedroom_values($raw)
{
	$values = [];
	foreach (explode(',', (string) $raw) as $part) {
		$part = strtoupper(trim($part));
		if (in_array($part, ['STD', 'STUDIO'], true)) {
			$values[] = 0;
		} elseif ($part !== '' && is_numeric($part)) {
			$values[] = (float) $part;
		}
	}
	$values = array_values(array_unique($values, SORT_REGULAR));
	sort($values);
	return $values;
}

// Card label: the admin's "bedrooms on card" text, else "Studio, 1 - 3", else "—"
function bedroom_range_label($raw, $on_card = '')
{
	if (trim((string) $on_card) !== '') {
		return trim($on_card);
	}
	$beds = bedroom_values($raw);
	if (!$beds) {
		return '—';
	}
	$rooms = array_values(array_filter($beds, function ($b) {
		return $b > 0;
	}));
	$parts = in_array(0, $beds) ? ['Studio'] : [];
	if ($rooms) {
		$parts[] = count($rooms) > 1 ? bed_number(min($rooms)) . ' - ' . bed_number(max($rooms)) : bed_number($rooms[0]);
	}
	return implode(', ', $parts);
}

// [0, 1, 2, 3] -> "Studio, 1, 2 & 3"
function bedroom_list_words($beds)
{
	$words = array_map(function ($b) {
		return $b == 0 ? 'Studio' : bed_number($b);
	}, $beds);
	return count($words) > 1 ? implode(', ', array_slice($words, 0, -1)) . ' & ' . end($words) : implode('', $words);
}

// First UAE emirate named in the given texts ("Dubai", "Siniya Island" -> "Umm Al Quwain"), or ''
function find_emirate(...$texts)
{
	$emirates = ['Dubai', 'Abu Dhabi', 'Sharjah', 'Ajman', 'Umm Al Quwain', 'Ras Al Khaimah', 'Fujairah'];
	$aliases = ['ras al khimah' => 'Ras Al Khaimah', 'rak' => 'Ras Al Khaimah', 'siniya island' => 'Umm Al Quwain', 'uaq' => 'Umm Al Quwain'];
	foreach ($texts as $text) {
		$text = trim((string) $text);
		if ($text === '') {
			continue;
		}
		foreach ($emirates as $emirate) {
			if (stripos($text, $emirate) !== false) {
				return $emirate;
			}
		}
		foreach ($aliases as $alias => $emirate) {
			if (preg_match('/\b' . preg_quote($alias, '/') . '\b/i', $text)) {
				return $emirate;
			}
		}
	}
	return '';
}

// "Emaar Properties" -> "Emaar" (for short buttons and headings)
function short_developer_name($name)
{
	return trim(preg_replace('/\s+(properties|developers?|developments?|realty|group|holding)$/i', '', (string) $name)) ?: (string) $name;
}

// WhatsApp link to DRE with a ready message about a project
function project_whatsapp_url($name, $developer = '', $location = '')
{
	$text = "Hi DRE, I'm interested in $name" . ($developer !== '' ? " by $developer" : '') . ($location !== '' ? " ($location)" : '') . '.';
	return 'https://wa.me/971585837346?text=' . rawurlencode($text);
}

// Small inline icons used by the new UI cards
function svg_icon($name)
{
	$icons = [
		'pin' => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a7 7 0 00-7 7c0 5.3 7 13 7 13s7-7.7 7-13a7 7 0 00-7-7zm0 9.5A2.5 2.5 0 1112 6.5a2.5 2.5 0 010 5z"></path></svg>',
		'whatsapp' => '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm4.5 12.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 01-3.3-2.9c-.3-.4.3-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.4.1-.6.3-.2.2-.8.8-.8 2s.8 2.3.9 2.5c.1.2 1.6 2.5 4 3.5 1.5.6 2.1.7 2.8.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.1-1.2l-.4-.2z"></path></svg>',
	];
	return $icons[$name] ?? '';
}

// Project amenity: the admin's Font Awesome name -> the design's line icon (inner SVG markup)
function amenity_icon_svg($fa_icon)
{
	$icons = [
		'fa-dumbbell' => '<path d="M3 10v4M6 7v10M18 7v10M21 10v4M6 12h12"></path>',
		'fa-child-reaching' => '<circle cx="12" cy="5" r="2"></circle><path d="M12 7v6M8 21l4-8 4 8M7 10h10"></path>',
		'fa-tree' => '<path d="M12 22v-6M7 16h10l-5-12z"></path>',
		'fa-baby' => '<path d="M4 20h16M6 20V9l6-5 6 5v11"></path><circle cx="12" cy="13" r="2"></circle>',
		'fa-store' => '<path d="M5 8h14l-1 12H6zM9 8a3 3 0 016 0"></path>',
		'fa-school' => '<path d="M2 9l10-5 10 5-10 5z"></path><path d="M6 11v5c3 2 9 2 12 0v-5"></path>',
		'fa-person-swimming' => '<path d="M2 18c2 0 2-1.5 4-1.5s2 1.5 4 1.5 2-1.5 4-1.5 2 1.5 4 1.5 2-1.5 4-1.5M8 15V5a2 2 0 014 0M16 15V5a2 2 0 00-4 0M8 9h8"></path>',
		'fa-utensils' => '<path d="M7 3v8a2 2 0 002 2v8M7 3v4M11 3v4M9 3v4M17 3c-2 2-2 6 0 8v10"></path>',
	];
	return $icons[trim((string) $fa_icon)] ?? '<circle cx="12" cy="12" r="8"></circle><path d="M9 12l2 2 4-4"></path>';
}

/* =====================================================================
New UI: off-plan projects (offplan-properties.php, single-property.php)
===================================================================== */

// Admin > Off Plan > Off Plan Content (banner image)
function get_offplan_content()
{
	return db_row("SELECT * FROM tbl_offplan_content WHERE is_active = '1' LIMIT 1") ?: [];
}

// Admin > Projects: every published off-plan project (type 1) as a listing card.
// Featured first, then newest (the page's "Featured" sort keeps this order).
function get_offplan_projects()
{
	$rows = db_all(
		"SELECT p.prj_id, p.proj_name, p.proj_name_on_card, p.proj_slug, p.prj_thumb_img,
					COALESCE(f.price_aed, p.proj_price) AS proj_price,
					p.proj_bedroom, p.proj_bedroom_on_card, p.proj_location, p.emirate,
					d.dev_heading, c.comm_location
			FROM tbl_proj p
			LEFT JOIN tbl_developer d ON d.dev_id = p.prj_dev_id
			LEFT JOIN tbl_community c ON c.comm_id = p.prj_comm_id
			LEFT JOIN tbl_ai_proj_facts f ON f.prj_id = p.prj_id
			WHERE p.prj_type_id = 1 AND p.is_active = '1'
			ORDER BY p.proj_posted_on DESC, p.prj_id DESC"
	);
	$media_base = dirname(__DIR__) . '/admin_nsrdwsc/assets/media/project/';
	$projects = [];
	foreach ($rows as $row) {
		$name_on_card = trim((string) ($row['proj_name_on_card'] ?? ''));
		$proj_name = trim((string) ($row['proj_name'] ?? ''));
		$name = $name_on_card !== '' ? $name_on_card : $proj_name;
		$developer = trim((string) ($row['dev_heading'] ?? ''));
		$beds = bedroom_values($row['proj_bedroom'] ?? '');
		// The page's JS needs a list only when the bedrooms are not one continuous range ("2, 4")
		$whole = array_filter($beds, function ($b) {
			return $b == floor($b);
		});
		$is_range = $beds && count($whole) === count($beds) && (max($beds) - min($beds) + 1) === count($beds);
		$price = parse_price($row['proj_price'] ?? 0);
		$thumb_raw = trim((string) ($row['prj_thumb_img'] ?? ''));
		$first_thumb = $thumb_raw !== '' ? trim(explode(',', $thumb_raw)[0]) : '';
		$thumb_url = '';
		if ($first_thumb !== '' && is_file($media_base . 'thumb/' . $first_thumb)) {
			$thumb_url = dre_img(BASE_URL_IMG . 'project/thumb/' . rawurlencode($first_thumb));
		} else {
			// Fall back to the project's first existing gallery image instead of emitting a 404 thumbnail
			$gal_rows = db_all(
				"SELECT gallery_img FROM tbl_proj_gallery WHERE proj_id = ? AND is_active = '1' ORDER BY proj_gallery_id ASC LIMIT 5",
				[(int) ($row['prj_id'] ?? 0)]
			);
			foreach ($gal_rows as $gr) {
				$gf = trim((string) ($gr['gallery_img'] ?? ''));
				if ($gf !== '' && is_file($media_base . 'gallery/' . $gf)) {
					$thumb_url = dre_img(BASE_URL_IMG . 'project/gallery/' . rawurlencode($gf));
					break;
				}
			}
		}

		$projects[] = [
			'name' => $name,
			'project_name' => $proj_name,
			'slug' => trim((string) ($row['proj_slug'] ?? '')),
			'url' => BASE_URL . 'property/' . rawurlencode(trim((string) ($row['proj_slug'] ?? ''))),
			'img' => $thumb_url,
			'developer' => $developer,
			'area' => trim(preg_replace('/\s+/', ' ', (string) ($row['proj_location'] ?? ''))),
			'emirate' => find_emirate($row['emirate'] ?? '', $row['comm_location'] ?? '', $row['proj_location'] ?? ''),
			'price' => $price,
			'price_label' => price_label($price),
			'beds' => $beds,
			'bed_min' => $beds ? bed_number(min($beds)) : '',
			'bed_max' => $beds ? bed_number(max($beds)) : '',
			'bed_list' => $beds && !$is_range ? implode(' ', array_map('bed_number', $beds)) : '',
			'bed_label' => bedroom_range_label($row['proj_bedroom'] ?? '', $row['proj_bedroom_on_card'] ?? ''),
			'whatsapp' => project_whatsapp_url($name, $developer),
		];
	}
	return $projects;
}

// Filter options for the off-plan listing, built from the projects themselves
function get_offplan_filters(array $projects)
{
	$count_by = function ($key) use ($projects) {
		$counts = array_count_values(array_filter(array_column($projects, $key), function ($v) {
			return $v !== '';
		}));
		arsort($counts);
		return $counts;
	};
	$developers = $count_by('developer');
	$areas = array_keys($count_by('area'));
	natcasesort($areas);
	$beds = [];
	foreach ($projects as $project) {
		foreach ($project['beds'] as $b) {
			$beds[(string) $b] = ['value' => $b == 0 ? 'STD' : bed_number($b), 'label' => $b == 0 ? 'Studio' : bed_number($b)];
		}
	}
	ksort($beds, SORT_NUMERIC);
	$quick = [];
	foreach (array_slice($developers, 0, 6, true) as $developer => $count) {
		$quick[] = ['name' => $developer, 'short' => short_developer_name($developer), 'count' => $count];
	}
	return [
		'total' => count($projects),
		'quick_developers' => $quick,
		'developers' => array_keys($developers),
		'areas' => array_values($areas),
		'emirates' => array_keys($count_by('emirate')),
		'beds' => array_values($beds),
		'prices' => [500000, 750000, 1000000, 2000000, 3000000, 4000000, 5000000, 6000000, 7000000, 8000000, 9000000, 10000000, 15000000, 25000000],
	];
}

// Logged-in admin session check for previewing hidden projects from admin links.
function is_admin_preview()
{
	return !empty($_SESSION['email_id']);
}

// Prevent browsers or upstream caches from storing hidden previews or 302 fallbacks.
function property_send_nocache_headers($include_noindex = false)
{
	if (!headers_sent()) {
		header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
		header('Pragma: no-cache');
		header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
		if ($include_noindex) {
			header('X-Robots-Tag: noindex, nofollow');
		}
	}
}

// Redirect without letting session_cache_limiter('public') cache temporary 302 fallbacks.
function property_redirect_nocache($url, $status = 302)
{
	if ($status !== 301) {
		property_send_nocache_headers();
	}
	header('Location: ' . $url, true, $status);
	exit;
}

// Active FAQs for a project (Admin > manage-faq.php -> tbl_proj_faq)
function get_project_faqs($proj_id)
{
	$proj_id = (int) $proj_id;
	if ($proj_id <= 0) {
		return [];
	}
	$faqs = [];
	foreach (db_all("SELECT faq_heading, faq_descp FROM tbl_proj_faq WHERE proj_id = ? AND is_active = '1' ORDER BY proj_faq_id ASC", [$proj_id]) as $fq) {
		$q = trim(plain_text((string) ($fq['faq_heading'] ?? '')));
		$raw_a = str_ireplace(['<br>', '<br/>', '<br />', '</p>', '</li>'], "\n", (string) ($fq['faq_descp'] ?? ''));
		$raw_a = html_entity_decode(strip_tags($raw_a), ENT_QUOTES, 'UTF-8');
		$raw_a = str_replace(["\r\n", "\r", "\xC2\xA0"], ["\n", "\n", ' '], $raw_a);
		$raw_a = preg_replace('/[^\S\n]+/u', ' ', $raw_a);
		$raw_a = preg_replace('/ *\n+ */', "\n", $raw_a);
		$a = trim((string) $raw_a);
		if ($q !== '' && $a !== '') {
			$faqs[] = ['q' => $q, 'a' => $a];
		}
	}
	return $faqs;
}

// One off-plan (or commercial) project for the detail page (/property/<slug>), everything the page prints, or [] when not found
function get_offplan_project($slug)
{
	$slug = trim(str_replace('/', '', (string) $slug));
	if ($slug === '') {
		return [];
	}
	$active_filter = is_admin_preview() ? '' : " AND p.is_active = '1'";
	$project = db_row(
		"SELECT p.*, d.dev_heading, d.dev_slug, d.dev_img, c.comm_location
			FROM tbl_proj p
			LEFT JOIN tbl_developer d ON d.dev_id = p.prj_dev_id
			LEFT JOIN tbl_community c ON c.comm_id = p.prj_comm_id
			WHERE TRIM(p.proj_slug) = ? AND p.prj_type_id IN (1, 4){$active_filter}
			ORDER BY (p.is_active = '1') DESC, p.prj_id DESC LIMIT 1",
		[$slug]
	);
	if (!$project) {
		return [];
	}
	if (($project['is_active'] ?? '1') !== '1') {
		property_send_nocache_headers(true);
	}
	$id = (int) $project['prj_id'];
	$name = trim($project['proj_name']) ?: trim($project['proj_name_on_card']);
	$developer = trim((string) $project['dev_heading']);
	$location = trim((string) $project['proj_location']);
	$emirate = trim((string) $project['comm_location']);
	$price = parse_price($project['proj_price']);
	$beds = bedroom_values($project['proj_bedroom']);
	$show_beds = $project['proj_show_bedroom'] !== '2' && $beds;

	// Payment plan: the admin's text, else the milestones ("15% / 45% / 40%")
	$payment_plan = '';
	if ($project['proj_show_payment_plan'] !== '2') {
		$payment_plan = plain_text($project['proj_pplan_cont']);
		if ($payment_plan === '') {
			$milestones = db_all("SELECT payplan_percentage FROM tbl_proj_payplan WHERE proj_id = ? AND is_active = '1' ORDER BY proj_payplan_id ASC", [$id]);
			$payment_plan = implode(' / ', array_map('trim', array_column($milestones, 'payplan_percentage')));
		}
		$payment_plan = ucfirst(mb_strtolower($payment_plan));
	}

	// Photos: the hero gallery and its lightbox show gallery images only. The location
	// map and masterplan are separate single images, each with its own small viewer in
	// their own section (9.10: single-property.php #location / #masterplan) — they never
	// mix into the gallery count or thumbnails.
	// 1600px keeps the lightbox's zoomed view sharp while dre_img() still re-encodes
	// as WebP where this PHP build supports it, and recompresses either way.
	$photos = [];
	foreach (db_all("SELECT gallery_img, gallery_img_alt FROM tbl_proj_gallery WHERE proj_id = ? AND is_active = '1' ORDER BY proj_gallery_id ASC", [$id]) as $g) {
		$src = project_media_url('gallery', $g['gallery_img']);
		if ($src !== '') {
			$photos[] = ['src' => dre_img($src, 1600), 'title' => plain_text($g['gallery_img_alt']) ?: $name];
		}
	}
	$location_img = dre_img(project_media_url('location', $project['proj_loc_img']), 1600);
	$masterplan_img = dre_img(project_media_url('masterplan', $project['proj_mastrpln_img']), 1600);
	if (!$photos) {
		$photos[] = ['src' => project_media_url('thumb', explode(',', $project['prj_thumb_img'])[0]), 'title' => $name];
	}
	// Hero: the first photo big, the second and third (if any) beside it.
	$side = [];
	for ($i = 1; $i <= 2 && $i < count($photos); $i++) {
		$side[] = $photos[$i] + ['index' => $i, 'show_all' => $i === min(2, count($photos) - 1)];
	}

	// Amenities chosen for the project
	$amenity_ids = array_filter(array_map('intval', explode(',', (string) $project['proj_fea_fac_opt'])));
	$amenities = [];
	if ($amenity_ids) {
		foreach (db_all('SELECT featfac_name, featfac_faicon FROM tbl_proj_featfac WHERE is_active = 1 AND featfac_id IN (' . implode(',', $amenity_ids) . ') ORDER BY featfac_name') as $a) {
			$amenities[] = ['name' => $a['featfac_name'], 'icon' => amenity_icon_svg($a['featfac_faicon'])];
		}
	}

	// Project FAQs (Admin > Manage FAQ / tbl_proj_faq)
	$faqs = get_project_faqs($id);

	// Logo: the project's own logo, else the developer's (only when the file exists)
	$logo = project_media_url('dev', $project['proj_dev_img']);
	$dev_logo = trim((string) $project['dev_img']);
	if ($logo === '' && $dev_logo !== '' && is_file(dirname(__DIR__) . '/admin_nsrdwsc/assets/media/developer/' . $dev_logo)) {
		$logo = BASE_URL_IMG . 'developer/' . rawurlencode($dev_logo);
	}

	$overview = text_paragraphs($project['proj_overview']);
	// HTML version for display: keeps paragraphs, bold and alignment (e.g. "justify") from
	// the admin's editor — see 9.3. $overview itself stays plain paragraphs for the "has an
	// Overview tab" check and the meta description fallback. Split so the page can still
	// show the first paragraph with a "Read more" toggle for the rest, as before.
	$overview_html = clean_admin_html($project['proj_overview']);
	$overview_first_html = $overview_html;
	$overview_rest_html = '';
	if (preg_match('/^\s*(<p[^>]*>.*?<\/p>)(.*)$/is', $overview_html, $ov_m)) {
		$overview_first_html = $ov_m[1];
		$overview_rest_html = trim($ov_m[2]);
	}
	$amenities_text = text_paragraphs($project['proj_fea_fac_cont']);
	$location_text = text_paragraphs($project['proj_loc_cont']);
	$masterplan_text = text_paragraphs($project['proj_masterplan']);
	$map_url = trim((string) $project['proj_map']);
	if (!preg_match('#^https://www\.google\.com/maps/embed\?#', $map_url)) {
		$map_url = '';
	}
	$location_available = trim((string) ($project['proj_location'] ?? '')) !== ''
		|| trim((string) ($project['comm_heading'] ?? '')) !== ''
		|| $map_url !== '';

	// More from the same developer
	$similar = [];
	$similar_rows = db_all(
		"SELECT proj_name, proj_name_on_card, proj_slug, prj_thumb_img, proj_price, proj_bedroom, proj_bedroom_on_card, proj_location, proj_handover
			FROM tbl_proj WHERE prj_dev_id = ? AND prj_id <> ? AND prj_type_id = 1 AND is_active = '1'
			ORDER BY proj_markfeat = '1' DESC, proj_posted_on DESC LIMIT 8",
		[(int) $project['prj_dev_id'], $id]
	);
	foreach ($similar_rows as $s) {
		$s_handover = trim(preg_replace('/^\s*handover\s*:?\s*/i', '', (string) $s['proj_handover']));
		$similar[] = [
			'name' => trim($s['proj_name_on_card']) ?: trim($s['proj_name']),
			'url' => BASE_URL . 'property/' . rawurlencode(trim($s['proj_slug'])),
			'img' => dre_img(project_media_url('thumb', explode(',', $s['prj_thumb_img'])[0])),
			'location' => trim((string) $s['proj_location']),
			'badge' => $s_handover !== '' ? 'Handover: ' . $s_handover : 'Off plan',
			'beds' => bedroom_range_label($s['proj_bedroom'], $s['proj_bedroom_on_card']),
			'price' => price_label(parse_price($s['proj_price'])),
		];
	}

	return [
		'meta' => $project, // the project's own SEO fields for the header
		'slug' => trim($project['proj_slug']),
		'url' => BASE_URL . 'property/' . rawurlencode(trim($project['proj_slug'])),
		'name' => $name,
		'title_html' => gold_last_word($name),
		'overview_title_html' => gold_last_word(trim($project['proj_sub_heading']) ?: $name),
		'developer' => $developer,
		'developer_short' => short_developer_name($developer),
		'developer_url' => $project['dev_slug'] ? BASE_URL . 'developer/' . rawurlencode($project['dev_slug']) : '',
		'location' => $location,
		'location_available' => $location_available,
		'place' => $location . ($emirate !== '' && $emirate !== 'UAE' && stripos($location, $emirate) === false ? ', ' . $emirate : ''),
		'price' => $price,
		'price_label' => price_label($price),
		'bedrooms' => $show_beds ? bedroom_list_words($beds) : '',
		'bedrooms_list' => $show_beds ? implode(', ', array_map(function ($b) {
			return $b == 0 ? 'Studio' : bed_number($b);
		}, $beds)) : '',
		'type' => trim(html_entity_decode((string) $project['proj_inventory_type'], ENT_QUOTES, 'UTF-8')),
		'handover' => $project['proj_show_handover'] !== '2' ? trim(preg_replace('/^\s*handover\s*:?\s*/i', '', (string) $project['proj_handover'])) : '',
		'payment_plan' => $payment_plan,
		'photos' => $photos,
		'side_photos' => $side,
		'brochure' => trim((string) ($project['proj_brochure'] ?? '')),
		'payplan' => trim((string) ($project['proj_payplan'] ?? '')),
		'floorplan' => trim((string) ($project['proj_floorplan'] ?? '')),
		'brochure_url' => project_media_url('pdf', $project['proj_brochure'] ?? ''),
		'payplan_url' => project_media_url('pdf', $project['proj_payplan'] ?? ''),
		'floorplan_url' => project_media_url('pdf', $project['proj_floorplan'] ?? ''),
		'location_img' => $location_img,
		'masterplan_img' => $masterplan_img,
		'overview' => $overview,
		'overview_html' => $overview_html,
		'overview_first_html' => $overview_first_html,
		'overview_rest_html' => $overview_rest_html,
		'amenities' => $amenities,
		'faqs' => $faqs,
		'amenities_text' => $amenities_text,
		'location_text' => $location_text,
		'masterplan_text' => $masterplan_text,
		'map_url' => $map_url,
		'logo' => $logo,
		'whatsapp' => project_whatsapp_url($name, $developer, $location),
		// Section tabs: only the sections this project has
		'sections' => array_filter([
			'overview' => $overview ? 'Overview' : '',
			'amenities' => ($amenities || $amenities_text) ? 'Amenities' : '',
			'location' => ($location !== '' || $location_text || $location_img || $map_url) ? 'Location' : '',
			'masterplan' => ($masterplan_img || $masterplan_text) ? 'Masterplan' : '',
			'mortgage' => $price > 0 ? 'Mortgage' : '',
			'enquire' => 'Enquire',
		]),
		'similar' => $similar,
	];
}

/* =====================================================================
New UI: Buy properties (buy-property.php)
Admin > Buy Property (manage-buy-project.php, edit-tags.php?edit=MTk=)
===================================================================== */

// Admin > Buy Property > Buy Property Content (banner image)
function get_buy_content()
{
	return db_row("SELECT * FROM tbl_buyproperty_content WHERE is_active = '1' LIMIT 1") ?: [];
}

function buy_property_clean_community($comm_heading, $proj_location)
{
	$loc = trim((string) $comm_heading);
	if ($loc === '') {
		$loc = trim((string) $proj_location);
	}
	$loc = preg_replace('/,\s*Dubai.*$/i', '', $loc);
	$loc = preg_replace('/\s+Dubai$/i', '', $loc);
	$loc = preg_replace('/\s*\(IMPZ\)/i', '', $loc);
	$loc = trim(explode(',', $loc)[0]);
	if (strcasecmp($loc, 'Town Square') === 0)
		return 'Town Square';
	if (strcasecmp($loc, 'JVC') === 0)
		return 'Jumeirah Village Circle';
	if (strcasecmp($loc, 'Damac Hills 2') === 0)
		return 'Damac Hills 2';
	if (strcasecmp($loc, 'Damac Hills') === 0)
		return 'Damac Hills';
	return $loc !== '' ? $loc : 'Dubai';
}

function buy_property_type($proj_name, $proj_slug, $property_type_col = '')
{
	$col = trim((string) $property_type_col);
	if ($col !== '') {
		if (stripos($col, 'townhouse') !== false)
			return 'Townhouse';
		if (stripos($col, 'villa') !== false)
			return 'Villa';
		if (stripos($col, 'penthouse') !== false)
			return 'Penthouse';
		if (stripos($col, 'apartment') !== false)
			return 'Apartment';
		return ucfirst(strtolower($col));
	}
	$str = strtolower($proj_name . ' ' . $proj_slug);
	if (strpos($str, 'townhouse') !== false)
		return 'Townhouse';
	if (strpos($str, 'villa') !== false)
		return 'Villa';
	if (strpos($str, 'penthouse') !== false)
		return 'Penthouse';
	return 'Apartment';
}

function buy_property_whatsapp_url($name, $price = 0, $url = '')
{
	$price_str = $price > 0 ? ' (AED ' . number_format($price) . ')' : '';
	$link_str = $url !== '' ? ' — ' . $url : '';
	$text = "Hi DRE, I'm interested in: " . $name . $price_str . $link_str;
	return 'https://wa.me/971585837346?text=' . rawurlencode($text);
}

// Admin > Manage Buy Projects (prj_type_id = 7, is_active = '1')
function get_buy_projects()
{
	$rows = db_all(
		"SELECT p.prj_id, p.proj_name, p.proj_name_on_card, p.proj_slug, p.prj_thumb_img,
					COALESCE(f.price_aed, p.proj_price, p.proj_start_price) AS proj_price,
					p.proj_bedroom, p.proj_bedroom_on_card, p.proj_shower, p.proj_area, p.proj_size,
					p.proj_location, p.property_type, p.proj_markfeat,
					c.comm_heading
			FROM tbl_proj p
			LEFT JOIN tbl_community c ON c.comm_id = p.prj_comm_id
			LEFT JOIN tbl_ai_proj_facts f ON f.prj_id = p.prj_id
			WHERE p.prj_type_id = 7 AND p.is_active = '1'
			ORDER BY p.proj_markfeat = '1' DESC, p.proj_posted_on DESC, p.prj_id DESC"
	);

	$projects = [];
	foreach ($rows as $row) {
		$name_on_card = trim((string) ($row['proj_name_on_card'] ?? ''));
		$proj_name = trim((string) ($row['proj_name'] ?? ''));
		$name = $name_on_card !== '' ? $name_on_card : $proj_name;
		$slug = trim((string) ($row['proj_slug'] ?? ''));
		$url = BASE_URL . 'buy-property/' . rawurlencode($slug);

		$price = (int) ($row['proj_price'] ?? 0);
		$area = (int) ($row['proj_area'] ?: ($row['proj_size'] ?? 0));
		$ppf = ($area > 0 && $price > 0) ? round($price / $area) : 0;

		$baths = (int) ($row['proj_shower'] ?? 0);
		$bed_raw = trim((string) ($row['proj_bedroom'] ?? ''));
		$is_studio = (strcasecmp($bed_raw, 'STD') === 0 || strcasecmp($bed_raw, 'Studio') === 0 || $bed_raw === '0');
		$beds_num = $is_studio ? 0 : (int) $bed_raw;
		$beds_label = $is_studio ? 'Studio' : ($beds_num > 0 ? $beds_num . ' bed' : '1 bed');

		$type = buy_property_type($proj_name, $slug, $row['property_type'] ?? '');
		$community = buy_property_clean_community($row['comm_heading'] ?? '', $row['proj_location'] ?? '');
		$location = trim((string) ($row['proj_location'] ?? ''));
		if ($location === '')
			$location = $community;

		$thumbs_raw = trim((string) ($row['prj_thumb_img'] ?? ''));
		$images = [];
		if ($thumbs_raw !== '') {
			foreach (explode(',', $thumbs_raw) as $thumb) {
				$t = trim($thumb);
				if ($t !== '') {
					$images[] = dre_img(BASE_URL_IMG . 'project/thumb/' . rawurlencode($t));
				}
			}
		}
		if (empty($images)) {
			$images[] = BASE_URL . 'admin_nsrdwsc/assets/media/logos/logo-light.png';
		}

		$is_featured = ($row['proj_markfeat'] == '1');

		$projects[] = [
			'id' => (int) $row['prj_id'],
			'name' => $name,
			'project_name' => $proj_name,
			'slug' => $slug,
			'url' => $url,
			'images' => $images,
			'type' => $type,
			'community' => $community,
			'location' => $location,
			'price' => $price,
			'price_label' => 'AED ' . number_format($price),
			'beds_num' => $beds_num,
			'beds_label' => $beds_label,
			'baths_num' => $baths,
			'baths_label' => $baths . ' bath',
			'area' => $area,
			'area_label' => number_format($area) . ' sq ft',
			'ppf' => $ppf,
			'ppf_label' => 'AED ' . number_format($ppf) . ' / sq ft',
			'is_featured' => $is_featured,
			'whatsapp' => buy_property_whatsapp_url($name, $price, $url),
		];
	}
	return $projects;
}

// Filter options for the buy properties listing, built from the projects themselves
function get_buy_filters(array $projects)
{
	$comm_counts = [];
	$types = [];
	foreach ($projects as $p) {
		$c = $p['community'];
		if ($c !== '') {
			$comm_counts[$c] = ($comm_counts[$c] ?? 0) + 1;
		}
		$t = $p['type'];
		if ($t !== '') {
			$types[$t] = ($types[$t] ?? 0) + 1;
		}
	}

	$all_communities = array_keys($comm_counts);
	natcasesort($all_communities);

	arsort($comm_counts);
	$quick_comms = [];
	foreach (array_slice($comm_counts, 0, 6, true) as $c => $count) {
		$quick_comms[] = ['name' => $c, 'count' => $count];
	}

	return [
		'total' => count($projects),
		'communities' => array_values($all_communities),
		'quick_communities' => $quick_comms,
		'types' => array_keys($types),
		'prices' => [500000, 750000, 1000000, 2000000, 3000000, 4000000, 5000000, 6000000, 7000000, 8000000, 9000000, 10000000, 15000000, 25000000, 35000000, 45000000],
	];
}

// One buy property for the detail page (/buy-property/<slug>), everything the page prints, or [] when not found
function get_buy_project($slug)
{
	$slug = trim(str_replace('/', '', (string) $slug));
	if ($slug === '') {
		return [];
	}

	$active_filter = is_admin_preview() ? '' : " AND p.is_active = '1'";
	$project = db_row(
		"SELECT p.*, c.comm_heading, c.comm_location, c.comm_long_descp
			FROM tbl_proj p
			LEFT JOIN tbl_community c ON c.comm_id = p.prj_comm_id
			WHERE TRIM(p.proj_slug) = ? AND p.prj_type_id = 7{$active_filter}
			ORDER BY (p.is_active = '1') DESC, p.prj_id DESC LIMIT 1",
		[$slug]
	);
	if (!$project) {
		return [];
	}
	if (($project['is_active'] ?? '1') !== '1') {
		property_send_nocache_headers(true);
	}

	$id = (int) $project['prj_id'];
	$name_on_card = trim((string) ($project['proj_name_on_card'] ?? ''));
	$proj_name = trim((string) ($project['proj_name'] ?? ''));
	$name = $proj_name !== '' ? $proj_name : $name_on_card;
	$url = BASE_URL . 'buy-property/' . rawurlencode($slug);

	$price = (int) ($project['proj_price'] ?: ($project['proj_start_price'] ?? 0));
	$area = (int) ($project['proj_area'] ?: ($project['proj_size'] ?? 0));
	$ppf = ($area > 0 && $price > 0) ? round($price / $area) : 0;

	$baths = (int) ($project['proj_shower'] ?? 0);
	$bed_raw = trim((string) ($project['proj_bedroom'] ?? ''));
	$is_studio = (strcasecmp($bed_raw, 'STD') === 0 || strcasecmp($bed_raw, 'Studio') === 0 || $bed_raw === '0');
	$beds_num = $is_studio ? 0 : (int) $bed_raw;
	$beds_label = $is_studio ? 'Studio' : ($beds_num > 0 ? (string) $beds_num : '1');

	$type = buy_property_type($proj_name, $slug, $project['property_type'] ?? '');
	$community = buy_property_clean_community($project['comm_heading'] ?? '', $project['proj_location'] ?? '');
	$location = trim((string) ($project['proj_location'] ?? ''));
	if ($location === '')
		$location = $community;

	// Gallery photos from tbl_proj_gallery
	$gal_rows = db_all(
		"SELECT gallery_img, gallery_img_alt 
			FROM tbl_proj_gallery 
			WHERE proj_id = ? AND is_active = '1' 
			ORDER BY proj_gallery_id ASC",
		[$id]
	);
	$photos = [];
	foreach ($gal_rows as $g) {
		$img = trim((string) $g['gallery_img']);
		if ($img !== '' && is_file(dirname(__DIR__) . '/admin_nsrdwsc/assets/media/project/gallery/' . $img)) {
			$photos[] = [
				'src' => dre_img(BASE_URL_IMG . 'project/gallery/' . rawurlencode($img), 1600),
				'title' => $name . ' photo ' . (count($photos) + 1),
			];
		}
	}
	// Fallback to prj_thumb_img if no gallery files on disk
	if (empty($photos)) {
		$thumbs = array_filter(array_map('trim', explode(',', (string) ($project['prj_thumb_img'] ?? ''))));
		foreach ($thumbs as $t) {
			if ($t !== '' && is_file(dirname(__DIR__) . '/admin_nsrdwsc/assets/media/project/thumb/' . $t)) {
				$photos[] = [
					'src' => BASE_URL_IMG . 'project/thumb/' . rawurlencode($t),
					'title' => $name . ' photo ' . (count($photos) + 1),
				];
			}
		}
	}
	if (empty($photos)) {
		$photos[] = [
			'src' => BASE_URL . 'admin_nsrdwsc/assets/media/logos/logo-light.png',
			'title' => $name,
		];
	}

	$side_photos = [];
	if (count($photos) > 1) {
		$side_photos[] = ['index' => 1, 'src' => $photos[1]['src'], 'title' => $photos[1]['title'], 'show_all' => false];
	}
	if (count($photos) > 2) {
		$side_photos[] = ['index' => 2, 'src' => $photos[2]['src'], 'title' => $photos[2]['title'], 'show_all' => true];
	}

	// Reference Number
	preg_match('/DRE-[A-Z]-\d+/i', (string) $project['proj_overview'] . ' ' . (string) $project['proj_qr'], $ref_m);
	$reference = $ref_m[0] ?? ('DRE-S-' . $id);

	// Permit & QR details
	preg_match('/Zone(?:\s*Name)?\s*:\s*([^<\n\r]+)/i', (string) $project['proj_qr'], $zm);
	preg_match('/RERA\s*:\s*([^<\n\r]+)/i', (string) $project['proj_qr'], $rm);
	preg_match('/BRN\s*:\s*([^<\n\r]+)/i', (string) $project['proj_qr'], $bm);

	$zone = trim(strip_tags($zm[1] ?? ''));
	$rera = trim(strip_tags($rm[1] ?? '652'));
	$brn = trim(strip_tags($bm[1] ?? ''));

	$qr_img = '';
	$qr_raw = trim((string) ($project['proj_qr_img'] ?? ''));
	if ($qr_raw !== '' && is_file(dirname(__DIR__) . '/admin_nsrdwsc/assets/media/project/qr/' . $qr_raw)) {
		$qr_img = BASE_URL_IMG . 'project/qr/' . rawurlencode($qr_raw);
	}
	$qr_link = trim((string) ($project['proj_qr_link'] ?? ''));

	// Map URL
	$map_url = trim((string) ($project['proj_map'] ?? ''));
	if (!preg_match('#^https://www\.google\.com/maps/embed\?#', $map_url)) {
		$map_url = '';
	}
	$location_available = trim((string) ($project['proj_location'] ?? '')) !== ''
		|| trim((string) ($project['comm_heading'] ?? '')) !== ''
		|| $map_url !== '';

	// Parse Overview, Features, Amenities, Locations Nearby
	$overview_raw = (string) ($project['proj_overview'] ?? '');

	// Extract features (bullet points)
	$features = [];
	if (preg_match('/(?:Unit Features|Property Details|Property Highlights)[^<]*<\/p>\s*<ul>(.*?)<\/ul>/is', $overview_raw, $fm)) {
		preg_match_all('/<li>(.*?)<\/li>/is', $fm[1], $lim);
		foreach ($lim[1] as $item) {
			$clean = trim(strip_tags(html_entity_decode($item, ENT_QUOTES, 'UTF-8')));
			if ($clean !== '')
				$features[] = $clean;
		}
	}
	// Amenities
	$amenities = [];
	if (preg_match('/(?:Amenities & Facilities|Amenities &amp; Facilities|Facilities)[^<]*<\/p>\s*<ul>(.*?)<\/ul>/is', $overview_raw, $am_m)) {
		preg_match_all('/<li>(.*?)<\/li>/is', $am_m[1], $am_lim);
		foreach ($am_lim[1] as $item) {
			$clean = trim(strip_tags(html_entity_decode($item, ENT_QUOTES, 'UTF-8')));
			if ($clean !== '')
				$amenities[] = $clean;
		}
	}
	if (empty($amenities)) {
		$opt_ids = array_filter(array_map('intval', explode(',', (string) ($project['proj_fea_fac_opt'] ?? ''))));
		if (!empty($opt_ids)) {
			$in = implode(',', $opt_ids);
			$ff_rows = db_all("SELECT featfac_name FROM tbl_proj_featfac WHERE featfac_id IN ($in) AND is_active = '1'");
			foreach ($ff_rows as $ff) {
				$amenities[] = trim((string) $ff['featfac_name']);
			}
		}
	}
	if (empty($amenities)) {
		$amenities = [
			'Landscaped parks & green open spaces',
			'Swimming pool',
			'Fully equipped gym',
			"Children's play areas",
			'Retail shops & daily conveniences',
			'24/7 security & gated community',
		];
	}

	// Drive times
	$drive_times = [];
	if (preg_match('/(?:Locations Nearby|Connectivity)[^<]*<\/p>\s*<ul>(.*?)<\/ul>/is', $overview_raw, $loc_m)) {
		preg_match_all('/<li>(.*?)<\/li>/is', $loc_m[1], $loc_lim);
		foreach ($loc_lim[1] as $item) {
			$clean = trim(strip_tags(html_entity_decode($item, ENT_QUOTES, 'UTF-8')));
			if (preg_match('/^(\d+)\s*(mins?|minutes?)\s*(?:to\s*)?(.*)$/i', $clean, $dm)) {
				$drive_times[] = [
					'time' => $dm[1],
					'unit' => 'min',
					'place' => trim($dm[3]),
				];
			}
		}
	}
	if (empty($drive_times)) {
		$drive_times = [
			['time' => '5', 'unit' => 'min', 'place' => 'Community Park & Retail'],
			['time' => '15', 'unit' => 'min', 'place' => 'Mall of the Emirates'],
			['time' => '20', 'unit' => 'min', 'place' => 'Dubai Hills Mall'],
			['time' => '25', 'unit' => 'min', 'place' => 'Downtown Dubai & Burj Khalifa'],
			['time' => '30', 'unit' => 'min', 'place' => 'Dubai International Airport (DXB)'],
		];
	}

	// About community text
	$about_community_text = '';
	if (preg_match('/About ' . preg_quote($community, '/') . ':[^<]*([^<]+)/i', $overview_raw, $ab_m)) {
		$about_community_text = trim($ab_m[1]);
	}
	if ($about_community_text === '' && !empty($project['comm_long_descp'])) {
		$about_community_text = trim(strip_tags($project['comm_long_descp']));
	}

	// Clean intro paragraphs
	$clean_intro = preg_replace('/<p>\s*REF\s*:[^<]*<\/p>/i', '', $overview_raw);
	$clean_intro = preg_replace('/<p>\s*About [^<]+<\/p>/is', '', $clean_intro);
	// HTML version for display: keeps paragraphs and their alignment (e.g. "justify") from
	// the admin's editor — see 9.3. $clean_intro itself stays plain text for meta_description.
	$clean_intro_html = clean_admin_html($clean_intro);
	$clean_intro = trim(strip_tags($clean_intro));
	if ($clean_intro === '') {
		$clean_intro = "DRE Homes is delighted to present this exceptional " . $beds_label . "-bedroom " . strtolower($type) . " in " . $community . ", Dubai. Offering modern finishes, comfortable living spaces, and easy access to premium lifestyle amenities.";
		$clean_intro_html = '<p>' . e($clean_intro) . '</p>';
	}

	// Similar buy properties
	$similar_rows = db_all(
		"SELECT p.prj_id, p.proj_name, p.proj_name_on_card, p.proj_slug, p.prj_thumb_img,
					COALESCE(f.price_aed, p.proj_price, p.proj_start_price) AS proj_price,
					p.proj_bedroom, p.proj_shower, p.proj_area, p.proj_size, p.proj_location,
					c.comm_heading
			FROM tbl_proj p
			LEFT JOIN tbl_community c ON c.comm_id = p.prj_comm_id
			LEFT JOIN tbl_ai_proj_facts f ON f.prj_id = p.prj_id
			WHERE p.prj_type_id = 7 AND p.prj_id <> ? AND p.is_active = '1'
			ORDER BY (c.comm_heading = ? OR p.proj_location LIKE ?) DESC, p.proj_markfeat = '1' DESC, p.prj_id DESC
			LIMIT 6",
		[$id, $community, '%' . $community . '%']
	);
	$similar = [];
	foreach ($similar_rows as $s) {
		$s_name = trim($s['proj_name_on_card']) ?: trim($s['proj_name']);
		$s_slug = trim($s['proj_slug']);
		$s_url = BASE_URL . 'buy-property/' . rawurlencode($s_slug);
		$s_price = (int) ($s['proj_price'] ?? 0);
		$s_area = (int) ($s['proj_area'] ?: ($s['proj_size'] ?? 0));
		$s_bed = (int) ($s['proj_bedroom'] ?? 0);
		$s_bath = (int) ($s['proj_shower'] ?? 0);
		$s_comm = buy_property_clean_community($s['comm_heading'] ?? '', $s['proj_location'] ?? '');
		$s_thumb = trim(explode(',', (string) $s['prj_thumb_img'])[0] ?? '');
		$s_img = $s_thumb !== '' ? dre_img(BASE_URL_IMG . 'project/thumb/' . rawurlencode($s_thumb)) : (BASE_URL . 'admin_nsrdwsc/assets/media/logos/logo-light.png');

		$similar[] = [
			'name' => $s_name,
			'slug' => $s_slug,
			'url' => $s_url,
			'img' => $s_img,
			'type' => buy_property_type($s['proj_name'], $s_slug),
			'community' => $s_comm,
			'price' => $s_price,
			'price_label' => 'AED ' . number_format($s_price),
			'beds_label' => $s_bed > 0 ? $s_bed . ' bed' : 'Studio',
			'baths_label' => $s_bath . ' bath',
			'area_label' => $s_area > 0 ? number_format($s_area) . ' sq ft' : '',
		];
	}

	// Title HTML with last word highlighted
	$words = explode(' ', $name);
	$title_html = e($name);
	if (count($words) > 1) {
		$last = array_pop($words);
		$title_html = e(implode(' ', $words)) . ' <em class="gold-text">' . e($last) . '</em>';
	}

	return [
		'id' => $id,
		'name' => $name,
		'title_html' => $title_html,
		'slug' => $slug,
		'url' => $url,
		'type' => $type,
		'community' => $community,
		'location' => $location,
		'location_available' => $location_available,
		'place' => $location,
		'reference' => $reference,
		'price' => $price,
		'price_label' => 'AED ' . number_format($price),
		'area' => $area,
		'area_label' => number_format($area) . ' sq ft',
		'plot_area' => $area,
		'plot_area_label' => number_format($area) . ' sq ft',
		'ppf' => $ppf,
		'ppf_label' => 'AED ' . number_format($ppf),
		'beds_num' => $beds_num,
		'beds_label' => $beds_label,
		'baths_num' => $baths,
		'baths_label' => (string) $baths,
		'furnishing' => 'Semi furnished',
		'view' => 'Community',
		'status' => 'Vacant · ready to move in',
		'photos' => $photos,
		'side_photos' => $side_photos,
		'features' => $features,
		'amenities' => $amenities,
		'faqs' => get_project_faqs($id),
		'drive_times' => $drive_times,
		'map_url' => $map_url,
		'location_title' => $location,
		'about_community_text' => $about_community_text,
		'clean_intro' => $clean_intro,
		'clean_intro_html' => $clean_intro_html,
		'qr_img' => $qr_img,
		'qr_link' => $qr_link,
		'zone' => $zone,
		'rera' => $rera,
		'brn' => $brn,
		'similar' => $similar,
		'whatsapp' => buy_property_whatsapp_url($name, $price, $url),
		'meta' => [
			'meta_title' => trim((string) ($project['meta_title'] ?? '')) ?: ($name . ' | DRE Homes'),
			'meta_description' => trim((string) ($project['meta_description'] ?? '')) ?: ($clean_intro),
			'meta_keyword' => trim((string) ($project['meta_keyword'] ?? '')) ?: ($name . ', ' . $location . ', Buy Property Dubai'),
			'meta_og_img' => !empty($photos[0]['src']) ? $photos[0]['src'] : '',
		],
	];
}

/* =====================================================================
New UI: Rent properties (rent-property.php, rent-property-single.php)
Admin > Rent Property (manage-rent-project.php, edit-tags.php?edit=MjA=)
===================================================================== */

// Admin > Rent Property > Rent Property Content (banner image)
function get_rent_content()
{
	return db_row("SELECT * FROM tbl_rentproperty_content WHERE is_active = '1' LIMIT 1") ?: [];
}

function rent_property_clean_community($comm_heading, $proj_location)
{
	$loc = trim((string) $comm_heading);
	if ($loc === '') {
		$loc = trim((string) $proj_location);
	}
	$loc = preg_replace('/,\s*Dubai.*$/i', '', $loc);
	$loc = preg_replace('/\s+Dubai$/i', '', $loc);
	$loc = preg_replace('/\s*\(IMPZ\)/i', '', $loc);
	$loc = trim(explode(',', $loc)[0]);
	if (stripos($loc, 'Town Square') !== false)
		return 'Town Square';
	if (stripos($loc, 'JVC') !== false || stripos($loc, 'Jumeirah Village Circle') !== false)
		return 'Jumeirah Village Circle';
	if (strcasecmp($loc, 'Damac Hills 2') === 0)
		return 'Damac Hills 2';
	if (strcasecmp($loc, 'Damac Hills') === 0 || strcasecmp($loc, 'DAMAC Hills') === 0)
		return 'DAMAC Hills';
	if (stripos($loc, 'Downtown') !== false)
		return 'Downtown Dubai';
	if (stripos($loc, 'Dubai Hills') !== false)
		return 'Dubai Hills Estate';
	return $loc !== '' ? $loc : 'Dubai';
}

function rent_property_type($proj_name, $proj_slug, $property_type_col = '')
{
	$col = trim((string) $property_type_col);
	if ($col !== '') {
		if (stripos($col, 'townhouse') !== false)
			return 'Townhouse';
		if (stripos($col, 'villa') !== false)
			return 'Villa';
		if (stripos($col, 'penthouse') !== false)
			return 'Penthouse';
		if (stripos($col, 'apartment') !== false)
			return 'Apartment';
		return ucfirst(strtolower($col));
	}
	$str = strtolower($proj_name . ' ' . $proj_slug);
	if (strpos($str, 'townhouse') !== false)
		return 'Townhouse';
	if (strpos($str, 'villa') !== false)
		return 'Villa';
	if (strpos($str, 'penthouse') !== false)
		return 'Penthouse';
	return 'Apartment';
}

function rent_property_whatsapp_url($name, $price = 0, $url = '')
{
	$price_str = $price > 0 ? ' (AED ' . number_format($price) . ' / year)' : '';
	$link_str = $url !== '' ? ' — ' . $url : '';
	$text = "Hi DRE, I'm interested in renting: " . $name . $price_str . $link_str;
	return 'https://wa.me/971585837346?text=' . rawurlencode($text);
}

// Admin > Manage Rent Projects (prj_type_id = 8, is_active = '1')
function get_rent_projects()
{
	$rows = db_all(
		"SELECT p.prj_id, p.proj_name, p.proj_name_on_card, p.proj_slug, p.prj_thumb_img,
					COALESCE(f.price_aed, p.proj_price, p.proj_start_price) AS proj_price,
					p.proj_bedroom, p.proj_bedroom_on_card, p.proj_shower, p.proj_area, p.proj_size,
					p.proj_location, p.property_type, p.proj_inventory_type, p.proj_markfeat,
					c.comm_heading
			FROM tbl_proj p
			LEFT JOIN tbl_community c ON c.comm_id = p.prj_comm_id
			LEFT JOIN tbl_ai_proj_facts f ON f.prj_id = p.prj_id
			WHERE p.prj_type_id = 8 AND p.is_active = '1'
			ORDER BY p.proj_markfeat = '1' DESC, p.proj_posted_on DESC, p.prj_id DESC"
	);

	$projects = [];
	foreach ($rows as $row) {
		$name_on_card = trim((string) ($row['proj_name_on_card'] ?? ''));
		$proj_name = trim((string) ($row['proj_name'] ?? ''));
		$name = $name_on_card !== '' ? $name_on_card : $proj_name;
		$slug = trim((string) ($row['proj_slug'] ?? ''));
		$url = BASE_URL . 'rent-property/' . rawurlencode($slug);

		$price = (int) ($row['proj_price'] ?? 0);
		$area = (int) ($row['proj_area'] ?: ($row['proj_size'] ?? 0));
		$ppf = ($area > 0 && $price > 0) ? round($price / $area) : 0;

		$baths = (int) ($row['proj_shower'] ?? 0);
		$bed_raw = trim((string) ($row['proj_bedroom'] ?? ''));
		$is_studio = (strcasecmp($bed_raw, 'STD') === 0 || strcasecmp($bed_raw, 'Studio') === 0 || $bed_raw === '0');
		$beds_num = $is_studio ? 0 : (int) $bed_raw;
		$beds_label = $is_studio ? 'Studio' : ($beds_num > 0 ? $beds_num . ' bed' : '1 bed');

		$type = rent_property_type($proj_name, $slug, $row['proj_inventory_type'] ?: ($row['property_type'] ?? ''));
		$community = rent_property_clean_community($row['comm_heading'] ?? '', $row['proj_location'] ?? '');
		$location = trim((string) ($row['proj_location'] ?? ''));
		if ($location === '')
			$location = $community;

		$thumbs_raw = trim((string) ($row['prj_thumb_img'] ?? ''));
		$images = [];
		if ($thumbs_raw !== '') {
			foreach (explode(',', $thumbs_raw) as $thumb) {
				$t = trim($thumb);
				if ($t !== '') {
					$images[] = dre_img(BASE_URL_IMG . 'project/thumb/' . rawurlencode($t));
				}
			}
		}
		if (empty($images)) {
			$images[] = BASE_URL . 'admin_nsrdwsc/assets/media/logos/logo-light.png';
		}

		$is_featured = ($row['proj_markfeat'] == '1');

		$projects[] = [
			'id' => (int) $row['prj_id'],
			'name' => $name,
			'project_name' => $proj_name,
			'slug' => $slug,
			'url' => $url,
			'images' => $images,
			'type' => $type,
			'community' => $community,
			'location' => $location,
			'price' => $price,
			'price_label' => 'AED ' . number_format($price) . ' / year',
			'beds_num' => $beds_num,
			'beds_label' => $beds_label,
			'baths_num' => $baths,
			'baths_label' => $baths . ' bath',
			'area' => $area,
			'area_label' => number_format($area) . ' sq ft',
			'ppf' => $ppf,
			'ppf_label' => 'AED ' . number_format($ppf) . ' / sq ft per year',
			'is_featured' => $is_featured,
			'whatsapp' => rent_property_whatsapp_url($name, $price, $url),
		];
	}
	return $projects;
}

// Filter options for the rent properties listing, built from the projects themselves
function get_rent_filters(array $projects)
{
	$comm_counts = [];
	$types = [];
	foreach ($projects as $p) {
		$c = $p['community'];
		if ($c !== '') {
			$comm_counts[$c] = ($comm_counts[$c] ?? 0) + 1;
		}
		$t = $p['type'];
		if ($t !== '') {
			$types[$t] = ($types[$t] ?? 0) + 1;
		}
	}

	$all_communities = array_keys($comm_counts);
	natcasesort($all_communities);

	arsort($comm_counts);
	$quick_comms = [];
	foreach (array_slice($comm_counts, 0, 6, true) as $c => $count) {
		$quick_comms[] = ['name' => $c, 'count' => $count];
	}

	return [
		'total' => count($projects),
		'communities' => array_values($all_communities),
		'quick_communities' => $quick_comms,
		'types' => array_keys($types),
		'prices' => [25000, 50000, 75000, 100000, 125000, 150000, 200000, 250000, 300000, 400000, 500000],
	];
}

// One rent property for the detail page (/rent-property/<slug>), everything the page prints, or [] when not found
function get_rent_project($slug)
{
	$slug = trim(str_replace('/', '', (string) $slug));
	if ($slug === '') {
		return [];
	}

	$active_filter = is_admin_preview() ? '' : " AND p.is_active = '1'";
	$project = db_row(
		"SELECT p.*, c.comm_heading, c.comm_location, c.comm_long_descp
			FROM tbl_proj p
			LEFT JOIN tbl_community c ON c.comm_id = p.prj_comm_id
			WHERE TRIM(p.proj_slug) = ? AND p.prj_type_id = 8{$active_filter}
			ORDER BY (p.is_active = '1') DESC, p.prj_id DESC LIMIT 1",
		[$slug]
	);
	if (!$project) {
		return [];
	}
	if (($project['is_active'] ?? '1') !== '1') {
		property_send_nocache_headers(true);
	}

	$id = (int) $project['prj_id'];
	$name_on_card = trim((string) ($project['proj_name_on_card'] ?? ''));
	$proj_name = trim((string) ($project['proj_name'] ?? ''));
	$name = $name_on_card !== '' ? $name_on_card : $proj_name;
	$url = BASE_URL . 'rent-property/' . rawurlencode($slug);

	$price = (int) ($project['proj_price'] ?: ($project['proj_start_price'] ?? 0));
	$area = (int) ($project['proj_area'] ?: ($project['proj_size'] ?? 0));
	$ppf = ($area > 0 && $price > 0) ? round($price / $area) : 0;

	$baths = (int) ($project['proj_shower'] ?? 0);
	$bed_raw = trim((string) ($project['proj_bedroom'] ?? ''));
	$is_studio = (strcasecmp($bed_raw, 'STD') === 0 || strcasecmp($bed_raw, 'Studio') === 0 || $bed_raw === '0');
	$beds_num = $is_studio ? 0 : (int) $bed_raw;
	$beds_label = $is_studio ? 'Studio' : ($beds_num > 0 ? (string) $beds_num : '1');

	$type = rent_property_type($proj_name, $slug, $project['proj_inventory_type'] ?: ($project['property_type'] ?? ''));
	$community = rent_property_clean_community($project['comm_heading'] ?? '', $project['proj_location'] ?? '');
	$location = trim((string) ($project['proj_location'] ?? ''));
	if ($location === '')
		$location = $community;

	// Gallery photos from tbl_proj_gallery
	$gal_rows = db_all(
		"SELECT gallery_img, gallery_img_alt 
			FROM tbl_proj_gallery 
			WHERE proj_id = ? AND is_active = '1' 
			ORDER BY proj_gallery_id ASC",
		[$id]
	);
	$photos = [];
	foreach ($gal_rows as $g) {
		$img = trim((string) $g['gallery_img']);
		if ($img !== '' && is_file(dirname(__DIR__) . '/admin_nsrdwsc/assets/media/project/gallery/' . $img)) {
			$photos[] = [
				'src' => dre_img(BASE_URL_IMG . 'project/gallery/' . rawurlencode($img), 1600),
				'title' => $name . ' photo ' . (count($photos) + 1),
			];
		}
	}
	// Fallback to prj_thumb_img if no gallery files on disk
	if (empty($photos)) {
		$thumbs = array_filter(array_map('trim', explode(',', (string) ($project['prj_thumb_img'] ?? ''))));
		foreach ($thumbs as $t) {
			if ($t !== '' && is_file(dirname(__DIR__) . '/admin_nsrdwsc/assets/media/project/thumb/' . $t)) {
				$photos[] = [
					'src' => BASE_URL_IMG . 'project/thumb/' . rawurlencode($t),
					'title' => $name . ' photo ' . (count($photos) + 1),
				];
			}
		}
	}
	if (empty($photos)) {
		$photos[] = [
			'src' => BASE_URL . 'admin_nsrdwsc/assets/media/logos/logo-light.png',
			'title' => $name,
		];
	}

	$side_photos = [];
	if (count($photos) > 1) {
		$side_photos[] = ['index' => 1, 'src' => $photos[1]['src'], 'title' => $photos[1]['title'], 'show_all' => false];
	}
	if (count($photos) > 2) {
		$side_photos[] = ['index' => 2, 'src' => $photos[2]['src'], 'title' => $photos[2]['title'], 'show_all' => true];
	}

	// Reference Number
	preg_match('/DRE-[A-Z]-\d+/i', (string) $project['proj_overview'] . ' ' . (string) $project['proj_qr'], $ref_m);
	$reference = $ref_m[0] ?? ('DRE-R-' . $id);

	// Permit & QR details
	preg_match('/Zone(?:\s*Name)?\s*:\s*([^<\n\r]+)/i', (string) $project['proj_qr'], $zm);
	preg_match('/RERA\s*:\s*([^<\n\r]+)/i', (string) $project['proj_qr'], $rm);
	preg_match('/BRN\s*:\s*([^<\n\r]+)/i', (string) $project['proj_qr'], $bm);

	$zone = trim(strip_tags($zm[1] ?? ''));
	$rera = trim(strip_tags($rm[1] ?? '652'));
	$brn = trim(strip_tags($bm[1] ?? ''));

	$qr_img = '';
	$qr_raw = trim((string) ($project['proj_qr_img'] ?? ''));
	if ($qr_raw !== '' && is_file(dirname(__DIR__) . '/admin_nsrdwsc/assets/media/project/qr/' . $qr_raw)) {
		$qr_img = BASE_URL_IMG . 'project/qr/' . rawurlencode($qr_raw);
	}
	$qr_link = trim((string) ($project['proj_qr_link'] ?? ''));

	// Map URL
	$map_url = trim((string) ($project['proj_map'] ?? ''));
	if (!preg_match('#^https://www\.google\.com/maps/embed\?#', $map_url)) {
		$map_url = '';
	}
	$location_available = trim((string) ($project['proj_location'] ?? '')) !== ''
		|| trim((string) ($project['comm_heading'] ?? '')) !== ''
		|| $map_url !== '';

	// Sub heading / view info
	$sub_heading = trim((string) ($project['proj_sub_heading'] ?? ''));
	if ($sub_heading === '') {
		$sub_heading = ($beds_label === 'Studio' ? 'Studio' : $beds_label . ' Bedroom') . ' · ' . $location;
	}

	// Parse Overview, Features, Amenities, Locations Nearby
	$overview_raw = (string) ($project['proj_overview'] ?? '');

	// Extract features (bullet points)
	$features = [];
	if (preg_match('/(?:Unit Features|Property Details|Property Highlights)[^<]*<\/p>\s*<ul>(.*?)<\/ul>/is', $overview_raw, $fm)) {
		preg_match_all('/<li>(.*?)<\/li>/is', $fm[1], $lim);
		foreach ($lim[1] as $item) {
			$clean = trim(strip_tags(html_entity_decode($item, ENT_QUOTES, 'UTF-8')));
			if ($clean !== '')
				$features[] = $clean;
		}
	}
	if (empty($features)) {
		$features = [
			'Spacious living & dining area',
			'Modern kitchen layout',
			'Balcony with view',
			'Covered parking space',
			'Built-in wardrobes',
		];
	}

	// Amenities
	$amenities = [];
	if (preg_match('/(?:Amenities & Facilities|Amenities &amp; Facilities|Facilities)[^<]*<\/p>\s*<ul>(.*?)<\/ul>/is', $overview_raw, $am_m)) {
		preg_match_all('/<li>(.*?)<\/li>/is', $am_m[1], $am_lim);
		foreach ($am_lim[1] as $item) {
			$clean = trim(strip_tags(html_entity_decode($item, ENT_QUOTES, 'UTF-8')));
			if ($clean !== '')
				$amenities[] = $clean;
		}
	}
	if (empty($amenities)) {
		$opt_ids = array_filter(array_map('intval', explode(',', (string) ($project['proj_fea_fac_opt'] ?? ''))));
		if (!empty($opt_ids)) {
			$in = implode(',', $opt_ids);
			$ff_rows = db_all("SELECT featfac_name FROM tbl_proj_featfac WHERE featfac_id IN ($in) AND is_active = '1'");
			foreach ($ff_rows as $ff) {
				$amenities[] = trim((string) $ff['featfac_name']);
			}
		}
	}
	if (empty($amenities)) {
		$amenities = [
			'Gym',
			'Swimming pool',
			"Kids playground",
			'Park',
			'Retail outlets',
			'24/7 security & CCTV',
		];
	}

	// Drive times
	$drive_times = [];
	if (preg_match('/(?:Locations Nearby|Connectivity)[^<]*<\/p>\s*<ul>(.*?)<\/ul>/is', $overview_raw, $loc_m)) {
		preg_match_all('/<li>(.*?)<\/li>/is', $loc_m[1], $loc_lim);
		foreach ($loc_lim[1] as $item) {
			$clean = trim(strip_tags(html_entity_decode($item, ENT_QUOTES, 'UTF-8')));
			if (preg_match('/^(\d+)\s*(mins?|minutes?)\s*(?:to\s*)?(.*)$/i', $clean, $dm)) {
				$drive_times[] = [
					'time' => $dm[1],
					'unit' => 'min',
					'place' => trim($dm[3]),
				];
			}
		}
	}
	if (empty($drive_times)) {
		$drive_times = [
			['time' => '5', 'unit' => 'min', 'place' => 'Community Park & Retail'],
			['time' => '15', 'unit' => 'min', 'place' => 'Mall of the Emirates'],
			['time' => '20', 'unit' => 'min', 'place' => 'Dubai Hills Mall'],
			['time' => '25', 'unit' => 'min', 'place' => 'Downtown Dubai & Burj Khalifa'],
			['time' => '30', 'unit' => 'min', 'place' => 'Dubai International Airport (DXB)'],
		];
	}

	// About community text
	$about_community_text = '';
	if (preg_match('/About ' . preg_quote($community, '/') . ':[^<]*([^<]+)/i', $overview_raw, $ab_m)) {
		$about_community_text = trim($ab_m[1]);
	}
	if ($about_community_text === '' && !empty($project['comm_long_descp'])) {
		$about_community_text = trim(strip_tags($project['comm_long_descp']));
	}

	// Clean intro paragraphs
	$clean_intro = preg_replace('/<p>\s*REF\s*:[^<]*<\/p>/i', '', $overview_raw);
	$clean_intro = preg_replace('/<p>\s*<strong>(?:Property Details|Amenities & Facilities|Amenities &amp; Facilities|Locations Nearby|Property Highlights):?<\/strong><\/p>\s*<ul>.*?<\/ul>/is', '', $clean_intro);
	$clean_intro = preg_replace('/<ul>.*?<\/ul>/is', '', $clean_intro);
	$clean_intro = preg_replace('/<p>\s*About [^<]+<\/p>/is', '', $clean_intro);
	// HTML version for display: keeps paragraphs and their alignment (e.g. "justify") from
	// the admin's editor — see 9.3. $clean_intro itself stays plain text for meta_description.
	$clean_intro_html = clean_admin_html($clean_intro);
	$clean_intro = trim(strip_tags($clean_intro));
	if ($clean_intro === '') {
		$clean_intro = "DRE Homes is delighted to present this exceptional " . $beds_label . "-bedroom " . strtolower($type) . " for rent in " . $community . ", Dubai. Offering modern finishes, comfortable living spaces, and easy access to community lifestyle amenities.";
		$clean_intro_html = '<p>' . e($clean_intro) . '</p>';
	}

	// Similar rent properties
	$similar_rows = db_all(
		"SELECT p.prj_id, p.proj_name, p.proj_name_on_card, p.proj_slug, p.prj_thumb_img,
					COALESCE(f.price_aed, p.proj_price, p.proj_start_price) AS proj_price,
					p.proj_bedroom, p.proj_shower, p.proj_area, p.proj_size, p.proj_location,
					c.comm_heading
			FROM tbl_proj p
			LEFT JOIN tbl_community c ON c.comm_id = p.prj_comm_id
			LEFT JOIN tbl_ai_proj_facts f ON f.prj_id = p.prj_id
			WHERE p.prj_type_id = 8 AND p.prj_id <> ? AND p.is_active = '1'
			ORDER BY (c.comm_heading = ? OR p.proj_location LIKE ?) DESC, p.proj_markfeat = '1' DESC, p.prj_id DESC
			LIMIT 6",
		[$id, $community, '%' . $community . '%']
	);
	$similar = [];
	foreach ($similar_rows as $s) {
		$s_name = trim($s['proj_name_on_card']) ?: trim($s['proj_name']);
		$s_slug = trim($s['proj_slug']);
		$s_url = BASE_URL . 'rent-property/' . rawurlencode($s_slug);
		$s_price = (int) ($s['proj_price'] ?? 0);
		$s_area = (int) ($s['proj_area'] ?: ($s['proj_size'] ?? 0));
		$s_bed = (int) ($s['proj_bedroom'] ?? 0);
		$s_bath = (int) ($s['proj_shower'] ?? 0);
		$s_comm = rent_property_clean_community($s['comm_heading'] ?? '', $s['proj_location'] ?? '');
		$s_thumb = trim(explode(',', (string) $s['prj_thumb_img'])[0] ?? '');
		$s_img = $s_thumb !== '' ? dre_img(BASE_URL_IMG . 'project/thumb/' . rawurlencode($s_thumb)) : (BASE_URL . 'admin_nsrdwsc/assets/media/logos/logo-light.png');

		$similar[] = [
			'name' => $s_name,
			'slug' => $s_slug,
			'url' => $s_url,
			'img' => $s_img,
			'type' => rent_property_type($s['proj_name'], $s_slug),
			'community' => $s_comm,
			'price' => $s_price,
			'price_label' => 'AED ' . number_format($s_price) . ' / year',
			'beds_label' => $s_bed > 0 ? $s_bed . ' bed' : 'Studio',
			'baths_label' => $s_bath . ' bath',
			'area_label' => $s_area > 0 ? number_format($s_area) . ' sq ft' : '',
		];
	}

	// Title HTML with last word highlighted
	$words = explode(' ', $name);
	$title_html = e($name);
	if (count($words) > 1) {
		$last = array_pop($words);
		$title_html = e(implode(' ', $words)) . ' <em class="gold-text">' . e($last) . '</em>';
	}

	return [
		'id' => $id,
		'name' => $name,
		'title_html' => $title_html,
		'sub_heading' => $sub_heading,
		'slug' => $slug,
		'url' => $url,
		'type' => $type,
		'community' => $community,
		'location' => $location,
		'location_available' => $location_available,
		'place' => $location,
		'reference' => $reference,
		'price' => $price,
		'price_label' => 'AED ' . number_format($price),
		'price_formatted' => 'AED ' . number_format($price) . ' / year',
		'area' => $area,
		'area_label' => number_format($area) . ' sq ft',
		'ppf' => $ppf,
		'ppf_label' => 'AED ' . number_format($ppf) . ' / yr',
		'beds_num' => $beds_num,
		'beds_label' => $beds_label,
		'baths_num' => $baths,
		'baths_label' => (string) $baths,
		'furnishing' => 'Semi furnished',
		'view' => 'Community',
		'status' => 'Vacant · ready to move in',
		'photos' => $photos,
		'side_photos' => $side_photos,
		'features' => $features,
		'amenities' => $amenities,
		'faqs' => get_project_faqs($id),
		'drive_times' => $drive_times,
		'map_url' => $map_url,
		'location_title' => $location,
		'about_community_text' => $about_community_text,
		'clean_intro' => $clean_intro,
		'clean_intro_html' => $clean_intro_html,
		'qr_img' => $qr_img,
		'qr_link' => $qr_link,
		'zone' => $zone,
		'rera' => $rera,
		'brn' => $brn,
		'similar' => $similar,
		'whatsapp' => rent_property_whatsapp_url($name, $price, $url),
		'meta' => [
			'meta_title' => trim((string) ($project['meta_title'] ?? '')) ?: ($name . ' | Rent | DRE Homes'),
			'meta_description' => trim((string) ($project['meta_description'] ?? '')) ?: ($clean_intro),
			'meta_keyword' => trim((string) ($project['meta_keyword'] ?? '')) ?: ($name . ', ' . $location . ', Rent Property Dubai'),
			'meta_og_img' => !empty($photos[0]['src']) ? $photos[0]['src'] : '',
		],
	];
}

/* =====================================================================
New UI: International properties (international-properties.php, international-properties-single.php)
Admin > International (edit-international-content.php?edit=MQ==, manage-project.php where prj_type_id=3, edit-tags.php?edit=MTA=)
===================================================================== */

// Admin > International Property Content (edit-international-content.php?edit=MQ==)
function get_international_content()
{
	return db_row("SELECT * FROM tbl_international_content WHERE is_active = '1' ORDER BY intl_cont_id ASC LIMIT 1") ?: [];
}

function international_detect_country($proj_location, $proj_name = '')
{
	$loc = (string) $proj_location . ' ' . (string) $proj_name;
	$countries = [
		'Turkey' => 'Turkey',
		'Pakistan' => 'Pakistan',
		'Oman' => 'Oman',
		'Lebanon' => 'Lebanon',
		'Montenegro' => 'Montenegro',
		'United Kingdom' => 'United Kingdom',
		'UK' => 'United Kingdom',
		'United States' => 'United States',
		'USA' => 'United States',
		'Cyprus' => 'Cyprus',
		'France' => 'France',
		'Spain' => 'Spain',
		'Italy' => 'Italy',
		'Germany' => 'Germany',
		'India' => 'India',
		'Saudi Arabia' => 'Saudi Arabia',
		'Qatar' => 'Qatar',
		'Bahrain' => 'Bahrain',
		'Kuwait' => 'Kuwait',
		'Egypt' => 'Egypt',
	];
	foreach ($countries as $needle => $canonical) {
		if (stripos($loc, $needle) !== false) {
			return $canonical;
		}
	}
	$parts = array_filter(array_map('trim', explode(',', (string) $proj_location)));
	return !empty($parts) ? end($parts) : 'International';
}

function international_country_flag($country)
{
	$c = strtolower(trim((string) $country));
	$flags = [
		'turkey' => '🇹🇷',
		'pakistan' => '🇵🇰',
		'oman' => '🇴🇲',
		'lebanon' => '🇱🇧',
		'montenegro' => '🇲🇪',
		'united kingdom' => '🇬🇧',
		'uk' => '🇬🇧',
		'united states' => '🇺🇸',
		'usa' => '🇺🇸',
		'cyprus' => '🇨🇾',
		'france' => '🇫🇷',
		'spain' => '🇪🇸',
		'italy' => '🇮🇹',
		'germany' => '🇩🇪',
		'india' => '🇮🇳',
		'saudi arabia' => '🇸🇦',
		'qatar' => '🇶🇦',
		'bahrain' => '🇧🇭',
		'kuwait' => '🇰🇼',
		'egypt' => '🇪🇬',
	];
	return $flags[$c] ?? '🌍';
}

function international_clean_name($proj_name, $proj_name_on_card = '', $dev_heading = '')
{
	$on_card = trim((string) $proj_name_on_card);
	if ($on_card !== '') {
		return $on_card;
	}
	$name = trim((string) $proj_name);
	$name = preg_replace('/(?:\s+(?:at|in)|,\s*)\s*(?:Montenegro.*|Lebanon.*|Karachi.*|Pakistan.*|Muscat.*|Oman.*|Istanbul.*|Turkey.*)$/i', '', $name);
	if ($dev_heading !== '') {
		$name = preg_replace('/\s+by\s+' . preg_quote($dev_heading, '/') . '$/i', '', $name);
	}
	if (stripos($name, 'Emaar ') === 0) {
		$name = substr($name, 6);
	}
	$name = preg_replace('/\s+(?:Istanbul|Karachi|Muscat|Beirut|Tivat)$/i', '', $name);
	return trim($name);
}

function international_clean_location($proj_location, $country)
{
	$loc = trim((string) $proj_location);
	if ($loc === '') {
		return $country;
	}
	$parts = array_filter(array_map('trim', explode(',', $loc)));
	if (count($parts) >= 2) {
		$city = $parts[0];
		if (strcasecmp($city, $country) !== 0) {
			return $city . ' · ' . $country;
		}
	}
	if (strcasecmp($loc, 'Montenegro, Europe') === 0) {
		return 'Tivat · Montenegro';
	}
	return $loc !== '' ? $loc : $country;
}

function international_whatsapp_url($name, $location = '', $url = '')
{
	$loc_str = $location !== '' ? ' (' . $location . ')' : '';
	$link_str = $url !== '' ? ' ' . $url : '';
	$text = "Hi DRE, I'm interested in " . $name . $loc_str . "." . $link_str;
	return 'https://wa.me/971585837346?text=' . rawurlencode(trim($text));
}

// Admin > Manage Projects (prj_type_id = 3, is_active = '1')
function get_international_projects()
{
	$rows = db_all(
		"SELECT p.prj_id, p.proj_name, p.proj_name_on_card, p.proj_slug, p.prj_thumb_img,
					p.proj_price, p.proj_start_price, p.proj_bedroom, p.proj_bedroom_on_card,
					p.proj_location, p.proj_overview, p.proj_markfeat,
					d.dev_heading, d.dev_slug
			FROM tbl_proj p
			LEFT JOIN tbl_developer d ON d.dev_id = p.prj_dev_id
			WHERE p.prj_type_id = 3 AND p.is_active = '1'
			ORDER BY (p.prj_id = 1064) DESC, p.proj_markfeat = '1' DESC, p.prj_id DESC"
	);

	$projects = [];
	foreach ($rows as $idx => $row) {
		$slug = trim((string) ($row['proj_slug'] ?? ''));
		$url = BASE_URL . 'international-properties/' . rawurlencode($slug);
		$dev_name = trim((string) ($row['dev_heading'] ?? ''));
		$name = international_clean_name($row['proj_name'], $row['proj_name_on_card'] ?? '', $dev_name);
		$country = international_detect_country($row['proj_location'] ?? '', $row['proj_name'] ?? '');
		$flag = international_country_flag($country);
		$location_display = international_clean_location($row['proj_location'] ?? '', $country);

		$bed_raw = trim((string) ($row['proj_bedroom_on_card'] ?: ($row['proj_bedroom'] ?? '')));
		$beds_display = str_ireplace('STD', 'Studio', $bed_raw);
		$beds_display = str_replace(',', ', ', $beds_display);
		$beds_display = preg_replace('/\s+/', ' ', $beds_display);
		if ($beds_display === '')
			$beds_display = 'Residences';

		$price_num = (int) ($row['proj_price'] ?: ($row['proj_start_price'] ?? 0));
		if ($price_num > 1000) {
			$price_label = 'AED ' . number_format($price_num);
			$price_html = '<b>AED ' . number_format($price_num) . '</b>';
		} else {
			$price_label = 'Price on request';
			$price_html = '<b><em>Price on request</em></b>';
		}

		$thumbs_raw = trim((string) ($row['prj_thumb_img'] ?? ''));
		$thumb = '';
		if ($thumbs_raw !== '') {
			$thumb_list = explode(',', $thumbs_raw);
			$thumb = trim($thumb_list[0] ?? '');
		}
		$image = $thumb !== '' ? dre_img(BASE_URL_IMG . 'project/thumb/' . rawurlencode($thumb)) : BASE_URL . 'admin_nsrdwsc/assets/media/logos/logo-light.png';

		$projects[] = [
			'id' => (int) $row['prj_id'],
			'number' => str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
			'name' => $name,
			'raw_name' => $row['proj_name'],
			'slug' => $slug,
			'url' => $url,
			'country' => $country,
			'flag' => $flag,
			'location' => $location_display,
			'developer' => $dev_name,
			'developer_slug' => $row['dev_slug'] ?? '',
			'beds' => $beds_display,
			'price' => $price_num,
			'price_label' => $price_label,
			'price_html' => $price_html,
			'image' => $image,
			'is_rev' => ($idx % 2 === 1),
			'whatsapp' => international_whatsapp_url($name, $country, $url),
		];
	}
	return $projects;
}

// Destination summary built dynamically from the projects array
function get_international_destinations(array $projects)
{
	$dest_map = [];
	foreach ($projects as $p) {
		$c = $p['country'];
		if (!isset($dest_map[$c])) {
			$dest_map[$c] = [
				'country' => $c,
				'flag' => $p['flag'],
				'count' => 0,
			];
		}
		$dest_map[$c]['count']++;
	}
	$destinations = array_values($dest_map);
	foreach ($destinations as &$d) {
		$d['label'] = $d['count'] === 1 ? '1 project' : $d['count'] . ' projects';
	}
	unset($d);
	return $destinations;
}

// One international project for detail page (/international-properties/<slug>)
function get_international_project($slug)
{
	$slug = trim(str_replace('/', '', (string) $slug));
	if ($slug === '') {
		return [];
	}

	$active_filter = is_admin_preview() ? '' : " AND p.is_active = '1'";
	$project = db_row(
		"SELECT p.*, d.dev_heading, d.dev_slug, d.dev_innr_img
			FROM tbl_proj p
			LEFT JOIN tbl_developer d ON d.dev_id = p.prj_dev_id
			WHERE TRIM(p.proj_slug) = ? AND p.prj_type_id = 3{$active_filter}
			ORDER BY (p.is_active = '1') DESC, p.prj_id DESC LIMIT 1",
		[$slug]
	);
	if (!$project) {
		return [];
	}
	if (($project['is_active'] ?? '1') !== '1') {
		property_send_nocache_headers(true);
	}

	$id = (int) $project['prj_id'];
	$dev_name = trim((string) ($project['dev_heading'] ?? ''));
	$name = international_clean_name($project['proj_name'], $project['proj_name_on_card'] ?? '', $dev_name);
	$url = BASE_URL . 'international-properties/' . rawurlencode($slug);
	$country = international_detect_country($project['proj_location'] ?? '', $project['proj_name'] ?? '');
	$flag = international_country_flag($country);
	$location = international_clean_location($project['proj_location'] ?? '', $country);

	$price_num = (int) ($project['proj_price'] ?: ($project['proj_start_price'] ?? 0));
	$price_label = $price_num > 1000 ? 'AED ' . number_format($price_num) : 'Price on request';

	$bed_raw = trim((string) ($project['proj_bedroom'] ?? ''));
	$beds_display = str_ireplace('STD', 'Studio', $bed_raw);
	$beds_display = str_replace(',', ', ', $beds_display);
	$beds_display = preg_replace('/\s+/', ' ', $beds_display);
	if ($beds_display === '')
		$beds_display = '1 – 5 & penthouses';

	$gal_rows = db_all(
		"SELECT gallery_img, gallery_img_alt 
			FROM tbl_proj_gallery 
			WHERE proj_id = ? AND is_active = '1' 
			ORDER BY proj_gallery_id ASC",
		[$id]
	);
	$photos = [];
	foreach ($gal_rows as $idx => $g) {
		$file = trim((string) $g['gallery_img']);
		if ($file !== '') {
			$photos[] = [
				'src' => dre_img(BASE_URL_IMG . 'project/gallery/' . rawurlencode($file), 1600),
				'title' => trim((string) ($g['gallery_img_alt'] ?: ($name . ' photo ' . ($idx + 1)))),
			];
		}
	}
	if (empty($photos)) {
		$thumb = trim(explode(',', (string) $project['prj_thumb_img'])[0] ?? '');
		if ($thumb !== '') {
			$photos[] = [
				'src' => BASE_URL_IMG . 'project/thumb/' . rawurlencode($thumb),
				'title' => $name,
			];
		}
	}

	$side_photos = [];
	if (count($photos) > 1) {
		$side_photos = array_slice($photos, 1, 2);
	}

	// Overview paragraphs
	$overview_paras = text_paragraphs($project['proj_overview']);
	if (empty($overview_paras)) {
		$overview_paras = [$name . ' offers prestigious residences with multiple layouts and world-class facilities in ' . $location . ', backed by trusted DRE guidance.'];
		$overview_html = '<p>' . e($overview_paras[0]) . '</p>';
	} else {
		// HTML version for display: keeps paragraphs, bold and alignment (e.g. "justify") from
		// the admin's editor — see 9.3.
		$overview_html = clean_admin_html($project['proj_overview']);
	}
	$overview_first_html = $overview_html;
	$overview_rest_html = '';
	if (preg_match('/^\s*(<p[^>]*>.*?<\/p>)(.*)$/is', $overview_html, $ov_m)) {
		$overview_first_html = $ov_m[1];
		$overview_rest_html = trim($ov_m[2]);
	}

	// Amenities from tbl_proj_featfac
	$amenities = [];
	$opt_ids = array_filter(array_map('intval', explode(',', (string) ($project['proj_fea_fac_opt'] ?? ''))));
	if (!empty($opt_ids)) {
		$in = implode(',', $opt_ids);
		$ff_rows = db_all("SELECT featfac_name, featfac_faicon FROM tbl_proj_featfac WHERE featfac_id IN ($in) AND is_active = '1'");
		foreach ($ff_rows as $ff) {
			$amenities[] = [
				'name' => trim((string) $ff['featfac_name']),
				'icon' => amenity_icon_svg($ff['featfac_faicon']),
			];
		}
	}
	if (empty($amenities)) {
		$amenities = [
			['name' => 'Gym', 'icon' => amenity_icon_svg('fa-dumbbell')],
			['name' => 'Kids Playground', 'icon' => amenity_icon_svg('fa-child-reaching')],
			['name' => 'Park', 'icon' => amenity_icon_svg('fa-tree')],
			['name' => 'Swimming Pool', 'icon' => amenity_icon_svg('fa-person-swimming')],
			['name' => 'Fine Dining', 'icon' => amenity_icon_svg('fa-utensils')],
		];
	}

	$brochure = trim((string) ($project['proj_brochure'] ?? ''));
	$floorplan = trim((string) ($project['proj_floorplan'] ?? ''));
	$payplan = trim((string) ($project['proj_payplan'] ?? ''));

	$map_url = trim((string) ($project['proj_map'] ?? ''));
	if (!preg_match('#^https://www\.google\.com/maps/embed\?#', $map_url)) {
		$map_url = '';
	}
	$location_available = trim((string) ($project['proj_location'] ?? '')) !== '' || $map_url !== '';

	$sim_rows = db_all(
		"SELECT p.prj_id, p.proj_name, p.proj_name_on_card, p.proj_slug, p.prj_thumb_img,
					p.proj_price, p.proj_start_price, p.proj_bedroom, p.proj_location,
					d.dev_heading
			FROM tbl_proj p
			LEFT JOIN tbl_developer d ON d.dev_id = p.prj_dev_id
			WHERE p.prj_type_id = 3 AND p.prj_id <> ? AND p.is_active = '1'
			ORDER BY p.proj_markfeat = '1' DESC, p.prj_id ASC
			LIMIT 5",
		[$id]
	);
	$similar = [];
	foreach ($sim_rows as $s) {
		$s_dev = trim((string) ($s['dev_heading'] ?? ''));
		$s_name = international_clean_name($s['proj_name'], $s['proj_name_on_card'] ?? '', $s_dev);
		$s_slug = trim($s['proj_slug']);
		$s_country = international_detect_country($s['proj_location'] ?? '', $s['proj_name'] ?? '');
		$s_flag = international_country_flag($s_country);
		$s_thumb = trim(explode(',', (string) $s['prj_thumb_img'])[0] ?? '');
		$s_img = $s_thumb !== '' ? dre_img(BASE_URL_IMG . 'project/thumb/' . rawurlencode($s_thumb)) : (BASE_URL . 'admin_nsrdwsc/assets/media/logos/logo-light.png');
		$s_price_num = (int) ($s['proj_price'] ?: ($s['proj_start_price'] ?? 0));
		$s_price_html = $s_price_num > 1000 ? '<b>AED ' . number_format($s_price_num) . '</b>' : '<b><em>Price on request</em></b>';
		$s_bed_raw = trim((string) ($s['proj_bedroom'] ?? ''));
		$s_bed = str_ireplace('STD', 'Studio', $s_bed_raw);
		$s_bed = str_replace(',', ', ', $s_bed);

		$similar[] = [
			'name' => $s_name,
			'slug' => $s_slug,
			'url' => BASE_URL . 'international-properties/' . rawurlencode($s_slug),
			'image' => $s_img,
			'country' => $s_country,
			'flag' => $s_flag,
			'location' => international_clean_location($s['proj_location'] ?? '', $s_country),
			'beds' => $s_bed ?: 'Residences',
			'price_html' => $s_price_html,
		];
	}

	$words = explode(' ', $name);
	$title_html = e($name);
	if (count($words) > 1) {
		$last = array_pop($words);
		$title_html = e(implode(' ', $words)) . ' <em class="gold-text">' . e($last) . '</em>';
	}

	return [
		'id' => $id,
		'name' => $name,
		'title_html' => $title_html,
		'raw_name' => $project['proj_name'],
		'slug' => $slug,
		'url' => $url,
		'country' => $country,
		'flag' => $flag,
		'location' => $location,
		'location_available' => $location_available,
		'developer' => $dev_name,
		'developer_slug' => $project['dev_slug'] ?? '',
		'price' => $price_num,
		'price_label' => $price_label,
		'beds' => $beds_display,
		'payment_plan' => !empty($project['proj_pplan_cont']) ? trim(strip_tags($project['proj_pplan_cont'])) : 'Easy payment plan',
		'photos' => $photos,
		'side_photos' => $side_photos,
		'overview' => $overview_paras,
		'overview_first_html' => $overview_first_html,
		'overview_rest_html' => $overview_rest_html,
		'amenities' => $amenities,
		'faqs' => get_project_faqs($id),
		'brochure' => $brochure,
		'floorplan' => $floorplan,
		'payplan' => $payplan,
		'brochure_url' => project_media_url('pdf', $brochure),
		'floorplan_url' => project_media_url('pdf', $floorplan),
		'payplan_url' => project_media_url('pdf', $payplan),
		'map_url' => $map_url,
		'similar' => $similar,
		'whatsapp' => international_whatsapp_url($name, $location, $url),
		'meta' => [
			'meta_title' => trim((string) ($project['meta_title'] ?? '')) ?: ($name . ' | International Properties | DRE Homes'),
			'meta_description' => trim((string) ($project['meta_description'] ?? '')) ?: (mb_substr($overview_paras[0] ?? '', 0, 160)),
			'meta_keyword' => trim((string) ($project['meta_keyword'] ?? '')) ?: ($name . ', ' . $country . ', International Properties'),
			'meta_og_img' => !empty($photos[0]['src']) ? $photos[0]['src'] : '',
		],
	];
}

/* =====================================================================
New UI: Ready to move in properties (ready-to-move-in.php, ready-to-move-in-single.php)
Admin > Ready To Move In (edit-readytomovein-content.php?edit=MQ==, manage-project.php where prj_type_id=2, edit-tags.php?edit=OQ==)
===================================================================== */

// Admin > Ready To Move In Content (edit-readytomovein-content.php?edit=MQ==)
function get_ready_content()
{
	return db_row("SELECT * FROM tbl_readytomovein_content WHERE is_active = '1' ORDER BY readytomovein_cont_id ASC LIMIT 1") ?: [];
}

function ready_property_type($proj_name, $proj_slug, $property_type_col = '')
{
	$col = trim((string) $property_type_col);
	if ($col !== '') {
		if (stripos($col, 'townhouse') !== false)
			return 'Townhouse';
		if (stripos($col, 'villa') !== false)
			return 'Villa';
		if (stripos($col, 'penthouse') !== false)
			return 'Penthouse';
		if (stripos($col, 'apartment') !== false)
			return 'Apartment';
		return ucfirst(strtolower($col));
	}
	$str = strtolower($proj_name . ' ' . $proj_slug);
	if (strpos($str, 'townhouse') !== false)
		return 'Townhouse';
	if (strpos($str, 'villa') !== false)
		return 'Villa';
	if (strpos($str, 'penthouse') !== false)
		return 'Penthouse';
	return 'Apartment';
}

function ready_property_whatsapp_url($name, $price = 0, $url = '')
{
	$price_str = $price > 0 ? ' (AED ' . number_format($price) . ')' : '';
	$link_str = $url !== '' ? ' — ' . $url : '';
	$text = "Hi DRE, I'm interested in ready property: " . $name . $price_str . $link_str;
	return 'https://wa.me/971585837346?text=' . rawurlencode($text);
}

// Admin > Manage Projects (prj_type_id = 2, is_active = '1')
function get_ready_projects()
{
	$rows = db_all(
		"SELECT p.prj_id, p.proj_name, p.proj_name_on_card, p.proj_slug, p.prj_thumb_img,
					COALESCE(f.price_aed, p.proj_price, p.proj_start_price) AS proj_price,
					p.proj_bedroom, p.proj_bedroom_on_card, p.proj_location, p.proj_area, p.proj_size,
					p.property_type, p.proj_inventory_type, p.proj_markfeat, p.proj_posted_on,
					d.dev_heading, d.dev_slug,
					c.comm_heading,
					f.bedrooms_min, f.bedrooms_max, f.bedrooms_list, f.has_studio
			FROM tbl_proj p
			LEFT JOIN tbl_developer d ON d.dev_id = p.prj_dev_id
			LEFT JOIN tbl_community c ON c.comm_id = p.prj_comm_id
			LEFT JOIN tbl_ai_proj_facts f ON f.prj_id = p.prj_id
			WHERE p.prj_type_id = 2 AND p.is_active = '1'
			ORDER BY (p.prj_id = 1348) DESC, p.proj_markfeat = '1' DESC, p.proj_posted_on DESC, p.prj_id DESC"
	);

	$projects = [];
	foreach ($rows as $row) {
		$name_on_card = trim((string) ($row['proj_name_on_card'] ?? ''));
		$proj_name = trim((string) ($row['proj_name'] ?? ''));
		$name = $name_on_card !== '' ? $name_on_card : $proj_name;
		$slug = trim((string) ($row['proj_slug'] ?? ''));
		$url = BASE_URL . 'ready-to-move-in/' . rawurlencode($slug);

		$dev_name = trim((string) ($row['dev_heading'] ?? ''));
		if ($dev_name === '')
			$dev_name = 'Dubai Real Estate';

		$comm = trim((string) ($row['comm_heading'] ?? ''));
		$loc = trim((string) ($row['proj_location'] ?? ''));
		$area = $comm !== '' ? $comm : $loc;
		$area = preg_replace('/,\s*Dubai.*$/i', '', $area);
		$area = trim(preg_replace('/\s+Dubai$/i', '', $area));

		$type = ready_property_type($proj_name, $slug, $row['proj_inventory_type'] ?: ($row['property_type'] ?? ''));

		$price = (int) ($row['proj_price'] ?? 0);
		$price_label = $price > 1000 ? 'AED ' . number_format($price) : 'Price on request';

		$bmin = (int) ($row['bedrooms_min'] ?? 0);
		$bmax = (int) ($row['bedrooms_max'] ?? 0);
		$blist = trim((string) ($row['bedrooms_list'] ?? ''));
		$has_std = !empty($row['has_studio']);

		$bed_raw = trim((string) ($row['proj_bedroom_on_card'] ?: ($row['proj_bedroom'] ?? '')));
		if ($bed_raw !== '') {
			$beds_label = str_ireplace('STD', 'Studio', $bed_raw);
			$beds_label = str_replace(',', ', ', $beds_label);
			$beds_label = preg_replace('/\s+/', ' ', $beds_label);
		} else {
			$beds_label = $bmax > 0 ? ($has_std ? 'Studio, ' : '') . ($bmin === $bmax ? $bmin : $bmin . ' – ' . $bmax) . ' Bed' : 'Residences';
		}

		$thumbs_raw = trim((string) ($row['prj_thumb_img'] ?? ''));
		$thumb = '';
		if ($thumbs_raw !== '') {
			$thumb = trim(explode(',', $thumbs_raw)[0] ?? '');
		}
		$image = $thumb !== '' ? dre_img(BASE_URL_IMG . 'project/thumb/' . rawurlencode($thumb)) : BASE_URL . 'admin_nsrdwsc/assets/media/logos/logo-light.png';

		$projects[] = [
			'id' => (int) $row['prj_id'],
			'name' => $name,
			'project_name' => trim((string) ($row['proj_name'] ?? '')),
			'slug' => $slug,
			'url' => $url,
			'image' => $image,
			'developer' => $dev_name,
			'developer_slug' => $row['dev_slug'] ?? '',
			'area' => $area,
			'location' => $loc !== '' ? $loc : $area,
			'type' => $type,
			'price' => $price,
			'price_label' => $price_label,
			'beds' => $beds_label,
			'bmin' => $bmin,
			'bmax' => $bmax,
			'blist' => $blist,
			'has_studio' => $has_std,
			'handover' => 'Ready to move in',
			'whatsapp' => ready_property_whatsapp_url($name, $price, $url),
		];
	}
	return $projects;
}

// Filter options for ready to move in listing
function get_ready_filters(array $projects)
{
	$dev_counts = [];
	$area_counts = [];
	$types = [];

	foreach ($projects as $p) {
		$d = $p['developer'];
		if ($d !== '') {
			$dev_counts[$d] = ($dev_counts[$d] ?? 0) + 1;
		}
		$a = $p['area'];
		if ($a !== '') {
			$area_counts[$a] = ($area_counts[$a] ?? 0) + 1;
		}
		$t = $p['type'];
		if ($t !== '') {
			$types[$t] = ($types[$t] ?? 0) + 1;
		}
	}

	$all_devs = array_keys($dev_counts);
	natcasesort($all_devs);

	arsort($dev_counts);
	$quick_devs = [];
	foreach (array_slice($dev_counts, 0, 6, true) as $d => $count) {
		$quick_devs[] = ['name' => $d, 'count' => $count];
	}

	$all_areas = array_keys($area_counts);
	natcasesort($all_areas);

	return [
		'total' => count($projects),
		'types' => array_keys($types),
		'developers' => array_values($all_devs),
		'quick_developers' => $quick_devs,
		'areas' => array_values($all_areas),
		'prices' => [500000, 750000, 1000000, 2000000, 3000000, 4000000, 5000000, 6000000, 7000000, 8000000, 9000000, 10000000, 15000000, 20000000],
	];
}

// Single ready to move in project (/ready-to-move-in/<slug>)
function get_ready_project($slug)
{
	$slug = trim(str_replace('/', '', (string) $slug));
	if ($slug === '') {
		return [];
	}

	$active_filter = is_admin_preview() ? '' : " AND p.is_active = '1'";
	$project = db_row(
		"SELECT p.*, d.dev_heading, d.dev_slug, d.dev_innr_img,
					c.comm_heading, c.comm_location, c.comm_long_descp
			FROM tbl_proj p
			LEFT JOIN tbl_developer d ON d.dev_id = p.prj_dev_id
			LEFT JOIN tbl_community c ON c.comm_id = p.prj_comm_id
			WHERE TRIM(p.proj_slug) = ? AND p.prj_type_id = 2{$active_filter}
			ORDER BY (p.is_active = '1') DESC, p.prj_id DESC LIMIT 1",
		[$slug]
	);
	if (!$project) {
		return [];
	}
	if (($project['is_active'] ?? '1') !== '1') {
		property_send_nocache_headers(true);
	}

	$id = (int) $project['prj_id'];
	$name_on_card = trim((string) ($project['proj_name_on_card'] ?? ''));
	$proj_name = trim((string) ($project['proj_name'] ?? ''));
	$name = $name_on_card !== '' ? $name_on_card : $proj_name;
	$url = BASE_URL . 'ready-to-move-in/' . rawurlencode($slug);

	$dev_name = trim((string) ($project['dev_heading'] ?? ''));
	if ($dev_name === '')
		$dev_name = 'Dubai Real Estate';

	$comm = trim((string) ($project['comm_heading'] ?? ''));
	$loc = trim((string) ($project['proj_location'] ?? ''));
	$location = $loc !== '' ? $loc : ($comm !== '' ? $comm : 'Dubai');

	$price_num = (int) ($project['proj_price'] ?: ($project['proj_start_price'] ?? 0));
	$price_label = $price_num > 1000 ? 'AED ' . number_format($price_num) : 'Price on request';

	$type = ready_property_type($proj_name, $slug, $project['proj_inventory_type'] ?: ($project['property_type'] ?? ''));

	$bed_raw = trim((string) ($project['proj_bedroom'] ?? ''));
	$beds_display = str_ireplace('STD', 'Studio', $bed_raw);
	$beds_display = str_replace(',', ', ', $beds_display);
	$beds_display = preg_replace('/\s+/', ' ', $beds_display);
	if ($beds_display === '')
		$beds_display = 'Studio, 1 – 3 Bed';

	// Photos from tbl_proj_gallery
	$gal_rows = db_all(
		"SELECT gallery_img, gallery_img_alt 
			FROM tbl_proj_gallery 
			WHERE proj_id = ? AND is_active = '1' 
			ORDER BY proj_gallery_id ASC",
		[$id]
	);
	$photos = [];
	foreach ($gal_rows as $idx => $g) {
		$file = trim((string) $g['gallery_img']);
		if ($file !== '') {
			$photos[] = [
				'src' => dre_img(BASE_URL_IMG . 'project/gallery/' . rawurlencode($file), 1600),
				'title' => trim((string) ($g['gallery_img_alt'] ?: ($name . ' photo ' . ($idx + 1)))),
			];
		}
	}
	if (empty($photos)) {
		$thumb = trim(explode(',', (string) $project['prj_thumb_img'])[0] ?? '');
		if ($thumb !== '') {
			$photos[] = [
				'src' => BASE_URL_IMG . 'project/thumb/' . rawurlencode($thumb),
				'title' => $name,
			];
		}
	}

	$side_photos = [];
	if (count($photos) > 1) {
		$side_photos = array_slice($photos, 1, 2);
	}

	// Overview
	$overview_paras = text_paragraphs($project['proj_overview']);
	if (empty($overview_paras)) {
		$overview_paras = [$name . ' offers prime ready-to-move-in residences with modern finishes and immediate handover in ' . $location . '.'];
		$overview_html = '<p>' . e($overview_paras[0]) . '</p>';
	} else {
		// HTML version for display: keeps paragraphs, bold and alignment (e.g. "justify") from
		// the admin's editor — see 9.3.
		$overview_html = clean_admin_html($project['proj_overview']);
	}
	$overview_first_html = $overview_html;
	$overview_rest_html = '';
	if (preg_match('/^\s*(<p[^>]*>.*?<\/p>)(.*)$/is', $overview_html, $ov_m)) {
		$overview_first_html = $ov_m[1];
		$overview_rest_html = trim($ov_m[2]);
	}

	// Amenities from tbl_proj_featfac
	$amenities = [];
	$opt_ids = array_filter(array_map('intval', explode(',', (string) ($project['proj_fea_fac_opt'] ?? ''))));
	if (!empty($opt_ids)) {
		$in = implode(',', $opt_ids);
		$ff_rows = db_all("SELECT featfac_name, featfac_faicon FROM tbl_proj_featfac WHERE featfac_id IN ($in) AND is_active = '1'");
		foreach ($ff_rows as $ff) {
			$amenities[] = [
				'name' => trim((string) $ff['featfac_name']),
				'icon' => amenity_icon_svg($ff['featfac_faicon']),
			];
		}
	}
	if (empty($amenities)) {
		$amenities = [
			['name' => 'Gym', 'icon' => amenity_icon_svg('fa-dumbbell')],
			['name' => 'Swimming Pool', 'icon' => amenity_icon_svg('fa-person-swimming')],
			['name' => 'Kids Playground', 'icon' => amenity_icon_svg('fa-child-reaching')],
			['name' => 'Parks & Leisure Areas', 'icon' => amenity_icon_svg('fa-tree')],
			['name' => 'Dining Outlets', 'icon' => amenity_icon_svg('fa-utensils')],
			['name' => 'Retail Outlets', 'icon' => amenity_icon_svg('fa-store')],
		];
	}

	$brochure = trim((string) ($project['proj_brochure'] ?? ''));
	$floorplan = trim((string) ($project['proj_floorplan'] ?? ''));
	$payplan = trim((string) ($project['proj_payplan'] ?? ''));

	$map_url = trim((string) ($project['proj_map'] ?? ''));
	if (!preg_match('#^https://www\.google\.com/maps/embed\?#', $map_url)) {
		$map_url = '';
	}
	$location_available = $loc !== '' || $comm !== '' || $map_url !== '';

	// Similar ready to move in projects
	$sim_rows = db_all(
		"SELECT p.prj_id, p.proj_name, p.proj_name_on_card, p.proj_slug, p.prj_thumb_img,
					p.proj_price, p.proj_start_price, p.proj_bedroom, p.proj_location,
					d.dev_heading
			FROM tbl_proj p
			LEFT JOIN tbl_developer d ON d.dev_id = p.prj_dev_id
			WHERE p.prj_type_id = 2 AND p.prj_id <> ? AND p.is_active = '1'
			ORDER BY p.proj_markfeat = '1' DESC, p.prj_id DESC
			LIMIT 6",
		[$id]
	);
	$similar = [];
	foreach ($sim_rows as $s) {
		$s_name = trim((string) ($s['proj_name_on_card'] ?? '')) ?: trim((string) ($s['proj_name'] ?? ''));
		$s_slug = trim((string) ($s['proj_slug'] ?? ''));
		$s_thumb = trim(explode(',', (string) $s['prj_thumb_img'])[0] ?? '');
		$s_img = $s_thumb !== '' ? dre_img(BASE_URL_IMG . 'project/thumb/' . rawurlencode($s_thumb)) : (BASE_URL . 'admin_nsrdwsc/assets/media/logos/logo-light.png');
		$s_price_num = (int) ($s['proj_price'] ?: ($s['proj_start_price'] ?? 0));
		$s_price_html = $s_price_num > 1000 ? '<b>AED ' . number_format($s_price_num) . '</b>' : '<b><em>Price on request</em></b>';
		$s_bed_raw = trim((string) ($s['proj_bedroom'] ?? ''));
		$s_bed = str_ireplace('STD', 'Studio', $s_bed_raw);
		$s_bed = str_replace(',', ', ', $s_bed);

		$similar[] = [
			'name' => $s_name,
			'slug' => $s_slug,
			'url' => BASE_URL . 'ready-to-move-in/' . rawurlencode($s_slug),
			'image' => $s_img,
			'location' => trim((string) $s['proj_location']),
			'developer' => trim((string) ($s['dev_heading'] ?? '')),
			'beds' => $s_bed ?: 'Residences',
			'price_html' => $s_price_html,
		];
	}

	$words = explode(' ', $name);
	$title_html = e($name);
	if (count($words) > 1) {
		$last = array_pop($words);
		$title_html = e(implode(' ', $words)) . ' <em class="gold-text">' . e($last) . '</em>';
	}

	return [
		'id' => $id,
		'name' => $name,
		'title_html' => $title_html,
		'slug' => $slug,
		'url' => $url,
		'developer' => $dev_name,
		'developer_slug' => $project['dev_slug'] ?? '',
		'location' => $location,
		'location_available' => $location_available,
		'type' => $type,
		'price' => $price_num,
		'price_label' => $price_label,
		'beds' => $beds_display,
		'handover' => 'Ready · Immediate handover',
		'photos' => $photos,
		'side_photos' => $side_photos,
		'overview' => $overview_paras,
		'overview_first_html' => $overview_first_html,
		'overview_rest_html' => $overview_rest_html,
		'amenities' => $amenities,
		'faqs' => get_project_faqs($id),
		'brochure' => $brochure,
		'floorplan' => $floorplan,
		'payplan' => $payplan,
		'brochure_url' => project_media_url('pdf', $brochure),
		'floorplan_url' => project_media_url('pdf', $floorplan),
		'payplan_url' => project_media_url('pdf', $payplan),
		'map_url' => $map_url,
		'similar' => $similar,
		'whatsapp' => ready_property_whatsapp_url($name, $price_num, $url),
		'meta' => [
			'meta_title' => trim((string) ($project['meta_title'] ?? '')) ?: ($name . ' | Ready to Move In | DRE Homes'),
			'meta_description' => trim((string) ($project['meta_description'] ?? '')) ?: (mb_substr($overview_paras[0] ?? '', 0, 160)),
			'meta_keyword' => trim((string) ($project['meta_keyword'] ?? '')) ?: ($name . ', Ready to move in Dubai, ' . $location),
			'meta_og_img' => !empty($photos[0]['src']) ? $photos[0]['src'] : '',
		],
	];
}

/* =====================================================================
New UI: Our Media (our-media.php) — Admin > Media (manage-media.php)
===================================================================== */

// Admin > Media > Media Content: banner image, "Media Buzz", "Our Visual Stories", subtitle
function get_media_content()
{
	return db_row("SELECT * FROM tbl_media_content WHERE is_active = '1' LIMIT 1") ?: [];
}

// Photo categories of the media wall: key => label (order of the filter buttons)
function media_categories()
{
	return [
		'awards' => 'Awards',
		'press' => 'Leadership & press',
		'culture' => 'Celebrations',
		'gifts' => 'Thank-yous & gifts',
		'partners' => 'Developer partners',
		'inside' => 'Inside DRE',
	];
}

// Caption of a photo from its alt text (the admin's "Alt tag"); the file name when the alt is empty.
// "the-Black-ONYX-Award-2024" -> "The Black ONYX Award 2024", "Qurat Ul Ain - Binghatti London" -> "Qurat Ul Ain Binghatti London",
// "DRE AT PALM JEBEL ALI BY NAKHEEL" -> "DRE at Palm Jebel Ali by Nakheel"
function media_caption($alt, $file = '')
{
	$text = trim(html_entity_decode((string) $alt, ENT_QUOTES, 'UTF-8'));
	if ($text === '') {
		// "media_img_7747_GulfLand-1.jpg" -> "GulfLand"
		$text = preg_replace('/^media_img_\d+_/i', '', (string) $file);
		$text = preg_replace('/(\.(jpe?g|png|webp|gif))+$/i', '', $text);
		$text = preg_replace('/[-_ ]?\d+$/', '', $text);
	}
	if (!preg_match('/\s/', $text)) {
		$text = str_replace(['-', '_'], ' ', $text); // slug-like alt text
	}
	$text = preg_replace('/\s+-\s+/', ' ', $text);
	$text = preg_replace('/\b(img|image)\b/i', '', $text);
	$text = trim(preg_replace('/\s+/', ' ', $text));
	// ALL CAPS -> Title Case, keeping short codes (DRE, UAE, Q4, BNW …) in capitals
	if ($text !== '' && mb_strtoupper($text) === $text && preg_match('/[A-Z]{4,}/', $text)) {
		$keep = ['DRE', 'UAE', 'DLD', 'BNW', 'CSR', 'BBQ', 'II', 'III'];
		$small = ['at', 'by', 'of', 'the', 'and', 'in', 'on', 'to', 'for', 'with', 'x'];
		$words = explode(' ', mb_strtolower($text));
		foreach ($words as $i => $word) {
			$bare = trim($word, '()');
			if (in_array(mb_strtoupper($bare), $keep, true) || preg_match('/^q\d$/', $bare)) {
				$words[$i] = str_replace($bare, mb_strtoupper($bare), $word);
			} elseif ($i === 0 || !in_array($bare, $small, true)) {
				$words[$i] = str_replace($bare, mb_convert_case($bare, MB_CASE_TITLE), $word);
			}
		}
		$text = implode(' ', $words);
	}
	return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
}

// Category of a photo from its caption (first matching rule wins; "inside" when nothing matches)
function media_category($caption)
{
	$rules = [
		'culture' => 'celebrat|hawai|women|christmas|anniversar|years of|iftar|iftaar|ramadan|ramdan|birthday|fun ?day|summer fun|party|\bmatch\b|bbq|beekeeper|diwali|\bcsr\b|footprint|new year|cricket league|unity',
		'gifts' => 'goodies|\bgifts?\b|thank',
		'awards' => 'award|achievement|agency of the year|top (real estate )?broker|best broker|dubai top broker|trusted|recogni[sz]|certificate|winner|great place|true broker|top 50|top agent',
		'press' => 'qurat|mudasir|podcast|article|magazine|passion|times|news|al burai|maktoum|newsletter|golden visa',
		'partners' => '\bx\b|developer|propert(y|ies)|visit|partnership|meet|deal with|gateway|show|invitation|nakheel|emaar|bnw|sobha|damac|aldar|danube|imtiaz|binghatti|ellington|samana|elysian|evolution|bayut|bayz|eagle hills|sharafi|gulf ?land|al noor|avenew|amis|luxe|mildan|\bdld\b|serbia|shahrukh|palm jebel',
	];
	foreach ($rules as $category => $pattern) {
		if (preg_match('/' . $pattern . '/i', (string) $caption)) {
			return $category;
		}
	}
	return 'inside';
}

// Admin > Media > Manage Media: every published photo, newest first, ready for the wall.
// Photos whose file is missing from the upload folder are left out. "k" = position on the wall (the page's JS uses it).
function get_media_photos()
{
	$folder = dirname(__DIR__) . '/admin_nsrdwsc/assets/media/media-image/';
	$photos = [];
	foreach (db_all("SELECT media_id, media_img, media_img_alt_tag FROM tbl_media WHERE is_active = '1' ORDER BY media_id DESC") as $row) {
		$file = trim((string) $row['media_img']);
		if ($file === '' || !is_file($folder . $file)) {
			continue;
		}
		$caption = media_caption($row['media_img_alt_tag'], $file);
		$photos[] = [
			'id' => (int) $row['media_id'],
			'k' => count($photos),
			'src' => BASE_URL_IMG . 'media-image/' . rawurlencode($file),
			'caption' => $caption,
			'category' => media_category($caption),
		];
	}
	return $photos;
}

// Highlight stories: runs of $min_photos or more photos in a row with the same caption (one event uploaded together).
// The first photo of the run is the cover.
function get_media_stories(array $photos, $min_photos = 7)
{
	$stories = [];
	$custom_titles = [];
	foreach (db_all("SELECT story_anchor_id, story_title FROM tbl_media_story_titles") as $row) {
		$custom_titles[(int) $row['story_anchor_id']] = trim((string) $row['story_title']);
	}
	$count = count($photos);
	for ($i = 0; $i < $count; $i = $end + 1) {
		$end = $i;
		while ($end + 1 < $count && $photos[$end + 1]['caption'] === $photos[$i]['caption']) {
			$end++;
		}
		if ($end - $i + 1 >= $min_photos) {
			$story_id = (int) ($photos[$end]['id'] ?? 0); // Oldest photo is a stable anchor when new photos are added.
			$default_title = $photos[$i]['caption'];
			$stories[] = [
				'id' => $story_id,
				'title' => !empty($custom_titles[$story_id]) ? $custom_titles[$story_id] : $default_title,
				'custom_title' => $custom_titles[$story_id] ?? '',
				'default_title' => $default_title,
				'cover' => $photos[$i]['src'],
				'count' => $end - $i + 1,
				'keys' => range($photos[$i]['k'], $photos[$end]['k']),
			];
		}
	}
	return $stories;
}

// Number of photos per category (all categories present, 0 when empty)
function get_media_category_counts(array $photos)
{
	$counts = array_fill_keys(array_keys(media_categories()), 0);
	foreach ($photos as $photo) {
		$counts[$photo['category']]++;
	}
	return $counts;
}

/* =====================================================================
New UI: Company News (company-news.php) — Admin > Company News (manage-company-news.php)
===================================================================== */

// Admin > Company news > Edit Company News Content: banner image, page heading, inner heading
function get_company_news_content()
{
	$content = db_row("SELECT * FROM tbl_company_news_content WHERE is_active = '1' LIMIT 1") ?: [];
	$img = trim((string) ($content['company_news_cont_img'] ?? ''));
	$folder = dirname(__DIR__) . '/admin_nsrdwsc/assets/media/company-news/';
	if ($img !== '' && is_file($folder . $img)) {
		$content['banner_url'] = BASE_URL_IMG . 'company-news/' . rawurlencode($img);
	} else {
		$content['banner_url'] = BASE_URL . 'images/company-news-banner.jpg';
	}
	return $content;
}

// Categories of company news: key => label
function company_news_categories()
{
	return [
		'milestones' => 'Milestones',
		'leaders' => 'Leadership',
		'awards' => 'Awards',
		'partners' => 'Partnerships',
		'culture' => 'Life at DRE',
		'news' => 'Market insights',
	];
}

// Category of a news item from its heading and short description
function company_news_category($heading, $short_descp = '')
{
	$h = trim(preg_replace('/\s+/u', ' ', (string) $heading));
	$text = $h . ' ' . trim(preg_replace('/\s+/u', ' ', (string) $short_descp));

	// 1. Life at DRE / Culture / Celebrations / Charity
	if (preg_match('/\b(national day|diwali|ramadan|iftar|iftaar|al noor|culture|charity|celebration|cricket)\b/i', $h) && !preg_match('/broker awards/i', $h)) {
		return 'culture';
	}

	// 2. Awards with explicit "award" takes precedence over milestone
	if (preg_match('/(partner excellence award|broker awards|annual awards)/i', $h)) {
		return 'awards';
	}

	// 3. Milestones
	if (preg_match('/(headquarters|18-year legacy|xclusive by design|legacy of trust|new headquarters|introducing the new dre|milestone|a new chapter|unveils marea)/i', $h) && !preg_match('/exclusive sales partner/i', $h)) {
		return 'milestones';
	}

	// 4. Partnerships
	if (preg_match('/(strategic partnership|exclusive sales partner|seal(ed)? the deal|beekeepers|brokers program 2024|fin forbes|partners with|signs deal|mou with|in collaboration with)/i', $h)) {
		return 'partners';
	}

	// 5. Leadership & Founders
	if (preg_match('/(qurat|mudasir|founders?|visionary leadership|entrepreneur middle east|ahlan dubai|female industry pioneer|inspiring journey|journey of strength|woman leader|most influential|insights from dre)/i', $h)) {
		if (!preg_match('/signature award 2026/i', $h)) {
			return 'leaders';
		}
	}

	// 6. Awards & Recognition
	if (preg_match('/(award|recogni[sz]|honour|honor|trophy|winner|win\b|top[- ]performing|ranking|trubroker|best workplaces|top broker|top agent|top performance|great place to work|top companies to work|gold ranking|champion|top 50|veterans|appreciated|most creative campaign|envoy|elite performer|benchmarking success|most trusted brokerage|video contest)/i', $h)) {
		return 'awards';
	}

	// 7. Leadership fallback
	if (preg_match('/(leader|leadership|ceo|clo|interview|podcast)/i', $h)) {
		return 'leaders';
	}

	// 8. Partnerships fallback
	if (preg_match('/(partnership|partner|sponsor|collaboration)/i', $h)) {
		return 'partners';
	}

	return 'news';
}

// Plain excerpt from text
function company_news_excerpt($text, $words = 28)
{
	$plain = plain_text($text);
	$parts = preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY);
	if (count($parts) <= $words) {
		return $plain;
	}
	return rtrim(implode(' ', array_slice($parts, 0, $words)), ' ,;:.') . '…';
}

// Admin > Company news > Manage Company News: all active news, newest first
function get_company_news_items()
{
	$folder = dirname(__DIR__) . '/admin_nsrdwsc/assets/media/company-news/';
	$categories = company_news_categories();
	$items = [];
	$rows = db_all("SELECT * FROM tbl_news WHERE is_active = '1' ORDER BY news_posted_on DESC, news_id DESC");
	foreach ($rows as $row) {
		$heading = trim((string) $row['news_heading']);
		$slug = trim((string) $row['news_slug']);
		$short = plain_text($row['news_short_descp']);
		$excerpt = $short !== '' ? $short : company_news_excerpt($row['news_long_descp'], 28);
		$cat = company_news_category($heading, $short);
		$posted_time = strtotime((string) $row['news_posted_on']) ?: time();

		$thumb_file = trim((string) $row['news_thumb_img']);
		$thumb_url = ($thumb_file !== '' && is_file($folder . 'thumb/' . $thumb_file))
			? BASE_URL_IMG . 'company-news/thumb/' . rawurlencode($thumb_file)
			: BASE_URL . 'images/company-news-placeholder.jpg';

		$inner_file = trim((string) $row['news_inner_img']);
		$inner_url = ($inner_file !== '' && is_file($folder . 'inner/' . $inner_file))
			? BASE_URL_IMG . 'company-news/inner/' . rawurlencode($inner_file)
			: $thumb_url;

		$items[] = [
			'id' => (int) $row['news_id'],
			'heading' => $heading,
			'slug' => $slug,
			'url' => BASE_URL . 'company-news/' . rawurlencode($slug),
			'thumb' => $thumb_url,
			'thumb_alt' => trim((string) $row['news_thumb_img_alt']) ?: $heading,
			'inner' => $inner_url,
			'inner_alt' => trim((string) $row['news_inner_img_alt']) ?: $heading,
			'short_descp' => $short,
			'excerpt' => $excerpt,
			'long_descp' => (string) $row['news_long_descp'],
			'posted_on' => (string) $row['news_posted_on'],
			'date_formatted' => date('M d, Y', $posted_time),
			'year' => (int) date('Y', $posted_time),
			'category' => $cat,
			'category_label' => $categories[$cat] ?? 'News',
			'is_spotlight' => $row['news_markspot'] === '1',
			'meta_title' => (string) ($row['meta_title'] ?? ''),
			'meta_keyword' => (string) ($row['meta_keyword'] ?? ''),
			'meta_description' => (string) ($row['meta_description'] ?? ''),
			'meta_tags' => (string) ($row['meta_tags'] ?? ''),
		];
	}
	return $items;
}

// Spotlight stories: 1 main featured + up to 3 side stories
function get_company_news_spotlight(array $news_items)
{
	if (!$news_items) {
		return ['main' => null, 'side' => []];
	}
	$spotlights = array_values(array_filter($news_items, fn($n) => $n['is_spotlight']));
	$main = $spotlights[0] ?? $news_items[0];
	$main_id = $main['id'];

	// Side items: remaining spotlights first, then newest news items
	$side = [];
	foreach ($spotlights as $s) {
		if ($s['id'] !== $main_id && count($side) < 3) {
			$side[] = $s;
		}
	}
	if (count($side) < 3) {
		foreach ($news_items as $n) {
			if ($n['id'] !== $main_id && !in_array($n['id'], array_column($side, 'id'), true) && count($side) < 3) {
				$side[] = $n;
			}
		}
	}

	return [
		'main' => $main,
		'side' => $side,
	];
}

// Category counts for all categories
function get_company_news_category_counts(array $news_items)
{
	$counts = array_fill_keys(array_keys(company_news_categories()), 0);
	foreach ($news_items as $n) {
		if (isset($counts[$n['category']])) {
			$counts[$n['category']]++;
		}
	}
	return $counts;
}

// News items grouped by year (newest year first)
function get_company_news_year_groups(array $news_items)
{
	$groups = [];
	foreach ($news_items as $n) {
		$groups[$n['year']][] = $n;
	}
	krsort($groups);
	return $groups;
}

// Stats for hero counter block
function get_company_news_stats(array $news_items, array $category_counts, array $year_groups)
{
	$years = array_keys($year_groups);
	return [
		'total' => count($news_items),
		'awards' => $category_counts['awards'] ?? 0,
		'since_year' => $years ? min($years) : 2018,
		'latest_date' => $news_items[0]['date_formatted'] ?? date('M d, Y'),
	];
}

// Single news item by slug (or empty if not found)
function get_single_company_news($slug)
{
	$slug = trim((string) $slug);
	if ($slug === '') {
		return null;
	}
	$folder = dirname(__DIR__) . '/admin_nsrdwsc/assets/media/company-news/';
	$row = db_row("SELECT * FROM tbl_news WHERE news_slug = ? AND is_active = '1' LIMIT 1", [$slug]);
	if (!$row) {
		return null;
	}

	$categories = company_news_categories();
	$heading = trim((string) $row['news_heading']);
	$short = plain_text($row['news_short_descp']);
	$cat = company_news_category($heading, $short);
	$posted_time = strtotime((string) $row['news_posted_on']) ?: time();

	$thumb_file = trim((string) $row['news_thumb_img']);
	$thumb_url = ($thumb_file !== '' && is_file($folder . 'thumb/' . $thumb_file))
		? BASE_URL_IMG . 'company-news/thumb/' . rawurlencode($thumb_file)
		: BASE_URL . 'images/company-news-placeholder.jpg';

	$inner_file = trim((string) $row['news_inner_img']);
	$inner_url = ($inner_file !== '' && is_file($folder . 'inner/' . $inner_file))
		? BASE_URL_IMG . 'company-news/inner/' . rawurlencode($inner_file)
		: $thumb_url;

	// Reading time estimate (approx 200 words per min)
	$word_count = str_word_count(strip_tags((string) $row['news_long_descp']));
	$read_mins = max(1, (int) round($word_count / 200));

	// Related stories (3 latest items excluding this one)
	$related = [];
	$rel_rows = db_all("SELECT * FROM tbl_news WHERE is_active = '1' AND news_id <> ? ORDER BY news_posted_on DESC LIMIT 3", [(int) $row['news_id']]);
	foreach ($rel_rows as $rel) {
		$r_thumb = trim((string) $rel['news_thumb_img']);
		$r_thumb_url = ($r_thumb !== '' && is_file($folder . 'thumb/' . $r_thumb))
			? BASE_URL_IMG . 'company-news/thumb/' . rawurlencode($r_thumb)
			: BASE_URL . 'images/company-news-placeholder.jpg';
		$r_cat = company_news_category($rel['news_heading'], $rel['news_short_descp']);
		$related[] = [
			'heading' => trim((string) $rel['news_heading']),
			'url' => BASE_URL . 'company-news/' . rawurlencode(trim((string) $rel['news_slug'])),
			'thumb' => $r_thumb_url,
			'thumb_alt' => trim((string) $rel['news_thumb_img_alt']) ?: trim((string) $rel['news_heading']),
			'date_formatted' => date('M d, Y', strtotime((string) $rel['news_posted_on']) ?: time()),
			'category_label' => $categories[$r_cat] ?? 'News',
		];
	}

	return [
		'id' => (int) $row['news_id'],
		'heading' => $heading,
		'slug' => $slug,
		'url' => BASE_URL . 'company-news/' . rawurlencode($slug),
		'thumb' => $thumb_url,
		'thumb_alt' => trim((string) $row['news_thumb_img_alt']) ?: $heading,
		'inner' => $inner_url,
		'inner_alt' => trim((string) $row['news_inner_img_alt']) ?: $heading,
		'short_descp' => $short,
		'long_descp' => (string) $row['news_long_descp'],
		'posted_on' => (string) $row['news_posted_on'],
		'date_formatted' => date('M d, Y', $posted_time),
		'read_mins' => $read_mins,
		'year' => (int) date('Y', $posted_time),
		'category' => $cat,
		'category_label' => $categories[$cat] ?? 'News',
		'meta_title' => trim((string) ($row['meta_title'] ?? '')) ?: $heading . ' | DRE Homes',
		'meta_keyword' => (string) ($row['meta_keyword'] ?? ''),
		'meta_description' => trim((string) ($row['meta_description'] ?? '')) ?: ($short ?: company_news_excerpt($row['news_long_descp'], 28)),
		'meta_tags' => (string) ($row['meta_tags'] ?? ''),
		'related' => $related,
	];
}

// -----------------------------------------------------------------------------
// The DRE Podcast: episodes, YouTube parsing, behind-the-scenes gallery
// Managed in Admin > Manage Podcast (tbl_podcast)
// -----------------------------------------------------------------------------

// Extracts YouTube video ID (11 chars) and optional start time in seconds from various URL formats
function podcast_youtube_info($url)
{
	$url = trim((string) $url);
	$id = '';
	$start = 0;

	if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~i', $url, $m)) {
		$id = $m[1];
	} elseif (preg_match('~^[A-Za-z0-9_-]{11}$~', $url)) {
		$id = $url;
	}

	if (preg_match('~[?&#](?:t|start)=([0-9hms]+)~i', $url, $tm)) {
		$raw = strtolower($tm[1]);
		if (ctype_digit($raw)) {
			$start = (int) $raw;
		} else {
			$s = 0;
			if (preg_match('~(\d+)h~', $raw, $h))
				$s += (int) $h[1] * 3600;
			if (preg_match('~(\d+)m~', $raw, $m2))
				$s += (int) $m2[1] * 60;
			if (preg_match('~(\d+)s~', $raw, $s2))
				$s += (int) $s2[1];
			$start = $s;
		}
	}

	return [
		'id' => $id,
		'start' => $start,
	];
}

// All active podcast episodes for the website, with main episode first, then sorted by position
function get_podcast_episodes()
{
	$rows = db_all(
		"SELECT * FROM tbl_podcast
			WHERE is_active = '1'
			ORDER BY CASE WHEN is_main = 1 THEN 0 ELSE 1 END, order_no ASC, podcast_id DESC"
	);

	$episodes = [];
	foreach ($rows as $i => $row) {
		$id = (int) $row['podcast_id'];
		$title = trim((string) $row['podcast_title']);
		$descp = trim(preg_replace('/\s+/', ' ', strip_tags((string) $row['podcast_descp'])));
		$yt_url = trim((string) $row['youtube_link']);
		$yt = podcast_youtube_info($yt_url);
		$thumb = trim((string) $row['podcast_thumb']);

		// Resolve thumbnail URL with fallback to YouTube maxres/hq thumbnail
		if ($thumb !== '' && is_file(__DIR__ . '/../admin_nsrdwsc/assets/media/podcast/thumb/' . $thumb)) {
			$thumb_url = BASE_URL_IMG . 'podcast/thumb/' . rawurlencode($thumb);
		} elseif ($yt['id'] !== '') {
			$thumb_url = 'https://img.youtube.com/vi/' . rawurlencode($yt['id']) . '/maxresdefault.jpg';
		} else {
			$thumb_url = BASE_URL . 'images/podcast-placeholder.jpg';
		}

		$order_no = (int) $row['order_no'];
		$is_main = (int) $row['is_main'] === 1;

		$time = strtotime((string) $row['updated_on']);
		if (!$time || $time <= 0) {
			$time = strtotime((string) $row['tstp']) ?: time();
		}
		$date_formatted = date('M d, Y', $time);

		// Tag: EP #1, EP #2, or Episode
		$tag = $order_no > 0 ? ('EP #' . $order_no) : 'Episode';

		$episodes[] = [
			'id' => $id,
			'title' => $title,
			'descp' => $descp,
			'sub' => $descp,
			'thumb' => $thumb_url,
			'youtube_link' => $yt_url ?: ($yt['id'] !== '' ? 'https://www.youtube.com/watch?v=' . $yt['id'] : ''),
			'yt_id' => $yt['id'],
			'yt_start' => $yt['start'],
			'order_no' => $order_no,
			'is_main' => $is_main,
			'tag' => $tag,
			'date' => $date_formatted,
			'index' => $i,
		];
	}

	return $episodes;
}

// Main episode: either the first episode in sorted order, or null
function get_podcast_main_episode(array $episodes)
{
	return $episodes[0] ?? null;
}

// Behind the scenes / on set photos for the Podcast page
function get_podcast_behind_scenes_photos()
{
	$rows = db_all(
		"SELECT media_id, media_img, media_img_alt_tag
			FROM tbl_media
			WHERE is_active = '1' AND (media_img_alt_tag LIKE '%podcast%' OR media_img LIKE '%podcast%')
			ORDER BY media_id ASC"
	);

	$photos = [];
	$n = 1;
	foreach ($rows as $row) {
		$img = trim((string) $row['media_img']);
		if ($img === '')
			continue;
		$alt = trim((string) $row['media_img_alt_tag']) ?: ('Behind the mic — photo ' . $n);
		$photos[] = [
			'id' => (int) $row['media_id'],
			'src' => BASE_URL_IMG . 'media-image/' . rawurlencode($img),
			'alt' => $alt,
			'title' => 'Behind the mic — photo ' . $n,
		];
		$n++;
	}

	return $photos;
}

// -----------------------------------------------------------------------------
// Client Testimonials: banner content, published reviews, advisors, topic counts
// Managed in Admin > Manage Testimonial (tbl_testimonial) and
// Admin > Edit Testimonial Content (tbl_testimonial_content)
// -----------------------------------------------------------------------------

// Admin > Testimonial > Edit Testimonial Content (banner image, heading)
function get_testimonial_content()
{
	$row = db_row("SELECT * FROM tbl_testimonial_content WHERE is_active = '1' ORDER BY test_cont_id DESC LIMIT 1");
	if (!$row) {
		return [
			'heading' => 'Voices of Trust',
			'heading_html' => 'Voices of <em class="gold-text">trust</em>',
			'banner' => '',
			'img' => '',
		];
	}

	$heading = trim((string) $row['test_heading']) ?: 'Voices of Trust';
	$heading_words = preg_split('/\s+/u', $heading);
	$heading_last = array_pop($heading_words);
	$heading_html = e(implode(' ', $heading_words)) . ' <em class="gold-text">' . e(mb_strtolower($heading_last)) . '</em>';

	$img = trim((string) $row['test_img']);
	$banner_url = $img !== '' ? BASE_URL_IMG . 'testimonial/' . rawurlencode($img) : '';

	return [
		'heading' => $heading,
		'heading_html' => $heading_html,
		'banner' => $banner_url,
		'img' => $img,
	];
}

// All published testimonials, praised advisors matching tbl_team, topic counts, year counts, and stats
function get_testimonials_data()
{
	$testimonial_rows = db_all("SELECT * FROM tbl_testimonial WHERE is_active = '1' ORDER BY test_posted_on DESC, test_id DESC");
	$team_rows = db_all("SELECT * FROM tbl_team WHERE is_active = '1' ORDER BY order_no IS NULL, order_no ASC, team_id ASC");

	// Admin text -> plain text
	$plain = fn($html) => trim(preg_replace('/\s+/u', ' ', str_replace("\xC2\xA0", ' ', html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], ' ', (string) $html)), ENT_QUOTES, 'UTF-8'))));

	// Topics a review is about
	$review_topics = [
		'buy' => ['Buying', '\b(buy|buying|bought|buyer|purchas\w*|invest\w*|off[- ]plan|handover|mortgage)\b'],
		'rent' => ['Renting', '\b(rent\w*|tenan\w*|lease\w*|leasing|landlord|maintenance|moved in|move[- ]in)\b'],
		'sell' => ['Selling', '\b(sell\w*|sold|resold|resale|resell\w*)\b'],
	];

	// Team advisors that reviews can mention
	$advisors = [];
	$first_names = [];
	foreach ($team_rows as $t) {
		$first_names[] = mb_strtolower(strtok(trim((string) $t['team_name']), ' '));
	}
	$first_name_count = array_count_values($first_names);

	foreach ($team_rows as $t) {
		$slug = trim((string) $t['team_slug']);
		if ($slug === '')
			continue;
		$name = trim(preg_replace('/\s+/', ' ', (string) $t['team_name']));
		$first = strtok($name, ' ');
		$patterns = ['/\b' . preg_quote($name, '/') . '\b/iu'];
		if (($first_name_count[mb_strtolower($first)] ?? 0) === 1 && mb_strlen($first) > 2) {
			$patterns[] = '/\b' . preg_quote($first, '/') . '\b/iu';
		}
		$advisors[$slug] = [
			'slug' => $slug,
			'name' => $name,
			'first' => $first,
			'role' => trim((string) $t['team_desg']),
			'img' => BASE_URL_IMG . 'team/' . rawurlencode(trim((string) $t['team_img'])),
			'patterns' => $patterns,
			'reviews' => 0,
		];
	}

	$find_advisors = function ($text) use (&$advisors) {
		$found = [];
		foreach ($advisors as $slug => $adv) {
			foreach ($adv['patterns'] as $pattern) {
				if (preg_match($pattern, $text, $m, PREG_OFFSET_CAPTURE)) {
					$found[$slug] = $m[0][1];
					break;
				}
			}
		}
		asort($found);
		return array_keys($found);
	};

	$initials = function ($name) {
		$words = preg_split('/\s+/u', trim(preg_replace('/^(mr|mrs|ms|miss|dr)\.?\s+/i', '', trim((string) $name))), -1, PREG_SPLIT_NO_EMPTY);
		if (!$words)
			return '';
		$letters = mb_substr($words[0], 0, 1) . (count($words) > 1 ? mb_substr(end($words), 0, 1) : '');
		return mb_strtoupper($letters);
	};

	$reviews = [];
	$topic_counts = ['all' => count($testimonial_rows), 'buy' => 0, 'rent' => 0, 'sell' => 0, 'ag' => 0];
	$year_counts = [];

	foreach ($testimonial_rows as $row) {
		$text = $plain($row['test_descp']);
		$topics = [];
		foreach ($review_topics as $key => [$label, $pattern]) {
			if (preg_match('/' . $pattern . '/i', $text)) {
				$topics[$key] = $label;
			}
		}
		$mentioned = $find_advisors($text);
		foreach ($mentioned as $slug) {
			$advisors[$slug]['reviews']++;
		}
		$time = strtotime((string) $row['test_posted_on']);
		$year = $time ? (int) date('Y', $time) : 0;
		$date_str = $time ? date('M d, Y', $time) : '';

		foreach (array_keys($topics) as $key) {
			$topic_counts[$key]++;
		}
		if ($mentioned) {
			$topic_counts['ag']++;
		}
		if ($year) {
			$year_counts[$year] = ($year_counts[$year] ?? 0) + 1;
		}

		$rating = (float) $row['test_rating'];
		if ($rating <= 0 || $rating > 5) {
			$rating = 5.0;
		}

		$reviews[] = [
			'id' => (int) $row['test_id'],
			'name' => trim((string) $row['test_client_name']),
			'initials' => $initials($row['test_client_name']),
			'text' => $text,
			'date' => $date_str,
			'year' => $year,
			'topics' => $topics,
			'advisors' => $mentioned,
			'rating' => $rating,
		];
	}

	krsort($year_counts);

	$praised = array_filter($advisors, fn($a) => $a['reviews'] > 0);
	uasort($praised, fn($a, $b) => $b['reviews'] <=> $a['reviews']);
	$top_advisors = array_slice($praised, 0, 8, true);

	$ratings = array_filter(array_column($reviews, 'rating'));
	$average_rating = $ratings ? round(array_sum($ratings) / count($ratings), 1) : 5;

	$review_stats = [
		'total' => count($reviews),
		'advisors' => count($praised),
		'since' => $year_counts ? min(array_keys($year_counts)) : date('Y'),
		'latest' => $reviews[0]['date'] ?? '',
		'rating' => $average_rating == (int) $average_rating ? (int) $average_rating : $average_rating,
	];

	return [
		'reviews' => $reviews,
		'latest_reviews' => array_slice($reviews, 0, 3),
		'advisors' => $advisors,
		'top_advisors' => $top_advisors,
		'topic_counts' => $topic_counts,
		'year_counts' => $year_counts,
		'stats' => $review_stats,
	];
}

// Guides: fetches a guide row by ID or slug from tbl_guide
function get_guide($id_or_slug)
{
	if (is_numeric($id_or_slug)) {
		return db_row("SELECT * FROM tbl_guide WHERE guide_id = ? AND is_active = '1' LIMIT 1", [(int) $id_or_slug]) ?: [];
	}
	return db_row("SELECT * FROM tbl_guide WHERE guide_slug = ? AND is_active = '1' LIMIT 1", [trim((string) $id_or_slug)]) ?: [];
}

// Guides: fetches all active steps for a guide from tbl_guide_img
function get_guide_steps($guide_id)
{
	$guide_id = (int) $guide_id;
	if ($guide_id <= 0) {
		return [];
	}
	return db_all("SELECT * FROM tbl_guide_img WHERE guide_id = ? AND is_active = '1' ORDER BY guide_img_id ASC", [$guide_id]) ?: [];
}

// Guides: formats guide heading / titles nicely
function guide_format_title($title)
{
	$t = trim((string) $title);
	if ($t === '') {
		return '';
	}
	$letters_only = preg_replace('/[^a-zA-Z]/', '', $t);
	if ($letters_only !== '' && ctype_upper($letters_only)) {
		return ucwords(strtolower($t));
	}
	return $t;
}

// Guides: formats step descriptions (supports multiple paragraphs or list items into numbered lists, or keeps existing lists/markup)
function render_guide_step_description($html)
{
	$trimmed = trim((string) $html);
	if ($trimmed === '') {
		return '';
	}
	if (stripos($trimmed, 'gd-sub') !== false) {
		return $trimmed;
	}
	if (preg_match_all('/<li\b[^>]*>(.*?)<\/li>/is', $trimmed, $li_matches)) {
		if (count($li_matches[1]) > 1) {
			$out = '<ol class="gd-sub">' . "\n";
			foreach ($li_matches[1] as $i => $li) {
				$li_clean = trim(strip_tags($li, '<p><a><b><strong><em><i><br>'));
				if (stripos($li_clean, '<p>') !== 0) {
					$li_clean = '<p>' . $li_clean . '</p>';
				}
				$out .= '  <li><span>' . ($i + 1) . '</span>' . $li_clean . '</li>' . "\n";
			}
			$out .= '</ol>';
			return $out;
		}
	}
	if (preg_match_all('/<p\b[^>]*>(.*?)<\/p>/is', $trimmed, $matches)) {
		if (count($matches[1]) > 1) {
			$out = '<ol class="gd-sub">' . "\n";
			foreach ($matches[1] as $i => $p) {
				$out .= '  <li><span>' . ($i + 1) . '</span><p>' . trim($p) . '</p></li>' . "\n";
			}
			$out .= '</ol>';
			return $out;
		} elseif (count($matches[1]) === 1) {
			return '<p>' . trim($matches[1][0]) . '</p>';
		}
	}
	if (stripos($trimmed, '<ol') !== false || stripos($trimmed, '<ul') !== false) {
		return $trimmed;
	}
	return '<p>' . $trimmed . '</p>';
}

// Communities directory: fetches content, featured collections, popular and all active communities
function get_communities_page_data()
{
	global $conn;

	// 1. Page content from tbl_community_content
	$content = db_row("SELECT * FROM tbl_community_content WHERE is_active = '1' ORDER BY comm_cont_id ASC LIMIT 1") ?: [];

	// 2. Featured collections from tbl_community where comm_featured = '1'
	$featured_raw = db_all(
		"SELECT comm_id, comm_heading, comm_thumb_img, comm_long_descp, comm_slug 
			FROM tbl_community 
			WHERE is_active = '1' AND comm_featured = '1' 
			ORDER BY comm_id ASC"
	);
	$featured = [];
	foreach ($featured_raw as $f) {
		$img = trim((string) $f['comm_thumb_img']);
		$desc = trim(strip_tags((string) $f['comm_long_descp']));
		// Featured cards are sometimes an editorial "collection" (e.g. "Waterside Living") rather
		// than one real community, and have no comm_slug on purpose — there is no single detail
		// page for them. Falling back to the numeric comm_id used to send these to a broken
		// /community/144-style URL; leaving 'url' empty makes the template render a plain card instead.
		$slug = trim((string) $f['comm_slug']);
		$url = $slug !== '' ? page_link($slug, 'community/' . $slug) : '';
		$featured[] = [
			'id' => (int) $f['comm_id'],
			'heading' => trim((string) $f['comm_heading']),
			'desc' => $desc,
			'image' => $img !== '' ? BASE_URL_IMG . 'community/thumb/' . rawurlencode($img) : '',
			'url' => $url,
		];
	}

	// 3. All active communities with non-empty slug, along with property count
	$sql = "SELECT c.*, COALESCE(p.prop_count, 0) as prop_count 
				FROM tbl_community c 
				LEFT JOIN (
					SELECT prj_comm_id, COUNT(*) as prop_count 
					FROM tbl_proj 
					WHERE is_active = '1' 
					GROUP BY prj_comm_id
				) p ON c.comm_id = p.prj_comm_id 
				WHERE c.is_active = '1' AND c.comm_slug != '' 
				ORDER BY c.comm_heading ASC";
	$communities_raw = db_all($sql);

	$communities = [];
	$region_counts = [
		'Dubai' => 0,
		'Abu Dhabi' => 0,
		'Northern Emirates' => 0,
		'International' => 0,
	];
	$available_letters = [];

	foreach ($communities_raw as $c) {
		$name = trim((string) $c['comm_heading']);
		$loc = trim((string) $c['comm_location']);
		$slug = trim((string) $c['comm_slug']);
		$img_file = trim((string) $c['comm_thumb_img']);

		// Determine Region
		$region = 'International';
		if ($loc === '' || strcasecmp($loc, 'Dubai') === 0) {
			$region = 'Dubai';
		} elseif (strcasecmp($loc, 'Abu Dhabi') === 0) {
			$region = 'Abu Dhabi';
		} else {
			$northern = ['Sharjah', 'Ras Al Khaimah', 'Ras Al Khimah', 'Fujairah', 'Ajman', 'Umm Al Quwain', 'Siniya Island', 'UAE'];
			foreach ($northern as $n) {
				if (strcasecmp($loc, $n) === 0) {
					$region = 'Northern Emirates';
					break;
				}
			}
		}

		if (isset($region_counts[$region])) {
			$region_counts[$region]++;
		}

		$first_letter = strtoupper(substr($name, 0, 1));
		if ($first_letter >= 'A' && $first_letter <= 'Z') {
			$available_letters[$first_letter] = true;
		}

		$img_url = $img_file !== '' ? BASE_URL_IMG . 'community/thumb/' . rawurlencode($img_file) : BASE_URL . 'assets/img/comm-fallback.jpg';

		$communities[] = [
			'id' => (int) $c['comm_id'],
			'name' => $name,
			'slug' => $slug,
			'url' => page_link($slug, 'community/' . $slug),
			'location' => $loc !== '' ? $loc : 'Dubai',
			'region' => $region,
			'first_letter' => $first_letter,
			'prop_count' => (int) $c['prop_count'],
			'image' => $img_url,
			'is_popular' => (int) $c['prop_count'] >= 30,
		];
	}

	// Top popular communities (excluding generic 'Dubai' ID 89)
	$popular_candidates = array_filter($communities, fn($c) => $c['id'] !== 89);
	usort($popular_candidates, fn($a, $b) => $b['prop_count'] <=> $a['prop_count'] ?: strcmp($a['name'], $b['name']));
	$popular = array_slice($popular_candidates, 0, 5);

	return [
		'content' => $content,
		'featured' => $featured,
		'popular' => $popular,
		'communities' => $communities,
		'region_counts' => $region_counts,
		'total_count' => count($communities),
		'available_letters' => array_keys($available_letters),
	];
}

/**
 * Parses raw bedroom string (e.g. '1,2,3,4', 'STD,1', '5') into min, max, list, and display text.
 */
function parse_community_bedrooms($raw_beds)
{
	$raw = strtoupper(trim((string) $raw_beds));
	if ($raw === '') {
		return ['bmin' => null, 'bmax' => null, 'blist' => '', 'text' => '—'];
	}
	$parts = preg_split('/[\s,]+/', $raw);
	$numbers = [];
	$has_studio = false;
	foreach ($parts as $p) {
		$p = trim($p);
		if ($p === 'STD' || $p === 'STUDIO' || $p === '0') {
			$has_studio = true;
			$numbers[] = 0;
		} elseif (is_numeric($p)) {
			$numbers[] = (int) $p;
		}
	}
	if (empty($numbers) && !$has_studio) {
		return ['bmin' => null, 'bmax' => null, 'blist' => '', 'text' => $raw];
	}
	sort($numbers);
	$unique = array_values(array_unique($numbers));
	$min = min($unique);
	$max = max($unique);
	$blist = implode(' ', $unique);

	if ($has_studio && $max == 0) {
		$text = 'Studio';
	} elseif ($has_studio && $max > 0) {
		$text = 'Studio - ' . $max;
	} elseif ($min === $max) {
		$text = (string) $min;
	} else {
		$text = $min . ' - ' . $max;
	}
	return [
		'bmin' => $min,
		'bmax' => $max,
		'blist' => $blist,
		'text' => $text,
	];
}

/**
 * Compact currency formatter: AED 0.6M, AED 1.5M, etc.
 */
function format_community_price_compact($num)
{
	if (!$num || $num <= 0)
		return 'On request';
	if ($num >= 1000000000)
		return 'AED ' . round($num / 1000000000, 1) . 'B';
	if ($num >= 1000000)
		return 'AED ' . round($num / 1000000, 1) . 'M';
	if ($num >= 100000)
		return 'AED ' . round($num / 1000000, 1) . 'M';
	if ($num >= 1000)
		return 'AED ' . round($num / 1000, 1) . 'K';
	return 'AED ' . number_format($num);
}

/**
 * Parses drive time string like '5 Mins', '10 Minutes', '15 km'.
 */
function parse_community_drive_time($distance_str)
{
	$str = trim((string) $distance_str);
	if ($str === '')
		return ['num' => '', 'unit' => ''];
	if (preg_match('/^(\d+)\s*(mins?|minutes?|km|hours?|hrs?)?/i', $str, $m)) {
		$num = $m[1];
		$raw_unit = strtolower($m[2] ?? 'min');
		if (str_starts_with($raw_unit, 'hr') || str_starts_with($raw_unit, 'hour')) {
			$unit = 'hr';
		} elseif (str_starts_with($raw_unit, 'km')) {
			$unit = 'km';
		} else {
			$unit = 'min';
		}
		return ['num' => $num, 'unit' => $unit];
	}
	return ['num' => $str, 'unit' => ''];
}

/**
 * Wraps the last word of a heading in <em class="gold-text">...</em>.
 */
function highlight_last_word($title)
{
	$words = explode(' ', trim((string) $title));
	if (count($words) <= 1) {
		return '<em class="gold-text">' . htmlspecialchars(trim((string) $title)) . '</em>';
	}
	$last = array_pop($words);
	return htmlspecialchars(implode(' ', $words)) . ' <em class="gold-text">' . htmlspecialchars($last) . '</em>';
}

/**
 * Fetches all dynamic data required for a single community page.
 */
function get_single_community_data($slug)
{
	global $conn;

	$slug = trim((string) $slug);
	if ($slug === '') {
		$slug = 'palm-jumeirah';
	}

	$safe_slug = mysqli_real_escape_string($conn, $slug);
	$comm = db_row("SELECT * FROM tbl_community WHERE comm_slug = '$safe_slug' AND is_active = '1' LIMIT 1");
	if (!$comm && is_numeric($slug)) {
		$comm_id = (int) $slug;
		$comm = db_row("SELECT * FROM tbl_community WHERE comm_id = $comm_id AND is_active = '1' LIMIT 1");
	}
	if (!$comm) {
		return null;
	}

	// Trim whitespace from string columns
	$comm['comm_heading'] = trim((string) $comm['comm_heading']);
	$comm['comm_location'] = trim((string) $comm['comm_location']);
	$comm['comm_loc_main_heading'] = trim((string) $comm['comm_loc_main_heading']);
	$comm['comm_map_heading'] = trim((string) $comm['comm_map_heading']);

	$comm_id = (int) $comm['comm_id'];

	// 1. Highlights from tbl_community_loc
	$highlights = db_all("SELECT * FROM tbl_community_loc WHERE comm_id = $comm_id AND is_active = '1' ORDER BY comm_loc_id ASC") ?: [];

	// 2. Nearby locations from tbl_community_map
	$nearby = db_all("SELECT * FROM tbl_community_map WHERE comm_id = $comm_id AND is_active = '1' ORDER BY comm_map_id ASC") ?: [];

	// 3. Projects in this community joined with tbl_developer — every listing type
	//    (off-plan, ready to move in, international, buy, rent) shares prj_comm_id,
	//    so this already mixes them; prj_type_id is read below to route and label each one.
	// A community row can also be a "featured collection" (e.g. Waterside Living, Live in
	// Harmony, The Luxe Life) — an editorial grouping across many real communities rather than
	// one place. Add/edit project (admin) lets a project be tagged into any of these via the
	// "Featured communities" checkboxes, saved as a comma list in proj_comm_feat. A collection
	// has no projects with prj_comm_id set to it, so matching either column here serves both a
	// normal community page and a collection page from the same query.
	$projects_raw = db_all("
			SELECT p.prj_id, p.prj_type_id, p.proj_name_on_card, p.proj_slug, p.prj_thumb_img, p.proj_price, p.proj_bedroom,
				p.proj_status, p.proj_whatsaapno, p.proj_overview, p.proj_markfeat,
				d.dev_heading, d.dev_id, d.dev_slug,
				c.comm_heading AS prj_comm_heading
			FROM tbl_proj p
			LEFT JOIN tbl_developer d ON p.prj_dev_id = d.dev_id
			LEFT JOIN tbl_community c ON p.prj_comm_id = c.comm_id
			WHERE p.is_active = '1'
				AND (p.prj_comm_id = $comm_id OR FIND_IN_SET($comm_id, p.proj_comm_feat))
			ORDER BY p.proj_markfeat DESC, p.prj_id DESC
		") ?: [];

	// Route (clean URL prefix) and fallback status label per listing type
	$type_routes = [
		1 => ['prefix' => 'property', 'label' => 'Off Plan'],
		2 => ['prefix' => 'ready-to-move-in', 'label' => 'Ready'],
		3 => ['prefix' => 'international-properties', 'label' => 'International'],
		7 => ['prefix' => 'buy-property', 'label' => 'Buy'],
		8 => ['prefix' => 'rent-property', 'label' => 'Rent'],
	];

	$projects = [];
	$dev_counts = [];
	$min_price = 0;

	foreach ($projects_raw as $p) {
		$dev_name = trim((string) ($p['dev_heading'] ?? ''));
		if ($dev_name === '') {
			$dev_name = 'DRE Real Estate';
		}
		$dev_counts[$dev_name] = ($dev_counts[$dev_name] ?? 0) + 1;

		// Parse price
		$raw_price = trim((string) $p['proj_price']);
		$digits = preg_replace('/[^0-9]/', '', $raw_price);
		$num_price = is_numeric($digits) && (int) $digits > 10000 ? (int) $digits : 0;
		if ($num_price > 0 && ($min_price === 0 || $num_price < $min_price)) {
			$min_price = $num_price;
		}

		// Parse bedrooms
		$bed_info = parse_community_bedrooms($p['proj_bedroom'] ?? '');

		// Image
		$thumbs = array_filter(array_map('trim', explode(',', (string) $p['prj_thumb_img'])));
		$thumb = reset($thumbs) ?: '';
		$thumb_url = $thumb !== '' ? BASE_URL_IMG . 'project/thumb/' . rawurlencode($thumb) : BASE_URL . 'assets/img/card-placeholder.jpg';

		$route = $type_routes[(int) $p['prj_type_id']] ?? $type_routes[1];
		$p_slug = trim((string) $p['proj_slug']);
		$p_url = $p_slug !== '' ? page_link($p_slug, $route['prefix'] . '/' . $p_slug) : '#';

		$projects[] = [
			'id' => (int) $p['prj_id'],
			'type_id' => (int) $p['prj_type_id'],
			'name' => trim((string) $p['proj_name_on_card']),
			'slug' => $p_slug,
			'url' => $p_url,
			'developer' => $dev_name,
			'area' => trim((string) ($p['prj_comm_heading'] ?? '')) ?: $comm['comm_heading'],
			'image' => $thumb_url,
			'price_raw' => $raw_price,
			'price_num' => $num_price,
			'price_display' => $num_price > 0 ? 'AED ' . number_format($num_price) : '<em>Price on request</em>',
			'bmin' => $bed_info['bmin'],
			'bmax' => $bed_info['bmax'],
			'blist' => $bed_info['blist'],
			'bedroom_display' => $bed_info['text'],
			'status' => trim((string) $p['proj_status']) ?: $route['label'],
			'whatsapp' => trim((string) ($p['proj_whatsaapno'] ?: '971585837346')),
		];
	}

	// Sort developers by project count descending
	arsort($dev_counts);

	// 4. Other communities (5 active communities excluding this one)
	$other_raw = db_all("
			SELECT c.comm_id, c.comm_heading, c.comm_slug, c.comm_location, c.comm_thumb_img
			FROM tbl_community c
			WHERE c.is_active = '1' AND c.comm_id <> $comm_id
			ORDER BY c.comm_featured DESC, c.comm_id ASC
			LIMIT 5
		") ?: [];

	$other_communities = [];
	foreach ($other_raw as $oc) {
		$oc_slug = trim((string) $oc['comm_slug']);
		$oc_thumb = trim((string) $oc['comm_thumb_img']);
		$oc_img = $oc_thumb !== '' ? BASE_URL_IMG . 'community/thumb/' . rawurlencode($oc_thumb) : BASE_URL . 'assets/img/comm-fallback.jpg';
		$other_communities[] = [
			'id' => (int) $oc['comm_id'],
			'name' => trim((string) $oc['comm_heading']),
			'slug' => $oc_slug,
			'url' => page_link($oc_slug, 'community/' . $oc_slug),
			'location' => trim((string) $oc['comm_location']) ?: 'Dubai',
			'image' => $oc_img,
		];
	}

	// Banner image. A column can hold a non-empty but broken filename stub (e.g.
	// "comm_inner_img_1297_") left over from an upload that never actually saved a file — true
	// for all three featured collections (Waterside Living, Live in Harmony, The Luxe Life),
	// which blanked out the hero background until is_file() started gating on the real file.
	$inner_img = trim((string) $comm['comm_inner_img']);
	$thumb_img = trim((string) $comm['comm_thumb_img']);
	$media_dir = dirname(__DIR__) . '/admin_nsrdwsc/assets/media/community/';
	if ($inner_img !== '' && is_file($media_dir . 'inner/' . $inner_img)) {
		$hero_bg = BASE_URL_IMG . 'community/inner/' . rawurlencode($inner_img);
	} elseif ($thumb_img !== '' && is_file($media_dir . 'thumb/' . $thumb_img)) {
		$hero_bg = BASE_URL_IMG . 'community/thumb/' . rawurlencode($thumb_img);
	} else {
		$hero_bg = BASE_URL . 'assets/img/comm-fallback.jpg';
	}

	// Location main image
	$loc_img = trim((string) $comm['comm_loc_main_img']);
	$loc_img_url = $loc_img !== '' ? BASE_URL_IMG . 'community/location/' . rawurlencode($loc_img) : $hero_bg;

	// Google Maps URL
	$map_raw = trim((string) $comm['comm_map_iframe']);
	if ($map_raw !== '') {
		if (preg_match('/src=["\']([^"\']+)["\']/', $map_raw, $m)) {
			$map_url = $m[1];
		} else {
			$map_url = $map_raw;
		}
	} else {
		$map_url = 'https://maps.google.com/maps?q=' . urlencode($comm['comm_heading'] . ', ' . ($comm['comm_location'] ?: 'Dubai')) . '&t=&z=13&ie=UTF8&iwloc=&output=embed';
	}

	// Subtitle / lead paragraph
	$sub = '';
	if (!empty($comm['comm_long_descp'])) {
		$clean_desc = trim(strip_tags($comm['comm_long_descp']));
		if (preg_match('/^([^\.\?!]+[\.\?!])/', $clean_desc, $m)) {
			$sub = $m[1];
		} else {
			$sub = mb_substr($clean_desc, 0, 160) . '...';
		}
	}
	if ($sub === '') {
		$sub = 'Discover luxury properties, iconic lifestyle, and master-planned living in ' . $comm['comm_heading'] . '.';
	}

	// SEO tags
	$meta_tags = [
		'meta_title' => $comm['meta_title'] ?: ($comm['comm_heading'] . ' Properties | DRE Homes'),
		'meta_keyword' => $comm['meta_keyword'] ?: '',
		'meta_description' => $comm['meta_description'] ?: strip_tags(mb_substr($comm['comm_long_descp'] ?: $comm['comm_heading'], 0, 160)),
		'meta_tags' => $comm['meta_tags'] ?: '',
		'comm_thumb_img' => $comm['comm_thumb_img'],
	];

	return [
		'comm' => $comm,
		'sub' => $sub,
		'hero_bg' => $hero_bg,
		'loc_img' => $loc_img_url,
		'map_url' => $map_url,
		'highlights' => $highlights,
		'nearby' => $nearby,
		'projects' => $projects,
		'dev_counts' => $dev_counts,
		'project_count' => count($projects),
		'developer_count' => count($dev_counts),
		'min_price' => $min_price,
		'other_communities' => $other_communities,
		'meta_tags' => $meta_tags,
	];
}

/**
 * Developer directory page data
 */
function get_developers_page_data()
{
	// 1. Content / banner
	$content = db_row("SELECT * FROM tbl_developer_content WHERE is_active = '1' ORDER BY dev_cont_id ASC LIMIT 1") ?: [];

	$banner_img = trim((string) ($content['dev_cont_img'] ?? ''));
	if ($banner_img !== '') {
		$hero_bg = dre_img(BASE_URL_IMG . 'developer/' . rawurlencode($banner_img), 1400);
	} else {
		$hero_bg = dre_img(BASE_URL . 'images/home-sec/offplan-property.jpg', 1400);
	}

	$heading = trim((string) ($content['dev_cont_heading'] ?? '')) ?: 'Developers';

	// 2. SEO Tags (page_id = 12)
	$meta_tags = db_row("SELECT * FROM tbl_tags WHERE page_id = 12 AND is_active = '1' LIMIT 1") ?: [];

	// 3. Exclusive partners (2 featured developers marked in admin, falling back to homepage order if column not migrated yet)
	$has_featured_col = !empty(db_row("SHOW COLUMNS FROM tbl_developer LIKE 'is_featured'"));
	if ($has_featured_col) {
		$exclusive_raw = db_all("
				SELECT * FROM tbl_developer 
				WHERE is_active = '1' AND is_featured = '1' 
				ORDER BY dev_featured_order IS NULL ASC, dev_featured_order ASC, dev_id ASC 
				LIMIT 2
			") ?: [];
	} else {
		$exclusive_raw = db_all("
				SELECT * FROM tbl_developer 
				WHERE is_active = '1' AND dev_showonhomepage = '1' 
				ORDER BY dev_order_no ASC 
				LIMIT 2
			") ?: [];
	}

	$exclusive_partners = [];
	foreach ($exclusive_raw as $ep) {
		$slug = trim((string) $ep['dev_slug']);
		$logo = trim((string) $ep['dev_img']);
		$logo_url = $logo !== '' ? dre_img(BASE_URL_IMG . 'developer/' . rawurlencode($logo), 260) : '';

		// Cover image: prefer uploaded featured cover, then existing partner photos / developer images
		$deal_img = '';
		$featured_cover = trim((string) ($ep['dev_featured_cover'] ?? ''));
		if ($featured_cover !== '') {
			$deal_img = BASE_URL_IMG . 'developer/featured-cover/' . rawurlencode($featured_cover);
		} elseif ($slug === 'sharafi-development') {
			$deal_img = BASE_URL . 'images/home-partner/Sharafi-deal1.jpeg';
		} elseif ($slug === 'gulf-land-property') {
			$deal_img = BASE_URL . 'images/home-partner/gulf-deal1.jpeg';
		} elseif (!empty($ep['dev_homp_img'])) {
			$deal_img = BASE_URL_IMG . 'developer/homepage-image/' . rawurlencode($ep['dev_homp_img']);
		} elseif (!empty($ep['dev_innr_img'])) {
			$deal_img = BASE_URL_IMG . 'developer/inner-image/' . rawurlencode($ep['dev_innr_img']);
		} else {
			$deal_img = $hero_bg;
		}
		$deal_img = dre_img($deal_img, 800);

		$desc = trim(strip_tags((string) $ep['dev_short_descp']));
		if ($desc === '') {
			$desc = trim(strip_tags((string) $ep['dev_long_descp']));
			$desc = mb_substr($desc, 0, 140) . '...';
		}

		$exclusive_partners[] = [
			'id' => (int) $ep['dev_id'],
			'name' => trim((string) $ep['dev_heading']),
			'slug' => $slug,
			'url' => page_link($slug, 'developer/' . $slug),
			'logo' => $logo_url,
			'logo_dimensions' => $logo_url !== '' ? dre_image_dimensions($logo_url, 260, 70) : ['width' => 260, 'height' => 70],
			'image' => $deal_img,
			'desc' => $desc,
		];
	}

	// 4. Featured partners map (for data-top ordering)
	$featured_raw = db_all("
			SELECT dev_id, dev_slug 
			FROM tbl_developer 
			WHERE is_active = '1' AND dev_showonhomepage = '1'
			ORDER BY dev_order_no ASC
		") ?: [];

	$top_map = [];
	$top_rank = 0;
	foreach ($featured_raw as $fr) {
		$top_map[$fr['dev_slug']] = $top_rank++;
	}

	// 5. All active developers (order by name)
	$devs_raw = db_all("
			SELECT dev_id, dev_heading, dev_slug, dev_img, dev_short_descp, dev_long_descp, dev_showonhomepage, dev_order_no
			FROM tbl_developer 
			WHERE is_active = '1' 
			ORDER BY dev_heading ASC
		") ?: [];

	$developers = [];
	$letters_present = [];

	foreach ($devs_raw as $d) {
		$slug = trim((string) $d['dev_slug']);
		$name = trim((string) $d['dev_heading']);
		$first_letter = mb_strtoupper(mb_substr($name, 0, 1));
		if (!preg_match('/[A-Z]/', $first_letter)) {
			$first_letter = '#';
		}
		$letters_present[$first_letter] = true;

		$logo = trim((string) $d['dev_img']);
		$logo_url = $logo !== '' ? dre_img(BASE_URL_IMG . 'developer/' . rawurlencode($logo), 260) : BASE_URL . 'assets/img/comm-fallback.jpg';

		$desc = trim(strip_tags((string) $d['dev_short_descp']));
		if ($desc === '') {
			$desc = trim(strip_tags((string) $d['dev_long_descp']));
			if (mb_strlen($desc) > 130) {
				$desc = mb_substr($desc, 0, 127) . '...';
			}
		}

		$top = isset($top_map[$slug]) ? $top_map[$slug] : null;
		$is_top = ($top !== null);

		$developers[] = [
			'id' => (int) $d['dev_id'],
			'name' => $name,
			'slug' => $slug,
			'url' => page_link($slug, 'developer/' . $slug),
			'logo' => $logo_url,
			'logo_dimensions' => dre_image_dimensions($logo_url, 260, 90),
			'desc' => $desc,
			'letter' => $first_letter,
			'top' => $top,
			'is_top' => $is_top,
		];
	}

	// Sort initially by top (featured first, then name) so default page load displays featured cards first
	usort($developers, function ($a, $b) {
		$topA = $a['top'] !== null ? $a['top'] : 999;
		$topB = $b['top'] !== null ? $b['top'] : 999;
		if ($topA !== $topB) {
			return $topA - $topB;
		}
		return strcasecmp($a['name'], $b['name']);
	});

	return [
		'content' => $content,
		'hero_bg' => $hero_bg,
		'heading' => $heading,
		'meta_tags' => $meta_tags,
		'exclusive_partners' => $exclusive_partners,
		'developers' => $developers,
		'total_count' => count($developers),
		'letters' => array_keys($letters_present),
	];
}

/**
 * Developer profile / detail page data
 */
function get_single_developer_data($slug)
{
	global $conn;
	$measure_image_dimensions = true;
	$safe_slug = mysqli_real_escape_string($conn, trim((string) $slug));
	if ($safe_slug === '') {
		return null;
	}

	$dev = db_row("SELECT * FROM tbl_developer WHERE dev_slug = '$safe_slug' AND is_active = '1' LIMIT 1");
	if (!$dev && is_numeric($slug)) {
		$dev_id = (int) $slug;
		$dev = db_row("SELECT * FROM tbl_developer WHERE dev_id = $dev_id AND is_active = '1' LIMIT 1");
	}
	if (!$dev) {
		return null;
	}

	$dev_id = (int) $dev['dev_id'];

	// 1. Projects for this developer
	$projects_raw = db_all("
			SELECT p.*,
				(SELECT g.gallery_img
				 FROM tbl_proj_gallery g
				 WHERE g.proj_id = p.prj_id AND g.is_active = '1'
				 ORDER BY g.proj_gallery_id ASC
				 LIMIT 1) AS first_gallery_img,
				c.comm_heading, c.comm_slug
			FROM tbl_proj p 
			LEFT JOIN tbl_community c ON p.prj_comm_id = c.comm_id 
			WHERE p.prj_dev_id = $dev_id AND p.is_active = '1' 
			ORDER BY p.proj_posted_on DESC, p.prj_id DESC
		") ?: [];

	$projects = [];
	$comm_counts = [];
	$comm_images = [];
	$min_price = 0;

	foreach ($projects_raw as $p) {
		$prj_slug = trim((string) $p['proj_slug']);
		$comm_name = trim((string) ($p['comm_heading'] ?: ($p['proj_location'] ?: 'Dubai')));
		$comm_slug = trim((string) ($p['comm_slug'] ?: ''));

		// The admin stores multiple thumbnail filenames as a comma-separated list.
		$img_url = '';
		$has_project_image = false;
		foreach (array_filter(array_map('trim', explode(',', (string) $p['prj_thumb_img']))) as $thumb_candidate) {
			$candidate_url = project_media_url('thumb', $thumb_candidate);
			if ($candidate_url !== '') {
				$img_url = dre_img($candidate_url);
				$has_project_image = true;
				break;
			}
		}
		if ($img_url === '') {
			$gallery_url = project_media_url('gallery', $p['first_gallery_img'] ?? '');
			if ($gallery_url !== '') {
				$img_url = dre_img($gallery_url);
				$has_project_image = true;
			}
		}
		if ($img_url === '') {
			$img_url = BASE_URL . 'assets/img/comm-fallback.jpg';
		}

		// Track community count and representative image
		$comm_counts[$comm_name] = ($comm_counts[$comm_name] ?? 0) + 1;
		if (!isset($comm_images[$comm_name]) && $has_project_image) {
			$comm_images[$comm_name] = $img_url;
		}

		// Price handling
		$price_num = 0;
		$clean_price = preg_replace('/[^0-9]/', '', (string) $p['proj_price']);
		if (is_numeric($clean_price) && (int) $clean_price >= 100000) {
			$price_num = (int) $clean_price;
		} else {
			$combined = (string) $p['proj_start_price'] . ' ' . (string) $p['proj_price'];
			if (preg_match('/([\d\.]+)\s*(?:million|m\b)/i', $combined, $m)) {
				$price_num = (int) (floatval($m[1]) * 1000000);
			} elseif (preg_match('/([\d\.]+)\s*(?:k\b|thousand)/i', $combined, $m)) {
				$price_num = (int) (floatval($m[1]) * 1000);
			} else {
				$clean_start = preg_replace('/[^0-9]/', '', (string) $p['proj_start_price']);
				if (is_numeric($clean_start) && (int) $clean_start >= 100000) {
					$price_num = (int) $clean_start;
				}
			}
		}

		if ($price_num >= 100000) {
			$price_display = 'AED ' . number_format($price_num);
			if ($min_price === 0 || $price_num < $min_price) {
				$min_price = $price_num;
			}
		} else {
			$price_display = '<em>Price on request</em>';
		}

		// Bedroom range parsing
		$raw_bed = trim((string) ($p['proj_bedroom_on_card'] ?: $p['proj_bedroom']));
		$bmin = null;
		$bmax = null;
		$blist = '';
		$bedroom_display = $raw_bed;

		if (preg_match_all('/\d+/', $raw_bed, $matches) && !empty($matches[0])) {
			$bed_nums = array_map('intval', $matches[0]);
			$bmin = min($bed_nums);
			$bmax = max($bed_nums);
			$blist = implode(' ', $bed_nums);
			if (stripos($raw_bed, 'studio') !== false) {
				$bmin = 0;
				$blist = '0 ' . $blist;
				$bedroom_display = 'Studio - ' . $bmax;
			} elseif ($bmin === $bmax) {
				$bedroom_display = (string) $bmin;
			} else {
				$bedroom_display = $bmin . ' - ' . $bmax;
			}
		} elseif (stripos($raw_bed, 'studio') !== false) {
			$bmin = 0;
			$bmax = 0;
			$blist = '0';
			$bedroom_display = 'Studio';
		}

		if ($bedroom_display === '') {
			$bedroom_display = 'On request';
		}

		$status = trim((string) ($p['proj_status'] ?: 'Off plan'));
		if ($status === '') {
			$status = 'Off plan';
		}

		$wa_raw = trim((string) ($p['proj_whatsaapno'] ?: $p['proj_mobileno']));
		$wa_clean = preg_replace('/[^0-9]/', '', $wa_raw);
		if ($wa_clean === '') {
			$wa_clean = '971585837346';
		}

		$overview = trim(strip_tags((string) $p['proj_overview']));
		if ($overview === '') {
			$overview = "Discover luxury living and iconic design with " . trim((string) $p['proj_name']) . " by " . $dev['dev_heading'] . ".";
		} elseif (mb_strlen($overview) > 160) {
			$overview = mb_substr($overview, 0, 157) . '...';
		}

		$projects[] = [
			'id' => (int) $p['prj_id'],
			'name' => trim((string) $p['proj_name_on_card']) ?: trim((string) $p['proj_name']),
			'slug' => $prj_slug,
			'url' => page_link($prj_slug, 'property/' . $prj_slug),
			'community' => $comm_name,
			'comm_slug' => $comm_slug,
			'image' => $img_url,
			'image_dimensions' => $measure_image_dimensions
				? dre_image_dimensions($img_url)
				: ['width' => 800, 'height' => 400],
			'price_num' => $price_num,
			'price_display' => $price_display,
			'bmin' => $bmin,
			'bmax' => $bmax,
			'blist' => $blist,
			'bedroom_display' => $bedroom_display,
			'status' => $status,
			'whatsapp' => $wa_clean,
			'location' => trim((string) ($p['proj_location'] ?: $comm_name)),
			'overview' => $overview,
		];
	}

	// 2. Sort communities by count descending for .ctiles
	arsort($comm_counts);
	$ctiles = [];
	foreach ($comm_counts as $cname => $ccount) {
		$ctiles[] = [
			'name' => $cname,
			'count' => $ccount,
			'image' => $comm_images[$cname] ?? BASE_URL . 'assets/img/comm-fallback.jpg',
		];
	}

	// 3. Why choose us points
	$choose_us_points = db_all("
			SELECT * FROM tbl_dev_chooseus 
			WHERE dev_id = $dev_id AND is_active = '1' 
			ORDER BY choose_us_id ASC
		") ?: [];

	$choose_us_img = trim((string) $dev['choose_us_img']);
	$choose_us_img_url = $choose_us_img !== ''
		? BASE_URL_IMG . 'developer/choose-us/' . rawurlencode($choose_us_img)
		: '';

	// 4. Hero background image
	$hero_bg = '';
	if (!empty($projects[0]['image'])) {
		$hero_bg = $projects[0]['image'];
	} elseif ($choose_us_img_url !== '') {
		$hero_bg = $choose_us_img_url;
	} elseif (!empty($dev['dev_innr_img'])) {
		$hero_bg = BASE_URL_IMG . 'developer/inner-image/' . rawurlencode($dev['dev_innr_img']);
	} elseif (!empty($dev['dev_homp_img'])) {
		$hero_bg = BASE_URL_IMG . 'developer/homepage-image/' . rawurlencode($dev['dev_homp_img']);
	} else {
		$hero_bg = BASE_URL . 'images/home-sec/offplan-property.jpg';
	}

	// Developer logo
	$dev_logo = trim((string) $dev['dev_img']);
	$dev_logo_url = $dev_logo !== ''
		? dre_img(BASE_URL_IMG . 'developer/' . rawurlencode($dev_logo), 320)
		: '';
	$dev_logo_dimensions = $measure_image_dimensions && $dev_logo_url !== ''
		? dre_image_dimensions($dev_logo_url, 320, 242)
		: ['width' => 320, 'height' => 242];

	// 5. Other developers (up to 10 for bottom grid)
	$other_raw = db_all("
			SELECT dev_id, dev_heading, dev_slug, dev_img 
			FROM tbl_developer 
			WHERE is_active = '1' AND dev_id <> $dev_id AND dev_showonhomepage = '1'
			ORDER BY dev_order_no ASC 
			LIMIT 10
		") ?: [];

	$other_developers = [];
	foreach ($other_raw as $od) {
		$od_slug = trim((string) $od['dev_slug']);
		$od_logo = trim((string) $od['dev_img']);
		$other_developers[] = [
			'name' => trim((string) $od['dev_heading']),
			'slug' => $od_slug,
			'url' => page_link($od_slug, 'developer/' . $od_slug),
			'logo' => $od_logo !== '' ? BASE_URL_IMG . 'developer/' . rawurlencode($od_logo) : BASE_URL . 'assets/img/comm-fallback.jpg',
			'logo_dimensions' => $measure_image_dimensions
				? dre_image_dimensions(
					$od_logo !== '' ? BASE_URL_IMG . 'developer/' . rawurlencode($od_logo) : BASE_URL . 'assets/img/comm-fallback.jpg',
					345,
					261
				)
				: ['width' => 345, 'height' => 261],
		];
	}

	// 6. Subtitle / summary
	$sub = trim(strip_tags((string) $dev['dev_short_descp']));
	if ($sub === '') {
		$long = trim(strip_tags((string) $dev['dev_long_descp']));
		if (preg_match('/^([^\.\?!]+[\.\?!])/', $long, $m)) {
			$sub = $m[1];
		} else {
			$sub = mb_substr($long, 0, 160) . '...';
		}
	}
	if ($sub === '') {
		$sub = 'Explore master-planned communities, luxury residences, and iconic architecture by ' . $dev['dev_heading'] . '.';
	}

	// 7. Total active developers count
	$tot_devs = db_row("SELECT COUNT(*) as c FROM tbl_developer WHERE is_active = '1'");
	$total_developers_count = (int) ($tot_devs['c'] ?? 149);

	// 8. Meta tags
	$meta_tags = [
		'meta_title' => $dev['meta_title'] ?: ($dev['dev_heading'] . ' Properties & Projects | DRE Homes'),
		'meta_keyword' => $dev['meta_keyword'] ?: '',
		'meta_description' => $dev['meta_description'] ?: $sub,
		'meta_tags' => $dev['meta_tags'] ?: '',
	];

	return [
		'dev' => $dev,
		'sub' => $sub,
		'hero_bg' => $hero_bg,
		'hero_dimensions' => $measure_image_dimensions
			? dre_image_dimensions($hero_bg)
			: ['width' => 800, 'height' => 400],
		'logo' => $dev_logo_url,
		'logo_dimensions' => $dev_logo_dimensions,
		'projects' => $projects,
		'project_count' => count($projects),
		'community_count' => count($comm_counts),
		'comm_counts' => $comm_counts,
		'ctiles' => $ctiles,
		'min_price' => $min_price,
		'choose_us_points' => $choose_us_points,
		'choose_us_img' => $choose_us_img_url,
		'choose_us_desc' => trim((string) $dev['choose_us_desc']),
		'other_developers' => $other_developers,
		'total_developers_count' => $total_developers_count,
		'meta_tags' => $meta_tags,
	];
}

// -----------------------------------------------------------------------------
// BLOGS: Dynamic category inference, listing page data, and single article data
// -----------------------------------------------------------------------------

function blog_category($blog)
{
	static $static_map = null;
	if ($static_map === null) {
		$static_map = [
			'freehold-vs-leasehold-property-in-dubai' => 'Guides',
			'damac-introduces-the-lifestyle-collection-making-apartment-ownership-more-accessible-across-dubai' => 'Launches & Projects',
			'the-yards-by-beyond-new-landmark-in-city-of-arabia' => 'Launches & Projects',
			'emaar-south-community-guide-2026-lifestyle-amenities-and-investment-insights' => 'Guides',
			'uae-passport-retains-title-as-the-world-most-powerful-in-2026' => 'Visa & Regulation',
			'off-plan-vs-ready-property-in-dubai-which-is-better-for-roi' => 'Guides',
			'top-budget-friendly-areas-to-buy-property-in-dubai-2026' => 'Guides',
			'mortgage-vs-payment-plan-which-is-more-beneficial' => 'Guides',
			'dubai-metro-blue-line-route-stations-and-property-impact' => 'Market Insights',
			'palm-jebel-ali-relaunch-everything-you-need-to-know' => 'Market Insights',
			'dubai-real-estate-q2-2026-market-report' => 'Market Insights',
			'dubai-real-estate-market-outlook-h2-2026' => 'Market Insights',
			'top-10-schools-in-dubai-and-where-to-live-nearby' => 'Dubai Life',
			'dubai-golden-visa-complete-guide-for-property-investors-2026' => 'Visa & Regulation',
			'how-to-open-a-bank-account-in-dubai-as-a-non-resident' => 'Guides',
			'difc-living-everything-you-need-to-know' => 'Dubai Life',
			'best-waterfront-communities-to-live-in-dubai' => 'Dubai Life',
			'next-stop-for-rixos-hotels-abu-dhabi' => 'Launches & Projects',
			'mercedes-benz-places-at-binghatti-city-a-new-urban-vision-for-dubai' => 'Launches & Projects',
			'mohammed-bin-rashid-launches-dh100-billion-zabeel-district-at-difc' => 'Launches & Projects',
			'richmind-completes-oystra-phase-1-sell-out-unveils-phase-2-amid-surging-global-demand' => 'Launches & Projects',
			'dh100-billion-difc-expansion-drives-strong-demand-for-zabeel-district-homes' => 'Market Insights',
			'yas-developers-launches-boutique-luxury-project-casa-altia' => 'Launches & Projects',
			'affordable-dubai-properties-with-monthly-payment-plan' => 'Market Insights',
			'dre-x-appointed-as-exclusive-sales-and-market-rollout-partner-for-sharafi-marea-residences' => 'DRE News',
		];
	}
	$slug = trim((string) ($blog['blog_slug'] ?? ''));
	if (isset($static_map[$slug])) {
		return $static_map[$slug];
	}
	$heading = strtolower(trim((string) ($blog['blog_heading'] ?? '')));
	$slug_lower = strtolower($slug);
	$text = $heading . ' ' . $slug_lower;

	if (preg_match('/\b(guide|how to|step-by-step|checklist|things to know|what is|freehold vs leasehold|tips for|buying process|faqs)\b/i', $text)) {
		return 'Guides';
	}
	if (preg_match('/\b(visa|golden visa|green visa|passport|law|regulation|tax|rera|dld|ejari|tenancy contract|legal|rules)\b/i', $text)) {
		return 'Visa & Regulation';
	}
	if (preg_match('/\b(dre|dre homes|dre-x|award|awards|brokerage|partnership|milestone|appointed|ranks|recogni[sz]ed)\b/i', $text)) {
		return 'DRE News';
	}
	if (preg_match('/\b(launch|launches|project|residence|residences|tower|heights|villas|mansions|estates|yards|apartments for sale|binghatti|damac|emaar|sobha|danube|nakheel|omniyat|meraas|aldar|samana|azizi|ellison)\b/i', $text)) {
		return 'Launches & Projects';
	}
	if (preg_match('/\b(lifestyle|living|life|school|schools|restaurant|beach|park|metro|dubai life|luxury living|neighborhood|attractions|entertainment|nightlife)\b/i', $text)) {
		return 'Dubai Life';
	}
	return 'Market Insights';
}

function get_blogs_page_data()
{
	// 1. Page hero content from tbl_blog_content
	$content = db_row("SELECT * FROM tbl_blog_content WHERE is_active = '1' ORDER BY blog_cont_id ASC LIMIT 1");
	$hero_heading = trim((string) ($content['blog_cont_heading'] ?? '')) ?: 'The DRE Journal';
	$hero_sub = trim((string) ($content['blog_cont_sub_heading'] ?? '')) ?: 'The latest real estate news, insights and guides from DRE Homes — off-plan launches, market trends, investment tips and community highlights across Dubai.';

	$hero_bg = '';
	if (!empty($content['blog_cont_img'])) {
		$hero_bg = BASE_URL_IMG . 'blog/' . $content['blog_cont_img'];
	} else {
		$hero_bg = BASE_URL_IMG . 'blog/inner/blog_inner_img_6070_dubai-real-estate-img.jpg';
	}

	// 2. SEO & Meta tags
	$meta_tags = get_seo_tags(13);
	if (empty($meta_tags['meta_title'])) {
		$meta_tags['meta_title'] = 'Blogs | DRE Homes';
	}
	if (empty($meta_tags['meta_description'])) {
		$meta_tags['meta_description'] = $hero_sub;
	}

	// 3. Query all active blogs
	$rows = db_all(
		"SELECT blog_id, blog_heading, blog_slug, blog_thumb_img, blog_thumb_img_alt, 
					blog_short_descp, blog_inner_img, blog_inner_img_alt, blog_long_descp, 
					blog_posted_on, tstp 
			FROM tbl_blog 
			WHERE is_active = '1' 
			ORDER BY blog_posted_on DESC, blog_id DESC"
	);

	$blogs = [];
	$years = [];
	$topics = [
		'Launches & Projects' => 0,
		'Market Insights' => 0,
		'Guides' => 0,
		'Visa & Regulation' => 0,
		'DRE News' => 0,
		'Dubai Life' => 0,
	];
	$min_year = 2026;

	foreach ($rows as $row) {
		$slug = trim((string) $row['blog_slug']);
		$cat = blog_category($row);
		if (isset($topics[$cat])) {
			$topics[$cat]++;
		} else {
			$topics[$cat] = 1;
		}

		$date_val = !empty($row['blog_posted_on']) && $row['blog_posted_on'] !== '0000-00-00'
			? $row['blog_posted_on']
			: substr((string) $row['tstp'], 0, 10);
		$ts = strtotime($date_val) ?: time();
		$year = date('Y', $ts);
		if ((int) $year > 2000 && (int) $year < $min_year) {
			$min_year = (int) $year;
		}
		$years[$year] = ($years[$year] ?? 0) + 1;

		$thumb_img = !empty($row['blog_thumb_img'])
			? BASE_URL_IMG . 'blog/thumb/' . $row['blog_thumb_img']
			: (!empty($row['blog_inner_img'])
				? BASE_URL_IMG . 'blog/inner/' . $row['blog_inner_img']
				: BASE_URL_IMG . 'blog/inner/blog_inner_img_6070_dubai-real-estate-img.jpg');

		$inner_img = !empty($row['blog_inner_img'])
			? BASE_URL_IMG . 'blog/inner/' . $row['blog_inner_img']
			: $thumb_img;

		$words = str_word_count(strip_tags((string) ($row['blog_long_descp'] ?: $row['blog_short_descp'])));
		$read_mins = max(2, min(10, (int) round($words / 200)));

		$short_desc = trim(strip_tags((string) $row['blog_short_descp']));
		if ($short_desc === '') {
			$plain_long = trim(strip_tags((string) $row['blog_long_descp']));
			if (preg_match('/^([^\.\?!]+[\.\?!])/', $plain_long, $m)) {
				$short_desc = $m[1];
			} else {
				$short_desc = mb_substr($plain_long, 0, 140) . '...';
			}
		}

		$blogs[] = [
			'id' => (int) $row['blog_id'],
			'heading' => trim((string) $row['blog_heading']),
			'slug' => $slug,
			'url' => BASE_URL . 'our-blogs/' . $slug,
			'category' => $cat,
			'thumb_img' => $thumb_img,
			'inner_img' => $inner_img,
			'thumb_alt' => trim((string) $row['blog_thumb_img_alt']) ?: trim((string) $row['blog_heading']),
			'inner_alt' => trim((string) $row['blog_inner_img_alt']) ?: trim((string) $row['blog_heading']),
			'short_desc' => $short_desc,
			'date_raw' => $date_val,
			'date_formatted' => date('M d, Y', $ts),
			'year' => $year,
			'timestamp' => $ts,
			'read_time_mins' => $read_mins,
			'read_time' => $read_mins . ' min read',
		];
	}

	krsort($years);

	// Featured stories (top 3)
	$featured_main = $blogs[0] ?? null;
	$featured_side = array_slice($blogs, 1, 2);

	// Essential guides (up to 4 from Guides category)
	$guides = [];
	foreach ($blogs as $b) {
		if ($b['category'] === 'Guides') {
			$guides[] = $b;
			if (count($guides) >= 4)
				break;
		}
	}
	if (count($guides) < 4) {
		foreach ($blogs as $b) {
			if ($b['category'] !== 'Guides' && !in_array($b, $guides, true)) {
				$guides[] = $b;
				if (count($guides) >= 4)
					break;
			}
		}
	}

	$latest_date = !empty($blogs[0]['date_formatted']) ? $blogs[0]['date_formatted'] : date('M d, Y');

	return [
		'hero_heading' => $hero_heading,
		'hero_sub' => $hero_sub,
		'hero_bg' => $hero_bg,
		'meta_tags' => $meta_tags,
		'blogs' => $blogs,
		'total_count' => count($blogs),
		'total_topics' => count(array_filter($topics)),
		'writing_since' => $min_year,
		'latest_date' => $latest_date,
		'featured_main' => $featured_main,
		'featured_side' => $featured_side,
		'years' => $years,
		'topics' => $topics,
		'guides' => $guides,
	];
}

/* ---- Blog article summarizer (no external API — plain word-frequency extractive summary) ---- */

// Stop words ignored when scoring sentences, so common filler words don't dominate.
function summarizer_stopwords()
{
	return array_fill_keys([
		'the', 'a', 'an', 'and', 'or', 'but', 'if', 'of', 'at', 'by', 'for', 'with', 'about', 'against',
		'between', 'into', 'through', 'during', 'before', 'after', 'above', 'below', 'to', 'from', 'up',
		'down', 'in', 'out', 'on', 'off', 'over', 'under', 'again', 'further', 'then', 'once', 'is', 'are',
		'was', 'were', 'be', 'been', 'being', 'have', 'has', 'had', 'having', 'do', 'does', 'did', 'doing',
		'will', 'would', 'should', 'can', 'could', 'may', 'might', 'must', 'this', 'that', 'these', 'those',
		'it', 'its', 'as', 'also', 'you', 'your', 'our', 'we', 'they', 'their', 'he', 'she', 'his', 'her',
		'not', 'no', 'so', 'than', 'such', 'what', 'which', 'who', 'whom', 'there', 'here', 'all', 'any',
		'each', 'other', 'more', 'most', 'some', 'only', 'own', 'same', 'just', 'very',
	], true);
}

// Splits cleaned article text into sentences for scoring.
function summarizer_split_sentences($text)
{
	$sentences = preg_split('/(?<=[.!?])\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
	return array_values(array_filter($sentences, function ($s) {
		return mb_strlen(trim($s)) >= 20;
	}));
}

// Produces an extractive summary: scores every sentence by the frequency of its
// significant words, then returns the top-scoring sentences in their original order.
// No external AI call — pure PHP, used by ajax/blog-summarize.php for every blog post.
function summarize_text($text, $sentence_count = 5)
{
	$text = trim(preg_replace('/\s+/u', ' ', (string) $text));
	if ($text === '') {
		return '';
	}

	$sentences = summarizer_split_sentences($text);
	if (count($sentences) <= $sentence_count) {
		return implode("\n", array_map(function ($s) {
			return '- ' . trim($s);
		}, $sentences));
	}

	$stopwords = summarizer_stopwords();
	$word_freq = [];
	foreach ($sentences as $sentence) {
		preg_match_all('/[a-zA-Z]{3,}/u', mb_strtolower($sentence), $matches);
		foreach ($matches[0] as $word) {
			if (isset($stopwords[$word])) {
				continue;
			}
			$word_freq[$word] = ($word_freq[$word] ?? 0) + 1;
		}
	}

	if (!$word_freq) {
		return implode("\n", array_map(function ($s) {
			return '- ' . trim($s);
		}, array_slice($sentences, 0, $sentence_count)));
	}

	$max_freq = max($word_freq);
	foreach ($word_freq as $word => $freq) {
		$word_freq[$word] = $freq / $max_freq;
	}

	$scores = [];
	foreach ($sentences as $index => $sentence) {
		preg_match_all('/[a-zA-Z]{3,}/u', mb_strtolower($sentence), $matches);
		$score = 0;
		foreach ($matches[0] as $word) {
			$score += $word_freq[$word] ?? 0;
		}
		$word_count = max(count($matches[0]), 1);
		// Favor early sentences slightly (intros usually carry the key point) without letting length dominate.
		$position_bonus = 1 / (1 + $index * 0.08);
		$scores[$index] = ($score / $word_count) * $position_bonus;
	}

	arsort($scores);
	$top_indexes = array_slice(array_keys($scores), 0, $sentence_count);
	sort($top_indexes);

	$summary_lines = [];
	foreach ($top_indexes as $index) {
		$summary_lines[] = '- ' . trim($sentences[$index]);
	}

	return implode("\n", $summary_lines);
}

function get_single_blog_data($slug)
{
	$slug = trim(str_replace('/', '', (string) $slug));
	if ($slug === '') {
		return [];
	}

	// Try by slug, or fallback by ID if numeric
	$blog = db_row(
		"SELECT * FROM tbl_blog WHERE TRIM(blog_slug) = ? AND is_active = '1' LIMIT 1",
		[$slug]
	);
	if (!$blog && is_numeric($slug)) {
		$blog = db_row(
			"SELECT * FROM tbl_blog WHERE blog_id = ? AND is_active = '1' LIMIT 1",
			[(int) $slug]
		);
	}
	if (!$blog) {
		return [];
	}

	$id = (int) $blog['blog_id'];
	$heading = trim((string) $blog['blog_heading']);
	$clean_slug = trim((string) $blog['blog_slug']);
	$cat = blog_category($blog);

	$date_val = !empty($blog['blog_posted_on']) && $blog['blog_posted_on'] !== '0000-00-00'
		? $blog['blog_posted_on']
		: substr((string) $blog['tstp'], 0, 10);
	$ts = strtotime($date_val) ?: time();
	$date_formatted = date('M d, Y', $ts);

	$words = str_word_count(strip_tags((string) ($blog['blog_long_descp'] ?: $blog['blog_short_descp'])));
	$read_mins = max(2, min(10, (int) round($words / 200)));

	$inner_img = !empty($blog['blog_inner_img'])
		? BASE_URL_IMG . 'blog/inner/' . $blog['blog_inner_img']
		: (!empty($blog['blog_thumb_img'])
			? BASE_URL_IMG . 'blog/thumb/' . $blog['blog_thumb_img']
			: BASE_URL_IMG . 'blog/inner/blog_inner_img_6070_dubai-real-estate-img.jpg');

	$thumb_img = !empty($blog['blog_thumb_img'])
		? BASE_URL_IMG . 'blog/thumb/' . $blog['blog_thumb_img']
		: $inner_img;

	$current_url = BASE_URL . 'our-blogs/' . $clean_slug;

	// Table of contents parsing & ID injection into headings
	$content_html = (string) $blog['blog_long_descp'];

	// Normalize bold section titles saved from TinyMCE into semantic <h2> tags
	$content_html = preg_replace_callback(
		"/<p[^>]*>(\s*(?:<span[^>]*font-size:\s*1[3456]pt[^>]*>)?\s*<strong>\s*(?:<span[^>]*font-size:\s*1[3456]pt[^>]*>)?\s*([^<]{3,80}?)\s*(?:<\/span>)?\s*<\/strong>\s*(?:<\/span>)?\s*)<\/p>/i",
		function ($m) {
			$title = trim(strip_tags($m[2]));
			if (str_ends_with($title, '.') && str_word_count($title) > 6) {
				return $m[0];
			}
			$id = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $title));
			$id = trim($id, '-');
			return "<h2 id=\"{$id}\">{$title}</h2>";
		},
		$content_html
	);

	$toc = [];
	if (preg_match_all('/<h([23])([^>]*)>(.*?)<\/h\1>/is', $content_html, $matches, PREG_SET_ORDER)) {
		foreach ($matches as $m) {
			$tag = $m[1];
			$attrs = $m[2];
			$title_html = $m[3];
			// decode entities (e.g. &rsquo;) left over from strip_tags() so htmlspecialchars() on
			// the template side doesn't double-encode them into literal "&rsquo;" text on the page
			$title_plain = trim(html_entity_decode(strip_tags($title_html), ENT_QUOTES, 'UTF-8'));
			if ($title_plain === '')
				continue;

			// Extract or generate ID
			if (preg_match('/id=[\'"]([^\'"]+)[\'"]/i', $attrs, $id_m)) {
				$h_id = $id_m[1];
			} else {
				$h_id = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $title_plain));
				$h_id = trim($h_id, '-');
				$orig_h = $m[0];
				$new_h = "<h{$tag} id=\"{$h_id}\"{$attrs}>{$title_html}</h{$tag}>";
				$content_html = str_replace($orig_h, $new_h, $content_html);
			}

			$toc[] = [
				'id' => $h_id,
				'title' => $title_plain,
				'level' => (int) $tag,
			];
		}
	}

	// Previous & Next articles
	$prev = db_row(
		"SELECT blog_id, blog_heading, blog_slug, blog_posted_on, blog_thumb_img 
			FROM tbl_blog 
			WHERE is_active = '1' AND (blog_posted_on < ? OR (blog_posted_on = ? AND blog_id < ?)) 
			ORDER BY blog_posted_on DESC, blog_id DESC LIMIT 1",
		[$blog['blog_posted_on'], $blog['blog_posted_on'], $id]
	);
	$next = db_row(
		"SELECT blog_id, blog_heading, blog_slug, blog_posted_on, blog_thumb_img 
			FROM tbl_blog 
			WHERE is_active = '1' AND (blog_posted_on > ? OR (blog_posted_on = ? AND blog_id > ?)) 
			ORDER BY blog_posted_on ASC, blog_id ASC LIMIT 1",
		[$blog['blog_posted_on'], $blog['blog_posted_on'], $id]
	);

	// Related articles (3 latest active blogs, excluding current)
	$related_rows = db_all(
		"SELECT blog_id, blog_heading, blog_slug, blog_thumb_img, blog_thumb_img_alt, 
					blog_short_descp, blog_long_descp, blog_posted_on 
			FROM tbl_blog 
			WHERE is_active = '1' AND blog_id != ? 
			ORDER BY blog_posted_on DESC, blog_id DESC LIMIT 3",
		[$id]
	);
	$related = [];
	foreach ($related_rows as $r) {
		$r_slug = trim((string) $r['blog_slug']);
		$r_cat = blog_category($r);
		$r_words = str_word_count(strip_tags((string) ($r['blog_long_descp'] ?: $r['blog_short_descp'])));
		$r_mins = max(2, min(10, (int) round($r_words / 200)));
		$r_ts = strtotime($r['blog_posted_on']) ?: time();

		$related[] = [
			'id' => (int) $r['blog_id'],
			'heading' => trim((string) $r['blog_heading']),
			'slug' => $r_slug,
			'url' => BASE_URL . 'our-blogs/' . $r_slug,
			'category' => $r_cat,
			'thumb_img' => !empty($r['blog_thumb_img'])
				? BASE_URL_IMG . 'blog/thumb/' . $r['blog_thumb_img']
				: BASE_URL_IMG . 'blog/inner/blog_inner_img_6070_dubai-real-estate-img.jpg',
			'thumb_alt' => trim((string) $r['blog_thumb_img_alt']) ?: trim((string) $r['blog_heading']),
			'date_formatted' => date('M d, Y', $r_ts),
			'read_time' => $r_mins . ' min read',
		];
	}

	$meta_tags = [
		'meta_title' => $blog['meta_title'] ?: ($heading . ' | DRE Homes'),
		'meta_keyword' => $blog['meta_keyword'] ?: '',
		'meta_description' => $blog['meta_description'] ?: trim(strip_tags((string) $blog['blog_short_descp'])),
		'meta_tags' => $blog['meta_tags'] ?: '',
		'meta_og_img' => $inner_img,
	];

	return [
		'blog' => $blog,
		'id' => $id,
		'heading' => $heading,
		'slug' => $clean_slug,
		'url' => $current_url,
		'category' => $cat,
		'date_formatted' => $date_formatted,
		'read_time_mins' => $read_mins,
		'read_time' => $read_mins . ' min read',
		'inner_img' => $inner_img,
		'thumb_img' => $thumb_img,
		'inner_alt' => trim((string) $blog['blog_inner_img_alt']) ?: $heading,
		'short_descp' => trim((string) $blog['blog_short_descp']),
		'content_html' => $content_html,
		'toc' => $toc,
		'prev' => $prev ? [
			'heading' => trim((string) $prev['blog_heading']),
			'slug' => trim((string) $prev['blog_slug']),
			'url' => BASE_URL . 'our-blogs/' . trim((string) $prev['blog_slug']),
		] : null,
		'next' => $next ? [
			'heading' => trim((string) $next['blog_heading']),
			'slug' => trim((string) $next['blog_slug']),
			'url' => BASE_URL . 'our-blogs/' . trim((string) $next['blog_slug']),
		] : null,
		'related' => $related,
		'meta_tags' => $meta_tags,
	];
}

/**
 * Helper to convert uppercase or mixed legal title to clean Title Case.
 */
function title_case_legal($str)
{
	$str = html_entity_decode((string) $str, ENT_QUOTES, 'UTF-8');
	$str = trim(trim($str), ':');
	if (strtoupper($str) === $str) {
		$str = ucwords(strtolower($str));
	}
	$small_words = ['and', 'of', 'to', 'this', 'your', 'in', 'for', 'on', 'a', 'an', 'the'];
	$words = explode(' ', $str);
	foreach ($words as $i => $w) {
		if ($i > 0 && in_array(strtolower($w), $small_words, true)) {
			$words[$i] = strtolower($w);
		} else {
			$words[$i] = ucfirst($w);
		}
	}
	return implode(' ', $words);
}

/**
 * Generates URL slug for legal section anchor.
 */
function slugify_legal($text)
{
	$text = html_entity_decode((string) $text, ENT_QUOTES, 'UTF-8');
	$text = strtolower(trim($text));
	$text = preg_replace('/[^a-z0-9]+/i', '-', $text);
	return trim($text, '-');
}

/**
 * Transforms raw HTML from admin TinyMCE into luxury UI sections,
 * extracting table of contents (TOC), section counts, and reading time.
 */
function process_legal_html($raw_html, $type = 'privacy')
{
	$main_headings_privacy = [
		'INTERPRETATIONS AND DEFINITIONS',
		'WEBSITE CONTENT OVERVIEW',
		'TYPES OF DATA COLLECTED',
		'RETENTION OF YOUR PERSONAL DATA',
		'DISCLOSURE OF YOUR PERSONAL DATA',
		'SECURITY OF YOUR PERSONAL DATA',
		'CHILDREN\'S PRIVACY',
		'CHILDREN’S PRIVACY',
		'CHANGES TO THIS PRIVACY POLICY',
		'CONTACT US',
	];

	$main_headings_terms = [
		'Intellectual Property',
		'Property Information',
		'User Obligations',
		'Privacy and Data Collection',
		'Disclaimer of Liability',
		'Links to Third-Party Websites',
		'Modifications to the Terms',
		'Governing Law & Dispute Resolution',
		'Governing Law &amp; Dispute Resolution',
	];

	$known_mains = ($type === 'privacy') ? $main_headings_privacy : $main_headings_terms;
	$known_normalized = array_map(function ($h) {
		return strtoupper(trim(preg_replace('/[^a-zA-Z0-9]/', '', html_entity_decode($h, ENT_QUOTES, 'UTF-8'))));
	}, $known_mains);

	$clean_html = trim((string) $raw_html);
	$clean_html = preg_replace('/<p[^>]*>(?:\s|&nbsp;|<br\s*\/?>)*<\/p>/i', '', $clean_html);

	preg_match_all('/<(p|ul|ol|h[1-6]|dl|div)[^>]*>.*?<\/\\1>/is', $clean_html, $blocks);

	$sections = [];
	$current_section = null;
	$intro_html = '';
	$sec_num = 0;

	foreach ($blocks[0] as $block) {
		$is_heading = false;
		$heading_text = '';

		if (preg_match('/^<h[1-6][^>]*>(.*?)<\/h[1-6]>$/is', $block, $hm)) {
			$is_heading = true;
			$heading_text = trim(strip_tags($hm[1]));
		} elseif (preg_match('/^<p[^>]*>\s*<(?:strong|b)[^>]*>(.*?)<\/(?:strong|b)>\s*<\/p>$/is', $block, $pm)) {
			$txt = trim(strip_tags($pm[1]));
			if (mb_strlen($txt) < 80 && !preg_match('/\.\s*$/', $txt)) {
				$is_heading = true;
				$heading_text = $txt;
			}
		}

		if ($is_heading) {
			$norm = strtoupper(trim(preg_replace('/[^a-zA-Z0-9]/', '', html_entity_decode($heading_text, ENT_QUOTES, 'UTF-8'))));
			$is_main = in_array($norm, $known_normalized, true);

			if ($is_main) {
				if ($current_section !== null) {
					$sections[] = $current_section;
				}
				$sec_num++;
				$title = title_case_legal($heading_text);
				$slug = slugify_legal($title);
				$current_section = [
					'num' => $sec_num,
					'title' => $title,
					'slug' => $slug,
					'blocks' => [],
				];
				continue;
			} else {
				$sub_title = title_case_legal($heading_text);
				if ($current_section !== null) {
					$current_section['blocks'][] = '<h3>' . $sub_title . '</h3>';
				} else {
					$intro_html .= '<h3>' . $sub_title . '</h3>';
				}
				continue;
			}
		}

		// Style lists
		if (stripos($block, '<ul') === 0) {
			$block = preg_replace('/<ul[^>]*>/i', '<ul class="lg-ul">', $block);
			$block = preg_replace('/<li[^>]*>/i', '<li>', $block);
		}

		if ($current_section !== null) {
			$current_section['blocks'][] = $block;
		} else {
			$intro_html .= $block;
		}
	}

	if ($current_section !== null) {
		$sections[] = $current_section;
	}

	$rendered = '';
	if ($intro_html) {
		$intro_html = preg_replace('/^<p(?:\s+[^>]*)?>/i', '<p class="lg-intro">', trim($intro_html));
		$rendered .= $intro_html . "\n";
	}

	$toc = [];
	foreach ($sections as $s) {
		$num_str = sprintf('%02d', $s['num']);
		$toc[] = [
			'num' => $s['num'],
			'num_str' => $num_str,
			'title' => $s['title'],
			'slug' => $s['slug'],
		];

		$safe_title = htmlspecialchars($s['title'], ENT_QUOTES, 'UTF-8');
		$rendered .= "<section class=\"lg-sec\" id=\"{$s['slug']}\">\n";
		$rendered .= "  <h2>\n";
		$rendered .= "    <span class=\"lg-n\">{$num_str}</span>{$safe_title}<button\n";
		$rendered .= "      class=\"lg-link\"\n";
		$rendered .= "      type=\"button\"\n";
		$rendered .= "      data-id=\"{$s['slug']}\"\n";
		$rendered .= "      aria-label=\"Copy link to {$safe_title}\"\n";
		$rendered .= "    >\n";
		$rendered .= "      #\n";
		$rendered .= "    </button>\n";
		$rendered .= "  </h2>\n";

		$in_dl = false;
		$dl_html = '';

		foreach ($s['blocks'] as $b) {
			if (preg_match('/^<p[^>]*>\s*<strong[^>]*>(?:&ldquo;|&quot;|“)(.*?)(?:&rdquo;|&quot;|”)<\/strong>\s*(.*?)<\/p>$/is', $b, $dm)) {
				if (!$in_dl) {
					$in_dl = true;
					$dl_html = "  <dl class=\"lg-defs\">\n";
				}
				$term = htmlspecialchars(trim(strip_tags($dm[1])));
				$def = trim($dm[2]);
				$dl_html .= "    <div class=\"glass\">\n";
				$dl_html .= "      <dt>&ldquo;{$term}&rdquo;</dt>\n";
				$dl_html .= "      <dd>{$def}</dd>\n";
				$dl_html .= "    </div>\n";
			} else {
				if ($in_dl) {
					$in_dl = false;
					$dl_html .= "  </dl>\n";
					$rendered .= $dl_html;
					$dl_html = '';
				}
				$rendered .= "  " . $b . "\n";
			}
		}
		if ($in_dl) {
			$dl_html .= "  </dl>\n";
			$rendered .= $dl_html;
		}

		$rendered .= "</section>\n";
	}

	$word_count = str_word_count(strip_tags($rendered));
	$reading_time = max(1, (int) ceil($word_count / 200));

	return [
		'toc' => $toc,
		'content' => $rendered,
		'section_count' => count($sections),
		'reading_time' => $reading_time,
	];
}

/**
 * Loads dynamic legal page data (Privacy Policy or Terms & Conditions)
 * from tbl_privacy_policy (privacy_policy_id = 1) and tbl_tags.
 *
 * @param string $type 'privacy' or 'terms'
 * @return array
 */
function get_legal_page_data($type = 'privacy')
{
	$type = ($type === 'terms') ? 'terms' : 'privacy';
	$is_privacy = ($type === 'privacy');

	$legal = db_row("SELECT * FROM tbl_privacy_policy WHERE is_active = '1' ORDER BY privacy_policy_id ASC LIMIT 1");
	if (!$legal) {
		$legal = db_row("SELECT * FROM tbl_privacy_policy ORDER BY privacy_policy_id ASC LIMIT 1") ?: [];
	}

	// Hero background image
	$banner_img = '';
	if (!empty($legal['privacy_policy_img'])) {
		$banner_img = BASE_URL_IMG . 'privacy-policy/' . $legal['privacy_policy_img'];
	} else {
		$banner_img = asset_url('images/bg/privacy-policy-bg.jpg');
	}

	// Headings and content based on type
	if ($is_privacy) {
		$heading = trim((string) ($legal['privacy_policy_heading'] ?: 'Privacy Policy'));
		$content_heading = trim((string) ($legal['privacy_policy_content_heading'] ?: 'Privacy Policy'));
		$raw_descp = (string) ($legal['privacy_policy_descp'] ?? '');
		$page_id = 30; // tbl_tags page_id for Privacy Policy
		$tag_id = 29;
		$other_tab_title = 'Terms & Conditions';
		$other_tab_slug = 'terms-conditions';
		$heading_html = 'Privacy <em class="gold-text">Policy</em>';
	} else {
		$heading = trim((string) ($legal['terms_heading'] ?: 'Terms & Conditions'));
		$content_heading = $heading;
		$raw_descp = (string) ($legal['terms_descp'] ?? '');
		$page_id = 39; // tbl_tags page_id for Terms & Conditions
		$tag_id = 38;
		$other_tab_title = 'Privacy Policy';
		$other_tab_slug = 'privacy-policy';
		$heading_html = 'Terms <em class="gold-text">&amp; Conditions</em>';
	}

	// SEO Meta tags from tbl_tags
	$meta = db_row("SELECT * FROM tbl_tags WHERE page_id = ? AND is_active = 1 LIMIT 1", [$page_id]);
	if (!$meta) {
		$meta = db_row("SELECT * FROM tbl_tags WHERE id = ? LIMIT 1", [$tag_id]) ?: [];
	}

	$meta_tags = [
		'meta_title' => $meta['meta_title'] ?? ($heading . ' — DRE Homes'),
		'meta_keyword' => $meta['meta_keyword'] ?? '',
		'meta_description' => $meta['meta_description'] ?? 'DRE Homes Real Estate — an award-winning Dubai property brokerage.',
		'meta_tags' => $meta['meta_tags'] ?? '',
		'meta_og_img' => $meta['meta_og_img'] ?? $banner_img,
	];

	// Process legal HTML into TOC and structured document sections
	$processed = process_legal_html($raw_descp, $type);

	return [
		'type' => $type,
		'is_privacy' => $is_privacy,
		'heading' => $heading,
		'heading_html' => $heading_html,
		'content_heading' => $content_heading,
		'banner_img' => $banner_img,
		'toc' => $processed['toc'],
		'content_html' => $processed['content'],
		'section_count' => $processed['section_count'],
		'reading_time' => $processed['reading_time'],
		'other_tab_title' => $other_tab_title,
		'other_tab_slug' => $other_tab_slug,
		'meta_tags' => $meta_tags,
	];
}

/**
 * Maps service heading to a crisp line-art SVG icon.
 */
function get_service_svg_icon($heading, $fa_icon = '')
{
	$key = strtolower(trim((string) $heading));
	if (strpos($key, 'free') !== false || strpos($key, 'system') !== false) {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l3-8 4 16 3-8h4"></path></svg>';
	}
	if (strpos($key, 'location') !== false) {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="M3 12h18M12 3a14 14 0 010 18M12 3a14 14 0 000 18"></path></svg>';
	}
	if (strpos($key, 'amenit') !== false) {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.6 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z"></path></svg>';
	}
	if (strpos($key, 'safe') !== false) {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6z"></path><path d="M9 12l2 2 4-4"></path></svg>';
	}
	if (strpos($key, 'harmony') !== false || strpos($key, 'commun') !== false) {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"></circle><circle cx="17" cy="9" r="2.5"></circle><path d="M2 21a7 7 0 0114 0M15 15a5 5 0 017 5"></path></svg>';
	}
	if (strpos($key, 'health') !== false) {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="4"></rect><path d="M12 8v8M8 12h8"></path></svg>';
	}
	if (strpos($key, 'tax') !== false) {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="M8 16L16 8"></path><circle cx="9" cy="9" r="1.2"></circle><circle cx="15" cy="15" r="1.2"></circle></svg>';
	}
	if (strpos($key, 'currency') !== false || strpos($key, 'stable') !== false) {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="7" rx="7" ry="3"></ellipse><path d="M5 7v5c0 1.7 3.1 3 7 3s7-1.3 7-3V7M5 12v5c0 1.7 3.1 3 7 3s7-1.3 7-3v-5"></path></svg>';
	}
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="M12 8v8M8 12h8"></path></svg>';
}

/**
 * Loads dynamic Golden Visa page data:
 * - Content from tbl_golden_visa_content (edit-golden-visa-content.php)
 * - Services from tbl_services (manage-services.php)
 * - Facilities from tbl_facilities (manage-facilities.php)
 * - Qualifying properties from tbl_proj (Price >= 2M AED)
 * - SEO tags from tbl_tags (edit-tags.php, page_id = 22)
 */
function get_golden_visa_page_data()
{
	// 1. Content from tbl_golden_visa_content
	$content = db_row("SELECT * FROM tbl_golden_visa_content WHERE gold_visa_cont_id = 1 AND is_active = 1 LIMIT 1");
	if (!$content) {
		$content = db_row("SELECT * FROM tbl_golden_visa_content WHERE gold_visa_cont_id = 1 LIMIT 1") ?: [];
	}

	$banner_img = '';
	if (!empty($content['gold_visa_cont_img'])) {
		$banner_img = BASE_URL_IMG . 'golden-visa/' . $content['gold_visa_cont_img'];
	} else {
		$banner_img = asset_url('images/bg/golden-visa-bg.jpg');
	}

	$title = trim((string) ($content['gold_visa_cont_title'] ?: 'Golden Visa'));
	$heading = trim((string) ($content['gold_visa_cont_heading'] ?: 'Secure Your Dubai Golden Visa Through Property Investment'));
	$sub_heading = trim((string) ($content['gold_visa_cont_sub_heading'] ?: 'Invest in premium properties in Dubai and become eligible for the prestigious Golden Visa. Fill out the form below to get started and learn more about this exclusive opportunity.'));
	$body_text = trim((string) ($content['gold_visa_cont_text'] ?? ''));

	// 2. SEO Meta tags from tbl_tags (page_id = 22 or id = 21)
	$meta = db_row("SELECT * FROM tbl_tags WHERE page_id = 22 AND is_active = 1 LIMIT 1");
	if (!$meta) {
		$meta = db_row("SELECT * FROM tbl_tags WHERE id = 21 LIMIT 1") ?: [];
	}

	$meta_tags = [
		'meta_title' => $meta['meta_title'] ?? 'Golden Visa | DRE Real Estate | Dubai | Buy, Sell or Rent Property',
		'meta_keyword' => $meta['meta_keyword'] ?? 'Golden Visa',
		'meta_description' => $meta['meta_description'] ?? 'Secure your Dubai Golden Visa through property investment.',
		'meta_tags' => $meta['meta_tags'] ?? '',
		'meta_og_img' => !empty($meta['meta_og_img']) ? $meta['meta_og_img'] : $banner_img,
	];

	// 3. Reasons / Services from tbl_services (manage-services.php)
	$services_rows = db_all("SELECT serv_id, serv_heading, serv_fa_icon, serv_descp FROM tbl_services WHERE is_active = 1 ORDER BY serv_id DESC");
	$services = [];
	foreach ($services_rows as $i => $s) {
		$num_str = sprintf('%02d', $i + 1);
		$title_raw = trim((string) $s['serv_heading']);
		$title_formatted = ucwords(strtolower($title_raw));
		$descp_raw = trim(strip_tags((string) $s['serv_descp']));

		$services[] = [
			'id' => (int) $s['serv_id'],
			'num_str' => $num_str,
			'heading' => $title_formatted,
			'icon' => $s['serv_fa_icon'],
			'svg_icon' => get_service_svg_icon($title_formatted, $s['serv_fa_icon']),
			'text' => $descp_raw,
		];
	}

	// 4. Facilities from tbl_facilities (manage-facilities.php)
	$fac_rows = db_all("SELECT fac_id, fac_heading, fac_img, fac_img_alt_tag FROM tbl_facilities WHERE is_active = 1 ORDER BY fac_id ASC");
	$facilities = [];
	foreach ($fac_rows as $f) {
		$facilities[] = [
			'id' => (int) $f['fac_id'],
			'heading' => trim((string) $f['fac_heading']),
			'alt' => trim((string) $f['fac_img_alt_tag']) ?: trim((string) $f['fac_heading']),
			'image' => BASE_URL_IMG . 'facilities/' . $f['fac_img'],
		];
	}

	// 5. Qualifying Properties from tbl_proj (Price >= 2M AED)
	$proj_rows = db_all("SELECT tp.prj_id, tp.proj_name, tp.proj_name_on_card, tp.proj_slug, tp.proj_price, tp.proj_start_price, tp.prj_thumb_img,
								td.dev_heading, tc.comm_heading, tp.proj_location
							FROM tbl_proj tp
							LEFT JOIN tbl_developer td ON tp.prj_dev_id = td.dev_id
							LEFT JOIN tbl_community tc ON tp.prj_comm_id = tc.comm_id
							WHERE tp.is_active = 1 AND (tp.proj_price >= 2000000 OR tp.proj_start_price >= 2000000)
							ORDER BY FIELD(tp.proj_slug, 'seacliff-by-imtiaz', 'fior-1-at-rashid-yachts-and-marina', 'the-wilds-residences', 'marea-residences-at-dubai-islands', 'cheval-residences-at-dubai-islands', 'antigua-damac-islands-2') DESC, tp.prj_id DESC
							LIMIT 6");
	$qualifying_homes = [];
	foreach ($proj_rows as $p) {
		$price = (float) ($p['proj_start_price'] ?: $p['proj_price']);
		$p_slug = trim((string) $p['proj_slug']);
		$name = trim((string) ($p['proj_name_on_card'] ?: explode('|', explode('—', $p['proj_name'])[0])[0]));

		// Thumbnail handling: prj_thumb_img can be comma-separated list
		$thumb_file = trim(explode(',', (string) $p['prj_thumb_img'])[0]);
		$thumb_url = !empty($thumb_file) ? BASE_URL_IMG . 'project/thumb/' . $thumb_file : '';

		$qualifying_homes[] = [
			'id' => (int) $p['prj_id'],
			'name' => $name,
			'slug' => $p_slug,
			'url' => BASE_URL . 'property/' . $p_slug,
			'developer' => trim((string) $p['dev_heading']),
			'location' => trim((string) ($p['comm_heading'] ?: $p['proj_location'] ?: 'Dubai')),
			'price_formatted' => 'AED ' . number_format($price),
			'thumb' => $thumb_url,
		];
	}

	return [
		'title' => $title,
		'heading' => $heading,
		'sub_heading' => $sub_heading,
		'body_text' => $body_text,
		'banner_img' => $banner_img,
		'meta_tags' => $meta_tags,
		'services' => $services,
		'facilities' => $facilities,
		'qualifying_homes' => $qualifying_homes,
	];
}

/**
 * Get dynamic data for Mortgage Advisory page:
 * - Content from tbl_mortgage_content (edit-mortgage-content.php)
 * - Banks from tbl_mortg_bank (manage-bank.php)
 * - Primary service details from tbl_service_section (edit-service-section.php?edit=NA==, id = 4)
 * - Content from tbl_mortgage_content (manage-mortgage.php)
 * - Lenders from tbl_mortg_bank (manage-bank.php)
 * - Advisor steps from tbl_mortgage_advisor (manage-advisor.php)
 * - Calculator types from tbl_mortgage_taxes (manage-taxes.php)
 */
function get_mortgage_advisory_page_data()
{
	// 0. Primary Service Section from tbl_service_section (id = 4, edit-service-section.php?edit=NA==)
	$service = db_row("SELECT * FROM tbl_service_section WHERE serv_sec_id = 4 AND is_active = '1' LIMIT 1");
	if (!$service) {
		$service = db_row("SELECT * FROM tbl_service_section WHERE serv_sec_id = 4 LIMIT 1") ?: [];
	}

	// 1. Content from tbl_mortgage_content
	$content = db_row("SELECT * FROM tbl_mortgage_content WHERE mortg_cont_id = 1 AND is_active = 1 LIMIT 1");
	if (!$content) {
		$content = db_row("SELECT * FROM tbl_mortgage_content WHERE mortg_cont_id = 1 LIMIT 1") ?: [];
	}

	$banner_img = '';
	if (!empty($service['meta_og_img']) && is_file(__DIR__ . '/../admin_nsrdwsc/assets/media/meta/' . $service['meta_og_img'])) {
		$banner_img = BASE_URL_IMG . 'meta/' . rawurlencode($service['meta_og_img']);
	} elseif (!empty($content['mortg_bg_img']) && is_file(__DIR__ . '/../admin_nsrdwsc/assets/media/mortgage/' . $content['mortg_bg_img'])) {
		$banner_img = BASE_URL_IMG . 'mortgage/' . rawurlencode($content['mortg_bg_img']);
	} else {
		$banner_img = BASE_URL . 'images/bg/2.jpg';
	}

	$fav_img = '';
	if (!empty($content['mortg_fav_img'])) {
		$fav_img = BASE_URL_IMG . 'mortgage/' . $content['mortg_fav_img'];
	}

	$name = !empty($service['serv_sec_name']) ? trim($service['serv_sec_name']) : 'Mortgage Advisory';
	$heading = trim((string) ($content['mortg_cont_heading'] ?: 'Get Mortgage in Dubai & The UAE'));
	$sub_heading = trim((string) ($content['mortg_cont_sub_heading'] ?: 'The right mortgage for your dream home in Dubai — compared, negotiated and handled for you by advisors who work with the banks every day.'));
	$fav_cont = trim((string) ($content['mortg_fav_cont'] ?: 'More Than 20 Partner Banks To Get You The Best Mortgage'));
	$fav_alt = trim((string) ($content['mortg_fav_img_alt'] ?: 'Partner Banks'));
	$frm_heading = trim((string) ($content['mortg_frm_heading'] ?: 'Apply for a mortgage'));
	$frm_sub_heading = trim((string) ($content['mortg_frm_sub_heading'] ?: 'Find Out How Much You Can Borrow in Minutes'));
	$adv_heading = trim((string) ($content['mortg_adv_heading'] ?: "From first call to keys"));
	$bank_heading = trim((string) ($content['mortg_bank_heading'] ?: 'We work with more than 20 different lenders to get you the best mortgage'));

	// 2. SEO Meta tags from tbl_service_section (id = 4)
	$meta_title = !empty($service['meta_title']) ? trim($service['meta_title']) : ($name . ' | DRE Homes');
	$meta_description = !empty($service['meta_description']) ? trim($service['meta_description']) : 'Compare, negotiate and secure the right mortgage for your property in Dubai with DRE Homes — working with 40+ banks and financial institutions.';
	$meta_keyword = !empty($service['meta_keyword']) ? trim($service['meta_keyword']) : 'Mortgage Advisory, Mortgage Calculator, Dubai Home Loan, UAE mortgage broker, buy property mortgage Dubai';

	$meta_tags = [
		'meta_title' => $meta_title,
		'meta_keyword' => $meta_keyword,
		'meta_description' => $meta_description,
		'meta_og_img' => !empty($service['meta_og_img']) ? (BASE_URL_IMG . 'meta/' . rawurlencode($service['meta_og_img'])) : $banner_img,
	];

	// Other services for bottom grid
	$other_rows = db_all("SELECT serv_sec_id, serv_sec_name, serv_sec_slug FROM tbl_service_section WHERE is_active = '1' AND serv_sec_id != 4 ORDER BY serv_sec_id ASC");
	$other_services = [];
	foreach ($other_rows as $row) {
		$slug = trim((string) $row['serv_sec_slug']);
		$page_target = $slug === 'property-and-investment-consultancy' ? 'property-investment-consultancy' : $slug;
		$other_services[] = [
			'id' => (int) $row['serv_sec_id'],
			'name' => trim((string) $row['serv_sec_name']),
			'slug' => $slug,
			'url' => page_link($page_target, 'services/' . $slug),
		];
	}

	// 3. Banks from tbl_mortg_bank (manage-bank.php)
	$bank_rows = db_all("SELECT mortg_bank_id, mortg_bank_img, mortg_bank_img_alt FROM tbl_mortg_bank WHERE is_active = 1 ORDER BY mortg_bank_id ASC");
	$banks = [];
	foreach ($bank_rows as $b) {
		$banks[] = [
			'id' => (int) $b['mortg_bank_id'],
			'name' => trim((string) $b['mortg_bank_img_alt']),
			'alt' => trim((string) $b['mortg_bank_img_alt']) ?: 'Partner Bank',
			'logo' => BASE_URL_IMG . 'mortgage/' . $b['mortg_bank_img'],
		];
	}

	// 4. Advisor Steps from tbl_mortgage_advisor (manage-advisor.php)
	$advisor_rows = db_all("SELECT mortg_adv_id, mortg_adv_heading, mortg_adv_content FROM tbl_mortgage_advisor WHERE is_active = 1 ORDER BY mortg_adv_id ASC");
	$advisor_steps = [];
	foreach ($advisor_rows as $i => $a) {
		$step_num = $i + 1;
		$title = trim((string) $a['mortg_adv_heading']);
		$desc = trim(strip_tags((string) $a['mortg_adv_content']));

		$advisor_steps[] = [
			'id' => (int) $a['mortg_adv_id'],
			'step_num' => $step_num,
			'step_label' => 'Step ' . $step_num,
			'heading' => $title,
			'text' => $desc,
			'svg_icon' => get_advisor_step_svg_icon($step_num, $title),
		];
	}

	// 5. Calculator types / taxes from tbl_mortgage_taxes (manage-taxes.php)
	$tax_rows = db_all("SELECT mortg_tax_id, mortg_tax_heading, mortg_tax_sub_heading, mortg_tax_descp FROM tbl_mortgage_taxes WHERE is_active = 1 ORDER BY mortg_tax_id ASC");
	$taxes = [];
	foreach ($tax_rows as $t) {
		$taxes[] = [
			'id' => (int) $t['mortg_tax_id'],
			'heading' => trim((string) $t['mortg_tax_heading']),
			'sub_heading' => trim((string) $t['mortg_tax_sub_heading']),
			'text' => trim(strip_tags((string) $t['mortg_tax_descp'])),
		];
	}

	return [
		'heading' => $heading,
		'sub_heading' => $sub_heading,
		'hero_description' => $sub_heading,
		'service' => $service,
		'name' => $name,
		'content' => $service['serv_sec_content'] ?? '',
		'banner_img' => $banner_img,
		'fav_img' => $fav_img,
		'fav_alt' => $fav_alt,
		'fav_cont' => $fav_cont,
		'frm_heading' => $frm_heading,
		'frm_sub_heading' => $frm_sub_heading,
		'adv_heading' => $adv_heading,
		'bank_heading' => $bank_heading,
		'meta_tags' => $meta_tags,
		'banks' => $banks,
		'advisor_steps' => $advisor_steps,
		'taxes' => $taxes,
		'other_services' => $other_services,
	];
}

/**
 * Data for Mortgage Advisory page (/mortgage-advisory)
 * Admin > Services > Edit Service Section (tbl_service_section, id = 4, edit-service-section.php?edit=NA==)
 */
function get_mortgage_advisory_data()
{
	return get_mortgage_advisory_page_data();
}

/**
 * Returns a modern SVG line-art icon matching the advisor step.
 */
function get_advisor_step_svg_icon($step_num, $heading = '')
{
	$h = strtolower($heading);

	if (str_contains($h, 'understand') || str_contains($h, 'consult') || $step_num === 1) {
		// Consultation / chat
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 01-11.6 7.1L4 20l1-4.6A8 8 0 1121 12z"></path></svg>';
	} elseif (str_contains($h, 'coordinate') || str_contains($h, 'compare') || str_contains($h, 'application') || $step_num === 2) {
		// Compare / documents / balance
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v18M5 21h14M6 7h12M6 7l-3 7a3 3 0 006 0zM18 7l-3 7a3 3 0 006 0z"></path></svg>';
	} elseif (str_contains($h, 'secure') || str_contains($h, 'pre-approval') || str_contains($h, 'valuation') || $step_num === 3) {
		// Shield check / security
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4"></path><path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6z"></path></svg>';
	} else {
		// Key / home / keys
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-7 9 7"></path><path d="M5 10v10h14V10"></path><path d="M10 20v-5h4v5"></path></svg>';
	}
}

/* -------------------------------------------------------------------------
 * Book Valuation Page (book-valuation.php)
 * Reads:
 *   - tbl_book_valuation_content (Admin > Book Valuation > Page Content)
 *   - tbl_book_valuation (Admin > Book Valuation > Valuation Items)
 *   - tbl_tags (Admin > Manage Tags, id=22 / page_id=23)
 * ------------------------------------------------------------------------- */

/**
 * Returns prepared content for the Book Valuation page (banner, headings, SEO tags).
 */
function get_book_valuation_content()
{
	$content = db_row("SELECT * FROM tbl_book_valuation_content WHERE book_val_cont_id = 1 AND is_active = '1' LIMIT 1");
	if (!$content) {
		$content = db_row("SELECT * FROM tbl_book_valuation_content WHERE book_val_cont_id = 1 LIMIT 1") ?: [];
	}

	$banner_img = '';
	if (!empty($content['book_val_cont_img'])) {
		$banner_img = BASE_URL_IMG . 'book-valuation/' . rawurlencode($content['book_val_cont_img']);
	} else {
		$banner_img = BASE_URL . 'images/bg/12.jpg';
	}

	$raw_heading = trim((string) ($content['book_val_cont_heading'] ?? ''));
	if ($raw_heading === '' || strtoupper($raw_heading) === 'BOOK VALUATION') {
		$heading = 'Book your valuation';
	} else {
		$heading = $raw_heading;
	}

	$sub_heading = trim((string) ($content['meta_description'] ?? ''));
	if ($sub_heading === '' || str_starts_with($sub_heading, 'To find out more')) {
		$sub_heading = 'Planning to buy, sell or lease a property? Pick a time that suits you — our customer care team will call you back to confirm.';
	}

	// SEO tags: Admin > Manage Tags (id = 22, page_id = 23 "Book Your Valuation")
	$meta_tags = get_seo_tags(22);
	if (!$meta_tags) {
		$meta_tags = [
			'meta_title' => ($content['meta_title'] ?? '') ?: 'Book Your Valuation | DRE Real Estate | Dubai | Buy, Sell or Rent Property',
			'meta_description' => ($content['meta_description'] ?? '') ?: $sub_heading,
			'meta_keyword' => ($content['meta_keyword'] ?? '') ?: 'Book Your Valuation',
			'meta_og_img' => 'meta_og_img_2227_drehomes-about-us.jpg',
		];
	}

	return [
		'heading' => $heading,
		'heading_html' => gold_last_word($heading),
		'sub_heading' => $sub_heading,
		'banner_img' => $banner_img,
		'meta_tags' => $meta_tags,
	];
}

/**
 * Returns the valuation topic cards and intro text from tbl_book_valuation.
 */
function get_book_valuation_topics()
{
	$rows = db_all("SELECT * FROM tbl_book_valuation WHERE is_active = '1' ORDER BY book_val_id ASC");

	$intro_head = 'What would you like to know?';
	$intro_sub = 'We’re there to guide you.';
	$intro_text = 'Choose what you need — fill out the form and a member of the Customer Care Team will call you. We look forward to hearing from you.';

	$cards = [];
	foreach ($rows as $r) {
		$head = trim((string) $r['book_val_head']);

		// The intro row: "WHAT WOULD YOU LIKE TO KNOW?"
		if (stripos($head, 'what would you like') !== false) {
			$intro_head = $head;
			$paras = text_paragraphs($r['book_val_descp']);
			if ($paras) {
				$intro_text = implode(' ', $paras);
			}
			continue;
		}

		// Clean up paragraphs for card body: omit redundant "Fill up the attached form or call us..." if other paragraphs exist
		$all_paras = text_paragraphs($r['book_val_descp']);
		$clean_paras = array_values(array_filter($all_paras, function ($p) {
			return stripos($p, 'fill up') === false && stripos($p, 'customer care') === false;
		}));
		$paragraphs = $clean_paras ?: $all_paras;

		// Topic button identifier
		$topic = get_valuation_item_topic($head);
		$display_label = ($topic === 'Property Management') ? 'Property Management' : $head;
		$btn_text = 'Book for ' . strtolower($display_label) . ' →';

		$cards[] = [
			'id' => (int) $r['book_val_id'],
			'heading' => $head,
			'paragraphs' => $paragraphs,
			'topic' => $topic,
			'button_text' => $btn_text,
			'svg_icon' => get_valuation_svg_icon($head),
		];
	}

	return [
		'intro_head' => $intro_head,
		'intro_sub' => $intro_sub,
		'intro_text' => $intro_text,
		'cards' => $cards,
	];
}

/**
 * Maps heading to form topic radio value.
 */
function get_valuation_item_topic($heading)
{
	$h = strtolower($heading);
	if (str_contains($h, 'residential')) {
		return 'Residential Sale';
	} elseif (str_contains($h, 'commercial')) {
		return 'Commercial Sale';
	} elseif (str_contains($h, 'property management') || str_contains($h, 'project management')) {
		return 'Property Management';
	} elseif (str_contains($h, 'holiday')) {
		return 'Holiday Homes';
	}
	return trim($heading);
}

/**
 * Modern SVG line-art icon matching the valuation category.
 */
function get_valuation_svg_icon($heading)
{
	$h = strtolower($heading);

	if (str_contains($h, 'residential') || str_contains($h, 'home') || str_contains($h, 'house')) {
		// Home
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-7 9 7"></path><path d="M5 10v10h14V10"></path><path d="M10 20v-5h4v5"></path></svg>';
	} elseif (str_contains($h, 'commercial') || str_contains($h, 'office') || str_contains($h, 'retail') || str_contains($h, 'building')) {
		// Office / building
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="1"></rect><path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2M10 21v-3h4v3"></path></svg>';
	} elseif (str_contains($h, 'management') || str_contains($h, 'project')) {
		// Key / lock
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="15" r="4"></circle><path d="M11 12l9-9M17 6l3 3M15 8l2 2"></path></svg>';
	} elseif (str_contains($h, 'holiday') || str_contains($h, 'vacation')) {
		// Sun
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"></path></svg>';
	} else {
		// General / clipboard check
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4"></path><circle cx="12" cy="12" r="9"></circle></svg>';
	}
}

/**
 * Get dynamic data for Mortgage Calculator page:
 * - Content from tbl_mortgage_content (edit-mortgage-content.php)
 * - Partner bank logos from tbl_mortg_bank (manage-bank.php)
 * - SEO tags from tbl_tags (edit-tags.php, id = 28, page_id = 29)
 */
function get_mortgage_calculator_page_data()
{
	// 1. Content from tbl_mortgage_content
	$content = db_row("SELECT * FROM tbl_mortgage_content WHERE mortg_cont_id = 1 AND is_active = 1 LIMIT 1");
	if (!$content) {
		$content = db_row("SELECT * FROM tbl_mortgage_content WHERE mortg_cont_id = 1 LIMIT 1") ?: [];
	}

	$banner_img = '';
	if (!empty($content['mortg_bg_img'])) {
		$banner_img = BASE_URL_IMG . 'mortgage/' . $content['mortg_bg_img'];
	} else {
		$banner_img = BASE_URL . 'images/bg/2.jpg';
	}

	$eyebrow = trim((string) ($content['mortg_cont_heading'] ?: 'Get Mortgage in Dubai & The UAE'));
	$sub_heading = trim((string) ($content['mortg_cont_sub_heading'] ?: 'Buying or refinancing a property in Dubai and the UAE can be a challenging task. We can provide you with the best mortgage options and ongoing protection for your interests.'));
	$bank_heading = trim((string) ($content['mortg_bank_heading'] ?: 'We work with more than 20 different lenders to get you the best mortgage'));

	// Accentuate "20 different lenders" with gold-text class
	$bank_heading_html = htmlspecialchars($bank_heading, ENT_QUOTES, 'UTF-8');
	if (stripos($bank_heading, '20 different lenders') !== false) {
		$bank_heading_html = str_ireplace('20 different lenders', '<em class="gold-text">20 different lenders</em>', $bank_heading_html);
	}

	// 2. SEO Meta tags from tbl_tags (id = 28, page_id = 29)
	$meta = get_seo_tags(28);
	$meta_tags = [
		'meta_title' => $meta['meta_title'] ?? 'Mortgage Calculator | DRE Real Estate | Dubai | Buy, Sell or Rent Property',
		'meta_keyword' => $meta['meta_keyword'] ?? 'Mortgage Calculator, Dubai Home Loan, UAE Mortgage',
		'meta_description' => (!empty($meta['meta_description']) && $meta['meta_description'] !== 'Mortgage Calculator')
			? $meta['meta_description']
			: $sub_heading,
		'meta_tags' => $meta['meta_tags'] ?? '',
		'meta_og_img' => !empty($meta['meta_og_img']) ? (BASE_URL_IMG . 'tags/' . $meta['meta_og_img']) : $banner_img,
	];

	// 3. Banks from tbl_mortg_bank (manage-bank.php)
	$bank_rows = db_all("SELECT mortg_bank_id, mortg_bank_img, mortg_bank_img_alt FROM tbl_mortg_bank WHERE is_active = 1 ORDER BY mortg_bank_id ASC");
	$banks = [];
	foreach ($bank_rows as $b) {
		$banks[] = [
			'id' => (int) $b['mortg_bank_id'],
			'name' => trim((string) $b['mortg_bank_img_alt']),
			'alt' => trim((string) $b['mortg_bank_img_alt']) ?: 'Partner Bank',
			'logo' => BASE_URL_IMG . 'mortgage/' . $b['mortg_bank_img'],
		];
	}

	return [
		'eyebrow' => $eyebrow,
		'sub_heading' => $sub_heading,
		'banner_img' => $banner_img,
		'bank_heading' => $bank_heading,
		'bank_heading_html' => $bank_heading_html,
		'meta_tags' => $meta_tags,
		'banks' => $banks,
	];
}

/**
 * Get dynamic data for Town Square Team page:
 * - Town Square branch team members from tbl_team (where is_time_square_team = '1' and is_active = '1')
 * - Departments from tbl_team_desg
 * - Branch office details from tbl_footer_info
 * - Awards background and intro text from tbl_team_det
 * - SEO tags from tbl_tags (id = 15)
 */
function get_town_square_team_page_data()
{
	// 1. Team Content & Awards from tbl_team_det
	$team_content = db_row("SELECT * FROM tbl_team_det WHERE is_active = 1 LIMIT 1") ?: [];

	$awards_img = '';
	if (!empty($team_content['team_img'])) {
		$awards_img = BASE_URL_IMG . 'team/' . $team_content['team_img'];
	} else {
		$awards_img = BASE_URL . 'images/why-c.jpg';
	}

	// 2. Branch Contact Details from tbl_footer_info
	$footer_info = db_row("SELECT * FROM tbl_footer_info WHERE is_active = 1 LIMIT 1") ?: [];

	$branch_address = trim((string) ($footer_info['footer_address2'] ?? 'Street Shop 2, Community Center, Town Square Nshama Al Qudra, Dubai, UAE'));
	$branch_address = str_replace('|', ',', $branch_address);
	$branch_address = preg_replace('/\s*,\s*/', ', ', $branch_address);

	$branch_tel1 = trim((string) ($footer_info['footer_contact_number'] ?? '800 37373'));
	$branch_tel2 = trim((string) ($footer_info['footer_contact_number2'] ?? '+971 52 754 3243'));
	$branch_email = trim((string) ($footer_info['footer_email_id'] ?? 'sales@drehomes.com'));

	// 3. Team Members from tbl_team (where is_time_square_team = '1' and is_active = '1')
	$team_rows = db_all(
		"SELECT t.team_id, t.team_name, t.team_desg, t.team_desg_id, t.team_img, t.team_slug, d.team_desg_name, d.order_no
			FROM tbl_team t
			LEFT JOIN tbl_team_desg d ON d.team_desg_id = t.team_desg_id
			WHERE t.is_time_square_team = '1' AND t.is_active = '1'
			ORDER BY d.order_no IS NULL, d.order_no ASC, t.order_no IS NULL, t.order_no ASC, t.team_id ASC"
	);

	$members = [];
	$dept_counts = [];
	foreach ($team_rows as $t) {
		$d_id = (int) $t['team_desg_id'];
		$dept_counts[$d_id] = ($dept_counts[$d_id] ?? 0) + 1;

		$slug = trim((string) $t['team_slug']);
		$link = $slug !== '' ? (BASE_URL . 'our-team/' . rawurlencode($slug)) : '#';

		$members[] = [
			'id' => (int) $t['team_id'],
			'name' => trim((string) $t['team_name']),
			'role' => trim((string) $t['team_desg']),
			'department_id' => $d_id,
			'department_name' => trim((string) $t['team_desg_name']),
			'slug' => $slug,
			'link' => $link,
			'img' => BASE_URL_IMG . 'team/' . rawurlencode($t['team_img']),
		];
	}

	// 4. Distinct Departments for Filter Tabs
	$dept_rows = db_all(
		"SELECT DISTINCT d.team_desg_id, d.team_desg_name, d.order_no
			FROM tbl_team t
			INNER JOIN tbl_team_desg d ON d.team_desg_id = t.team_desg_id
			WHERE t.is_time_square_team = '1' AND t.is_active = '1' AND d.is_active = '1'
			ORDER BY d.order_no IS NULL, d.order_no ASC, d.team_desg_name ASC"
	);

	$departments = [];
	foreach ($dept_rows as $d) {
		$d_id = (int) $d['team_desg_id'];
		$departments[] = [
			'id' => $d_id,
			'name' => trim((string) $d['team_desg_name']),
			'count' => $dept_counts[$d_id] ?? 0,
		];
	}

	// 5. SEO Meta tags from tbl_tags (id = 15)
	$meta = get_seo_tags(15);
	$meta_tags = [
		'meta_title' => 'Town Square Team | DRE Real Estate | Dubai | Buy, Sell or Rent Property',
		'meta_keyword' => 'Town Square Team, DRE Real Estate, Dubai Real Estate Agents, Town Square Dubai',
		'meta_description' => 'Every member of our team brings a unique blend of skill, passion, and dedication — working together to deliver excellence in real estate.',
		'meta_tags' => $meta['meta_tags'] ?? '',
		'meta_og_img' => BASE_URL . 'images/town-square-office.jpg',
	];

	return [
		'meta_tags' => $meta_tags,
		'hero_banner' => BASE_URL . 'images/town-square-office.jpg',
		'branch_office_img' => BASE_URL . 'images/town-square-office.jpg',
		'branch_address' => $branch_address,
		'branch_tel1' => $branch_tel1,
		'branch_tel2' => $branch_tel2,
		'branch_email' => $branch_email,
		'awards_img' => $awards_img,
		'total_members' => count($members),
		'total_departments' => count($departments),
		'departments' => $departments,
		'members' => $members,
	];
}

/* ---- Bank Account Opening ---- */
/**
 * Data for Bank Account Opening service page (/bank-account-opening)
 * Admin > Services > Edit Service Section (tbl_service_section, id = 7, edit-service-section.php?edit=Nw==)
 */
function get_bank_account_opening_data()
{
	$service = db_row("SELECT * FROM tbl_service_section WHERE serv_sec_id = 7 AND is_active = '1' LIMIT 1");
	if (!$service) {
		$service = db_row("SELECT * FROM tbl_service_section WHERE serv_sec_id = 7 LIMIT 1") ?: [];
	}

	$banner_img = '';
	if (!empty($service['meta_og_img']) && is_file(__DIR__ . '/../admin_nsrdwsc/assets/media/meta/' . $service['meta_og_img'])) {
		$banner_img = BASE_URL_IMG . 'meta/' . rawurlencode($service['meta_og_img']);
	} else {
		$banner_img = BASE_URL . 'images/bg/6.jpg';
	}

	$name = !empty($service['serv_sec_name']) ? trim($service['serv_sec_name']) : 'Bank Account Opening';
	$meta_title = !empty($service['meta_title']) ? trim($service['meta_title']) : ($name . ' | DRE Homes');
	$meta_description = !empty($service['meta_description']) ? trim($service['meta_description']) : 'How to open a bank account in the UAE — a simple guide for citizens, residents and non-residents.';
	$meta_keyword = !empty($service['meta_keyword']) ? trim($service['meta_keyword']) : 'Bank Account Opening, UAE bank account, open bank account Dubai';
	// Admin > Services > Edit Service Section > Hero description. Falls back to the meta description until set.
	$hero_description = trim((string) ($service['serv_sec_hero_desc'] ?? '')) ?: $meta_description;

	// Other services for bottom grid
	$other_rows = db_all("SELECT serv_sec_id, serv_sec_name, serv_sec_slug FROM tbl_service_section WHERE is_active = '1' AND serv_sec_id != 7 ORDER BY serv_sec_id ASC");
	$other_services = [];
	foreach ($other_rows as $row) {
		$slug = trim((string) $row['serv_sec_slug']);
		$page_target = $slug === 'property-and-investment-consultancy' ? 'property-investment-consultancy' : $slug;
		$other_services[] = [
			'id' => (int) $row['serv_sec_id'],
			'name' => trim((string) $row['serv_sec_name']),
			'slug' => $slug,
			'url' => page_link($page_target, 'services/' . $slug),
		];
	}

	return [
		'service' => $service,
		'name' => $name,
		'banner_img' => $banner_img,
		'hero_description' => $hero_description,
		'meta_tags' => [
			'meta_title' => $meta_title,
			'meta_description' => $meta_description,
			'meta_keyword' => $meta_keyword,
			'meta_og_img' => !empty($service['meta_og_img']) ? (BASE_URL_IMG . 'meta/' . rawurlencode($service['meta_og_img'])) : $banner_img,
		],
		'other_services' => $other_services,
	];
}

/* ---- Business Licenses ---- */
/**
 * Data for Business Licenses service page (/business-licenses)
 * Admin > Services > Edit Service Section (tbl_service_section, id = 8, edit-service-section.php?edit=OA==)
 */
function get_business_licenses_data()
{
	$service = db_row("SELECT * FROM tbl_service_section WHERE serv_sec_id = 8 AND is_active = '1' LIMIT 1");
	if (!$service) {
		$service = db_row("SELECT * FROM tbl_service_section WHERE serv_sec_id = 8 LIMIT 1") ?: [];
	}

	$banner_img = '';
	if (!empty($service['meta_og_img']) && is_file(__DIR__ . '/../admin_nsrdwsc/assets/media/meta/' . $service['meta_og_img'])) {
		$banner_img = BASE_URL_IMG . 'meta/' . rawurlencode($service['meta_og_img']);
	} else {
		$banner_img = BASE_URL . 'admin_nsrdwsc/assets/media/blog/inner/blog_inner_img_6070_dubai-real-estate-img.jpg';
	}

	$name = !empty($service['serv_sec_name']) ? trim($service['serv_sec_name']) : 'Business Licenses';
	$meta_title = !empty($service['meta_title']) ? trim($service['meta_title']) : ($name . ' | DRE Homes');
	$meta_description = !empty($service['meta_description']) ? trim($service['meta_description']) : 'Everything you need to set up a business in the UAE — license types, legal structures, documents and the key steps to get started.';
	$meta_keyword = !empty($service['meta_keyword']) ? trim($service['meta_keyword']) : 'Business Licenses in the UAE: What you need to know';
	// Admin > Services > Edit Service Section > Hero description. Falls back to the meta description until set.
	$hero_description = trim((string) ($service['serv_sec_hero_desc'] ?? '')) ?: $meta_description;

	// Other services for bottom grid
	$other_rows = db_all("SELECT serv_sec_id, serv_sec_name, serv_sec_slug FROM tbl_service_section WHERE is_active = '1' AND serv_sec_id != 8 ORDER BY serv_sec_id ASC");
	$other_services = [];
	foreach ($other_rows as $row) {
		$slug = trim((string) $row['serv_sec_slug']);
		$page_target = $slug === 'property-and-investment-consultancy' ? 'property-investment-consultancy' : $slug;
		$other_services[] = [
			'id' => (int) $row['serv_sec_id'],
			'name' => trim((string) $row['serv_sec_name']),
			'slug' => $slug,
			'url' => page_link($page_target, 'services/' . $slug),
		];
	}

	return [
		'service' => $service,
		'name' => $name,
		'banner_img' => $banner_img,
		'content' => $service['serv_sec_content'] ?? '',
		'hero_description' => $hero_description,
		'meta_tags' => [
			'meta_title' => $meta_title,
			'meta_description' => $meta_description,
			'meta_keyword' => $meta_keyword,
			'meta_og_img' => !empty($service['meta_og_img']) ? (BASE_URL_IMG . 'meta/' . rawurlencode($service['meta_og_img'])) : $banner_img,
		],
		'other_services' => $other_services,
	];
}

/* ---- Relocation Service ---- */
/**
 * Data for Relocation Service page (/relocation-service)
 * Admin > Services > Edit Service Section (tbl_service_section, id = 6, edit-service-section.php?edit=Ng==)
 */
function get_relocation_service_data()
{
	$service = db_row("SELECT * FROM tbl_service_section WHERE serv_sec_id = 6 AND is_active = '1' LIMIT 1");
	if (!$service) {
		$service = db_row("SELECT * FROM tbl_service_section WHERE serv_sec_id = 6 LIMIT 1") ?: [];
	}

	$banner_img = '';
	if (!empty($service['meta_og_img']) && is_file(__DIR__ . '/../admin_nsrdwsc/assets/media/meta/' . $service['meta_og_img'])) {
		$banner_img = BASE_URL_IMG . 'meta/' . rawurlencode($service['meta_og_img']);
	} else {
		$banner_img = BASE_URL . 'images/bg/10.jpg';
	}

	$name = !empty($service['serv_sec_name']) ? trim($service['serv_sec_name']) : 'Relocation Service';
	$meta_title = !empty($service['meta_title']) ? trim($service['meta_title']) : ($name . ' | DRE Homes');
	$meta_description = !empty($service['meta_description']) ? trim($service['meta_description']) : 'End-to-end relocation for individuals and corporates — so your move to your new home is quick and stress-free.';
	$meta_keyword = !empty($service['meta_keyword']) ? trim($service['meta_keyword']) : 'Relocation Service, UAE relocation, corporate relocation Dubai, move to Dubai';
	// Admin > Services > Edit Service Section > Hero description. Falls back to the meta description until set.
	$hero_description = trim((string) ($service['serv_sec_hero_desc'] ?? '')) ?: $meta_description;

	// Other services for bottom grid
	$other_rows = db_all("SELECT serv_sec_id, serv_sec_name, serv_sec_slug FROM tbl_service_section WHERE is_active = '1' AND serv_sec_id != 6 ORDER BY serv_sec_id ASC");
	$other_services = [];
	foreach ($other_rows as $row) {
		$slug = trim((string) $row['serv_sec_slug']);
		$page_target = $slug === 'property-and-investment-consultancy' ? 'property-investment-consultancy' : $slug;
		$other_services[] = [
			'id' => (int) $row['serv_sec_id'],
			'name' => trim((string) $row['serv_sec_name']),
			'slug' => $slug,
			'url' => page_link($page_target, 'services/' . $slug),
		];
	}

	return [
		'service' => $service,
		'name' => $name,
		'banner_img' => $banner_img,
		'hero_description' => $hero_description,
		'content' => $service['serv_sec_content'] ?? '',
		'meta_tags' => [
			'meta_title' => $meta_title,
			'meta_description' => $meta_description,
			'meta_keyword' => $meta_keyword,
			'meta_og_img' => !empty($service['meta_og_img']) ? (BASE_URL_IMG . 'meta/' . rawurlencode($service['meta_og_img'])) : $banner_img,
		],
		'other_services' => $other_services,
	];
}

/**
 * Data for Property and Investment Consultancy page (/property-investment-consultancy)
 * Admin > Services > Edit Service Section (tbl_service_section, id = 3, edit-service-section.php?edit=Mw==)
 */
function get_property_investment_consultancy_data()
{
	$service = db_row("SELECT * FROM tbl_service_section WHERE serv_sec_id = 3 AND is_active = '1' LIMIT 1");
	if (!$service) {
		$service = db_row("SELECT * FROM tbl_service_section WHERE serv_sec_id = 3 LIMIT 1") ?: [];
	}

	$banner_img = '';
	if (!empty($service['meta_og_img']) && is_file(__DIR__ . '/../admin_nsrdwsc/assets/media/meta/' . $service['meta_og_img'])) {
		$banner_img = BASE_URL_IMG . 'meta/' . rawurlencode($service['meta_og_img']);
	} else {
		$banner_img = BASE_URL . 'images/bg/2.jpg';
	}

	$name = !empty($service['serv_sec_name']) ? trim($service['serv_sec_name']) : 'Property and Investment Consultancy';
	$meta_title = !empty($service['meta_title']) ? trim($service['meta_title']) : ($name . ' | DRE Homes');
	$meta_description = !empty($service['meta_description']) ? trim($service['meta_description']) : 'Strategic and honest property and investment advice in Dubai — sourcing, due diligence, negotiation and asset management with DRE Homes.';
	$meta_keyword = !empty($service['meta_keyword']) ? trim($service['meta_keyword']) : 'Property and Investment Consultancy, Dubai property investment, real estate consultancy Dubai, asset management Dubai';
	// Admin > Services > Edit Service Section > Hero description. Falls back to the meta description until set.
	$hero_description = trim((string) ($service['serv_sec_hero_desc'] ?? '')) ?: $meta_description;

	// Other services for bottom grid
	$other_rows = db_all("SELECT serv_sec_id, serv_sec_name, serv_sec_slug FROM tbl_service_section WHERE is_active = '1' AND serv_sec_id != 3 ORDER BY serv_sec_id ASC");
	$other_services = [];
	foreach ($other_rows as $row) {
		$slug = trim((string) $row['serv_sec_slug']);
		$page_target = $slug === 'property-and-investment-consultancy' ? 'property-investment-consultancy' : $slug;
		$other_services[] = [
			'id' => (int) $row['serv_sec_id'],
			'name' => trim((string) $row['serv_sec_name']),
			'slug' => $slug,
			'url' => page_link($page_target, 'services/' . $slug),
		];
	}

	return [
		'service' => $service,
		'name' => $name,
		'banner_img' => $banner_img,
		'content' => $service['serv_sec_content'] ?? '',
		'hero_description' => $hero_description,
		'meta_tags' => [
			'meta_title' => $meta_title,
			'meta_description' => $meta_description,
			'meta_keyword' => $meta_keyword,
			'meta_og_img' => !empty($service['meta_og_img']) ? (BASE_URL_IMG . 'meta/' . rawurlencode($service['meta_og_img'])) : $banner_img,
		],
		'other_services' => $other_services,
	];
}

/**
 * Service icon SVG helper by slug
 */
function service_icon_svg(string $slug): string
{
	$slug = strtolower(trim($slug));
	if (str_contains($slug, 'consultancy') || str_contains($slug, 'investment')) {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"></path><path d="M7 15l4-4 3 3 6-6"></path></svg>';
	}
	if (str_contains($slug, 'mortgage')) {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-7 9 7"></path><path d="M5 10v10h14V10"></path><path d="M12 17v-5M10 13.5c0-1 .9-1.5 2-1.5s2 .5 2 1.5-1 1.3-2 1.5-2 .6-2 1.5.9 1.5 2 1.5 2-.5 2-1.5"></path></svg>';
	}
	if (str_contains($slug, 'property-management') || str_contains($slug, 'management')) {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21V8l8-5 8 5v13"></path><path d="M9 21v-6h6v6M9 11h.01M15 11h.01"></path></svg>';
	}
	if (str_contains($slug, 'relocation')) {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="M3 12h18M12 3a14 14 0 010 18M12 3a14 14 0 000 18"></path></svg>';
	}
	if (str_contains($slug, 'license') || str_contains($slug, 'business')) {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H6v18h12V7z"></path><path d="M14 3v4h4M9 13h6M9 17h6"></path></svg>';
	}
	if (str_contains($slug, 'valuation')) {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12V4h8l10 10-8 8z"></path><circle cx="7.5" cy="8.5" r="1.5"></circle></svg>';
	}
	if (str_contains($slug, 'bank')) {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"></rect><circle cx="9" cy="12" r="2.5"></circle><path d="M14 10h4M14 14h3"></path></svg>';
	}
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="M12 8v4l3 3"></path></svg>';
}

/* =====================================================================
Brand Video Page (rule.md 9.1)
Admin: Admin > Brand video page (edit-brand-video-content.php / tbl_brand_video_content)
SEO: Admin > Manage Tags (tbl_tags id = 35)
===================================================================== */

/**
 * Returns prepared data for brand-video.php
 *
 * @return array{
 *   meta_tags: array,
 *   hero_bg: string,
 *   hero_eyebrow: string,
 *   heading: string,
 *   hero_heading_html: string,
 *   hero_sub: string,
 *   video_source: string,
 *   youtube_url: string,
 *   youtube_id: string,
 *   local_video_url: string,
 *   video_thumb: string,
 *   story_paras: array<string>,
 *   family_para: string
 * }
 */
function get_brand_video_page_data()
{
	$row = db_row("SELECT * FROM tbl_brand_video_content WHERE brand_video_cont_id = 1 AND is_active = '1'") ?: (db_row("SELECT * FROM tbl_brand_video_content WHERE is_active = '1' LIMIT 1") ?: []);

	// SEO: Admin > Manage Tags (id = 35: Dre Brand Video)
	$meta_tags = get_seo_tags(35);

	$heading = trim((string) ($row['brand_video_heading'] ?? ''));
	if ($heading === '') {
		$heading = 'DRE - 18 Years of Excellence';
	}

	if (empty($meta_tags)) {
		$meta_tags = [
			'meta_title' => $heading . ' | DRE Homes',
			'meta_keyword' => 'DRE Brand Video, DRE Brand Film, Real Estate Dubai',
			'meta_description' => 'Honesty, expert advice and personalised service — the story of how DRE earned its place in Dubai’s real estate market.',
			'meta_og_img' => !empty($row['brand_video_cont_img']) ? $row['brand_video_cont_img'] : '',
		];
	}

	$hero_bg = !empty($row['brand_video_cont_img'])
		? BASE_URL_IMG . 'brand-video/' . rawurlencode($row['brand_video_cont_img'])
		: BASE_URL . 'assets/media/brand-video/brand_video_img_814_1778493665.jpg';

	$hero_eyebrow = 'The DRE Story · Since 2007';
	$hero_heading_html = gold_last_word($heading);
	$hero_sub = 'Honesty, expert advice and personalised service — the story of how DRE earned its place in Dubai’s real estate market.';

	// Video player
	$video_source = (!empty($row['video_source']) && $row['video_source'] === 'local') ? 'local' : 'youtube';
	$youtube_url = trim((string) ($row['brand_video_youtube'] ?? ''));
	$yt_info = podcast_youtube_info($youtube_url);
	$youtube_id = $yt_info['id'] ?: 'rL5jftvCfuc';
	$local_video_url = !empty($row['brand_video_2']) ? BASE_URL_IMG . 'brand-video/videos/' . rawurlencode($row['brand_video_2']) : '';
	$video_thumb = !empty($row['brand_video_youtube_img'])
		? BASE_URL_IMG . 'brand-video/' . rawurlencode($row['brand_video_youtube_img'])
		: ($youtube_id ? 'https://img.youtube.com/vi/' . rawurlencode($youtube_id) . '/maxresdefault.jpg' : '');

	// Story paragraphs
	$raw_content = (string) ($row['brand_video_content'] ?? '');
	$paras = text_paragraphs($raw_content);

	if (count($paras) >= 2) {
		$story_paras = array_slice($paras, 0, count($paras) - 1);
		$family_para = end($paras);
	} elseif (count($paras) === 1) {
		$story_paras = [$paras[0]];
		$family_para = $paras[0];
	} else {
		$story_paras = [
			"DRE began by understanding what people need when it comes to buying, selling, or renting a home. Since 2007, DRE has grown into a respected brand in Dubai's real estate market by focusing on honesty, expert advice, and personalised service.",
			"We earned our place by consistently delivering results and building strong relationships. Our name reflects our deep roots in the city and our passion for connecting people with the perfect property."
		];
		$family_para = "We don't believe in one-size-fits-all solutions. Instead, we listen, understand clients' needs, and guide them clearly from start to finish. Every property listed with us gets our full attention, and our team works hard to make sure the client's journey is smooth and stress-free.";
	}

	return [
		'meta_tags' => $meta_tags,
		'hero_bg' => $hero_bg,
		'hero_eyebrow' => $hero_eyebrow,
		'heading' => $heading,
		'hero_heading_html' => $hero_heading_html,
		'hero_sub' => $hero_sub,
		'video_source' => $video_source,
		'youtube_url' => $youtube_url,
		'youtube_id' => $youtube_id,
		'local_video_url' => $local_video_url,
		'video_thumb' => $video_thumb,
		'story_paras' => $story_paras,
		'family_para' => $family_para,
	];
}

/**
 * Returns complete agent / team member data for agent-single.php.
 * Looks up agent by team_slug or team_id in tbl_team, joins tbl_team_desg,
 * and fetches matching testimonials, news, colleagues and prev/next links.
 */
function get_agent_single_page_data($slug = '')
{
	global $conn, $footer_info;

	$slug = trim((string) $slug);
	if ($slug === '') {
		$slug = 'qurat-ul-ain';
	}

	// Lookup agent by slug or team_id
	$sql = "SELECT t.*, d.team_desg_name 
				FROM tbl_team t 
				LEFT JOIN tbl_team_desg d ON d.team_desg_id = t.team_desg_id 
				WHERE t.is_active = '1' AND (t.team_slug = ? OR t.team_id = ?) 
				LIMIT 1";
	$stmt = $conn->prepare($sql);
	$stmt->bind_param('ss', $slug, $slug);
	$stmt->execute();
	$row = $stmt->get_result()->fetch_assoc();

	if (!$row) {
		return [
			'found' => false,
			'meta_tags' => [
				'meta_title' => 'Profile not found — DRE Homes',
				'meta_description' => 'This team member may have moved on, or the link is incorrect.',
				'meta_keyword' => 'DRE Homes, Team, Dubai Real Estate',
			],
			'slug' => $slug,
		];
	}

	// Name formatting
	$full_name = trim(preg_replace('/\s+/u', ' ', (string) $row['team_name']));
	$name_without_prefix = trim(preg_replace('/^(mr|ms|mrs|dr)\.?\s+/i', '', $full_name));
	$name_parts = preg_split('/\s+/u', $name_without_prefix, 2);
	$first_name = $name_parts[0] ?? $full_name;
	$rest_name = $name_parts[1] ?? '';

	// Split name with gold accent
	if ($rest_name !== '') {
		$name_html = e($first_name) . ' <em class="gold-text">' . e($rest_name) . '</em>';
	} else {
		$name_html = '<em class="gold-text">' . e($first_name) . '</em>';
	}

	$role = trim((string) $row['team_desg']);
	$department = trim((string) ($row['team_desg_name'] ?? 'Real Estate'));
	$department_id = (int) ($row['team_desg_id'] ?? 0);
	$brn = trim((string) $row['team_orn']);
	$inner_heading = trim((string) ($row['team_inner_heading'] ?? '')) ?: $full_name;

	// Contact details
	$mobile = preg_replace('/[^0-9+]/', '', (string) $row['team_mobile']);
	$whatsapp = preg_replace('/[^0-9]/', '', (string) ($row['team_whtsapp'] ?: $row['team_mobile']));
	$email = trim((string) $row['team_emailid']);

	$img = !empty($row['team_img']) ? BASE_URL_IMG . 'team/' . rawurlencode($row['team_img']) : '';
	$img_alt = trim((string) ($row['team_img_alt'] ?? '')) ?: $full_name;

	// Bio paragraphs
	$bio_paras = text_paragraphs($row['team_cont'] ?? '');

	// Social links
	$socials = array_filter([
		'fb' => trim((string) $row['team_fblink']),
		'twitter' => trim((string) $row['team_twitterlink']),
		'linkedin' => trim((string) $row['team_linkedinlink']),
		'instagram' => trim((string) $row['team_instagramlink']),
	]);

	// Testimonials / Reviews mentioning the agent
	$reviews = [];
	$like_full = '%' . $full_name . '%';
	$like_first = '%' . $first_name . '%';
	$r_stmt = $conn->prepare("SELECT test_id, test_client_name, test_descp, test_posted_on 
								FROM tbl_testimonial 
								WHERE is_active = '1' AND (test_descp LIKE ? OR test_descp LIKE ?) 
								ORDER BY test_id DESC LIMIT 6");
	if ($r_stmt) {
		$r_stmt->bind_param('ss', $like_full, $like_first);
		$r_stmt->execute();
		$r_res = $r_stmt->get_result();
		while ($r_row = $r_res->fetch_assoc()) {
			$client = trim((string) $r_row['test_client_name']);
			$client_clean = trim(preg_replace('/^(mr|ms|mrs|dr)\.?\s+/i', '', $client));
			$cp = preg_split('/\s+/u', $client_clean, -1, PREG_SPLIT_NO_EMPTY);
			$initials = '';
			if (!empty($cp)) {
				$initials .= mb_strtoupper(mb_substr($cp[0], 0, 1));
				if (count($cp) > 1) {
					$initials .= mb_strtoupper(mb_substr(end($cp), 0, 1));
				}
			} else {
				$initials = '•';
			}
			$date_str = !empty($r_row['test_posted_on']) ? date('M d, Y', strtotime($r_row['test_posted_on'])) : '';
			$reviews[] = [
				'id' => (int) $r_row['test_id'],
				'client' => $client,
				'initials' => $initials,
				'text' => trim(strip_tags((string) $r_row['test_descp'])),
				'date' => $date_str,
			];
		}
	}

	// In The News mentioning the agent
	$news = [];
	$n_stmt = $conn->prepare("SELECT news_id, news_heading, news_slug, news_thumb_img, news_posted_on 
								FROM tbl_news 
								WHERE is_active = '1' AND (news_heading LIKE ? OR news_short_descp LIKE ? OR news_long_descp LIKE ?) 
								ORDER BY news_posted_on DESC LIMIT 8");
	if ($n_stmt) {
		$n_stmt->bind_param('sss', $like_full, $like_full, $like_full);
		$n_stmt->execute();
		$n_res = $n_stmt->get_result();
		while ($n_row = $n_res->fetch_assoc()) {
			$thumb = !empty($n_row['news_thumb_img'])
				? BASE_URL_IMG . 'company-news/thumb/' . rawurlencode($n_row['news_thumb_img'])
				: '';
			$date_str = !empty($n_row['news_posted_on']) ? date('M d, Y', strtotime($n_row['news_posted_on'])) : '';
			$news[] = [
				'id' => (int) $n_row['news_id'],
				'heading' => trim((string) $n_row['news_heading']),
				'slug' => $n_row['news_slug'],
				'url' => BASE_URL . 'company-news/' . rawurlencode($n_row['news_slug']),
				'thumb' => $thumb,
				'date' => $date_str,
			];
		}
	}

	// Colleagues: Query same department first (up to 8), then fill from other active members if < 4
	$colleagues = [];
	$current_id = (int) $row['team_id'];
	$col_stmt = $conn->prepare("SELECT t.*, d.team_desg_name 
									FROM tbl_team t 
									LEFT JOIN tbl_team_desg d ON d.team_desg_id = t.team_desg_id 
									WHERE t.is_active = '1' AND t.team_id != ? AND t.team_desg_id = ? 
									ORDER BY t.order_no IS NULL, t.order_no ASC, t.team_id ASC 
									LIMIT 8");
	if ($col_stmt) {
		$col_stmt->bind_param('ii', $current_id, $department_id);
		$col_stmt->execute();
		$col_res = $col_stmt->get_result();
		while ($c = $col_res->fetch_assoc()) {
			$colleagues[] = [
				'id' => (int) $c['team_id'],
				'name' => trim((string) $c['team_name']),
				'role' => trim((string) $c['team_desg']),
				'department' => trim((string) ($c['team_desg_name'] ?? '')),
				'department_id' => (int) $c['team_desg_id'],
				'brn' => trim((string) $c['team_orn']),
				'slug' => $c['team_slug'],
				'url' => BASE_URL . 'our-team/' . rawurlencode($c['team_slug']),
				'img' => !empty($c['team_img']) ? BASE_URL_IMG . 'team/' . rawurlencode($c['team_img']) : '',
			];
		}
	}

	// If fewer than 4 colleagues in same department, fetch from other departments
	if (count($colleagues) < 4) {
		$needed = 8 - count($colleagues);
		$existing_ids = array_merge([(int) $row['team_id']], array_column($colleagues, 'id'));
		$in_clause = implode(',', $existing_ids);
		$other_stmt = $conn->query("SELECT t.*, d.team_desg_name 
										FROM tbl_team t 
										LEFT JOIN tbl_team_desg d ON d.team_desg_id = t.team_desg_id 
										WHERE t.is_active = '1' AND t.team_id NOT IN ($in_clause) 
										ORDER BY d.order_no IS NULL, d.order_no ASC, t.order_no IS NULL, t.order_no ASC, t.team_id ASC 
										LIMIT $needed");
		if ($other_stmt) {
			while ($c = $other_stmt->fetch_assoc()) {
				$colleagues[] = [
					'id' => (int) $c['team_id'],
					'name' => trim((string) $c['team_name']),
					'role' => trim((string) $c['team_desg']),
					'department' => trim((string) ($c['team_desg_name'] ?? '')),
					'department_id' => (int) $c['team_desg_id'],
					'brn' => trim((string) $c['team_orn']),
					'slug' => $c['team_slug'],
					'url' => BASE_URL . 'our-team/' . rawurlencode($c['team_slug']),
					'img' => !empty($c['team_img']) ? BASE_URL_IMG . 'team/' . rawurlencode($c['team_img']) : '',
				];
			}
		}
	}

	// Previous and Next team members (in directory order)
	$all_members_res = $conn->query("SELECT t.team_id, t.team_name, t.team_slug 
										FROM tbl_team t 
										LEFT JOIN tbl_team_desg d ON d.team_desg_id = t.team_desg_id 
										WHERE t.is_active = '1' 
										ORDER BY d.order_no IS NULL, d.order_no ASC, t.order_no IS NULL, t.order_no ASC, t.team_id ASC");
	$all_members = [];
	if ($all_members_res) {
		while ($m = $all_members_res->fetch_assoc()) {
			$all_members[] = $m;
		}
	}
	$total_people = count($all_members);
	$current_index = -1;
	foreach ($all_members as $idx => $m) {
		if ((int) $m['team_id'] === (int) $row['team_id']) {
			$current_index = $idx;
			break;
		}
	}

	$prev_member = null;
	$next_member = null;
	if ($total_people > 1 && $current_index !== -1) {
		$prev_idx = ($current_index - 1 + $total_people) % $total_people;
		$next_idx = ($current_index + 1) % $total_people;
		$prev_member = [
			'name' => trim((string) $all_members[$prev_idx]['team_name']),
			'slug' => $all_members[$prev_idx]['team_slug'],
			'url' => BASE_URL . 'our-team/' . rawurlencode($all_members[$prev_idx]['team_slug']),
		];
		$next_member = [
			'name' => trim((string) $all_members[$next_idx]['team_name']),
			'slug' => $all_members[$next_idx]['team_slug'],
			'url' => BASE_URL . 'our-team/' . rawurlencode($all_members[$next_idx]['team_slug']),
		];
	}

	// Meta tags
	$meta_title = !empty($row['meta_title']) ? $row['meta_title'] : ($full_name . ' — ' . $role . ' | DRE Homes');
	$meta_keyword = !empty($row['meta_keyword']) ? $row['meta_keyword'] : ($full_name . ', ' . $role . ', DRE Homes Real Estate, Dubai');
	$meta_description = !empty($row['meta_description']) ? $row['meta_description'] : ($full_name . ', ' . $role . ' at DRE Homes Real Estate, Dubai.');

	$meta_tags = [
		'meta_title' => $meta_title,
		'meta_keyword' => $meta_keyword,
		'meta_description' => $meta_description,
		'meta_og_img' => $img,
		'meta_tags' => $row['meta_tags'] ?? '',
	];

	// Background hero image from tbl_team_det banner or default awards banner
	$team_det = select_row('tbl_team_det', 'is_active=1') ?: [];
	$hero_bg = !empty($team_det['team_img'])
		? BASE_URL_IMG . 'team/' . rawurlencode($team_det['team_img'])
		: 'https://drehomes.com/admin_nsrdwsc/assets/media/team/team_img_912_DRE-Awards-Image.jpeg';

	return [
		'found' => true,
		'id' => (int) $row['team_id'],
		'name' => $full_name,
		'first_name' => $first_name,
		'rest_name' => $rest_name,
		'name_html' => $name_html,
		'role' => $role,
		'department' => $department,
		'department_id' => $department_id,
		'brn' => $brn,
		'inner_heading' => $inner_heading,
		'mobile' => $mobile,
		'display_mobile' => trim((string) $row['team_mobile']),
		'whatsapp' => $whatsapp,
		'email' => $email,
		'img' => $img,
		'img_alt' => $img_alt,
		'slug' => $row['team_slug'],
		'bio' => $bio_paras,
		'socials' => $socials,
		'reviews' => $reviews,
		'news' => $news,
		'colleagues' => $colleagues,
		'prev_member' => $prev_member,
		'next_member' => $next_member,
		'total_people' => $total_people,
		'meta_tags' => $meta_tags,
		'hero_bg' => $hero_bg,
		'office' => [
			'tel' => '+971527543243',
			'wa' => '971585837346',
			'email' => 'sales@drehomes.com',
		],
	];
}

/**
 * Data for Property Management service page (/property-management)
 * Admin > Services > Edit Service Section (tbl_service_section, id = 11, edit-service-section.php?edit=MTE=)
 * and SEO tags from tbl_tags (id = 37).
 */
function get_property_management_data()
{
	$service = db_row("SELECT * FROM tbl_service_section WHERE serv_sec_id = 11 AND is_active = '1' LIMIT 1");
	if (!$service) {
		$service = db_row("SELECT * FROM tbl_service_section WHERE serv_sec_slug = 'property-management' LIMIT 1") ?: [];
	}

	// Banner image from meta_og_img or default bg
	$banner_img = '';
	if (!empty($service['meta_og_img']) && is_file(__DIR__ . '/../admin_nsrdwsc/assets/media/meta/' . $service['meta_og_img'])) {
		$banner_img = BASE_URL_IMG . 'meta/' . rawurlencode($service['meta_og_img']);
	} elseif (is_file(__DIR__ . '/../images/bg/img_5.jpg')) {
		$banner_img = BASE_URL . 'images/bg/img_5.jpg';
	} else {
		$banner_img = 'https://drehomes.com/images/bg/img_5.jpg';
	}

	$name = !empty($service['serv_sec_name']) ? trim($service['serv_sec_name']) : 'Property Management';

	// Tags fallback (tbl_tags id = 37)
	$tag_meta = select_row('tbl_tags', 'id=37 and is_active=1') ?: [];

	$meta_title = !empty($service['meta_title']) ? trim($service['meta_title']) : (!empty($tag_meta['meta_title']) ? trim($tag_meta['meta_title']) : ($name . ' | DRE Homes'));
	$meta_description = !empty($service['meta_description']) ? trim($service['meta_description']) : (!empty($tag_meta['meta_description']) ? trim($tag_meta['meta_description']) : 'Your leading property management partner in Dubai — comprehensive services designed to enhance your property’s value and ensure unparalleled satisfaction for both owners and tenants.');
	$meta_keyword = !empty($service['meta_keyword']) ? trim($service['meta_keyword']) : (!empty($tag_meta['meta_keyword']) ? trim($tag_meta['meta_keyword']) : 'Property Management, Dubai Property Management');
	// Admin > Services > Edit Service Section > Hero description. Falls back to the meta description until set.
	$hero_description = trim((string) ($service['serv_sec_hero_desc'] ?? '')) ?: $meta_description;

	// Other services for bottom grid or navigation
	$other_rows = db_all("SELECT serv_sec_id, serv_sec_name, serv_sec_slug FROM tbl_service_section WHERE is_active = '1' AND serv_sec_id != 11 AND serv_sec_slug != 'property-management' ORDER BY serv_sec_id ASC");
	$other_services = [];
	foreach ($other_rows as $row) {
		$slug = trim((string) $row['serv_sec_slug']);
		$page_target = $slug === 'property-and-investment-consultancy' ? 'property-investment-consultancy' : $slug;
		$other_services[] = [
			'id' => (int) $row['serv_sec_id'],
			'name' => trim((string) $row['serv_sec_name']),
			'slug' => $slug,
			'url' => page_link($page_target, 'services/' . $slug),
		];
	}

	return [
		'service' => $service,
		'name' => $name,
		'banner_img' => $banner_img,
		'content' => $service['serv_sec_content'] ?? '',
		'hero_description' => $hero_description,
		'meta_tags' => [
			'meta_title' => $meta_title,
			'meta_description' => $meta_description,
			'meta_keyword' => $meta_keyword,
			'meta_og_img' => !empty($service['meta_og_img']) ? (BASE_URL_IMG . 'meta/' . rawurlencode($service['meta_og_img'])) : $banner_img,
		],
		'other_services' => $other_services,
	];
}






/* ---- Website Theme Settings ---- */

/**
 * Returns active website theme settings from tbl_theme_settings.
 * Returns safe defaults if table does not exist or has no active row.
 */
function get_theme_settings()
{
	static $cached = null;
	if ($cached !== null) {
		return $cached;
	}

	$defaults = [
		'theme_id' => 1,
		'theme_name' => 'DRE Luxury Taupe',
		'body_font_family' => 'Urbanist',
		'heading_font_family' => 'Urbanist',
		'custom_font_url' => '',
		'base_font_size' => '16px',
		'body_line_height' => '1.6',
		'h1_font_size' => '56px',
		'h2_font_size' => '40px',
		'h3_font_size' => '24px',
		'primary_color' => '#5f574c',
		'accent_color' => '#E8C9A8',
		'accent_color_2' => '#F5E9DC',
		'accent_color_3' => '#DCC5A9',
		'button_bg_color' => '#ab7752',
		'button_text_color' => '#ffffff',
		'button_border_radius' => '999px',
		'night_bg_color' => '#14110e',
		'night_text_color' => '#f4efe9',
		'night_accent_color' => '#bfab95',
		'card_border_radius' => '26px',
		'default_mode' => 'night',
		'custom_css' => '',
		'is_active' => '1',
	];

	try {
		$row = select_row('tbl_theme_settings', "is_active = '1' ORDER BY theme_id DESC");
		if ($row) {
			$cached = array_merge($defaults, $row);
			return $cached;
		}
	} catch (Throwable $e) {
		error_log('get_theme_settings failed: ' . $e->getMessage());
	}

	$cached = $defaults;
	return $cached;
}

/**
 * Helper to convert HEX color string to RGB comma-separated string (e.g. #5f574c -> 95, 87, 76)
 */
function hex_to_rgb_str($hex, $default = '95, 87, 76')
{
	$hex = ltrim(trim((string) $hex), '#');
	if (strlen($hex) === 3) {
		$r = hexdec(str_repeat(substr($hex, 0, 1), 2));
		$g = hexdec(str_repeat(substr($hex, 1, 1), 2));
		$b = hexdec(str_repeat(substr($hex, 2, 1), 2));
		return "$r, $g, $b";
	} elseif (strlen($hex) === 6) {
		$r = hexdec(substr($hex, 0, 2));
		$g = hexdec(substr($hex, 2, 2));
		$b = hexdec(substr($hex, 4, 2));
		return "$r, $g, $b";
	}
	return $default;
}

/**
 * Keeps the configured button text color and adjusts the background only when needed for WCAG AA.
 */
function accessible_button_colors($background, $preferred)
{
	$to_rgb = static function ($color) {
		$color = trim((string) $color);
		if (!preg_match('/^#?(?:[a-f0-9]{3}|[a-f0-9]{6})$/i', $color)) {
			return null;
		}

		$hex = ltrim($color, '#');
		if (strlen($hex) === 3) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		return [
			hexdec(substr($hex, 0, 2)),
			hexdec(substr($hex, 2, 2)),
			hexdec(substr($hex, 4, 2)),
		];
	};
	$luminance = static function ($rgb) {
		$channels = array_map(static function ($channel) {
			$channel /= 255;
			return $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
		}, $rgb);

		return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
	};

	$background_rgb = $to_rgb($background) ?: [171, 119, 82];
	$preferred_rgb = $to_rgb($preferred) ?: [255, 255, 255];
	$background_luminance = $luminance($background_rgb);
	$foreground_luminance = $luminance($preferred_rgb);
	$contrast = static function ($foreground_luminance, $background_luminance) {
		return (max($foreground_luminance, $background_luminance) + 0.05)
			/ (min($foreground_luminance, $background_luminance) + 0.05);
	};

	if ($contrast($foreground_luminance, $background_luminance) >= 4.5) {
		$adjusted_background = $background_rgb;
	} else {
		$target = $foreground_luminance >= $background_luminance ? 0 : 255;
		$low = 0;
		$high = 1;
		for ($i = 0; $i < 16; $i++) {
			$amount = ($low + $high) / 2;
			$candidate = array_map(static function ($channel) use ($target, $amount) {
				return (int) round($channel + ($target - $channel) * $amount);
			}, $background_rgb);
			if ($contrast($foreground_luminance, $luminance($candidate)) >= 4.6) {
				$high = $amount;
			} else {
				$low = $amount;
			}
		}
		$adjusted_background = array_map(static function ($channel) use ($target, $high) {
			return (int) round($channel + ($target - $channel) * $high);
		}, $background_rgb);
	}

	$to_hex = static function ($rgb) {
		return '#' . implode('', array_map(static function ($channel) {
			return str_pad(dechex($channel), 2, '0', STR_PAD_LEFT);
		}, $rgb));
	};

	return [
		'background' => $to_hex($adjusted_background),
		'foreground' => $to_hex($preferred_rgb),
	];
}

/**
 * Returns Google Fonts HTML link tags for the chosen fonts.
 */
function get_theme_font_links($theme)
{
	$fonts = [];
	$body = trim($theme['body_font_family'] ?? 'Urbanist');
	$heading = trim($theme['heading_font_family'] ?? 'Urbanist');

	// Standard system fonts do not need Google Font link
	$system_fonts = ['Arial', 'Helvetica', 'Times New Roman', 'Georgia', 'system-ui', 'sans-serif', 'serif'];

	// "Giga Sans" is not an installed OS font or a real Google Font — it is a theme option whose
	// CSS fallback chain is `"Giga Sans", Urbanist, ...`. Unlike the true system fonts above, it never
	// resolves on any device, so Urbanist (its actual fallback) must still be loaded or the browser
	// falls all the way to a generic sans-serif with different metrics, breaking fixed-height UI like the nav pill.
	if ($body === 'Giga Sans') {
		$fonts['Urbanist'] = true;
	} elseif ($body && !in_array($body, $system_fonts, true)) {
		$fonts[$body] = true;
	}
	if ($heading === 'Giga Sans') {
		$fonts['Urbanist'] = true;
	} elseif ($heading && !in_array($heading, $system_fonts, true)) {
		$fonts[$heading] = true;
	}

	$html = '';
	if (!empty($theme['custom_font_url'])) {
		$html .= '<link rel="stylesheet" href="' . htmlspecialchars($theme['custom_font_url'], ENT_QUOTES, 'UTF-8') . '" />' . "\n";
	}

	if ($fonts) {
		$families = [];
		foreach (array_keys($fonts) as $f) {
			$formatted = str_replace(' ', '+', $f);
			$families[] = 'family=' . $formatted . ':ital,wght@0,200;0,300;0,400;0,500;0,600;0,700;1,200;1,300&';
		}
		$url = 'https://fonts.googleapis.com/css2?' . implode('', $families) . 'display=swap';
		$html .= '<link rel="preconnect" href="https://fonts.googleapis.com" />' . "\n";
		$html .= '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />' . "\n";
		$html .= '<link rel="preload" as="style" href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" onload="this.onload=null;this.rel=\'stylesheet\'" />' . "\n";
		$html .= '<noscript><link rel="stylesheet" href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" /></noscript>' . "\n";
	}

	return $html;
}

/**
 * Renders the inline dynamic CSS style tag according to active theme settings.
 */
function render_theme_css($theme)
{
	if (!$theme) {
		return '';
	}
	$body_font = htmlspecialchars($theme['body_font_family'] ?? 'Urbanist', ENT_QUOTES, 'UTF-8');
	$heading_font = htmlspecialchars($theme['heading_font_family'] ?? 'Urbanist', ENT_QUOTES, 'UTF-8');
	$base_font_size = htmlspecialchars($theme['base_font_size'] ?? '16px', ENT_QUOTES, 'UTF-8');
	$line_height = htmlspecialchars($theme['body_line_height'] ?? '1.6', ENT_QUOTES, 'UTF-8');
	$h1_size = htmlspecialchars($theme['h1_font_size'] ?? '56px', ENT_QUOTES, 'UTF-8');
	$h2_size = htmlspecialchars($theme['h2_font_size'] ?? '40px', ENT_QUOTES, 'UTF-8');
	$h3_size = htmlspecialchars($theme['h3_font_size'] ?? '24px', ENT_QUOTES, 'UTF-8');

	$primary_color = htmlspecialchars($theme['primary_color'] ?? '#5f574c', ENT_QUOTES, 'UTF-8');
	$bg_rgb = hex_to_rgb_str($primary_color, '95, 87, 76');

	$accent = htmlspecialchars($theme['accent_color'] ?? '#E8C9A8', ENT_QUOTES, 'UTF-8');
	$accent_2 = htmlspecialchars($theme['accent_color_2'] ?? '#F5E9DC', ENT_QUOTES, 'UTF-8');
	$accent_3 = htmlspecialchars($theme['accent_color_3'] ?? '#DCC5A9', ENT_QUOTES, 'UTF-8');

	$button_colors = accessible_button_colors(
		$theme['button_bg_color'] ?? '#ab7752',
		$theme['button_text_color'] ?? '#ffffff'
	);
	$btn_bg = htmlspecialchars($button_colors['background'], ENT_QUOTES, 'UTF-8');
	$btn_fg = htmlspecialchars($button_colors['foreground'], ENT_QUOTES, 'UTF-8');
	$btn_r = htmlspecialchars($theme['button_border_radius'] ?? '999px', ENT_QUOTES, 'UTF-8');
	$card_r = htmlspecialchars($theme['card_border_radius'] ?? '26px', ENT_QUOTES, 'UTF-8');

	$night_bg = htmlspecialchars($theme['night_bg_color'] ?? '#14110e', ENT_QUOTES, 'UTF-8');
	$night_bg_rgb = hex_to_rgb_str($night_bg, '20, 17, 14');
	$night_text = htmlspecialchars($theme['night_text_color'] ?? '#f4efe9', ENT_QUOTES, 'UTF-8');
	$night_fg_rgb = hex_to_rgb_str($night_text, '244, 239, 233');
	$night_acc = htmlspecialchars($theme['night_accent_color'] ?? '#bfab95', ENT_QUOTES, 'UTF-8');

	$custom_css = trim($theme['custom_css'] ?? '');

	$css = <<<CSS
	<!-- Dynamic Website Theme Styles (Managed from Admin > Settings > Website Theme) -->
	<style id="dre-theme-dynamic-styles">
	:root {
	--font: "{$body_font}", Urbanist, system-ui, sans-serif !important;
	--heading-font: "{$heading_font}", "{$body_font}", Urbanist, system-ui, sans-serif !important;
	--bg: {$primary_color};
	--bg-rgb: {$bg_rgb};
	--acc: {$accent};
	--acc-2: {$accent_2};
	--acc-3: {$accent_3};
	--btn: {$btn_bg};
	--btn-fg: {$btn_fg};
	--r: {$card_r};
	}
	html {
	font-size: {$base_font_size};
	}
	body {
	font-family: var(--font) !important;
	line-height: {$line_height} !important;
	}
	h1, h2, h3, h4, h5, h6, .serif, .display-1, .display-2, .display-3, .display-4 {
	font-family: var(--heading-font) !important;
	}
	h1 { font-size: {$h1_size} !important; }
	h2 { font-size: {$h2_size} !important; }
	h3 { font-size: {$h3_size} !important; }
	.btn-primary, .btn-gold, button[type="submit"]:not(.btn-no-round), .btn-custom-theme {
	background-color: var(--btn) !important;
	color: var(--btn-fg) !important;
	border-radius: {$btn_r} !important;
	}
	.btn, button, .tag, .pill {
	border-radius: {$btn_r};
	}
	.glass, .card, .card-custom {
	border-radius: var(--r);
	}
	html[data-mode="night"] {
	--bg: {$night_bg};
	--bg-rgb: {$night_bg_rgb};
	--fg-rgb: {$night_fg_rgb};
	--acc: {$night_acc};
	--btn: {$btn_bg};
	--btn-fg: {$btn_fg};
	}
	{$custom_css}
	</style>
	CSS;

	return $css;
}

/* ---- Wishlist (heart / add-to-wishlist on property cards) ---- */

// The clean URL prefix for each listing type, shared with get_single_community_data().
function wishlist_type_routes()
{
	return [
		1 => ['prefix' => 'property', 'label' => 'Off Plan'],
		2 => ['prefix' => 'ready-to-move-in', 'label' => 'Ready To Move In'],
		3 => ['prefix' => 'international-properties', 'label' => 'International'],
		7 => ['prefix' => 'buy-property', 'label' => 'Buy'],
		8 => ['prefix' => 'rent-property', 'label' => 'Rent'],
	];
}

// Logs one add/remove action. The visitor's own list lives in their cookie — this is for
// admin tracking only (Admin > Wishlist Activity): which properties and pages get wishlisted most.
function save_wishlist_log($wish_uid, $slug, $action, $page_url)
{
	$slug = trim((string) $slug);
	if ($slug === '' || !in_array($action, ['add', 'remove'], true)) {
		return false;
	}

	$project = db_row("SELECT prj_id, prj_type_id, proj_name FROM tbl_proj WHERE proj_slug = ? LIMIT 1", [$slug]);

	return db_query(
		"INSERT INTO tbl_wishlist_log (wish_uid, prj_id, prj_type_id, proj_slug, proj_name, page_url, wish_action, ip_address, created_at)
			VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())",
		[
			$wish_uid,
			$project ? (int) $project['prj_id'] : null,
			$project ? (int) $project['prj_type_id'] : null,
			$slug,
			$project ? $project['proj_name'] : null,
			$page_url !== '' ? substr($page_url, 0, 500) : null,
			$action,
			get_client_ip(),
		]
	) !== false;
}

// Property cards for the frontend wishlist page, from the slugs in the visitor's cookie.
// Looks across every listing type (off-plan, ready, international, buy, rent) by slug.
function get_wishlist_cards(array $slugs)
{
	$slugs = array_values(array_unique(array_filter(array_map('trim', $slugs))));
	if (!$slugs) {
		return [];
	}

	$placeholders = implode(',', array_fill(0, count($slugs), '?'));
	$rows = db_all(
		"SELECT p.prj_id, p.prj_type_id, p.proj_name, p.proj_name_on_card, p.proj_slug, p.prj_thumb_img,
					COALESCE(f.price_aed, p.proj_price, p.proj_start_price) AS proj_price,
					p.proj_bedroom, p.proj_shower, p.proj_area, p.proj_size, p.proj_location, p.property_type,
					c.comm_heading
			FROM tbl_proj p
			LEFT JOIN tbl_community c ON c.comm_id = p.prj_comm_id
			LEFT JOIN tbl_ai_proj_facts f ON f.prj_id = p.prj_id
			WHERE p.proj_slug IN ($placeholders) AND p.is_active = '1'",
		$slugs
	);

	$routes = wishlist_type_routes();
	$by_slug = [];
	foreach ($rows as $row) {
		$route = $routes[(int) $row['prj_type_id']] ?? $routes[1];
		$name_on_card = trim((string) ($row['proj_name_on_card'] ?? ''));
		$proj_name = trim((string) ($row['proj_name'] ?? ''));
		$name = $name_on_card !== '' ? $name_on_card : $proj_name;
		$slug = trim((string) $row['proj_slug']);

		$price = (int) ($row['proj_price'] ?? 0);
		$area = (int) ($row['proj_area'] ?: ($row['proj_size'] ?? 0));
		$baths = (int) ($row['proj_shower'] ?? 0);
		$bed_raw = trim((string) ($row['proj_bedroom'] ?? ''));
		$is_studio = (strcasecmp($bed_raw, 'STD') === 0 || strcasecmp($bed_raw, 'Studio') === 0 || $bed_raw === '0');
		$beds_num = $is_studio ? 0 : (int) $bed_raw;
		$beds_label = $is_studio ? 'Studio' : ($beds_num > 0 ? $beds_num . ' bed' : '1 bed');

		$thumbs_raw = trim((string) ($row['prj_thumb_img'] ?? ''));
		$thumb = $thumbs_raw !== '' ? trim(explode(',', $thumbs_raw)[0]) : '';
		$image = $thumb !== '' ? dre_img(BASE_URL_IMG . 'project/thumb/' . rawurlencode($thumb)) : BASE_URL . 'admin_nsrdwsc/assets/media/logos/logo-light.png';

		$community = buy_property_clean_community($row['comm_heading'] ?? '', $row['proj_location'] ?? '');
		$location = trim((string) ($row['proj_location'] ?? '')) ?: $community;

		$by_slug[$slug] = [
			'id' => (int) $row['prj_id'],
			'type_id' => (int) $row['prj_type_id'],
			'type_label' => $route['label'],
			'name' => $name,
			'slug' => $slug,
			'url' => page_link($slug, $route['prefix'] . '/' . $slug),
			'image' => $image,
			'community' => $community,
			'location' => $location,
			'price' => $price,
			'price_label' => $price > 0 ? 'AED ' . number_format($price) : 'Price on request',
			'beds_label' => $beds_label,
			'baths_num' => $baths,
			'area' => $area,
			'area_label' => $area > 0 ? number_format($area) . ' sq ft' : '',
			'whatsapp' => buy_property_whatsapp_url($name, $price, BASE_URL . $route['prefix'] . '/' . $slug),
		];
	}

	// Keep the cookie's own order (most recently added usually last/first depending on the JS).
	$ordered = [];
	foreach ($slugs as $slug) {
		if (isset($by_slug[$slug])) {
			$ordered[] = $by_slug[$slug];
		}
	}
	return $ordered;
}

// Admin > Wishlist Activity: top wishlisted properties and top pages, from tbl_wishlist_log.
function get_wishlist_admin_stats($days = 30)
{
	$days = max(1, (int) $days);

	$top_properties = db_all(
		"SELECT proj_slug, proj_name, prj_type_id,
					SUM(wish_action = 'add') AS adds,
					SUM(wish_action = 'remove') AS removes
			FROM tbl_wishlist_log
			WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
			GROUP BY proj_slug, proj_name, prj_type_id
			ORDER BY adds DESC
			LIMIT 20",
		[$days]
	);

	$top_pages = db_all(
		"SELECT page_url, COUNT(*) AS adds
			FROM tbl_wishlist_log
			WHERE wish_action = 'add' AND page_url IS NOT NULL AND page_url != ''
			AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
			GROUP BY page_url
			ORDER BY adds DESC
			LIMIT 20",
		[$days]
	);

	$totals = db_row(
		"SELECT
				SUM(wish_action = 'add') AS total_adds,
				SUM(wish_action = 'remove') AS total_removes,
				COUNT(DISTINCT wish_uid) AS unique_visitors
			FROM tbl_wishlist_log
			WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)",
		[$days]
	) ?: ['total_adds' => 0, 'total_removes' => 0, 'unique_visitors' => 0];

	$routes = wishlist_type_routes();
	foreach ($top_properties as &$row) {
		$row['type_label'] = $routes[(int) $row['prj_type_id']]['label'] ?? '';
		$row['url'] = page_link($row['proj_slug'], ($routes[(int) $row['prj_type_id']]['prefix'] ?? 'property') . '/' . $row['proj_slug']);
	}
	unset($row);

	return [
		'days' => $days,
		'totals' => $totals,
		'top_properties' => $top_properties,
		'top_pages' => $top_pages,
	];
}

/* ---- Blog audio (Listen, server-generated) ----
   Generates a real narration for a blog article once per article+language and caches it as a
   static .mp3 under admin_nsrdwsc/assets/media/blog/audio/ — every visitor after the first
   just gets that cached file served, so this costs nothing on repeat requests (fits shared
   hosting: no model, no background process, just a one-time outbound HTTP call per chunk).
   Uses Google Translate's free, keyless TTS endpoint — the same voice Google Translate's own
   "listen" button uses. It is an unofficial endpoint with no documented uptime/rate guarantee
   and a short per-request text limit, so callers must treat a failure here as expected and
   fall back to the browser's own voice (done in custom.js). StreamElements' TTS endpoint,
   used here previously, now returns 401 (it started requiring an API key), hence this one. */

function blog_audio_cache_dir()
{
    return __DIR__ . '/../admin_nsrdwsc/assets/media/blog/audio/';
}

function blog_audio_lang_code($lang)
{
    // Accepts a BCP-47 tag like "hi-IN" (from the Listen language <select>) and returns the
    // two-letter code Google Translate's endpoint expects ("hi").
    $prefix = strtolower(substr((string) $lang, 0, 2));
    return $prefix !== '' ? $prefix : 'en';
}

function blog_audio_cache_path($slug, $lang)
{
    $safe = preg_replace('/[^a-z0-9\-]/i', '', (string) $slug);
    return blog_audio_cache_dir() . $safe . '-' . blog_audio_lang_code($lang) . '.mp3';
}

function blog_audio_cache_url($slug, $lang)
{
    $safe = preg_replace('/[^a-z0-9\-]/i', '', (string) $slug);
    return BASE_URL_IMG . 'blog/audio/' . $safe . '-' . blog_audio_lang_code($lang) . '.mp3';
}

// Splits narration text into pieces short enough for one TTS request — Google Translate's
// endpoint silently truncates (or errors on) anything much past ~200 characters — breaking on
// sentence boundaries where possible.
function chunk_text_for_tts($text, $max = 180)
{
    $sentences = preg_split('/(?<=[.!?])\s+/', $text) ?: [$text];
    $out = [];
    foreach ($sentences as $s) {
        while (mb_strlen($s) > $max) {
            $cut = mb_strrpos(mb_substr($s, 0, $max), ' ');
            if ($cut === false || $cut <= 0) {
                $cut = $max;
            }
            $out[] = trim(mb_substr($s, 0, $cut));
            $s = trim(mb_substr($s, $cut));
        }
        if ($s !== '') {
            $out[] = $s;
        }
    }
    return $out;
}

// Like chunk_text_for_tts(), but greedily packs whole sentences together up to $max characters
// per chunk instead of emitting one chunk per sentence. chunk_text_for_tts()'s $max only ever
// splits a single sentence that is itself longer than $max — it does not combine short sentences
// — so raising its $max alone does not reduce the number of chunks for ordinary prose. Used for
// Edge-TTS narration, where each chunk is one paced, rate-limited network request (see
// fetch_tts_chunks_mp3_parallel()), so fewer/larger chunks matter; Edge-TTS accepts a full
// paragraph per request, unlike the old Google Translate TTS endpoint this was built around.
function pack_sentences_for_tts($text, $max = 3000)
{
    $sentences = chunk_text_for_tts($text, $max);
    $out = [];
    $current = '';
    foreach ($sentences as $s) {
        if ($current !== '' && mb_strlen($current) + 1 + mb_strlen($s) > $max) {
            $out[] = $current;
            $current = $s;
        } else {
            $current = $current === '' ? $s : $current . ' ' . $s;
        }
    }
    if ($current !== '') {
        $out[] = $current;
    }
    return $out;
}

// Microsoft Edge's free, keyless on-device-quality neural voices (via afaya/edge-tts), one per
// language — picked and confirmed by ear (Admin, Dec 2026): Arabic uses the UAE accent, slowed
// 15%, since DRE Homes' own audience found the default-speed Saudi-accented voice hard to follow.
function blog_tts_voice($lang_code)
{
    $voices = [
        'en' => ['en-US-GuyNeural', '+0%'],
        'ar' => ['ar-AE-HamdanNeural', '-15%'],
        'hi' => ['hi-IN-MadhurNeural', '+0%'],
        'ur' => ['ur-PK-AsadNeural', '+0%'],
        'fr' => ['fr-FR-HenriNeural', '+0%'],
        'es' => ['es-ES-AlvaroNeural', '+0%'],
        'ru' => ['ru-RU-DmitryNeural', '+0%'],
    ];
    return $voices[$lang_code] ?? $voices['en'];
}

// Fetches one chunk's narration as MP3 bytes via Microsoft Edge's neural TTS, or false on any
// failure (network error, unsupported voice, empty body) — never throws, so the caller can fall
// back. Edge-TTS's own protocol is a synchronous per-request WebSocket call, so this cannot be
// parallelised like the old curl_multi Google Translate approach; the chunks are instead fetched
// one at a time inside fetch_tts_chunks_mp3_parallel()'s loop, each paced apart so Microsoft's own
// endpoint (which answers with HTTP 429 to requests fired back-to-back) does not refuse them.
function fetch_tts_chunk_mp3($text, $lang_code)
{
    $results = fetch_tts_chunks_mp3_parallel([$text], $lang_code);
    return $results[0];
}

// Fetches every chunk's narration MP3, one request at a time (Edge-TTS has no batch/parallel
// mode), pausing ~3s between requests — confirmed by testing (Dec 2026) that anything faster
// gets refused with HTTP 429. Each chunk is retried once after a longer pause on a 429. Returns
// an array in the same order as $texts, each entry either the MP3 bytes or false for that chunk.
function fetch_tts_chunks_mp3_parallel($texts, $lang_code)
{
    $results = array_fill(0, count($texts), false);
    if (empty($texts)) {
        return $results;
    }

    require_once __DIR__ . '/../vendor/autoload.php';
    [$voice, $rate] = blog_tts_voice($lang_code);

    foreach ($texts as $i => $text) {
        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $tts = new \Afaya\EdgeTTS\Service\EdgeTTS();
                $tts->synthesize($text, $voice, [
                    'rate' => $rate,
                    'outputFormat' => \Afaya\EdgeTTS\Config\Constants::OUTPUT_FORMAT['AUDIO_24KHZ_96KBITRATE_MONO_MP3'],
                ]);
                $info = $tts->getAudioInfo();
                if (($info['size'] ?? 0) >= 500) {
                    $results[$i] = $tts->toRaw();
                    break;
                }
            } catch (\Throwable $e) {
                error_log('Edge-TTS request failed (' . $voice . ', attempt ' . ($attempt + 1) . '): ' . $e->getMessage());
            }
            sleep($attempt === 0 ? 5 : 1); // back off longer after a likely 429 before giving up
        }
        if ($i < count($texts) - 1) {
            sleep(3); // pace every request apart, not just the ones that failed
        }
    }

    return $results;
}

// Translates one short piece of text with LibreTranslate (github.com/LibreTranslate/LibreTranslate),
// an open-source translation engine. Tried first of all: it has nothing to do with Google or
// MyMemory, so a shared-hosting IP that both of those already rate-limit/exhaust (confirmed on
// this project — MyMemory's daily free quota exhausted, Google returning HTTP 429) is usually
// still fresh with it. Several community-run public instances are tried in turn since any one
// of them can be down or itself rate-limited. Returns false on any failure, so the caller falls
// back to fetch_mymemory_translation(), then fetch_google_translation(), then the original text.
function fetch_libretranslate_translation($text, $target_lang_code, $source_lang_code = 'en')
{
    static $consecutive_failures = 0;
    if ($consecutive_failures >= 2) {
        return false;
    }

    $text = trim((string) $text);
    if ($text === '') {
        return '';
    }

    // Free, keyless, community-run LibreTranslate instances. Order matters: the first to answer
    // successfully wins for this request, but every one that errors counts toward the shared
    // failure counter above so a fully-down set of mirrors doesn't retry endlessly on this page.
    $instances = [
        'https://translate.fedilab.app/translate',
        'https://translate.argosopentech.com/translate',
        'https://libretranslate.de/translate',
    ];

    $payload = json_encode([
        'q' => $text,
        'source' => $source_lang_code,
        'target' => $target_lang_code,
        'format' => 'text',
    ]);

    foreach ($instances as $url) {
        $body = false;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            ]);
            $result = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            if ($result !== false && $code === 200) {
                $body = $result;
            } else {
                error_log('LibreTranslate request failed (' . $url . '): HTTP ' . $code . ' ' . $err);
            }
        } elseif (ini_get('allow_url_fopen')) {
            $context = stream_context_create(['http' => [
                'method' => 'POST',
                'timeout' => 12,
                'header' => "Content-Type: application/json\r\nAccept: application/json\r\nUser-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36\r\n",
                'content' => $payload,
                'ignore_errors' => true,
            ]]);
            $result = @file_get_contents($url, false, $context);
            if ($result !== false) {
                $body = $result;
            } else {
                error_log('LibreTranslate request failed (' . $url . '): file_get_contents error');
            }
        } else {
            return false;
        }

        if ($body === false) {
            continue; // try the next instance
        }

        $decoded = json_decode($body, true);
        $translated = trim((string) ($decoded['translatedText'] ?? ''));
        if ($translated !== '') {
            $consecutive_failures = 0;
            return $translated;
        }
    }

    $consecutive_failures++;
    return false;
}

// Translates one short piece of text with MyMemory's free, keyless API
// (api.mymemory.translated.net). Tried after LibreTranslate, before Google: it tolerates
// shared-hosting IPs better than Google's endpoint, but its free daily quota is shared across
// every site using it from the same IP and can run out (confirmed on this project — see the
// error log for "MYMEMORY WARNING"). Returns false on any failure, so the caller falls back to
// fetch_google_translation() and then to the original text.
function fetch_mymemory_translation($text, $target_lang_code, $source_lang_code = 'en')
{
    static $consecutive_failures = 0;
    if ($consecutive_failures >= 2) {
        return false;
    }

    $text = trim((string) $text);
    if ($text === '') {
        return '';
    }

    $url = 'https://api.mymemory.translated.net/get?langpair=' . rawurlencode($source_lang_code) . '|' . rawurlencode($target_lang_code)
        . '&q=' . rawurlencode($text);

    $body = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        ]);
        $result = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($result !== false && $code === 200) {
            $body = $result;
        } else {
            error_log('MyMemory translate request failed: HTTP ' . $code . ' ' . $err);
        }
    } elseif (ini_get('allow_url_fopen')) {
        $context = stream_context_create(['http' => [
            'timeout' => 15,
            'header' => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36\r\n",
        ]]);
        $result = @file_get_contents($url, false, $context);
        if ($result !== false) {
            $body = $result;
        } else {
            error_log('MyMemory translate request failed: file_get_contents error');
        }
    }

    if ($body === false) {
        $consecutive_failures++;
        return false;
    }

    $decoded = json_decode($body, true);
    $translated = trim((string) ($decoded['responseData']['translatedText'] ?? ''));
    // MyMemory returns a translatedText that still equals the source on quota/invalid-pair errors.
    if ($translated === '' || stripos($translated, 'MYMEMORY WARNING') !== false || stripos($translated, 'INVALID') !== false) {
        $consecutive_failures++;
        return false;
    }

    $consecutive_failures = 0;
    return $translated;
}

// changes the *voice accent* for its `tl` language, it never translates the words. Without
// this, picking Arabic or Hindi in the Listen language picker read the English article out
// loud with an Arabic/Hindi-sounding voice instead of actually speaking Arabic/Hindi. Returns
// false on any failure, so the caller can fall back to the original English text.
function fetch_google_translation($text, $target_lang_code, $source_lang_code = 'en')
{
    static $consecutive_failures = 0;
    if ($consecutive_failures >= 2) {
        return false; // avoid hanging the whole request if outbound Google Translate is blocked/throttled
    }

    // translate.googleapis.com and translate.google.com both serve this endpoint; some hosts
    // block/throttle one but not the other, so both are tried before giving up. Each is also
    // retried once after a short pause, since a single dropped connection on shared hosting
    // should not be enough to fall back to untranslated text.
    $hosts = ['translate.googleapis.com', 'translate.google.com'];
    $body = false;

    foreach ($hosts as $host) {
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $url = 'https://' . $host . '/translate_a/single?client=gtx&sl=' . rawurlencode($source_lang_code)
                . '&tl=' . rawurlencode($target_lang_code) . '&dt=t&q=' . rawurlencode($text);

            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 8,
                    CURLOPT_TIMEOUT => 15,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                ]);
                $result = curl_exec($ch);
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $err = curl_error($ch);
                curl_close($ch);
                if ($result !== false && $code === 200) {
                    $body = $result;
                    break 2;
                }
                error_log('Google Translate request failed (' . $host . ', attempt ' . ($attempt + 1) . '): HTTP ' . $code . ' ' . $err);
            } elseif (ini_get('allow_url_fopen')) {
                $context = stream_context_create(['http' => [
                    'timeout' => 15,
                    'header' => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36\r\n",
                ]]);
                $result = @file_get_contents($url, false, $context);
                if ($result !== false) {
                    $body = $result;
                    break 2;
                }
                error_log('Google Translate request failed (' . $host . ', attempt ' . ($attempt + 1) . '): file_get_contents error');
            } else {
                error_log('Google Translate request failed: neither curl nor allow_url_fopen is available on this server');
                return false;
            }
            usleep(300000); // 300ms before retrying/switching host
        }
    }

    if ($body === false) {
        $consecutive_failures++;
        return false;
    }

    // The endpoint replies with a nested JSON array; the translated text is the first element
    // of every item in its first array: [[["translated bit","source bit",...], ...], ...]
    $decoded = json_decode($body, true);
    if (!is_array($decoded) || empty($decoded[0]) || !is_array($decoded[0])) {
        $consecutive_failures++;
        return false;
    }

    $translated = '';
    foreach ($decoded[0] as $segment) {
        if (isset($segment[0])) {
            $translated .= $segment[0];
        }
    }

    if ($translated === '') {
        $consecutive_failures++;
        return false;
    }

    $consecutive_failures = 0;
    return $translated;
}

// Translates a full-length article body: splits it into pieces short enough for one request
// to the endpoint above (it silently truncates very long queries), translates each, and joins
// them back together. Returns the original text unchanged if translation isn't needed or any
// piece fails, so a partial/garbled translation is never produced.
function translate_for_narration($text, $target_lang_code, $source_lang_code = 'en')
{
    $text = trim((string) $text);
    if ($text === '' || $target_lang_code === $source_lang_code) {
        return $text;
    }

    // MyMemory's free tier limits each request to ~500 bytes, well under Google's own limit,
    // so chunks are kept small enough for every translator tried below to accept.
    $pieces = chunk_text_for_tts($text, 450);
    $translated = [];
    foreach ($pieces as $piece) {
        $result = fetch_libretranslate_translation($piece, $target_lang_code, $source_lang_code);
        if ($result === false) {
            $result = fetch_mymemory_translation($piece, $target_lang_code, $source_lang_code);
        }
        if ($result === false) {
            $result = fetch_google_translation($piece, $target_lang_code, $source_lang_code);
        }
        if ($result === false) {
            return $text; // one piece failed on every translator — speak the original rather than a mixed result
        }
        $translated[] = $result;
    }

    return implode(' ', $translated);
}

// Fixed, never-changing disclaimer string spoken at the start of every narration — pre-translated
// by hand for the Listen language dropdown's options so it never needs a live translation API
// call (which can fail on a rate-limited host and silently leave it in English). Falls back to
// a live call only for a language not in this list.
function blog_narration_disclaimer_translation($lang_code)
{
    $disclaimer = 'This voice is generated by AI for DRE Homes users.';
    $known = [
        'ar' => 'يتم إنشاء هذا الصوت بواسطة الذكاء الاصطناعي لمستخدمي DRE Homes.',
        'hi' => 'यह आवाज़ DRE Homes उपयोगकर्ताओं के लिए AI द्वारा बनाई गई है।',
        'ur' => 'یہ آواز DRE Homes صارفین کے لیے AI کے ذریعے تیار کی گئی ہے۔',
        'fr' => 'Cette voix est générée par IA pour les utilisateurs de DRE Homes.',
        'es' => 'Esta voz es generada por IA para los usuarios de DRE Homes.',
        'ru' => 'Этот голос создан искусственным интеллектом для пользователей DRE Homes.',
        'zh' => '此语音由人工智能为 DRE Homes 用户生成。',
    ];

    return $known[$lang_code] ?? translate_for_narration($disclaimer, $lang_code);
}

// Builds (or reuses) the cached narration MP3 for a blog article in one language, using
// Microsoft Edge's free neural voices (see blog_tts_voice()). Returns the public URL on
// success, or null if the article has no text or the TTS endpoint could not be reached (any
// already-fetched chunks for this attempt are discarded, not partially cached).
function generate_blog_audio($slug, $lang = 'en-US')
{
    $cache_path = blog_audio_cache_path($slug, $lang);
    if (is_file($cache_path) && filesize($cache_path) > 0) {
        return blog_audio_cache_url($slug, $lang);
    }

    $blog = db_row(
        "SELECT blog_heading, blog_short_descp, blog_long_descp FROM tbl_blog WHERE TRIM(blog_slug) = ? AND is_active = '1' LIMIT 1",
        [$slug]
    );
    if (!$blog) {
        return null;
    }

    $title = trim(html_entity_decode(strip_tags((string) $blog['blog_heading']), ENT_QUOTES, 'UTF-8'));
    $body = trim(html_entity_decode(strip_tags((string) ($blog['blog_long_descp'] ?: $blog['blog_short_descp'])), ENT_QUOTES, 'UTF-8'));
    $body = preg_replace('/\s+/', ' ', $body);
    if ($body === '') {
        return null;
    }

    $disclaimer = 'This voice is generated by AI for DRE Homes users.';
    $lang_code = blog_audio_lang_code($lang);

    // Articles are written in English; for any other language actually translate the words
    // first — fetch_tts_chunk_mp3() below only picks an accent for the $lang_code it's given,
    // it never translates, so without this the "Arabic"/"Hindi" options just read the English
    // text aloud with a different accent instead of really speaking Arabic/Hindi.
    if ($lang_code !== 'en') {
        // Reuse the already-translated article text from the blog-translation cache (the same
        // file blog-single-ar.php reads) instead of calling the translation APIs again here.
        // Production's own IP is rate-limited by those APIs (confirmed), so a fresh call from
        // here can silently fail and fall back to the original English text — which still gets
        // spoken with a "$lang_code" accent, sounding like English read in an Arabic accent
        // instead of real Arabic. The cache was filled from an IP that isn't rate-limited, so
        // reading it here needs no network call at all for languages that have been warmed.
        $cached_path = blog_translation_cache_path($slug, $lang_code);
        $cached = is_file($cached_path) ? json_decode((string) file_get_contents($cached_path), true) : null;
        if (is_array($cached) && !empty($cached['data']['heading']) && !empty($cached['data']['content_html'])) {
            $title = trim(html_entity_decode(strip_tags((string) $cached['data']['heading']), ENT_QUOTES, 'UTF-8'));
            $body = trim(html_entity_decode(strip_tags((string) $cached['data']['content_html']), ENT_QUOTES, 'UTF-8'));
            $body = preg_replace('/\s+/', ' ', $body);
        } else {
            $title = translate_for_narration($title, $lang_code);
            $body = translate_for_narration($body, $lang_code);
        }
        $disclaimer = blog_narration_disclaimer_translation($lang_code);
    }

    $intro = $title !== '' ? $title . '. ' . $disclaimer : $disclaimer;
    // Edge-TTS (unlike Google Translate's old TTS endpoint) accepts a full paragraph in one
    // request, so chunks only need to stay under Microsoft's own request-size limit, not the
    // ~200-character limit the old Google endpoint silently truncated at. Keeping chunks large
    // means far fewer requests per article — important now that each request is paced 3s apart
    // to avoid Edge-TTS's own rate limit (see fetch_tts_chunks_mp3_parallel()).
    $chunks = array_merge(pack_sentences_for_tts($intro), pack_sentences_for_tts($body));

    // Despite the name (kept from the old Google Translate implementation, which really did run
    // these in parallel over curl_multi), fetch_tts_chunks_mp3_parallel() now fetches Edge-TTS
    // chunks one at a time, paced apart — seconds, not minutes, since there are far fewer of them.
    $mp3_chunks = fetch_tts_chunks_mp3_parallel($chunks, $lang_code);
    if (in_array(false, $mp3_chunks, true)) {
        return null; // at least one chunk failed — bail out rather than cache a half-read article
    }
    $audio = implode('', $mp3_chunks);

    if (!is_dir(blog_audio_cache_dir()) && !mkdir(blog_audio_cache_dir(), 0775, true) && !is_dir(blog_audio_cache_dir())) {
        return null; // can't create the cache folder (permissions) — nothing to serve
    }
    $tmp_path = $cache_path . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (file_put_contents($tmp_path, $audio) === false) {
        return null; // can't write (permissions) — don't report a URL that won't exist
    }
    rename($tmp_path, $cache_path); // atomic: concurrent requests never see a half-written file

    return blog_audio_cache_url($slug, $lang);
}

/* ---- Blog Arabic page (/our-blogs/<slug>-ar, blog-single-ar.php) ----
   A fully separate page from blog-single.php. Content always comes from the same
   tbl_blog row as the English page — only the display language differs — translated
   with the same keyless Google Translate endpoint used for blog audio narration
   (translate_for_narration(), above), and cached as a JSON file so the slow translation
   call only happens once per blog per edit, not on every visit. */

function blog_translation_cache_dir()
{
    return __DIR__ . '/../admin_nsrdwsc/assets/media/blog/translations/';
}

function blog_translation_cache_path($slug, $lang_code)
{
    $safe = preg_replace('/[^a-z0-9\-]/i', '', (string) $slug);
    return blog_translation_cache_dir() . $safe . '-' . $lang_code . '.json';
}

// Translates the text inside each top-level heading/paragraph/list-item block of admin HTML,
// keeping the tag and its id attribute (so table-of-contents anchors keep working) but
// dropping inner formatting (bold/links) — a reasonable first pass for machine translation.
function translate_html_blocks($html, $lang_code, $source_lang_code = 'en')
{
    return preg_replace_callback('/<(h[1-6]|p|li)([^>]*)>(.*?)<\/\1>/is', function ($m) use ($lang_code, $source_lang_code) {
        $plain = trim(html_entity_decode(strip_tags($m[3]), ENT_QUOTES, 'UTF-8'));
        if ($plain === '') {
            return $m[0];
        }
        $translated = translate_for_narration($plain, $lang_code, $source_lang_code);
        return '<' . $m[1] . $m[2] . '>' . e($translated) . '</' . $m[1] . '>';
    }, (string) $html);
}

// One blog article's data (blog-single.php's get_single_blog_data()) with every reader-facing
// text field translated into $lang_code, cached to a file keyed by the article's own content —
// if the admin edits the blog, the cache key changes and it retranslates on the next visit.
// Returns [] when the blog does not exist, or when translation could not be completed (so the
// page can fall back rather than cache and show a half-translated article).
function get_single_blog_data_translated($slug, $lang_code = 'ar')
{
    $base = get_single_blog_data($slug);
    if (!$base) {
        return [];
    }

    $hash = md5($base['heading'] . '|' . $base['short_descp'] . '|' . $base['content_html']);
    $cache_path = blog_translation_cache_path($base['slug'], $lang_code);
    if (is_file($cache_path)) {
        $cached = json_decode((string) file_get_contents($cache_path), true);
        if (is_array($cached) && ($cached['hash'] ?? '') === $hash && !empty($cached['data'])) {
            return array_replace_recursive($base, $cached['data']);
        }
    }

    $heading_t = translate_for_narration($base['heading'], $lang_code);
    $short_t = translate_for_narration($base['short_descp'], $lang_code);
    $content_t = translate_html_blocks($base['content_html'], $lang_code);
    // translate_for_narration() falls back to the original text on failure (it never throws).
    // A page must never 404 just because the outbound call to Google Translate failed (e.g. a
    // host that blocks/rate-limits it) — show the best-effort result (English where a piece
    // could not be translated) instead of hiding a real, existing article behind a 404.

    $toc_t = array_map(function ($t) use ($lang_code) {
        return array_merge($t, ['title' => translate_for_narration($t['title'], $lang_code)]);
    }, $base['toc']);
    $related_t = array_map(function ($r) use ($lang_code) {
        return array_merge($r, ['heading' => translate_for_narration($r['heading'], $lang_code)]);
    }, $base['related']);
    $prev_t = $base['prev'] ? array_merge($base['prev'], ['heading' => translate_for_narration($base['prev']['heading'], $lang_code)]) : null;
    $next_t = $base['next'] ? array_merge($base['next'], ['heading' => translate_for_narration($base['next']['heading'], $lang_code)]) : null;
    $meta_title_t = translate_for_narration($base['meta_tags']['meta_title'], $lang_code);
    $meta_descp_t = translate_for_narration($base['meta_tags']['meta_description'], $lang_code);

    $data = [
        'heading' => $heading_t,
        'short_descp' => $short_t,
        'content_html' => $content_t,
        'toc' => $toc_t,
        'related' => $related_t,
        'prev' => $prev_t,
        'next' => $next_t,
        'meta_tags' => ['meta_title' => $meta_title_t, 'meta_description' => $meta_descp_t],
        'url' => BASE_URL . 'our-blogs/' . $base['slug'] . '-' . $lang_code,
        'url_en' => BASE_URL . 'our-blogs/' . $base['slug'],
    ];

    $did_translate = ($lang_code === 'en') || ($heading_t !== $base['heading']) || ($content_t !== $base['content_html']);
    if ($did_translate) {
        if (!is_dir(blog_translation_cache_dir())) {
            @mkdir(blog_translation_cache_dir(), 0775, true);
        }
        if (is_dir(blog_translation_cache_dir())) {
            $tmp = $cache_path . '.' . bin2hex(random_bytes(4)) . '.tmp';
            if (file_put_contents($tmp, json_encode(['hash' => $hash, 'data' => $data], JSON_UNESCAPED_UNICODE)) !== false) {
                rename($tmp, $cache_path);
            }
        }
    }

    return array_replace_recursive($base, $data);
}

/* ---- Off-plan property Listen narration (single-property.php / single-property-ar.php) ----
   Same Edge-TTS engine and cache pattern as the blog's generate_blog_audio(), above — just
   reading the project's name + overview instead of a blog article's body. */

function property_audio_cache_dir()
{
    return __DIR__ . '/../admin_nsrdwsc/assets/media/property/audio/';
}

function property_audio_cache_path($slug, $lang)
{
    $safe = preg_replace('/[^a-z0-9\-]/i', '', (string) $slug);
    return property_audio_cache_dir() . $safe . '-' . blog_audio_lang_code($lang) . '.mp3';
}

function property_audio_cache_url($slug, $lang)
{
    $safe = preg_replace('/[^a-z0-9\-]/i', '', (string) $slug);
    return BASE_URL_IMG . 'property/audio/' . $safe . '-' . blog_audio_lang_code($lang) . '.mp3';
}

// Builds (or reuses) the cached narration MP3 for an off-plan project in one language. Returns
// the public URL on success, or null if the project has no text or the TTS endpoint could not
// be reached (see generate_blog_audio(), which this mirrors).
function generate_property_audio($slug, $lang = 'en-US')
{
    $cache_path = property_audio_cache_path($slug, $lang);
    if (is_file($cache_path) && filesize($cache_path) > 0) {
        return property_audio_cache_url($slug, $lang);
    }

    $lang_code = blog_audio_lang_code($lang);
    $disclaimer = 'This voice is generated by AI for DRE Homes users.';

    if ($lang_code !== 'en') {
        // Reuse the already-translated project text from the property-translation cache (the
        // same file single-property-ar.php reads) instead of calling the translation API again.
        $cached_path = property_translation_cache_path($slug, $lang_code);
        $cached = is_file($cached_path) ? json_decode((string) file_get_contents($cached_path), true) : null;
        if (is_array($cached) && !empty($cached['data']['name'])) {
            $title = $cached['data']['name'];
            $body_html = $cached['data']['overview_first_html'] ?? '';
            $body_html .= ' ' . ($cached['data']['overview_rest_html'] ?? '');
        } else {
            $base = get_offplan_project($slug);
            if (!$base) {
                return null;
            }
            $title = translate_for_narration($base['name'], $lang_code);
            $body_html = translate_html_blocks($base['overview_html'], $lang_code);
        }
        $disclaimer = blog_narration_disclaimer_translation($lang_code);
    } else {
        $base = get_offplan_project($slug);
        if (!$base) {
            return null;
        }
        $title = $base['name'];
        $body_html = $base['overview_html'];
    }

    $body = trim(html_entity_decode(strip_tags((string) $body_html), ENT_QUOTES, 'UTF-8'));
    $body = preg_replace('/\s+/', ' ', $body);
    $title = trim(html_entity_decode(strip_tags((string) $title), ENT_QUOTES, 'UTF-8'));
    if ($body === '' && $title === '') {
        return null;
    }

    $intro = $title !== '' ? $title . '. ' . $disclaimer : $disclaimer;
    $chunks = array_merge(pack_sentences_for_tts($intro), pack_sentences_for_tts($body));

    $mp3_chunks = fetch_tts_chunks_mp3_parallel($chunks, $lang_code);
    if (in_array(false, $mp3_chunks, true)) {
        return null;
    }
    $audio = implode('', $mp3_chunks);

    if (!is_dir(property_audio_cache_dir()) && !mkdir(property_audio_cache_dir(), 0775, true) && !is_dir(property_audio_cache_dir())) {
        return null;
    }
    $tmp_path = $cache_path . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (file_put_contents($tmp_path, $audio) === false) {
        return null;
    }
    rename($tmp_path, $cache_path);

    return property_audio_cache_url($slug, $lang);
}

/* ---- Off-plan property Arabic page (/property/ar/<slug>, single-property-ar.php) ----
   Same tbl_proj row as the English page (get_offplan_project()) — only the display language
   differs — translated with the same keyless engine used for the blog Arabic page
   (translate_for_narration(), above) and cached to a JSON file so the slow translation call
   only happens once per project per edit, not on every visit. */

function property_translation_cache_dir()
{
    return __DIR__ . '/../admin_nsrdwsc/assets/media/property/translations/';
}

function property_translation_cache_path($slug, $lang_code)
{
    $safe = preg_replace('/[^a-z0-9\-]/i', '', (string) $slug);
    return property_translation_cache_dir() . $safe . '-' . $lang_code . '.json';
}

// get_offplan_project() with every reader-facing text field translated into $lang_code,
// cached to a file keyed by the project's own content hash — if the admin edits the project,
// the cache key changes and it retranslates on the next visit. Returns [] when the project
// does not exist. Falls back to the English text for any field translation fails on
// (translate_for_narration() never throws), so the page never 404s over a translate failure.
// Cheap check for ai/cron/warm_property_translations.php: true when $slug already has a
// current (content-hash-matching) Arabic translation cached, so the cron can skip it without
// paying for a translate call. Mirrors the hash in get_offplan_project_translated() above.
function property_translation_is_cached($slug, $lang_code = 'ar')
{
    $base = get_offplan_project($slug);
    if (!$base) {
        return false;
    }
    $hash = md5($base['name'] . '|' . $base['overview_html'] . '|' . $base['location'] . '|' . $base['type'] . '|' . $base['payment_plan'] . '|' . $base['handover']);
    $cache_path = property_translation_cache_path($base['slug'], $lang_code);
    if (!is_file($cache_path)) {
        return false;
    }
    $cached = json_decode((string) file_get_contents($cache_path), true);
    return is_array($cached) && ($cached['hash'] ?? '') === $hash && !empty($cached['data']);
}

// Translates up to $limit off-plan projects that do not have a current Arabic cache yet,
// oldest prj_id first. Shared by ai/cron/warm_property_translations.php and
// trigger_daily_property_translation_warmup() below, so both stay in sync.
function warm_property_translations_batch($limit = 5, $lang_code = 'ar')
{
    $slugs = db_all(
        "SELECT TRIM(proj_slug) AS slug FROM tbl_proj
            WHERE is_active = '1' AND prj_type_id IN (1, 4) AND TRIM(proj_slug) <> ''
            ORDER BY prj_id ASC"
    );

    $warmed = 0;
    $checked = 0;
    foreach ($slugs as $row) {
        if ($warmed >= $limit) {
            break;
        }
        $checked++;
        if (property_translation_is_cached($row['slug'], $lang_code)) {
            continue;
        }
        get_offplan_project_translated($row['slug'], $lang_code);
        $warmed++;
        usleep(300000);
    }

    return ['warmed' => $warmed, 'checked' => $checked, 'total' => count($slugs)];
}

// No-server-cron daily trigger: call this once from common/footer.php (so it runs on normal
// site traffic). A plain file marker ("last run date") makes it a no-op — one fast file read,
// no DB query — on every page view except the first one after midnight; that first visitor's
// request claims the day by writing today's date, then the actual translation batch runs after
// the response has already been sent, so it never slows down that visitor's page load.
// Trade-off vs. a real cron: it only runs on actual traffic, so a day with zero visitors is
// skipped and simply tried again on the next visit.
function trigger_daily_property_translation_warmup($limit = 5)
{
    static $already_ran_this_request = false;
    if ($already_ran_this_request || php_sapi_name() === 'cli') {
        return;
    }
    $already_ran_this_request = true;

    $marker = property_translation_cache_dir() . '.daily-warm-marker';
    $today = date('Y-m-d');
    if (is_file($marker) && trim((string) @file_get_contents($marker)) === $today) {
        return;
    }
    if (!is_dir(property_translation_cache_dir()) && !@mkdir(property_translation_cache_dir(), 0775, true) && !is_dir(property_translation_cache_dir())) {
        return;
    }
    // Claim today's run first so a second visitor arriving a second later sees today's date
    // already written and skips straight past the check above instead of running twice.
    @file_put_contents($marker, $today);

    register_shutdown_function(function () use ($limit) {
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } else {
            if (function_exists('ignore_user_abort')) {
                ignore_user_abort(true);
            }
            while (ob_get_level() > 0) {
                ob_end_flush();
            }
            flush();
        }
        warm_property_translations_batch($limit);
    });
}

function get_offplan_project_translated($slug, $lang_code = 'ar')
{
    $base = get_offplan_project($slug);
    if (!$base) {
        return [];
    }

    $hash = md5($base['name'] . '|' . $base['overview_html'] . '|' . $base['location'] . '|' . $base['type'] . '|' . $base['payment_plan'] . '|' . $base['handover']);
    $cache_path = property_translation_cache_path($base['slug'], $lang_code);
    if (is_file($cache_path)) {
        $cached = json_decode((string) file_get_contents($cache_path), true);
        if (is_array($cached) && ($cached['hash'] ?? '') === $hash && !empty($cached['data'])) {
            return array_replace_recursive($base, $cached['data']);
        }
    }

    $name_t = translate_for_narration($base['name'], $lang_code);
    $sub_heading_t = translate_for_narration(plain_text($base['overview_title_html']), $lang_code);
    $overview_first_t = translate_html_blocks($base['overview_first_html'], $lang_code);
    $overview_rest_t = $base['overview_rest_html'] !== '' ? translate_html_blocks($base['overview_rest_html'], $lang_code) : '';
    $location_t = translate_for_narration($base['location'], $lang_code);
    $place_t = translate_for_narration($base['place'], $lang_code);
    $type_t = translate_for_narration($base['type'], $lang_code);
    $handover_t = translate_for_narration($base['handover'], $lang_code);
    $payment_plan_t = translate_for_narration($base['payment_plan'], $lang_code);
    $bedrooms_t = translate_for_narration($base['bedrooms'], $lang_code);
    $bedrooms_list_t = translate_for_narration($base['bedrooms_list'], $lang_code);
    $meta_title_t = translate_for_narration($base['meta']['meta_title'] ?? '', $lang_code);
    $meta_descp_t = translate_for_narration($base['meta']['meta_description'] ?? '', $lang_code);

    $amenities_t = array_map(function ($a) use ($lang_code) {
        return array_merge($a, ['name' => translate_for_narration($a['name'], $lang_code)]);
    }, $base['amenities']);
    $amenities_text_t = array_map(function ($p) use ($lang_code) {
        return translate_for_narration($p, $lang_code);
    }, $base['amenities_text']);
    $location_text_t = array_map(function ($p) use ($lang_code) {
        return translate_for_narration($p, $lang_code);
    }, $base['location_text']);
    $masterplan_text_t = array_map(function ($p) use ($lang_code) {
        return translate_for_narration($p, $lang_code);
    }, $base['masterplan_text']);
    $faqs_t = array_map(function ($fq) use ($lang_code) {
        return ['q' => translate_for_narration($fq['q'], $lang_code), 'a' => translate_for_narration($fq['a'], $lang_code)];
    }, $base['faqs']);
    $similar_t = array_map(function ($s) use ($lang_code) {
        return array_merge($s, [
            'name' => translate_for_narration($s['name'], $lang_code),
            'location' => translate_for_narration($s['location'], $lang_code),
            'badge' => translate_for_narration($s['badge'], $lang_code),
        ]);
    }, $base['similar']);

    $data = [
        'name' => $name_t,
        'title_html' => gold_last_word($name_t),
        'overview_title_html' => gold_last_word($sub_heading_t),
        'overview_first_html' => $overview_first_t,
        'overview_rest_html' => $overview_rest_t,
        'location' => $location_t,
        'place' => $place_t,
        'type' => $type_t,
        'handover' => $handover_t,
        'payment_plan' => $payment_plan_t,
        'bedrooms' => $bedrooms_t,
        'bedrooms_list' => $bedrooms_list_t,
        'amenities' => $amenities_t,
        'amenities_text' => $amenities_text_t,
        'location_text' => $location_text_t,
        'masterplan_text' => $masterplan_text_t,
        'faqs' => $faqs_t,
        'similar' => $similar_t,
        'meta' => array_merge($base['meta'], ['meta_title' => $meta_title_t, 'meta_description' => $meta_descp_t]),
        'url' => BASE_URL . 'property/ar/' . rawurlencode($base['slug']),
        'url_en' => $base['url'],
    ];

    $did_translate = ($name_t !== $base['name']) || ($overview_first_t !== $base['overview_first_html']);
    if ($did_translate) {
        if (!is_dir(property_translation_cache_dir())) {
            @mkdir(property_translation_cache_dir(), 0775, true);
        }
        if (is_dir(property_translation_cache_dir())) {
            $tmp = $cache_path . '.' . bin2hex(random_bytes(4)) . '.tmp';
            if (file_put_contents($tmp, json_encode(['hash' => $hash, 'data' => $data], JSON_UNESCAPED_UNICODE)) !== false) {
                rename($tmp, $cache_path);
            }
        }
    }

    return array_replace_recursive($base, $data);
}

function faq($id) {
    global $conn; // Aapka existing MySQLi database connection variable

    $faqs = [];
    $sql = "SELECT `proj_faq_id`, `proj_id`, `faq_heading`, `faq_descp`, `is_active`, `tstp` 
            FROM `tbl_proj_faq` 
            WHERE `proj_id` = ? AND `is_active` = 1 
            ORDER BY `proj_faq_id` ASC";

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $faqs[] = $row;
        }
        $stmt->close();
    }

    return $faqs;
}

/* ---- Property video tour (off-plan projects, tbl_proj_video_tour) ---- */

// Gallery photo file names for one project, in display order (same filter as get_offplan_project's photos).
function get_property_gallery_filenames($proj_id)
{
    $rows = db_all(
        "SELECT gallery_img FROM tbl_proj_gallery WHERE proj_id = ? AND is_active = '1' ORDER BY proj_gallery_id ASC",
        [(int) $proj_id]
    );
    $names = [];
    foreach ($rows as $r) {
        $name = trim((string) $r['gallery_img']);
        if ($name !== '' && is_file(dirname(__DIR__) . '/admin_nsrdwsc/assets/media/project/gallery/' . $name)) {
            $names[] = $name;
        }
    }
    return $names;
}

// Current video-tour row for a project, with a ready-to-use URL, stale-lock check, and
// gallery-change freshness flag ('is_stale'). Returns null when none exists yet.
function get_property_video_tour($proj_id)
{
    $proj_id = (int) $proj_id;
    $row = db_row('SELECT * FROM tbl_proj_video_tour WHERE proj_id = ?', [$proj_id]);
    if (!$row) {
        return null;
    }
    $config = require __DIR__ . '/../ai/config.php';
    $stale_secs = max(60, (int) ($config['video_tour_stale_seconds'] ?? 300));
    $row['video_url'] = '';
    $row['is_stale'] = false;

    if ($row['status'] === 'processing' && !empty($row['updated_at'])) {
        $age = time() - (int) strtotime($row['updated_at']);
        if ($age > $stale_secs) {
            $row['status'] = 'failed';
            $row['error_message'] = 'Previous build timed out. Please try again.';
        }
    }

    if ($row['status'] === 'done' && $row['video_file']) {
        $path = dirname(__DIR__) . '/admin_nsrdwsc/assets/media/project/video-tour/' . $row['video_file'];
        if (is_file($path)) {
            $row['video_url'] = BASE_URL_IMG . 'project/video-tour/' . rawurlencode($row['video_file']);
            $max = max(2, (int) ($config['video_tour_max_photos'] ?? 10));
            $current_sig = implode(',', array_slice(get_property_gallery_filenames($proj_id), 0, $max));
            if ($current_sig !== '' && $current_sig !== (string) ($row['source_images'] ?? '')) {
                $row['is_stale'] = true;
            }
        } else {
            $row['status'] = 'failed';
            $row['error_message'] = 'The video file is missing on the server.';
        }
    }
    return $row;
}

// How many video-tour builds have started today, site-wide and from one IP.
function property_video_tour_builds_today($ip = null)
{
    $total = (int) (db_row("SELECT COUNT(*) AS n FROM tbl_video_tour_build_log WHERE created_at >= CURDATE()")['n'] ?? 0);
    $from_ip = 0;
    if ($ip !== null) {
        $from_ip = (int) (db_row(
            "SELECT COUNT(*) AS n FROM tbl_video_tour_build_log WHERE ip_address = ? AND created_at >= CURDATE()",
            [$ip]
        )['n'] ?? 0);
    }
    return ['total' => $total, 'from_ip' => $from_ip];
}

function log_property_video_tour_build($proj_id, $ip)
{
    db_query('INSERT INTO tbl_video_tour_build_log (proj_id, ip_address) VALUES (?, ?)', [(int) $proj_id, (string) $ip]);
}

// Claims the "processing" slot for a project so two requests can't build the same tour at
// once. Allows reclaiming a stale 'processing' slot or rebuilding when gallery photos changed.
function claim_property_video_tour_slot($proj_id, $force_stale_rebuild = false)
{
    $proj_id = (int) $proj_id;
    $config = require __DIR__ . '/../ai/config.php';
    $stale_secs = max(60, (int) ($config['video_tour_stale_seconds'] ?? 300));
    $existing = db_row('SELECT status, updated_at FROM tbl_proj_video_tour WHERE proj_id = ?', [$proj_id]);

    if ($existing) {
        if ($existing['status'] === 'done' && !$force_stale_rebuild) {
            return false;
        }
        if ($existing['status'] === 'processing') {
            $age = !empty($existing['updated_at']) ? (time() - (int) strtotime($existing['updated_at'])) : 0;
            if ($age <= $stale_secs) {
                return false;
            }
        }
        db_query("UPDATE tbl_proj_video_tour SET status = 'processing', error_message = NULL, updated_at = NOW() WHERE proj_id = ?", [$proj_id]);
    } else {
        db_query(
            "INSERT INTO tbl_proj_video_tour (proj_id, status) VALUES (?, 'processing')",
            [$proj_id]
        );
    }
    return true;
}

// Runs the ffmpeg build for a project that has already claimed its slot.
// Removes any previously generated MP4 file once the new build succeeds.
function run_property_video_tour_build($proj_id)
{
    $proj_id = (int) $proj_id;
    require_once __DIR__ . '/../config/load.php';
    require_once __DIR__ . '/../ai/VideoTourBuilder.php';
    $config = require __DIR__ . '/../ai/config.php';
    $prev = db_row('SELECT video_file FROM tbl_proj_video_tour WHERE proj_id = ?', [$proj_id]);
    $old_file = (string) ($prev['video_file'] ?? '');

    try {
        $images = get_property_gallery_filenames($proj_id);
        $builder = VideoTourBuilder::fromConfig($config);
        $result = $builder->build($images);

        db_query(
            "UPDATE tbl_proj_video_tour SET status = 'done', video_file = ?, source_images = ?, error_message = NULL, updated_at = NOW() WHERE proj_id = ?",
            [$result['video_file'], $result['source_images'], $proj_id]
        );

        if ($old_file !== '' && $old_file !== $result['video_file']) {
            $old_path = dirname(__DIR__) . '/admin_nsrdwsc/assets/media/project/video-tour/' . $old_file;
            if (is_file($old_path)) {
                @unlink($old_path);
            }
        }
    } catch (Throwable $e) {
        error_log('Video tour build failed for project ' . $proj_id . ': ' . $e->getMessage());
        db_query(
            "UPDATE tbl_proj_video_tour SET status = 'failed', error_message = ?, updated_at = NOW() WHERE proj_id = ?",
            [mb_substr($e->getMessage(), 0, 490), $proj_id]
        );
    }

    return get_property_video_tour($proj_id);
}

/* ---- Luxury Live Cinema Tour: shared script builder & cached MP3 lookup ---- */

// Single source of truth for documentary narration lines and chapter captions, shared by
// single-property.php (instant 0ms HTML seed) and ajax/cinema-tour-voiceover.php (MP3 caching).
function build_cinema_tour_script(array $property, $scene_count = null)
{
    $name = trim(strip_tags((string) ($property['name'] ?? '')));
    $spoken_name = trim(preg_replace('/\s*\|\s*/', ', ', $name));
    $dev = trim(strip_tags((string) ($property['developer'] ?? '')));
    $loc = trim(strip_tags((string) ($property['location'] ?? '')));
    $type = trim(strip_tags((string) ($property['type'] ?? '')));
    $beds = trim(strip_tags((string) ($property['bedrooms'] ?? '')));
    $price = !empty($property['price']) ? trim(strip_tags((string) ($property['price_label'] ?? ''))) : '';
    $handover = trim(strip_tags((string) ($property['handover'] ?? '')));
    $plan = trim(strip_tags((string) ($property['payment_plan'] ?? '')));
    $amenities = !empty($property['amenities']) ? implode(', ', array_slice(array_column($property['amenities'], 'name'), 0, 4)) : '';

    $has_dev_in_name = ($dev !== '' && stripos($spoken_name, $dev) !== false);
    $has_loc_in_name = ($loc !== '' && stripos($spoken_name, $loc) !== false);
    $intro_line = "Welcome to {$spoken_name}"
        . (($dev !== '' && !$has_dev_in_name) ? ", presented by {$dev}" : '')
        . (($loc !== '' && !$has_loc_in_name) ? ", in {$loc}." : '.');

    $card_pool = array_values(array_filter([
        $type !== '' ? ['eyebrow' => 'The Residence', 'title' => $type, 'sub' => $loc !== '' ? 'Signature living in ' . $loc : 'Curated contemporary architecture', 'line' => "{$intro_line} Discover refined {$type} crafted for contemporary living."] : null,
        $beds !== '' ? ['eyebrow' => 'Spacious Layouts', 'title' => "{$beds} Bedrooms", 'sub' => 'Designed for light, privacy & refined indoor-outdoor flow', 'line' => "Featuring expansive {$beds} bedroom layouts, designed for natural light, privacy, and effortless indoor-outdoor flow."] : null,
        $price !== '' ? ['eyebrow' => 'Investment Guide', 'title' => "From {$price}", 'sub' => $handover !== '' ? "Estimated handover {$handover}" : 'Direct developer launch pricing', 'line' => "Starting from {$price}" . ($handover !== '' ? ", with anticipated handover in {$handover}." : '.')] : ($handover !== '' ? ['eyebrow' => 'Completion', 'title' => "Handover {$handover}", 'sub' => 'Off-plan opportunity with strong appreciation potential', 'line' => "An exceptional off-plan opportunity with anticipated handover in {$handover}."] : null),
        $plan !== '' ? ['eyebrow' => 'Flexible Terms', 'title' => $plan, 'sub' => 'Structured milestone schedule for global buyers', 'line' => "Flexible ownership is available with {$plan}, tailored for discerning global buyers."] : null,
        $amenities !== '' ? ['eyebrow' => 'Curated Lifestyle', 'title' => 'Resort-Inspired Amenities', 'sub' => str_replace(', ', ' · ', $amenities), 'line' => "Step into a resort-inspired lifestyle featuring {$amenities}."] : null,
        $dev !== '' ? ['eyebrow' => 'The Visionary', 'title' => "By {$dev}", 'sub' => $loc !== '' ? "{$loc}, UAE" : 'Presented exclusively by DRE Homes', 'line' => "Crafted by {$dev}, a name synonymous with timeless architectural excellence."] : null,
    ]));

    if ($scene_count === null) {
        $scene_count = count($property['photos'] ?? []);
    }
    $scene_count = max(1, min(10, (int) $scene_count));

    $lines = [];
    $captions = [];
    for ($i = 0; $i < $scene_count; $i++) {
        if (isset($card_pool[$i])) {
            $lines[] = $card_pool[$i]['line'];
            $captions[] = [
                'eyebrow' => $card_pool[$i]['eyebrow'],
                'title' => $card_pool[$i]['title'],
                'sub' => $card_pool[$i]['sub'],
            ];
        } else {
            $lines[] = "Explore another striking perspective of {$name}" . ($loc !== '' ? " in {$loc}." : '.');
            $captions[] = [
                'eyebrow' => $loc !== '' ? $loc : 'Gallery',
                'title' => $name,
                'sub' => $dev !== '' ? "By {$dev}" : '',
            ];
        }
    }

    // Natural, relevant closing credit on the final scene — represented & guided by DRE Homes
    $last_idx = count($lines) - 1;
    $closing_credit = 'Thoughtfully represented and guided by DRE Homes, from your first private viewing to handover and beyond.';
    $lines[$last_idx] = rtrim($lines[$last_idx], ". \t\n\r") . '. ' . $closing_credit;

    return ['lines' => $lines, 'captions' => $captions];
}

function cinema_tour_voiceover_paths($slug, array $lines, $lang = 'en-US')
{
    $lang_code = blog_audio_lang_code($lang);
    $safe_slug = preg_replace('/[^a-z0-9\-]/i', '', (string) $slug);
    $sig = substr(md5(implode('|', $lines) . '|' . $lang_code . '|v4'), 0, 10);
    $cache_dir = __DIR__ . '/../admin_nsrdwsc/assets/media/property/tour-vo/';
    $mp3_name = "{$safe_slug}-{$lang_code}-{$sig}.mp3";
    return [
        'lang_code' => $lang_code,
        'is_rtl' => in_array($lang_code, ['ar', 'ur'], true),
        'cache_dir' => $cache_dir,
        'mp3_name' => $mp3_name,
        'mp3_path' => $cache_dir . $mp3_name,
        'mp3_url' => BASE_URL_IMG . 'property/tour-vo/' . rawurlencode($mp3_name),
        'meta_path' => $cache_dir . "{$safe_slug}-{$lang_code}-{$sig}.json",
    ];
}

// Fast disk-only lookup for an already-cached studio neural voiceover pack (or null).
function get_cached_cinema_tour_voiceover($slug, array $lines, $lang = 'en-US')
{
    $p = cinema_tour_voiceover_paths($slug, $lines, $lang);
    if (!is_file($p['meta_path']) || !is_file($p['mp3_path']) || filesize($p['mp3_path']) <= 500) {
        return null;
    }
    $cached = json_decode((string) @file_get_contents($p['meta_path']), true);
    if (!is_array($cached) || empty($cached['lines'])) {
        return null;
    }
    return [
        'status' => 'success',
        'lang' => $lang,
        'rtl' => $p['is_rtl'],
        'audio_url' => $p['mp3_url'],
        'duration' => $cached['duration'] ?? 0,
        'segments' => $cached['segments'] ?? [],
        'lines' => $cached['lines'],
        'captions' => $cached['captions'] ?? [],
    ];
}
