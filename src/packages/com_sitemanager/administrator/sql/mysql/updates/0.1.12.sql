-- 0.1.12: when an approved request was applied, and its log entry
ALTER TABLE `#__sitemanager_confirmations` ADD COLUMN `used` datetime NULL DEFAULT NULL;
ALTER TABLE `#__sitemanager_confirmations` ADD COLUMN `log_id` int NOT NULL DEFAULT 0;
