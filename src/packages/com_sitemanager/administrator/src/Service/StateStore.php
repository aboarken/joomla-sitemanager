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
 * Key/value store for the live state of Site Manager: master switch, time limit, switchboard, emergency stop.
 *
 * The state is kept in its own table (not in the component options), so nothing else can change it by accident,
 * and the core "config" web service cannot reach it.
 */
class StateStore
{
    public const MASTER         = 'master';
    public const MASTER_UNTIL   = 'master_until';
    public const MASTER_SINCE   = 'master_since';
    public const STOPPED        = 'stopped';
    /** The switchboard of versions before 0.2.0: converted once into Permissions */
    public const FEATURES       = 'features';
    public const REFUSAL_STREAK = 'refusal_streak';
    public const OFFLINE_BY_SM  = 'offline_by_sitemanager';
    public const OFFLINE_UNTIL  = 'offline_until';

    /** @var array<string, string>|null */
    private ?array $cache = null;

    public function __construct(private readonly DatabaseInterface $db, private readonly string $stopFile)
    {
    }

    /** Read the values again at the next use */
    public function refresh(): void
    {
        $this->cache = null;
    }

    public function get(string $name, ?string $default = null): ?string
    {
        $this->load();

        return $this->cache[$name] ?? $default;
    }

    public function getInt(string $name, int $default = 0): int
    {
        $v = $this->get($name);

        return $v === null ? $default : (int) $v;
    }

    public function set(string $name, string|int $value): void
    {
        $this->load();
        $value    = (string) $value;
        $modified = Clock::sql();
        $exists   = \array_key_exists($name, $this->cache);

        if ($exists) {
            $query = $this->db->createQuery()
                ->update($this->db->quoteName('#__sitemanager_state'))
                ->set($this->db->quoteName('value') . ' = :value')
                ->set($this->db->quoteName('modified') . ' = :modified')
                ->where($this->db->quoteName('name') . ' = :name')
                ->bind(':value', $value)
                ->bind(':modified', $modified)
                ->bind(':name', $name);
        } else {
            $query = $this->db->createQuery()
                ->insert($this->db->quoteName('#__sitemanager_state'))
                ->columns($this->db->quoteName(['name', 'value', 'modified']))
                ->values(':name, :value, :modified')
                ->bind(':name', $name)
                ->bind(':value', $value)
                ->bind(':modified', $modified);
        }

        $this->db->setQuery($query)->execute();
        $this->cache[$name] = $value;
    }

    public function reload(): void
    {
        $this->cache = null;
    }

    private function load(): void
    {
        if ($this->cache !== null) {
            return;
        }

        $this->cache = [];

        try {
            $query = $this->db->createQuery()
                ->select($this->db->quoteName(['name', 'value']))
                ->from($this->db->quoteName('#__sitemanager_state'));

            foreach ($this->db->setQuery($query)->loadAssocList() as $row) {
                $this->cache[(string) $row['name']] = (string) $row['value'];
            }
        } catch (\Throwable) {
            // Table missing (e.g. during uninstall): behave as "everything off".
        }
    }

    // ------------------------------------------------------------------ master switch and time limit

    /**
     * True when the emergency stop file exists in the site root.
     */
    public function stopFileExists(): bool
    {
        clearstatcache(true, $this->stopFile);

        return is_file($this->stopFile);
    }

    public function isStopped(): bool
    {
        return $this->stopFileExists() || $this->getInt(self::STOPPED) > 0;
    }

    /**
     * The master switch is effectively on: switched on, not expired, no emergency stop.
     */
    public function isMasterOn(): bool
    {
        if ($this->isStopped() || $this->getInt(self::MASTER) !== 1) {
            return false;
        }

        $until = $this->getInt(self::MASTER_UNTIL);

        return $until === 0 || $until > Clock::now();
    }

    /**
     * True when the switch is on but its time limit ran out (it must be turned off).
     */
    public function isExpired(): bool
    {
        $until = $this->getInt(self::MASTER_UNTIL);

        return $this->getInt(self::MASTER) === 1 && $until > 0 && $until <= Clock::now();
    }

    /**
     * Turn the master switch on.
     *
     * @param  int  $seconds  0 = until turned off
     */
    public function turnOn(int $seconds): void
    {
        $this->set(self::MASTER, 1);
        $this->set(self::MASTER_SINCE, Clock::now());
        $this->set(self::MASTER_UNTIL, $seconds > 0 ? Clock::now() + $seconds : 0);
        $this->set(self::STOPPED, 0);
        $this->set(self::REFUSAL_STREAK, 0);
    }

    public function turnOff(): void
    {
        $this->set(self::MASTER, 0);
        $this->set(self::MASTER_UNTIL, 0);
    }

    /**
     * Emergency stop: everything off at once.
     */
    public function emergencyStop(): void
    {
        $this->turnOff();
        $this->set(self::STOPPED, Clock::now());
    }

    /**
     * Lift a stop recorded in the database (the stop file, if present, must be removed by hand).
     */
    public function clearStop(): void
    {
        $this->set(self::STOPPED, 0);
    }

    public function incrementRefusals(): int
    {
        $n = $this->getInt(self::REFUSAL_STREAK) + 1;
        $this->set(self::REFUSAL_STREAK, $n);

        return $n;
    }

    public function resetRefusals(): void
    {
        if ($this->getInt(self::REFUSAL_STREAK) !== 0) {
            $this->set(self::REFUSAL_STREAK, 0);
        }
    }
}
