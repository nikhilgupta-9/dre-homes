<?php
include('db/config.php');
include('includes/header.php');
include('lock2.php');
// This page shows sign-in records: stop here for anyone who is not signed in.
if (empty($_SESSION['email_id'])) {
	exit;
}

?>
<!--begin::Body-->

<body id="kt_body"
	class="header-fixed header-mobile-fixed subheader-enabled subheader-fixed aside-enabled aside-fixed aside-minimize-hoverable page-loading">
	<!--begin::Main-->
	<!--begin::Header Mobile-->
	<div id="kt_header_mobile" class="header-mobile align-items-center header-mobile-fixed">
		<!--begin::Logo-->
		<a href="index.html">
			<img alt="Logo" src="<?= BASE_URL ?>assets/media/logos/logo-light.png" />
		</a>
		<!--end::Logo-->
		<!--begin::Toolbar-->
		<div class="d-flex align-items-center">
			<!--begin::Aside Mobile Toggle-->
			<button class="btn p-0 burger-icon burger-icon-left" id="kt_aside_mobile_toggle">
				<span></span>
			</button>
			<!--end::Aside Mobile Toggle-->
			<!--begin::Header Menu Mobile Toggle-->
			<button class="btn p-0 burger-icon ml-4" id="kt_header_mobile_toggle">
				<span></span>
			</button>
			<!--end::Header Menu Mobile Toggle-->
			<!--begin::Topbar Mobile Toggle-->
			<button class="btn btn-hover-text-primary p-0 ml-2" id="kt_header_mobile_topbar_toggle">
				<span class="svg-icon svg-icon-xl">
					<!--begin::Svg Icon | path:<?= BASE_URL ?>assets/media/svg/icons/General/User.svg-->
					<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24px"
						height="24px" viewBox="0 0 24 24" version="1.1">
						<g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
							<polygon points="0 0 24 0 24 24 0 24" />
							<path
								d="M12,11 C9.790861,11 8,9.209139 8,7 C8,4.790861 9.790861,3 12,3 C14.209139,3 16,4.790861 16,7 C16,9.209139 14.209139,11 12,11 Z"
								fill="#000000" fill-rule="nonzero" opacity="0.3" />
							<path
								d="M3.00065168,20.1992055 C3.38825852,15.4265159 7.26191235,13 11.9833413,13 C16.7712164,13 20.7048837,15.2931929 20.9979143,20.2 C21.0095879,20.3954741 20.9979143,21 20.2466999,21 C16.541124,21 11.0347247,21 3.72750223,21 C3.47671215,21 2.97953825,20.45918 3.00065168,20.1992055 Z"
								fill="#000000" fill-rule="nonzero" />
						</g>
					</svg>
					<!--end::Svg Icon-->
				</span>
			</button>
			<!--end::Topbar Mobile Toggle-->
		</div>
		<!--end::Toolbar-->
	</div>
	<!--end::Header Mobile-->
	<div class="d-flex flex-column flex-root">
		<!--begin::Page-->
		<div class="d-flex flex-row flex-column-fluid page">
			<!--begin::Aside-->
			<?php include('includes/sidebar.php'); ?>
			<!--end::Aside-->
			<!--begin::Wrapper-->
			<div class="d-flex flex-column flex-row-fluid wrapper" id="kt_wrapper">
				<!--begin::Header-->
				<div id="kt_header" class="header header-fixed">
					<!--begin::Container-->
					<div class="container-fluid d-flex align-items-stretch justify-content-between">
						<!--begin::Header Menu Wrapper-->
						<div class="header-menu-wrapper header-menu-wrapper-left" id="kt_header_menu_wrapper">
							<!--begin::Header Menu-->
							<div id="kt_header_menu" class="header-menu header-menu-mobile header-menu-layout-default">

							</div>
							<!--end::Header Menu-->
						</div>
						<!--end::Header Menu Wrapper-->
						<!--begin::Topbar-->
						<div class="topbar">

							<!--begin::User-->
							<div class="topbar-item">
								<div class="btn btn-icon btn-icon-mobile w-auto btn-clean d-flex align-items-center btn-lg px-2"
									id="kt_quick_user_toggle">
									<span
										class="text-muted font-weight-bold font-size-base d-none d-md-inline mr-1">Hi,</span>
									<span
										class="text-dark-50 font-weight-bolder font-size-base d-none d-md-inline mr-3"><?= htmlspecialchars($_SESSION['username']) ?></span>
									<span class="symbol symbol-lg-35 symbol-25 symbol-light-success">
										<span
											class="symbol-label font-size-h5 font-weight-bold"><?= htmlspecialchars(substr($_SESSION['username'], 0, 1)) ?></span>
									</span>
								</div>
							</div>
							<!--end::User-->
						</div>
						<!--end::Topbar-->
					</div>
					<!--end::Container-->
				</div>
				<!--end::Header-->
				<!--begin::Content-->
				<div class="content d-flex flex-column flex-column-fluid dre-dash-content" id="kt_content">

					<!--begin::Entry-->
					<div class="d-flex flex-column-fluid">
						<!--begin::Container-->
						<div class="container">
							<!--begin::Dashboard-->
							<?php
							// ---------------------------------------------------------------
							// Dashboard data. Every query here is fixed text (no request input).
							// ---------------------------------------------------------------
							function dash_value($conn, $sql)
							{
								$result = @mysqli_query($conn, $sql);
								if (!$result) {
									return 0;
								}
								$row = mysqli_fetch_row($result);
								return $row ? $row[0] : 0;
							}
							function dash_rows($conn, $sql)
							{
								$result = @mysqli_query($conn, $sql);
								$rows = [];
								if ($result) {
									while ($row = mysqli_fetch_assoc($result)) {
										$rows[] = $row;
									}
								}
								return $rows;
							}
							function dash_table_exists($conn, $table)
							{
								$result = @mysqli_query($conn, "SHOW TABLES LIKE '" . mysqli_real_escape_string($conn, $table) . "'");
								return $result && mysqli_num_rows($result) > 0;
							}
							function dash_e($text)
							{
								return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
							}
							function dash_ago($datetime)
							{
								$time = strtotime((string) $datetime);
								if (!$time) {
									return '';
								}
								$seconds = time() - $time;
								if ($seconds < 60) {
									return 'just now';
								}
								if ($seconds < 3600) {
									return floor($seconds / 60) . ' min ago';
								}
								if ($seconds < 86400) {
									return floor($seconds / 3600) . ' h ago';
								}
								if ($seconds < 86400 * 30) {
									return floor($seconds / 86400) . ' d ago';
								}
								return date('d M Y', $time);
							}
							function dash_percent($part, $whole)
							{
								return $whole > 0 ? (int) round($part * 100 / $whole) : 0;
							}

							$resumes_30 = (int) dash_value($conn, "SELECT COUNT(*) FROM tbl_resume WHERE tstp >= CURDATE() - INTERVAL 29 DAY");
							$resumes_total = (int) dash_value($conn, "SELECT COUNT(*) FROM tbl_resume");
							$blogs_active = (int) dash_value($conn, "SELECT COUNT(*) FROM tbl_blog WHERE is_active = '1'");
							$blogs_30 = (int) dash_value($conn, "SELECT COUNT(*) FROM tbl_blog WHERE is_active = '1' AND blog_posted_on >= CURDATE() - INTERVAL 29 DAY");

							// Listings
							$listings_active = (int) dash_value($conn, "SELECT COUNT(*) FROM tbl_proj WHERE is_active = '1'");
							$listings_inactive = (int) dash_value($conn, "SELECT COUNT(*) FROM tbl_proj WHERE is_active <> '1'");
							$listings_30 = (int) dash_value($conn, "SELECT COUNT(*) FROM tbl_proj WHERE is_active = '1' AND proj_posted_on >= CURDATE() - INTERVAL 29 DAY");
							$listings_prev_30 = (int) dash_value($conn, "SELECT COUNT(*) FROM tbl_proj WHERE is_active = '1' AND proj_posted_on >= CURDATE() - INTERVAL 59 DAY AND proj_posted_on < CURDATE() - INTERVAL 29 DAY");
							$listings_change = $listings_prev_30 > 0 ? (int) round(($listings_30 - $listings_prev_30) * 100 / $listings_prev_30) : null;

							// Live listings added per month, last 12 months including this one (broken down by All / Projects / Buy / Rent).
							$month_series_raw = ['all' => [], 'projects' => [], 'buy' => [], 'rent' => []];
							foreach (dash_rows($conn, "SELECT DATE_FORMAT(proj_posted_on, '%Y-%m') AS ym, prj_type_id, COUNT(*) AS n FROM tbl_proj WHERE is_active = '1' AND proj_posted_on >= DATE_FORMAT(CURDATE() - INTERVAL 11 MONTH, '%Y-%m-01') GROUP BY ym, prj_type_id") as $row) {
								$ym = (string) $row['ym'];
								$tid = (int) $row['prj_type_id'];
								$n = (int) $row['n'];
								$month_series_raw['all'][$ym] = ($month_series_raw['all'][$ym] ?? 0) + $n;
								$bucket = $tid === 7 ? 'buy' : ($tid === 8 ? 'rent' : 'projects');
								$month_series_raw[$bucket][$ym] = ($month_series_raw[$bucket][$ym] ?? 0) + $n;
							}
							$months_by_series = ['all' => [], 'projects' => [], 'buy' => [], 'rent' => []];
							for ($i = 11; $i >= 0; $i--) {
								$stamp = strtotime(date('Y-m-01') . " -$i month");
								$ym = date('Y-m', $stamp);
								foreach (array_keys($months_by_series) as $series_key) {
									$months_by_series[$series_key][] = [
										'label' => date('M', $stamp),
										'title' => date('F Y', $stamp),
										'count' => $month_series_raw[$series_key][$ym] ?? 0,
									];
								}
							}
							$months = $months_by_series['all'];
							$month_max = max(1, max(array_column($months, 'count')));
							$listing_types = dash_rows($conn, "SELECT p.prj_type_id, COALESCE(t.proj_type_name, 'Other') AS type_name, COUNT(*) AS n FROM tbl_proj p LEFT JOIN tbl_proj_type t ON t.prj_type_id = p.prj_type_id WHERE p.is_active = '1' GROUP BY p.prj_type_id, type_name ORDER BY n DESC");
							$listing_type_max = $listing_types ? max(1, (int) $listing_types[0]['n']) : 1;
							$recent_projects = dash_rows($conn, "SELECT p.prj_id, p.prj_type_id, p.proj_name, p.proj_location, p.prj_thumb_img, p.proj_posted_on, p.is_active, COALESCE(t.proj_type_name, '') AS type_name FROM tbl_proj p LEFT JOIN tbl_proj_type t ON t.prj_type_id = p.prj_type_id WHERE p.is_active = '1' ORDER BY p.prj_id DESC LIMIT 5");
							$hidden_projects = dash_rows($conn, "SELECT p.prj_id, p.prj_type_id, p.proj_name, p.proj_location, p.prj_thumb_img, p.proj_posted_on, p.is_active, COALESCE(t.proj_type_name, '') AS type_name FROM tbl_proj p LEFT JOIN tbl_proj_type t ON t.prj_type_id = p.prj_type_id WHERE p.is_active <> '1' ORDER BY p.prj_id DESC LIMIT 5");
							$has_geniemap_table = dash_table_exists($conn, 'tbl_geniemap_import');
							$geniemap_projects = $has_geniemap_table ? dash_rows($conn, "SELECT p.prj_id, p.prj_type_id, p.proj_name, p.proj_location, p.prj_thumb_img, g.imported_at AS proj_posted_on, p.is_active, COALESCE(t.proj_type_name, '') AS type_name FROM tbl_geniemap_import g JOIN tbl_proj p ON p.prj_id = g.prj_id LEFT JOIN tbl_proj_type t ON t.prj_type_id = p.prj_type_id ORDER BY g.imported_at DESC LIMIT 5") : [];
							$geniemap_hidden_count = $has_geniemap_table ? (int) dash_value($conn, "SELECT COUNT(*) FROM tbl_geniemap_import g JOIN tbl_proj p ON p.prj_id = g.prj_id WHERE p.is_active <> '1'") : 0;

							// How complete the listing data is (numbers come from the AI facts table when it exists).
							$quality = [];
							if (dash_table_exists($conn, 'tbl_ai_proj_facts')) {
								$q = dash_rows($conn, "SELECT COUNT(*) AS total, SUM(f.price_aed IS NOT NULL) AS price, SUM(f.bedrooms_list <> '') AS bedrooms, SUM(f.size_sqft IS NOT NULL) AS size, SUM(f.handover_date IS NOT NULL OR f.handover_completed = 1) AS handover FROM tbl_proj p LEFT JOIN tbl_ai_proj_facts f ON f.prj_id = p.prj_id WHERE p.is_active = '1'");
								if ($q && (int) $q[0]['total'] > 0) {
									$total = (int) $q[0]['total'];
									$quality = [
										['Price', (int) $q[0]['price'], $total, 'manage-project.php?missing=price'],
										['Bedrooms', (int) $q[0]['bedrooms'], $total, 'manage-project.php?missing=bedrooms'],
										['Size', (int) $q[0]['size'], $total, 'manage-project.php'],
										['Handover date', (int) $q[0]['handover'], $total, 'manage-project.php'],
									];
								}
							}
							$missing_image = (int) dash_value($conn, "SELECT COUNT(*) FROM tbl_proj WHERE is_active = '1' AND (prj_thumb_img IS NULL OR prj_thumb_img = '')");
							$missing_meta = (int) dash_value($conn, "SELECT COUNT(*) FROM tbl_proj WHERE is_active = '1' AND (meta_description IS NULL OR TRIM(meta_description) = '')");

							// Site content
							$content_tiles = [
								['Developers', dash_value($conn, "SELECT COUNT(*) FROM tbl_developer WHERE is_active = '1'"), 'fa-solid fa-building', 'manage-developer.php'],
								['Communities', dash_value($conn, "SELECT COUNT(*) FROM tbl_community WHERE is_active = '1'"), 'fa-solid fa-map-location-dot', 'manage-community.php'],
								['Blogs', dash_value($conn, "SELECT COUNT(*) FROM tbl_blog WHERE is_active = '1'"), 'fa-solid fa-pen-nib', 'manage-blog.php'],
								['Company news', dash_value($conn, "SELECT COUNT(*) FROM tbl_news WHERE is_active = '1'"), 'fa-solid fa-newspaper', 'manage-company-news.php'],
								['Team', dash_value($conn, "SELECT COUNT(*) FROM tbl_team WHERE is_active = '1'"), 'fa-solid fa-users', 'manage-team.php'],
								['Testimonials', dash_value($conn, "SELECT COUNT(*) FROM tbl_testimonial WHERE is_active = '1'"), 'fa-solid fa-comment-dots', 'manage-testimonial.php'],
								['Awards', dash_value($conn, "SELECT COUNT(*) FROM tbl_awards WHERE is_active = '1'"), 'fa-solid fa-trophy', 'manage-awards.php'],
								['Media', dash_value($conn, "SELECT COUNT(*) FROM tbl_media WHERE is_active = '1'"), 'fa-solid fa-photo-film', 'manage-media.php'],
							];

							// AI assistant (only when its tables exist)
							$ai = null;
							if (dash_table_exists($conn, 'tbl_ai_usage') && dash_table_exists($conn, 'tbl_ai_chunks')) {
								$ai = [
									'chats_7' => (int) dash_value($conn, "SELECT COUNT(*) FROM tbl_ai_conversations WHERE started_at >= CURDATE() - INTERVAL 6 DAY"),
									'messages_7' => (int) dash_value($conn, "SELECT COUNT(*) FROM tbl_ai_usage WHERE feature = 'chat' AND created_at >= CURDATE() - INTERVAL 6 DAY"),
									'failed_7' => (int) dash_value($conn, "SELECT COUNT(*) FROM tbl_ai_usage WHERE feature = 'chat' AND status NOT IN ('ok', 'started') AND created_at >= CURDATE() - INTERVAL 6 DAY"),
									'cost_30' => (float) dash_value($conn, "SELECT COALESCE(SUM(cost_usd), 0) FROM tbl_ai_usage WHERE created_at >= CURDATE() - INTERVAL 29 DAY"),
									'avg_seconds' => (float) dash_value($conn, "SELECT COALESCE(AVG(latency_ms), 0) / 1000 FROM tbl_ai_usage WHERE feature = 'chat' AND status = 'ok' AND created_at >= CURDATE() - INTERVAL 6 DAY"),
									'chunks' => (int) dash_value($conn, "SELECT COUNT(*) FROM tbl_ai_chunks"),
									'embedded' => (int) dash_value($conn, "SELECT COUNT(*) FROM tbl_ai_chunks WHERE embedding IS NOT NULL"),
									'last_run' => dash_rows($conn, "SELECT started_at, status FROM tbl_ai_index_log ORDER BY log_id DESC LIMIT 1"),
								];
							}

							// Sign-ins and changes
							$failed_logins_7 = (int) dash_value($conn, "SELECT COUNT(*) FROM tbl_login_logs WHERE login_status = 'FAILED' AND login_time >= CURDATE() - INTERVAL 6 DAY");
							$recent_logins = dash_rows($conn, "SELECT user_email, login_status, user_ip, login_time FROM tbl_login_logs ORDER BY login_log_id DESC LIMIT 5");
							$recent_changes = dash_rows($conn, "SELECT username, action_type, table_name, record_identifier, log_time FROM tbl_activity_logs ORDER BY log_id DESC LIMIT 6");

							$hour = (int) date('G');
							$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
							$table_labels = ['tbl_proj' => 'Project', 'tbl_blog' => 'Blog', 'tbl_news' => 'News', 'tbl_community' => 'Community', 'tbl_developer' => 'Developer', 'tbl_team' => 'Team member', 'tbl_login' => 'User'];
							?>
							<link href="<?= BASE_URL ?>assets/css/dre-dashboard.css?v=5" rel="stylesheet" type="text/css" />

							<div class="dre-dash dre-home">

								<!-- Greeting and shortcuts -->
								<div class="row">
									<div class="col-12 dre-col">
										<div class="dre-glass dre-glass-dark dre-hero">
											<div>
												<h1><?= $greeting ?>, <?= dash_e($_SESSION['username'] ?? '') ?></h1>
												<p><?= date('l, j F Y') ?> &middot; <?= number_format($listings_active) ?> live listings</p>
											</div>
											<div class="dre-actions">
												<a class="dre-primary" href="<?= BASE_URL ?>add-project.php"><i class="fa-solid fa-plus"></i> Add project</a>
												<a href="<?= BASE_URL ?>import-geniemap.php"><i class="bi bi-geo-alt-fill"></i> Import GenieMap</a>
												<a href="<?= BASE_URL ?>add-developer.php"><i class="fa-solid fa-building"></i> Add developer</a>
												<a href="<?= BASE_URL ?>add-blog.php"><i class="fa-solid fa-pen"></i> Write blog</a>
												<a href="<?= BASE_URL_HOME ?>" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i> Open website</a>
											</div>
										</div>
									</div>
								</div>

								<?php if ($listings_inactive > 0 || $missing_image > 0 || $missing_meta > 0 || $geniemap_hidden_count > 0 || $failed_logins_7 > 0): ?>
								<div class="row">
									<div class="col-12 dre-col dre-col-tight">
										<div class="dre-dash-alerts" aria-label="Items needing attention">
											<span class="dre-dash-alert-label"><i class="bi bi-lightning-charge-fill"></i> Needs attention</span>
											<?php if ($listings_inactive > 0): ?>
												<a class="dre-dash-chip" href="<?= BASE_URL ?>manage-project.php?status=inactive"><i class="bi bi-eye-slash"></i> <strong><?= number_format($listings_inactive) ?></strong> hidden listings</a>
											<?php endif; ?>
											<?php if ($geniemap_hidden_count > 0): ?>
												<a class="dre-dash-chip is-info" href="<?= BASE_URL ?>manage-project.php?source=geniemap&amp;status=inactive"><i class="bi bi-geo-alt-fill"></i> <strong><?= number_format($geniemap_hidden_count) ?></strong> GenieMap awaiting review</a>
											<?php endif; ?>
											<?php if ($missing_image > 0): ?>
												<a class="dre-dash-chip is-warn" href="<?= BASE_URL ?>manage-project.php?missing=image"><i class="bi bi-image"></i> <strong><?= number_format($missing_image) ?></strong> missing image</a>
											<?php endif; ?>
											<?php if ($missing_meta > 0): ?>
												<a class="dre-dash-chip is-warn" href="<?= BASE_URL ?>manage-project.php?missing=meta"><i class="bi bi-search"></i> <strong><?= number_format($missing_meta) ?></strong> missing meta</a>
											<?php endif; ?>
											<?php if ($failed_logins_7 > 0): ?>
												<a class="dre-dash-chip is-bad" href="<?= BASE_URL ?>manage-login-logs.php"><i class="bi bi-shield-exclamation"></i> <strong><?= number_format($failed_logins_7) ?></strong> failed sign-ins (7d)</a>
											<?php endif; ?>
										</div>
									</div>
								</div>
								<?php endif; ?>

								<!-- Main numbers -->
								<div class="row">
									<div class="col-xl-3 col-6 dre-col">
										<a class="dre-glass dre-glass-hover dre-tile" href="<?= BASE_URL ?>manage-project.php">
											<div class="dre-kpi">
												<div>
													<div class="dre-kpi-label">Live listings</div>
													<div class="dre-kpi-value"><?= number_format($listings_active) ?></div>
													<div class="dre-kpi-note"><?= number_format($listings_inactive) ?> hidden</div>
												</div>
												<span class="dre-icon"><i class="fa-solid fa-city"></i></span>
											</div>
										</a>
									</div>
									<div class="col-xl-3 col-6 dre-col">
										<a class="dre-glass dre-glass-hover dre-tile" href="<?= BASE_URL ?>manage-project.php">
											<div class="dre-kpi">
												<div>
													<div class="dre-kpi-label">Listings added, 30 days</div>
													<div class="dre-kpi-value"><?= number_format($listings_30) ?></div>
													<div class="dre-kpi-note">
														<?php if ($listings_change === null): ?>
															<?= number_format($listings_prev_30) ?> in the 30 days before
														<?php else: ?>
															<span class="<?= $listings_change >= 0 ? 'dre-up' : 'dre-down' ?>"><i class="fa-solid fa-arrow-<?= $listings_change >= 0 ? 'up' : 'down' ?>"></i> <?= abs($listings_change) ?>%</span> vs the 30 days before
														<?php endif; ?>
													</div>
												</div>
												<span class="dre-icon"><i class="fa-solid fa-chart-line"></i></span>
											</div>
										</a>
									</div>
									<div class="col-xl-3 col-6 dre-col">
										<a class="dre-glass dre-glass-hover dre-tile" href="<?= BASE_URL ?>manage-blog.php">
											<div class="dre-kpi">
												<div>
													<div class="dre-kpi-label">Blogs published</div>
													<div class="dre-kpi-value"><?= number_format($blogs_active) ?></div>
													<div class="dre-kpi-note"><?= number_format($blogs_30) ?> in the last 30 days</div>
												</div>
												<span class="dre-icon"><i class="fa-solid fa-pen-nib"></i></span>
											</div>
										</a>
									</div>
									<div class="col-xl-3 col-6 dre-col">
										<a class="dre-glass dre-glass-hover dre-tile" href="<?= BASE_URL ?>manage-resume.php">
											<div class="dre-kpi">
												<div>
													<div class="dre-kpi-label">Job applications, 30 days</div>
													<div class="dre-kpi-value"><?= number_format($resumes_30) ?></div>
													<div class="dre-kpi-note"><?= number_format($resumes_total) ?> in total</div>
												</div>
												<span class="dre-icon"><i class="fa-solid fa-file-lines"></i></span>
											</div>
										</a>
									</div>
								</div>

								<!-- Listings added over time, and by type -->
								<div class="row">
									<div class="col-xl-8 dre-col">
										<div class="dre-glass" id="dreChartCard">
											<div class="dre-h dre-h-wrap">
												<h3>Listings added per month<small id="dreChartSub">Last 12 months &middot; <?= number_format(array_sum(array_column($months, 'count'))) ?> live listings</small></h3>
												<div class="dre-seg" role="tablist" aria-label="Filter chart by listing category">
													<button type="button" class="is-on" data-series="all">All</button>
													<button type="button" data-series="projects">Projects</button>
													<button type="button" data-series="buy">Buy</button>
													<button type="button" data-series="rent">Rent</button>
												</div>
											</div>
											<div class="dre-bars" id="dreMonthBars" role="img" aria-label="Listings added per month for the last 12 months">
												<?php foreach ($months as $index => $month): ?>
													<a href="<?= BASE_URL ?>manage-project.php" class="dre-bar<?= $index === 11 ? ' dre-bar-now' : '' ?>" title="<?= dash_e($month['title']) ?>: <?= number_format($month['count']) ?> listings" data-idx="<?= $index ?>">
														<div class="dre-bar-tip"><?= dash_e($month['title']) ?>: <b><?= number_format($month['count']) ?></b></div>
														<div class="dre-bar-num"><?= $month['count'] > 0 ? number_format($month['count']) : '' ?></div>
														<div class="dre-bar-fill" style="height: <?= round($month['count'] * 100 / $month_max, 1) ?>%"></div>
														<div class="dre-bar-label"><?= dash_e($month['label']) ?></div>
													</a>
												<?php endforeach; ?>
											</div>
										</div>
									</div>
									<div class="col-xl-4 dre-col">
										<div class="dre-glass">
											<div class="dre-h">
												<h3>Listings by type<small>Click a category to manage</small></h3>
											</div>
											<?php if (!$listing_types): ?>
												<div class="dre-empty">No live listings yet.</div>
											<?php endif; ?>
											<?php foreach ($listing_types as $type):
												$tid = (int) ($type['prj_type_id'] ?? 0);
												$t_url = $tid === 7 ? BASE_URL . 'manage-buy-project.php' : ($tid === 8 ? BASE_URL . 'manage-rent-project.php' : BASE_URL . 'manage-project.php' . ($tid > 0 ? '?type=' . $tid : ''));
											?>
												<a href="<?= dash_e($t_url) ?>" class="dre-meter dre-meter-link">
													<div class="dre-meter-top"><span><?= dash_e($type['type_name']) ?></span><span><?= number_format($type['n']) ?> <i class="bi bi-chevron-right"></i></span></div>
													<div class="dre-track"><i style="width: <?= round($type['n'] * 100 / $listing_type_max, 1) ?>%"></i></div>
												</a>
											<?php endforeach; ?>
										</div>
									</div>
								</div>

								<!-- Newest listings, data to fix -->
								<div class="row">
									<div class="col-xl-7 dre-col">
										<div class="dre-glass" id="dreListingsCard">
											<div class="dre-h dre-h-wrap">
												<h3>Listings spotlight<small>Click any row to edit</small></h3>
												<div class="dre-seg" role="tablist" aria-label="Switch listings tab">
													<button type="button" class="is-on" data-tab="live">Live (<?= count($recent_projects) ?>)</button>
													<button type="button" data-tab="hidden">Drafts (<?= count($hidden_projects) ?>)</button>
													<?php if ($has_geniemap_table): ?>
														<button type="button" data-tab="geniemap">GenieMap (<?= count($geniemap_projects) ?>)</button>
													<?php endif; ?>
												</div>
											</div>
											<?php
											$tab_sets = ['live' => $recent_projects, 'hidden' => $hidden_projects];
											if ($has_geniemap_table) {
												$tab_sets['geniemap'] = $geniemap_projects;
											}
											foreach ($tab_sets as $tab_key => $rows): ?>
												<div class="dre-tab-pane<?= $tab_key === 'live' ? '' : ' is-hidden' ?>" data-pane="<?= $tab_key ?>">
													<?php if (!$rows): ?>
														<div class="dre-empty">Nothing in this list right now.</div>
													<?php else: ?>
														<ul class="dre-list dre-list-links">
															<?php foreach ($rows as $project):
																$pid = (int) $project['prj_id'];
																$ptid = (int) ($project['prj_type_id'] ?? 1);
																$p_edit = ($ptid === 7 ? 'edit-buy-project.php' : ($ptid === 8 ? 'edit-rent-project.php' : 'edit-project.php')) . '?edit=' . base64_encode((string) $pid);
																$p_thumb = trim((string) ($project['prj_thumb_img'] ?? ''));
																$p_thumb_first = $p_thumb !== '' ? trim(explode(',', $p_thumb)[0]) : '';
															?>
																<li>
																	<a href="<?= BASE_URL . $p_edit ?>" class="dre-list-row-link">
																		<span class="dre-list-thumb">
																			<?php if ($p_thumb_first !== ''): ?>
																				<img src="<?= BASE_URL ?>assets/media/project/thumb/<?= dash_e(rawurlencode($p_thumb_first)) ?>" alt="" loading="lazy" onerror="this.remove()">
																			<?php endif; ?>
																			<i class="fa-solid fa-building"></i>
																		</span>
																		<div class="dre-list-main">
																			<strong><?= dash_e($project['proj_name']) ?></strong>
																			<span><i class="bi bi-geo-alt"></i> <?= dash_e(trim((string) $project['proj_location']) ?: 'No location') ?></span>
																		</div>
																		<div class="dre-list-side">
																			<?php if ($project['type_name'] !== ''): ?><span class="dre-pill"><?= dash_e($project['type_name']) ?></span><?php endif; ?>
																			<?php if (($project['is_active'] ?? '1') !== '1'): ?><span class="dre-pill dre-pill-bad">Hidden</span><?php endif; ?>
																			<small><?= dash_e(dash_ago($project['proj_posted_on'])) ?></small>
																		</div>
																	</a>
																</li>
															<?php endforeach; ?>
														</ul>
													<?php endif; ?>
												</div>
											<?php endforeach; ?>
										</div>
									</div>
									<div class="col-xl-5 dre-col">
										<div class="dre-glass">
											<div class="dre-h">
												<h3>Listing data to complete<small>Click a bar to open those listings</small></h3>
												<a href="<?= BASE_URL ?>manage-project.php">Fix <i class="fa-solid fa-arrow-right"></i></a>
											</div>
											<?php foreach ($quality as $item):
												$percent = dash_percent($item[1], $item[2]);
												$tone = $percent >= 70 ? 'dre-good' : ($percent >= 40 ? 'dre-warn' : 'dre-bad'); ?>
												<a href="<?= BASE_URL . $item[3] ?>" class="dre-meter dre-meter-link">
													<div class="dre-meter-top"><span><?= dash_e($item[0]) ?></span><span><?= $percent ?>% &middot; <?= number_format($item[2] - $item[1]) ?> missing</span></div>
													<div class="dre-track"><i class="<?= $tone ?>" style="width: <?= $percent ?>%"></i></div>
												</a>
											<?php endforeach; ?>
											<?php if (!$quality): ?>
												<div class="dre-empty">Run ai/cron/build_proj_facts.php to see this.</div>
											<?php endif; ?>
											<div class="dre-dash-missing-links">
												<a href="<?= BASE_URL ?>manage-project.php?missing=image"><i class="bi bi-image"></i> <?= number_format($missing_image) ?> without thumbnail</a>
												<a href="<?= BASE_URL ?>manage-project.php?missing=meta"><i class="bi bi-search"></i> <?= number_format($missing_meta) ?> without meta description</a>
											</div>
										</div>
									</div>
								</div>

								<!-- Site content -->
								<div class="row">
									<div class="col-12 dre-col">
										<div class="dre-glass">
											<div class="dre-h">
												<h3>Website content<small>Live items &middot; click to manage</small></h3>
											</div>
											<div class="dre-mini">
												<?php foreach ($content_tiles as $tile): ?>
													<a href="<?= BASE_URL . $tile[3] ?>">
														<div class="dre-mini-top">
															<span class="dre-mini-ico"><i class="<?= $tile[2] ?>"></i></span>
															<i class="bi bi-arrow-up-right dre-mini-arrow"></i>
														</div>
														<strong><?= number_format((int) $tile[1]) ?></strong>
														<span><?= dash_e($tile[0]) ?></span>
													</a>
												<?php endforeach; ?>
											</div>
										</div>
									</div>
								</div>

								<!-- AI assistant, sign-ins, changes -->
								<div class="row">
									<div class="col-xl-4 col-md-6 dre-col">
										<div class="dre-glass">
											<div class="dre-h">
												<h3>AI assistant<small>Website chat, last 7 days</small></h3>
												<?php if ((int) ($_SESSION['login_type'] ?? 0) === 1): ?>
													<a href="<?= BASE_URL ?>manage-ai-chats.php">Read the chats <i class="fa-solid fa-arrow-right"></i></a>
												<?php else: ?>
													<span class="dre-pill dre-pill-ai"><i class="fa-solid fa-wand-magic-sparkles"></i> AI</span>
												<?php endif; ?>
											</div>
											<?php if ($ai === null): ?>
												<div class="dre-empty">The AI tables are not installed on this database yet.</div>
											<?php else:
												$embedded_percent = dash_percent($ai['embedded'], $ai['chunks']);
												$failed_percent = dash_percent($ai['failed_7'], $ai['messages_7']); ?>
												<div class="dre-facts">
													<div><strong><?= number_format($ai['chats_7']) ?></strong><span>Chats started</span></div>
													<div><strong><?= number_format($ai['messages_7']) ?></strong><span>Questions asked</span></div>
													<div><strong>$<?= number_format($ai['cost_30'], 2) ?></strong><span>Estimated cost, 30 days</span></div>
													<div><strong><?= $ai['avg_seconds'] > 0 ? number_format($ai['avg_seconds'], 1) . ' s' : '-' ?></strong><span>Average answer time</span></div>
												</div>
												<div class="dre-meter">
													<div class="dre-meter-top"><span>Answers that failed</span><span><?= $failed_percent ?>% &middot; <?= number_format($ai['failed_7']) ?> of <?= number_format($ai['messages_7']) ?></span></div>
													<div class="dre-track"><i class="<?= $failed_percent <= 5 ? 'dre-good' : ($failed_percent <= 20 ? 'dre-warn' : 'dre-bad') ?>" style="width: <?= max($failed_percent, $ai['messages_7'] > 0 ? 2 : 0) ?>%"></i></div>
												</div>
												<div class="dre-meter">
													<div class="dre-meter-top"><span>Search index ready</span><span><?= $embedded_percent ?>% &middot; <?= number_format($ai['embedded']) ?> of <?= number_format($ai['chunks']) ?></span></div>
													<div class="dre-track"><i class="<?= $embedded_percent >= 95 ? 'dre-good' : 'dre-warn' ?>" style="width: <?= $embedded_percent ?>%"></i></div>
												</div>
												<?php if ($ai['last_run']): ?>
													<div class="dre-kpi-note" style="margin-top: 14px;">Search index last updated <?= dash_e(dash_ago($ai['last_run'][0]['started_at'])) ?></div>
												<?php endif; ?>
											<?php endif; ?>
										</div>
									</div>
									<div class="col-xl-4 col-md-6 dre-col">
										<div class="dre-glass" id="dreSigninsCard">
											<div class="dre-h dre-h-wrap">
												<h3>Admin sign-ins<small><?= number_format($failed_logins_7) ?> failed in 7 days</small></h3>
												<div class="dre-seg" role="tablist" aria-label="Filter sign-ins">
													<button type="button" class="is-on" data-filter="all">All</button>
													<button type="button" data-filter="failed">Failed</button>
												</div>
											</div>
											<?php if (!$recent_logins): ?>
												<div class="dre-empty">No sign-ins recorded.</div>
											<?php else: ?>
												<ul class="dre-list">
													<?php foreach ($recent_logins as $login):
														$is_ok = strtoupper((string) $login['login_status']) === 'SUCCESS';
													?>
														<li data-status="<?= $is_ok ? 'ok' : 'failed' ?>">
															<span class="dre-avatar <?= $is_ok ? 'is-good' : 'is-bad' ?>"><i class="fa-solid fa-<?= $is_ok ? 'right-to-bracket' : 'triangle-exclamation' ?>"></i></span>
															<div class="dre-list-main">
																<strong><?= dash_e($login['user_email']) ?></strong>
																<span><?= dash_e($login['user_ip']) ?></span>
															</div>
															<div class="dre-list-side">
																<span class="dre-pill <?= $is_ok ? 'dre-pill-good' : 'dre-pill-bad' ?>"><?= $is_ok ? 'Signed in' : 'Failed' ?></span><br>
																<?= dash_e(dash_ago($login['login_time'])) ?>
															</div>
														</li>
													<?php endforeach; ?>
												</ul>
												<div class="dre-card-foot">
													<a href="<?= BASE_URL ?>manage-login-logs.php">View full sign-in log <i class="fa-solid fa-arrow-right"></i></a>
												</div>
											<?php endif; ?>
										</div>
									</div>
									<div class="col-xl-4 dre-col">
										<div class="dre-glass" id="dreChangesCard">
											<div class="dre-h dre-h-wrap">
												<h3>Latest changes<small>Recent admin activity</small></h3>
												<div class="dre-seg" role="tablist" aria-label="Filter changes">
													<button type="button" class="is-on" data-filter="all">All</button>
													<button type="button" data-filter="tbl_proj">Projects</button>
													<button type="button" data-filter="tbl_developer">Devs</button>
												</div>
											</div>
											<?php if (!$recent_changes): ?>
												<div class="dre-empty">No changes recorded.</div>
											<?php else: ?>
												<ul class="dre-list">
													<?php foreach ($recent_changes as $change):
														$action = strtoupper((string) $change['action_type']);
														$verb = $action === 'INSERT' ? 'Added' : ($action === 'DELETE' ? 'Deleted' : 'Updated');
														$thing = $table_labels[$change['table_name']] ?? ucfirst(str_replace('_', ' ', preg_replace('/^tbl_/', '', (string) $change['table_name']))); ?>
														<li data-table="<?= dash_e($change['table_name']) ?>">
															<span class="dre-avatar"><i class="fa-solid fa-<?= $action === 'INSERT' ? 'plus' : ($action === 'DELETE' ? 'trash' : 'pen') ?>"></i></span>
															<div class="dre-list-main">
																<strong><?= dash_e($verb . ' ' . strtolower($thing)) ?></strong>
																<span><?= dash_e(trim((string) $change['username']) !== '' ? $change['username'] : 'Unknown user') ?><?= trim((string) $change['record_identifier']) !== '' ? ' &middot; ' . dash_e($change['record_identifier']) : '' ?></span>
															</div>
															<div class="dre-list-side"><?= dash_e(dash_ago($change['log_time'])) ?></div>
														</li>
													<?php endforeach; ?>
												</ul>
												<div class="dre-card-foot">
													<a href="<?= BASE_URL ?>manage-loggs.php">View activity log <i class="fa-solid fa-arrow-right"></i></a>
												</div>
											<?php endif; ?>
										</div>
									</div>
								</div>

							</div>
							<script>
							(function () {
								// Interactive monthly chart filter (All / Projects / Buy / Rent)
								var seriesData = <?= json_encode($months_by_series) ?>;
								var chartCard = document.getElementById('dreChartCard');
								var barsWrap = document.getElementById('dreMonthBars');
								var chartSub = document.getElementById('dreChartSub');
								if (chartCard && barsWrap) {
									chartCard.querySelectorAll('.dre-seg button').forEach(function (btn) {
										btn.addEventListener('click', function () {
											var key = btn.getAttribute('data-series');
											var rows = seriesData[key] || [];
											if (!rows.length) return;
											chartCard.querySelectorAll('.dre-seg button').forEach(function (b) { b.classList.toggle('is-on', b === btn); });
											var maxVal = 1, totalVal = 0;
											rows.forEach(function (r) {
												if (r.count > maxVal) maxVal = r.count;
												totalVal += r.count;
											});
											if (chartSub) {
												chartSub.textContent = 'Last 12 months · ' + totalVal.toLocaleString() + ' live listings';
											}
											var barEls = barsWrap.querySelectorAll('.dre-bar');
											rows.forEach(function (r, idx) {
												var el = barEls[idx];
												if (!el) return;
												el.title = r.title + ': ' + r.count.toLocaleString() + ' listings';
												var num = el.querySelector('.dre-bar-num');
												var tip = el.querySelector('.dre-bar-tip b');
												var fill = el.querySelector('.dre-bar-fill');
												if (num) num.textContent = r.count > 0 ? r.count.toLocaleString() : '';
												if (tip) tip.textContent = r.count.toLocaleString();
												if (fill) fill.style.height = (Math.round(r.count * 1000 / maxVal) / 10) + '%';
											});
										});
									});
								}

								// Listings spotlight tabs (Live / Drafts / GenieMap)
								var listCard = document.getElementById('dreListingsCard');
								if (listCard) {
									listCard.querySelectorAll('.dre-seg button').forEach(function (btn) {
										btn.addEventListener('click', function () {
											var tab = btn.getAttribute('data-tab');
											listCard.querySelectorAll('.dre-seg button').forEach(function (b) { b.classList.toggle('is-on', b === btn); });
											listCard.querySelectorAll('.dre-tab-pane').forEach(function (pane) {
												pane.classList.toggle('is-hidden', pane.getAttribute('data-pane') !== tab);
											});
										});
									});
								}

								// Admin sign-ins & Latest changes quick filters
								function wireFilterCard(cardId, attr) {
									var card = document.getElementById(cardId);
									if (!card) return;
									var buttons = card.querySelectorAll('.dre-seg button');
									var rows = card.querySelectorAll('.dre-list > li');
									buttons.forEach(function (btn) {
										btn.addEventListener('click', function () {
											var val = btn.getAttribute('data-filter');
											buttons.forEach(function (b) { b.classList.toggle('is-on', b === btn); });
											var shown = 0;
											rows.forEach(function (li) {
												var match = val === 'all' || li.getAttribute(attr) === val;
												li.style.display = match ? '' : 'none';
												if (match) shown++;
											});
											var emptyEl = card.querySelector('.dre-filter-empty');
											if (!shown && rows.length) {
												if (!emptyEl) {
													emptyEl = document.createElement('div');
													emptyEl.className = 'dre-empty dre-filter-empty';
													emptyEl.textContent = 'No matching entries.';
													card.querySelector('.dre-list').after(emptyEl);
												}
												emptyEl.style.display = '';
											} else if (emptyEl) {
												emptyEl.style.display = 'none';
											}
										});
									});
								}
								wireFilterCard('dreSigninsCard', 'data-status');
								wireFilterCard('dreChangesCard', 'data-table');
							})();
							</script>
							<!--end::Dashboard-->
						</div>
						<!--end::Container-->
					</div>
					<!--end::Entry-->
				</div>
				<!--end::Content-->
				<?php
				include('includes/footer-inner.php');
				?>