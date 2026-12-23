<?php
session_start(); // Make sure session is started at the beginning
sleep(1);
include('../db/config.php');
include('../includes/Logger.php');

$logger = new Logger($conn);

$login_email = prepStr($_POST['login_email']);
$login_password = prepStr($_POST['login_password']);

$query = query("tbl_login", "login_email='$login_email' and login_password='" . md5($login_password) . "' and is_active=1");
$tot = total_record($query);

$query2 = query("tbl_login", "login_email='$login_email' and login_password='" . md5($login_password) . "'");
$tot2 = total_record($query2);

$details = query_detail("tbl_login", "login_email='$login_email' and login_password='" . md5($login_password) . "'");

if ($tot == 1) {
    if ((int) $details['two_factor_enabled'] === 1) {
        // Password is right, but this account has email-code sign-in switched on: hold off on a
        // full session until verify-2fa.php confirms the code (admin_nsrdwsc/ajax/verify-2fa.php).
        // The pending login is tracked by a token the browser sends back on every 2FA request
        // (see create_two_factor_pending_token() in db/functions.php), not by $_SESSION.
        $token = create_two_factor_pending_token($conn, $details['login_id']);
        $sent = send_two_factor_code($conn, $details['login_id'], $details['login_email'], $details['username']);
        $attr = $sent
            ? ['status' => '2fa_required', 'msg' => 'We emailed a 6-digit code to ' . $details['login_email'] . '.', 'token' => $token]
            : ['status' => 'error', 'msg' => 'Could not send your sign-in code right now. Please try again shortly.'];
    } else {
        $_SESSION['user_id'] = $details['login_id'];
        $_SESSION['username'] = $details['username'];
        $_SESSION['email_id'] = $details['login_email'];
        $_SESSION['login_type'] = $details['login_type'];
        $_SESSION['login_at'] = time();

        // success log - this will now store session_id and login_time
        $logger->logLogin($login_email, 'success');

        // My Profile > Security & devices shows this.
        $client_ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $stmt = mysqli_prepare($conn, "UPDATE tbl_login SET last_login_at = NOW(), last_login_ip = ? WHERE login_id = ?");
        mysqli_stmt_bind_param($stmt, 'si', $client_ip, $details['login_id']);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $attr = ['status' => 'success', 'msg' => 'Login Successful'];
    }
} else if ($tot2 == 1) {
    // suspended
    $logger->logLogin($login_email, 'failed', 'Account Suspended');
    $attr = ['status' => 'error', 'msg' => 'Account Suspended by Sub Admin'];
} else {
    // wrong credentials
    $logger->logLogin($login_email, 'failed', 'Invalid Email or Password');
    $attr = ['status' => 'error', 'msg' => 'Incorrect Email ID or Password'];
}

echo json_encode($attr);
?>