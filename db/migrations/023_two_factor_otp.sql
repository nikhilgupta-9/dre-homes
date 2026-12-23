-- Email OTP second factor for the admin panel login.
-- tbl_login.two_factor_enabled already exists (018_user_hierarchy_profile.sql) and is switched on
-- either by the user themselves (admin_nsrdwsc/my-profile.php) or by a super admin (edit-user.php /
-- add-user.php). This migration adds the slot a fresh 6-digit email code is written into at each
-- login attempt for a user who has it switched on (admin_nsrdwsc/ajax/login.php, verify-2fa.php).
ALTER TABLE tbl_login
  ADD COLUMN two_factor_otp_hash VARCHAR(255) NULL DEFAULT NULL COMMENT 'password_hash() of the current 6-digit email code, cleared once used or expired' AFTER two_factor_enabled,
  ADD COLUMN two_factor_otp_expires_at DATETIME NULL DEFAULT NULL COMMENT 'the current code stops working after this' AFTER two_factor_otp_hash,
  ADD COLUMN two_factor_otp_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'wrong codes tried against the current one; the code is cleared past the limit' AFTER two_factor_otp_expires_at,
  ADD COLUMN two_factor_otp_sent_at DATETIME NULL DEFAULT NULL COMMENT 'throttles "resend code" to once every 30 seconds' AFTER two_factor_otp_attempts;
