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
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\CMS\Plugin\PluginHelper;

/**
 * Feature 12 - Redirects: the Redirects component (old URL to new URL), through its own models.
 */
final class RedirectsActions extends AbstractActions
{
    public function actions(): array
    {
        $id = ['pathVars' => ['id' => '(\d+)']];

        return [
            $this->action('redirects_list', 'redirects', false, 'GET', 'redirects', 'List redirects (old URL to new URL). Also tells whether the System - Redirect plugin is enabled (redirects only work when it is).', [
                'search' => S::str('Text in the old or new URL or the comment.'),
                'state'  => S::enum('1 enabled, 0 disabled, 2 archived, -2 trashed.', [1, 0, 2, -2], 'integer'),
                'http_status' => S::int('Only this HTTP status (301, 302...).'),
            ] + S::paging(), [], [$this, 'list']),
            $this->action('redirects_get', 'redirects', false, 'GET', 'redirects/:id', 'Read one redirect.', ['id' => S::int('Redirect ID.')], [], [$this, 'get'], $id),
            $this->action('redirects_create', 'redirects', true, 'POST', 'redirects', 'Add a redirect. data: old_url (required), new_url, comment, published (1/0), header (301, 302, 303, 307, 308; needs advanced mode in the Redirect options).', self::dataParam('redirect'), ['data'], [$this, 'create']),
            $this->action('redirects_update', 'redirects', true, 'PATCH', 'redirects/:id', 'Change a redirect (only the fields you send).', ['id' => S::int('Redirect ID.')] + self::dataParam('redirect'), ['data'], [$this, 'update'], $id),
            $this->action('redirects_delete', 'redirects', true, 'DELETE', 'redirects/:id', 'Delete a redirect (backed up first).', ['id' => S::int('Redirect ID.')], [], [$this, 'delete'], $id),
        ];
    }

    private function linkModel(): AdminModel
    {
        /** @var AdminModel $m */
        $m = $this->model('com_redirect', 'Link');

        return $m;
    }

    /**
     * @return array<string, mixed>
     */
    public function list(array $p, Context $ctx): array
    {
        /** @var ListModel $model */
        $model = $this->model('com_redirect', 'Links');
        $res   = $this->listFromModel($model, [
            'search'      => $p['search'] ?? null,
            'state'       => $p['state'] ?? null,
            'http_status' => $p['http_status'] ?? null,
        ], $p);
        $res['plugin_enabled'] = PluginHelper::isEnabled('system', 'redirect');

        return $res;
    }

    /**
     * @return array<string, mixed>
     */
    public function get(array $p, Context $ctx): array
    {
        return array_diff_key($this->getItem($this->linkModel(), (int) $p['id']), ['typeAlias' => 1]);
    }

    /**
     * @return array<string, mixed>
     */
    public function create(array $p, Context $ctx): array
    {
        $data  = self::only(self::data($p), ['old_url', 'new_url', 'comment', 'published', 'header', 'referer']);
        $data += ['published' => 1];
        $this->requireAcl('core.create', 'com_redirect');
        $model = $this->linkModel();
        $prep  = $this->saveItem($model, null, $data, JPATH_ADMINISTRATOR . '/components/com_redirect/forms');

        if ($ctx->dryRun) {
            return self::changes(null, $prep['data']);
        }

        $id = $this->commitSave($model, $prep['data']);
        $this->backupCreate($ctx, 'redirect=' . $id, 'redirects_delete', ['id' => $id]);

        return ['id' => $id] + array_diff_key($this->getItem($this->linkModel(), $id), ['typeAlias' => 1]);
    }

    /**
     * @return array<string, mixed>
     */
    public function update(array $p, Context $ctx): array
    {
        $id      = (int) $p['id'];
        $changes = self::only(self::data($p), ['old_url', 'new_url', 'comment', 'published', 'header', 'referer']);
        $this->requireAcl('core.edit', 'com_redirect');

        if (!$changes) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_NOTHING_TO_CHANGE');
        }

        $model = $this->linkModel();
        $prep  = $this->saveItem($model, $id, $changes, JPATH_ADMINISTRATOR . '/components/com_redirect/forms');

        if ($ctx->dryRun) {
            return ['id' => $id] + self::changes($prep['before'], $prep['data']);
        }

        $this->backupRecords($ctx, '#__redirect_links', 'id', [$id], 'redirect=' . $id);
        $this->commitSave($model, $prep['data']);

        return ['id' => $id] + self::changes($prep['before'], $this->getItem($this->linkModel(), $id));
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(array $p, Context $ctx): array
    {
        $id   = (int) $p['id'];
        $item = $this->getItem($this->linkModel(), $id);
        $out  = ['id' => $id, 'old_url' => $item['old_url'], 'new_url' => $item['new_url'], 'deleted' => true];

        if ($ctx->dryRun) {
            return $out;
        }

        $this->backupRecords($ctx, '#__redirect_links', 'id', [$id], 'redirect=' . $id);
        $pks = [$id];

        // The Redirects component only deletes trashed links: trash first
        if ((int) $item['published'] !== -2) {
            $model = $this->linkModel();

            if (!$model->publish($pks, -2)) {
                throw new ApiException(422, 'delete_failed', $this->modelError($model));
            }
        }

        $pks   = [$id];
        $model = $this->linkModel();

        if (!$model->delete($pks)) {
            // Not deleted: the link must not stay trashed because of this call
            $db = $this->services->db();
            $db->setQuery(
                $db->createQuery()->update($db->quoteName('#__redirect_links'))
                    ->set($db->quoteName('published') . ' = ' . (int) $item['published'])
                    ->where($db->quoteName('id') . ' = ' . $id)
            )->execute();

            throw new ApiException(422, 'delete_failed', $this->modelError($model) ?: Lang::t('COM_SITEMANAGER_ERR_SAVE_FAILED'));
        }

        return $out;
    }
}
