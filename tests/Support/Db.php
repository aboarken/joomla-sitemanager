<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Support;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\Sqlite\SqliteDriver;

/**
 * In-memory SQLite database with the Site Manager tables.
 */
final class Db
{
    public const PREFIX = 'jos_';

    public static function create(): DatabaseInterface
    {
        $db = new SqliteDriver(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => self::PREFIX]);
        $db->connect();

        $ddl = [
            'CREATE TABLE #__sitemanager_state ("name" TEXT PRIMARY KEY NOT NULL, "value" TEXT NOT NULL, "modified" TEXT NOT NULL)',
            'CREATE TABLE #__sitemanager_log ("id" INTEGER PRIMARY KEY AUTOINCREMENT, "created" TEXT NOT NULL, "user_id" INTEGER NOT NULL DEFAULT 0,
                "username" TEXT NOT NULL DEFAULT \'\', "ip" TEXT NOT NULL DEFAULT \'\', "transport" TEXT NOT NULL DEFAULT \'\', "feature" TEXT NOT NULL DEFAULT \'\',
                "action" TEXT NOT NULL DEFAULT \'\', "target" TEXT NOT NULL DEFAULT \'\', "result" TEXT NOT NULL DEFAULT \'\', "status" INTEGER NOT NULL DEFAULT 200,
                "error" TEXT NOT NULL DEFAULT \'\', "backup_id" INTEGER NOT NULL DEFAULT 0, "restored" TEXT NULL, "duration_ms" INTEGER NOT NULL DEFAULT 0)',
            'CREATE TABLE #__sitemanager_backups ("id" INTEGER PRIMARY KEY AUTOINCREMENT, "created" TEXT NOT NULL, "user_id" INTEGER NOT NULL DEFAULT 0,
                "feature" TEXT NOT NULL DEFAULT \'\', "action" TEXT NOT NULL DEFAULT \'\', "type" TEXT NOT NULL DEFAULT \'\', "target" TEXT NOT NULL DEFAULT \'\',
                "file" TEXT NOT NULL DEFAULT \'\', "size" INTEGER NOT NULL DEFAULT 0, "meta" TEXT NOT NULL, "restored" TEXT NULL, "log_id" INTEGER NOT NULL DEFAULT 0)',
            'CREATE TABLE #__sitemanager_confirmations ("id" INTEGER PRIMARY KEY AUTOINCREMENT, "code_hash" TEXT NOT NULL, "user_id" INTEGER NOT NULL DEFAULT 0,
                "action" TEXT NOT NULL DEFAULT \'\', "params_hash" TEXT NOT NULL DEFAULT \'\', "summary" TEXT NOT NULL, "request" TEXT NOT NULL,
                "created" TEXT NOT NULL, "expires" TEXT NOT NULL, "status" TEXT NOT NULL DEFAULT \'pending\', "needs_approval" INTEGER NOT NULL DEFAULT 0,
                "decided_by" INTEGER NOT NULL DEFAULT 0, "decided" TEXT NULL, "used" TEXT NULL, "log_id" INTEGER NOT NULL DEFAULT 0)',
            'CREATE TABLE #__sitemanager_ratelimit ("bucket" TEXT PRIMARY KEY NOT NULL, "window_start" INTEGER NOT NULL DEFAULT 0, "hits" INTEGER NOT NULL DEFAULT 0)',
            // A sample content table for row backups
            'CREATE TABLE #__demo ("id" INTEGER PRIMARY KEY AUTOINCREMENT, "title" TEXT NOT NULL, "hits" INTEGER NOT NULL DEFAULT 0)',
        ];

        foreach ($ddl as $sql) {
            $db->setQuery($sql)->execute();
        }

        return $db;
    }
}
