<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Security;

\defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;

/**
 * The secrets this site holds, by value: the passwords and keys of configuration.php and the secret settings of
 * extensions, modules, menu items, template styles, scheduled tasks and mail templates.
 *
 * The other masks work by name ("the setting called password"). This one is the last line behind them: whatever
 * tool produced a response, and however the value got there (a copy of configuration.php, a line of a log file, a
 * database query that renamed the column), a known secret is replaced by "[secret]" before the response leaves.
 * It also catches the value written backwards, in another letter case, and as hexadecimal.
 */
final class SecretValues
{
    public const PLACEHOLDER = '[secret]';

    /** Shorter values are left alone: a three-letter password would blank out half of every page */
    public const MIN_LENGTH = 8;

    /** The most values that are tracked */
    public const MAX_VALUES = 3000;

    /** A property of a configuration file: groups "pre" (up to the value), "k" (name), "q" (quote) and "v" (value) */
    public const PROPERTY = '/(?<pre>(?:public|var|protected|private)\s+(?:\??[\w\\\\]+\s+)?\$(?<k>\w+)\s*=\s*)(?<q>[\'"])(?<v>(?:(?!\k<q>)[^\\\\]|\\\\.)*)\k<q>\s*;/s';

    /** The most values taken from one table: a table filled with made-up "secrets" cannot push the others out */
    public const MAX_PER_TABLE = 500;

    /** Tables with settings stored as JSON: table => column */
    private const SETTINGS = [
        '#__extensions'      => 'params',
        '#__modules'         => 'params',
        '#__menu'            => 'params',
        '#__template_styles' => 'params',
        '#__scheduler_tasks' => 'params',
        '#__mail_templates'  => 'params',
    ];

    /** Words a row of settings must contain before it is looked at (keeps large menu tables cheap) */
    private const NEEDLES = ['pass', 'pwd', 'secret', 'token', 'key', 'licen', 'auth', 'credential', 'dlid', 'download', 'salt',
        'bearer', 'dsn', 'connection', 'webhook', 'pin', '_iv'];

    /** @var list<string>|null  Longest first, so a secret that contains another is replaced whole */
    private ?array $values = null;

    /** @var list<string>|null  The values and their other spellings */
    private ?array $needles = null;

    public function __construct(private readonly string $root, private readonly ?DatabaseInterface $db = null)
    {
    }

    /**
     * @param  list<string>  $values
     */
    public static function of(array $values): self
    {
        $self         = new self('');
        $self->values = self::normalise($values, []);

        return $self;
    }

    /**
     * @return list<string>
     */
    public function values(): array
    {
        if ($this->values === null) {
            $this->values = self::normalise($this->fromConfiguration(), $this->settingsValues());
        }

        return $this->values;
    }

    /** @var (\Closure(): ?list<string>)|null */
    private ?\Closure $cacheRead = null;

    /** @var (\Closure(list<string>): void)|null */
    private ?\Closure $cacheWrite = null;

    /**
     * Looking through the settings tables takes several full scans: the result can be kept for a few minutes.
     *
     * @param  \Closure(): ?list<string>     $read   The kept list, or null when there is none (or it is too old)
     * @param  \Closure(list<string>): void  $write
     */
    public function setCache(\Closure $read, \Closure $write): void
    {
        $this->cacheRead  = $read;
        $this->cacheWrite = $write;
    }

    /**
     * @return list<string>
     */
    private function settingsValues(): array
    {
        $kept = $this->cacheRead !== null ? ($this->cacheRead)() : null;

        if ($kept !== null) {
            return $kept;
        }

        $values = $this->fromSettings();

        if ($this->cacheWrite !== null) {
            ($this->cacheWrite)($values);
        }

        return $values;
    }

    /**
     * Replace every known secret in the texts of a response (keys are left as they are).
     */
    public function redact(mixed $data): mixed
    {
        if (\is_string($data)) {
            return $this->redactText($data);
        }

        if (\is_array($data)) {
            foreach ($data as $k => $v) {
                if (\is_string($v) || \is_array($v) || \is_object($v)) {
                    $data[$k] = $this->redact($v);
                }
            }

            return $data;
        }

        // Objects (a page layout, decoded JSON) are walked too, on a copy
        if ($data instanceof \stdClass) {
            $copy = clone $data;

            foreach (get_object_vars($data) as $k => $v) {
                $copy->{$k} = $this->redact($v);
            }

            return $copy;
        }

        if ($data instanceof \JsonSerializable) {
            return $this->redact($data->jsonSerialize());
        }

        if (\is_object($data) && !$data instanceof \Aboarken\Component\Sitemanager\Administrator\Service\BinaryResult) {
            return $this->redact(get_object_vars($data));
        }

        return $data;
    }

