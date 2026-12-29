<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Actions;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\FileService;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\FileTypes;

/**
 * Feature 20 - PHP files (Critical): PHP files in the site templates (overrides in html/, index.php, custom code),
 * and in the whole Joomla folder when Whole-site file access is on too.
 *
 * Every write is syntax-checked first and refused on errors. Writes always need two-step confirmation.
 */
final class PhpActions extends AbstractActions
{
    private const VIA = 'php';

    private const MAX = 2000;

    public function actions(): array
    {
        $path = ['path' => S::str('Path relative to the Joomla root, e.g. "templates/cassiopeia/html/com_content/article/default.php".')];

        return [
            $this->action('php_list', 'php', false, 'GET', 'php/files', 'List the PHP files in a folder (default: every allowed template folder). With Whole-site file access on, any folder of the site.', [
                'path' => S::str('Folder relative to the Joomla root (default: all template folders).'),
            ], [], [$this, 'list']),
            $this->action(
                'php_read',
                'php',
                false,
                'GET',
                'php/file',
                'Read a PHP file (configuration.php is shown with its secrets masked).',
                $path,
                ['path'],
                fn ($p, $c) => $this->services->files()->readFile($c, (string) $p['path'], self::VIA, 'utf8')
            ),
            $this->action('php_write', 'php', true, 'PUT', 'php/file', 'Create or replace a PHP file, e.g. a template override. The code is syntax-checked first and refused on errors; the previous version is backed up. Always needs two-step confirmation.', $path + [
                'content'         => S::str('The complete PHP code.'),
                'expected_sha256' => S::str('Only write when the current file still has this SHA-256 (from php_read).'),
            ], ['path', 'content'], [$this, 'write'], ['destructive' => true]),
            $this->action(
                'php_delete',
                'php',
                true,
                'DELETE',
                'php/file',
                'Delete a PHP file (for example a template override). It is backed up first. Always needs two-step confirmation.',
                $path,
                ['path'],
                fn ($p, $c) => $this->services->files()->deleteFile($c, (string) $p['path'], self::VIA)
            ),
            $this->action('php_lint', 'php', false, 'POST', 'php/lint', 'Check PHP code for syntax errors without writing anything.', [
                'content' => S::str('The PHP code to check.'),
            ], ['content'], [$this, 'lint']),
            $this->action('php_overrides_list', 'php', false, 'GET', 'php/overrides', 'List the template overrides (files in templates/{template}/html/) of the allowed templates, with the original layout each one overrides when it can be found.', [
                'template' => S::str('Only this template.'),
            ], [], [$this, 'overrides']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function list(array $p, Context $ctx): array
    {
        $files = $this->services->files();
        $roots = [];

        if (!empty($p['path'])) {
            $loc = $files->resolve($ctx, (string) $p['path'], self::VIA, false, true);

            if (!is_dir($loc['abs'])) {
                throw ApiException::notFound('COM_SITEMANAGER_ERR_FOLDER_NOT_FOUND');
            }

            $roots[] = $loc;
        } else {
            foreach ($files->areasFor($ctx, self::VIA, false) as $id => $area) {
                if ($id === 'root') {
                    continue;
                }

                $abs = $this->services->root() . '/' . $area['path'];

                if (is_dir($abs)) {
                    $roots[] = ['abs' => $abs, 'rel' => $area['path'], 'area' => $id];
                }
            }
        }

        $items  = [];
        $backup = $this->services->backups()->dir();

        foreach ($roots as $root) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root['abs'], \FilesystemIterator::SKIP_DOTS));

            foreach ($it as $item) {
                /** @var \SplFileInfo $item */
                $abs = str_replace('\\', '/', $item->getPathname());

                if ($item->isLink() || !$item->isFile() || $this->services->files()->isBackupPath($abs) || !FileTypes::isPhpType($item->getFilename())) {
                    continue;
                }

                $rel     = ltrim(($root['rel'] === '' ? '' : $root['rel'] . '/') . substr($abs, \strlen($root['abs']) + 1), '/');

                // "Limited to": only files in the chosen folders
                $folder = FileService::folderOf($rel, false);

                if (
                    !$this->services->gateway()->allowsItem($ctx, 'php', Features::READ, $folder)
                    || ($root['area'] === 'root' && !$this->services->gateway()->allowsItem($ctx, 'wholesite', Features::READ, $folder))
                ) {
                    continue;
                }

                $items[] = ['path' => $rel, 'size' => $item->getSize(), 'modified' => gmdate('c', (int) $item->getMTime())];

                if (\count($items) >= self::MAX) {
                    break 2;
                }
            }
        }

        usort($items, static fn ($a, $b) => strcmp($a['path'], $b['path']));

        return ['items' => $items, 'total' => \count($items), 'truncated' => \count($items) >= self::MAX];
    }

