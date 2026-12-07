<?php
include('db/config.php');

function card_e($text)
{
  return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Runs a prepared query and returns its rows (same shape as edit-user.php's set_query()).
function set_query($conn, $sql, array $params = [])
{
  $stmt = mysqli_prepare($conn, $sql);
  if (!$stmt) {
    error_log('ID card query failed: ' . mysqli_error($conn));
    return [];
  }
  if ($params) {
    $types = '';
    foreach ($params as $param) {
      $types .= is_int($param) ? 'i' : 's';
    }
    mysqli_stmt_bind_param($stmt, $types, ...$params);
  }
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  mysqli_stmt_close($stmt);
  $rows = [];
  while ($result && ($row = mysqli_fetch_assoc($result))) {
    $rows[] = $row;
  }
  return $rows;
}

$signed_in = !empty($_SESSION['email_id']);
$my_id = (int) ($_SESSION['user_id'] ?? 0);
$is_super_admin = (int) ($_SESSION['login_type'] ?? 0) === 1;
$user_roles = ['1' => 'Super admin', '2' => 'Sub admin'];

// Whose card: your own by default; a super admin (signed in) or anyone with a valid
// share link (see id_card_token() in db/functions.php) can open someone else's.
$requested_id = isset($_GET['u']) && $_GET['u'] !== '' ? (int) $_GET['u'] : ($signed_in ? $my_id : 0);
$given_token = is_string($_GET['t'] ?? null) ? $_GET['t'] : '';

$public_mode = false;
if ($requested_id > 0 && $signed_in && ($requested_id === $my_id || $is_super_admin)) {
  // An admin viewing their own card, or (as a super admin) someone else's.
} elseif ($requested_id > 0 && id_card_token_valid($requested_id, $given_token)) {
  // A shared link: no sign-in needed, read-only.
  $public_mode = true;
} elseif (!$signed_in) {
  header('Location: ' . BASE_URL);
  exit;
} else {
  http_response_code(403);
  exit('You are not allowed to view this ID card.');
}

$rows = set_query($conn, "SELECT login_id, username, login_email, login_type, avatar, employee_id, phone,
  designation, department, branch_location, employment_status
  FROM tbl_login WHERE login_id = ?", [$requested_id]);
$user = $rows ? $rows[0] : null;
if (!$user) {
  http_response_code(404);
  exit('This ID card could not be found.');
}

$share_url = rtrim(BASE_URL, '/') . '/id-card.php?u=' . $requested_id . '&t=' . id_card_token($requested_id);
$qr_src = 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=0&data=' . rawurlencode($share_url);
$avatar_src = $user['avatar'] ? rtrim(BASE_URL, '/') . '/assets/media/avatars/' . rawurlencode($user['avatar']) : null;

// The reusable card markup: identical for the full admin view and the bare public link.
function render_id_card($user, $user_roles, $avatar_src, $qr_src, $base_url)
{
  ?>
  <div class="dre-idcard">
    <div class="dre-idcard-head">
      <div class="dre-idcard-brand">
        <img src="<?= card_e($base_url) ?>assets/media/logos/logo-light.png" alt="">
        <strong>DRE Homes</strong>
      </div>
      <span class="dre-idcard-role"><?= card_e($user_roles[$user['login_type']] ?? 'Team') ?></span>
    </div>
    <div class="dre-idcard-body">
      <?php if ($avatar_src): ?>
        <img class="dre-idcard-photo" src="<?= card_e($avatar_src) ?>" alt="">
      <?php else: ?>
        <span class="dre-idcard-photo-fallback"><?= card_e(mb_strtoupper(mb_substr(trim((string) $user['username']), 0, 1)) ?: '?') ?></span>
      <?php endif; ?>
      <div class="dre-idcard-name">
        <strong><?= card_e($user['username']) ?></strong>
        <span><?= card_e($user['designation'] ?: ($user_roles[$user['login_type']] ?? 'Team member')) ?></span>
      </div>
    </div>
    <div class="dre-idcard-facts">
      <dl>
        <?php
          // At most 4 rows fit the card's fixed height without the facts list spilling
          // past the QR code; email isn't shown here since the QR already opens this card.
          $facts = [];
          if ($user['employee_id']) { $facts['ID'] = $user['employee_id']; }
          if ($user['department']) { $facts['Dept'] = $user['department']; }
          if ($user['branch_location']) { $facts['Branch'] = $user['branch_location']; }
          if ($user['phone']) { $facts['Phone'] = $user['phone']; }
          if (!$facts) { $facts['Email'] = $user['login_email']; }
          $facts = array_slice($facts, 0, 4);
        ?>
        <?php foreach ($facts as $label => $value): ?>
          <dt><?= card_e($label) ?></dt><dd title="<?= card_e($value) ?>"><?= card_e($value) ?></dd>
        <?php endforeach; ?>
      </dl>
      <div class="dre-idcard-qr"><img src="<?= card_e($qr_src) ?>" alt="QR code linking to this ID card" onerror="this.closest('.dre-idcard-qr').style.display='none'"></div>
    </div>
  </div>
  <?php
}

// A bare page with nothing but the card: used for the public share link, and also
// opened in a new tab by the "Print" button on the full admin view (below), because
// the admin layout's fixed header/sidebar clip an absolutely-positioned print target.
$auto_print = isset($_GET['print']) && $_GET['print'] === '1';
if ($public_mode || $auto_print) {
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= card_e($user['username']) ?> &middot; DRE Homes staff ID</title>
<meta name="robots" content="noindex, nofollow">
<link rel="stylesheet" href="<?= card_e(rtrim(BASE_URL, '/')) ?>/assets/css/dre-idcard.css?v=2">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
</head>
<body>
  <div class="dre-idcard-page">
    <?php render_id_card($user, $user_roles, $avatar_src, $qr_src, rtrim(BASE_URL, '/') . '/'); ?>
    <?php if (!$auto_print): ?>
      <p class="dre-idcard-caption">DRE Homes staff identification for <strong><?= card_e($user['username']) ?></strong>. Scan the QR code or reopen this link to see the same card again.</p>
    <?php endif; ?>
    <div class="dre-idcard-toolbar">
      <button type="button" class="dre-btn" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
    </div>
  </div>
  <?php if ($auto_print): ?>
    <script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 150); });</script>
  <?php endif; ?>
</body>
</html>
<?php
  exit;
}

