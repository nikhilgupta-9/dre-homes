<?php
// Admin pages: anyone who is not signed in goes to the login page, and nothing else of the page is sent.
// A session also expires on its own after 3 hours (ajax/login.php and ajax/verify-2fa.php set
// $_SESSION['login_at'] the moment it opens), signed in or not, so a forgotten open tab does not
// stay signed in forever.
const ADMIN_SESSION_LIFETIME_SECONDS = 3 * 60 * 60;

if (empty($_SESSION['email_id'])) {
	header('Location: ' . BASE_URL);
	exit;
}

if (empty($_SESSION['login_at']) || (time() - (int) $_SESSION['login_at']) > ADMIN_SESSION_LIFETIME_SECONDS) {
	$_SESSION = [];
	session_destroy();
	header('Location: ' . BASE_URL . '?timeout=1');
	exit;
}
?>