    public function redactText(string $text): string
    {
        if ($text === '') {
            return $text;
        }

        // Plain search and replace, not one large pattern: it has no size limit, works on any bytes, and cannot
        // fail and hand the text back as it was
        foreach (array_chunk($this->needles(), 500) as $chunk) {
            $text = str_ireplace($chunk, self::PLACEHOLDER, $text);
        }

        return $text;
    }

    /**
     * Whether a text (the content of a file about to be zipped, for example) holds a known secret.
     */
    public function contains(string $text): bool
    {
        return $text !== '' && $this->redactText($text) !== $text;
    }

    /**
     * Every secret with its other spellings: backwards, as hexadecimal, and as it stands inside JSON and PHP text.
     * Longest first, so a secret that contains another is replaced whole.
     *
     * @return list<string>
     */
    private function needles(): array
    {
        if ($this->needles === null) {
            $out = [];

            foreach ($this->values() as $v) {
                $out[$v] = true;
                $out[bin2hex($v)] = true;

                // Backwards, character by character (a byte-wise reverse would break letters outside ASCII)
                $chars = preg_split('//u', $v, -1, PREG_SPLIT_NO_EMPTY);
                $out[$chars === false ? strrev($v) : implode('', array_reverse($chars))] = true;

                foreach ([json_encode($v, JSON_UNESCAPED_UNICODE), json_encode($v)] as $json) {
                    if (\is_string($json) && \strlen($json) > 2) {
                        $out[substr($json, 1, -1)] = true;
                    }
                }

                $out[addcslashes($v, "'\\")] = true;

                // As it stands in an address, in HTML, in a dump of JSON text, and as base64
                $out[rawurlencode($v)] = true;
                $out[urlencode($v)] = true;
                $out[htmlspecialchars($v, ENT_QUOTES | ENT_HTML5)] = true;
                $out[htmlspecialchars($v, ENT_QUOTES)] = true;
                $out[base64_encode($v)] = true;

                if (\is_string($json = json_encode($v)) && \strlen($json) > 2) {
                    $out[addslashes(substr($json, 1, -1))] = true;
                }
            }

            $out = array_values(array_filter(array_map('strval', array_keys($out)), static fn ($n) => \strlen($n) >= self::MIN_LENGTH));
            usort($out, static fn ($a, $b) => \strlen($b) <=> \strlen($a));
            $this->needles = $out;
        }

        return $this->needles;
    }

    /**
     * @param  list<mixed>  $certain  Values that are secrets for sure (the passwords of configuration.php)
     * @param  list<mixed>  $likely   Values of settings whose name looks like a secret
     *
     * @return list<string>
     */
    private static function normalise(array $certain, array $likely): array
    {
        $out = [];

        foreach ($certain as $v) {
            if (\is_string($v) && \strlen($v) >= self::MIN_LENGTH && !self::isPlain($v)) {
                $out[$v] = $v;
            }
        }

        foreach ($likely as $v) {
            // A ceiling keeps a table filled with thousands of made-up "secrets" from slowing every response down
            if (\count($out) >= self::MAX_VALUES) {
                break;
            }

            if (\is_string($v) && \strlen($v) >= self::MIN_LENGTH && \strlen($v) <= 4096 && self::looksRandom($v)) {
                $out[$v] = $v;
            }
        }

        $out = array_values($out);
        usort($out, static fn ($a, $b) => \strlen($b) <=> \strlen($a));

        return $out;
    }

    /**
     * A setting called "sort_key" with the value "ordering" is not a secret, and replacing the word "ordering"
     * everywhere would wreck every response. Keys and passwords mix letters with digits or symbols; plain words,
     * names and numbers are left to the masks that work by name.
     */
    private static function looksRandom(string $v): bool
    {
        if (self::isPlain($v) || ctype_digit($v) || preg_match('/^[A-Za-z_. -]+$/', $v) === 1) {
            return false;
        }

        // Dates, colours, version numbers and dotted names ("com_content.article.5") are settings too
        if (preg_match('/^(\d{4}-\d{2}-\d{2}.*|#[0-9a-f]{3,8}|v?\d+(\.\d+)+|[a-z_]+(\.[a-z0-9_]+)+)$/i', $v) === 1) {
            return false;
        }

        return (preg_match('/\d/', $v) === 1 && preg_match('/[A-Za-z]/', $v) === 1) || preg_match('/[^A-Za-z0-9_. -]/', $v) === 1;
    }

