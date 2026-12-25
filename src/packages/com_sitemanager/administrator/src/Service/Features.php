<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;

/**
 * The permissions: every permission ("feature" in the code and the API), its risk, its default position for
 * Super Users after installation, and its highest position. Who gets which position is set per user group
 * (see Permissions).
 */
final class Features
{
    public const OFF    = 0;
    public const READ   = 1;
    /** Read, add and change */
    public const WRITE  = 2;
    /** Write, plus delete (also trash, and SQL DELETE) */
    public const MODIFY = 3;

    /** Approval per user group and permission: the built-in rules, every change, or none */
    public const APPROVAL_DEFAULT = 'default';
    public const APPROVAL_ALWAYS  = 'always';
    public const APPROVAL_NONE    = 'none';
    /** Permissions whose changes always keep their approval, whatever is chosen: they can run code or replace Joomla */
    public const APPROVAL_LOCKED  = ['php', 'wholesite', 'database', 'console', 'installer', 'coreupdate'];

    public const RISK_LOW      = 'low';
    public const RISK_MEDIUM   = 'medium';
    public const RISK_HIGH     = 'high';
    public const RISK_CRITICAL = 'critical';

    /** Super Users */
    public const DEFAULT_GROUPS = [8];

    /**
     * key => [risk, default mode, highest possible mode]
     *
     * @var array<string, array{0: string, 1: int, 2: int}>
     */
    public const DEFINITIONS = [
        // Low risk
        'siteinfo'    => [self::RISK_LOW, self::READ, self::READ],
        'health'      => [self::RISK_LOW, self::READ, self::READ],
        'cache'       => [self::RISK_LOW, self::OFF, self::WRITE],
        // Medium risk
        'files'       => [self::RISK_MEDIUM, self::OFF, self::MODIFY],
        'templates'   => [self::RISK_MEDIUM, self::OFF, self::MODIFY],
        'content'     => [self::RISK_MEDIUM, self::OFF, self::MODIFY],
        'menus'       => [self::RISK_MEDIUM, self::OFF, self::MODIFY],
        'modules'     => [self::RISK_MEDIUM, self::OFF, self::MODIFY],
        'pages'       => [self::RISK_MEDIUM, self::OFF, self::MODIFY],
        'extensions'  => [self::RISK_MEDIUM, self::OFF, self::WRITE],
        'overrides'   => [self::RISK_MEDIUM, self::OFF, self::MODIFY],
        'redirects'   => [self::RISK_MEDIUM, self::OFF, self::MODIFY],
        'tasks'       => [self::RISK_MEDIUM, self::OFF, self::WRITE],
        // High risk
        'users'       => [self::RISK_HIGH, self::OFF, self::MODIFY],
        'config'      => [self::RISK_HIGH, self::OFF, self::WRITE],
        'maintenance' => [self::RISK_HIGH, self::OFF, self::WRITE],
        'updates'     => [self::RISK_HIGH, self::OFF, self::WRITE],
        'installer'   => [self::RISK_HIGH, self::OFF, self::MODIFY],
        'coreupdate'  => [self::RISK_HIGH, self::OFF, self::WRITE],
        // Critical risk
        'php'         => [self::RISK_CRITICAL, self::OFF, self::MODIFY],
        'wholesite'   => [self::RISK_CRITICAL, self::OFF, self::MODIFY],
        'database'    => [self::RISK_CRITICAL, self::OFF, self::MODIFY],
        'console'     => [self::RISK_CRITICAL, self::OFF, self::WRITE],
    ];

    public static function exists(string $key): bool
    {
        return isset(self::DEFINITIONS[$key]);
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::DEFINITIONS);
    }

    public static function risk(string $key): string
    {
        return self::DEFINITIONS[$key][0] ?? self::RISK_CRITICAL;
    }

    public static function defaultMode(string $key): int
    {
        return self::DEFINITIONS[$key][1] ?? self::OFF;
    }

    public static function maxMode(string $key): int
    {
        return self::DEFINITIONS[$key][2] ?? self::OFF;
    }

    public static function isCritical(string $key): bool
    {
        return self::risk($key) === self::RISK_CRITICAL;
    }

    /**
     * Default positions after installation (for Super Users).
     *
     * @return array<string, array{mode: int, groups: list<int>}>
     */
    public static function defaults(): array
    {
        $out = [];

        foreach (self::DEFINITIONS as $key => $def) {
            $out[$key] = ['mode' => $def[1], 'groups' => self::DEFAULT_GROUPS];
        }

        return $out;
    }

    public static function clampMode(string $key, int $mode): int
    {
        return max(self::OFF, min($mode, self::maxMode($key)));
    }

    public static function modeName(int $mode): string
    {
        return match ($mode) {
            self::MODIFY => 'modify',
            self::WRITE  => 'write',
            self::READ   => 'read_only',
            default      => 'off',
        };
    }

    public static function modeFromName(string|int $name): int
    {
        if (\is_int($name) || ctype_digit($name)) {
            return max(self::OFF, min((int) $name, self::MODIFY));
        }

        // "read_write" is the name of the highest position before 0.9.0, which allowed deleting too
        return match ($name) {
            'modify', 'read_write', 'rw' => self::MODIFY,
            'write'                      => self::WRITE,
            'read_only', 'read', 'ro'    => self::READ,
            default                      => self::OFF,
        };
    }

    /**
     * Permissions that need a Super User's password to turn on, raise or widen: the Critical ones, and those that
     * can install code or replace Joomla, change accounts or change the site's configuration.
     */
    public const PASSWORD = ['installer', 'coreupdate', 'users', 'config'];

    public static function needsPassword(string $key): bool
    {
        return !self::exists($key) || self::isCritical($key) || \in_array($key, self::PASSWORD, true);
    }

    /** How strict an approval setting is: the higher, the more changes wait for an approval */
    public static function approvalRank(string $approval): int
    {
        return [self::APPROVAL_NONE => 0, self::APPROVAL_DEFAULT => 1, self::APPROVAL_ALWAYS => 2][$approval] ?? 1;
    }

    /** Whether "no approval" may be chosen for a permission */
    public static function approvalLocked(string $key): bool
    {
        return !self::exists($key) || self::isCritical($key) || \in_array($key, self::APPROVAL_LOCKED, true);
    }

    /** An approval setting as stored: unknown values, and "none" where it may not be chosen, become the default */
    public static function clampApproval(string $key, string $approval): string
    {
        return match (true) {
            $approval === self::APPROVAL_ALWAYS                                  => self::APPROVAL_ALWAYS,
            $approval === self::APPROVAL_NONE && !self::approvalLocked($key)     => self::APPROVAL_NONE,
            default                                                              => self::APPROVAL_DEFAULT,
        };
    }
}
