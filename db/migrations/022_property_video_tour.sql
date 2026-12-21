-- Property video tour: one cached ~25s downloadable MP4 per off-plan project, built with
-- local ffmpeg (zero paid API cost) from that project's gallery photos (ai/VideoTourBuilder.php).
-- One row per project; automatically rebuilds if gallery images change.
CREATE TABLE IF NOT EXISTS tbl_proj_video_tour (
  tour_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  proj_id INT UNSIGNED NOT NULL,
  status ENUM('pending', 'processing', 'done', 'failed') NOT NULL DEFAULT 'pending',
  video_file VARCHAR(255) NULL,       -- file name only, inside admin_nsrdwsc/assets/media/project/video-tour/
  error_message VARCHAR(500) NULL,
  source_images TEXT NULL,            -- gallery_img file names used, comma separated, for cache invalidation
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (tour_id),
  UNIQUE KEY uq_proj_video_tour_proj (proj_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One row per build attempt (not per finished video), used only to rate-limit how many new
-- ffmpeg builds a day / a visitor IP can start (ai/config.php video_tour_max_builds_per_day,
-- video_tour_max_builds_per_ip_per_day) to protect server CPU.
CREATE TABLE IF NOT EXISTS tbl_video_tour_build_log (
  log_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  proj_id INT UNSIGNED NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (log_id),
  KEY idx_video_tour_build_log_created (created_at),
  KEY idx_video_tour_build_log_ip (ip_address, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
