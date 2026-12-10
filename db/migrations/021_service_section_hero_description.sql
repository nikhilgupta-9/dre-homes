-- Adds a dedicated "hero description" field to service pages (Admin > Services > Edit Service Section),
-- separate from the SEO meta description. Service page templates show this under the hero title instead
-- of reusing meta_description.
ALTER TABLE tbl_service_section
  ADD COLUMN serv_sec_hero_desc TEXT NULL AFTER serv_sec_content;
