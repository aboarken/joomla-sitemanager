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

        $table = $this->db->quoteName('#__sitemanager_ratelimit');
        $where = $this->db->quoteName('bucket') . ' = ' . $this->db->quote($bucket);

        // Each step is one atomic statement, so parallel requests cannot all slip under the limit.
        for ($attempt = 0; $attempt < 2; $attempt++) {
            // 1. A new time window starts
            $this->db->setQuery(
                'UPDATE ' . $table . ' SET ' . $this->db->quoteName('window_start') . ' = ' . (int) $start . ', ' . $this->db->quoteName('hits') . ' = 1'
                . ' WHERE ' . $where . ' AND ' . $this->db->quoteName('window_start') . ' <> ' . (int) $start
            )->execute();

            if ($this->db->getAffectedRows() > 0) {
                return $limit - 1;
            }

            // 2. Count this request, only while under the limit
            $this->db->setQuery(
                'UPDATE ' . $table . ' SET ' . $this->db->quoteName('hits') . ' = ' . $this->db->quoteName('hits') . ' + 1'
                . ' WHERE ' . $where . ' AND ' . $this->db->quoteName('window_start') . ' = ' . (int) $start . ' AND ' . $this->db->quoteName('hits') . ' < ' . (int) $limit
            )->execute();

            if ($this->db->getAffectedRows() > 0) {
                return 0;
            }

            // 3. Nothing changed: the limit is reached, or this is the first request of this user
            $exists = (int) $this->db->setQuery('SELECT COUNT(*) FROM ' . $table . ' WHERE ' . $where)->loadResult();

            if ($exists) {
                throw new ApiException(429, 'rate_limited', Lang::t('COM_SITEMANAGER_ERR_RATE_LIMIT', $limit), ['retry_after' => max(1, $start + $window - $now)]);
            }

            $obj = (object) ['bucket' => $bucket, 'window_start' => $start, 'hits' => 1];

            try {
                $this->db->insertObject('#__sitemanager_ratelimit', $obj);

                return $limit - 1;
            } catch (\Throwable $e) {
                // A parallel request created the row first: count once more. A second failure is a real error.
                if ($attempt === 1) {
                    throw $e;
                }
            }
        }

        return 0;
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
