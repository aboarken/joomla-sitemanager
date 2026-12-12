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

    private const PATTERN = '/(password|passwd|passphrase|passcode|(?<!by)pass$|pwd$|secret|token|bearer|licen[sc]e|credential|authori[sz]ation'
        . '|salt$|^dsn$|_dsn$|connection_?string|webhook|dlid|download_?id'
        . '|(api|auth|app|access|private|secret|consumer|client|encryption|encrypt|signing|master|server|hmac|crypt)_?key$'
        . '|_key$|^key$|_auth$|^auth$|(^|_)pin$|(^|_)iv$)/i';

    /** Settings of the Global Configuration (configuration.php) that are secrets whatever their name says */
    public const CONFIG_KEYS = ['password', 'secret', 'smtppass', 'proxy_pass', 'redis_server_auth', 'session_redis_server_auth',
        'memcached_server_auth', 'dbsslkey', 'smtp_oauth2_client_secret', 'smtp_oauth2_refresh_token', 'ftp_pass'];

    /**
     * A property of configuration.php that holds a secret: the known ones, and any whose name says so.
     */
    public static function isSecretConfigKey(string $key): bool
    {
        return \in_array(strtolower($key), self::CONFIG_KEYS, true) || self::isSecretKey($key);
    }

    /**
     * Take the secrets out of a line of a log file: "password=...", "token: ...", Bearer and Basic headers, and the
     * user and password inside an address.
     */
    public static function scrubLine(string $line): string
    {
        $line = (string) preg_replace('~([a-z][a-z0-9+.-]*://)[^\s/:@]+:[^\s/@]+@~i', '$1[secret]@', $line);
        // The arguments of a stack trace ("#0 file.php(12): connect('host', 'user', 'password')") can be anything
        $line = (string) preg_replace_callback(
            '/(#\d+\s[^\n]*?\):\s*[\w\\\\:>{}-]+\()([^\n]*?)(\)(?=\s*(?:#\d+\s|$)))/',
            static fn ($m) => $m[1] . preg_replace('/\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*"/', "'...'", $m[2]) . $m[3],
            $line
        );
        // The same when the trace has no file part ("#0 connect('host', 'user', 'password')")
        $line = (string) preg_replace_callback(
            '/(#\d+\s+[\w\\\\:>{}-]+\()([^\n]*?)(\)(?=\s*(?:#\d+\s|$)))/',
            static fn ($m) => $m[1] . preg_replace('/\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*"/', "'...'", $m[2]) . $m[3],
            $line
        );
        $line = (string) preg_replace('/\b(Bearer|Basic)\s+[A-Za-z0-9._~+\/=-]{8,}/i', '$1 [secret]', $line);

        return (string) preg_replace(
            '/\b((?:[a-z0-9_]*(?:password|passwd|passphrase|passcode|secret|token|api[_-]?key|auth[_-]?key|private[_-]?key|credential)[a-z0-9_]*|pwd|pass|authorization|key))(["\']?\s*(?:=>|=|:)\s*)("[^"]*"|\'[^\']*\'|[^\s,;)\]}]+)/i',
            '$1$2[secret]',
            $line
        );
    }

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

    /**
     * Ways a password or key is written into code and data files; in each, group "k" is the name and "v" the value.
     * Only quoted values of six or more characters without spaces count: that is what keys and passwords look like,
     * and it leaves sentences and labels alone.
     */
    private const CODE_PATTERNS = [
        // $apiSecret = '...';  public $password = "...";  const API_KEY = '...';
        '/(?<pre>(?<![\w$\'"])\$?(?<k>[A-Za-z_]\w*)\s*(?<![=!<>])=(?![=>])\s*)(?<q>[\'"])(?<v>[^\'"\s]{6,})\k<q>/',
        // 'password' => '...'
        '/(?<pre>[\'"](?<k>[\w.-]+)[\'"]\s*=>\s*)(?<q>[\'"])(?<v>[^\'"\s]{6,})\k<q>/',
        // define('DB_PASSWORD', '...')
        '/(?<pre>\bdefine\s*\(\s*[\'"](?<k>\w+)[\'"]\s*,\s*)(?<q>[\'"])(?<v>[^\'"\s]{6,})\k<q>/i',
        // $settings['api_key'] = '...'
        '/(?<pre>\[\s*[\'"](?<k>[\w.-]+)[\'"]\s*\]\s*(?<![=!<>])=(?![=>])\s*)(?<q>[\'"])(?<v>[^\'"\s]{6,})\k<q>/',
        // "api_key": "..."
        '/(?<pre>[\'"](?<k>[\w.-]+)[\'"]\s*:\s*)(?<q>[\'"])(?<v>[^\'"\s]{6,})\k<q>/',
    ];

    public const CODE_MASK = '[secret]';

    /**
     * Hide the passwords and keys written into a PHP, JSON or YAML file.
     */
    public static function maskCode(string $text): string
    {
        foreach (self::CODE_PATTERNS as $pattern) {
            $text = preg_replace_callback(
                $pattern,
                static fn ($m) => self::isSecretKey($m['k']) ? $m['pre'] . $m['q'] . self::CODE_MASK . $m['q'] : $m[0],
                $text
            ) ?? $text;
        }

        return $text;
    }

    /**
     * Put the hidden values of maskCode() back into a file that is being saved: each "[secret]" takes the value the
     * same name had, in the same order, in the stored file.
     */
    public static function restoreCode(string $new, string $stored): string
    {
        foreach (self::CODE_PATTERNS as $pattern) {
            $originals = [];

            if (preg_match_all($pattern, $stored, $all, PREG_SET_ORDER)) {
                foreach ($all as $m) {
                    if (self::isSecretKey($m['k'])) {
                        $originals[$m['k']][] = $m['v'];
                    }
                }
            }

            $seen = [];
            $new  = preg_replace_callback($pattern, static function ($m) use (&$seen, $originals) {
                if (!self::isSecretKey($m['k'])) {
                    return $m[0];
                }

                $n = $seen[$m['k']] = ($seen[$m['k']] ?? -1) + 1;

                if ($m['v'] !== self::CODE_MASK || !isset($originals[$m['k']][$n])) {
                    return $m[0];
                }

                return $m['pre'] . $m['q'] . $originals[$m['k']][$n] . $m['q'];
            }, $new) ?? $new;
        }

        return $new;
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
