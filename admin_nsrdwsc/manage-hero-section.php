<?php
include('db/config.php');
include('includes/header.php');
include('lock2.php');
include('includes/Logger.php');

// Nothing below runs unless someone is signed in.
if (empty($_SESSION['email_id'])) {
	exit;
}

$logger = new Logger($conn);

if (empty($_SESSION['admin_csrf'])) {
	$_SESSION['admin_csrf'] = bin2hex(random_bytes(16));
}

function set_e($text)
{
	return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Runs a prepared query and returns its rows (or true for a write).
function set_query($conn, $sql, array $params = [])
{
	try {
		$stmt = mysqli_prepare($conn, $sql);
		if (!$stmt) {
			error_log('Settings query failed: ' . mysqli_error($conn));
			return false;
		}
		if ($params) {
			$types = '';
			foreach ($params as $param) {
				$types .= is_int($param) ? 'i' : 's';
			}
			mysqli_stmt_bind_param($stmt, $types, ...$params);
		}
		if (!mysqli_stmt_execute($stmt)) {
			error_log('Settings query failed: ' . mysqli_stmt_error($stmt));
			mysqli_stmt_close($stmt);
			return false;
		}
		$result = mysqli_stmt_get_result($stmt);
		mysqli_stmt_close($stmt);
	} catch (mysqli_sql_exception $error) {
		error_log('Settings query failed: ' . $error->getMessage());
		return false;
	}
	if ($result === false) {
		return true;
	}
	$rows = [];
	while ($row = mysqli_fetch_assoc($result)) {
		$rows[] = $row;
	}
	return $rows;
}

// Ensure separate Preloader Image, Background Image, and Video columns exist cleanly.
function hero_ensure_columns($conn)
{
	$cols = [];
	foreach (set_query($conn, 'SHOW COLUMNS FROM tbl_hero_section') ?: [] as $col) {
		$cols[strtolower((string) $col['Field'])] = true;
	}
	$missing = [];
	if (!isset($cols['preloader_image'])) {
		$missing[] = "ADD COLUMN `preloader_image` VARCHAR(500) NULL DEFAULT NULL AFTER `media_path`";
	}
	if (!isset($cols['image_path'])) {
		$missing[] = "ADD COLUMN `image_path` VARCHAR(500) NULL DEFAULT NULL AFTER `preloader_image`";
	}
	if (!isset($cols['video_path'])) {
		$missing[] = "ADD COLUMN `video_path` VARCHAR(500) NULL DEFAULT NULL AFTER `image_path`";
	}
	if ($missing) {
		set_query($conn, 'ALTER TABLE tbl_hero_section ' . implode(', ', $missing));
		set_query($conn, "UPDATE tbl_hero_section SET video_path = media_path WHERE media_type = 'video' AND (video_path IS NULL OR video_path = '')");
		set_query($conn, "UPDATE tbl_hero_section SET image_path = media_path WHERE media_type = 'image' AND (image_path IS NULL OR image_path = '')");
	}
}
hero_ensure_columns($conn);

// Picture types by what the file really contains: real type => extension it is stored with.
const SET_IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
const SET_ICON_TYPES = ['image/vnd.microsoft.icon' => 'ico', 'image/x-icon' => 'ico'];
const SET_IMAGE_MAX = 5 * 1024 * 1024;

function set_check_upload($file, $label, $allow_icon = false)
{
	if (!is_array($file) || is_array($file['name']) || $file['error'] === UPLOAD_ERR_NO_FILE || (string) $file['name'] === '') {
		return ['', ''];
	}
	if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE || $file['size'] > SET_IMAGE_MAX) {
		return ['', "$label is too large (maximum 5 MB)."];
	}
	if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
		return ['', "$label could not be uploaded. Please try again."];
	}
	$types = SET_IMAGE_TYPES + ($allow_icon ? SET_ICON_TYPES : []);
	$extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
	if ($extension === 'jpeg' || $extension === 'jfif') {
		$extension = 'jpg';
	}
	$finfo = new finfo(FILEINFO_MIME_TYPE);
	$real = $finfo->file($file['tmp_name']);
	if (!in_array($extension, $types, true) || !isset($types[$real])) {
		return ['', "$label must be one of: " . strtoupper(implode(', ', array_unique(array_values($types)))) . '.'];
	}
	return [$types[$real], ''];
}

