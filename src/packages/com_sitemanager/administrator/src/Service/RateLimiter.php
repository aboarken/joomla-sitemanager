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

/**
 * Fixed-window rate limit per API token (default 120 requests a minute).
 */
class RateLimiter
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * Count a request. Throws 429 when the limit is reached.
     */
    public function hit(string $key, int $limit, int $window = 60): int
    {
        $bucket = hash('sha256', $key);
        $now    = Clock::now();
        $start  = $now - ($now % $window);

        $query = $this->db->createQuery()
            ->select($this->db->quoteName(['window_start', 'hits']))
            ->from($this->db->quoteName('#__sitemanager_ratelimit'))
            ->where($this->db->quoteName('bucket') . ' = :bucket')
            ->bind(':bucket', $bucket);
        $row = $this->db->setQuery($query)->loadObject();

        if (!$row) {
            $obj = (object) ['bucket' => $bucket, 'window_start' => $start, 'hits' => 1];

            try {
                $this->db->insertObject('#__sitemanager_ratelimit', $obj);
            } catch (\Throwable) {
                // Race with a parallel request: count again below
                return $this->hit($key, $limit, $window);
            }

            return $limit - 1;
        }

        if ((int) $row->window_start !== $start) {
            $query = $this->db->createQuery()
                ->update($this->db->quoteName('#__sitemanager_ratelimit'))
                ->set($this->db->quoteName('window_start') . ' = ' . (int) $start)
                ->set($this->db->quoteName('hits') . ' = 1')
                ->where($this->db->quoteName('bucket') . ' = :bucket')
                ->bind(':bucket', $bucket);
            $this->db->setQuery($query)->execute();

            return $limit - 1;
        }

        if ((int) $row->hits >= $limit) {
            throw new ApiException(429, 'rate_limited', Lang::t('COM_SITEMANAGER_ERR_RATE_LIMIT', $limit), ['retry_after' => $start + $window - $now]);
        }

        $query = $this->db->createQuery()
            ->update($this->db->quoteName('#__sitemanager_ratelimit'))
            ->set($this->db->quoteName('hits') . ' = ' . $this->db->quoteName('hits') . ' + 1')
            ->where($this->db->quoteName('bucket') . ' = :bucket')
            ->bind(':bucket', $bucket);
        $this->db->setQuery($query)->execute();

        return $limit - (int) $row->hits - 1;
    }

    public function purge(): void
    {
        $limit = Clock::now() - 3600;
        $this->db->setQuery(
            $this->db->createQuery()->delete($this->db->quoteName('#__sitemanager_ratelimit'))
                ->where($this->db->quoteName('window_start') . ' < ' . (int) $limit)
        )->execute();
    }
}
