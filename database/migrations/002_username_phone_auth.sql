-- Migration 002: Switch member registration to Username + WhatsApp (+62) and drop social OAuth table
DROP TABLE IF EXISTS `user_social_accounts`;

UPDATE `members`
SET `username` = COALESCE(NULLIF(`username`, ''), NULLIF(SUBSTRING_INDEX(`email`, '@', 1), ''), CONCAT('member_', `id`))
WHERE `username` IS NULL OR `username` = '';

ALTER TABLE `members`
  MODIFY COLUMN `email` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  MODIFY COLUMN `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  ADD UNIQUE KEY `uniq_members_whatsapp` (`whatsapp`);