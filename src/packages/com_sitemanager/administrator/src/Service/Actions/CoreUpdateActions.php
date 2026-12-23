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
use Joomla\CMS\Extension\ExtensionHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerHelper;
use Joomla\CMS\Version;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;

/**
 * Feature 19 - Joomla core update.
 *
 * The check uses com_joomlaupdate's own model (the same update server and TUF metadata as System - Joomla Update).
 * The install follows Joomla's own "core:update" console command in-process, with extra safety: two-step
 * confirmation, a full-site backup first, the database structure must be clean, the package checksum must match,
 * and upgrades to a new major version are refused (use the Joomla administrator for those, with its pre-update checks).
 */
final class CoreUpdateActions extends AbstractActions
{
    public function actions(): array
    {
        return [
            $this->action(
                'coreupdate_check',
                'coreupdate',
                false,
                'GET',
                'coreupdate',
                'Check whether a new Joomla version is available (asks the Joomla update server).',
                [],
                [],
                fn (array $p, Context $c) => $this->check()
            ),
            $this->action(
                'coreupdate_install',
                'coreupdate',
                true,
                'POST',
                'coreupdate/install',
                'Update Joomla to the latest version of the same major version. Always asks for confirmation and makes a full-site backup first. The package checksum must match. Major upgrades are refused: use the Joomla administrator.',
                [],
                [],
                fn (array $p, Context $c) => $this->install($c),
                ['confirm' => true, 'destructive' => true, 'target' => 'joomla']
            ),
        ];
    }

    // ------------------------------------------------------------------ actions

