<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Automatic backups before every change, and Undo.
 *
 * Backups are stored in the folder "sitemanager" next to the site folder (outside the web root) when possible,
 * otherwise in a folder inside administrator/ protected by .htaccess and web.config. The place cannot be configured.
 * Backup contents are never returned through the API (only their metadata); downloads are for the Joomla admin.
 */
class BackupManager
{
    /** Marks a folder as made by Site Manager for its backups */
    public const MARKER = '.sitemanager-backups';

    /** The name of the backup folder next to the site folder */
    public const FOLDER = 'sitemanager';

    private ?string $dir = null;

    /** @var \Closure(string, array<string, mixed>, object, Context): mixed|null  Runs an inverse action for "action" backups */
    private ?\Closure $actionRunner = null;

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly string $root,
        private readonly string $secret
    ) {
    }

    /** @var \Closure(Context, string, list<array<string, mixed>>): void|null  Checks rows before an Undo writes them */
    private ?\Closure $rowGuard = null;

    public function setRowGuard(\Closure $guard): void
    {
        $this->rowGuard = $guard;
    }

    public function setActionRunner(\Closure $runner): void
    {
        $this->actionRunner = $runner;
    }

    /** @var \Closure(object, string, bool, Context): void|null  Checks a file or folder restore against today's switches */
    private ?\Closure $restoreGuard = null;

    public function setRestoreGuard(\Closure $guard): void
    {
        $this->restoreGuard = $guard;
    }

    private function guardRestore(object $backup, string $rel, bool $isDir, Context $ctx): void
    {
        if ($this->restoreGuard !== null) {
            ($this->restoreGuard)($backup, $rel, $isDir, $ctx);
        }
    }

    // ------------------------------------------------------------------ storage folder

    /**
     * The backup folder. It is fixed and cannot be chosen in the settings, so an administrator can never make
     * Site Manager write anywhere else on the server:
     *
     *  1. "sitemanager" next to the site folder (outside the web root), when it can be made or is already ours;
     *  2. otherwise administrator/sitemanager-backups-<random> inside the site, protected.
     */
    public function dir(): string
    {
        if ($this->dir !== null) {
            return $this->dir;
        }

        $root       = self::norm((string) (realpath($this->root) ?: $this->root));
        $parent     = self::norm(\dirname($root));
        $suffix     = substr(hash('sha256', 'sitemanager-backups' . $this->secret), 0, 12);
        $candidates = [];

        if ($parent !== '' && $parent !== $root) {
            $target = $parent . '/' . self::FOLDER;
            $legacy = $parent . '/sitemanager-backups-' . $suffix;
            $nested = $target . '/sitemanager-backups-' . $suffix;

            // Earlier versions, with "sitemanager" typed as the backup folder, kept the backups one level deeper
            // (sitemanager/sitemanager-backups-<random>): they are moved up, so that existing backups and Undo keep
            // working. Only when that folder is the only thing in "sitemanager".
            if (
                is_dir($target) && !is_link($target) && !self::isBackupFolder($target)
                && is_dir($nested) && !is_link($nested) && self::isBackupFolder($nested)
                && array_values(array_diff((array) @scandir($target), ['.', '..'])) === [basename($nested)]
            ) {
                $tmp = $parent . '/.sitemanager-move-' . bin2hex(random_bytes(4));

                if (@rename($nested, $tmp)) {
                    if (!(@rmdir($target) && @rename($tmp, $target))) {
                        if (!is_dir($target)) {
                            @mkdir($target, 0750);
                        }

                        @rename($tmp, $nested);
                    }
                }
            }

            // The automatic folder of earlier versions is renamed, so that existing backups and Undo keep working
            if (!file_exists($target) && !is_link($target) && is_dir($legacy) && !is_link($legacy) && self::isBackupFolder($legacy)) {
                @rename($legacy, $target);
            }

            if (self::canUse($target)) {
                $candidates[] = $target;
            } elseif (is_dir($nested) && !is_link($nested) && self::isBackupFolder($nested)) {
                // Could not be moved up: keep using it where it is
                $candidates[] = $nested;
            }

            if (is_dir($legacy) && !is_link($legacy) && self::isBackupFolder($legacy)) {
                $candidates[] = $legacy;
            }
        }

        $candidates[] = $root . '/administrator/sitemanager-backups-' . $suffix;

        foreach ($candidates as $c) {
            if ((is_dir($c) || @mkdir($c, 0750, true)) && is_writable($c)) {
                $real = self::norm((string) realpath($c));

                // Only the exact folder chosen above, or a place inside the site: never where a link points outside
                if ($real === '' || ($real !== $c && !str_starts_with($real . '/', $root . '/'))) {
                    continue;
                }

                $this->dir = $real;
                $this->protect($this->dir);

                return $this->dir;
            }
        }

        throw new ApiException(500, 'backup_failed', Lang::t('COM_SITEMANAGER_ERR_BACKUP_DIR'));
    }

    /**
     * The folder next to the site where backups should go, whether or not it can be used on this server.
     */
    public function preferredDir(): string
    {
        $root = self::norm((string) (realpath($this->root) ?: $this->root));

        return self::norm(\dirname($root)) . '/' . self::FOLDER;
    }

    /**
     * Whether the "sitemanager" folder next to the site can hold the backups: it is not a link, and it either does
     * not exist yet, is empty (made by hand for Site Manager), or was made by Site Manager. A folder with other
     * content is never taken over.
     */
    private static function canUse(string $dir): bool
    {
        if (is_link($dir)) {
            return false;
        }

        if (!file_exists($dir)) {
            return true;
        }

        if (!is_dir($dir)) {
            return false;
        }

        if (self::isBackupFolder($dir)) {
            return true;
        }

        $items = @scandir($dir);

        return \is_array($items) && array_diff($items, ['.', '..']) === [];
    }

    private static function norm(string $path): string
    {
        return rtrim(str_replace('\\', '/', $path), '/');
    }

    /**
     * A folder that Site Manager made for its backups (it holds our marker or our protection file).
     */
    public static function isBackupFolder(string $dir): bool
    {
        if (is_file($dir . '/' . self::MARKER)) {
            return true;
        }

        $htaccess = $dir . '/.htaccess';

        return is_file($htaccess) && str_contains((string) @file_get_contents($htaccess, false, null, 0, 200), 'Site Manager backups');
    }

    public function isInsideWebRoot(): bool
    {
        $root = rtrim(str_replace('\\', '/', (string) realpath($this->root)), '/');

        return str_starts_with($this->dir() . '/', $root . '/');
    }

    private function protect(string $dir): void
    {
        $files = [
            '.htaccess'  => "# Site Manager backups: no web access\n<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order deny,allow\n  Deny from all\n</IfModule>\n",
            'web.config' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration>\n  <system.webServer>\n    <authorization>\n      <deny users=\"*\" />\n    </authorization>\n    <security>\n      <requestFiltering>\n        <hiddenSegments>\n          <add segment=\".\" />\n        </hiddenSegments>\n      </requestFiltering>\n    </security>\n  </system.webServer>\n</configuration>\n",
            'index.html' => "<!DOCTYPE html><title></title>\n",
            self::MARKER => "Site Manager backups\n",
        ];

        foreach ($files as $name => $content) {
            if (!is_file($dir . '/' . $name)) {
                @file_put_contents($dir . '/' . $name, $content);
            }
        }
    }

    private function newFile(string $ext): string
    {
        $sub = $this->dir() . '/' . gmdate('Y-m', Clock::now());

        if (!is_dir($sub)) {
            @mkdir($sub, 0750, true);
            $this->protect($sub);
        }

        return $sub . '/' . gmdate('Ymd-His', Clock::now()) . '-' . bin2hex(random_bytes(6)) . '-' . $this->siteTag() . '.' . $ext;
    }

    /**
     * Eight characters that say which site made a backup file. Two sites next to each other (a live site and its
     * staging copy) use the same "sitemanager" folder: each one tidies up only its own files.
     */
    public function siteTag(): string
    {
        return self::tagFor($this->secret, $this->root);
    }

    public static function tagFor(string $secret, string $root): string
    {
        return substr(hash('sha256', 'sitemanager-site' . $secret . self::norm((string) (realpath($root) ?: $root))), 0, 8);
    }

    // ------------------------------------------------------------------ creating backups

    /**
     * @param  array<string, mixed>  $meta
     */
    private function record(Context $ctx, string $type, string $target, string $file, array $meta): int
    {
        $row = (object) [
            'created' => Clock::sql(),
            'user_id' => $ctx->userId,
            'feature' => $ctx->feature,
            'action'  => $ctx->action,
            'type'    => $type,
            'target'  => mb_substr($target, 0, 1024),
            'file'    => $file === '' ? '' : substr($file, \strlen($this->dir()) + 1),
            'size'    => $file !== '' && is_file($file) ? (int) filesize($file) : 0,
            'meta'    => (string) json_encode($meta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR),
        ];

        // Tied to the request's log entry from the start: found by Undo even when the request dies half way
        if ($ctx->logId > 0) {
            $row->log_id = $ctx->logId;
        }

        $this->db->insertObject('#__sitemanager_backups', $row, 'id');
        $id               = (int) $row->id;
        $ctx->backupIds[] = $id;

        return $id;
    }

    /**
     * Back up one file before it is written, moved or deleted. A file that does not exist yet is recorded too,
     * so that Undo can remove it again.
     */
    public function backupFile(Context $ctx, string $abs, string $rel): int
    {
        if (is_file($abs)) {
            $file = $this->newFile('bak');

            // The copy must be whole: a change is never made on the strength of a backup that is not there
            clearstatcache(true, $file);

            if (!@copy($abs, $file) || !is_file($file) || filesize($file) !== filesize($abs)) {
                @unlink($file);

                throw new ApiException(500, 'backup_failed', Lang::t('COM_SITEMANAGER_ERR_BACKUP_FAILED'));
            }

            return $this->record($ctx, 'file', $rel, $file, ['path' => $rel, 'existed' => true, 'sha256' => hash_file('sha256', $abs)]);
        }

        return $this->record($ctx, 'file', $rel, '', ['path' => $rel, 'existed' => false]);
    }

    /**
     * Back up a whole folder as a zip.
     */
    public function backupFolder(Context $ctx, string $abs, string $rel): int
    {
        if (!is_dir($abs)) {
            return $this->record($ctx, 'folder', $rel, '', ['path' => $rel, 'existed' => false]);
        }

        $file = $this->newFile('zip');
        $zip  = new \ZipArchive();

        if ($zip->open($file, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new ApiException(500, 'backup_failed', Lang::t('COM_SITEMANAGER_ERR_BACKUP_FAILED'));
        }

        try {
            $count = $this->zipFolder($zip, $abs, '', [], true);
        } catch (ApiException $e) {
            @$zip->unchangeAll();
            @$zip->close();
            @unlink($file);

            throw $e;
        }

        $this->closeZip($zip, $file, $count > 0);

        if ($count === 0) {
            // ZipArchive does not write empty archives
            @unlink($file);
            $file = '';
        }

        return $this->record($ctx, 'folder', $rel, $file, ['path' => $rel, 'existed' => true, 'files' => $count]);
    }

    private function beginSnapshot(): bool
    {
        try {
            $this->db->setQuery($this->db->getServerType() === 'postgresql' ? 'BEGIN TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY' : 'START TRANSACTION WITH CONSISTENT SNAPSHOT')->execute();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function endSnapshot(bool $started): void
    {
        if ($started) {
            try {
                $this->db->setQuery('COMMIT')->execute();
            } catch (\Throwable) {
                // Nothing was written in it
            }
        }
    }

    /**
     * @return list<string>  The columns of a table's primary key, or [] when it has none or it cannot be told
     */
    private function primaryKey(string $table): array
    {
        try {
            if ($this->db->getServerType() === 'postgresql') {
                return array_values(array_map('strval', $this->db->setQuery(
                    'SELECT a.attname FROM pg_index i JOIN pg_attribute a ON a.attrelid = i.indrelid AND a.attnum = ANY(i.indkey)'
                    . ' WHERE i.indisprimary AND i.indrelid = ' . $this->db->quote($table) . '::regclass ORDER BY a.attnum'
                )->loadColumn() ?: []));
            }

            $columns = [];

            foreach ($this->db->getTableKeys($table) as $key) {
                if (($key->Key_name ?? '') === 'PRIMARY') {
                    $columns[(int) ($key->Seq_in_index ?? \count($columns))] = (string) $key->Column_name;
                }
            }

            ksort($columns);

            return array_values($columns);
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * A zip is written when it is closed: a full disk shows only then. A backup that was not written whole stops the
     * change it was made for.
     */
    private function closeZip(\ZipArchive $zip, string $file, bool $expected): void
    {
        $closed = @$zip->close();
        clearstatcache(true, $file);

        if (!$closed || ($expected && (!is_file($file) || filesize($file) < 22))) {
            @unlink($file);

            throw new ApiException(500, 'backup_failed', Lang::t('COM_SITEMANAGER_ERR_BACKUP_FAILED'));
        }

        if ($expected) {
            // Readable again, with every entry in its list
            $check = new \ZipArchive();

            if ($check->open($file, \ZipArchive::RDONLY) !== true) {
                @unlink($file);

                throw new ApiException(500, 'backup_failed', Lang::t('COM_SITEMANAGER_ERR_BACKUP_FAILED'));
            }

            $check->close();
        }
    }

    /**
     * @param  list<string>  $tmpFiles
     */
    private function abandon(\ZipArchive $zip, string $file, array $tmpFiles): never
    {
        @$zip->close();
        @unlink($file);

        foreach ($tmpFiles as $tmp) {
            @unlink($tmp);
        }

        throw new ApiException(500, 'backup_failed', Lang::t('COM_SITEMANAGER_ERR_BACKUP_FAILED'));
    }

    private static function bytes(string $value): int
    {
        $value = trim($value, " \f\n\r\t\v\0");
        $n     = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $n * 1073741824,
            'm' => $n * 1048576,
            'k' => $n * 1024,
            default => $n,
        };
    }

    /**
     * @param  list<string>  $exclude  absolute paths to skip
     */
    public function zipFolder(\ZipArchive $zip, string $abs, string $prefix, array $exclude = [], bool $whole = false): int
    {
        $count = 0;
        $it    = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($abs, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($it as $item) {
            /** @var \SplFileInfo $item */
            $path = str_replace('\\', '/', $item->getPathname());

            foreach ($exclude as $ex) {
                if ($path === $ex || str_starts_with($path, $ex . '/')) {
                    continue 2;
                }
            }

            if ($item->isLink()) {
                continue;
            }

            $local = ltrim($prefix . '/' . substr($path, \strlen(rtrim(str_replace('\\', '/', $abs), '/')) + 1), '/');

            if ($item->isDir()) {
                $zip->addEmptyDir($local);
            } elseif ($item->isFile() && $item->isReadable() && $zip->addFile($path, $local)) {
                $count++;
            } elseif ($whole) {
                // A backup taken before a change holds every file, or the change does not happen: Undo would
                // otherwise delete what was never saved
                throw new ApiException(500, 'backup_failed', Lang::t('COM_SITEMANAGER_ERR_BACKUP_FAILED'));
            }
        }

        return $count;
    }

    /**
     * Back up database rows (before UPDATE/DELETE, or a record changed through a Joomla model).
     *
     * @param  list<array<string, mixed>>  $rows
     * @param  list<int|string>  $createdIds  Rows that will be created (Undo deletes them)
     */
    public function backupRows(Context $ctx, string $table, string $key, array $rows, string $target, array $createdIds = [], array $exclude = []): int
    {
        foreach ($rows as &$row) {
            foreach ($exclude as $col) {
                unset($row[$col]);
            }
        }

        unset($row);
        // Rows that cannot be written down whole (binary data that is no text) are not backed up half: the change
        // is refused instead, before anything is touched
        $json = json_encode(['table' => $table, 'key' => $key, 'rows' => $rows], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if (!\is_string($json)) {
            throw new ApiException(500, 'backup_failed', Lang::t('COM_SITEMANAGER_ERR_BACKUP_FAILED'));
        }

        $file = $this->newFile('json');

        if (@file_put_contents($file, $json) !== \strlen($json)) {
            @unlink($file);

            throw new ApiException(500, 'backup_failed', Lang::t('COM_SITEMANAGER_ERR_BACKUP_FAILED'));
        }

        return $this->record($ctx, 'rows', $target, $file, ['table' => $table, 'key' => $key, 'count' => \count($rows), 'created' => $createdIds, 'excluded' => $exclude]);
    }

    /**
     * Load rows of a table by key, for backupRows().
     *
     * @param  list<int|string>  $ids
     *
     * @return list<array<string, mixed>>
     */
    public function loadRows(string $table, string $key, array $ids): array
    {
        if (!$ids) {
            return [];
        }

        $query = $this->db->createQuery()
            ->select('*')
            ->from($this->db->quoteName($table))
            ->whereIn($this->db->quoteName($key), array_values($ids), \is_int(reset($ids)) ? ParameterType::INTEGER : ParameterType::STRING);

        return $this->db->setQuery($query)->loadAssocList();
    }

    /**
     * A backup whose Undo runs another action (e.g. "uninstall" for an install, or the previous configuration values).
     *
     * @param  array<string, mixed>  $params
     */
    public function backupAction(Context $ctx, string $target, string $restoreAction, array $params, array $extra = []): int
    {
        return $this->record($ctx, 'action', $target, '', ['restore_action' => $restoreAction, 'restore_params' => $params] + $extra);
    }

    /**
     * Full-site backup: all files (backups, cache and tmp excluded) and the whole database, as one zip.
     */
    public function fullBackup(Context $ctx, string $reason): int
    {
        @set_time_limit(0);

        // More memory when the server gives less; never less than it gives
        $limit = self::bytes((string) \ini_get('memory_limit'));

        if ($limit > 0 && $limit < 536870912) {
            @ini_set('memory_limit', '512M');
        }

        $file = $this->newFile('zip');
        $zip  = new \ZipArchive();

        if ($zip->open($file, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new ApiException(500, 'backup_failed', Lang::t('COM_SITEMANAGER_ERR_BACKUP_FAILED'));
        }

        $root    = rtrim(str_replace('\\', '/', (string) realpath($this->root)), '/');
        $exclude = [$this->dir(), $root . '/cache', $root . '/administrator/cache', $root . '/tmp', $root . '/administrator/logs'];
        $count   = $this->zipFolder($zip, $root, 'files', $exclude);

        // Database: one JSON-lines file per table, plus CREATE statements where the driver offers them. All tables
        // are read as they were at one moment, so that rows written meanwhile do not leave the tables out of step.
        $tables   = $this->db->getTableList();
        $schema   = '';
        $snapshot = $this->beginSnapshot();

        foreach ($tables as $table) {
            try {
                $create = $this->db->getTableCreate([$table]);
                $schema .= implode(";\n", array_values($create)) . ";\n\n";
            } catch (\Throwable) {
                // PostgreSQL: structure is restored by the Joomla installer, data is in the JSON files
            }

            $tmp        = $this->newFile('jsonl');
            $tmpFiles[] = $tmp;
            $fh         = fopen($tmp, 'w');
            $offset     = 0;

            if ($fh === false) {
                $this->abandon($zip, $file, $tmpFiles);
            }

            do {
                $query = $this->db->createQuery()->select('*')->from($this->db->quoteName($table));

                // In the order of the primary key: without an order, pages can overlap or skip rows
                if ($offset === 0) {
                    $order = $this->primaryKey($table);
                }

                if (!empty($order)) {
                    $query->order(implode(', ', array_map([$this->db, 'quoteName'], $order)));
                }

                $rows = $this->db->setQuery($query, $offset, 2000)->loadAssocList();

                foreach ($rows as $row) {
                    $line = json_encode($row, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR) . "\n";

                    if (fwrite($fh, $line) !== \strlen($line)) {
                        fclose($fh);
                        $this->abandon($zip, $file, $tmpFiles);
                    }
                }

                $offset += 2000;
            } while (\count($rows) === 2000);

            fclose($fh);
            $zip->addFile($tmp, 'database/' . $table . '.jsonl');
        }

        $zip->addFromString('database/schema.sql', $schema);
        $zip->addFromString('README.txt', "Site Manager full backup\nReason: {$reason}\nCreated (UTC): " . Clock::sql() . "\n"
            . "files/     the Joomla folder (cache, tmp, logs and backups left out)\n"
            . "database/  one JSON-lines file per table, and CREATE statements (MySQL)\n");

        $this->endSnapshot($snapshot);

        try {
            $this->closeZip($zip, $file, true);
        } finally {
            foreach ($tmpFiles ?? [] as $tmp) {
                @unlink($tmp);
            }
        }

        return $this->record($ctx, 'full', $reason, $file, ['files' => $count, 'tables' => \count($tables), 'reason' => $reason]);
    }

    // ------------------------------------------------------------------ reading, restoring, deleting

    public function get(int $id): ?object
    {
        $query = $this->db->createQuery()
            ->select('*')
            ->from($this->db->quoteName('#__sitemanager_backups'))
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $row = $this->db->setQuery($query)->loadObject();

        if ($row) {
            $row->meta = json_decode((string) $row->meta, true) ?: [];
        }

        return $row ?: null;
    }

    /**
     * @return array{items: list<object>, total: int}
     */
    public function list(int $limit = 50, int $offset = 0, string $type = '', ?int $userId = null, string $search = ''): array
    {
        $query = $this->db->createQuery()->from($this->db->quoteName('#__sitemanager_backups'));

        if ($userId !== null) {
            $query->where($this->db->quoteName('user_id') . ' = ' . $userId);
        }

        if ($type !== '') {
            $query->where($this->db->quoteName('type') . ' = ' . $this->db->quote($type));
        }

        if ($search !== '') {
            $like = $this->db->quote('%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%');
            $query->where('(' . $this->db->quoteName('target') . ' LIKE ' . $like . ' OR ' . $this->db->quoteName('action') . ' LIKE ' . $like . ')');
        }

        $count = clone $query;
        $total = (int) $this->db->setQuery($count->select('COUNT(*)'))->loadResult();
        $query->select('*')->order($this->db->quoteName('id') . ' DESC');
        $items = $this->db->setQuery($query, $offset, $limit)->loadObjectList();

        foreach ($items as $item) {
            $item->meta = json_decode((string) $item->meta, true) ?: [];
        }

        return ['items' => $items, 'total' => $total];
    }

    public function absolutePath(object $backup): ?string
    {
        if ($backup->file === '') {
            return null;
        }

        $path = $this->dir() . '/' . $backup->file;
        $real = realpath($path);

        return $real !== false && str_starts_with(str_replace('\\', '/', $real), $this->dir() . '/') ? $real : null;
    }

    public function isRestorable(object $backup): bool
    {
        return \in_array($backup->type, ['file', 'folder', 'rows', 'action'], true) && empty($backup->restored);
    }

    /**
     * Undo a change. The current state is backed up first, so a restore can itself be undone.
     *
     * @return array<string, mixed>
     */
    public function restore(int $id, Context $ctx): array
    {
        // The backups made of the current state belong to the feature that made the original change,
        // so undoing an undo needs the same switch (and the same confirmation) as the first undo.
        $feature = $ctx->feature;
        $action  = $ctx->action;

        // Two Undo requests for the same backup at the same moment: the first one takes it, the other is told so
        $backup  = $this->get($id);
        $claimed = false;

        if ($backup && !$ctx->dryRun && $this->isRestorable($backup)) {
            if (!$this->claim($id)) {
                throw new ApiException(409, 'not_restorable', Lang::t('COM_SITEMANAGER_ERR_ALREADY_RESTORED'));
            }

            $claimed = true;
        }

        try {
            return $this->restoreBackup($id, $ctx, $claimed);
        } catch (\Throwable $e) {
            // Nothing was restored: the backup can be used again
            if ($claimed) {
                $this->release($id);
            }

            throw $e;
        } finally {
            $ctx->feature = $feature;
            $ctx->action  = $action;
        }
    }

    private function claim(int $id): bool
    {
        $this->db->setQuery(
            $this->db->createQuery()->update($this->db->quoteName('#__sitemanager_backups'))
                ->set($this->db->quoteName('restored') . ' = ' . $this->db->quote(Clock::sql()))
                ->where($this->db->quoteName('id') . ' = ' . $id)
                ->where($this->db->quoteName('restored') . ' IS NULL')
        )->execute();

        return $this->db->getAffectedRows() > 0;
    }

    private function release(int $id): void
    {
        try {
            $this->db->setQuery(
                $this->db->createQuery()->update($this->db->quoteName('#__sitemanager_backups'))
                    ->set($this->db->quoteName('restored') . ' = NULL')
                    ->where($this->db->quoteName('id') . ' = ' . $id)
            )->execute();
        } catch (\Throwable) {
            // The backup stays marked as used; the files and rows it holds are untouched
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function restoreBackup(int $id, Context $ctx, bool $claimed = false): array
    {
        $backup = $this->get($id);

        if (!$backup) {
            throw ApiException::notFound('COM_SITEMANAGER_ERR_BACKUP_NOT_FOUND');
        }

        if (!$claimed && !$this->isRestorable($backup)) {
            throw new ApiException(409, 'not_restorable', Lang::t($backup->restored ? 'COM_SITEMANAGER_ERR_ALREADY_RESTORED' : 'COM_SITEMANAGER_ERR_NOT_RESTORABLE'));
        }

        $meta = $backup->meta;
        $done = [];

        if ((string) $backup->feature !== '') {
            $ctx->feature = (string) $backup->feature;
            $ctx->action  = (string) $backup->action;
        }

        switch ($backup->type) {
            case 'file':
                $rel = (string) $meta['path'];
                $abs = $this->safeTarget($rel);
                $this->guardRestore($backup, $rel, false, $ctx);
                $src = $this->absolutePath($backup);

                if ($meta['existed'] && $src === null) {
                    throw new ApiException(409, 'not_restorable', Lang::t('COM_SITEMANAGER_ERR_BACKUP_FILE_MISSING'));
                }

                if ($ctx->dryRun) {
                    return ['would_restore' => $rel, 'action' => $meta['existed'] ? 'write_previous_version' : 'delete_created_file'];
                }

                $this->backupFile($ctx, $abs, $rel);

                if ($meta['existed']) {
                    if (!is_dir(\dirname($abs)) && !@mkdir(\dirname($abs), 0755, true) || !@copy($src, $abs)) {
                        throw new ApiException(500, 'restore_failed', Lang::t('COM_SITEMANAGER_ERR_RESTORE_FAILED'));
                    }
                } elseif (is_file($abs)) {
                    @unlink($abs);
                }

                $done = ['restored' => $rel];
                break;

            case 'folder':
                $rel = (string) $meta['path'];
                $abs = $this->safeTarget($rel);
                $this->guardRestore($backup, $rel, true, $ctx);
                $src = $this->absolutePath($backup);
                $zip = null;

                // The backup is opened and every file in it is checked before anything is deleted
                if ($meta['existed'] && $src !== null) {
                    $zip = new \ZipArchive();

                    if ($zip->open($src, \ZipArchive::RDONLY) !== true) {
                        throw new ApiException(409, 'not_restorable', Lang::t('COM_SITEMANAGER_ERR_BACKUP_FILE_MISSING'));
                    }

                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $name = (string) $zip->getNameIndex($i);
                        $this->safeTarget($rel . '/' . $name);

                        if (!str_ends_with($name, '/')) {
                            $this->guardRestore($backup, $rel . '/' . $name, false, $ctx);
                        }
                    }
                } elseif ($meta['existed'] && (int) ($meta['files'] ?? 0) > 0) {
                    throw new ApiException(409, 'not_restorable', Lang::t('COM_SITEMANAGER_ERR_BACKUP_FILE_MISSING'));
                }

                if ($ctx->dryRun) {
                    $zip?->close();

                    return ['would_restore' => $rel, 'action' => $meta['existed'] ? 'replace_folder_with_backup' : 'delete_created_folder'];
                }

                $this->backupFolder($ctx, $abs, $rel);

                if ($meta['existed']) {
                    // The backup is unpacked beside the folder and put in its place only when it is whole: a failure
                    // leaves the folder as it was, not empty
                    $new = $abs . '.sm-new-' . bin2hex(random_bytes(4));
                    $old = null;
                    @mkdir($new, 0755, true);
                    $ok = is_dir($new);

                    if ($ok && $zip !== null) {
                        $ok = $zip->extractTo($new);
                        $zip->close();
                    }

                    if ($ok && is_dir($abs)) {
                        $old = $abs . '.sm-old-' . bin2hex(random_bytes(4));
                        $ok  = @rename($abs, $old);
                    }

                    if ($ok && !@rename($new, $abs)) {
                        $ok = false;

                        if ($old !== null) {
                            @rename($old, $abs);
                            $old = null;
                        }
                    }

                    if (!$ok) {
                        self::deleteTree($new);

                        throw new ApiException(500, 'restore_failed', Lang::t('COM_SITEMANAGER_ERR_RESTORE_FAILED'));
                    }

                    if ($old !== null) {
                        self::deleteTree($old);
                    }
                } elseif (is_dir($abs)) {
                    self::deleteTree($abs);
                }

                $done = ['restored' => $rel];
                break;

            case 'rows':
                $src  = $this->absolutePath($backup);
                $data = $src ? json_decode((string) file_get_contents($src), true) : null;

                if (!\is_array($data)) {
                    throw new ApiException(500, 'restore_failed', Lang::t('COM_SITEMANAGER_ERR_RESTORE_FAILED'));
                }

                $table   = (string) $data['table'];
                $key     = (string) $data['key'];
                $created = (array) ($meta['created'] ?? []);

                if ($this->rowGuard !== null) {
                    ($this->rowGuard)($ctx, $table, $data['rows']);
                }

                if ($ctx->dryRun) {
                    return ['table' => $table, 'rows_to_restore' => \count($data['rows']), 'rows_to_delete' => \count($created)];
                }

                // Back up the current state of the same rows
                $ids = array_merge(array_column($data['rows'], $key), $created);
                $this->requireUntouched($ctx, $table, $key, $ids, (string) $backup->created);

                $this->backupRows($ctx, $table, $key, $this->loadRows($table, $key, $ids), $backup->target, [], (array) ($meta['excluded'] ?? []));

                $this->db->transactionStart();

                try {
                    foreach ($data['rows'] as $row) {
                        $this->upsert($table, $key, $row);
                    }

                    if ($created) {
                        $this->db->setQuery(
                            $this->db->createQuery()->delete($this->db->quoteName($table))
                                ->whereIn($this->db->quoteName($key), $created, \is_int(reset($created)) ? ParameterType::INTEGER : ParameterType::STRING)
                        )->execute();
                    }

                    $this->db->transactionCommit();
                } catch (\Throwable $e) {
                    $this->db->transactionRollback();

                    throw new ApiException(500, 'restore_failed', Lang::t('COM_SITEMANAGER_ERR_RESTORE_FAILED'), [], $e);
                }

                $done = ['table' => $table, 'rows_restored' => \count($data['rows']), 'rows_deleted' => \count($created)];
                break;

            case 'action':
                if ($this->actionRunner === null) {
                    throw new ApiException(500, 'restore_failed', Lang::t('COM_SITEMANAGER_ERR_RESTORE_FAILED'));
                }

                $done = ['ran' => $meta['restore_action'], 'result' => ($this->actionRunner)((string) $meta['restore_action'], (array) $meta['restore_params'], $backup, $ctx)];
                break;
        }

        if (!$ctx->dryRun) {
            $now = Clock::sql();
            $this->db->setQuery(
                $this->db->createQuery()->update($this->db->quoteName('#__sitemanager_backups'))
                    ->set($this->db->quoteName('restored') . ' = :now')
                    ->where($this->db->quoteName('id') . ' = :id')
                    ->bind(':now', $now)
                    ->bind(':id', $id, ParameterType::INTEGER)
            )->execute();
        }

        return $done;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    /**
     * An Undo puts whole rows back. Through the API it is refused when someone else has a row open, or changed it
     * after the backup was made: their work would be lost without a word. A Super User decides for themselves.
     *
     * @param  list<mixed>  $ids
     */
    private function requireUntouched(Context $ctx, string $table, string $key, array $ids, string $since): void
    {
        if ($ctx->internal || $ctx->isSuperUser() || !$ids) {
            return;
        }

        foreach ($this->loadRows($table, $key, $ids) as $row) {
            $holder = (int) ($row['checked_out'] ?? 0);

            if ($holder > 0 && $holder !== $ctx->userId) {
                throw new ApiException(409, 'checked_out', Lang::t('COM_SITEMANAGER_ERR_CHECKED_OUT', (string) $holder));
            }

            $by       = (int) ($row['modified_by'] ?? $row['modified_user_id'] ?? 0);
            $modified = (string) ($row['modified'] ?? $row['modified_time'] ?? $row['modified_date'] ?? '');

            if ($by > 0 && $by !== $ctx->userId && $modified !== '' && Clock::fromSql($modified) > Clock::fromSql($since)) {
                throw new ApiException(409, 'changed_since', Lang::t('COM_SITEMANAGER_ERR_CHANGED_SINCE'));
            }
        }
    }

    private function upsert(string $table, string $key, array $row): void
    {
        $obj = (object) $row;

        $exists = (int) $this->db->setQuery(
            $this->db->createQuery()->select('COUNT(*)')->from($this->db->quoteName($table))
                ->where($this->db->quoteName($key) . ' = ' . $this->db->quote((string) $row[$key]))
        )->loadResult();

        if ($exists) {
            $this->db->updateObject($table, $obj, $key, true);
        } else {
            $this->db->insertObject($table, $obj);
        }
    }

    /**
     * A restore target inside the Joomla root, never outside, never a symlink.
     */
    private function safeTarget(string $rel): string
    {
        $rel  = Security\PathGuard::normalise($rel);
        $root = rtrim(str_replace('\\', '/', (string) realpath($this->root)), '/');
        $abs  = $root . '/' . $rel;
        (new Security\PathGuard($root, ['root' => ['path' => '']]))->assertInside($abs, $root);

        if (Security\ProtectedList::isOwnFile($rel) || strtolower($rel) === 'configuration.php') {
            throw new ApiException(403, 'never_write', Lang::t('COM_SITEMANAGER_ERR_NEVER_WRITE'));
        }

        return $abs;
    }

    /**
     * Link the backups made during a request to its log entry.
     *
     * @param  list<int>  $ids
     */
    public function linkToLog(array $ids, int $logId): void
    {
        if (!$ids || $logId < 1) {
            return;
        }

        $this->db->setQuery(
            $this->db->createQuery()->update($this->db->quoteName('#__sitemanager_backups'))
                ->set($this->db->quoteName('log_id') . ' = ' . (int) $logId)
                ->whereIn($this->db->quoteName('id'), array_map('intval', $ids))
        )->execute();
    }

    /**
     * Backups made by one logged request, newest first (the order to undo them in).
     *
     * @return list<object>
     */
    public function forLog(int $logId): array
    {
        $query = $this->db->createQuery()
            ->select('*')
            ->from($this->db->quoteName('#__sitemanager_backups'))
            ->where($this->db->quoteName('log_id') . ' = :log')
            ->bind(':log', $logId, ParameterType::INTEGER)
            ->order($this->db->quoteName('id') . ' DESC');
        $rows = $this->db->setQuery($query)->loadObjectList();

        foreach ($rows as $row) {
            $row->meta = json_decode((string) $row->meta, true) ?: [];
        }

        return $rows;
    }

    public function delete(int $id): bool
    {
        $backup = $this->get($id);

        if (!$backup) {
            return false;
        }

        $path = $this->absolutePath($backup);

        if ($path !== null) {
            @unlink($path);
        }

        $this->db->setQuery(
            $this->db->createQuery()->delete($this->db->quoteName('#__sitemanager_backups'))
                ->where($this->db->quoteName('id') . ' = ' . (int) $id)
        )->execute();

        return true;
    }

    /**
     * Apply the retention settings: days and number of copies.
     */
    public function cleanup(int $days, int $copies, int $maxBytes = 0): int
    {
        $removed = 0;
        $ids     = [];

        // The total size: the newest backups are kept until they fill it, older ones go (the newest always stays)
        if ($maxBytes > 0) {
            $sum = 0;

            foreach (
                $this->db->setQuery(
                    $this->db->createQuery()->select($this->db->quoteName(['id', 'size']))->from($this->db->quoteName('#__sitemanager_backups'))
                    ->order($this->db->quoteName('id') . ' DESC')
                )->loadObjectList() as $i => $row
            ) {
                $sum += (int) $row->size;

                if ($i > 0 && $sum > $maxBytes) {
                    $ids[] = (int) $row->id;
                }
            }
        }

        if ($days > 0) {
            $limit = Clock::sql(Clock::now() - $days * 86400);
            $ids   = array_merge($ids, $this->db->setQuery(
                $this->db->createQuery()->select($this->db->quoteName('id'))->from($this->db->quoteName('#__sitemanager_backups'))
                    ->where($this->db->quoteName('created') . ' < ' . $this->db->quote($limit))
            )->loadColumn() ?: []);
        }

        if ($copies > 0) {
            $older = $this->db->setQuery(
                $this->db->createQuery()->select($this->db->quoteName('id'))->from($this->db->quoteName('#__sitemanager_backups'))
                    ->order($this->db->quoteName('id') . ' DESC'),
                $copies,
                100000
            )->loadColumn();
            $ids = array_merge($ids, $older);
        }

        foreach (array_unique(array_map('intval', $ids)) as $id) {
            $this->delete($id);
            $removed++;
        }

        return $removed;
    }

    /**
     * Remove backup files that no backup record points to (left by a request that died, or by a record that was
     * deleted by hand). Only files that carry the name Site Manager gives its backups, in its own folders, and only
     * when they are older than two days.
     */
    public function sweepOrphans(): int
    {
        $removed = 0;
        $dir     = $this->dir();

        foreach (glob($dir . '/[0-9][0-9][0-9][0-9]-[0-9][0-9]', GLOB_ONLYDIR) ?: [] as $sub) {
            $month = basename($sub);
            $known = array_flip(array_map('strval', $this->db->setQuery(
                $this->db->createQuery()->select($this->db->quoteName('file'))->from($this->db->quoteName('#__sitemanager_backups'))
                    ->where($this->db->quoteName('file') . ' LIKE ' . $this->db->quote($month . '/%'))
            )->loadColumn() ?: []));

            foreach (scandir($sub) ?: [] as $name) {
                $file = $sub . '/' . $name;

                if (
                    // Only files this site made (they carry its tag): another site can use the same folder
                    preg_match('/^\d{8}-\d{6}-[0-9a-f]{12}-' . $this->siteTag() . '\.(bak|zip|json|jsonl)\z/', $name) === 1 && !isset($known[$month . '/' . $name])
                    && is_file($file) && !is_link($file) && (int) filemtime($file) < Clock::now() - 172800 && @unlink($file)
                ) {
                    $removed++;
                }
            }
        }

        return $removed;
    }

    public static function deleteTree(string $dir): void
    {
        if (is_link($dir) || is_file($dir)) {
            @unlink($dir);

            return;
        }

        if (!is_dir($dir)) {
            return;
        }

        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);

        foreach ($it as $item) {
            /** @var \SplFileInfo $item */
            if ($item->isDir() && !$item->isLink()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }

        @rmdir($dir);
    }
}
