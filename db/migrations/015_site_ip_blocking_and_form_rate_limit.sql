CREATE TABLE IF NOT EXISTS `tbl_blocked_ips` (
  `block_id` int(11) NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) NOT NULL,
  `reason` varchar(255) NOT NULL DEFAULT '',
  `blocked_by` varchar(255) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`block_id`),
  UNIQUE KEY `uq_blocked_ip` (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `tbl_form_rate_limits` (
  `ip_address` varchar(45) NOT NULL,
  `window_started_at` datetime NOT NULL,
  `request_count` smallint unsigned NOT NULL DEFAULT 1,
  `last_request_at` datetime NOT NULL,
  PRIMARY KEY (`ip_address`),
  KEY `idx_form_rate_limit_last_request` (`last_request_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `tbl_blocked_ips` (`ip_address`, `reason`, `blocked_by`)
VALUES ('216.73.217.81', 'Repeated spam form submissions', 'Initial setup');
