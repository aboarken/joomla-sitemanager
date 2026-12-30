-- Site Manager. (C) 2026 Abo Arken. GNU General Public License version 2 or later; see LICENSE.txt
CREATE TABLE IF NOT EXISTS `#__sitemanager_state` (
  `name` varchar(100) NOT NULL,
  `value` mediumtext NOT NULL,
  `modified` datetime NOT NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__sitemanager_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `created` datetime NOT NULL,
  `user_id` int NOT NULL DEFAULT 0,
  `username` varchar(150) NOT NULL DEFAULT '',
  `ip` varchar(64) NOT NULL DEFAULT '',
  `transport` varchar(10) NOT NULL DEFAULT '',
  `feature` varchar(50) NOT NULL DEFAULT '',
  `action` varchar(100) NOT NULL DEFAULT '',
  `target` varchar(1024) NOT NULL DEFAULT '',
  `result` varchar(20) NOT NULL DEFAULT '',
  `status` smallint NOT NULL DEFAULT 200,
  `error` varchar(1024) NOT NULL DEFAULT '',
  `backup_id` int unsigned NOT NULL DEFAULT 0,
  `restored` datetime NULL DEFAULT NULL,
  `duration_ms` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_created` (`created`),
  KEY `idx_feature` (`feature`),
  KEY `idx_result` (`result`),
  KEY `idx_user` (`user_id`),
  KEY `idx_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__sitemanager_backups` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `created` datetime NOT NULL,
  `user_id` int NOT NULL DEFAULT 0,
  `feature` varchar(50) NOT NULL DEFAULT '',
  `action` varchar(100) NOT NULL DEFAULT '',
  `type` varchar(20) NOT NULL DEFAULT '',
  `target` varchar(1024) NOT NULL DEFAULT '',
  `file` varchar(255) NOT NULL DEFAULT '',
  `size` bigint NOT NULL DEFAULT 0,
  `meta` mediumtext NOT NULL,
  `restored` datetime NULL DEFAULT NULL,
  `log_id` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_created` (`created`),
  KEY `idx_log` (`log_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__sitemanager_confirmations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code_hash` varchar(64) NOT NULL,
  `user_id` int NOT NULL DEFAULT 0,
  `action` varchar(100) NOT NULL DEFAULT '',
  `params_hash` varchar(64) NOT NULL DEFAULT '',
  `summary` mediumtext NOT NULL,
  `request` mediumtext NOT NULL,
  `created` datetime NOT NULL,
  `expires` datetime NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `needs_approval` tinyint NOT NULL DEFAULT 0,
  `decided_by` int NOT NULL DEFAULT 0,
  `decided` datetime NULL DEFAULT NULL,
  `used` datetime NULL DEFAULT NULL,
  `log_id` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_code` (`code_hash`),
  KEY `idx_status` (`status`),
  KEY `idx_expires` (`expires`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__sitemanager_ratelimit` (
  `bucket` varchar(64) NOT NULL,
  `window_start` int NOT NULL DEFAULT 0,
  `hits` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`bucket`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