// Videos are checked the same way as pictures: by extension and by what the file really contains.
const WP_VIDEO_TYPES = ['video/mp4' => 'mp4', 'video/webm' => 'webm'];
const WP_VIDEO_MAX = 32 * 1024 * 1024;
function wp_check_video($file)
{
	if (!is_array($file) || is_array($file['name']) || $file['error'] === UPLOAD_ERR_NO_FILE || (string) $file['name'] === '') {
		return ['', ''];
	}
	if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE || $file['size'] > WP_VIDEO_MAX) {
		return ['', 'The video is too large (maximum 32 MB).'];
	}
	if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
		return ['', 'The video could not be uploaded. Please try again.'];
	}
	$extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
	$finfo = new finfo(FILEINFO_MIME_TYPE);
	$real = $finfo->file($file['tmp_name']);
	if (!in_array($extension, WP_VIDEO_TYPES, true) || !isset(WP_VIDEO_TYPES[$real])) {
		return ['', 'The video must be an MP4 or WEBM file.'];
	}
	return [WP_VIDEO_TYPES[$real], ''];
}

$t = 'tbl_hero_section';
$media_root = 'assets/media/';
$self = BASE_URL . 'manage-hero-section.php';
const HERO_HEAVY_BYTES = 8 * 1024 * 1024;

function hero_media_url($path, $media_root)
{
	$path = trim((string) $path);
	if ($path === '') {
		return '';
	}
	return BASE_URL . $media_root . implode('/', array_map('rawurlencode', explode('/', $path)));
}

function hero_legacy_poster($video_path, $media_root)
{
	$video_path = trim((string) $video_path);
	if ($video_path === '') {
		return '';
	}
	$poster = preg_replace('/(\.web)?\.[^.]+$/i', '.poster.jpg', $video_path);
	return $poster !== '' && is_file($media_root . $poster) ? $poster : '';
}

function hero_resolve_row(array $row, $media_root)
{
	$type = ($row['media_type'] ?? 'video') === 'image' ? 'image' : 'video';
	$legacy_path = trim((string) ($row['media_path'] ?? ''));
	$video = trim((string) ($row['video_path'] ?? ''));
	if ($video === '' && $type === 'video' && $legacy_path !== '') {
		$video = $legacy_path;
	}
	$image = trim((string) ($row['image_path'] ?? ''));
	if ($image === '' && $type === 'image' && $legacy_path !== '') {
		$image = $legacy_path;
	}
	$preloader = trim((string) ($row['preloader_image'] ?? ''));
	if ($preloader === '' && $video !== '') {
		$preloader = hero_legacy_poster($video, $media_root);
	}
	return [
		'id' => (int) ($row['id'] ?? 0),
		'screen' => (string) ($row['img_screen_size'] ?? 'desktop'),
		'mode' => $type,
		'preloader' => $preloader,
		'video' => $video,
		'image' => $image,
		'title' => trim((string) ($row['title'] ?? '')),
		'is_active' => (int) ($row['is_active'] ?? 0) === 1,
		'display_order' => (int) ($row['display_order'] ?? 0),
	];
}

// Safely remove a replaced/deleted media file only if no remaining row points to it.
function hero_unlink_if_unused($conn, $table, $path, $media_root, $include_legacy_variants = false)
{
	$path = trim((string) $path);
	if ($path === '' || strpos($path, '..') !== false) {
		return;
	}
	$in_use = set_query(
		$conn,
		"SELECT id FROM $table WHERE media_path = ? OR preloader_image = ? OR image_path = ? OR video_path = ? LIMIT 1",
		[$path, $path, $path, $path]
	);
	if ($in_use) {
		return;
	}
	$targets = [$path];
	if ($include_legacy_variants) {
		$base = preg_replace('/(\.web)?\.[a-z0-9]+$/i', '', $path);
		$targets[] = $base . '.web.mp4';
		// Keep legacy poster if any row resolved to it
		$poster = $base . '.poster.jpg';
		$poster_used = set_query($conn, "SELECT id FROM $table WHERE preloader_image = ? OR image_path = ? LIMIT 1", [$poster, $poster]);
		if (!$poster_used) {
			$targets[] = $poster;
		}
	}
	foreach (array_unique($targets) as $rel) {
		if ($rel !== '' && is_file($media_root . $rel)) {
			@unlink($media_root . $rel);
		}
	}
}

