<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * The activity log. Every API request is written here, refused ones too.
 *
 * There is no API action that changes or deletes log entries; only the Joomla administrator (and the retention
 * setting) removes old entries.
 */
class ActivityLog
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * Fill in how a request ended, in the entry that was written when it started.
     *
     * @param  array<string, mixed>  $entry  result, status, error, target, backup_id, duration_ms
     */
    public function finish(int $id, array $entry): bool
    {
        $row = (object) [
            'id'          => $id,
            'target'      => mb_substr(self::clean($entry['target'] ?? ''), 0, 1024),
            'result'      => mb_substr(self::clean($entry['result'] ?? ''), 0, 20),
            'status'      => (int) ($entry['status'] ?? 200),
            'error'       => mb_substr(self::clean($entry['error'] ?? ''), 0, 1024),
            'backup_id'   => (int) ($entry['backup_id'] ?? 0),
            'duration_ms' => (int) ($entry['duration_ms'] ?? 0),
        ];

        try {
            return (bool) $this->db->updateObject('#__sitemanager_log', $row, 'id');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    public function write(array $entry): int
    {
        $row = (object) [
            'created'     => Clock::sql(),
            'user_id'     => (int) ($entry['user_id'] ?? 0),
            'username'    => mb_substr(self::clean($entry['username'] ?? ''), 0, 150),
            'ip'          => mb_substr(self::clean($entry['ip'] ?? ''), 0, 64),
            'transport'   => mb_substr(self::clean($entry['transport'] ?? ''), 0, 10),
            'feature'     => mb_substr(self::clean($entry['feature'] ?? ''), 0, 50),
            'action'      => mb_substr(self::clean($entry['action'] ?? ''), 0, 100),
            'target'      => mb_substr(self::clean($entry['target'] ?? ''), 0, 1024),
            'result'      => mb_substr(self::clean($entry['result'] ?? ''), 0, 20),
            'status'      => (int) ($entry['status'] ?? 200),
            'error'       => mb_substr(self::clean($entry['error'] ?? ''), 0, 1024),
            'backup_id'   => (int) ($entry['backup_id'] ?? 0),
            'duration_ms' => (int) ($entry['duration_ms'] ?? 0),
        ];

        try {
            $this->db->insertObject('#__sitemanager_log', $row, 'id');

            return (int) $row->id;
        } catch (\Throwable $e) {
            Services::report('The activity log could not be written: ' . $e->getMessage());

            return 0;
        }
    }

    /**
     * Log fields come from API clients: invalid UTF-8 and control characters must not make the insert fail.
     */
    private static function clean(mixed $value): string
    {
        $value = \is_scalar($value) ? (string) $value : '';

        return (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', ' ', mb_scrub($value, 'UTF-8'));
    }

    public function get(int $id): ?object
    {
        $query = $this->db->createQuery()
            ->select('*')
            ->from($this->db->quoteName('#__sitemanager_log'))
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        return $this->db->setQuery($query)->loadObject() ?: null;
    }

    /**
     * @param  array<string, mixed>  $filters  feature, action, result, user_id, search, from, to
     *
     * @return array{items: list<object>, total: int}
     */
    public function search(array $filters, int $limit = 50, int $offset = 0): array
    {
        $query = $this->db->createQuery()->from($this->db->quoteName('#__sitemanager_log'));

        foreach (['feature', 'action', 'result'] as $f) {
            if (!empty($filters[$f])) {
                $value = (string) $filters[$f];
                $query->where($this->db->quoteName($f) . ' = ' . $this->db->quote($value));
            }
        }

        if (!empty($filters['user_id'])) {
            $query->where($this->db->quoteName('user_id') . ' = ' . (int) $filters['user_id']);
        }

        if (!empty($filters['search'])) {
            $like = $this->db->quote('%' . str_replace(['%', '_'], ['\\%', '\\_'], (string) $filters['search']) . '%');
            $query->where('(' . $this->db->quoteName('target') . ' LIKE ' . $like . ' OR ' . $this->db->quoteName('error') . ' LIKE ' . $like
                . ' OR ' . $this->db->quoteName('username') . ' LIKE ' . $like . ' OR ' . $this->db->quoteName('ip') . ' LIKE ' . $like . ')');
        }

        if (!empty($filters['from'])) {
            $query->where($this->db->quoteName('created') . ' >= ' . $this->db->quote(Clock::sql((int) strtotime((string) $filters['from']))));
        }

        if (!empty($filters['to'])) {
            $query->where($this->db->quoteName('created') . ' <= ' . $this->db->quote(Clock::sql((int) strtotime((string) $filters['to'] . (str_contains((string) $filters['to'], ':') ? '' : ' 23:59:59')))));
        }

        $count = clone $query;
        $count->select('COUNT(*)');
        $total = (int) $this->db->setQuery($count)->loadResult();

        $query->select('*')->order($this->db->quoteName('id') . ' DESC');
        $this->db->setQuery($query, max(0, $offset), max(1, min(5000, $limit)));

        return ['items' => $this->db->loadObjectList(), 'total' => $total];
    }

    public function markRestored(int $id): void
    {
        $now   = Clock::sql();
        $query = $this->db->createQuery()
            ->update($this->db->quoteName('#__sitemanager_log'))
            ->set($this->db->quoteName('restored') . ' = :now')
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':now', $now)
            ->bind(':id', $id, ParameterType::INTEGER);
        $this->db->setQuery($query)->execute();
    }

    /**
     * Remove entries older than the retention period (admin and scheduled clean-up only).
     */
    public function purge(int $days): int
    {
        $limit = Clock::sql(Clock::now() - $days * 86400);
        $query = $this->db->createQuery()
            ->delete($this->db->quoteName('#__sitemanager_log'))
            ->where($this->db->quoteName('created') . ' < :limit')
            ->bind(':limit', $limit);
        $this->db->setQuery($query)->execute();

        return (int) $this->db->getAffectedRows();
    }

    /**
     * CSV export of a search.
     *
     * @param  array<string, mixed>  $filters
     */
    public function csv(array $filters): string
    {
        $rows = $this->search($filters, 5000)['items'];
        $fh   = fopen('php://temp', 'w+');
        fputcsv($fh, ['id', 'created_utc', 'user_id', 'username', 'ip', 'transport', 'feature', 'action', 'target', 'result', 'status', 'error', 'backup_id', 'restored'], ',', '"', '');

        foreach ($rows as $r) {
            $line = [$r->id, $r->created, $r->user_id, $r->username, $r->ip, $r->transport, $r->feature, $r->action, $r->target, $r->result, $r->status, $r->error, $r->backup_id, $r->restored];
            // Neutralise spreadsheet formulas
            $line = array_map(static fn ($v) => \is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $line);
            fputcsv($fh, $line, ',', '"', '');
        }

        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);

        return $csv;
    }
}
