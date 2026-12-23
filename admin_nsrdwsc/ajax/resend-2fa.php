<?php
// "Send me a new code" on the sign-in 2FA step. Throttled to once every 30 seconds per pending login.
session_start();
include('../db/config.php');

header('Content-Type: application/json; charset=utf-8');

$pending = login_id_for_two_factor_token($conn, $_POST['token'] ?? '');
if (!$pending) {
    echo json_encode(['status' => 'error', 'msg' => 'Your sign-in attempt has expired. Please sign in again.']);
    exit;
}
$login_id = (int) $pending['login_id'];

// Whether 30 seconds have passed since the last code is checked by MySQL's own NOW() rather than by
// pulling the DATETIME into PHP (see the comment on check_two_factor_code() in db/functions.php for why).
$stmt = mysqli_prepare($conn, "SELECT login_email, username, (two_factor_otp_sent_at IS NOT NULL AND two_factor_otp_sent_at > DATE_SUB(NOW(), INTERVAL 30 SECOND)) AS too_soon FROM tbl_login WHERE login_id = ?");
mysqli_stmt_bind_param($stmt, 'i', $login_id);
mysqli_stmt_execute($stmt);
$row = mysqli_stmt_get_result($stmt)->fetch_assoc();
mysqli_stmt_close($stmt);

if (!$row) {
    echo json_encode(['status' => 'error', 'msg' => 'Your sign-in attempt has expired. Please sign in again.']);
    exit;
}
if ((int) $row['too_soon'] === 1) {
    echo json_encode(['status' => 'error', 'msg' => 'Please wait a few seconds before asking for another code.']);
    exit;
}

$sent = send_two_factor_code($conn, $login_id, $row['login_email'], $row['username']);
echo json_encode($sent
    ? ['status' => 'success', 'msg' => 'We emailed a new code to ' . $row['login_email'] . '.']
    : ['status' => 'error', 'msg' => 'Could not send a new code right now. Please try again shortly.']);
