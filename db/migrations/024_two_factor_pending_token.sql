-- The 2FA sign-in step (ajax/login.php -> ajax/verify-2fa.php / ajax/resend-2fa.php) used
-- PHP's own $_SESSION to remember which login_id is waiting for its code. On the live server
-- that session value was not reliably still there by the time verify-2fa.php ran (reported as
-- "Your sign-in attempt has expired" straight after a correct, freshly emailed code) — most
-- likely the host's session storage (see .htaccess's cPanel session.save_path) not matching
-- across requests the way it does on local XAMPP.
--
-- This migration adds a token that carries the pending login across those requests by itself,
-- in the request body, instead of relying on the session/cookie: login.php makes it and sends
-- it to the browser once in its JSON reply, the browser sends it back on every 2FA request,
-- and only its SHA-256 is ever stored (same idea as two_factor_otp_hash).
ALTER TABLE tbl_login
  ADD COLUMN two_factor_token_hash VARCHAR(64) NULL DEFAULT NULL COMMENT 'SHA-256 of the pending-login token sent to the browser once password is confirmed and email-code sign-in is on (see create_two_factor_pending_token() in db/functions.php)' AFTER two_factor_otp_sent_at,
  ADD COLUMN two_factor_token_expires_at DATETIME NULL DEFAULT NULL COMMENT '10 minutes after the token was made; after this the admin must sign in again from the start' AFTER two_factor_token_hash;
