<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Security;

\defined('_JEXEC') or die;

/**
 * Hides secrets (licence keys, API keys, passwords, tokens) in the settings of templates, extensions, modules,
 * menu items and tasks. A masked value that is sent back in an update means "leave it as it is".
 */
final class SecretMask
{
    public const MASK = '********';

    /** Keys whose content holds settings: secrets are looked for below these */
    private const CONTAINERS = ['params', 'attribs', 'changes', 'would_create', 'would_change'];

    /** Keys whose content is never touched (page layouts, file and article text) */
    private const SKIP = ['content', 'diff', 'introtext', 'fulltext', 'articletext'];

    private const PATTERN = '/(password|passwd|passphrase|pass$|secret|token|licen[sc]e|api_?key|private_?key|_key$|^key$|dlid|download_?id|credential|authori[sz]ation|_auth$|^auth$)/i';

    public static function isSecretKey(string $key): bool
    {
        // Change lists name nested settings as "params.name"
        $pos = strrpos($key, '.');
        $key = $pos === false ? $key : substr($key, $pos + 1);

        return preg_match(self::PATTERN, $key) === 1;
    }

    public static function isMask(mixed $value): bool
    {
        return $value === self::MASK || $value === '***';
    }

    /**
     * Mask the secrets in the data of a response.
     */
    public static function mask(mixed $data, bool $inSettings = false): mixed
    {
        if (!\is_array($data)) {
            return $data;
        }

        foreach ($data as $key => $value) {
            $name = (string) $key;

            if (\in_array($name, self::SKIP, true)) {
                continue;
            }

            $settings = $inSettings || \in_array($name, self::CONTAINERS, true);

            if ($settings && !\is_int($key) && self::isSecretKey($name)) {
                $data[$key] = self::hide($value);
            } elseif (\is_array($value)) {
                $data[$key] = self::mask($value, $settings);
            } elseif (\is_string($value) && $name === 'params' && str_starts_with(ltrim($value), '{')) {
                // Settings stored as JSON text (for example a database row)
                $decoded = json_decode($value, true);

                if (\is_array($decoded)) {
                    $data[$key] = json_encode(self::mask($decoded, true), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                }
            }
        }

        return $data;
    }

    /**
     * Put the stored value back wherever an update carries a masked one.
     *
     * @param  array<int|string, mixed>  $changes
     * @param  array<int|string, mixed>  $stored
     *
     * @return array<int|string, mixed>
     */
    public static function restore(array $changes, array $stored): array
    {
        foreach ($changes as $key => $value) {
            if (\is_array($value)) {
                $changes[$key] = self::restore($value, \is_array($stored[$key] ?? null) ? $stored[$key] : []);
            } elseif (self::isMask($value) && self::isSecretKey((string) $key)) {
                if (\array_key_exists($key, $stored)) {
                    $changes[$key] = $stored[$key];
                } else {
                    unset($changes[$key]);
                }
            }
        }

        return $changes;
    }

    private static function hide(mixed $value): mixed
    {
        if (\is_array($value)) {
            // A change entry {from, to} or a group of secret values
            return array_map(static fn ($v) => self::hide($v), $value);
        }

        return ($value === null || $value === '' || \is_bool($value)) ? $value : self::MASK;
    }
}
