<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
 * Small translation helper that also works outside a running Joomla application (unit tests).
 */
final class Lang
{
    private static bool $loaded = false;

    public static function t(string $key, mixed ...$args): string
    {
        $text = $key;

        try {
            self::load();
            $text = $args ? Text::sprintf($key, ...$args) : Text::_($key);
        } catch (\Throwable) {
            if ($args) {
                $text = $key . ' (' . implode(', ', array_map(static fn ($a): string => \is_scalar($a) ? (string) $a : '', $args)) . ')';
            }
        }

        return $text;
    }

    /**
     * Translate a key, falling back to an English default when the key is not in the language files.
     */
    public static function tr(string $key, string $default): string
    {
        $text = self::t($key);

        return $text === $key ? $default : $text;
    }

    private static function load(): void
    {
        if (self::$loaded) {
            return;
        }

        self::$loaded = true;
        $lang         = Factory::getApplication()->getLanguage();
        $lang->load('com_sitemanager', JPATH_ADMINISTRATOR)
            || $lang->load('com_sitemanager', JPATH_ADMINISTRATOR . '/components/com_sitemanager');
    }
}
