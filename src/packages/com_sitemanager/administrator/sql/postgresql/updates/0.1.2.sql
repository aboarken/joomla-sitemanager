-- 0.1.2: the indexes MySQL already had, plus indexes for the log filter and the clean-up of old confirmations
CREATE INDEX IF NOT EXISTS "#__sitemanager_log_idx_result" ON "#__sitemanager_log" ("result");
CREATE INDEX IF NOT EXISTS "#__sitemanager_log_idx_user" ON "#__sitemanager_log" ("user_id");
CREATE INDEX IF NOT EXISTS "#__sitemanager_log_idx_action" ON "#__sitemanager_log" ("action");
CREATE INDEX IF NOT EXISTS "#__sitemanager_backups_idx_created" ON "#__sitemanager_backups" ("created");
CREATE INDEX IF NOT EXISTS "#__sitemanager_confirmations_idx_status" ON "#__sitemanager_confirmations" ("status");
CREATE INDEX IF NOT EXISTS "#__sitemanager_confirmations_idx_expires" ON "#__sitemanager_confirmations" ("expires");
