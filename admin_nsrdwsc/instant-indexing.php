<?php
include('db/config.php');
include('includes/header.php');
include('lock2.php');

if (empty($_SESSION['email_id'])) {
	exit;
}
if ((int) ($_SESSION['login_type'] ?? 0) !== 1) {
	http_response_code(403);
	exit('Access denied.');
}

if (empty($_SESSION['admin_csrf'])) {
	$_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}

$log_table_exists = $conn->query("SHOW TABLES LIKE 'tbl_indexing_log'")->num_rows > 0;
$configured = google_indexing_is_configured();
$domain = (string) secret('google_indexing.domain', 'drehomes.com');
$recent_log = $log_table_exists ? get_indexing_log($conn, 50) : [];
?>
<body id="kt_body" class="header-fixed header-mobile-fixed subheader-enabled subheader-fixed aside-enabled aside-fixed aside-minimize-hoverable">
	<div class="header-mobile align-items-center header-mobile-fixed">
		<a href="dashboard.php"><img alt="DRE Homes" src="<?= BASE_URL ?>assets/media/logos/logo-light.png" /></a>
		<button class="btn p-0 burger-icon burger-icon-left" id="kt_aside_mobile_toggle" aria-label="Toggle menu"><span></span></button>
	</div>
	<div class="d-flex flex-column flex-root">
		<div class="d-flex flex-row flex-column-fluid page">
			<?php include('includes/sidebar.php'); ?>
			<div class="d-flex flex-column flex-row-fluid wrapper" id="kt_wrapper">
				<?php include('includes/topbar-desktop.php'); ?>
				<div class="content d-flex flex-column flex-column-fluid dre-dash-content" id="kt_content">
					<div class="d-flex flex-column-fluid">
						<div class="container">
							<link href="<?= BASE_URL ?>assets/css/dre-dashboard.css?v=2" rel="stylesheet" />
							<link href="<?= BASE_URL ?>assets/css/dre-leads.css?v=1" rel="stylesheet" />
							<link href="<?= BASE_URL ?>assets/css/dre-indexing.css?v=1" rel="stylesheet" />

							<div class="dre-dash dre-leads dre-indexing">
								<div class="dre-glass dre-glass-dark dre-hero dre-leads-hero">
									<div>
										<h1><i class="bi bi-google mr-2"></i> Instant Indexing</h1>
										<p>Ask Google to crawl a page right after it goes live or changes, instead of waiting for the next regular crawl.</p>
									</div>
								</div>

								<?php if (!$log_table_exists): ?>
									<div class="dre-glass dre-ix-setup">
										<div class="dre-empty">
											<i class="bi bi-database-exclamation" aria-hidden="true"></i>
											<h2>One migration is still needed</h2>
											<p>The submission log table is missing. Run this migration against the active database, then reload this page:</p>
											<code>db/migrations/019_google_indexing_log.sql</code>
										</div>
									</div>
								<?php elseif (!$configured): ?>
									<div class="dre-glass dre-ix-setup">
										<div class="dre-empty">
											<i class="bi bi-key" aria-hidden="true"></i>
											<h2>Google service account key is not set up yet</h2>
											<p>Instant Indexing needs a Google Cloud service account with the Indexing API enabled. Steps:</p>
											<ol class="dre-ix-steps">
												<li>In Google Cloud Console, create (or reuse) a project and enable the <b>Web Search Indexing API</b>.</li>
												<li>Create a <b>Service Account</b> under that project and add a JSON key for it — this downloads a <code>.json</code> file.</li>
												<li>In <b>Google Search Console</b> &rarr; drehomes.com property &rarr; Settings &rarr; Users and permissions, add the service account's <code>client_email</code> (from the JSON file) as an <b>Owner</b>.</li>
												<li>Upload the JSON file to the server <b>outside the public web folder</b> (for example next to <code>dre-homes-secrets.php</code>), never inside <code>admin_nsrdwsc/</code> or any folder a browser can reach.</li>
												<li>In <code>config/secrets.php</code>, set <code>google_indexing.service_account_file</code> to the absolute path of that file, and <code>google_indexing.domain</code> to <code>drehomes.com</code>.</li>
											</ol>
											<p class="dre-ix-setup-note">Once set, this page and the "Index now" button on SEO Meta Tags both start working — no code change needed.</p>
										</div>
									</div>
								<?php else: ?>
									<section class="dre-glass dre-ix-card" aria-labelledby="ix-submit-heading">
										<div class="dre-h">
											<h3 id="ix-submit-heading">Submit URLs<small>One URL per line. Only https://<?= htmlspecialchars($domain, ENT_QUOTES, 'UTF-8') ?> links are accepted.</small></h3>
										</div>
										<form id="ixForm" class="dre-ix-form" data-csrf="<?= htmlspecialchars($_SESSION['admin_csrf'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
											<textarea id="ixUrls" rows="6" placeholder="https://<?= htmlspecialchars($domain, ENT_QUOTES, 'UTF-8') ?>/relocation-service&#10;https://<?= htmlspecialchars($domain, ENT_QUOTES, 'UTF-8') ?>/our-blogs/some-post" required></textarea>
											<div class="dre-ix-form-row">
												<label>
													<span>Action</span>
													<select id="ixType">
														<option value="URL_UPDATED">Publish / Update</option>
														<option value="URL_DELETED">Remove URL</option>
													</select>
												</label>
												<button type="submit" class="dre-btn dre-btn-main" id="ixSubmit">
													<span class="dre-ix-spinner" aria-hidden="true"></span>
													<span class="dre-ix-submit-label"><i class="bi bi-google"></i> Submit to Google</span>
												</button>
											</div>
										</form>
										<div class="dre-ix-result-wrap" id="ixResultWrap" hidden>
											<table class="dre-ix-table">
												<thead><tr><th>URL</th><th>Status</th><th>Message</th><th>Time</th></tr></thead>
												<tbody id="ixResultBody"></tbody>
											</table>
										</div>
									</section>
								<?php endif; ?>

								<section class="dre-glass dre-ix-card" aria-labelledby="ix-log-heading">
									<div class="dre-h">
										<h3 id="ix-log-heading">Recent submissions<small><?= count($recent_log) ?> shown, most recent first</small></h3>
									</div>
									<?php if (!$recent_log): ?>
										<div class="dre-empty"><i class="bi bi-inboxes" aria-hidden="true"></i><br>No submissions yet.</div>
									<?php else: ?>
										<div class="dre-ix-table-wrap">
											<table class="dre-ix-table">
												<thead><tr><th>URL</th><th>Action</th><th>Status</th><th>Message</th><th>By</th><th>When</th></tr></thead>
												<tbody>
												<?php foreach ($recent_log as $row): ?>
													<tr>
														<td class="dre-ix-url"><?= htmlspecialchars($row['url'], ENT_QUOTES, 'UTF-8') ?></td>
														<td><?= $row['action_type'] === 'URL_DELETED' ? 'Remove' : 'Publish' ?></td>
														<td><span class="dre-ix-badge <?= ((int) $row['http_status'] >= 200 && (int) $row['http_status'] < 300) ? 'is-ok' : 'is-err' ?>"><?= (int) $row['http_status'] ?: '—' ?></span></td>
														<td><?= htmlspecialchars((string) $row['response_message'], ENT_QUOTES, 'UTF-8') ?></td>
														<td><?= htmlspecialchars((string) $row['submitted_by'], ENT_QUOTES, 'UTF-8') ?></td>
														<td><?= htmlspecialchars($row['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
													</tr>
												<?php endforeach; ?>
												</tbody>
											</table>
										</div>
									<?php endif; ?>
								</section>
							</div>
						</div>
					</div>
				</div>
				<?php include('includes/footer-inner.php'); ?>
			</div>
		</div>
	</div>
