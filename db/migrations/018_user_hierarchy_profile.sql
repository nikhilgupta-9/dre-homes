-- Company hierarchy & profile fields for admin users (tbl_login).
--
-- Adds avatar, corporate identity (employee id, phone, designation, department),
-- a self-referencing reporting manager, branch/scope, status, dates and
-- security/session metadata used by my-profile.php and edit-user.php.
ALTER TABLE tbl_login
  ADD COLUMN avatar VARCHAR(255) NULL DEFAULT NULL COMMENT 'Path under admin_nsrdwsc/assets/media/avatars/' AFTER username,
  ADD COLUMN employee_id VARCHAR(50) NULL DEFAULT NULL COMMENT 'Corporate staff code, e.g. EMP-1024' AFTER login_type,
  ADD COLUMN phone VARCHAR(30) NULL DEFAULT NULL COMMENT 'Contact & WhatsApp number' AFTER employee_id,
  ADD COLUMN designation VARCHAR(100) NULL DEFAULT NULL COMMENT 'Official job title' AFTER phone,
  ADD COLUMN department VARCHAR(100) NULL DEFAULT NULL COMMENT 'Team/department' AFTER designation,
  ADD COLUMN reporting_manager_id INT(11) NULL DEFAULT NULL COMMENT 'tbl_login.login_id of this user''s manager' AFTER department,
  ADD COLUMN branch_location VARCHAR(100) NULL DEFAULT NULL COMMENT 'Office city/branch' AFTER reporting_manager_id,
  ADD COLUMN access_scope ENUM('self', 'team', 'branch', 'all') NOT NULL DEFAULT 'self' COMMENT 'Data visibility scope' AFTER branch_location,
  ADD COLUMN employment_status ENUM('active', 'on_leave', 'suspended') NOT NULL DEFAULT 'active' COMMENT 'Employment status (not sign-in: see is_active)' AFTER access_scope,
  ADD COLUMN joining_date DATE NULL DEFAULT NULL AFTER employment_status,
  ADD COLUMN two_factor_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER joining_date,
  ADD COLUMN last_login_at DATETIME NULL DEFAULT NULL AFTER two_factor_enabled,
  ADD COLUMN last_login_ip VARCHAR(45) NULL DEFAULT NULL AFTER last_login_at,
  ADD UNIQUE KEY uq_login_employee_id (employee_id),
  ADD KEY idx_login_reporting_manager (reporting_manager_id),
  ADD CONSTRAINT fk_login_reporting_manager FOREIGN KEY (reporting_manager_id) REFERENCES tbl_login (login_id) ON DELETE SET NULL;
