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
 * Checks every file inside a zip before anything is extracted. One bad file rejects the whole zip.
 */
final class ZipInspector
{
    public const MAX_ENTRIES = 20000;

    /** Highest allowed compression ratio for a single file (zip bombs) */
    public const MAX_RATIO = 200;

    public function __construct(private readonly FileTypes $types, private readonly ?SvgSanitizer $svg = null, private readonly ?PhpLinter $linter = null)
    {
    }

    /**
     * @param  bool  $phpAllowed  PHP-type files may be inside
     * @param  int   $maxTotal    Maximum total uncompressed size
     *
     * @return list<array{name: string, size: int, dir: bool, index: int}>
     */
    public function inspect(string $zipFile, bool $phpAllowed, int $maxTotal): array
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new ApiException(500, 'zip_unavailable', Lang::t('COM_SITEMANAGER_ERR_ZIP_UNAVAILABLE'));
        }

        $zip = new \ZipArchive();

        if ($zip->open($zipFile, \ZipArchive::RDONLY) !== true) {
            throw new ApiException(422, 'zip_invalid', Lang::t('COM_SITEMANAGER_ERR_ZIP_INVALID'));
        }

        try {
            if ($zip->numFiles > self::MAX_ENTRIES) {
                throw new ApiException(422, 'zip_invalid', Lang::t('COM_SITEMANAGER_ERR_ZIP_TOO_MANY', self::MAX_ENTRIES));
            }

            $entries = [];
            $total   = 0;
            $seen    = [];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);

                if ($stat === false) {
                    throw new ApiException(422, 'zip_invalid', Lang::t('COM_SITEMANAGER_ERR_ZIP_INVALID'));
                }

                $raw  = (string) $stat['name'];
                $isDir = str_ends_with($raw, '/');

                try {
                    $name = PathGuard::normalise($raw);
                } catch (ApiException) {
                    throw $this->entryError($raw, Lang::t('COM_SITEMANAGER_ERR_PATH_INVALID'));
                }

                if ($name === '' || str_starts_with(str_replace('\\', '/', $raw), '/')) {
                    throw $this->entryError($raw, Lang::t('COM_SITEMANAGER_ERR_PATH_INVALID'));
                }

                if (isset($seen[strtolower($name)])) {
                    throw $this->entryError($raw, Lang::t('COM_SITEMANAGER_ERR_ZIP_DUPLICATE'));
                }

                $seen[strtolower($name)] = true;

                // Symlinks inside zips (unix mode in the external attributes) are never accepted
                if ($zip->getExternalAttributesIndex($i, $opsys, $attr) && $opsys === \ZipArchive::OPSYS_UNIX) {
                    $mode = ($attr >> 16) & 0xF000;

                    if ($mode === 0xA000) {
                        throw $this->entryError($raw, Lang::t('COM_SITEMANAGER_ERR_SYMLINK'));
                    }
                }

                if ($isDir) {
                    $entries[] = ['name' => $name, 'size' => 0, 'dir' => true, 'index' => $i];
                    continue;
                }

                if (FileTypes::isNeverWritable($name)) {
                    throw $this->entryError($raw, Lang::t('COM_SITEMANAGER_ERR_NEVER_WRITE'));
                }

                try {
                    $this->types->assertAllowedName($name, $phpAllowed);
                    $this->types->assertSize($name, (int) $stat['size']);
                } catch (ApiException $e) {
                    throw $this->entryError($raw, $e->getMessage(), $e->status);
                }

                $size  = (int) $stat['size'];
                $csize = max(1, (int) $stat['comp_size']);

                if ($size > 1048576 && $size / $csize > self::MAX_RATIO) {
                    throw $this->entryError($raw, Lang::t('COM_SITEMANAGER_ERR_ZIP_BOMB'));
                }

                $total += $size;

                if ($total > $maxTotal) {
                    throw new ApiException(413, 'too_large', Lang::t('COM_SITEMANAGER_ERR_TOO_LARGE', round($maxTotal / 1048576, 1)));
                }

                // Real content check, on the whole file (its size was checked above)
                $data = $zip->getFromIndex($i);

                if ($data === false) {
                    throw $this->entryError($raw, Lang::t('COM_SITEMANAGER_ERR_ZIP_INVALID'));
                }

                try {
                    $this->types->assertContent($name, $data);

                    if ($this->svg && FileTypes::extension($name) === 'svg') {
                        $this->svg->clean($data);
                    }

                    // PHP files are syntax-checked exactly like a single PHP file write
                    if ($this->linter && FileTypes::isPhpType($name) && !\in_array(FileTypes::extension($name), ['ini', 'xml'], true)) {
                        $lint = $this->linter->lint($data);

                        if (!$lint['ok']) {
                            throw new ApiException(422, 'php_syntax_error', Lang::t('COM_SITEMANAGER_ERR_PHP_SYNTAX', (string) $lint['error'], (string) ($lint['line'] ?? '?')));
                        }
                    }
                } catch (ApiException $e) {
                    throw $this->entryError($raw, $e->getMessage(), $e->status);
                }

                $entries[] = ['name' => $name, 'size' => $size, 'dir' => false, 'index' => $i];
            }

            return $entries;
        } finally {
            $zip->close();
        }
    }

    /**
     * Extract an inspected zip into $target, file by file (never with extractTo on unchecked names).
     * SVG files are cleaned on the way.
     *
     * @param  list<array{name: string, size: int, dir: bool}>  $entries  From inspect()
     *
     * @return list<string>  Written relative names
     */
    public function extract(string $zipFile, string $target, array $entries, bool $overwrite): array
    {
        $zip = new \ZipArchive();

        if ($zip->open($zipFile, \ZipArchive::RDONLY) !== true) {
            throw new ApiException(422, 'zip_invalid', Lang::t('COM_SITEMANAGER_ERR_ZIP_INVALID'));
        }

        $written = [];

        try {
            foreach ($entries as $entry) {
                $dest = rtrim($target, '/') . '/' . $entry['name'];

                if ($entry['dir']) {
                    if (!is_dir($dest) && !mkdir($dest, 0755, true) && !is_dir($dest)) {
                        throw new ApiException(500, 'write_failed', Lang::t('COM_SITEMANAGER_ERR_WRITE_FAILED'));
                    }

                    continue;
                }

                if (!$overwrite && file_exists($dest)) {
                    continue;
                }

                if (is_link($dest)) {
                    throw new ApiException(403, 'symlink', Lang::t('COM_SITEMANAGER_ERR_SYMLINK'));
                }

                $dir = \dirname($dest);

                if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
                    throw new ApiException(500, 'write_failed', Lang::t('COM_SITEMANAGER_ERR_WRITE_FAILED'));
                }

                // By index: names were normalised, and the index is the entry that was inspected
                $data = isset($entry['index']) ? $zip->getFromIndex((int) $entry['index']) : $zip->getFromName($entry['name']);

                if ($data === false) {
                    throw new ApiException(422, 'zip_invalid', Lang::t('COM_SITEMANAGER_ERR_ZIP_INVALID'));
                }

                if ($this->svg && FileTypes::extension($entry['name']) === 'svg') {
                    $data = $this->svg->clean($data);
                }

                if (file_put_contents($dest, $data) === false) {
                    throw new ApiException(500, 'write_failed', Lang::t('COM_SITEMANAGER_ERR_WRITE_FAILED'));
                }

                $written[] = $entry['name'];
            }
        } finally {
            $zip->close();
        }

        return $written;
    }

    private function entryError(string $name, string $reason, int $status = 422): ApiException
    {
        return new ApiException($status, 'zip_rejected', Lang::t('COM_SITEMANAGER_ERR_ZIP_ENTRY', mb_substr($name, 0, 200), $reason), ['entry' => mb_substr($name, 0, 200)]);
    }
}
