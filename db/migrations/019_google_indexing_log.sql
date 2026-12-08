-- Log of URLs submitted to the Google Indexing API from Admin > Instant Indexing
-- and from the "Index now" quick action on Admin > SEO Meta Tags.
CREATE TABLE IF NOT EXISTS tbl_indexing_log (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  url VARCHAR(500) NOT NULL,
  action_type ENUM('URL_UPDATED', 'URL_DELETED') NOT NULL DEFAULT 'URL_UPDATED',
  http_status SMALLINT NOT NULL,
  response_message TEXT NULL,
  submitted_by VARCHAR(190) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_indexing_log_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
