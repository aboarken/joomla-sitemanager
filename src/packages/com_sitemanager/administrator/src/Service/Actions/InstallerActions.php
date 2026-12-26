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
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SafeDownload;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\UrlGuard;
use Joomla\CMS\Factory;
use Joomla\CMS\Installer\Installer;
use Joomla\CMS\Installer\InstallerHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\ParameterType;

/**
 * Feature 18 - Install and uninstall extensions.
 *
 * Every install and uninstall asks for two-step confirmation and makes a full-site backup first. The undo of an
 * install is the uninstall of what was installed. Protected extensions (this package, sign-in, core, default
 * templates) can never be uninstalled, and this package can never be replaced through the API.
 */
final class InstallerActions extends AbstractActions
{
    /** Largest package accepted as base64: 64 MB */
    private const MAX_BYTES = 67108864;

    public function actions(): array
    {
        return [
            $this->action(
                'installer_install',
                'installer',
                true,
                'POST',
                'installer/install',
                'Install an extension from a URL (http/https, a .zip or an update .xml) or from a zip file sent as base64. Always asks for confirmation and makes a full-site backup first. Undo uninstalls it again.',
                [
                    'url'      => S::str('Address of the package (.zip) or of its update XML file'),
                    'package'  => S::str('The package zip file, base64 encoded (instead of url)'),
                    'filename' => S::str('Name of the zip file (optional, for the log)'),
                ],
                [],
                fn (array $p, Context $c) => $this->install($p, $c),
                ['confirm' => true, 'destructive' => true, 'target' => 'extension']
            ),
            $this->action(
                'installer_uninstall',
                'installer',
                true,
                'DELETE',
                'installer/extensions/:id',
                'Uninstall an extension (by extension id). Protected extensions are refused. Always asks for confirmation and makes a full-site backup first.',
                S::id('extension'),
                ['id'],
                fn (array $p, Context $c) => $this->uninstall($p, $c),
                ['confirm' => true, 'destructive' => true, 'pathVars' => ['id' => '(\d+)']]
            ),
            $this->action(
                'installer_discover',
                'installer',
                false,
                'GET',
                'installer/discover',
                'Look for extensions whose files are on the server but that are not installed yet (Discover), and list them.',
                [],
                [],
                fn (array $p, Context $c) => $this->discover()
            ),
        ];
    }

    // ------------------------------------------------------------------ install

    /**
     * @return array<string, mixed>
     */
    private function install(array $p, Context $ctx): array
    {
        $url    = trim((string) ($p['url'] ?? ''), " \f\n\r\t\v\0");
        $base64 = (string) ($p['package'] ?? '');

        if (($url === '') === ($base64 === '')) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_INSTALLER_SOURCE');
        }

        if ($url !== '') {
            $uri = new Uri($url);

            if (!\in_array(strtolower((string) $uri->getScheme()), ['http', 'https'], true) || $uri->getHost() === '') {
                throw ApiException::invalid('COM_SITEMANAGER_ERR_INSTALLER_URL');
            }

            // Never this server, its local network or a cloud metadata address
            UrlGuard::assertPublic($url);

            $ctx->target = mb_substr($url, 0, 255);

            // Fetched before it is described, and again when it runs: the approval is for this very package
            $file = $this->fetch($url);

            try {
                $sha = (string) hash_file('sha256', $file);
                $ctx->bindSource('url', $sha);

                if ($ctx->dryRun) {
                    $info = self::peek($file);
                    @unlink($file);

                    return ['would_install_from' => $url, 'package' => $info ?: 'no readable manifest', 'sha256' => $sha, 'full_backup_first' => true];
                }

                $this->services->backups()->fullBackup($ctx, 'installer_install');
            } catch (\Throwable $e) {
                @unlink($file);

                throw $e;
            }

            $package = $this->unpackFile($file);
        } else {
            $zip         = $this->decode($base64);
            $info        = self::peek($zip);
            $ctx->target = $info['name'] ?? (string) ($p['filename'] ?? 'package.zip');

            if ($info && self::isOwn($info)) {
                @unlink($zip);

                throw ApiException::forbidden('protected', 'COM_SITEMANAGER_ERR_INSTALLER_OWN');
            }

            if ($ctx->dryRun) {
                @unlink($zip);

                return ['would_install' => $info ?: ['file' => $p['filename'] ?? 'package.zip'], 'size' => \strlen($base64) * 3 >> 2, 'full_backup_first' => true];
            }

            try {
                $this->services->backups()->fullBackup($ctx, 'installer_install');
            } catch (\Throwable $e) {
                @unlink($zip);

                throw $e;
            }

            $package = InstallerHelper::unpack($zip, true);

            if (empty($package['dir'])) {
                @unlink($zip);

                throw new ApiException(422, 'unpack_failed', Lang::t('COM_SITEMANAGER_ERR_INSTALLER_UNPACK'));
            }
        }

