-- Caches the last known Google Search Console "is this URL indexed" result per URL, so the
-- green/red dot on Admin > Manage Projects / Manage Properties / SEO Meta Tags can show the
-- real index status without calling the URL Inspection API on every page load.
CREATE TABLE IF NOT EXISTS tbl_gsc_index_status (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  url VARCHAR(500) NOT NULL,
  verdict VARCHAR(20) NOT NULL,
  coverage_state VARCHAR(190) NULL,
  checked_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY idx_gsc_url (url)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
