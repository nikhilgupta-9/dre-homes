-- Migration 016: Add featured partner flag, order, and cover image to tbl_developer.
-- Powers the "DRE Exclusive Sales Partners" (2 featured developers) section on /developers
-- and lets admins mark 2 featured developers + upload their cover images in manage-developer.php.

ALTER TABLE `tbl_developer`
  ADD COLUMN `is_featured` ENUM('1','2') NOT NULL DEFAULT '2' AFTER `dev_showonhomepage`,
  ADD COLUMN `dev_featured_order` INT(11) NULL DEFAULT NULL AFTER `is_featured`,
  ADD COLUMN `dev_featured_cover` VARCHAR(255) NOT NULL DEFAULT '' AFTER `dev_innr_img`;

-- Seed the two existing exclusive partners so /developers keeps showing them until changed in admin.
UPDATE `tbl_developer`
   SET `is_featured` = '1', `dev_featured_order` = 1
 WHERE `dev_slug` = 'sharafi-development';

UPDATE `tbl_developer`
   SET `is_featured` = '1', `dev_featured_order` = 2
 WHERE `dev_slug` = 'gulf-land-property';
