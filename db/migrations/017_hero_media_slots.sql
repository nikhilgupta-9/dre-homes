-- Migration 017: Add separate Preloader Image, Background Image, and Background Video slots
-- per viewport (desktop / mobile / tablet) on tbl_hero_section.

ALTER TABLE `tbl_hero_section`
  ADD COLUMN `preloader_image` VARCHAR(500) NULL DEFAULT NULL AFTER `media_path`,
  ADD COLUMN `image_path` VARCHAR(500) NULL DEFAULT NULL AFTER `preloader_image`,
  ADD COLUMN `video_path` VARCHAR(500) NULL DEFAULT NULL AFTER `image_path`;

UPDATE `tbl_hero_section`
   SET `video_path` = `media_path`
 WHERE `media_type` = 'video' AND (`video_path` IS NULL OR `video_path` = '');

UPDATE `tbl_hero_section`
   SET `image_path` = `media_path`
 WHERE `media_type` = 'image' AND (`image_path` IS NULL OR `image_path` = '');
