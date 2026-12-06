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
 * Time source. Tests can freeze it.
 */
final class Clock
{
    private static ?int $frozen = null;

    public static function now(): int
    {
        return self::$frozen ?? time();
    }

    /** SQL datetime (UTC) */
    public static function sql(?int $ts = null): string
    {
        return gmdate('Y-m-d H:i:s', $ts ?? self::now());
    }

    public static function freeze(?int $ts): void
    {
        self::$frozen = $ts;
    }

    public static function fromSql(?string $value): int
    {
        if ($value === null || $value === '' || str_starts_with($value, '0000')) {
            return 0;
        }

        $ts = strtotime($value . ' UTC');

        return $ts === false ? 0 : $ts;
    }
}