    /**
     * Values that are settings, not secrets, although their name matched (a "token" switch set to "disabled").
     */
    private static function isPlain(string $v): bool
    {
        return preg_match('/^(true|false|disabled|enabled|inherit|default|required|optional|\d{1,7})$/i', $v) === 1;
    }

    /**
     * The secrets of configuration.php, read from the file itself.
     *
     * @return list<string>
     */
    private function fromConfiguration(): array
    {
        $file = $this->root . '/configuration.php';
        $php  = $this->root !== '' && is_file($file) ? (string) @file_get_contents($file) : '';
        $out  = [];

        foreach (self::properties($php) as $key => $value) {
            if (SecretMask::isSecretConfigKey($key) && $key !== 'dbsslkey') {
                $out[] = $value;
            }
        }

        return $out;
    }

    /**
     * The "public $name = 'value';" lines of a configuration file.
     *
     * @return array<string, string>
     */
    public static function properties(string $php): array
    {
        $out = [];

        // Line by line: one very long value cannot make the pattern give up on the whole file.
        // "public $name", the older "var $name" and typed properties ("public string $name"); the value is matched
        // with its escapes, so a value that ends in a backslash ('C:\\tmp\\') does not swallow the next line.
        foreach (preg_split('/\r\n|\n|\r/', $php) ?: [] as $line) {
            if (\strlen($line) > 65536 || !str_contains($line, '$')) {
                continue;
            }

            if (preg_match_all(self::PROPERTY, $line, $m, PREG_SET_ORDER)) {
                foreach ($m as $row) {
                    $out[$row['k']] = stripcslashes($row['v']);
                }
            }
        }

        return $out;
    }

    /**
     * The secret settings stored in the database.
     *
     * @return list<string>
     */
    private function fromSettings(): array
    {
        if ($this->db === null) {
            return [];
        }

        $out = [];
        $db  = $this->db;

        foreach (self::SETTINGS as $table => $column) {
            try {
                $query = $db->createQuery()->select($db->quoteName($column))->from($db->quoteName($table));
                $likes = [];

                foreach (self::NEEDLES as $needle) {
                    $likes[] = 'LOWER(' . $db->quoteName($column) . ') LIKE ' . $db->quote('%' . $needle . '%');
                }

                $rows = $db->setQuery($query->where('(' . implode(' OR ', $likes) . ')'))->loadColumn();
            } catch (\Throwable) {
                // A table that does not exist on this site
                continue;
            }

            $found = [];

            foreach ($rows as $json) {
                $settings = json_decode((string) $json, true);

                if (\is_array($settings)) {
                    self::collect($settings, $found);
                }
            }

            // Longest first: real keys are kept before short made-up ones when a table holds more than the ceiling
            $found = array_values(array_unique(array_filter($found, static fn ($v) => self::looksRandom($v))));
            usort($found, static fn ($a, $b) => \strlen($b) <=> \strlen($a));
            $out = array_merge($out, \array_slice($found, 0, self::MAX_PER_TABLE));
        }

        // The download keys of paid extensions ("dlid=...") stored with their update sites and pending updates
        foreach (['#__update_sites', '#__updates'] as $table) {
            try {
                $rows = $db->setQuery(
                    $db->createQuery()->select('DISTINCT ' . $db->quoteName('extra_query'))->from($db->quoteName($table))
                        ->where($db->quoteName('extra_query') . ' <> ' . $db->quote(''))
                )->loadColumn();
            } catch (\Throwable) {
                continue;
            }

            foreach (\array_slice($rows, 0, self::MAX_PER_TABLE) as $query) {
                parse_str((string) $query, $pairs);

                foreach ($pairs as $value) {
                    if (\is_string($value)) {
                        $out[] = $value;
                    }
                }
            }
        }

        return $out;
    }

    /**
     * @param  array<int|string, mixed>  $settings
     * @param  list<string>              $out
     */
    private static function collect(array $settings, array &$out, bool $secret = false): void
    {
        foreach ($settings as $key => $value) {
            $is = $secret || (!\is_int($key) && SecretMask::isSecretKey((string) $key));

            if (\is_array($value)) {
                self::collect($value, $out, $is);
            } elseif ($is && \is_string($value)) {
                $out[] = $value;
            }
        }
    }
}
