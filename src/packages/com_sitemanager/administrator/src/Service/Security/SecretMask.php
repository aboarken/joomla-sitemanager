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
        . '|_key$|^key$|_auth$|^auth$|(^|_)pin$|(^|_)iv$|(^|_)(sid|cert|certificate|signature)$|^otpkey$|^otep$|^extra_query$)/i';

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
        // Log lines are short; a line of many kilobytes is cut before the patterns run on it
        if (\strlen($line) > 8000) {
            $line = substr($line, 0, 8000) . ' [line shortened]';
        }

        $original = $line;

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
        // "Authorization: Token abc…" with any scheme word, cookies, and headers named like a key
        $line = (string) preg_replace('/\b((?:proxy-)?authorization["\']?\s*(?:=>|=|:)\s*["\']?[A-Za-z][\w-]*\s+)(?!\[secret\])[^\s"\',;]+/i', '$1[secret]', $line);
        $line = (string) preg_replace('/\b((?:set-)?cookie|x-[a-z-]*(?:auth|token|key|secret)[a-z-]*)(\s*:\s*)[^\r\n]+/i', '$1$2[secret]', $line);
        // A password passed straight to a function
        $line = (string) preg_replace_callback(
            '/\b(password_verify|password_hash|mysqli_connect|mysqli_real_connect|->login|->connect|->authenticate)(\s*\()([^\n)]{0,2000})\)/i',
            static fn ($m) => $m[1] . $m[2] . preg_replace('/\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*"/', "'...'", $m[3]) . ')',
            $line
        );

        $line = preg_replace(
            '/\b((?:[a-z0-9_]*(?:password|passwd|passphrase|passcode|secret|token|api[_-]?key|auth[_-]?key|private[_-]?key|credential)[a-z0-9_]*|pwd|pass|authorization|key))(["\']?\s*(?:=>|=|:)\s*)("[^"]*"|\'[^\']*\'|[^\s,;)\]}]+)/i',
            '$1$2[secret]',
            $line
        );

        // A pattern that gave up (a line of many kilobytes) must not let the line through as it was
        return $line === null || ($line === '' && $original !== '') ? '[line removed: too long to check for secrets]' : $line;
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
        // Plain objects (a page layout, decoded JSON) are walked like arrays, on a copy
        if ($data instanceof \stdClass) {
            $copy = clone $data;

            foreach (self::mask(get_object_vars($data), $inSettings) as $k => $v) {
                $copy->{$k} = $v;
            }

            return $copy;
        }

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
            } elseif (\is_array($value) || $value instanceof \stdClass) {
                $data[$key] = self::mask($value, $settings);
            } elseif (\is_string($value) && $name === 'params' && str_starts_with(ltrim($value, " \f\n\r\t\v\0"), '{')) {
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
        '/(?<pre>(?<![\w$\'"])\$?(?<k>[A-Za-z_]\w*)\s*(?<![=!<>])=(?![=>])\s*)(?<q>[\'"])(?<v>(?:[^\'"\s\\\\]|\\\\.){6,})\k<q>/',
        // 'password' => '...'
        '/(?<pre>[\'"](?<k>[\w.-]+)[\'"]\s*=>\s*)(?<q>[\'"])(?<v>(?:[^\'"\s\\\\]|\\\\.){6,})\k<q>/',
        // define('DB_PASSWORD', '...')
        '/(?<pre>\bdefine\s*\(\s*[\'"](?<k>\w+)[\'"]\s*,\s*)(?<q>[\'"])(?<v>(?:[^\'"\s\\\\]|\\\\.){6,})\k<q>/i',
        // $settings['api_key'] = '...'
        '/(?<pre>\[\s*[\'"](?<k>[\w.-]+)[\'"]\s*\]\s*(?<![=!<>])=(?![=>])\s*)(?<q>[\'"])(?<v>(?:[^\'"\s\\\\]|\\\\.){6,})\k<q>/',
        // "api_key": "..."
        '/(?<pre>[\'"](?<k>[\w.-]+)[\'"]\s*:\s*)(?<q>[\'"])(?<v>(?:[^\'"\s\\\\]|\\\\.){6,})\k<q>/',
    ];

    public const CODE_MASK = '[secret]';

    /** Shown in place of a file or a line that could not be checked */
    public const UNCHECKED = '[not shown: this content could not be checked for secrets]';

    /** YAML with a quoted value: password: "abc123" */
    private const YAML_QUOTED = '/^(?<pre>[ \t-]{0,200}(?<k>[\w.-]+)[ \t]{0,50}:[ \t]{1,50})(?<q>[\'"])(?<v>(?:[^\'"\s\\\\]|\\\\.){6,})\k<q>/m';

    /** Unquoted YAML: "api_key: abc123" on a line of its own */
    private const YAML_PATTERN = '/^(?<pre>[ \t-]{0,200}(?<k>[\w.-]+)[ \t]{0,50}:[ \t]{1,50})(?<q>)(?<v>\[secret\]|(?![\'"|>&*!\[{])[^\s#]{6,})(?=[ \t]{0,200}(?:#[^\n]*)?\r?$)/m';

    /**
     * A name in a code or data file that holds a secret. Narrower than for settings: "license" is the licence of a
     * package there ("GPL-2.0-or-later"), and a bare "key" is the key of a list.
     */
    public static function isSecretCodeKey(string $key): bool
    {
        if (preg_match('/^(licen[sc]e|key|_key)$/i', $key) === 1) {
            return false;
        }

        return self::isSecretKey($key);
    }

    /**
     * Hide the passwords and keys written into a PHP, JSON or YAML file.
     */
    public static function maskCode(string $text, bool $yaml = false): string
    {
        foreach (self::codePatterns($yaml) as $pattern) {
            $text = preg_replace_callback(
                $pattern,
                static fn ($m) => self::isSecretCodeKey($m['k']) ? $m['pre'] . $m['q'] . self::CODE_MASK . $m['q'] : $m[0],
                $text
            );

            // A pattern that gave up must not hand the file back as it was
            if ($text === null) {
                return self::UNCHECKED;
            }
        }

        return $text;
    }

    /**
     * Private keys in PEM form, in any text.
     */
    public static function maskPrivateKeys(string $text): string
    {
        if (!str_contains($text, 'PRIVATE KEY-----')) {
            return $text;
        }

        return preg_replace('/-----BEGIN ([A-Z0-9 ]*)PRIVATE KEY-----.*?-----END \1PRIVATE KEY-----/s', self::CODE_MASK, $text) ?? self::UNCHECKED;
    }

    /**
     * Put the hidden values of maskCode() back into a file that is being saved: each "[secret]" takes the value the
     * same name had, in the same order, in the stored file. A name that now appears a different number of times
     * (a line was added or removed) is left alone: guessing which value belongs where could put a secret in the
     * wrong place.
     */
    public static function restoreCode(string $new, string $stored, bool $yaml = false): string
    {
        foreach (self::codePatterns($yaml) as $pattern) {
            $originals = [];
            $count     = [];

            if (preg_match_all($pattern, $stored, $all, PREG_SET_ORDER)) {
                foreach ($all as $m) {
                    if (self::isSecretCodeKey($m['k'])) {
                        $originals[$m['k']][] = $m['v'];
                    }
                }
            }

            if (preg_match_all($pattern, $new, $all, PREG_SET_ORDER)) {
                foreach ($all as $m) {
                    if (self::isSecretCodeKey($m['k'])) {
                        $count[$m['k']] = ($count[$m['k']] ?? 0) + 1;
                    }
                }
            }

            $seen = [];
            $new  = preg_replace_callback($pattern, static function ($m) use (&$seen, $originals, $count) {
                if (!self::isSecretCodeKey($m['k'])) {
                    return $m[0];
                }

                $n = $seen[$m['k']] = ($seen[$m['k']] ?? -1) + 1;

                if ($m['v'] !== self::CODE_MASK || !isset($originals[$m['k']][$n]) || \count($originals[$m['k']]) !== ($count[$m['k']] ?? 0)) {
                    return $m[0];
                }

                return $m['pre'] . $m['q'] . $originals[$m['k']][$n] . $m['q'];
            }, $new) ?? $new;
        }

        return $new;
    }

    /**
     * @return list<string>
     */
    private static function codePatterns(bool $yaml): array
    {
        return $yaml ? array_merge(self::CODE_PATTERNS, [self::YAML_QUOTED, self::YAML_PATTERN]) : self::CODE_PATTERNS;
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
