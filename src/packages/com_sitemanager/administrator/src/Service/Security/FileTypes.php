<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Security;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;

/**
 * File type rules: which extensions may be read and written, real content type (MIME) checks and size limits.
 */
final class FileTypes
{
    /**
     * PHP-type files: only with the "PHP files" feature on. XML is one of them: Joomla's forms and manifests are XML,
     * and a form field can name a PHP function to call or a database query to run.
     */
    public const PHP_TYPES = ['php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php6', 'php7', 'php8', 'pht', 'phps', 'inc', 'ini', 'xml'];

    /** Programs: never, whatever the settings say. */
    public const PROGRAM_TYPES = [
        'exe', 'com', 'bat', 'cmd', 'sh', 'bash', 'zsh', 'csh', 'ksh', 'cgi', 'pl', 'pm', 'py', 'pyc', 'rb', 'msi', 'dll', 'so',
        'dylib', 'bin', 'run', 'app', 'jar', 'ps1', 'psm1', 'vbs', 'vbe', 'wsf', 'scr', 'jsp', 'jspx', 'asp', 'aspx', 'asa',
        'asax', 'ascx', 'ashx', 'asmx', 'cer', 'shtml', 'shtm', 'stm', 'htr', 'lua', 'swf', 'reg', 'hta', 'cpl', 'msc', 'lnk',
        'deb', 'rpm', 'apk', 'elf', 'out', 'fcgi',
    ];

    /** Plain-text types that may be edited as text. */
    public const TEXT_TYPES = ['css', 'scss', 'sass', 'less', 'js', 'mjs', 'json', 'txt', 'md', 'html', 'htm', 'svg', 'csv', 'map', 'ts', 'yml', 'yaml', 'tpl', 'twig'];

    /** Types that use the larger size limit. */
    public const LARGE_TYPES = ['mp4', 'webm', 'mp3', 'ogg', 'wav', 'mov', 'zip', 'pdf'];

    /** Expected real content types per extension. */
    private const MIME = [
        'jpg'   => ['image/jpeg'],
        'jpeg'  => ['image/jpeg'],
        'png'   => ['image/png'],
        'gif'   => ['image/gif'],
        'webp'  => ['image/webp'],
        'avif'  => ['image/avif', 'application/octet-stream'],
        'ico'   => ['image/vnd.microsoft.icon', 'image/x-icon', 'image/ico', 'application/octet-stream'],
        'svg'   => ['image/svg+xml', 'text/xml', 'application/xml', 'text/plain', 'text/html'],
        'mp4'   => ['video/mp4', 'application/mp4'],
        'webm'  => ['video/webm', 'audio/webm'],
        'mp3'   => ['audio/mpeg', 'audio/mp3', 'application/octet-stream'],
        'pdf'   => ['application/pdf'],
        'woff'  => ['font/woff', 'application/font-woff', 'application/octet-stream'],
        'woff2' => ['font/woff2', 'application/octet-stream'],
        'ttf'   => ['font/ttf', 'font/sfnt', 'application/x-font-ttf', 'application/font-sfnt', 'application/octet-stream'],
        'otf'   => ['font/otf', 'font/sfnt', 'application/vnd.ms-opentype', 'application/font-sfnt', 'application/octet-stream'],
        'zip'   => ['application/zip', 'application/x-zip-compressed'],
    ];

    /** Names that are never written, whatever the switches say. */
    public const NEVER_WRITE_NAMES = ['configuration.php', '.htaccess', 'web.config', '.user.ini', 'php.ini', '.htpasswd', 'sitemanager.stop'];

    /**
     * @param  list<string>  $allowed  Allowed extensions from the settings
     */
    public function __construct(private readonly array $allowed, private readonly int $maxText, private readonly int $maxLarge)
    {
    }

    public static function extension(string $name): string
    {
        $base = basename(str_replace('\\', '/', $name));
        $pos  = strrpos($base, '.');

        return $pos === false ? '' : strtolower(substr($base, $pos + 1));
    }

    /**
     * A web page or a script: a browser runs it with the visitor's login when it is opened from, or loaded by, this
     * site. Pages and scripts belong to templates; in the media folders they are not written.
     */
    public static function isPage(string $name): bool
    {
        return \in_array(self::extension($name), ['html', 'htm', 'xhtml', 'xht', 'shtml', 'js', 'mjs'], true);
    }

