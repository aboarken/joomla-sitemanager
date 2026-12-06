-- 0.1.2: indexes for the log filter and the clean-up of old confirmations
ALTER TABLE `#__sitemanager_log` ADD INDEX `idx_action` (`action`);
ALTER TABLE `#__sitemanager_confirmations` ADD INDEX `idx_expires` (`expires`);