include('includes/header.php');
include('includes/Logger.php');
?>
<body id="kt_body" class="header-fixed header-mobile-fixed subheader-enabled subheader-fixed aside-enabled aside-fixed aside-minimize-hoverable page-loading">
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
                <div class="btn btn-icon btn-icon-mobile w-auto btn-clean d-flex align-items-center btn-lg px-2">
                  <span class="text-muted font-weight-bold font-size-base d-none d-md-inline mr-1">Hi,</span>
                  <span class="text-dark-50 font-weight-bolder font-size-base d-none d-md-inline mr-3"><?= card_e($_SESSION['username']) ?></span>
                  <span class="symbol symbol-lg-35 symbol-25 symbol-light-success">
                    <span class="symbol-label font-size-h5 font-weight-bold"><?= card_e(substr((string) $_SESSION['username'], 0, 1)) ?></span>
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
              <link href="<?= BASE_URL ?>assets/css/dre-form.css?v=1" rel="stylesheet" type="text/css" />
              <link href="<?= BASE_URL ?>assets/css/dre-idcard.css?v=2" rel="stylesheet" type="text/css" />

              <div class="dre-dash">
                <div class="dre-glass dre-glass-dark dre-hero">
                  <div>
                    <h1>Staff ID card</h1>
                    <p><?= card_e($user['username']) ?><?= $requested_id === $my_id ? ' &middot; this is you' : '' ?></p>
                  </div>
                  <div class="dre-actions">
                    <a href="<?= BASE_URL ?><?= $requested_id === $my_id ? 'my-profile.php' : 'manage-user.php' ?>"><i class="bi bi-arrow-left"></i> Back</a>
                  </div>
                </div>

                <div class="dre-glass dre-form-section">
                  <div class="dre-idcard-page" style="min-height:0;background:none;padding:24px 0;">
                    <?php render_id_card($user, $user_roles, $avatar_src, $qr_src, BASE_URL); ?>
                    <p class="dre-idcard-caption">Share this card with anyone who needs to verify <strong><?= card_e($user['username']) ?></strong>'s identity or contact details &mdash; the link below works without signing in.</p>
                    <div class="dre-idcard-share">
                      <label>
                        <i class="bi bi-link-45deg"></i>
                        <input type="text" id="idCardShareUrl" value="<?= card_e($share_url) ?>" readonly onclick="this.select()">
                        <button type="button" class="dre-btn" id="idCardCopy"><i class="bi bi-clipboard"></i> Copy</button>
                      </label>
                    </div>
                    <div class="dre-idcard-toolbar">
                      <button type="button" class="dre-btn dre-btn-main" id="idCardShare"><i class="bi bi-share"></i> Share</button>
                      <a class="dre-btn" href="<?= BASE_URL ?>id-card.php?u=<?= (int) $requested_id ?>&print=1" target="_blank" rel="noopener"><i class="bi bi-printer"></i> Print</a>
                      <?php if ($is_super_admin): ?>
                        <a class="dre-btn" href="<?= BASE_URL ?>edit-user.php?edit=<?= card_e(base64_encode($requested_id)) ?>"><i class="bi bi-pencil"></i> Edit details</a>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <?php include('includes/footer-inner.php'); ?>
        <script>
          (function () {
            var shareUrl = <?= json_encode($share_url) ?>;
            var copyButton = document.getElementById('idCardCopy');
            var shareButton = document.getElementById('idCardShare');
            if (copyButton) {
              copyButton.addEventListener('click', function () {
                navigator.clipboard.writeText(shareUrl).then(function () {
                  copyButton.innerHTML = '<i class="bi bi-check2"></i> Copied';
                  setTimeout(function () { copyButton.innerHTML = '<i class="bi bi-clipboard"></i> Copy'; }, 1800);
                });
              });
            }
            if (shareButton) {
              shareButton.addEventListener('click', function () {
                if (navigator.share) {
                  navigator.share({ title: <?= json_encode('DRE Homes staff ID — ' . $user['username']) ?>, url: shareUrl }).catch(function () {});
                } else {
                  navigator.clipboard.writeText(shareUrl);
                  shareButton.innerHTML = '<i class="bi bi-check2"></i> Link copied';
                  setTimeout(function () { shareButton.innerHTML = '<i class="bi bi-share"></i> Share'; }, 1800);
                }
              });
            }
          })();
        </script>