    public static function isPhpType(string $name): bool
    {
        return \in_array(self::extension($name), self::PHP_TYPES, true);
    }

    /**
     * True when any dot-separated part of the name is a PHP or program type, e.g. "shell.php.jpg".
     *
     * @param  list<string>  $types
     */
    private static function hasHiddenType(string $name, array $types): bool
    {
        $parts = explode('.', strtolower(basename(str_replace('\\', '/', $name))));
        array_shift($parts);
        array_pop($parts);

        return array_intersect($parts, $types) !== [];
    }

    /**
     * Throws when a file with this name may not be handled at all.
     *
     * @param  bool  $phpAllowed  The "PHP files" feature allows the requested access
     */
    public function assertAllowedName(string $name, bool $phpAllowed): void
    {
        $base = strtolower(basename(str_replace('\\', '/', $name)));
        $ext  = self::extension($base);

        if ($base === '' || $base === '.' || $base === '..') {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_PATH_INVALID');
        }

        if (\in_array($ext, self::PROGRAM_TYPES, true) || self::hasHiddenType($base, self::PROGRAM_TYPES)) {
            throw new ApiException(415, 'type_never', Lang::t('COM_SITEMANAGER_ERR_TYPE_NEVER', $ext));
        }

        if (\in_array($ext, self::PHP_TYPES, true) || self::hasHiddenType($base, self::PHP_TYPES)) {
            if (!$phpAllowed) {
                throw new ApiException(415, 'type_php', Lang::t('COM_SITEMANAGER_ERR_TYPE_PHP'));
            }

            return;
        }

        if (!\in_array($ext, $this->allowed, true)) {
            throw new ApiException(415, 'type_not_allowed', Lang::t('COM_SITEMANAGER_ERR_TYPE_NOT_ALLOWED', $ext === '' ? '-' : $ext));
        }
    }

    /**
     * Files that exist to hold credentials (Composer's auth.json, Google service accounts, another system's
     * configuration): never read, searched or zipped, whatever the permission.
     */
    public static function isCredentialsFile(string $name): bool
    {
        $base = strtolower(basename(str_replace('\\', '/', $name)));
        // A backup or a renamed copy is still the same file: "auth.json.bak", "wp-config.php.old", "id_rsa~"
        $base = (string) preg_replace('/(\.(bak|old|orig|save|backup|copy|tmp|txt|\d+)|~)+$/', '', $base);

        return preg_match('/^(auth\.json|credentials?(\.[a-z0-9_-]+)?(\.json)?|secrets?(\.[a-z0-9_-]+)?\.(json|ya?ml|php|txt)|secrets?|client_secret.*\.json'
            . '|service[-_]?account.*\.json|firebase-adminsdk.*\.json|wp-config(-sample)?\.php|config\.inc\.php|\.env(\..*)?|.+\.env|\.npmrc|\.netrc|\.pypirc'
            . '|\.git-credentials|\.my\.cnf|\.pgpass|id_(rsa|dsa|ecdsa|ed25519)(\.pub)?)$/', $base) === 1;
    }

    public static function isNeverWritable(string $name): bool
    {
        return \in_array(strtolower(basename(str_replace('\\', '/', $name))), self::NEVER_WRITE_NAMES, true);
    }

    public static function isText(string $name): bool
    {
        $ext = self::extension($name);

        return \in_array($ext, self::TEXT_TYPES, true) || \in_array($ext, self::PHP_TYPES, true);
    }

    /**
     * Size limit for a file name, never above the server's upload limit.
     */
    public function maxBytes(string $name): int
    {
        $limit = \in_array(self::extension($name), self::LARGE_TYPES, true) ? $this->maxLarge : $this->maxText;

        return min($limit, self::serverLimit());
    }

    public static function serverLimit(): int
    {
        $limits = [];

        foreach (['upload_max_filesize', 'post_max_size'] as $key) {
            $bytes = self::iniBytes((string) \ini_get($key));

            if ($bytes > 0) {
                $limits[] = $bytes;
            }
        }

        return $limits ? min($limits) : PHP_INT_MAX;
    }

