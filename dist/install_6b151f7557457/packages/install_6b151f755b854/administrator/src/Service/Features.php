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
 * The feature switchboard definitions: every feature, its risk and its default position.
 */
final class Features
{
    public const OFF   = 0;
    public const READ  = 1;
    public const WRITE = 2;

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
        'files'       => [self::RISK_MEDIUM, self::OFF, self::WRITE],
        'templates'   => [self::RISK_MEDIUM, self::OFF, self::WRITE],
        'content'     => [self::RISK_MEDIUM, self::OFF, self::WRITE],
        'menus'       => [self::RISK_MEDIUM, self::OFF, self::WRITE],
        'modules'     => [self::RISK_MEDIUM, self::OFF, self::WRITE],
        'pages'       => [self::RISK_MEDIUM, self::OFF, self::WRITE],
        'extensions'  => [self::RISK_MEDIUM, self::OFF, self::WRITE],
        'overrides'   => [self::RISK_MEDIUM, self::OFF, self::WRITE],
        'redirects'   => [self::RISK_MEDIUM, self::OFF, self::WRITE],
        'tasks'       => [self::RISK_MEDIUM, self::OFF, self::WRITE],
        // High risk
        'users'       => [self::RISK_HIGH, self::OFF, self::WRITE],
        'config'      => [self::RISK_HIGH, self::OFF, self::WRITE],
        'maintenance' => [self::RISK_HIGH, self::OFF, self::WRITE],
        'updates'     => [self::RISK_HIGH, self::OFF, self::WRITE],
        'installer'   => [self::RISK_HIGH, self::OFF, self::WRITE],
        'coreupdate'  => [self::RISK_HIGH, self::OFF, self::WRITE],
        // Critical risk
        'php'         => [self::RISK_CRITICAL, self::OFF, self::WRITE],
        'wholesite'   => [self::RISK_CRITICAL, self::OFF, self::WRITE],
        'database'    => [self::RISK_CRITICAL, self::OFF, self::WRITE],
        'console'     => [self::RISK_CRITICAL, self::OFF, self::WRITE],
    ];

    /**
     * Presets for the Features screen. null means "leave as it is".
     *
     * @var array<string, array<string, int>>
     */
    public const PRESETS = [
        'look' => [
            'siteinfo' => self::READ, 'health' => self::READ, 'cache' => self::READ,
            'files' => self::READ, 'templates' => self::READ, 'content' => self::READ, 'menus' => self::READ,
            'modules' => self::READ, 'pages' => self::READ, 'extensions' => self::READ, 'overrides' => self::READ,
            'redirects' => self::READ, 'tasks' => self::READ,
            'users' => self::OFF, 'config' => self::OFF, 'maintenance' => self::OFF, 'updates' => self::OFF,
            'installer' => self::OFF, 'coreupdate' => self::OFF,
            'php' => self::OFF, 'wholesite' => self::OFF, 'database' => self::OFF, 'console' => self::OFF,
        ],
        'editor' => [
            'siteinfo' => self::READ, 'health' => self::READ, 'cache' => self::WRITE,
            'files' => self::WRITE, 'templates' => self::OFF, 'content' => self::WRITE, 'menus' => self::WRITE,
            'modules' => self::WRITE, 'pages' => self::WRITE, 'extensions' => self::OFF, 'overrides' => self::OFF,
            'redirects' => self::OFF, 'tasks' => self::OFF,
            'users' => self::OFF, 'config' => self::OFF, 'maintenance' => self::OFF, 'updates' => self::OFF,
            'installer' => self::OFF, 'coreupdate' => self::OFF,
            'php' => self::OFF, 'wholesite' => self::OFF, 'database' => self::OFF, 'console' => self::OFF,
        ],
        'designer' => [
            'siteinfo' => self::READ, 'health' => self::READ, 'cache' => self::WRITE,
            'files' => self::WRITE, 'templates' => self::WRITE, 'content' => self::READ, 'menus' => self::READ,
            'modules' => self::READ, 'pages' => self::WRITE, 'extensions' => self::OFF, 'overrides' => self::OFF,
            'redirects' => self::OFF, 'tasks' => self::OFF,
            'users' => self::OFF, 'config' => self::OFF, 'maintenance' => self::OFF, 'updates' => self::OFF,
            'installer' => self::OFF, 'coreupdate' => self::OFF,
            'php' => self::OFF, 'wholesite' => self::OFF, 'database' => self::OFF, 'console' => self::OFF,
        ],
        'full' => [], // filled by full(): everything on its highest position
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
     * Default switchboard after installation.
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

    /**
     * @return array<string, int>
     */
    public static function preset(string $name): array
    {
        if ($name === 'full') {
            $out = [];

            foreach (self::DEFINITIONS as $key => $def) {
                $out[$key] = $def[2];
            }

            return $out;
        }

        return self::PRESETS[$name] ?? [];
    }

    public static function clampMode(string $key, int $mode): int
    {
        return max(self::OFF, min($mode, self::maxMode($key)));
    }

    public static function modeName(int $mode): string
    {
        return match ($mode) {
            self::WRITE => 'read_write',
            self::READ  => 'read_only',
            default     => 'off',
        };
    }

    public static function modeFromName(string|int $name): int
    {
        if (\is_int($name) || ctype_digit($name)) {
            return max(self::OFF, min((int) $name, self::WRITE));
        }

        return match ($name) {
            'read_write', 'write', 'rw' => self::WRITE,
            'read_only', 'read', 'ro'   => self::READ,
            default                     => self::OFF,
        };
    }
}