// ---------------------------------------------------------------
// Actions
// ---------------------------------------------------------------
$errors = [];
$posted_screen = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
	$action = is_string($_POST['wp_action'] ?? null) ? $_POST['wp_action'] : '';
	$id = (int) ($_POST['id'] ?? 0);
	$token_ok = is_string($_POST['csrf'] ?? null) && hash_equals($_SESSION['admin_csrf'], $_POST['csrf']);

	if (!$token_ok) {
		$errors[] = 'The form expired. Please try again.';
		if ($action !== 'save_view') {
			header('Location: ' . $self . '?done=expired');
			exit;
		}
	}

	if ($token_ok && $action === 'toggle' && $id > 0) {
		$found = set_query($conn, "SELECT * FROM $t WHERE id = ?", [$id]);
		if ($found) {
			$row = $found[0];
			$old_data = $logger->getOldRecordData($t, $id);
			$next_active = (int) $row['is_active'] === 1 ? 0 : 1;
			set_query($conn, "UPDATE $t SET is_active = ?, updated_at = NOW() WHERE id = ?", [$next_active, $id]);
			$logger->log('UPDATE', $t, $id, $old_data, $logger->getOldRecordData($t, $id), 'Hero ' . $row['img_screen_size'] . ': ' . ($next_active === 1 ? 'shown' : 'hidden'));
			header('Location: ' . $self . '?done=' . ($next_active === 1 ? 'shown' : 'hidden'));
			exit;
		}
	}

	if ($token_ok && $action === 'delete' && $id > 0) {
		$found = set_query($conn, "SELECT * FROM $t WHERE id = ?", [$id]);
		if ($found) {
			$row = $found[0];
			$old_data = $logger->getOldRecordData($t, $id);
			$logger->log('DELETE', $t, $id, $old_data, null, 'Hero item deleted: ' . $row['img_screen_size']);
			$logger->archiveDeletedRecord($t, $id, $old_data);
			if (set_query($conn, "DELETE FROM $t WHERE id = ?", [$id])) {
				hero_unlink_if_unused($conn, $t, $row['preloader_image'] ?? '', $media_root);
				hero_unlink_if_unused($conn, $t, $row['image_path'] ?? '', $media_root);
				hero_unlink_if_unused($conn, $t, $row['video_path'] ?? '', $media_root, true);
				hero_unlink_if_unused($conn, $t, $row['media_path'] ?? '', $media_root, ($row['media_type'] ?? '') === 'video');
			}
			header('Location: ' . $self . '?done=deleted');
			exit;
		}
	}

	if ($token_ok && $action === 'save_view') {
		$screen = ($_POST['screen'] ?? '') === 'mobile' ? 'mobile' : 'desktop';
		$posted_screen = $screen;
		$label_prefix = ucfirst($screen) . ' View';

		$existing = $id > 0
			? (set_query($conn, "SELECT * FROM $t WHERE id = ? AND img_screen_size = ?", [$id, $screen]) ?: [])
			: (set_query($conn, "SELECT * FROM $t WHERE img_screen_size = ? ORDER BY is_active DESC, display_order DESC, id DESC LIMIT 1", [$screen]) ?: []);
		$row = $existing ? $existing[0] : null;
		$resolved = $row ? hero_resolve_row($row, $media_root) : ['preloader' => '', 'video' => '', 'image' => ''];

		$mode = ($_POST['media_type'] ?? 'video') === 'image' ? 'image' : 'video';
		$is_active = isset($_POST['is_active']) ? 1 : 0;
		$title = mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 200);

		$remove_preloader = !empty($_POST['remove_preloader']);
		$remove_video = !empty($_POST['remove_video']);
		$remove_image = !empty($_POST['remove_image']);

		// Validate uploaded files
		list($pre_ext, $pre_err) = set_check_upload($_FILES['preloader_file'] ?? null, "$label_prefix Preloader Image");
		if ($pre_err !== '') {
			$errors[] = $pre_err;
		}
		list($img_ext, $img_err) = set_check_upload($_FILES['image_file'] ?? null, "$label_prefix Background Image");
		if ($img_err !== '') {
			$errors[] = $img_err;
		}
		list($vid_ext, $vid_err) = wp_check_video($_FILES['video_file'] ?? null);
		if ($vid_err !== '') {
			$errors[] = "$label_prefix Video: " . lcfirst($vid_err);
		}

		$next_preloader = $remove_preloader ? '' : $resolved['preloader'];
		$next_image = $remove_image ? '' : $resolved['image'];
		$next_video = $remove_video ? '' : $resolved['video'];

		if ($is_active === 1 && $mode === 'video' && $vid_ext === '' && $next_video === '') {
			$errors[] = "$label_prefix: Please upload a Video, or switch Display Mode to Image.";
		}
		if ($is_active === 1 && $mode === 'image' && $img_ext === '' && $next_image === '' && $pre_ext === '' && $next_preloader === '') {
			$errors[] = "$label_prefix: Please upload an Image (or Preloader Image), or switch Display Mode to Video.";
		}
		if ($pre_ext === '' && $img_ext === '' && $vid_ext === '' && $next_preloader === '' && $next_image === '' && $next_video === '') {
			$errors[] = "$label_prefix: Please upload at least a Preloader Image, Video, or Image.";
		}

		$uploaded_files = [];
		if (!$errors) {
			$move_file = function ($file_arr, $sub_dir, $ext) use ($media_root, &$uploaded_files, &$errors, $label_prefix) {
				if ($ext === '') {
					return '';
				}
				$rel = $sub_dir . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
				$target_dir = dirname($media_root . $rel);
				if (!is_dir($target_dir) && !@mkdir($target_dir, 0775, true)) {
					$errors[] = "$label_prefix upload folder ($target_dir) could not be created. Check directory permissions.";
					return '';
				}
				if (!is_writable($target_dir)) {
					$errors[] = "$label_prefix upload folder ($target_dir) is not writable by the web server.";
					return '';
				}
				if (!@move_uploaded_file($file_arr['tmp_name'], $media_root . $rel)) {
					$errors[] = "$label_prefix file could not be written to disk.";
					return '';
				}
				$uploaded_files[] = $rel;
				return $rel;
			};

			if ($pre_ext !== '') {
				$next_preloader = $move_file($_FILES['preloader_file'], 'hero/preloader/', $pre_ext);
			}
			if ($img_ext !== '') {
				$next_image = $move_file($_FILES['image_file'], 'hero/', $img_ext);
			}
			if ($vid_ext !== '') {
				$next_video = $move_file($_FILES['video_file'], 'hero/videos/', $vid_ext);
			}
		}

		if (!$errors) {
			$active_media_path = $mode === 'video'
				? ($next_video !== '' ? $next_video : ($next_image !== '' ? $next_image : $next_preloader))
				: ($next_image !== '' ? $next_image : ($next_preloader !== '' ? $next_preloader : $next_video));

			// Ensure this saved slot is the top priority for its screen size when live
			$max_order_row = set_query($conn, "SELECT COALESCE(MAX(display_order), 0) AS m FROM $t WHERE img_screen_size = ?", [$screen]);
			$top_order = $row ? max((int) $row['display_order'], (int) ($max_order_row[0]['m'] ?? 0)) : ((int) ($max_order_row[0]['m'] ?? 0) + 1);

			if ($row) {
				$row_id = (int) $row['id'];
				$old_data = $logger->getOldRecordData($t, $row_id);
				$saved = set_query(
					$conn,
					"UPDATE $t SET media_type = ?, media_path = ?, preloader_image = ?, image_path = ?, video_path = ?, title = ?, is_active = ?, display_order = ?, updated_at = NOW() WHERE id = ?",
					[$mode, $active_media_path, $next_preloader, $next_image, $next_video, $title, $is_active, $top_order, $row_id]
				);
				$record_id = $row_id;
			} else {
				$saved = set_query(
					$conn,
					"INSERT INTO $t (media_type, media_path, preloader_image, image_path, video_path, img_screen_size, title, is_active, display_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
					[$mode, $active_media_path, $next_preloader, $next_image, $next_video, $screen, $title, $is_active, $top_order]
				);
				$record_id = $saved ? (int) mysqli_insert_id($conn) : 0;
			}

			if (!$saved) {
				foreach ($uploaded_files as $rel) {
					if (is_file($media_root . $rel)) {
						@unlink($media_root . $rel);
					}
				}
				$errors[] = 'Could not save changes to database. Please try again.';
			} else {
				if ($row) {
					if ($resolved['preloader'] !== '' && $resolved['preloader'] !== $next_preloader) {
						hero_unlink_if_unused($conn, $t, $resolved['preloader'], $media_root);
					}
					if ($resolved['image'] !== '' && $resolved['image'] !== $next_image) {
						hero_unlink_if_unused($conn, $t, $resolved['image'], $media_root);
					}
					if ($resolved['video'] !== '' && $resolved['video'] !== $next_video) {
						hero_unlink_if_unused($conn, $t, $resolved['video'], $media_root, true);
					}
				}
				$logger->log($row ? 'UPDATE' : 'INSERT', $t, $record_id, $row ? $old_data : null, $logger->getOldRecordData($t, $record_id), "$label_prefix updated ($mode)");
				header('Location: ' . $self . '?done=saved_' . $screen);
				exit;
			}
		} else {
			foreach ($uploaded_files as $rel) {
				if (is_file($media_root . $rel)) {
					@unlink($media_root . $rel);
				}
			}
		}
	}
}