    /**
     * @return array<string, mixed>
     */
    public function write(array $p, Context $ctx): array
    {
        if (!FileTypes::isPhpType((string) $p['path']) && !\in_array(strtolower(basename((string) $p['path'])), ['.htaccess', 'web.config'], true)) {
            throw new ApiException(415, 'type_not_php', Lang::t('COM_SITEMANAGER_ERR_PHP_ONLY'));
        }

        return $this->services->files()->writeFile($ctx, (string) $p['path'], self::VIA, (string) $p['content'], true, $p['expected_sha256'] ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    public function lint(array $p, Context $ctx): array
    {
        $code = (string) $p['content'];

        if (\strlen($code) > 5 * 1048576) {
            throw new ApiException(413, 'too_large', Lang::t('COM_SITEMANAGER_ERR_TOO_LARGE', 5));
        }

        $result = $this->services->files()->linter()->lint($code);

        return ['valid' => $result['ok'], 'error' => $result['error'], 'line' => $result['line'], 'method' => $result['method']];
    }

    /**
     * @return array<string, mixed>
     */
    public function overrides(array $p, Context $ctx): array
    {
        $root  = $this->services->root();
        $only  = (string) ($p['template'] ?? '');
        $out   = [];

        foreach ($this->services->files()->areasFor($ctx, self::VIA, false) as $id => $area) {
            if (($area['kind'] ?? '') !== 'template' || !isset($area['template'])) {
                continue;
            }

            $template = (string) $area['template'];

            if ($only !== '' && $only !== $template) {
                continue;
            }

            $html  = $root . '/templates/' . $template . '/html';
            $items = [];

            if (is_dir($html)) {
                $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($html, \FilesystemIterator::SKIP_DOTS));

                foreach ($it as $item) {
                    /** @var \SplFileInfo $item */
                    if ($item->isLink() || !$item->isFile() || !FileTypes::isPhpType($item->getFilename())) {
                        continue;
                    }

                    $sub     = substr(str_replace('\\', '/', $item->getPathname()), \strlen($html) + 1);

                    if (!$this->services->gateway()->allowsItem($ctx, 'php', Features::READ, FileService::folderOf('templates/' . $template . '/html/' . $sub, false))) {
                        continue;
                    }

                    $items[] = [
                        'path'     => 'templates/' . $template . '/html/' . $sub,
                        'overrides' => self::original($root, $sub),
                        'modified' => gmdate('c', (int) $item->getMTime()),
                    ];

                    if (\count($items) >= self::MAX) {
                        break;
                    }
                }
            }

            usort($items, static fn ($a, $b) => strcmp($a['path'], $b['path']));
            $out[] = ['template' => $template, 'overrides' => $items];
        }

        return ['templates' => $out];
    }

    /**
     * The core layout an override replaces, relative to the Joomla root, or null.
     */
    private static function original(string $root, string $sub): ?string
    {
        $parts = explode('/', $sub);
        $first = $parts[0] ?? '';
        $candidates = [];

        if (str_starts_with($first, 'com_') && \count($parts) >= 3) {
            // com_content/article/default.php -> components/com_content/tmpl/article/default.php
            $candidates[] = 'components/' . $first . '/tmpl/' . implode('/', \array_slice($parts, 1));
        } elseif (str_starts_with($first, 'mod_') && \count($parts) >= 2) {
            $candidates[] = 'modules/' . $first . '/tmpl/' . implode('/', \array_slice($parts, 1));
        } elseif ($first === 'layouts' && \count($parts) >= 2) {
            $rest = implode('/', \array_slice($parts, 1));
            $candidates[] = 'layouts/' . $rest;

            if (str_starts_with($parts[1], 'com_') && \count($parts) >= 3) {
                $candidates[] = 'components/' . $parts[1] . '/layouts/' . implode('/', \array_slice($parts, 2));
            }
        } elseif (str_starts_with($first, 'plg_') && \count($parts) >= 2) {
            $bits = explode('_', $first, 3);

            if (\count($bits) === 3) {
                $candidates[] = 'plugins/' . $bits[1] . '/' . $bits[2] . '/tmpl/' . implode('/', \array_slice($parts, 1));
            }
        }

        foreach ($candidates as $c) {
            if (is_file($root . '/' . $c)) {
                return $c;
            }
        }

        return null;
    }
}
