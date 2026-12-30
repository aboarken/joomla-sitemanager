-- Site Manager. (C) 2026 Abo Arken. GNU General Public License version 2 or later; see LICENSE.txt
CREATE TABLE IF NOT EXISTS "#__sitemanager_state" (
  "name" varchar(100) NOT NULL,
  "value" text NOT NULL,
  "modified" timestamp without time zone NOT NULL,
  PRIMARY KEY ("name")
);

CREATE TABLE IF NOT EXISTS "#__sitemanager_log" (
  "id" serial NOT NULL,
  "created" timestamp without time zone NOT NULL,
  "user_id" integer DEFAULT 0 NOT NULL,
  "username" varchar(150) DEFAULT '' NOT NULL,
  "ip" varchar(64) DEFAULT '' NOT NULL,
  "transport" varchar(10) DEFAULT '' NOT NULL,
  "feature" varchar(50) DEFAULT '' NOT NULL,
  "action" varchar(100) DEFAULT '' NOT NULL,
  "target" varchar(1024) DEFAULT '' NOT NULL,
  "result" varchar(20) DEFAULT '' NOT NULL,
  "status" smallint DEFAULT 200 NOT NULL,
  "error" varchar(1024) DEFAULT '' NOT NULL,
  "backup_id" integer DEFAULT 0 NOT NULL,
  "restored" timestamp without time zone,
  "duration_ms" integer DEFAULT 0 NOT NULL,
  PRIMARY KEY ("id")
);
CREATE INDEX IF NOT EXISTS "#__sitemanager_log_idx_created" ON "#__sitemanager_log" ("created");
CREATE INDEX IF NOT EXISTS "#__sitemanager_log_idx_feature" ON "#__sitemanager_log" ("feature");
CREATE INDEX IF NOT EXISTS "#__sitemanager_log_idx_result" ON "#__sitemanager_log" ("result");
CREATE INDEX IF NOT EXISTS "#__sitemanager_log_idx_user" ON "#__sitemanager_log" ("user_id");
CREATE INDEX IF NOT EXISTS "#__sitemanager_log_idx_action" ON "#__sitemanager_log" ("action");

CREATE TABLE IF NOT EXISTS "#__sitemanager_backups" (
  "id" serial NOT NULL,
  "created" timestamp without time zone NOT NULL,
  "user_id" integer DEFAULT 0 NOT NULL,
  "feature" varchar(50) DEFAULT '' NOT NULL,
  "action" varchar(100) DEFAULT '' NOT NULL,
  "type" varchar(20) DEFAULT '' NOT NULL,
  "target" varchar(1024) DEFAULT '' NOT NULL,
  "file" varchar(255) DEFAULT '' NOT NULL,
  "size" bigint DEFAULT 0 NOT NULL,
  "meta" text NOT NULL,
  "restored" timestamp without time zone,
  "log_id" integer DEFAULT 0 NOT NULL,
  PRIMARY KEY ("id")
);
CREATE INDEX IF NOT EXISTS "#__sitemanager_backups_idx_log" ON "#__sitemanager_backups" ("log_id");
CREATE INDEX IF NOT EXISTS "#__sitemanager_backups_idx_created" ON "#__sitemanager_backups" ("created");

CREATE TABLE IF NOT EXISTS "#__sitemanager_confirmations" (
  "id" serial NOT NULL,
  "code_hash" varchar(64) NOT NULL,
  "user_id" integer DEFAULT 0 NOT NULL,
  "action" varchar(100) DEFAULT '' NOT NULL,
  "params_hash" varchar(64) DEFAULT '' NOT NULL,
  "summary" text NOT NULL,
  "request" text NOT NULL,
  "created" timestamp without time zone NOT NULL,
  "expires" timestamp without time zone NOT NULL,
  "status" varchar(20) DEFAULT 'pending' NOT NULL,
  "needs_approval" smallint DEFAULT 0 NOT NULL,
  "decided_by" integer DEFAULT 0 NOT NULL,
  "decided" timestamp without time zone,
  "used" timestamp without time zone,
  "log_id" integer DEFAULT 0 NOT NULL,
  PRIMARY KEY ("id")
);
CREATE INDEX IF NOT EXISTS "#__sitemanager_confirmations_idx_code" ON "#__sitemanager_confirmations" ("code_hash");
CREATE INDEX IF NOT EXISTS "#__sitemanager_confirmations_idx_status" ON "#__sitemanager_confirmations" ("status");
CREATE INDEX IF NOT EXISTS "#__sitemanager_confirmations_idx_expires" ON "#__sitemanager_confirmations" ("expires");

CREATE TABLE IF NOT EXISTS "#__sitemanager_ratelimit" (
  "bucket" varchar(64) NOT NULL,
  "window_start" integer DEFAULT 0 NOT NULL,
  "hits" integer DEFAULT 0 NOT NULL,
  PRIMARY KEY ("bucket")
);