// ---------------------------------------------------------------
// Load primary Desktop & Mobile view rows + extra rows
// ---------------------------------------------------------------
$rows = set_query($conn, "SELECT * FROM $t ORDER BY display_order DESC, id DESC") ?: [];

$pick_primary = function ($screen) use ($rows) {
	$fallback = null;
	foreach ($rows as $r) {
		if (($r['img_screen_size'] ?? '') === $screen) {
			if ((int) $r['is_active'] === 1) {
				return $r;
			}
			if ($fallback === null) {
				$fallback = $r;
			}
		}
	}
	return $fallback;
};

$desktop_raw = $pick_primary('desktop');
$mobile_raw = $pick_primary('mobile');

$desktop = $desktop_raw ? hero_resolve_row($desktop_raw, $media_root) : ['id' => 0, 'screen' => 'desktop', 'mode' => 'video', 'preloader' => '', 'video' => '', 'image' => '', 'title' => '', 'is_active' => true, 'display_order' => 1];
$mobile = $mobile_raw ? hero_resolve_row($mobile_raw, $media_root) : ['id' => 0, 'screen' => 'mobile', 'mode' => 'image', 'preloader' => '', 'video' => '', 'image' => '', 'title' => '', 'is_active' => false, 'display_order' => 1];

$primary_ids = array_filter([$desktop['id'], $mobile['id']]);
$extra_rows = array_values(array_filter($rows, function ($r) use ($primary_ids) {
	return !in_array((int) $r['id'], $primary_ids, true);
}));

