-- 0.1.12: when an approved request was applied, and its log entry
ALTER TABLE "#__sitemanager_confirmations" ADD COLUMN IF NOT EXISTS "used" timestamp without time zone;
ALTER TABLE "#__sitemanager_confirmations" ADD COLUMN IF NOT EXISTS "log_id" integer DEFAULT 0 NOT NULL;
