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

/**
 * Resolves the paths that API clients send into absolute paths inside the allowed areas.
 *
 * Paths are always relative to the Joomla root, using forward slashes, e.g. "images/banners/a.jpg".
 * Every check runs here: no "..", no null bytes, no absolute paths, and the real path (symlinks resolved)
 * must stay inside the area the path belongs to.
 */
final class PathGuard
{
    private string $root;

    /**
     * @param  string  $root   The Joomla root folder
     * @param  array<string, array{path: string, label?: string, feature?: string, mode?: int}>  $areas
     *         area id => relative folder ('' = whole site)
     */
    public function __construct(string $root, private array $areas)
    {
        $real = realpath($root);

        if ($real === false) {
            throw new \InvalidArgumentException('Root folder does not exist');
        }

        $this->root = rtrim(str_replace('\\', '/', $real), '/');

        foreach ($this->areas as $id => $area) {
            $this->areas[$id]['path'] = trim(str_replace('\\', '/', $area['path']), '/');
        }
    }

    public function root(): string
    {
        return $this->root;
    }

    /**
     * @return array<string, array{path: string, label?: string, feature?: string, mode?: int}>
     */
    public function areas(): array
    {
        return $this->areas;
    }

    /**
     * Clean a client path. Throws on anything suspicious.
     */
    public static function normalise(string $path): string
    {
        if (str_contains($path, "\0")) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_PATH_INVALID');
        }

        $path = str_replace('\\', '/', trim($path, " \f\n\r\t\v\0"));

        // Absolute paths, Windows drives, UNC paths and stream wrappers are never accepted.
        if (preg_match('#^([a-zA-Z]:|//|[a-zA-Z][a-zA-Z0-9+.-]*://)#', $path)) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_PATH_INVALID');
        }

        $parts = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..' || preg_match('/[\x00-\x1F\x7F]/', $segment) || rtrim($segment, '. ') !== $segment) {
                // ".." is never allowed; trailing dots and spaces are rejected (Windows quietly strips them).
                throw ApiException::badRequest('COM_SITEMANAGER_ERR_PATH_INVALID');
            }

            // Windows: reserved characters (also alternate data streams "a.php:.jpg"), 8.3 short names
            // ("CONFIG~1.PHP" is configuration.php) and device names would get around every name rule.
            if (
                preg_match('/[:*?"<>|]/', $segment) || preg_match('/~\d/', $segment)
                || preg_match('/^(con|prn|aux|nul|com\d|lpt\d)(\.|$)/i', $segment)
            ) {
                throw ApiException::badRequest('COM_SITEMANAGER_ERR_PATH_INVALID');
            }

            $parts[] = $segment;
        }

        return implode('/', $parts);
    }

    /**
     * Find the area a relative path belongs to (the most specific one wins).
     *
     * @param  list<string>|null  $onlyAreas  Restrict to these area ids
     *
     * @return array{area: string, rel: string, abs: string}
     */
    public function locate(string $path, ?array $onlyAreas = null): array
    {
        $rel  = self::normalise($path);
        $best = null;

        foreach ($this->areas as $id => $area) {
            if ($onlyAreas !== null && !\in_array($id, $onlyAreas, true)) {
                continue;
            }

            $base = $area['path'];

            if ($base === '' || $rel === $base || str_starts_with($rel, $base . '/')) {
                if ($best === null || \strlen($base) > \strlen($this->areas[$best]['path'])) {
                    $best = $id;
                }
            }
        }

        if ($best === null) {
            throw ApiException::forbidden('outside_areas', 'COM_SITEMANAGER_ERR_OUTSIDE_AREAS');
        }

        $abs = $this->root . ($rel === '' ? '' : '/' . $rel);
        $this->assertInside($abs, $this->areaRoot($best));

        return ['area' => $best, 'rel' => $rel, 'abs' => $abs];
    }

    public function areaRoot(string $id): string
    {
        $path = $this->areas[$id]['path'] ?? null;

        if ($path === null) {
            throw ApiException::forbidden('outside_areas', 'COM_SITEMANAGER_ERR_OUTSIDE_AREAS');
        }

        return $this->root . ($path === '' ? '' : '/' . $path);
    }

    /**
     * Make sure the real location of $abs (or of its nearest existing parent) is inside $areaRoot.
     * This defeats symlinks that point outside the area.
     */
    public function assertInside(string $abs, string $areaRoot): void
    {
        $realRoot = realpath($areaRoot);

        if ($realRoot === false) {
            // The area folder itself does not exist yet: check against the Joomla root instead.
            $realRoot = $this->root;
        }

        $realRoot = rtrim(str_replace('\\', '/', $realRoot), '/');
        $probe    = $abs;
        $suffix   = '';

        // Walk up to the nearest existing path. Dangling symlinks count as existing (and are refused).
        while (!file_exists($probe) && !is_link($probe)) {
            $parent = \dirname($probe);

            if ($parent === $probe) {
                throw ApiException::forbidden('outside_areas', 'COM_SITEMANAGER_ERR_OUTSIDE_AREAS');
            }

            $suffix = '/' . basename($probe) . $suffix;
            $probe  = $parent;
        }

        $real = realpath($probe);

        if ($real === false) {
            // Dangling symlink
            throw ApiException::forbidden('symlink', 'COM_SITEMANAGER_ERR_SYMLINK');
        }

        $real = rtrim(str_replace('\\', '/', $real), '/');

        if ($real !== $realRoot && !str_starts_with($real . '/', $realRoot . '/')) {
            throw ApiException::forbidden('symlink', 'COM_SITEMANAGER_ERR_SYMLINK');
        }

        // The area root itself must be inside the Joomla root (or be it).
        if ($realRoot !== $this->root && !str_starts_with($realRoot . '/', $this->root . '/')) {
            throw ApiException::forbidden('symlink', 'COM_SITEMANAGER_ERR_SYMLINK');
        }
    }

    /**
     * Convert an absolute path back into a path relative to the Joomla root (never reveals server paths).
     */
    public function relative(string $abs): string
    {
        $abs = str_replace('\\', '/', $abs);

        if ($abs === $this->root) {
            return '';
        }

        if (str_starts_with($abs, $this->root . '/')) {
            return substr($abs, \strlen($this->root) + 1);
        }

        return basename($abs);
    }

    /**
     * Remove absolute server paths from a message.
     */
    public static function maskPaths(string $message, string ...$roots): string
    {
        foreach ($roots as $r) {
            if ($r !== '') {
                $message = str_replace([$r, str_replace('/', '\\', $r)], '[site]', $message);
            }
        }

        // Anything else that looks like an absolute path
        return (string) preg_replace('#(?<![\w\]])(/(?:home|var|srv|usr|opt|tmp|www|data|mnt|Users)[^\s\'"]*|[A-Za-z]:\\\\[^\s\'"]*)#', '[path]', $message);
    }
}
