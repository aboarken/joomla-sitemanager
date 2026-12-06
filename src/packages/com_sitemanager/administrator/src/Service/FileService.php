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

        foreach ($areas as $id => $area) {
            if ($id === 'root' || \in_array($via, $area['features'], true)) {
                if ($via === 'php' && $area['kind'] !== 'template' && $id !== 'root') {
                    continue;
                }

                $out[$id] = $area;
            }
        }

        return $out;
    }

    /**
     * Resolve and check a path for an action.
     *
     * @param  string  $via    files | templates | php
     * @param  bool    $isDir  The path is (or will be) a folder
     *
     * @return array{abs: string, rel: string, area: string}
     */
    public function resolve(Context $ctx, string $path, string $via, bool $write, bool $isDir = false): array
    {
        $areas = $this->areasFor($ctx, $via, $write);

        if (!$areas) {
            throw ApiException::forbidden('outside_areas', 'COM_SITEMANAGER_ERR_OUTSIDE_AREAS');
        }

        $guard = new PathGuard($this->root, $areas);
        $loc   = $guard->locate($path);
        $rel   = $loc['rel'];
        $lower = strtolower($rel);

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
            if ($rel === '' || $rel === $areas[$loc['area']]['path']) {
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
                if (!$this->allows($ctx, 'php', Features::WRITE)) {
                    throw ApiException::forbidden('never_write', 'COM_SITEMANAGER_ERR_SERVER_CONFIG_FILE');
                }
            } elseif (!$isDir && FileTypes::isNeverWritable($base)) {
                throw ApiException::forbidden('never_write', 'COM_SITEMANAGER_ERR_NEVER_WRITE');
            }

            // A folder path that contains own files (e.g. "plugins/system") cannot be changed as a whole
            if ($isDir) {
                foreach (['administrator/components/com_sitemanager', 'api/components/com_sitemanager', 'plugins/webservices/sitemanager', 'plugins/system/sitemanager', 'media/com_sitemanager'] as $own) {
                    if (str_starts_with($own . '/', $lower . '/')) {
                        throw ApiException::forbidden('never_write', 'COM_SITEMANAGER_ERR_OWN_FILES');
                    }
                }

                if ($lower === 'administrator' || $lower === 'api' || $lower === 'libraries' || $lower === 'plugins' || $lower === 'includes') {
                    throw ApiException::forbidden('never_write', 'COM_SITEMANAGER_ERR_SYSTEM_FOLDER');
                }
            }
        }

        if (!$isDir && basename($rel) !== '') {
            $isServerConfig = \in_array(strtolower(basename($rel)), ['.htaccess', 'web.config', '.user.ini'], true);
            $phpOk          = $this->allows($ctx, 'php', $write ? Features::WRITE : Features::READ);

            if ($isServerConfig) {
                if (!$phpOk && $write) {
                    throw ApiException::forbidden('never_write', 'COM_SITEMANAGER_ERR_SERVER_CONFIG_FILE');
                }
            } else {
                $this->types()->assertAllowedName($rel, $phpOk);
            }
        }

        return $loc;
    }

    // ------------------------------------------------------------------ reading

    /**
     * @return array<string, mixed>
     */
    public function areasInfo(Context $ctx, string $via): array
    {
        $out = [];

        foreach ($this->areasFor($ctx, $via, false) as $id => $area) {
            $abs   = $this->root . ($area['path'] === '' ? '' : '/' . $area['path']);
            $out[] = [
                'id'       => $id,
                'path'     => $area['path'] === '' ? '/' : $area['path'],
                'kind'     => $area['kind'],
                'exists'   => is_dir($abs),
                'writable' => $this->allows($ctx, $id === 'root' ? 'wholesite' : $via, Features::WRITE) && is_dir($abs) && is_writable($abs),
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

        if (!is_dir($loc['abs'])) {
            throw ApiException::notFound('COM_SITEMANAGER_ERR_FOLDER_NOT_FOUND');
        }

        $items = [];
        $iter  = $recursive
            ? new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($loc['abs'], \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST)
            : new \FilesystemIterator($loc['abs'], \FilesystemIterator::SKIP_DOTS);

        $backupDir = $this->services->backups()->dir();

        foreach ($iter as $item) {
            /** @var \SplFileInfo $item */
            $abs = str_replace('\\', '/', $item->getPathname());

            if ($abs === $backupDir || str_starts_with($abs, $backupDir . '/')) {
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
        $out['sha256'] = hash('sha256', $data);

        if (strtolower($loc['rel']) === 'configuration.php') {
            $data = self::maskConfiguration($data);
        }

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
        foreach (LockoutGuard::SECRET_CONFIG as $key) {
            $php = (string) preg_replace_callback(
                '/(public\s+\$' . preg_quote($key, '/') . '\s*=\s*)([\'"])(.*?)(?<!\\\\)\2\s*;/s',
                static fn ($m) => $m[1] . "'" . ($m[3] === '' ? 'not set' : 'set') . "';",
                $php
            );
        }

        return $php;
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

        if (FileTypes::isPhpType($rel) && $ext !== 'ini') {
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

        if ($expectSha !== null && $expectSha !== '' && $exists && !hash_equals($expectSha, (string) hash_file('sha256', $loc['abs']))) {
            throw ApiException::conflict('changed', 'COM_SITEMANAGER_ERR_FILE_CHANGED');
        }

        [$data, $notes] = $this->checkContent($loc['rel'], $data);
        $dir            = \dirname($loc['abs']);

        if (!is_dir($dir) && !$createFolders) {
            throw ApiException::notFound('COM_SITEMANAGER_ERR_FOLDER_NOT_FOUND');
        }

        $result = [
            'path'    => $loc['rel'],
            'action'  => $exists ? 'update' : 'create',
            'size'    => \strlen($data),
            'sha256'  => hash('sha256', $data),
        ] + $notes;

        if ($exists) {
            $old              = (string) file_get_contents($loc['abs']);
            $result['changed'] = $old !== $data;
            $result['previous_size'] = \strlen($old);

            if (FileTypes::isText($loc['rel']) && \strlen($old) < 2000000 && \strlen($data) < 2000000) {
                $result['diff'] = self::diffSummary($old, $data);
            }
        }

        if ($ctx->dryRun) {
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

        if ($folder) {
            $this->assertFolderContents($ctx, $src['abs'], $via, $dst['rel']);
        }

        $result = ['from' => $src['rel'], 'to' => $dst['rel'], 'type' => $folder ? 'folder' : 'file'];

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

        if (file_exists($dst['abs']) && (!$overwrite || $folder)) {
            throw ApiException::conflict('exists', 'COM_SITEMANAGER_ERR_EXISTS');
        }

        if ($folder && str_starts_with($dst['abs'] . '/', $src['abs'] . '/')) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_MOVE_INTO_SELF');
        }

        $count = 1;

        if ($folder) {
            $count = $this->assertFolderContents($ctx, $src['abs'], $via, $dst['rel']);
        } else {
            $this->types()->assertSize($dst['rel'], (int) filesize($src['abs']));
        }

        $result = ['from' => $src['rel'], 'to' => $dst['rel'], 'type' => $folder ? 'folder' : 'file', 'files' => $count];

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

            if (!@copy($src['abs'], $dst['abs'])) {
                throw new ApiException(500, 'write_failed', Lang::t('COM_SITEMANAGER_ERR_WRITE_FAILED'));
            }
        }

        return $result;
    }

    /**
     * Every file inside a folder that is moved/copied must be allowed at the destination; no symlinks.
     */
    private function assertFolderContents(Context $ctx, string $abs, string $via, string $destRel): int
    {
        $count = 0;
        $phpOk = $this->allows($ctx, 'php', Features::WRITE);
        $it    = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($abs, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST);

        foreach ($it as $item) {
            /** @var \SplFileInfo $item */
            if ($item->isLink()) {
                throw ApiException::forbidden('symlink', 'COM_SITEMANAGER_ERR_SYMLINK');
            }

            if ($item->isFile()) {
                $name = $item->getFilename();

                if (FileTypes::isNeverWritable($name)) {
                    throw ApiException::forbidden('never_write', 'COM_SITEMANAGER_ERR_NEVER_WRITE');
                }

                $this->types()->assertAllowedName($name, $phpOk);
                $count++;
            }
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

            $this->assertFolderContents($ctx, $loc['abs'], $via, $loc['rel']);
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

        if (!is_dir($loc['abs'])) {
            throw ApiException::notFound('COM_SITEMANAGER_ERR_FOLDER_NOT_FOUND');
        }

        $tmp = tempnam($this->tmpDir(), 'smzip');
        $zip = new \ZipArchive();

        if ($tmp === false || $zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new ApiException(500, 'zip_failed', Lang::t('COM_SITEMANAGER_ERR_ZIP_FAILED'));
        }

        $exclude = [$this->services->backups()->dir()];
        $phpOk   = $this->allows($ctx, 'php', Features::READ);
        $count   = 0;
        $total   = 0;
        $max     = $this->types()->maxBytes('a.zip');
        $it      = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($loc['abs'], \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST);

        foreach ($it as $item) {
            /** @var \SplFileInfo $item */
            $abs = str_replace('\\', '/', $item->getPathname());

            if ($item->isLink() || \in_array($abs, $exclude, true) || str_starts_with($abs, $exclude[0] . '/')) {
                continue;
            }

            $local = substr($abs, \strlen($loc['abs']) + 1);

            if ($item->isDir()) {
                $zip->addEmptyDir($local);
                continue;
            }

            // Files that may not be read are left out (e.g. PHP files without the PHP files feature)
            if (FileTypes::isPhpType($local) && !$phpOk || strtolower($local) === 'configuration.php') {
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
        $dst     = $this->resolve($ctx, $target, $via, true, true);
        $tmp     = null;
        $zipFile = null;

        if ($zipPath !== null && $zipPath !== '') {
            $src = $this->resolve($ctx, $zipPath, $via, false);

            if (!is_file($src['abs'])) {
                throw ApiException::notFound('COM_SITEMANAGER_ERR_FILE_NOT_FOUND');
            }

            $zipFile = $src['abs'];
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
            $phpOk     = $this->allows($ctx, 'php', Features::WRITE);
            $inspector = new ZipInspector($this->types(), new SvgSanitizer());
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

        $phpOk   = $this->allows($ctx, 'php', Features::READ);
        $results = [];
        $scanned = 0;
        $backup  = $this->services->backups()->dir();
        $it      = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($loc['abs'], \FilesystemIterator::SKIP_DOTS));

        foreach ($it as $item) {
            /** @var \SplFileInfo $item */
            $abs = str_replace('\\', '/', $item->getPathname());

            if ($item->isLink() || !$item->isFile() || $item->getSize() > 2097152 || str_starts_with($abs, $backup . '/')) {
                continue;
            }

            $name = $item->getFilename();

            if (!FileTypes::isText($name) || (FileTypes::isPhpType($name) && !$phpOk)) {
                continue;
            }

            $rel = ltrim(($loc['rel'] === '' ? '' : $loc['rel'] . '/') . substr($abs, \strlen($loc['abs']) + 1), '/');

            if (strtolower($rel) === 'configuration.php') {
                continue;
            }

            $scanned++;
            $lines = file($abs, FILE_IGNORE_NEW_LINES) ?: [];

            foreach ($lines as $n => $line) {
                $hit = $pattern !== null ? preg_match($pattern, $line) === 1 : ($caseSensitive ? str_contains($line, $text) : stripos($line, $text) !== false);

                if ($hit) {
                    $results[] = ['path' => $rel, 'line' => $n + 1, 'text' => mb_substr(trim($line), 0, 300)];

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
