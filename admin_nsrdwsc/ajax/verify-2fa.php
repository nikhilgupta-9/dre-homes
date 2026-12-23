<?php
// Second step of admin sign-in for an account with email-code sign-in switched on.
// ajax/login.php sets $_SESSION['pending_2fa_login_id'] once the password is right; this endpoint
// checks the 6-digit code the user was emailed and, if it matches, opens the real session.
session_start();
sleep(1);
include('../db/config.php');
include('../includes/Logger.php');

header('Content-Type: application/json; charset=utf-8');

$pending = login_id_for_two_factor_token($conn, $_POST['token'] ?? '');
if (!$pending) {
    echo json_encode(['status' => 'error', 'msg' => 'Your sign-in attempt has expired. Please sign in again.']);
    exit;
}
$login_id = (int) $pending['login_id'];

$code = trim((string) ($_POST['code'] ?? ''));
if (!preg_match('/^[0-9]{6}$/', $code)) {
    echo json_encode(['status' => 'error', 'msg' => 'Enter the 6-digit code from your email.']);
    exit;
}

$logger = new Logger($conn);
$result = check_two_factor_code($conn, $login_id, $code);

if ($result === 'ok') {
    $stmt = mysqli_prepare($conn, "SELECT login_id, username, login_email, login_type FROM tbl_login WHERE login_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $login_id);
    mysqli_stmt_execute($stmt);
    $details = mysqli_stmt_get_result($stmt)->fetch_assoc();
    mysqli_stmt_close($stmt);

    clear_two_factor_pending_token($conn, $login_id);
    $_SESSION['user_id'] = $details['login_id'];
    $_SESSION['username'] = $details['username'];
    $_SESSION['email_id'] = $details['login_email'];
    $_SESSION['login_type'] = $details['login_type'];
    $_SESSION['login_at'] = time();

    $logger->logLogin($details['login_email'], 'success');

    $client_ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $stmt = mysqli_prepare($conn, "UPDATE tbl_login SET last_login_at = NOW(), last_login_ip = ? WHERE login_id = ?");
    mysqli_stmt_bind_param($stmt, 'si', $client_ip, $login_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    echo json_encode(['status' => 'success', 'msg' => 'Login Successful']);
    exit;
}

$messages = [
    'wrong' => 'That code is not right. Please try again.',
    'expired' => 'That code has expired. Please ask for a new one.',
    'locked' => 'Too many wrong tries. Please ask for a new code.',
];
echo json_encode(['status' => 'error', 'msg' => $messages[$result] ?? 'That code is not right. Please try again.']);