$notices = [
	'saved_desktop' => 'Desktop View hero settings saved.',
	'saved_mobile' => 'Mobile View hero settings saved.',
	'deleted' => 'Hero item deleted.',
	'hidden' => 'Item hidden from the website.',
	'shown' => 'Item shown on the website.',
	'expired' => 'Session token expired. Please try again.',
];
$done = is_string($_GET['done'] ?? null) ? $_GET['done'] : '';
$notice = $notices[$done] ?? '';
?>
<!--begin::Body-->

<body id="kt_body"
	class="header-fixed header-mobile-fixed subheader-enabled subheader-fixed aside-enabled aside-fixed aside-minimize-hoverable page-loading">
	<!--begin::Main-->
	<div id="kt_header_mobile" class="header-mobile align-items-center header-mobile-fixed">
		<a href="<?= BASE_URL ?>dashboard.php">
			<img alt="Logo" src="<?= BASE_URL ?>assets/media/logos/logo-light.png" />
		</a>
		<div class="d-flex align-items-center">
			<button class="btn p-0 burger-icon burger-icon-left" id="kt_aside_mobile_toggle"><span></span></button>
			<button class="btn p-0 burger-icon ml-4" id="kt_header_mobile_toggle"><span></span></button>
			<button class="btn btn-hover-text-primary p-0 ml-2" id="kt_header_mobile_topbar_toggle">
				<span class="svg-icon svg-icon-xl"><i class="bi bi-person-circle"></i></span>
			</button>
		</div>
	</div>

	<div class="d-flex flex-column flex-root">
		<div class="d-flex flex-row flex-column-fluid page">
			<?php include('includes/sidebar.php'); ?>
			<div class="d-flex flex-column flex-row-fluid wrapper" id="kt_wrapper">
				<div id="kt_header" class="header header-fixed">
					<div class="container-fluid d-flex align-items-stretch justify-content-between">
						<div class="header-menu-wrapper header-menu-wrapper-left" id="kt_header_menu_wrapper">
							<div id="kt_header_menu" class="header-menu header-menu-mobile header-menu-layout-default"></div>
						</div>
						<div class="topbar">
							<div class="topbar-item">
								<div class="btn btn-icon btn-icon-mobile w-auto btn-clean d-flex align-items-center btn-lg px-2" id="kt_quick_user_toggle">
									<span class="text-muted font-weight-bold font-size-base d-none d-md-inline mr-1">Hi,</span>
									<span class="text-dark-50 font-weight-bolder font-size-base d-none d-md-inline mr-3"><?= set_e($_SESSION['username'] ?? '') ?></span>
									<span class="symbol symbol-lg-35 symbol-25 symbol-light-success">
										<span class="symbol-label font-size-h5 font-weight-bold"><?= set_e(substr((string) ($_SESSION['username'] ?? 'A'), 0, 1)) ?></span>
									</span>
								</div>
							</div>
						</div>
					</div>
				</div>

				<div class="content d-flex flex-column flex-column-fluid dre-dash-content" id="kt_content">
					<div class="d-flex flex-column-fluid">
						<div class="container">
							<link href="<?= BASE_URL ?>assets/css/dre-dashboard.css?v=2" rel="stylesheet" type="text/css" />
							<link href="<?= BASE_URL ?>assets/css/dre-leads.css?v=1" rel="stylesheet" type="text/css" />
							<link href="<?= BASE_URL ?>assets/css/dre-projects.css?v=6" rel="stylesheet" type="text/css" />
							<link href="<?= BASE_URL ?>assets/css/dre-media.css?v=1" rel="stylesheet" type="text/css" />
							<link href="<?= BASE_URL ?>assets/css/dre-webpages.css?v=4" rel="stylesheet" type="text/css" />

							<div class="dre-dash dre-leads dre-projects dre-media dre-webpages">

								<!-- Header -->
								<div class="dre-glass dre-glass-dark dre-hero dre-leads-hero">
									<div>
										<h1>Home page hero</h1>
										<p>Manage Desktop View &amp; Mobile View independently with Preloader Image, Video, and Background Image.</p>
									</div>
									<div class="dre-leads-stats">
										<div>
											<strong><?= $desktop['is_active'] ? ucfirst($desktop['mode']) : 'Hidden' ?></strong>
											<span>Desktop View</span>
										</div>
										<div>
											<strong><?= $mobile['is_active'] ? ucfirst($mobile['mode']) : 'Desktop Fallback' ?></strong>
											<span>Mobile View</span>
										</div>
									</div>
									<div class="dre-actions">
										<a class="dre-primary" href="<?= set_e(BASE_URL_HOME) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> View home page</a>
									</div>
								</div>

								<div class="dre-leads-notice dre-site-note" role="note">
									<i class="bi bi-info-circle"></i>
									<span>
										<strong>Preloader Image</strong> renders instantly on first paint &amp; as video poster.
										<strong>Video</strong> plays when Display Mode is <em>Video</em>; <strong>Image</strong> shows when Display Mode is <em>Image</em>.
										When Mobile View is turned off, phones automatically inherit Desktop View.
									</span>
								</div>

								<?php if ($notice !== ''): ?>
									<div class="dre-leads-notice" role="status" id="wpNotice"><i class="bi bi-check-circle"></i> <?= set_e($notice) ?></div>
								<?php endif; ?>
								<?php if ($errors): ?>
									<div class="dre-leads-notice dre-media-problems" role="alert">
										<i class="bi bi-exclamation-triangle"></i> Nothing was saved yet:
										<ul>
											<?php foreach ($errors as $error): ?>
												<li><?= set_e($error) ?></li>
											<?php endforeach; ?>
										</ul>
									</div>
								<?php endif; ?>

								<!-- Dual Desktop & Mobile View Cards -->
								<div class="dre-hero-views">
									<?php foreach ([
										['key' => 'desktop', 'title' => 'Desktop View', 'icon' => 'bi-display', 'subtitle' => 'Screens wider than 768px (laptops & monitors)', 'data' => $desktop],
										['key' => 'mobile', 'title' => 'Mobile View', 'icon' => 'bi-phone', 'subtitle' => 'Screens up to 768px (optional override; falls back to Desktop)', 'data' => $mobile],
									] as $view):
										$vkey = $view['key'];
										$vd = $view['data'];
										$pre_url = hero_media_url($vd['preloader'], $media_root);
										$vid_url = hero_media_url($vd['video'], $media_root);
										$img_url = hero_media_url($vd['image'], $media_root);
										$vid_bytes = $vd['video'] !== '' && is_file($media_root . $vd['video']) ? filesize($media_root . $vd['video']) : 0;
										$pre_bytes = $vd['preloader'] !== '' && is_file($media_root . $vd['preloader']) ? filesize($media_root . $vd['preloader']) : 0;
										$img_bytes = $vd['image'] !== '' && is_file($media_root . $vd['image']) ? filesize($media_root . $vd['image']) : 0;
									?>
										<form method="post" action="<?= set_e($self) ?>" enctype="multipart/form-data" class="dre-glass dre-hero-view-card" data-view-form="<?= set_e($vkey) ?>">
											<input type="hidden" name="csrf" value="<?= set_e($_SESSION['admin_csrf']) ?>">
											<input type="hidden" name="wp_action" value="save_view">
											<input type="hidden" name="screen" value="<?= set_e($vkey) ?>">
											<input type="hidden" name="id" value="<?= (int) $vd['id'] ?>">

											<div class="dre-hv-head">
												<div class="dre-hv-title">
													<span class="dre-hv-ico"><i class="bi <?= set_e($view['icon']) ?>"></i></span>
													<div>
														<h3><?= set_e($view['title']) ?></h3>
														<small><?= set_e($view['subtitle']) ?></small>
													</div>
												</div>
												<span class="dre-pill <?= $vd['is_active'] ? 'dre-pill-good' : '' ?>">
													<?= $vd['is_active'] ? 'Live · ' . ucfirst($vd['mode']) : ($vkey === 'mobile' ? 'Inherits Desktop' : 'Hidden') ?>
												</span>
											</div>

											<div class="dre-hv-controls">
												<div class="dre-hv-mode" role="radiogroup" aria-label="<?= set_e($view['title']) ?> display mode">
													<span>Display Mode</span>
													<div class="dre-hv-mode-pills">
														<label>
															<input type="radio" name="media_type" value="video" <?= $vd['mode'] === 'video' ? 'checked' : '' ?>>
															<span><i class="bi bi-camera-video"></i> Video</span>
														</label>
														<label>
															<input type="radio" name="media_type" value="image" <?= $vd['mode'] === 'image' ? 'checked' : '' ?>>
															<span><i class="bi bi-image"></i> Image</span>
														</label>
													</div>
												</div>
												<label class="dre-proj-check dre-hv-active">
													<input type="checkbox" name="is_active" value="1" <?= $vd['is_active'] ? 'checked' : '' ?>>
													<span>Enable <?= set_e($view['title']) ?></span>
												</label>
											</div>

											<div class="dre-hv-slots">
												<!-- 1. Preloader Image -->
												<div class="dre-hv-slot">
													<div class="dre-hv-slot-top">
														<strong><i class="bi bi-lightning-charge"></i> 1. Preloader Image</strong>
														<?php if ($pre_bytes > 0): ?>
															<small><?= number_format($pre_bytes / 1024) ?> KB</small>
														<?php endif; ?>
													</div>
													<div class="dre-hv-preview" data-slot-preview>
														<?php if ($pre_url !== ''): ?>
															<img src="<?= set_e($pre_url) ?>" alt="<?= set_e($view['title']) ?> Preloader">
														<?php else: ?>
															<div class="dre-hv-empty"><i class="bi bi-image"></i><span>No preloader image</span></div>
														<?php endif; ?>
													</div>
													<input type="file" name="preloader_file" accept="image/jpeg,image/png,image/webp,image/gif" class="dre-hv-file" data-preview-type="image">
													<small class="dre-hv-help">Preloaded in &lt;head&gt; &amp; shown while video loads (JPG/PNG/WEBP, max 5 MB).</small>
													<?php if ($vd['preloader'] !== ''): ?>
														<label class="dre-hv-remove"><input type="checkbox" name="remove_preloader" value="1"> Remove preloader image</label>
													<?php endif; ?>
												</div>

												<!-- 2. Video -->
												<div class="dre-hv-slot<?= $vd['mode'] === 'video' ? ' is-selected' : '' ?>" data-mode-slot="video">
													<div class="dre-hv-slot-top">
														<strong><i class="bi bi-camera-video"></i> 2. Video</strong>
														<?php if ($vid_bytes > 0): ?>
															<small class="<?= $vid_bytes > HERO_HEAVY_BYTES ? 'dre-wp-warn' : '' ?>">
																<?= $vid_bytes >= 1048576 ? number_format($vid_bytes / 1048576, 1) . ' MB' : number_format($vid_bytes / 1024) . ' KB' ?>
															</small>
														<?php endif; ?>
													</div>
													<div class="dre-hv-preview" data-slot-preview>
														<?php if ($vid_url !== ''): ?>
															<video src="<?= set_e($vid_url) ?>#t=0.5" muted playsinline preload="metadata" controls></video>
														<?php else: ?>
															<div class="dre-hv-empty"><i class="bi bi-film"></i><span>No video uploaded</span></div>
														<?php endif; ?>
													</div>
													<input type="file" name="video_file" accept="video/mp4,video/webm" class="dre-hv-file" data-preview-type="video">
													<small class="dre-hv-help">MP4 or WEBM up to 32 MB (under 8 MB recommended).</small>
													<?php if ($vd['video'] !== ''): ?>
														<label class="dre-hv-remove"><input type="checkbox" name="remove_video" value="1"> Remove video</label>
													<?php endif; ?>
												</div>

												<!-- 3. Image -->
												<div class="dre-hv-slot<?= $vd['mode'] === 'image' ? ' is-selected' : '' ?>" data-mode-slot="image">
													<div class="dre-hv-slot-top">
														<strong><i class="bi bi-card-image"></i> 3. Image</strong>
														<?php if ($img_bytes > 0): ?>
															<small><?= number_format($img_bytes / 1024) ?> KB</small>
														<?php endif; ?>
													</div>
													<div class="dre-hv-preview" data-slot-preview>
														<?php if ($img_url !== ''): ?>
															<img src="<?= set_e($img_url) ?>" alt="<?= set_e($view['title']) ?> Background Image">
														<?php else: ?>
															<div class="dre-hv-empty"><i class="bi bi-card-image"></i><span>No background image</span></div>
														<?php endif; ?>
													</div>
													<input type="file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif" class="dre-hv-file" data-preview-type="image">
													<small class="dre-hv-help">Shown as the hero background when Display Mode is set to Image (max 5 MB).</small>
													<?php if ($vd['image'] !== ''): ?>
														<label class="dre-hv-remove"><input type="checkbox" name="remove_image" value="1"> Remove image</label>
													<?php endif; ?>
												</div>
											</div>

											<div class="dre-hv-foot">
												<label class="dre-hv-note">
													<span>Reference note (optional)</span>
													<input type="text" name="title" value="<?= set_e($vd['title']) ?>" maxlength="200" placeholder="<?= $vkey === 'desktop' ? 'e.g. Desktop skyline drone hero' : 'e.g. Mobile vertical showcase' ?>">
												</label>
												<button type="submit" class="dre-btn dre-btn-main"><i class="bi bi-check2"></i> Save <?= set_e($view['title']) ?></button>
											</div>
										</form>
									<?php endforeach; ?>
								</div>

								<?php if ($extra_rows): ?>
									<!-- Legacy / extra saved rows if any exist -->
									<div class="dre-glass dre-leads-list">
										<div class="dre-h">
											<h3>Other saved hero items <small><?= count($extra_rows) ?> older or tablet items</small></h3>
										</div>
										<div class="dre-media-grid dre-wp-grid">
											<?php foreach ($extra_rows as $er):
												$er_id = (int) $er['id'];
												$er_res = hero_resolve_row($er, $media_root);
												$er_live = $er_res['is_active'];
												$er_path = $er_res['mode'] === 'video' ? $er_res['video'] : ($er_res['image'] ?: $er_res['preloader']);
												$er_url = hero_media_url($er_path, $media_root);
											?>
												<div class="dre-media-card<?= $er_live ? '' : ' is-hidden' ?>">
													<div class="dre-media-frame">
														<?php if ($er_res['mode'] === 'video' && $er_url !== ''): ?>
															<video src="<?= set_e($er_url) ?>#t=0.5" muted playsinline preload="metadata" controls></video>
														<?php elseif ($er_url !== ''): ?>
															<img src="<?= set_e($er_url) ?>" alt="" loading="lazy">
														<?php endif; ?>
														<?php if (!$er_live): ?><span class="dre-pill dre-pill-bad">Hidden</span><?php endif; ?>
													</div>
													<div class="dre-wp-info">
														<strong><?= set_e(ucfirst($er_res['screen']) . ' · ' . ucfirst($er_res['mode'])) ?></strong>
														<?php if ($er_res['title'] !== ''): ?><small><?= set_e($er_res['title']) ?></small><?php endif; ?>
													</div>
													<div class="dre-media-actions">
														<form method="post" action="<?= set_e($self) ?>">
															<input type="hidden" name="csrf" value="<?= set_e($_SESSION['admin_csrf']) ?>">
															<input type="hidden" name="id" value="<?= $er_id ?>">
															<button type="submit" name="wp_action" value="toggle" class="dre-icon-btn" title="<?= $er_live ? 'Hide' : 'Show' ?>"><i class="bi <?= $er_live ? 'bi-eye-slash' : 'bi-eye' ?>"></i></button>
															<button type="submit" name="wp_action" value="delete" class="dre-icon-btn dre-media-delete" title="Delete" data-confirm="Delete this hero item and its files?"><i class="bi bi-trash"></i></button>
														</form>
													</div>
												</div>
											<?php endforeach; ?>
										</div>
									</div>
								<?php endif; ?>

							</div>

							<script>
								(function () {
									document.querySelectorAll('[data-confirm]').forEach(function (button) {
										button.addEventListener('click', function (event) {
											if (!window.confirm(button.getAttribute('data-confirm'))) {
												event.preventDefault();
											}
										});
									});

									document.querySelectorAll('[data-view-form]').forEach(function (form) {
										var radios = form.querySelectorAll('input[name="media_type"]');
										var updateModeHighlight = function () {
											var checked = form.querySelector('input[name="media_type"]:checked');
											var mode = checked ? checked.value : 'video';
											form.querySelectorAll('[data-mode-slot]').forEach(function (slot) {
												slot.classList.toggle('is-selected', slot.getAttribute('data-mode-slot') === mode);
											});
										};
										radios.forEach(function (r) { r.addEventListener('change', updateModeHighlight); });
										updateModeHighlight();
									});

									document.querySelectorAll('.dre-hv-file').forEach(function (input) {
										input.addEventListener('change', function () {
											var file = input.files && input.files[0];
											if (!file) return;
											var slot = input.closest('.dre-hv-slot');
											var box = slot && slot.querySelector('[data-slot-preview]');
											if (!box) return;
											box.innerHTML = '';
											var el = document.createElement(input.getAttribute('data-preview-type') === 'video' ? 'video' : 'img');
											el.src = URL.createObjectURL(file);
											if (el.tagName === 'VIDEO') {
												el.muted = true;
												el.controls = true;
												el.playsInline = true;
											}
											box.appendChild(el);
										});
									});

									if (window.history.replaceState && /[?&]done=/.test(window.location.search)) {
										window.history.replaceState(null, '', window.location.pathname);
									}
								})();
							</script>

						</div>
					</div>
				</div>

				<?php include('includes/footer-inner.php'); ?>
