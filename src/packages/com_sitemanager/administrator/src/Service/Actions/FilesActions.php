<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Actions;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\FileService;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\FileTypes;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\PathGuard;

/**
 * Feature 4 - Media and files: files and folders in the allowed areas.
 * With "Whole-site file access" on, the same tools reach the whole Joomla folder.
 *
 * The Templates feature (5) and the PHP files feature (20) reuse these handlers with their own tools.
 */
class FilesActions extends AbstractActions
{
    protected string $via = 'files';

    protected string $feature = 'files';

    protected string $prefix = 'files';

    protected string $folderPrefix = 'folders';

    protected string $base = '';

    public function actions(): array
    {
        $f   = $this->feature;
        $b   = $this->base;
        $fp  = $this->prefix;
        $dp  = $this->folderPrefix;
        $path = ['path' => S::str('Path relative to the Joomla root, e.g. "images/banners" or "templates/cassiopeia/css/user.css".')];

        return [
            $this->action($fp . '_areas', $f, false, 'GET', $b . 'areas', 'List the folders (allowed areas) these tools can reach, the allowed file types and the size limits.', [], [], fn ($p, $c) => $this->files()->areasInfo($c, $this->via)),
            $this->action($fp . '_list', $f, false, 'GET', $b . 'files', 'List the files and folders in a folder.', $path + [
                'recursive' => S::bool('Include sub-folders (at most 2000 items).'),
            ], ['path'], fn ($p, $c) => $this->files()->listFolder($c, (string) $p['path'], $this->via, (bool) ($p['recursive'] ?? false))),
            $this->action($fp . '_read', $f, false, 'GET', $b . 'file', 'Read a file. Text files come back as UTF-8 text, other files as base64.', $path + [
                'encoding' => S::enum('auto (default), utf8, base64, or info (metadata only).', ['auto', 'utf8', 'base64', 'info']),
            ], ['path'], fn ($p, $c) => $this->files()->readFile($c, (string) $p['path'], $this->via, (string) ($p['encoding'] ?? 'auto'))),
            $this->action($fp . '_write', $f, true, 'PUT', $b . 'file', 'Create or replace a file. The content type is checked, SVG files are cleaned, PHP files are syntax-checked. The previous version is backed up.', $path + [
                'content'        => S::str('The new content.'),
                'encoding'       => S::enum('utf8 (default) or base64.', ['utf8', 'base64']),
                'create_folders' => S::bool('Create missing folders (default true).'),
                'expected_sha256' => S::str('Only write when the current file still has this SHA-256 (from the read tool), to avoid overwriting someone else\'s change.'),
            ], ['path', 'content'], fn ($p, $c) => $this->files()->writeFile($c, (string) $p['path'], $this->via, FileService::decode((string) $p['content'], (string) ($p['encoding'] ?? 'utf8')), (bool) ($p['create_folders'] ?? true), $p['expected_sha256'] ?? null), [
                'confirm' => fn ($p, $c) => $this->needsConfirm($c, (string) ($p['path'] ?? '')),
                'confirmLocked' => true,
                'destructive' => true,
                'summary' => fn ($p, $c) => $this->summaryText('write', (string) $p['path'], $c, $p),
            ]),
            $this->action($fp . '_move', $f, true, 'PATCH', $b . 'file', 'Rename or move a file.', $path + [
                'to'        => S::str('New path relative to the Joomla root.'),
                'overwrite' => S::bool('Replace an existing file at the new path (default false).'),
            ], ['path', 'to'], fn ($p, $c) => $this->files()->move($c, (string) $p['path'], (string) $p['to'], $this->via, false, (bool) ($p['overwrite'] ?? false)), [
                'confirm' => fn ($p, $c) => $this->needsConfirm($c, (string) ($p['path'] ?? '')) || $this->needsConfirm($c, (string) ($p['to'] ?? '')),
            'confirmLocked' => true,
            ]),
            $this->action($fp . '_copy', $f, true, 'POST', $b . 'file/copy', 'Copy a file.', $path + [
                'to'        => S::str('Path of the copy, relative to the Joomla root.'),
                'overwrite' => S::bool('Replace an existing file (default false).'),
            ], ['path', 'to'], fn ($p, $c) => $this->files()->copy($c, (string) $p['path'], (string) $p['to'], $this->via, false, (bool) ($p['overwrite'] ?? false)), [
                'confirm' => fn ($p, $c) => $this->needsConfirm($c, (string) ($p['to'] ?? '')),
            'confirmLocked' => true,
            ]),
            $this->action(
                $fp . '_delete',
                $f,
                true,
                'DELETE',
                $b . 'file',
                'Delete a file (it is backed up first and can be restored).',
                $path,
                ['path'],
                fn ($p, $c) => $this->files()->deleteFile($c, (string) $p['path'], $this->via),
                [
                    'confirm' => fn ($p, $c) => $this->needsConfirm($c, (string) ($p['path'] ?? '')),
                'confirmLocked' => true,
                ]
            ),
            $this->action(
                $dp . '_create',
                $f,
                true,
                'POST',
                $b . 'folder',
                'Create a folder.',
                $path,
                ['path'],
                fn ($p, $c) => $this->files()->createFolder($c, (string) $p['path'], $this->via),
                [
                    'confirm' => fn ($p, $c) => $this->needsConfirm($c, (string) ($p['path'] ?? '')),
                'confirmLocked' => true,
                ]
            ),
            $this->action($dp . '_move', $f, true, 'PATCH', $b . 'folder', 'Rename or move a folder.', $path + [
                'to' => S::str('New path relative to the Joomla root.'),
            ], ['path', 'to'], fn ($p, $c) => $this->files()->move($c, (string) $p['path'], (string) $p['to'], $this->via, true), [
                'confirm' => fn ($p, $c) => $this->needsConfirm($c, (string) ($p['path'] ?? '')) || $this->needsConfirm($c, (string) ($p['to'] ?? '')) || $this->mayCarryPhp($c),
            'confirmLocked' => true,
            ]),
            $this->action($dp . '_copy', $f, true, 'POST', $b . 'folder/copy', 'Copy a folder with everything inside.', $path + [
                'to' => S::str('Path of the copy, relative to the Joomla root.'),
            ], ['path', 'to'], fn ($p, $c) => $this->files()->copy($c, (string) $p['path'], (string) $p['to'], $this->via, true), [
                'confirm' => fn ($p, $c) => $this->needsConfirm($c, (string) ($p['to'] ?? '')) || $this->mayCarryPhp($c),
            'confirmLocked' => true,
            ]),
            $this->action($dp . '_delete', $f, true, 'DELETE', $b . 'folder', 'Delete a folder. Always needs two-step confirmation. Non-empty folders only when "recursive" is true and the settings allow deleting whole folders.', $path + [
                'recursive' => S::bool('Delete the folder with everything inside (default false: empty folders only).'),
            ], ['path'], fn ($p, $c) => $this->files()->deleteFolder($c, (string) $p['path'], $this->via, (bool) ($p['recursive'] ?? false)), [
                'confirm' => true,
            ]),
            $this->action(
                $dp . '_zip',
                $f,
                false,
                'GET',
                $b . 'folder/zip',
                'Download a folder as a zip file.',
                $path,
                ['path'],
                fn ($p, $c) => $this->files()->zipFolder($c, (string) $p['path'], $this->via)
            ),
            $this->action($dp . '_unzip', $f, true, 'POST', $b . 'folder/unzip', 'Unzip a zip file into a folder. Every file inside is checked first; one file that breaks a rule rejects the whole zip.', [
                'path'       => S::str('Target folder, relative to the Joomla root.'),
                'zip_path'   => S::str('A zip file already on the site (relative path).'),
                'zip_base64' => S::str('Or the zip file itself, base64 encoded.'),
                'overwrite'  => S::bool('Replace existing files (default false).'),
            ], ['path'], fn ($p, $c) => $this->files()->unzip($c, $p['zip_path'] ?? null, $p['zip_base64'] ?? null, (string) $p['path'], $this->via, (bool) ($p['overwrite'] ?? false)), [
                'confirm' => fn ($p, $c) => $this->needsConfirm($c, (string) ($p['path'] ?? '')) || $this->mayCarryPhp($c),
                'confirmLocked' => true,
                'destructive' => true,
            ]),
            $this->action($fp . '_search', $f, false, 'GET', $b . 'search', 'Search for text inside the text files of a folder (at most 200 matches).', $path + [
                'text'           => S::str('Text to find.'),
                'regex'          => S::bool('Treat text as a regular expression.'),
                'case_sensitive' => S::bool('Match upper and lower case exactly.'),
            ], ['path', 'text'], fn ($p, $c) => $this->files()->search($c, (string) $p['path'], (string) $p['text'], $this->via, (bool) ($p['regex'] ?? false), (bool) ($p['case_sensitive'] ?? false))),
        ];
    }

