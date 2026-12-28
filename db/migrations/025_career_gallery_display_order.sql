-- Lets the admin set a custom picture order for the Careers page gallery.
ALTER TABLE `tbl_career_gallery`
	ADD COLUMN `display_order` INT NOT NULL DEFAULT 0 AFTER `career_gallry_img_alt_tag`;

-- Start everyone's order the same as today's page order (oldest id first).
UPDATE `tbl_career_gallery` SET `display_order` = `career_gallry_id`;
