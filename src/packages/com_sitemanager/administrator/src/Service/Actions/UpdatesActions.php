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
use Aboarken\Component\Sitemanager\Administrator\Service\Security\UrlGuard;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Extension\ExtensionHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\CMS\Updater\Updater;
use Joomla\Database\ParameterType;

/**
 * Feature 17 - Extension updates (Joomla core excluded: see the coreupdate feature).
 *
 * Uses com_installer's own Update model: the same download, checksum check and installer as System - Update -
 * Extensions. The folders of each extension are backed up before it is updated.
 */
final class UpdatesActions extends AbstractActions
{
    public function actions(): array
    {
        return [
            $this->action(
                'updates_check',
                'updates',
                // It empties the list of found updates and asks every update server: a change, and requests to other
                // servers, so not for a user who may only read
                true,
                'POST',
                'updates/check',
                'Look for extension updates now (asks the update servers of the installed extensions).',
                [],
                [],
                fn (array $p, Context $c) => $c->dryRun ? ['would_check' => true] : $this->check($c)
            ),
            $this->action(
                'updates_list',
                'updates',
                false,
                'GET',
                'updates',
                'List the extension updates found by the last check (Joomla core is not listed: see coreupdate).',
                ['type' => S::str('Extension type filter'), 'search' => S::str('Search in names')] + S::paging(),
                [],
                fn (array $p, Context $c) => $this->list($p, $c)
            ),
            $this->action(
                'updates_install',
                'updates',
                true,
                'POST',
                'updates/install',
                'Install extension updates (by update id from updates_list). The folders of each extension are backed up first. Not for Joomla core.',
                ['ids' => S::arr('Update ids from updates_list', ['type' => 'integer'])],
                ['ids'],
                fn (array $p, Context $c) => $this->install($p, $c),
                ['destructive' => true, 'target' => 'extensions']
            ),
        ];
    }

    // ------------------------------------------------------------------ actions