        try {
            return $this->runInstall($ctx, $package);
        } finally {
            InstallerHelper::cleanupInstall($package['packagefile'] ?? '', $package['extractdir'] ?? '');
        }
    }

    /**
     * @param  array<string, mixed>  $package  From InstallerHelper::unpack()
     *
     * @return array<string, mixed>
     */
    private function runInstall(Context $ctx, array $package): array
    {
        $app       = Factory::getApplication();
        $installer = Installer::getInstance();
        $installer->setPath('source', $package['dir']);

        // Never replace this package itself through the API
        if ($installer->findManifest()) {
            $info = self::manifestInfo($installer->getManifest());

            if (self::isOwn($info)) {
                throw ApiException::forbidden('protected', 'COM_SITEMANAGER_ERR_INSTALLER_OWN');
            }

            // Nor may a package carry it, or one of Joomla's own, inside: every zip in it is looked at
            $this->refuseProtectedInside((string) $package['dir']);

            // A package must not replace Joomla's own extensions or the ones needed to sign in
            $xml    = $installer->getManifest();
            $reason = $this->services->protectedList()->reason([
                'type'      => (string) ($info['type'] ?? ''),
                'element'   => (string) ($info['element'] ?? ''),
                'folder'    => strtolower((string) ($xml['group'] ?? '')),
                'client_id' => strtolower((string) ($xml['client'] ?? 'site')) === 'administrator' ? 1 : 0,
            ]);

            if (\in_array($reason, ['own', 'login', 'core'], true)) {
                throw ApiException::forbidden('protected', 'COM_SITEMANAGER_ERR_INSTALLER_PROTECTED', (string) ($info['element'] ?? ''));
            }

            $ctx->target = $info['name'] ?? $ctx->target;
        }

        PluginHelper::importPlugin('installer');
        $app->getLanguage()->load('lib_joomla', JPATH_ADMINISTRATOR);
        $app->getLanguage()->load('com_installer', JPATH_ADMINISTRATOR);
        $app->getMessageQueue(true);

        $before = $this->extensionIds();
        $ok     = $installer->install($package['dir']);
        $new    = array_values(array_diff($this->extensionIds(), $before));
        $msgs   = self::messages();

        if (!$ok) {
            throw new ApiException(422, 'install_failed', $msgs ? implode(' ', \array_slice($msgs, 0, 3)) : Lang::t('COM_SITEMANAGER_ERR_INSTALLER_FAILED'));
        }

        $installed = $this->describe($new);
        $out       = ['installed' => true, 'name' => (string) ($installer->get('name') ?: ($installed[0]['name'] ?? $ctx->target)), 'extensions' => $installed];

        if ($new) {
            // Undo: uninstall the top extension (the package when there is one; it takes its extensions with it)
            $top = $installed[0];

            foreach ($installed as $e) {
                if ($e['type'] === 'package') {
                    $top = $e;
                    break;
                }
            }

            $this->services->backups()->backupAction($ctx, $top['type'] . ':' . $top['element'], 'installer_uninstall', ['id' => $top['id']], ['installed' => array_column($installed, 'id')]);
        } else {
            // It was already installed: this was an update. The full backup is the way back.
            $out['note'] = Lang::tr('COM_SITEMANAGER_INSTALLER_UPDATE_NOTE', 'The extension was already installed, so this was an update. Undo cannot remove it; the full-site backup made first can bring the old version back.');
        }

        if ($msgs) {
            $out['messages'] = $msgs;
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    private function fetch(string $url): string
    {
        $app   = Factory::getApplication();
        $tmp   = rtrim((string) $app->get('tmp_path'), '/');
        $proxy = $app->get('proxy_enable') ? ['host' => (string) $app->get('proxy_host'), 'port' => (string) $app->get('proxy_port'),
            'user' => (string) $app->get('proxy_user'), 'pass' => (string) $app->get('proxy_pass')] : [];

        // An update XML file: use the download it points to
        if (preg_match('/\.xml\s*$/i', (string) parse_url($url, PHP_URL_PATH))) {
            $file = SafeDownload::toFile($url, $tmp, 'xml', 2097152, $proxy);
            $xml  = (string) file_get_contents($file);
            @unlink($file);
            $url  = SafeDownload::downloadFromUpdateXml($xml, JVERSION, PHP_VERSION);

            if ($url === null) {
                throw new ApiException(422, 'download_failed', Lang::t('COM_SITEMANAGER_ERR_INSTALLER_DOWNLOAD'));
            }
        }

        // Under a name chosen here (never the one the other server gives), up to the size limit, zip files only
        $path = SafeDownload::toFile($url, $tmp, 'zip', self::MAX_BYTES, $proxy);

        if ((string) file_get_contents($path, false, null, 0, 4) !== "PK\x03\x04") {
            @unlink($path);

            throw new ApiException(422, 'unpack_failed', Lang::t('COM_SITEMANAGER_ERR_INSTALLER_UNPACK'));
        }

        $info = self::peek($path);

        if ($info && self::isOwn($info)) {
            @unlink($path);

            throw ApiException::forbidden('protected', 'COM_SITEMANAGER_ERR_INSTALLER_OWN');
        }

        return $path;
    }

    /**
     * The zip files inside an unpacked package (the extensions of a package): none may be this package, one of Joomla's
     * own extensions or one that is needed to sign in.
     */
    private function refuseProtectedInside(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $seen = 0;

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
            if (!$file->isFile() || strtolower($file->getExtension()) !== 'zip' || ++$seen > 200) {
                continue;
            }

            $info = self::peek($file->getPathname());

            if (!$info) {
                continue;
            }

            if (self::isOwn($info)) {
                throw ApiException::forbidden('protected', 'COM_SITEMANAGER_ERR_INSTALLER_OWN');
            }

            $reason = $this->services->protectedList()->reason([
                'type'      => (string) ($info['type'] ?? ''),
                'element'   => (string) ($info['element'] ?? ''),
                'folder'    => strtolower((string) ($info['group'] ?? '')),
                'client_id' => strtolower((string) ($info['client'] ?? 'site')) === 'administrator' ? 1 : 0,
            ]);

            if (\in_array($reason, ['own', 'login', 'core'], true)) {
                throw ApiException::forbidden('protected', 'COM_SITEMANAGER_ERR_INSTALLER_PROTECTED', (string) ($info['element'] ?? ''));
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function unpackFile(string $path): array
    {
        $package = InstallerHelper::unpack($path, true);

        if (empty($package['dir'])) {
            @unlink($path);

            throw new ApiException(422, 'unpack_failed', Lang::t('COM_SITEMANAGER_ERR_INSTALLER_UNPACK'));
        }

        return $package;
    }

    /**
     * Write a base64 package to the temporary folder.
     */
    private function decode(string $base64): string
    {
        if (str_contains($base64, ',') && str_starts_with($base64, 'data:')) {
            $base64 = substr($base64, strpos($base64, ',') + 1);
        }

        if (\strlen($base64) > self::MAX_BYTES * 4 / 3 + 4) {
            throw new ApiException(413, 'too_large', Lang::t('COM_SITEMANAGER_ERR_INSTALLER_TOO_LARGE', (int) (self::MAX_BYTES / 1048576)));
        }

        $bytes = base64_decode($base64, true);

        if ($bytes === false || !str_starts_with($bytes, "PK\x03\x04")) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_INSTALLER_NOT_ZIP');
        }

        $tmp  = rtrim((string) Factory::getApplication()->get('tmp_path'), '/');
        $file = $tmp . '/sitemanager_' . bin2hex(random_bytes(8)) . '.zip';

        if (file_put_contents($file, $bytes) === false) {
            throw new ApiException(500, 'write_failed', Lang::t('COM_SITEMANAGER_ERR_INSTALLER_TMP'));
        }

        return $file;
    }

    // ------------------------------------------------------------------ uninstall

    /**
     * @return array<string, mixed>
     */
    private function uninstall(array $p, Context $ctx): array
    {
        $id  = (int) $p['id'];
        $row = $this->row($id);

        $ctx->target = $row['type'] . ':' . $row['element'];
        $this->refuseProtected($row);

        // A package takes its extensions with it: none of them may be protected either
        if ($row['type'] === 'package') {
            foreach ($this->children($id) as $child) {
                $this->refuseProtected($child);
            }
        }

        $what = $this->describe([$id])[0];

        if ($ctx->dryRun) {
            return ['would_uninstall' => $what, 'full_backup_first' => true];
        }

        $backupId = $this->services->backups()->fullBackup($ctx, 'installer_uninstall ' . $ctx->target);

        $app = Factory::getApplication();
        PluginHelper::importPlugin('installer');
        $app->getLanguage()->load('lib_joomla', JPATH_ADMINISTRATOR);
        $app->getLanguage()->load('com_installer', JPATH_ADMINISTRATOR);
        $app->getMessageQueue(true);

        $installer = Installer::getInstance();
        $ok        = $installer->uninstall((string) $row['type'], $id, (int) $row['client_id']);
        $msgs      = self::messages();

        if (!$ok || $this->exists($id)) {
            throw new ApiException(422, 'uninstall_failed', $msgs ? implode(' ', \array_slice($msgs, 0, 3)) : Lang::t('COM_SITEMANAGER_ERR_INSTALLER_UNINSTALL_FAILED'));
        }

        return [
            'uninstalled' => $what,
            'full_backup' => $backupId,
            'note'        => Lang::tr('COM_SITEMANAGER_INSTALLER_UNINSTALL_NOTE', 'Undo cannot reinstall the extension by itself: install it again, or use the full-site backup made first.'),
        ] + ($msgs ? ['messages' => $msgs] : []);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function refuseProtected(array $row): void
    {
        $reason = $this->services->protectedList()->reason([
            'type' => (string) $row['type'], 'element' => (string) $row['element'], 'folder' => (string) $row['folder'], 'client_id' => (int) $row['client_id'],
        ]);

        if ($reason !== null || (int) ($row['protected'] ?? 0) === 1 || (int) ($row['locked'] ?? 0) === 1) {
            throw new ApiException(403, 'protected', Lang::t('COM_SITEMANAGER_ERR_PROTECTED_EXTENSION', $row['type'] . ':' . $row['element'], $reason ?? 'locked'));
        }
    }

    // ------------------------------------------------------------------ discover

    /**
     * @return array<string, mixed>
     */
    private function discover(): array
    {
        $model = $this->model('com_installer', 'Discover');
        $model->discover();

        $list = $this->listFromModel($model, [], ['limit' => 500], fn (array $row) => [
            'id'      => (int) $row['extension_id'],
            'name'    => Lang::t((string) $row['name']),
            'type'    => $row['type'],
            'element' => $row['element'],
            'folder'  => $row['folder'],
            'client'  => (int) $row['client_id'] === 1 ? 'administrator' : 'site',
        ]);

        return ['discovered' => $list['total'], 'items' => $list['items']];
    }

    // ------------------------------------------------------------------ helpers

    /**
     * @return list<int>
     */
    private function extensionIds(): array
    {
        $db = $this->services->db();

        return array_map('intval', $db->setQuery(
            $db->createQuery()->select($db->quoteName('extension_id'))->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('state') . ' <> -1')
        )->loadColumn());
    }

    /**
     * @return array<string, mixed>
     */
    private function row(int $id): array
    {
        $db  = $this->services->db();
        $row = $db->setQuery(
            $db->createQuery()->select('*')->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('extension_id') . ' = :id')->bind(':id', $id, ParameterType::INTEGER)
        )->loadAssoc();

        if (!$row) {
            throw ApiException::notFound('COM_SITEMANAGER_ERR_EXTENSION_NOT_FOUND');
        }

        return $row;
    }

    private function exists(int $id): bool
    {
        $db = $this->services->db();

        return (int) $db->setQuery(
            $db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('extension_id') . ' = :id')->bind(':id', $id, ParameterType::INTEGER)
        )->loadResult() > 0;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function children(int $packageId): array
    {
        $db = $this->services->db();

        return $db->setQuery(
            $db->createQuery()->select('*')->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('package_id') . ' = :id')->bind(':id', $packageId, ParameterType::INTEGER)
        )->loadAssocList();
    }

    /**
     * @param  list<int>  $ids
     *
     * @return list<array<string, mixed>>
     */
    private function describe(array $ids): array
    {
        if (!$ids) {
            return [];
        }

        $db   = $this->services->db();
        $rows = $db->setQuery(
            $db->createQuery()->select('*')->from($db->quoteName('#__extensions'))
                ->whereIn($db->quoteName('extension_id'), $ids, ParameterType::INTEGER)
                ->order($db->quoteName('extension_id'))
        )->loadAssocList();

        return array_map(static fn (array $r) => [
            'id'      => (int) $r['extension_id'],
            'name'    => Lang::t((string) $r['name']),
            'type'    => $r['type'],
            'element' => $r['element'],
            'folder'  => $r['folder'],
            'client'  => (int) $r['client_id'] === 1 ? 'administrator' : 'site',
            'version' => (json_decode((string) $r['manifest_cache'], true) ?: [])['version'] ?? null,
            'enabled' => (int) $r['enabled'] === 1,
        ], $rows);
    }

    /**
     * Read the manifest inside a zip without extracting it (for the confirmation summary and the own-package check).
     *
     * @return array<string, string>|null
     */
    private static function peek(string $zipFile): ?array
    {
        $zip = new \ZipArchive();

        if ($zip->open($zipFile, \ZipArchive::RDONLY) !== true) {
            return null;
        }

        try {
            for ($i = 0; $i < min($zip->numFiles, 2000); $i++) {
                $name = (string) $zip->getNameIndex($i);

                if (!str_ends_with(strtolower($name), '.xml') || substr_count(trim($name, '/'), '/') > 1) {
                    continue;
                }

                $xml = (string) $zip->getFromIndex($i, 262144);

                if (!preg_match('/<extension\b/i', $xml)) {
                    continue;
                }

                $prev = libxml_use_internal_errors(true);
                $sx   = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET);
                libxml_use_internal_errors($prev);

                if ($sx instanceof \SimpleXMLElement && $sx->getName() === 'extension') {
                    return self::manifestInfo($sx);
                }
            }
        } finally {
            $zip->close();
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private static function manifestInfo(?\SimpleXMLElement $xml): array
    {
        if (!$xml) {
            return [];
        }

        $type    = strtolower((string) $xml['type']);
        $element = strtolower(trim((string) ($xml->element ?? ''), " \f\n\r\t\v\0"));

        if ($element === '' && $type === 'package') {
            $element = 'pkg_' . strtolower(trim((string) $xml->packagename, " \f\n\r\t\v\0"));
        }

        if ($element === '' && $type === 'plugin' && isset($xml->files)) {
            foreach ($xml->files->children() as $f) {
                if ((string) $f['plugin'] !== '') {
                    $element = strtolower((string) $f['plugin']);
                }
            }
        }

        if ($element === '' && \in_array($type, ['component', 'module', 'template', 'library'], true)) {
            $element = strtolower(preg_replace('/[^A-Za-z0-9_]/', '', (string) $xml->name));
        }

        return [
            'name'    => trim((string) $xml->name, " \f\n\r\t\v\0"),
            'type'    => $type,
            'element' => $element,
            'group'   => strtolower((string) $xml['group']),
            'version' => trim((string) $xml->version, " \f\n\r\t\v\0"),
        ];
    }

    /**
     * @param  array<string, string>  $info
     */
    private static function isOwn(array $info): bool
    {
        $element = $info['element'] ?? '';

        return \in_array($element, ['pkg_sitemanager', 'com_sitemanager', 'sitemanager'], true)
            || ($info['type'] ?? '') === 'package' && str_contains($element, 'sitemanager');
    }

    /**
     * @return list<string>
     */
    private static function messages(): array
    {
        $out = [];

        foreach (Factory::getApplication()->getMessageQueue(true) as $m) {
            if (\in_array($m['type'] ?? '', ['warning', 'error', 'notice'], true)) {
                $out[] = strip_tags((string) $m['message']);
            }
        }

        return $out;
    }
}
