<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\FileTypes;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\LockoutGuard;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\PathGuard;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\PhpLinter;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\ProtectedList;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SecretMask;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SecretValues;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SvgSanitizer;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\ZipInspector;

/**
 * Every file and folder action of features 4 (Media and files), 5 (Templates), 20 (PHP files) and 21 (Whole-site file
 * access) runs through this class, so every check runs in one place.
 */
class FileService
{
    public const MAX_LIST = 2000;

    public const MAX_SEARCH_RESULTS = 200;

    public function __construct(
        private readonly Services $services,
        private readonly string $root
    ) {
    }

    private function allows(Context $ctx, string $feature, int $mode): bool
    {
        return $this->services->gateway()->allows($ctx, $feature, $mode);
    }

    /**
     * PHP files may be handled in this folder: the PHP files permission is on and its "Limited to" folders reach it.
     */
    /**
     * @param  list<string>  $folders
     */
    private function phpOkAll(Context $ctx, int $mode, array $folders): bool
    {
        foreach ($folders as $f) {
            if (!$this->phpOk($ctx, $mode, $f)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The real path of $abs relative to the site root, after following symbolic links (for a path that does not
     * exist yet: of its nearest existing parent, plus the rest). Null when no link is involved or it cannot be told.
     */
    private function realRelative(PathGuard $guard, string $abs): ?string
    {
        $probe  = $abs;
        $suffix = '';

        while (!file_exists($probe)) {
            $parent = \dirname($probe);

            if ($parent === $probe) {
                return null;
            }

            $suffix = '/' . basename($probe) . $suffix;
            $probe  = $parent;
        }

        $real = realpath($probe);
        $root = $guard->root();

        if ($real === false) {
            return null;
        }

        $real = rtrim(str_replace('\\', '/', $real), '/') . $suffix;

        if ($real === $root) {
            return '';
        }

        // Outside the site root: PathGuard refuses it already
        return str_starts_with($real, $root . '/') ? substr($real, \strlen($root) + 1) : null;
    }

    private function phpOk(Context $ctx, int $mode, string $folder): bool
    {
        return $this->allows($ctx, 'php', $mode) && $this->services->gateway()->allowsItem($ctx, 'php', $mode, $folder);
    }

    public function types(): FileTypes
    {
        $s = $this->services->settings();

        return new FileTypes($s->fileTypes(), $s->maxTextBytes(), $s->maxLargeBytes());
    }

    /**
     * Areas a feature may use for this request.
     *
     * @return array<string, array<string, mixed>>
     */
    public function areasFor(Context $ctx, string $via, bool $write): array
    {
        $mode     = $write ? Features::WRITE : Features::READ;
        $withRoot = $this->allows($ctx, 'wholesite', $mode);
        $areas    = $this->services->areas()->all($withRoot);
        $out      = [];

        $gateway = $this->services->gateway();

        foreach ($areas as $id => $area) {
            if ($id === 'root' || \in_array($via, $area['features'], true)) {
                if ($via === 'php' && $area['kind'] !== 'template' && $id !== 'root') {
                    continue;
                }

                // The permission may be limited to chosen folders (Files) or templates (Templates)
                if ($id !== 'root' && $via === 'files' && !$gateway->allowsItem($ctx, 'files', $mode, $id)) {
                    continue;
                }

                if ($id !== 'root' && $via === 'templates' && !$gateway->allowsItem($ctx, 'templates', $mode, (string) ($area['template'] ?? ''))) {
                    continue;
                }

                $out[$id] = $area;
            }
        }

        return $out;
    }

    /**
     * The folder a path is in, as an item of the "Limited to" folders of PHP files and Whole-site file access:
     * the path itself for a folder, otherwise its parent; "/" for the main folder.
     */
    public static function folderOf(string $rel, bool $isDir): string
    {
        $rel = trim(str_replace('\\', '/', $rel), '/');

        if (!$isDir) {
            $rel = str_contains($rel, '/') ? substr($rel, 0, (int) strrpos($rel, '/')) : '';
        }

        return $rel === '' ? '/' : $rel;
    }

    /**
     * Listing, zipping or searching a whole tree from the main folder would reach folders that are not chosen:
     * refused while Whole-site file access is limited to chosen folders.
     *
     * @param  array{rel: string, area: string}  $loc
     */
    private function requireTree(Context $ctx, array $loc): void
    {
        if ($loc['area'] === 'root' && trim($loc['rel'], '/') === '') {
            $this->services->gateway()->requireItem($ctx, 'wholesite', Features::READ, '*', '/ (' . Lang::t('COM_SITEMANAGER_SCOPE_ALL_FOLDERS') . ')');
        }
    }

    /**
     * Resolve and check a path for an action.
     *
     * @param  string  $via    files | templates | php
     * @param  bool    $isDir  The path is (or will be) a folder
     *
     * @param  bool    $intoFolder  The folder itself stays: only files inside it change (unzip, restore)
     *
     * @return array{abs: string, rel: string, area: string, php: bool}
     */
    public function resolve(Context $ctx, string $path, string $via, bool $write, bool $isDir = false, bool $intoFolder = false): array
    {
        $areas = $this->areasFor($ctx, $via, $write);

        if (!$areas) {
            throw ApiException::forbidden('outside_areas', 'COM_SITEMANAGER_ERR_OUTSIDE_AREAS');
        }

        $guard = new PathGuard($this->root, $areas);
        $loc   = $guard->locate($path);
        $rel   = $loc['rel'];
        $lower = strtolower($rel);

        // Whole-site file access and PHP files may be limited to chosen folders ("/" = files in the main folder)
        $dir     = $isDir || ($rel !== '' && is_dir($this->root . '/' . $rel));
        $folder  = self::folderOf($rel, $dir);
        // A symbolic link already on the site may lead elsewhere: the folder it really leads to must be chosen too
        $real    = $this->realRelative($guard, $loc['abs']);
        $folders = array_values(array_unique([$folder, $real === null ? $folder : self::folderOf($real, $dir)]));

        foreach ($folders as $f) {
            if ($loc['area'] === 'root') {
                $this->services->gateway()->requireItem($ctx, 'wholesite', $write ? Features::WRITE : Features::READ, $f, $rel === '' ? '/' : $rel);
            }

            if ($via === 'php') {
                $this->services->gateway()->requireItem($ctx, 'php', $write ? Features::WRITE : Features::READ, $f, $rel === '' ? '/' : $rel);
            }
        }

        // PHP files and server configuration files exist only where the PHP files feature reaches:
        // the template folders, or the whole site when "Whole Joomla folder" is on as well.
        // A Whole-site access that is limited to chosen folders counts only inside those folders.
        $wholeHere = isset($areas['root']);

        foreach ($folders as $f) {
            $wholeHere = $wholeHere && $this->services->gateway()->allowsItem($ctx, 'wholesite', $write ? Features::WRITE : Features::READ, $f);
        }

        $phpHere = $wholeHere || \in_array('php', $areas[$loc['area']]['features'] ?? [], true);

        // Backups are never reachable through the file tools
        $backupDir = $this->services->backups()->dir();
        $realRoot  = $guard->root();

        if (str_starts_with($backupDir . '/', $realRoot . '/')) {
            $backupRel = strtolower(substr($backupDir, \strlen($realRoot) + 1));

            if ($lower === $backupRel || str_starts_with($lower, $backupRel . '/')) {
                throw ApiException::forbidden('outside_areas', 'COM_SITEMANAGER_ERR_OUTSIDE_AREAS');
            }
        }

        // The emergency stop file cannot be removed (or created) through the API
        if ($lower === 'sitemanager.stop') {
            throw ApiException::forbidden('never_write', 'COM_SITEMANAGER_ERR_NEVER_WRITE');
        }

        if ($write) {
            if (!$intoFolder && ($rel === '' || $rel === $areas[$loc['area']]['path'])) {
                // The area folder itself cannot be deleted, moved or overwritten
                throw ApiException::forbidden('area_root', 'COM_SITEMANAGER_ERR_AREA_ROOT');
            }

            if (ProtectedList::isOwnFile($rel)) {
                throw ApiException::forbidden('never_write', 'COM_SITEMANAGER_ERR_OWN_FILES');
            }

            if ($lower === 'configuration.php') {
                throw ApiException::forbidden('never_write', 'COM_SITEMANAGER_ERR_CONFIGURATION_PHP');
            }

            $base = strtolower(basename($rel));

            if (\in_array($base, ['.htaccess', 'web.config'], true)) {
                if (!$phpHere || !$this->phpOkAll($ctx, Features::WRITE, $folders)) {
                    throw ApiException::forbidden('never_write', 'COM_SITEMANAGER_ERR_SERVER_CONFIG_FILE');
                }
            } elseif (!$isDir && FileTypes::isNeverWritable($base)) {
                throw ApiException::forbidden('never_write', 'COM_SITEMANAGER_ERR_NEVER_WRITE');
            }

            // A folder path that contains own files (e.g. "plugins/system") cannot be changed as a whole
            if ($isDir) {
                if (!$intoFolder && ProtectedList::containsOwnFiles($lower)) {
                    throw ApiException::forbidden('never_write', 'COM_SITEMANAGER_ERR_OWN_FILES');
                }

                if ($intoFolder) {
                    // Extracting into a folder changes only the files inside: each one is checked on its own
                } elseif ($lower === 'administrator' || $lower === 'api' || $lower === 'libraries' || $lower === 'plugins' || $lower === 'includes') {
                    throw ApiException::forbidden('never_write', 'COM_SITEMANAGER_ERR_SYSTEM_FOLDER');
                }
            }
        }

        if (!$isDir && basename($rel) !== '') {
            $isServerConfig = \in_array(strtolower(basename($rel)), ['.htaccess', 'web.config', '.user.ini'], true);
            $phpOk          = $phpHere && $this->phpOkAll($ctx, $write ? Features::WRITE : Features::READ, $folders);

            if ($isServerConfig) {
                if (!$phpOk && $write) {
                    throw ApiException::forbidden('never_write', 'COM_SITEMANAGER_ERR_SERVER_CONFIG_FILE');
                }
            } else {
                $this->types()->assertAllowedName($rel, $phpOk);

                if ($write && !$phpHere && FileTypes::isPage($rel)) {
                    throw new ApiException(415, 'type_area', Lang::t('COM_SITEMANAGER_ERR_TYPE_PAGE_AREA'));
                }
            }
        }

        return $loc + ['php' => $phpHere];
    }

    /**
     * Backups are never listed, searched, zipped or copied. Compared without case: Windows and macOS ignore it.
     */
    public function isBackupPath(string $abs): bool
    {
        $backup = strtolower($this->services->backups()->dir());
        $abs    = strtolower(str_replace('\\', '/', $abs));

        return $abs === $backup || str_starts_with($abs, $backup . '/');
    }

    /**
     * The real configuration.php, however the path to it was spelled.
     */
    private function isConfigurationFile(string $abs): bool
    {
        $config = realpath($this->root . '/configuration.php');
        $real   = realpath($abs);

        return $config !== false && $real !== false && strcasecmp(str_replace('\\', '/', $real), str_replace('\\', '/', $config)) === 0;
    }

    /**
     * A file inside a folder that is read as a whole (zip, search): the same rules as reading it alone.
     */
    private function readableInside(string $abs, string $name, bool $phpOk): bool
    {
        if ($this->isConfigurationFile($abs) || FileTypes::isCredentialsFile($name)) {
            return false;
        }

        if (\in_array(strtolower($name), ['.htaccess', 'web.config', '.user.ini'], true)) {
            return true;
        }

        try {
            $this->types()->assertAllowedName($name, $phpOk);
        } catch (ApiException) {
            return false;
        }

        return true;
    }

    // ------------------------------------------------------------------ reading

    /**
     * @return array<string, mixed>
     */
    public function areasInfo(Context $ctx, string $via): array
    {
        $out = [];

        $writable = $this->areasFor($ctx, $via, true);

        foreach ($this->areasFor($ctx, $via, false) as $id => $area) {
            $abs   = $this->root . ($area['path'] === '' ? '' : '/' . $area['path']);
            $out[] = [
                'id'       => $id,
                'path'     => $area['path'] === '' ? '/' : $area['path'],
                'kind'     => $area['kind'],
                'exists'   => is_dir($abs),
                'writable' => isset($writable[$id]) && is_dir($abs) && is_writable($abs),
            ];
        }

        return [
            'areas'       => $out,
            'file_types'  => $this->services->settings()->fileTypes(),
            'php_files'   => Features::modeName($this->allows($ctx, 'php', Features::WRITE) ? Features::WRITE : ($this->allows($ctx, 'php', Features::READ) ? Features::READ : Features::OFF)),
            'max_text_mb' => round($this->types()->maxBytes('a.txt') / 1048576, 1),
            'max_large_mb' => round($this->types()->maxBytes('a.zip') / 1048576, 1),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function listFolder(Context $ctx, string $path, string $via, bool $recursive = false): array
    {
        $loc = $this->resolve($ctx, $path, $via, false, true);

        if ($recursive) {
            $this->requireTree($ctx, $loc);
        }

        if (!is_dir($loc['abs'])) {
            throw ApiException::notFound('COM_SITEMANAGER_ERR_FOLDER_NOT_FOUND');
        }

        $items = [];
        $iter  = $recursive
            ? new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($loc['abs'], \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST)
            : new \FilesystemIterator($loc['abs'], \FilesystemIterator::SKIP_DOTS);

        foreach ($iter as $item) {
            /** @var \SplFileInfo $item */
            $abs = str_replace('\\', '/', $item->getPathname());

            if ($this->isBackupPath($abs)) {
                continue;
            }

            $rel     = ltrim(($loc['rel'] === '' ? '' : $loc['rel'] . '/') . substr($abs, \strlen($loc['abs']) + 1), '/');
            $items[] = [
                'name'     => $item->getFilename(),
                'path'     => $rel,
                'type'     => $item->isLink() ? 'link' : ($item->isDir() ? 'folder' : 'file'),
                'size'     => $item->isFile() ? $item->getSize() : null,
                'modified' => gmdate('c', (int) $item->getMTime()),
            ];

            if (\count($items) >= self::MAX_LIST) {
                break;
            }
        }

        usort($items, static fn ($a, $b) => [$a['type'] !== 'folder', $a['path']] <=> [$b['type'] !== 'folder', $b['path']]);

        return ['path' => $loc['rel'], 'area' => $loc['area'], 'items' => $items, 'truncated' => \count($items) >= self::MAX_LIST];
    }

    /**
     * @return array<string, mixed>
     */
    public function readFile(Context $ctx, string $path, string $via, string $encoding = 'auto'): array
    {
        $loc = $this->resolve($ctx, $path, $via, false);

        if (!is_file($loc['abs'])) {
            throw ApiException::notFound('COM_SITEMANAGER_ERR_FILE_NOT_FOUND');
        }

        if (FileTypes::isCredentialsFile($loc['rel'])) {
            throw ApiException::forbidden('credentials_file', 'COM_SITEMANAGER_ERR_CREDENTIALS_FILE');
        }

        $size = (int) filesize($loc['abs']);
        $max  = $this->types()->maxBytes($loc['rel']);

        if ($size > $max && $encoding !== 'info') {
            throw new ApiException(413, 'too_large', Lang::t('COM_SITEMANAGER_ERR_TOO_LARGE', round($max / 1048576, 1)));
        }

        $out = [
            'path'     => $loc['rel'],
            'area'     => $loc['area'],
            'size'     => $size,
            'modified' => gmdate('c', (int) filemtime($loc['abs'])),
            'mime'     => FileTypes::detectMime((string) file_get_contents($loc['abs'], false, null, 0, 65536)),
        ];

        if ($encoding === 'info') {
            return $out;
        }

        $data = (string) file_get_contents($loc['abs']);

        // A zip is read as it is, so what is inside must be readable too
        if (FileTypes::extension($loc['rel']) === 'zip') {
            $this->assertArchiveReadable($loc['abs']);
        }

        // Secrets are taken out before the content is encoded: base64 would hide them from the later checks
        $shown = $this->protectedContent($loc['abs'], $data);

        if ($shown !== $data) {
            $out['secrets_hidden'] = true;
            $data                  = $shown;
        }

        $out['sha256'] = hash('sha256', $data);

        if ($encoding === 'base64' || ($encoding === 'auto' && (!FileTypes::isText($loc['rel']) || !mb_check_encoding($data, 'UTF-8')))) {
            $out['encoding'] = 'base64';
            $out['content']  = base64_encode($data);
        } else {
            $out['encoding'] = 'utf8';
            $out['content']  = $data;
        }

        return $out;
    }

    public static function maskConfiguration(string $php): string
    {
        // Every setting that is a secret by name (password, smtppass, any "..._key", "..._secret", "...token"...)
        $hide = static fn ($m) => SecretMask::isSecretConfigKey($m['k']) ? $m['pre'] . "'" . ($m['v'] === '' ? 'not set' : 'set') . "';" : $m[0];
        $out  = preg_replace_callback(SecretValues::PROPERTY, $hide, $php);

        if ($out !== null) {
            return $out;
        }

        // The pattern gave up on the file as a whole (one enormous value): line by line, and a line that still
        // cannot be checked is not shown
        $lines = preg_split('/\r\n|\n|\r/', $php) ?: [];

        foreach ($lines as $i => $line) {
            $masked    = \strlen($line) > 65536 ? null : preg_replace_callback(SecretValues::PROPERTY, $hide, $line);
            $lines[$i] = $masked ?? '// ' . SecretMask::UNCHECKED;
        }

        return implode("\n", $lines);
    }

    /**
     * The content of a file as it may leave the site:
     * - a Joomla configuration file (configuration.php or a copy of it, whatever its name) with its secrets masked;
     * - a Joomla log file with passwords, tokens and keys taken out of its lines;
     * - any file with the secrets this site holds replaced by "[secret]".
     */
    public function protectedContent(string $abs, string $data): string
    {
        if ($data === '') {
            return $data;
        }

        // A text saved as UTF-16 or UTF-32 holds a zero byte between its letters, so no pattern below would see a
        // word in it: it is read as UTF-8, and when that hides something, the UTF-8 text is what leaves the site
        $encoding = match (true) {
            str_starts_with($data, "\xFF\xFE\x00\x00") => 'UTF-32LE',
            str_starts_with($data, "\x00\x00\xFE\xFF") => 'UTF-32BE',
            str_starts_with($data, "\xFF\xFE")          => 'UTF-16LE',
            str_starts_with($data, "\xFE\xFF")          => 'UTF-16BE',
            default => !FileTypes::isText($abs) || !str_contains($data, "\0") ? null
                : (substr_count($data, "\0", 0, min(\strlen($data), 4000)) * 3 < min(\strlen($data), 4000) ? null
                    : (($data[0] ?? '') === "\0" ? 'UTF-16BE' : 'UTF-16LE')),
        };

        if ($encoding !== null) {
            $text   = (string) @mb_convert_encoding($data, 'UTF-8', $encoding);
            $masked = $this->protectedText($abs, $text);

            return $masked === $text ? $data : $masked;
        }

        return $this->protectedText($abs, $data);
    }

    private function protectedText(string $abs, string $data): string
    {
        // A configuration file by its name, its class, or its settings (a copy with the class renamed or left out)
        if (
            $this->isConfigurationFile($abs) || preg_match('/class\s+JConfig/', $data) === 1
            || preg_match_all('/\$(password|secret|smtppass|dbprefix|dbtype|smtphost|mailfrom|sitename|live_site)\s*=/', $data) >= 3
        ) {
            $data = self::maskConfiguration($data);
        }

        if ($this->isLogFile($abs, $data)) {
            $data = implode("\n", array_map([SecretMask::class, 'scrubLine'], explode("\n", $data)));
        }

        // Passwords and keys written into code and data files ($apiSecret = '...', "api_key": "..."): always, whatever
        // else the file looks like and however large it is, so nothing in the file can switch this off
        if (self::isCodeFile($abs)) {
            $data = SecretMask::maskCode($data, self::isYamlFile($abs));
        }

        return $this->services->secretValues()->redactText(SecretMask::maskPrivateKeys($data));
    }

    /**
     * PHP, JSON and YAML files: where passwords and keys are written into code and settings.
     */
    private static function isCodeFile(string $name): bool
    {
        // Inside a zip the name is "archive.zip#path/in/zip"
        $ext = FileTypes::extension((string) preg_replace('/^.*#/', '', $name));

        return \in_array($ext, ['php', 'phtml', 'inc', 'json', 'yml', 'yaml'], true);
    }

    private static function isYamlFile(string $name): bool
    {
        return \in_array(FileTypes::extension((string) preg_replace('/^.*#/', '', $name)), ['yml', 'yaml'], true);
    }

    /**
     * A copy or a move must not turn a file into one that shows more than the original does: a credentials file
     * under another name, a JSON file with keys in it saved as .txt, a log file taken out of the log folder.
     */
    private function assertNotLaundered(string $srcAbs, string $dstAbs): void
    {
        if (FileTypes::isCredentialsFile($srcAbs)) {
            throw ApiException::forbidden('credentials_file', 'COM_SITEMANAGER_ERR_CREDENTIALS_FILE');
        }

        $size = (int) @filesize($srcAbs);

        if ($size === 0) {
            return;
        }

        // Too large to check: media and archives pass, anything that could be text does not
        if ($size > 33554432) {
            if (FileTypes::isText($srcAbs) || self::isCodeFile($srcAbs)) {
                throw ApiException::forbidden('secrets_hidden', 'COM_SITEMANAGER_ERR_COPY_SECRETS');
            }

            return;
        }

        $content = (string) file_get_contents($srcAbs);

        if ($this->protectedContent($srcAbs, $content) !== $this->protectedContent($dstAbs, $content)) {
            throw ApiException::forbidden('secrets_hidden', 'COM_SITEMANAGER_ERR_COPY_SECRETS');
        }
    }

    /**
     * Refuse to hand out a zip that carries what may not be read file by file: a configuration file, a credentials
     * file, a database dump, or a file that holds a secret of this site.
     */
    private function assertArchiveReadable(string $abs): void
    {
        $zip = new \ZipArchive();

        // Named .zip but not readable as one: its content cannot be checked
        if ($zip->open($abs, \ZipArchive::RDONLY) !== true) {
            throw ApiException::forbidden('protected_archive', 'COM_SITEMANAGER_ERR_PROTECTED_ARCHIVE');
        }

        try {
            if ($zip->numFiles > 20000) {
                throw ApiException::forbidden('protected_archive', 'COM_SITEMANAGER_ERR_PROTECTED_ARCHIVE');
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $name = (string) ($stat['name'] ?? '');
                $base = strtolower(basename($name));
                $ext  = FileTypes::extension($base);
                $size = (int) ($stat['size'] ?? 0);
                // By name: configurations, credentials, database dumps, key stores, and archives inside the archive
                $bad  = $base === 'configuration.php' || FileTypes::isCredentialsFile($name)
                    || \in_array($ext, ['sql', 'jpa', 'jps', 'htpasswd', 'pem', 'key', 'p12', 'pfx', 'kdbx', 'zip', 'gz', 'tgz', 'tar', 'bz2', 'xz', '7z', 'rar'], true);

                if (!$bad && $size > 0) {
                    if ($size <= 16777216) {
                        // By content, whatever the entry is called
                        $content = (string) $zip->getFromIndex($i);
                        $bad     = $this->protectedContent($abs . '#' . $name, $content) !== $content;
                    } else {
                        // Too large to check: only media passes
                        $bad = !\in_array($ext, self::MEDIA_TYPES, true);
                    }
                }

                if ($bad) {
                    throw ApiException::forbidden('protected_archive', 'COM_SITEMANAGER_ERR_PROTECTED_ARCHIVE');
                }
            }
        } finally {
            $zip->close();
        }
    }

    /** Large files that are what they say they are: pictures, sound, video, PDF */
    private const MEDIA_TYPES = ['mp4', 'webm', 'mp3', 'ogg', 'wav', 'mov', 'pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'ico', 'woff', 'woff2', 'ttf', 'otf'];

    /** The Joomla log folder with a slash at the end ('' when there is none), found once */
    private ?string $logPath = null;

    /**
     * A Joomla log file: inside the log folder, or with the header Joomla writes at the top of its logs.
     */
    private function isLogFile(string $abs, string $data): bool
    {
        if (str_starts_with(ltrim($data, " \f\n\r\t\v\0"), '#') && stripos(substr($data, 0, 300), '<?php die(') !== false) {
            return true;
        }

        if ($this->logPath === null) {
            $logs          = SecretValues::properties((string) @file_get_contents($this->root . '/configuration.php'))['log_path'] ?? '';
            $logs          = realpath($logs !== '' ? $logs : $this->root . '/administrator/logs');
            $this->logPath = $logs === false ? '' : rtrim(str_replace('\\', '/', $logs), '/') . '/';
        }

        $real = realpath($abs);

        return $this->logPath !== '' && $real !== false && str_starts_with(str_replace('\\', '/', $real) . '/', $this->logPath);
    }

    // ------------------------------------------------------------------ writing

    /**
     * Decode content sent by the client.
     */
    public static function decode(string $content, string $encoding): string
    {
        if ($encoding === 'base64') {
            $data = base64_decode(preg_replace('/^data:[^,]*,/', '', $content) ?? '', true);

            if ($data === false) {
                throw ApiException::badRequest('COM_SITEMANAGER_ERR_BASE64');
            }

            return $data;
        }

        return $content;
    }

    /**
     * Check content for a file name: size, real type, SVG cleaning, PHP syntax.
     *
     * @return array{0: string, 1: array<string, mixed>}  cleaned data and notes
     */
    public function checkContent(string $rel, string $data): array
    {
        $types = $this->types();
        $notes = [];
        $types->assertSize($rel, \strlen($data));
        $ext = FileTypes::extension($rel);

        if (!\in_array(strtolower(basename($rel)), ['.htaccess', 'web.config'], true)) {
            $types->assertContent($rel, $data);
        }

        if ($ext === 'svg') {
            $svg  = new SvgSanitizer();
            $data = $svg->clean($data);

            if ($svg->removed) {
                $notes['svg_removed_items'] = $svg->removed;
            }
        }

        if (FileTypes::isPhpType($rel) && $ext !== 'ini' && $ext !== 'xml') {
            $lint = $this->linter()->lint($data);
            $notes['syntax_check'] = $lint['method'];

            if (!$lint['ok']) {
                throw new ApiException(422, 'php_syntax_error', Lang::t('COM_SITEMANAGER_ERR_PHP_SYNTAX', (string) $lint['error'], (string) ($lint['line'] ?? '?')), ['line' => $lint['line'], 'error' => $lint['error']]);
            }
        }

        return [$data, $notes];
    }

    public function linter(): PhpLinter
    {
        return new PhpLinter($this->services->settings()->phpCli(), $this->root . '/tmp');
    }

    /**
     * @return array<string, mixed>
     */
    public function writeFile(Context $ctx, string $path, string $via, string $data, bool $createFolders = true, ?string $expectSha = null): array
    {
        $loc = $this->resolve($ctx, $path, $via, true);

        if (is_dir($loc['abs'])) {
            throw ApiException::conflict('is_folder', 'COM_SITEMANAGER_ERR_IS_FOLDER');
        }

        if (is_link($loc['abs'])) {
            throw ApiException::forbidden('symlink', 'COM_SITEMANAGER_ERR_SYMLINK');
        }

        $exists = is_file($loc['abs']);

        // Does the stored file hold values that a read hides? Then nothing in the answer may depend on them:
        // otherwise a write with a guess in it ("unchanged", an empty diff, a matching hash) would confirm the guess
        $shownOld = null;

        if ($exists && filesize($loc['abs']) <= 33554432) {
            $stored   = (string) file_get_contents($loc['abs']);
            $shownOld = $this->protectedContent($loc['abs'], $stored);
        }

        $hidden   = $shownOld !== null && $shownOld !== $stored;
        $sentSize = \strlen($data);

        if ($expectSha !== null && $expectSha !== '' && $exists) {
            // A file read with its secrets hidden was given the hash of what was shown, and only that one is accepted
            $current = $hidden ? hash('sha256', (string) $shownOld) : (string) hash_file('sha256', $loc['abs']);

            if (!hash_equals($expectSha, $current)) {
                throw ApiException::conflict('changed', 'COM_SITEMANAGER_ERR_FILE_CHANGED');
            }
        }

        // A file that was read with its secrets hidden must not be written back with the placeholders in it
        $restored = false;

        if ($exists && str_contains($data, SecretValues::PLACEHOLDER) && filesize($loc['abs']) <= 33554432) {
            $old = (string) file_get_contents($loc['abs']);

            // Values that were hidden by name go back in from the stored file; a hidden value that cannot be placed
            // (a secret in the middle of a text) stops the write
            if (self::isCodeFile($loc['abs'])) {
                $before   = $data;
                $data     = SecretMask::restoreCode($data, $old, self::isYamlFile($loc['abs']));
                $restored = $data !== $before;
            }

            if (str_contains($data, SecretValues::PLACEHOLDER) && !str_contains($old, SecretValues::PLACEHOLDER) && $this->protectedContent($loc['abs'], $old) !== $old) {
                throw ApiException::conflict('secrets_hidden', 'COM_SITEMANAGER_ERR_SECRETS_HIDDEN');
            }
        }

        // A file that is never read is not written either: the description of the change would show its lines
        if (FileTypes::isCredentialsFile($loc['rel'])) {
            throw ApiException::forbidden('credentials_file', 'COM_SITEMANAGER_ERR_CREDENTIALS_FILE');
        }

        [$data, $notes] = $this->checkContent($loc['rel'], $data);
        $dir            = \dirname($loc['abs']);

        if (!is_dir($dir) && !$createFolders) {
            throw ApiException::notFound('COM_SITEMANAGER_ERR_FOLDER_NOT_FOUND');
        }

        $result = [
            'path'    => $loc['rel'],
            'action'  => $exists ? 'update' : 'create',
            // As it was sent: with hidden values put back the real size would give their length away
            'size'    => $hidden || $restored ? $sentSize : \strlen($data),
            // Of the content as a read would show it
            'sha256'  => hash('sha256', $hidden || $restored ? $this->protectedContent($loc['abs'], $data) : $data),
        ] + $notes;

        if ($restored) {
            $result['secrets_kept'] = true;
        }

        if ($exists && ($hidden || $restored)) {
            // No "unchanged", previous size or diff: each would tell something about the hidden values
            $result['changed']        = true;
            $result['secrets_hidden'] = true;
        } elseif ($exists) {
            $old              = (string) file_get_contents($loc['abs']);
            $result['changed'] = $old !== $data;
            $result['previous_size'] = \strlen($old);

            if (FileTypes::isText($loc['rel']) && \strlen($old) < 2000000 && \strlen($data) < 2000000) {
                $result['diff'] = self::diffSummary($old, $data);
            }
        }

        if ($ctx->dryRun) {
            // Whoever approves the change must see it, with hidden values hidden as in a read
            if (FileTypes::isText($loc['rel']) || FileTypes::isPhpType($loc['rel'])) {
                $was              = $exists ? $this->protectedContent($loc['abs'], (string) file_get_contents($loc['abs'])) : '';
                $result['change'] = self::diffLines($was, $this->protectedContent($loc['abs'], $data));
            }

            return $result;
        }

        $this->services->backups()->backupFile($ctx, $loc['abs'], $loc['rel']);

        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new ApiException(500, 'write_failed', Lang::t('COM_SITEMANAGER_ERR_WRITE_FAILED'));
        }

        // Write to a temporary file first, then move it into place
        $tmp = $dir . '/.sm-' . bin2hex(random_bytes(6)) . '.tmp';

        if (@file_put_contents($tmp, $data) === false) {
            throw new ApiException(500, 'write_failed', Lang::t('COM_SITEMANAGER_ERR_WRITE_FAILED'));
        }

        if ($exists) {
            @chmod($tmp, fileperms($loc['abs']) & 0777);
        }

        if (!@rename($tmp, $loc['abs'])) {
            @unlink($tmp);

            throw new ApiException(500, 'write_failed', Lang::t('COM_SITEMANAGER_ERR_WRITE_FAILED'));
        }

        if (FileTypes::isPhpType($loc['rel']) && \function_exists('opcache_invalidate')) {
            @opcache_invalidate($loc['abs'], true);
        }

        return $result;
    }

    /**
     * The changed part of a text, line by line: everything between the first and the last line that differ, first the
     * old lines ("- "), then the new ones ("+ "). Nothing in between is left out without a word.
     *
     * @return list<string>
     */
    public static function diffLines(string $old, string $new, int $max = 1500): array
    {
        $a = $old === '' ? [] : explode("\n", $old);
        $b = $new === '' ? [] : explode("\n", $new);
        $x = 0;

        while (isset($a[$x], $b[$x]) && $a[$x] === $b[$x]) {
            $x++;
        }

        $ea = \count($a);
        $eb = \count($b);

        while ($ea > $x && $eb > $x && $a[$ea - 1] === $b[$eb - 1]) {
            $ea--;
            $eb--;
        }

        if ($x === $ea && $x === $eb) {
            return [];
        }

        $out = ['@ line ' . ($x + 1)];

        // The new lines matter most to whoever approves: they come first, and are cut last
        foreach ([['+ ', \array_slice($b, $x, $eb - $x), $max], ['- ', \array_slice($a, $x, $ea - $x), intdiv($max, 3)]] as [$sign, $lines, $limit]) {
            foreach (\array_slice($lines, 0, $limit) as $line) {
                $line  = rtrim($line, "\r");
                $out[] = $sign . (mb_strlen($line) > 2000 ? mb_substr($line, 0, 2000) . ' ... [' . (mb_strlen($line) - 2000) . ' more characters NOT SHOWN]' : $line);
            }

            if (\count($lines) > $limit) {
                $out[] = $sign . '... [' . (\count($lines) - $limit) . ' more lines NOT SHOWN]';
            }
        }

        return $out;
    }

    /**
     * Short line-based summary of a change.
     *
     * @return array{lines_before: int, lines_after: int, first_changed_line: ?int, added: int, removed: int}
     */
    public static function diffSummary(string $old, string $new): array
    {
        $a = explode("\n", $old);
        $b = explode("\n", $new);
        $first = null;
        $n = min(\count($a), \count($b));

        for ($i = 0; $i < $n; $i++) {
            if ($a[$i] !== $b[$i]) {
                $first = $i + 1;
                break;
            }
        }

        if ($first === null && \count($a) !== \count($b)) {
            $first = $n + 1;
        }

        $countA = array_count_values($a);
        $countB = array_count_values($b);
        $added  = 0;
        $removed = 0;

        foreach ($countB as $line => $c) {
            $added += max(0, $c - ($countA[$line] ?? 0));
        }

        foreach ($countA as $line => $c) {
            $removed += max(0, $c - ($countB[$line] ?? 0));
        }

        return ['lines_before' => \count($a), 'lines_after' => \count($b), 'first_changed_line' => $first, 'added' => $added, 'removed' => $removed];
    }

    /**
     * Move or rename a file or a folder.
     *
     * @return array<string, mixed>
     */
    public function move(Context $ctx, string $from, string $to, string $via, bool $folder, bool $overwrite = false): array
    {
        $src = $this->resolve($ctx, $from, $via, true, $folder);
        $dst = $this->resolve($ctx, $to, $via, true, $folder);

        if ($folder ? !is_dir($src['abs']) : !is_file($src['abs'])) {
            throw ApiException::notFound($folder ? 'COM_SITEMANAGER_ERR_FOLDER_NOT_FOUND' : 'COM_SITEMANAGER_ERR_FILE_NOT_FOUND');
        }

        if (is_link($src['abs'])) {
            throw ApiException::forbidden('symlink', 'COM_SITEMANAGER_ERR_SYMLINK');
        }

        if (file_exists($dst['abs']) && (!$overwrite || $folder)) {
            throw ApiException::conflict('exists', 'COM_SITEMANAGER_ERR_EXISTS');
        }

        if ($folder && str_starts_with($dst['abs'] . '/', $src['abs'] . '/')) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_MOVE_INTO_SELF');
        }

        $result = ['from' => $src['rel'], 'to' => $dst['rel'], 'type' => $folder ? 'folder' : 'file'];
        $data   = null;

        if ($folder) {
            $this->assertFolderContents($ctx, $src['abs'], $dst, true);
        } else {
            // Under its new name the file must not show more than it does now
            $this->assertNotLaundered($src['abs'], $dst['abs']);
            // The content must be acceptable under its new name (a .txt renamed to .svg or .php is a new upload)
            [$data, $notes] = $this->checkedSource($src['abs'], $dst['rel']);
            $result        += $notes;
        }

        if ($ctx->dryRun) {
            return $result;
        }

        $backups = $this->services->backups();

        if ($folder) {
            $backups->backupFolder($ctx, $src['abs'], $src['rel']);
            $backups->backupFolder($ctx, $dst['abs'], $dst['rel']);
        } else {
            $backups->backupFile($ctx, $src['abs'], $src['rel']);
            $backups->backupFile($ctx, $dst['abs'], $dst['rel']);
        }

        if (!is_dir(\dirname($dst['abs']))) {
            @mkdir(\dirname($dst['abs']), 0755, true);
        }

        if (!@rename($src['abs'], $dst['abs'])) {
            throw new ApiException(500, 'write_failed', Lang::t('COM_SITEMANAGER_ERR_WRITE_FAILED'));
        }

        if ($data !== null && @file_put_contents($dst['abs'], $data) === false) {
            throw new ApiException(500, 'write_failed', Lang::t('COM_SITEMANAGER_ERR_WRITE_FAILED'));
        }

        return $result;
    }

    /**
     * Copy a file or a folder.
     *
     * @return array<string, mixed>
     */
    public function copy(Context $ctx, string $from, string $to, string $via, bool $folder, bool $overwrite = false): array
    {
        $src = $this->resolve($ctx, $from, $via, false, $folder);
        $dst = $this->resolve($ctx, $to, $via, true, $folder);

        if ($folder ? !is_dir($src['abs']) : !is_file($src['abs'])) {
            throw ApiException::notFound($folder ? 'COM_SITEMANAGER_ERR_FOLDER_NOT_FOUND' : 'COM_SITEMANAGER_ERR_FILE_NOT_FOUND');
        }

        if (is_link($src['abs'])) {
            throw ApiException::forbidden('symlink', 'COM_SITEMANAGER_ERR_SYMLINK');
        }

        if (file_exists($dst['abs']) && (!$overwrite || $folder)) {
            throw ApiException::conflict('exists', 'COM_SITEMANAGER_ERR_EXISTS');
        }

        if ($folder && str_starts_with($dst['abs'] . '/', $src['abs'] . '/')) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_MOVE_INTO_SELF');
        }

        $count  = 1;
        $data   = null;
        $result = ['from' => $src['rel'], 'to' => $dst['rel'], 'type' => $folder ? 'folder' : 'file'];

        if ($folder) {
            $count = $this->assertFolderContents($ctx, $src['abs'], $dst, false);
        } else {
            // configuration.php is only ever shown with its secrets masked: a copy would show them
            if ($this->isConfigurationFile($src['abs'])) {
                throw ApiException::forbidden('never_write', 'COM_SITEMANAGER_ERR_CONFIGURATION_PHP');
            }

            $this->assertNotLaundered($src['abs'], $dst['abs']);

            [$data, $notes] = $this->checkedSource($src['abs'], $dst['rel']);
            $data         ??= (string) file_get_contents($src['abs']);
            $result        += $notes;
        }

        $result['files'] = $count;

        if ($ctx->dryRun) {
            return $result;
        }

        $backups = $this->services->backups();

        if ($folder) {
            $backups->backupFolder($ctx, $dst['abs'], $dst['rel']);
            $this->copyTree($src['abs'], $dst['abs']);
        } else {
            $backups->backupFile($ctx, $dst['abs'], $dst['rel']);

            if (!is_dir(\dirname($dst['abs']))) {
                @mkdir(\dirname($dst['abs']), 0755, true);
            }

            if (@file_put_contents($dst['abs'], (string) $data) === false) {
                throw new ApiException(500, 'write_failed', Lang::t('COM_SITEMANAGER_ERR_WRITE_FAILED'));
            }
        }

        return $result;
    }

    /**
     * Check an existing file as content for a (new) name. Returns the cleaned data when cleaning changed it.
     *
     * @return array{0: ?string, 1: array<string, mixed>}
     */
    private function checkedSource(string $abs, string $destRel): array
    {
        $this->types()->assertSize($destRel, (int) filesize($abs));
        $raw            = (string) file_get_contents($abs);
        [$data, $notes] = $this->checkContent($destRel, $raw);

        return [$data === $raw ? null : $data, $notes];
    }

    /**
     * Every file inside a folder that is moved, copied or deleted must be allowed at the destination:
     * no symlinks, no files of this package, no backups, nothing the single-file tools would refuse.
     *
     * @param  array{abs: string, rel: string, area: string, php: bool}  $dst     Resolved destination folder
     * @param  bool  $changesSource  The source folder is removed as well (move, delete)
     */
    private function assertFolderContents(Context $ctx, string $abs, array $dst, bool $changesSource): int
    {
        $count   = 0;
        $phpOk   = $dst['php'] && $this->phpOk($ctx, Features::WRITE, self::folderOf($dst['rel'], true));
        $types   = $this->types();
        $guard   = new PathGuard($this->root, ['root' => ['path' => '']]);
        $it      = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($abs, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST);

        foreach ($it as $item) {
            /** @var \SplFileInfo $item */
            if ($item->isLink()) {
                throw ApiException::forbidden('symlink', 'COM_SITEMANAGER_ERR_SYMLINK');
            }

            $path = str_replace('\\', '/', $item->getPathname());

            if ($this->isBackupPath($path)) {
                throw ApiException::forbidden('outside_areas', 'COM_SITEMANAGER_ERR_OUTSIDE_AREAS');
            }

            if (ProtectedList::isOwnFile($guard->relative($path)) || ProtectedList::isOwnFile($dst['rel'] . '/' . substr($path, \strlen($abs) + 1))) {
                throw ApiException::forbidden('never_write', 'COM_SITEMANAGER_ERR_OWN_FILES');
            }

            if (!$item->isFile()) {
                continue;
            }

            $name = $item->getFilename();
            // The same file in its new place must not show more than it does here
            $this->assertNotLaundered($path, $dst['abs'] . '/' . substr($path, \strlen($abs) + 1));
            // PHP files are read from (or removed from, on a move) their own folder: that folder must be chosen too
            $ok   = $phpOk && $this->phpOk($ctx, $changesSource ? Features::WRITE : Features::READ, self::folderOf($guard->relative($path), false));

            if ($this->isConfigurationFile($path) || strtolower($guard->relative($path)) === 'sitemanager.stop') {
                throw ApiException::forbidden('never_write', $changesSource ? 'COM_SITEMANAGER_ERR_NEVER_WRITE' : 'COM_SITEMANAGER_ERR_CONFIGURATION_PHP');
            }

            if (\in_array(strtolower($name), ['.htaccess', 'web.config'], true)) {
                if (!$ok) {
                    throw ApiException::forbidden('never_write', 'COM_SITEMANAGER_ERR_SERVER_CONFIG_FILE');
                }
            } elseif (FileTypes::isNeverWritable($name)) {
                throw ApiException::forbidden('never_write', 'COM_SITEMANAGER_ERR_NEVER_WRITE');
            } else {
                $types->assertAllowedName($name, $ok);

                if (empty($dst['php']) && FileTypes::isPage($name)) {
                    throw new ApiException(415, 'type_area', Lang::t('COM_SITEMANAGER_ERR_TYPE_PAGE_AREA'));
                }
            }

            $count++;
        }

        return $count;
    }

    private function copyTree(string $src, string $dst): void
    {
        @mkdir($dst, 0755, true);
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST);

        foreach ($it as $item) {
            /** @var \SplFileInfo $item */
            $target = $dst . '/' . substr(str_replace('\\', '/', $item->getPathname()), \strlen($src) + 1);

            if ($item->isDir()) {
                @mkdir($target, 0755, true);
            } elseif (!@copy($item->getPathname(), $target)) {
                throw new ApiException(500, 'write_failed', Lang::t('COM_SITEMANAGER_ERR_WRITE_FAILED'));
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function deleteFile(Context $ctx, string $path, string $via): array
    {
        $loc = $this->resolve($ctx, $path, $via, true);

        if (!is_file($loc['abs']) && !is_link($loc['abs'])) {
            throw ApiException::notFound('COM_SITEMANAGER_ERR_FILE_NOT_FOUND');
        }

        $result = ['path' => $loc['rel'], 'deleted' => true, 'size' => (int) @filesize($loc['abs'])];

        if ($ctx->dryRun) {
            return $result;
        }

        $this->services->backups()->backupFile($ctx, $loc['abs'], $loc['rel']);

        if (!@unlink($loc['abs'])) {
            throw new ApiException(500, 'write_failed', Lang::t('COM_SITEMANAGER_ERR_WRITE_FAILED'));
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function createFolder(Context $ctx, string $path, string $via): array
    {
        $loc = $this->resolve($ctx, $path, $via, true, true);

        if (file_exists($loc['abs'])) {
            throw ApiException::conflict('exists', 'COM_SITEMANAGER_ERR_EXISTS');
        }

        $result = ['path' => $loc['rel'], 'created' => true];

        if ($ctx->dryRun) {
            return $result;
        }

        $this->services->backups()->backupFolder($ctx, $loc['abs'], $loc['rel']);

        if (!@mkdir($loc['abs'], 0755, true)) {
            throw new ApiException(500, 'write_failed', Lang::t('COM_SITEMANAGER_ERR_WRITE_FAILED'));
        }

        return $result;
    }

    /**
     * Whether deleting this folder needs the two-step confirmation (always, for non-empty folders).
     */
    public function folderIsEmpty(string $abs): bool
    {
        return is_dir($abs) && !(new \FilesystemIterator($abs))->valid();
    }

    /**
     * @return array<string, mixed>
     */
    public function deleteFolder(Context $ctx, string $path, string $via, bool $recursive): array
    {
        $loc = $this->resolve($ctx, $path, $via, true, true);

        if (!is_dir($loc['abs']) || is_link($loc['abs'])) {
            throw ApiException::notFound('COM_SITEMANAGER_ERR_FOLDER_NOT_FOUND');
        }

        $empty = $this->folderIsEmpty($loc['abs']);

        if (!$empty) {
            if (!$recursive) {
                throw ApiException::conflict('not_empty', 'COM_SITEMANAGER_ERR_FOLDER_NOT_EMPTY');
            }

            if ($this->services->settings()->folderDelete() !== 'whole') {
                throw ApiException::forbidden('folder_delete_empty_only', 'COM_SITEMANAGER_ERR_FOLDER_DELETE_EMPTY_ONLY');
            }

            $this->assertFolderContents($ctx, $loc['abs'], $loc, true);
        }

        $files = 0;

        if (!$empty) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($loc['abs'], \FilesystemIterator::SKIP_DOTS)) as $f) {
                $files++;
            }
        }

        $result = ['path' => $loc['rel'], 'deleted' => true, 'files' => $files];

        if ($ctx->dryRun) {
            return $result;
        }

        $this->services->backups()->backupFolder($ctx, $loc['abs'], $loc['rel']);
        BackupManager::deleteTree($loc['abs']);

        if (is_dir($loc['abs'])) {
            throw new ApiException(500, 'write_failed', Lang::t('COM_SITEMANAGER_ERR_WRITE_FAILED'));
        }

        return $result;
    }

    /**
     * Zip a folder for download.
     */
    public function zipFolder(Context $ctx, string $path, string $via): BinaryResult
    {
        $loc = $this->resolve($ctx, $path, $via, false, true);
        $this->requireTree($ctx, $loc);

        if (!is_dir($loc['abs'])) {
            throw ApiException::notFound('COM_SITEMANAGER_ERR_FOLDER_NOT_FOUND');
        }

        $tmp = tempnam($this->tmpDir(), 'smzip');
        $zip = new \ZipArchive();

        if ($tmp === false || $zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new ApiException(500, 'zip_failed', Lang::t('COM_SITEMANAGER_ERR_ZIP_FAILED'));
        }

        $phpOk   = $loc['php'] && $this->phpOk($ctx, Features::READ, self::folderOf($loc['rel'], true));
        $count   = 0;
        $skipped = 0;
        $total   = 0;
        $max     = $this->types()->maxBytes('a.zip');
        $it      = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($loc['abs'], \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST);

        foreach ($it as $item) {
            /** @var \SplFileInfo $item */
            $abs = str_replace('\\', '/', $item->getPathname());

            if ($item->isLink() || $this->isBackupPath($abs)) {
                continue;
            }

            $local = substr($abs, \strlen($loc['abs']) + 1);

            if ($item->isDir()) {
                $zip->addEmptyDir($local);
                continue;
            }

            // Files that may not be read one by one are left out as well (PHP files without the PHP files
            // feature, file types that are not allowed, configuration.php)
            if (!$this->readableInside($abs, $item->getFilename(), $phpOk)) {
                $skipped++;
                continue;
            }

            // A zip would carry the file as it is: files that are masked when read alone are left out
            // An archive inside the folder is opened and checked like one that is read alone; text of any size is
            // checked by content; of the rest, what is too large to check passes only when it is media
            $ext = FileTypes::extension($item->getFilename());

            if ($ext === 'zip') {
                try {
                    $this->assertArchiveReadable($abs);
                } catch (ApiException) {
                    $skipped++;
                    continue;
                }
            } elseif (FileTypes::isText($abs) || self::isCodeFile($abs) || $item->getSize() <= 5242880) {
                if ($item->getSize() > 67108864) {
                    $skipped++;
                    continue;
                }

                $content = (string) file_get_contents($abs);

                if ($this->protectedContent($abs, $content) !== $content) {
                    $skipped++;
                    continue;
                }
            } elseif (!\in_array($ext, self::MEDIA_TYPES, true)) {
                $skipped++;
                continue;
            }

            $total += $item->getSize();

            if ($total > $max) {
                $zip->close();
                @unlink($tmp);

                throw new ApiException(413, 'too_large', Lang::t('COM_SITEMANAGER_ERR_TOO_LARGE', round($max / 1048576, 1)));
            }

            $zip->addFile($abs, $local);
            $count++;
        }

        if ($count === 0) {
            $zip->addFromString('.empty', '');
        }

        $zip->close();

        return new BinaryResult(basename($loc['rel'] === '' ? 'site' : $loc['rel']) . '.zip', 'application/zip', $tmp, null, true);
    }

    /**
     * Unzip a zip file (from an allowed area, or sent as base64) into a folder. Every file inside is checked first;
     * one bad file rejects the whole zip.
     *
     * @return array<string, mixed>
     */
    public function unzip(Context $ctx, ?string $zipPath, ?string $zipBase64, string $target, string $via, bool $overwrite): array
    {
        $dst     = $this->resolve($ctx, $target, $via, true, true, true);
        $tmp     = null;
        $zipFile = null;

        if ($zipPath !== null && $zipPath !== '') {
            $src = $this->resolve($ctx, $zipPath, $via, false);

            if (!is_file($src['abs'])) {
                throw ApiException::notFound('COM_SITEMANAGER_ERR_FILE_NOT_FOUND');
            }

            // A copy: the file on the site could be replaced between the check and the unpacking
            $tmp = (string) tempnam($this->tmpDir(), 'smunz');

            if (!@copy($src['abs'], $tmp)) {
                @unlink($tmp);

                throw new ApiException(500, 'write_failed', Lang::t('COM_SITEMANAGER_ERR_WRITE_FAILED'));
            }

            $zipFile = $tmp;
        } elseif ($zipBase64 !== null && $zipBase64 !== '') {
            $data = self::decode($zipBase64, 'base64');
            $this->types()->assertSize('upload.zip', \strlen($data));
            $tmp = tempnam($this->tmpDir(), 'smunz');
            file_put_contents((string) $tmp, $data);
            $zipFile = (string) $tmp;
        } else {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_PARAM_REQUIRED', 'zip_path / zip_base64');
        }

        try {
            // An approval is for this very archive
            $ctx->bindSource('zip_path', (string) hash_file('sha256', $zipFile));
            $phpOk     = $dst['php'] && $this->phpOk($ctx, Features::WRITE, self::folderOf($dst['rel'], true));
            $inspector = new ZipInspector($this->types(), new SvgSanitizer(), $this->linter());
            $entries   = $inspector->inspect($zipFile, $phpOk, $this->services->settings()->maxLargeBytes());

            // Every destination path is checked like a single file write
            $conflicts = [];

            foreach ($entries as $entry) {
                $loc = $this->resolve($ctx, $dst['rel'] . '/' . $entry['name'], $via, true, $entry['dir']);

                if (!$entry['dir'] && file_exists($loc['abs'])) {
                    $conflicts[] = $loc['rel'];
                }
            }

            $result = [
                'target'    => $dst['rel'],
                'files'     => \count(array_filter($entries, static fn ($e) => !$e['dir'])),
                'folders'   => \count(array_filter($entries, static fn ($e) => $e['dir'])),
                'size'      => array_sum(array_column($entries, 'size')),
                'existing'  => \count($conflicts),
                'overwrite' => $overwrite,
                'entries'   => \array_slice(array_column($entries, 'name'), 0, 200),
            ];
            $code = array_values(array_filter(array_column($entries, 'name'), static fn ($n) => FileTypes::isPhpType((string) $n)));

            if ($code) {
                $result = ['PHP_FILES' => \count($code), 'php_files' => \array_slice($code, 0, 500)] + $result;
            }

            if (\count($entries) > 200) {
                $result['entries_not_shown'] = \count($entries) - 200;
            }

            if ($ctx->dryRun) {
                return $result;
            }

            $this->services->backups()->backupFolder($ctx, $dst['abs'], $dst['rel']);

            if (!is_dir($dst['abs'])) {
                @mkdir($dst['abs'], 0755, true);
            }

            $written           = $inspector->extract($zipFile, $dst['abs'], $entries, $overwrite);
            $result['written'] = \count($written);
            unset($result['entries']);

            return $result;
        } finally {
            if ($tmp) {
                @unlink($tmp);
            }
        }
    }

    /**
     * Search inside text files.
     *
     * @return array<string, mixed>
     */
    public function search(Context $ctx, string $path, string $text, string $via, bool $regex = false, bool $caseSensitive = false): array
    {
        $loc = $this->resolve($ctx, $path, $via, false, true);
        $this->requireTree($ctx, $loc);

        if (!is_dir($loc['abs'])) {
            throw ApiException::notFound('COM_SITEMANAGER_ERR_FOLDER_NOT_FOUND');
        }

        if ($text === '') {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_PARAM_REQUIRED', 'text');
        }

        $pattern = $regex ? '~' . str_replace('~', '\\~', $text) . '~u' . ($caseSensitive ? '' : 'i') : null;

        if ($pattern !== null && @preg_match($pattern, '') === false) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_REGEX');
        }

        $phpOk   = $loc['php'] && $this->phpOk($ctx, Features::READ, self::folderOf($loc['rel'], true));
        $results = [];
        $scanned = 0;
        $it      = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($loc['abs'], \FilesystemIterator::SKIP_DOTS));

        foreach ($it as $item) {
            /** @var \SplFileInfo $item */
            $abs = str_replace('\\', '/', $item->getPathname());

            if ($item->isLink() || !$item->isFile() || $item->getSize() > 2097152 || $this->isBackupPath($abs)) {
                continue;
            }

            $name = $item->getFilename();

            if (!FileTypes::isText($name) || !$this->readableInside($abs, $name, $phpOk)) {
                continue;
            }

            $rel = ltrim(($loc['rel'] === '' ? '' : $loc['rel'] . '/') . substr($abs, \strlen($loc['abs']) + 1), '/');

            $scanned++;
            // The same masks as for reading the file: a search must not show what a read hides
            $lines = preg_split('/\r\n|\n|\r/', $this->protectedContent($abs, (string) file_get_contents($abs))) ?: [];

            foreach ($lines as $n => $line) {
                $hit = $pattern !== null ? preg_match($pattern, $line) === 1 : ($caseSensitive ? str_contains($line, $text) : stripos($line, $text) !== false);

                if ($hit) {
                    $results[] = ['path' => $rel, 'line' => $n + 1, 'text' => mb_substr(trim($line, " \f\n\r\t\v\0"), 0, 300)];

                    if (\count($results) >= self::MAX_SEARCH_RESULTS) {
                        break 2;
                    }
                }
            }

            if ($scanned > 20000) {
                break;
            }
        }

        return ['path' => $loc['rel'], 'text' => $text, 'matches' => $results, 'files_scanned' => $scanned, 'truncated' => \count($results) >= self::MAX_SEARCH_RESULTS];
    }

    private function tmpDir(): string
    {
        $dir = $this->root . '/tmp';

        return is_dir($dir) && is_writable($dir) ? $dir : sys_get_temp_dir();
    }
}