    /**
     * @return array<string, mixed>
     */
    private function check(?Context $ctx = null): array
    {
        $model = $this->updateModel();
        $app   = Factory::getApplication();
        $app->getMessageQueue(true);
        $error = null;

        try {
            $model->purge();
            $model->findUpdates(0, 0, $this->minimumStability());
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        $messages = self::messages();

        if ($error !== null) {
            $messages[] = $error;
        }

        $list = $this->list(['limit' => 500], $ctx);

        return ['checked' => $error === null, 'updates' => $list['total'], 'items' => $list['items'], 'messages' => array_values(array_unique($messages))];
    }

    /**
     * @return array<string, mixed>
     */
    private function list(array $p, ?Context $ctx = null): array
    {
        /** @var ListModel $model */
        $model   = $this->updateModel();
        $gateway = $this->services->gateway();

        // "Limited to": only updates of the chosen extensions
        $keep = $ctx === null || $this->services->permissions()->items($ctx->groups, 'updates', Features::READ) === null
            ? null
            : static fn (array $r) => $gateway->allowsItem($ctx, 'updates', Features::READ, (string) (int) ($r['extension_id'] ?? 0));

        return $this->listFromModel($model, ['type' => $p['type'] ?? null, 'search' => $p['search'] ?? null, 'client_id' => '', 'folder' => '', 'extension_id' => ''], $p, function (array $row): array {
            $manifest = json_decode((string) ($row['manifest_cache'] ?? ''), true) ?: [];

            return [
                'id'              => (int) $row['update_id'],
                'extension_id'    => (int) $row['extension_id'],
                'name'            => Lang::t((string) $row['name']),
                'type'            => $row['type'],
                'element'         => $row['element'],
                'folder'          => $row['folder'],
                'client'          => (int) $row['client_id'] === 1 ? 'administrator' : 'site',
                'current_version' => $manifest['version'] ?? ($row['current_version'] ?? null),
                'new_version'     => $row['version'],
                'info_url'        => $row['infourl'] ?? null,
            ];
        }, $keep);
    }

    /**
     * @return array<string, mixed>
     */
    private function install(array $p, Context $ctx): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($p['ids'] ?? [])))));

        if (!$ids) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_PARAM_REQUIRED', 'ids');
        }

        $db      = $this->services->db();
        $coreId  = (int) (ExtensionHelper::getExtensionRecord('joomla', 'file')->extension_id ?? 0);
        $updates = $db->setQuery(
            $db->createQuery()->select('*')->from($db->quoteName('#__updates'))
                ->whereIn($db->quoteName('update_id'), $ids, ParameterType::INTEGER)
        )->loadAssocList('update_id');

        $plan = [];

        foreach ($ids as $id) {
            if (!isset($updates[$id])) {
                throw ApiException::notFound('COM_SITEMANAGER_ERR_UPDATE_NOT_FOUND', $id);
            }

            $u = $updates[$id];

            if ((int) $u['extension_id'] === $coreId || ($u['element'] === 'joomla' && $u['type'] === 'file')) {
                throw new ApiException(422, 'use_coreupdate', Lang::t('COM_SITEMANAGER_ERR_UPDATES_CORE'));
            }

            $this->services->gateway()->requireItem($ctx, 'updates', Features::WRITE, (string) (int) $u['extension_id'], Lang::t((string) $u['name']));
            $ext = $this->extension((int) $u['extension_id']);

            if (!$ext) {
                throw ApiException::notFound('COM_SITEMANAGER_ERR_EXTENSION_NOT_FOUND');
            }

            // Site Manager itself is updated by an administrator, never through its own API
            if (str_contains(strtolower((string) $ext['element']), 'sitemanager')) {
                throw ApiException::forbidden('protected', 'COM_SITEMANAGER_ERR_INSTALLER_OWN');
            }

            // The update file comes from a public server, as an installation from a web address does
            if ((string) ($u['detailsurl'] ?? '') !== '') {
                UrlGuard::assertPublic((string) $u['detailsurl']);
            }

            $plan[$id] = [
                'id'          => $id,
                'name'        => Lang::t((string) $u['name']),
                'extension_id' => (int) $u['extension_id'],
                'from'        => (json_decode((string) $ext['manifest_cache'], true) ?: [])['version'] ?? null,
                'to'          => $u['version'],
                'folders'     => $this->folders($ext),
            ];
        }

        $ctx->target = implode(', ', array_column($plan, 'name'));

        if ($ctx->dryRun) {
            return ['would_update' => array_values($plan)];
        }

        // Back up the extension records (version, manifest cache) and the files of every extension before anything is replaced
        $this->backupRecords($ctx, '#__extensions', 'extension_id', array_values(array_unique(array_column($plan, 'extension_id'))), $ctx->target);

        foreach ($plan as $item) {
            foreach ($item['folders'] as $rel) {
                $this->services->backups()->backupFolder($ctx, $this->services->root() . '/' . $rel, $rel);
            }
        }

        $model = $this->updateModel();
        $app   = Factory::getApplication();
        $app->getMessageQueue(true);
        $model->getState(); // populate the state once, as the screen does
        $model->update($ids, $this->minimumStability());
        $messages = self::messages();

        // An update row is deleted once it is installed
        $left = $db->setQuery(
            $db->createQuery()->select($db->quoteName('update_id'))->from($db->quoteName('#__updates'))
                ->whereIn($db->quoteName('update_id'), $ids, ParameterType::INTEGER)
        )->loadColumn();
        $left = array_map('intval', $left);

        $results = [];

        foreach ($plan as $id => $item) {
            $results[] = ['id' => $id, 'name' => $item['name'], 'from' => $item['from'], 'to' => $item['to'], 'updated' => !\in_array($id, $left, true)];
        }

        if ($left && \count($left) === \count($ids)) {
            throw new ApiException(422, 'update_failed', $messages ? implode(' ', \array_slice($messages, 0, 3)) : Lang::t('COM_SITEMANAGER_ERR_UPDATE_FAILED'), ['results' => $results]);
        }

        return ['results' => $results, 'messages' => $messages];
    }

    // ------------------------------------------------------------------ helpers

    private function updateModel(): object
    {
        return $this->model('com_installer', 'Update');
    }

    private function minimumStability(): int
    {
        return (int) ComponentHelper::getParams('com_installer')->get('minimum_stability', Updater::STABILITY_STABLE);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function extension(int $id): ?array
    {
        $db = $this->services->db();

        return $db->setQuery(
            $db->createQuery()->select('*')->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('extension_id') . ' = :id')->bind(':id', $id, ParameterType::INTEGER)
        )->loadAssoc() ?: null;
    }

    /**
     * The folders (relative to the Joomla root) holding an extension's files. Packages: those of their extensions.
     *
     * @param  array<string, mixed>  $ext
     *
     * @return list<string>
     */
    public function folders(array $ext, int $depth = 0): array
    {
        $el     = preg_replace('/[^A-Za-z0-9_.-]/', '', (string) $ext['element']);
        $folder = preg_replace('/[^A-Za-z0-9_.-]/', '', (string) ($ext['folder'] ?? ''));
        $admin  = (int) ($ext['client_id'] ?? 0) === 1;
        $out    = [];

        if ($el === '') {
            return [];
        }

        switch ((string) $ext['type']) {
            case 'component':
                $out = ['administrator/components/' . $el, 'components/' . $el, 'api/components/' . $el, 'media/' . $el];
                break;
            case 'module':
                $out = [($admin ? 'administrator/' : '') . 'modules/' . $el, 'media/' . $el];
                break;
            case 'plugin':
                $out = ['plugins/' . $folder . '/' . $el, 'media/plg_' . $folder . '_' . $el];
                break;
            case 'template':
                $out = [($admin ? 'administrator/' : '') . 'templates/' . $el, 'media/templates/' . ($admin ? 'administrator' : 'site') . '/' . $el];
                break;
            case 'library':
                $out = ['libraries/' . $el];
                break;
            case 'language':
                $out = [($admin ? 'administrator/language/' : 'language/') . $el];
                break;
            case 'package':
                if ($depth > 0) {
                    break;
                }

                $db       = $this->services->db();
                $id       = (int) $ext['extension_id'];
                $children = $db->setQuery(
                    $db->createQuery()->select('*')->from($db->quoteName('#__extensions'))
                        ->where($db->quoteName('package_id') . ' = :id')->bind(':id', $id, ParameterType::INTEGER)
                )->loadAssocList();

                foreach ($children as $child) {
                    $out = array_merge($out, $this->folders($child, $depth + 1));
                }

                break;
        }

        $root = $this->services->root();

        return array_values(array_unique(array_filter($out, static fn (string $rel) => is_dir($root . '/' . $rel))));
    }

    /**
     * Warnings and errors Joomla queued while working.
     *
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