    protected function files(): FileService
    {
        return $this->services->files();
    }

    /**
     * Two-step confirmation for writes that touch a Critical feature: PHP-type files, server configuration files,
     * and paths only reachable through Whole-site file access.
     */
    protected function needsConfirm(Context $ctx, string $path): bool
    {
        if ($path === '') {
            return false;
        }

        // The path as it will be used: "a.php " and "a.php/." are a.php once the path is cleaned up, and the question
        // must be asked about the file that is written, not about the text that was sent
        try {
            $rel = PathGuard::normalise($path);
        } catch (\Throwable) {
            // It will be refused; asking first does no harm
            return true;
        }

        if (FileTypes::isPhpType($rel) || FileTypes::isPhpType($path) || \in_array(strtolower(basename($rel)), ['.htaccess', 'web.config', '.user.ini'], true)) {
            return true;
        }

        foreach ($this->services->areas()->all(false) as $id => $area) {
            if (\in_array($this->via, $area['features'], true) && ($rel === $area['path'] || str_starts_with($rel, $area['path'] . '/'))) {
                return false;
            }
        }

        // Only reachable through Whole-site file access (Critical)
        return $this->services->gateway()->allows($ctx, 'wholesite', Features::WRITE);
    }

    /**
     * A whole folder or a zip can carry PHP files, which are only ever written for a user with PHP files on Read and
     * write: for that user, copying, moving or unzipping a folder is confirmed like writing a PHP file.
     */
    protected function mayCarryPhp(Context $ctx): bool
    {
        return $this->services->gateway()->allows($ctx, 'php', Features::WRITE);
    }

    /**
     * @param  array<string, mixed>  $p
     */
    protected function summaryText(string $verb, string $path, Context $ctx, array $p): string
    {
        $ctx->dryRun = true;

        try {
            $preview = $this->files()->writeFile($ctx, $path, $this->via, FileService::decode((string) $p['content'], (string) ($p['encoding'] ?? 'utf8')), (bool) ($p['create_folders'] ?? true));
        } finally {
            $ctx->dryRun = false;
        }

        unset($preview['sha256']);

        $preview = $this->services->secretValues()->redact($preview);

        return 'Write ' . $path . ': ' . json_encode($preview, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }
}