    /**
     * @return array<string, mixed>
     */
    private function check(): array
    {
        [$info, $messages, $error] = $this->information();

        $out = [
            'installed'  => \JVERSION,
            'latest'     => $info['latest'] ?? null,
            'has_update' => (bool) ($info['hasUpdate'] ?? false),
            'checked'    => $error === null,
        ];

        if (!empty($info['hasUpdate'])) {
            $out['major_upgrade'] = self::isMajor((string) $info['latest']);
        }

        if ($error !== null) {
            $out['error'] = $error;
        }

        if ($messages) {
            $out['messages'] = $messages;
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    private function install(Context $ctx): array
    {
        [$info, $messages, $error] = $this->information();

        if ($error !== null || !\is_array($info)) {
            throw new ApiException(502, 'update_server_unreachable', Lang::t('COM_SITEMANAGER_ERR_COREUPDATE_CHECK'), ['error' => $error, 'messages' => $messages]);
        }

        if (empty($info['hasUpdate'])) {
            throw new ApiException(409, 'no_update', Lang::t('COM_SITEMANAGER_ERR_COREUPDATE_NONE', \JVERSION));
        }

        $latest      = (string) $info['latest'];
        $ctx->target = 'joomla ' . \JVERSION . ' -> ' . $latest;

        if (self::isMajor($latest)) {
            throw new ApiException(501, 'major_upgrade', Lang::t('COM_SITEMANAGER_ERR_COREUPDATE_MAJOR', $latest));
        }

        $object = $info['object'] ?? null;
        $url    = \is_object($object) && isset($object->downloadurl->_data) ? trim((string) $object->downloadurl->_data, " \f\n\r\t\v\0") : '';

        if ($url === '') {
            throw new ApiException(502, 'no_download', Lang::t('COM_SITEMANAGER_ERR_COREUPDATE_CHECK'));
        }

        $schemaErrors = $this->schemaErrors();

        if ($schemaErrors) {
            throw new ApiException(409, 'database_structure', Lang::t('COM_SITEMANAGER_ERR_COREUPDATE_SCHEMA'), ['errors' => $schemaErrors]);
        }

        if ($ctx->dryRun) {
            return ['would_update' => ['from' => \JVERSION, 'to' => $latest, 'package' => $url], 'full_backup_first' => true];
        }

        @set_time_limit(0);
        $this->services->backups()->fullBackup($ctx, 'coreupdate_install ' . \JVERSION . ' -> ' . $latest);

        $app  = Factory::getApplication();
        $file = InstallerHelper::downloadPackage($url);

        if (!$file) {
            throw new ApiException(502, 'download_failed', Lang::t('COM_SITEMANAGER_ERR_INSTALLER_DOWNLOAD'));
        }

        $path = rtrim((string) $app->get('tmp_path'), '/') . '/' . $file;

        // Unlike the console command, the checksum must match
        if (InstallerHelper::isChecksumValid($path, $object) !== InstallerHelper::HASH_VALIDATED) {
            @unlink($path);

            throw new ApiException(422, 'checksum', Lang::t('COM_SITEMANAGER_ERR_COREUPDATE_CHECKSUM'));
        }

        $package = InstallerHelper::unpack($path, true);

        if (empty($package['extractdir'])) {
            @unlink($path);

            throw new ApiException(422, 'unpack_failed', Lang::t('COM_SITEMANAGER_ERR_INSTALLER_UNPACK'));
        }

        $model = $this->updateModel();

        try {
            // Same steps as Joomla's core:update console command
            Folder::copy($package['extractdir'], JPATH_ROOT, '', true);

            if (!$model->finaliseUpgrade()) {
                throw new ApiException(500, 'finalise_failed', Lang::t('COM_SITEMANAGER_ERR_COREUPDATE_FINALISE'));
            }

            if (method_exists($model, 'resetUpdateSource')) {
                $model->resetUpdateSource();
            }

            foreach ([JPATH_ADMINISTRATOR . '/cache/autoload_psr4.php', JPATH_ROOT . '/joomla.xml'] as $leftover) {
                if (is_file($leftover)) {
                    File::delete($leftover);
                }
            }
        } finally {
            InstallerHelper::cleanupInstall($path, $package['extractdir']);
        }

        $model->purge();
        $errors = method_exists($model, 'getErrors') ? array_map(static fn ($e) => $e instanceof \Throwable ? $e->getMessage() : (string) $e, (array) $model->getErrors()) : [];

        return [
            'updated' => true,
            'from'    => \JVERSION,
            'to'      => $latest,
            'note'    => Lang::tr('COM_SITEMANAGER_COREUPDATE_NOTE', 'Undo cannot downgrade Joomla: use the full-site backup made first if something went wrong.'),
        ] + ($errors ? ['errors' => array_slice(array_filter($errors), 0, 5)] : []);
    }

    // ------------------------------------------------------------------ helpers

    private function updateModel(): object
    {
        Factory::getApplication()->getLanguage()->load('com_joomlaupdate', JPATH_ADMINISTRATOR);

        return $this->model('com_joomlaupdate', 'Update');
    }

    /**
     * Ask the update server, then read what it said.
     *
     * @return array{0: array<string, mixed>|null, 1: list<string>, 2: string|null}
     */
    private function information(): array
    {
        $app = Factory::getApplication();
        $app->getMessageQueue(true);
        $info  = null;
        $error = null;

        try {
            $model = $this->updateModel();
            $model->refreshUpdates(true);
            $info = $model->getUpdateInformation();
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        $messages = [];

        foreach ($app->getMessageQueue(true) as $m) {
            if (\in_array($m['type'] ?? '', ['warning', 'error', 'notice'], true)) {
                $messages[] = strip_tags((string) $m['message']);
            }
        }

        // The update server could not be reached: the information then only says "no update", which would be wrong
        if ($error === null && $messages && empty($info['hasUpdate']) && $this->coreUpdateSiteFailed()) {
            $error = Lang::tr('COM_SITEMANAGER_ERR_COREUPDATE_CHECK', 'The Joomla update server could not be reached.');
        }

        return [$info, array_values(array_unique($messages)), $error];
    }

    /**
     * The core update site was asked and gave nothing (Joomla only reports this as a queued warning).
     */
    private function coreUpdateSiteFailed(): bool
    {
        $db  = $this->services->db();
        $eid = (int) (ExtensionHelper::getExtensionRecord('joomla', 'file')->extension_id ?? 0);

        $query = $db->createQuery()
            ->select('COUNT(*)')
            ->from($db->quoteName('#__updates'))
            ->where($db->quoteName('extension_id') . ' = :eid')
            ->bind(':eid', $eid, \Joomla\Database\ParameterType::INTEGER);

        return (int) $db->setQuery($query)->loadResult() === 0;
    }

    private static function isMajor(string $latest): bool
    {
        return version_compare($latest, (string) (Version::MAJOR_VERSION + 1), '>=');
    }

    /**
     * Database structure problems of the core, as System - Database shows them.
     *
     * @return list<string>
     */
    private function schemaErrors(): array
    {
        $core = ExtensionHelper::getExtensionRecord('joomla', 'file');

        if (!$core) {
            return [];
        }

        Factory::getApplication()->getLanguage()->load('com_installer', JPATH_ADMINISTRATOR);
        $model = $this->model('com_installer', 'Database');
        $model->getState();
        $model->setState('filter.extension_id', (int) $core->extension_id);
        $items = $model->getItems();
        $info  = \is_array($items) ? ($items[0] ?? null) : null;

        if (!\is_array($info) || empty($info['errorsCount'])) {
            return [];
        }

        return array_map('strval', (array) ($info['errorsMessage'] ?? ['errors: ' . $info['errorsCount']]));
    }
}
