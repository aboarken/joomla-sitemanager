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

    /** @var string|null  One pattern for all values and their other spellings */
    private ?string $pattern = null;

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
            $this->values = self::normalise($this->fromConfiguration(), $this->fromSettings());
        }

        return $this->values;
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
                if (\is_string($v) || \is_array($v)) {
                    $data[$k] = $this->redact($v);
                }
            }
        }

        return $data;
    }

    public function redactText(string $text): string
    {
        $pattern = $this->pattern();

        if ($pattern === '' || $text === '') {
            return $text;
        }

        $out = preg_replace($pattern, self::PLACEHOLDER, $text);

        // Not valid UTF-8 (a binary file): match bytes instead
        return $out ?? (string) (preg_replace(substr($pattern, 0, -1), self::PLACEHOLDER, $text) ?? $text);
    }

    /**
     * Whether a text (the content of a file about to be zipped, for example) holds a known secret.
     */
    public function contains(string $text): bool
    {
        return $text !== '' && $this->redactText($text) !== $text;
    }

    private function pattern(): string
    {
        if ($this->pattern === null) {
            $alts = [];

            foreach ($this->values() as $v) {
                $alts[] = preg_quote($v, '~');
                $alts[] = preg_quote(strrev($v), '~');
                $alts[] = bin2hex($v);

                // As it stands inside JSON text and inside a PHP string
                $json = substr((string) json_encode($v, JSON_UNESCAPED_UNICODE), 1, -1);

                if ($json !== $v) {
                    $alts[] = preg_quote($json, '~');
                }

                if (str_contains($v, "'") || str_contains($v, '\\')) {
                    $alts[] = preg_quote(addcslashes($v, "'\\"), '~');
                }
            }

            $this->pattern = $alts ? '~(?:' . implode('|', array_unique($alts)) . ')~iu' : '';
        }

        return $this->pattern;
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
            if (\is_string($v) && \strlen($v) >= self::MIN_LENGTH && self::looksRandom($v)) {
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

        return preg_match('/\d/', $v) === 1 || preg_match('/[^A-Za-z0-9_. -]/', $v) === 1;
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

        if (preg_match_all('/public\s+\$(\w+)\s*=\s*([\'"])(.*?)(?<!\\\\)\2\s*;/s', $php, $m, PREG_SET_ORDER)) {
            foreach ($m as $row) {
                $out[$row[1]] = stripcslashes($row[3]);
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

            foreach ($rows as $json) {
                $settings = json_decode((string) $json, true);

                if (\is_array($settings)) {
                    self::collect($settings, $out);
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
