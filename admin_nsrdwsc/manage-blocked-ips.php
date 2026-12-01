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

$blocked_ips_table = $conn->query("SHOW TABLES LIKE 'tbl_blocked_ips'")->num_rows > 0;
$rate_limits_table = $conn->query("SHOW TABLES LIKE 'tbl_form_rate_limits'")->num_rows > 0;

$error = '';
if ($blocked_ips_table && $_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['admin_csrf'], $_POST['csrf'])) {
		$error = 'Security token expired. Refresh and try again.';
	} elseif (isset($_POST['block_ip'])) {
		$ip = trim((string) ($_POST['ip_address'] ?? ''));
		$reason = trim((string) ($_POST['reason'] ?? ''));
		if (!filter_var($ip, FILTER_VALIDATE_IP)) {
			$error = 'Enter a valid IPv4 or IPv6 address.';
		} elseif (mb_strlen($reason) > 255) {
			$error = 'Reason must be 255 characters or fewer.';
		} else {
			$stmt = $conn->prepare(
				'INSERT INTO tbl_blocked_ips (ip_address, reason, blocked_by) VALUES (?, ?, ?)
				 ON DUPLICATE KEY UPDATE reason = VALUES(reason), blocked_by = VALUES(blocked_by)'
			);
			$stmt->bind_param('sss', $ip, $reason, $_SESSION['email_id']);
			$stmt->execute();
			header('Location: ' . BASE_URL . 'manage-blocked-ips.php?saved=1');
			exit;
		}
	} elseif (isset($_POST['unblock_ip'])) {
		$block_id = filter_var($_POST['block_id'] ?? null, FILTER_VALIDATE_INT);
		if (!$block_id || $block_id < 1) {
			$error = 'Invalid blocked IP entry.';
		} else {
			$stmt = $conn->prepare('DELETE FROM tbl_blocked_ips WHERE block_id = ?');
			$stmt->bind_param('i', $block_id);
			$stmt->execute();
			header('Location: ' . BASE_URL . 'manage-blocked-ips.php?removed=1');
			exit;
		}
	}
}

$blocked_ips = $blocked_ips_table
	? $conn->query('SELECT block_id, ip_address, reason, blocked_by, created_at FROM tbl_blocked_ips ORDER BY created_at DESC')->fetch_all(MYSQLI_ASSOC)
	: [];
$saved = isset($_GET['saved']);
$removed = isset($_GET['removed']);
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
							<link href="<?= BASE_URL ?>assets/css/dre-ip-management.css?v=1" rel="stylesheet" />

							<div class="dre-dash dre-leads dre-ip-management">
								<div class="dre-glass dre-glass-dark dre-hero dre-leads-hero">
									<div>
										<h1><i class="bi bi-shield-exclamation mr-2"></i> Blocked IPs &amp; Spam Protection</h1>
										<p>Manage blocked addresses and protect forms with a limit of 10 submissions per IP every 10 minutes.</p>
									</div>
								</div>

								<?php if ($saved): ?><div class="dre-leads-notice dre-ip-notice-success" role="status"><i class="bi bi-check-circle"></i> IP blocked successfully.</div><?php endif; ?>
								<?php if ($removed): ?><div class="dre-leads-notice dre-ip-notice-success" role="status"><i class="bi bi-check-circle"></i> IP unblocked successfully.</div><?php endif; ?>
								<?php if ($error !== ''): ?><div class="dre-leads-notice dre-ip-notice-error" role="alert"><i class="bi bi-exclamation-circle"></i> <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

								<?php if (!$blocked_ips_table || !$rate_limits_table): ?>
									<div class="dre-glass dre-ip-setup">
										<div class="dre-empty">
											<i class="bi bi-database-exclamation" aria-hidden="true"></i>
											<h2>Spam protection needs setup</h2>
											<p>
												<?php if (!$blocked_ips_table): ?>The blocked-IP table is missing, so addresses cannot be added or removed.<?php endif; ?>
												<?php if (!$rate_limits_table): ?>The form rate-limit table is missing, so site-wide form protection is not ready.<?php endif; ?>
												Run this migration against the active database:
											</p>
											<code>db/migrations/015_site_ip_blocking_and_form_rate_limit.sql</code>
											<p class="dre-ip-setup-note">
												<?php if ($blocked_ips_table): ?>You can still manage blocked IP addresses below.<?php else: ?>IP management will be available after the migration is applied.<?php endif; ?>
											</p>
										</div>
									</div>
								<?php endif; ?>
								<?php if ($blocked_ips_table): ?>
									<section class="dre-glass dre-ip-card" aria-labelledby="block-ip-heading">
										<div class="dre-h">
											<h3 id="block-ip-heading">Block an IP address<small>Add an IPv4 or IPv6 address to the site-wide blocklist.</small></h3>
										</div>
										<form method="post" class="dre-ip-form">
											<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['admin_csrf'], ENT_QUOTES, 'UTF-8') ?>">
											<label>
												<span>IP address</span>
												<input id="ip_address" name="ip_address" required maxlength="45" placeholder="203.0.113.10">
											</label>
											<label>
												<span>Reason <small>(optional)</small></span>
												<input id="reason" name="reason" maxlength="255" placeholder="Repeated spam submissions">
											</label>
											<button class="dre-btn dre-btn-main" name="block_ip" value="1"><i class="bi bi-slash-circle"></i> Block IP</button>
										</form>
									</section>

									<section class="dre-glass dre-ip-card" aria-labelledby="blocked-addresses-heading">
										<div class="dre-h">
											<h3 id="blocked-addresses-heading">Blocked addresses<small><?= count($blocked_ips) ?> <?= count($blocked_ips) === 1 ? 'address' : 'addresses' ?> currently blocked</small></h3>
										</div>
										<?php if (!$blocked_ips): ?>
											<div class="dre-empty"><i class="bi bi-shield-check" aria-hidden="true"></i><br>No blocked IPs yet.</div>
										<?php else: ?>
											<div class="dre-ip-table-wrap">
												<table class="dre-ip-table">
													<thead><tr><th>IP address</th><th>Reason</th><th>Blocked by</th><th>Date</th><th><span class="sr-only">Actions</span></th></tr></thead>
													<tbody>
													<?php foreach ($blocked_ips as $blocked): ?>
														<tr>
															<td><code><?= htmlspecialchars($blocked['ip_address'], ENT_QUOTES, 'UTF-8') ?></code></td>
															<td><?= htmlspecialchars($blocked['reason'], ENT_QUOTES, 'UTF-8') ?></td>
															<td><?= htmlspecialchars($blocked['blocked_by'], ENT_QUOTES, 'UTF-8') ?></td>
															<td><?= htmlspecialchars($blocked['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
															<td>
																<form method="post" onsubmit="return confirm('Unblock this IP address?')">
																	<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['admin_csrf'], ENT_QUOTES, 'UTF-8') ?>">
																	<input type="hidden" name="block_id" value="<?= (int) $blocked['block_id'] ?>">
																	<button class="dre-btn dre-ip-unblock" name="unblock_ip" value="1">Unblock</button>
																</form>
															</td>
														</tr>
													<?php endforeach; ?>
													</tbody>
												</table>
											</div>
										<?php endif; ?>
									</section>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>
				<?php include('includes/footer-inner.php'); ?>
			</div>
		</div>
	</div>
</body>