    public static function iniBytes(string $value): int
    {
        $value = trim($value, " \f\n\r\t\v\0");

        if ($value === '' || $value === '-1') {
            return 0;
        }

        $num  = (float) $value;
        $unit = strtolower(substr($value, -1));

        return (int) match ($unit) {
            'g'     => $num * 1073741824,
            'm'     => $num * 1048576,
            'k'     => $num * 1024,
            default => $num,
        };
    }

    public function assertSize(string $name, int $bytes): void
    {
        $max = $this->maxBytes($name);

        if ($bytes > $max) {
            throw new ApiException(413, 'too_large', Lang::t('COM_SITEMANAGER_ERR_TOO_LARGE', round($max / 1048576, 1)));
        }
    }

    /**
     * Check the real content type of the data against the file extension.
     */
    public function assertContent(string $name, string $data): void
    {
        $ext = self::extension($name);

        if ($data === '') {
            return;
        }

        $mime = self::detectMime($data);

        // PHP code is never accepted in a non-PHP file
        if (!\in_array($ext, self::PHP_TYPES, true)) {
            if (\in_array($mime, ['text/x-php', 'application/x-php', 'application/x-httpd-php'], true)) {
                throw new ApiException(415, 'mime_mismatch', Lang::t('COM_SITEMANAGER_ERR_MIME', $mime, $ext));
            }

            // Also inside text files (a stylesheet or a picture with PHP code runs as soon as something includes it)
            if (preg_match('/<\?(php|=)/i', $data) || !\in_array($ext, self::TEXT_TYPES, true) && preg_match('/<\?\s/', $data)) {
                throw new ApiException(415, 'mime_mismatch', Lang::t('COM_SITEMANAGER_ERR_MIME', 'php', $ext));
            }
        }

        // Executable formats are never accepted
        if (preg_match('/^(MZ|\x7FELF|\xCA\xFE\xBA\xBE|\xCF\xFA\xED\xFE|#!)/', $data)) {
            throw new ApiException(415, 'mime_mismatch', Lang::t('COM_SITEMANAGER_ERR_MIME', $mime, $ext));
        }

        if (isset(self::MIME[$ext])) {
            if (!\in_array($mime, self::MIME[$ext], true)) {
                throw new ApiException(415, 'mime_mismatch', Lang::t('COM_SITEMANAGER_ERR_MIME', $mime, $ext));
            }

            return;
        }

        if (\in_array($ext, self::TEXT_TYPES, true) || \in_array($ext, self::PHP_TYPES, true)) {
            // Text files never contain control bytes (older files may be in another encoding than UTF-8, that is fine).
            // Very short files are reported as application/octet-stream by finfo.
            $looksText = !preg_match('/[\x00-\x08\x0E-\x1A\x1C-\x1F]/', $data);

            if (!$looksText || !(self::isTextMime($mime) || $mime === 'application/octet-stream')) {
                throw new ApiException(415, 'mime_mismatch', Lang::t('COM_SITEMANAGER_ERR_MIME', $mime, $ext));
            }
        }
    }

    public static function detectMime(string $data): string
    {
        if (class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime  = $finfo->buffer($data);

            if (\is_string($mime) && $mime !== '') {
                return strtolower($mime);
            }
        }

        // Minimal fallback when fileinfo is missing
        return match (true) {
            str_starts_with($data, "\xFF\xD8\xFF")          => 'image/jpeg',
            str_starts_with($data, "\x89PNG")                => 'image/png',
            str_starts_with($data, 'GIF8')                   => 'image/gif',
            str_starts_with($data, '%PDF')                   => 'application/pdf',
            str_starts_with($data, "PK\x03\x04")             => 'application/zip',
            str_starts_with($data, 'RIFF') && substr($data, 8, 4) === 'WEBP' => 'image/webp',
            (bool) preg_match('/^\s*<\?php/i', $data)        => 'text/x-php',
            !preg_match('/[\x00-\x08\x0E-\x1F]/', $data)     => 'text/plain',
            default                                          => 'application/octet-stream',
        };
    }

    private static function isTextMime(string $mime): bool
    {
        return str_starts_with($mime, 'text/')
            || \in_array($mime, ['application/json', 'application/xml', 'application/javascript', 'application/x-javascript', 'image/svg+xml', 'inode/x-empty', 'application/x-empty', 'application/x-wine-extension-ini', 'application/x-php', 'application/x-httpd-php', 'application/x-ndjson', 'application/ld+json'], true);
    }
}
