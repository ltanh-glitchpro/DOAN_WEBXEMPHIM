-- Migration: support self-hosted movie files while keeping old playback data.
-- Apply on the existing database after importing csdl/xemphim.sql.

ALTER TABLE `phim`
  ADD COLUMN `video_path` VARCHAR(255) NULL DEFAULT NULL AFTER `link_phim`,
  ADD COLUMN `video_source` ENUM('legacy','local') NOT NULL DEFAULT 'legacy' AFTER `video_path`;

-- Optional backfill:
-- Existing rows stay compatible through link_phim, while new local-video rows
-- should store a relative file path such as uploads/videos/demo.mp4 in video_path
-- and set video_source = 'local'.

-- Example:
-- UPDATE `phim`
-- SET `video_path` = 'uploads/videos/demo.mp4',
--     `video_source` = 'local'
-- WHERE `id` = 24;
