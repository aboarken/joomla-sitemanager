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
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\MVC\Model\ListModel;

/**
 * Feature 5 - Templates: template styles and their settings, and the (non-PHP) files in the site templates' folders.
 *
 * The file tools reuse the Media and files handlers, limited to the template areas (templates/{t}/ and
 * media/templates/site/{t}/). PHP files there need the PHP files feature too.
 */
final class TemplatesActions extends FilesActions
{
    protected string $via = 'templates';

    protected string $feature = 'templates';

    protected string $prefix = 'templates_files';

    protected string $folderPrefix = 'templates_folders';

    protected string $base = 'templates/';

    public function actions(): array
    {
        $id = ['pathVars' => ['id' => '(\d+)']];

        return array_merge([
            $this->action('templates_list', 'templates', false, 'GET', 'templates', 'List the installed templates and their styles (site by default), with the default style marked.', [
                'client' => S::enum('site (default) or administrator.', ['site', 'administrator']),
                'search' => S::str('Text in the style title.'),
            ], [], [$this, 'list']),
            $this->action('templates_styles_get', 'templates', false, 'GET', 'templates/styles/:id', 'Read a template style with all its settings (params) and menu assignments.', [
                'id' => S::int('Template style ID.'),
            ], [], [$this, 'get'], $id),
            $this->action('templates_styles_update', 'templates', true, 'PATCH', 'templates/styles/:id', 'Change a template style: title and/or settings (params, only the keys to change). The previous version is backed up.', [
                'id'   => S::int('Template style ID.'),
            ] + self::dataParam('template style (title, params, assigned menu item IDs)'), ['data'], [$this, 'update'], $id + ['confirm' => fn (array $p): bool => $this->isAdminStyle((int) ($p['id'] ?? 0))]),
            $this->action('templates_styles_duplicate', 'templates', true, 'POST', 'templates/styles/:id/duplicate', 'Make a copy of a template style (to try changes safely).', [
                'id' => S::int('Template style ID to copy.'),
            ], [], [$this, 'duplicate'], $id),
            $this->action('templates_styles_set_default', 'templates', true, 'POST', 'templates/styles/:id/default', 'Make this style the default style of its client (site or administrator).', [
                'id' => S::int('Template style ID.'),
            ], [], [$this, 'setDefault'], $id + ['confirm' => true]),
            $this->action('templates_styles_delete', 'templates', true, 'DELETE', 'templates/styles/:id', 'Delete a template style. The default style cannot be deleted.', [
                'id' => S::int('Template style ID.'),
            ], [], [$this, 'delete'], $id),
        ], parent::actions());
    }

    /**
     * The template of a style must be one the user's Templates permission reaches.
     */
    private function checkStyle(Context $ctx, int $id, bool $write): void
    {
        $db       = $this->services->db();
        $template = (string) $db->setQuery(
            $db->createQuery()->select($db->quoteName('template'))->from($db->quoteName('#__template_styles'))
                ->where($db->quoteName('id') . ' = ' . $id)
        )->loadResult();

        // An unknown style is reported by the model as "not found"
        if ($template !== '') {
            $this->services->gateway()->requireItem($ctx, 'templates', $write ? Features::WRITE : Features::READ, $template);
        }
    }

    private function styleModel(): AdminModel
    {
        /** @var AdminModel $m */
        $m = $this->model('com_templates', 'Style');

        return $m;
    }

    /**
     * @return array<string, mixed>
     */
    public function list(array $p, Context $ctx): array
    {
        $clientId = ($p['client'] ?? 'site') === 'administrator' ? 1 : 0;

        /** @var ListModel $model */
        $model = $this->model('com_templates', 'Styles');
        $model->getState();
        $model->setState('client_id', $clientId);
        $res = $this->listFromModel($model, ['search' => $p['search'] ?? null], ['limit' => 500], static fn ($r) => [
            'id' => (int) $r['id'], 'template' => $r['template'], 'title' => $r['title'], 'default' => (string) $r['home'] === '1',
            'home' => $r['home'], 'client_id' => (int) $r['client_id'], 'assigned_menu_items' => (int) ($r['assigned'] ?? 0),
        ]);

        // Only the templates the user's Templates permission reaches
        $gateway       = $this->services->gateway();
        $reach         = static fn (string $t) => $gateway->allowsItem($ctx, 'templates', Features::READ, $t);
        $res['items']  = array_values(array_filter($res['items'], static fn ($r) => $reach((string) $r['template'])));
        $res['total']  = \count($res['items']);
        $templates     = $clientId === 0 ? array_values(array_filter($this->services->areas()->siteTemplates(), static fn ($t) => $reach($t['element']))) : [];
        $ticked        = $clientId === 0 ? $this->services->areas()->tickedTemplates() : [];

        foreach ($templates as &$t) {
            $t['file_area'] = \in_array($t['element'], $ticked, true);
            $t['folders']   = ['templates/' . $t['element'], 'media/templates/site/' . $t['element']];
        }

        unset($t);

        return ['client' => $clientId ? 'administrator' : 'site', 'templates' => $templates, 'styles' => $res['items'], 'total_styles' => $res['total']];
    }

    /**
     * @return array<string, mixed>
     */
    public function get(array $p, Context $ctx): array
    {
        $this->checkStyle($ctx, (int) $p['id'], false);
        $item = array_diff_key($this->getItem($this->styleModel(), (int) $p['id']), ['typeAlias' => 1, 'xml' => 1]);
        $item['default']  = (string) ($item['home'] ?? '0') !== '0';
        $item['assigned'] = $this->assignedMenus((int) $p['id']);

        return $item;
    }

    /**
     * Menu items that use a style.
     *
     * @return list<int>
     */
    private function assignedMenus(int $styleId): array
    {
        $db = $this->services->db();

        return array_values(array_map('intval', $db->setQuery(
            $db->createQuery()->select($db->quoteName('id'))->from($db->quoteName('#__menu'))
                ->where($db->quoteName('template_style_id') . ' = ' . $styleId)
        )->loadColumn()));
    }

    /**
     * @return array<string, mixed>
     */
    public function update(array $p, Context $ctx): array
    {
        $this->checkStyle($ctx, (int) $p['id'], true);
        $id      = (int) $p['id'];
        $changes = self::only(self::data($p), ['title', 'params', 'assigned', 'inheritable', 'parent']);

        if (!$changes) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_NOTHING_TO_CHANGE');
        }

        // The settings of a style end up in every page of the site (custom code in the head, a script field of a
        // template framework): they are filtered like the texts of a page builder page
        if (\is_array($changes['params'] ?? null)) {
            $changes['params'] = $this->cleanTexts($changes['params']);
        }

        $this->requireAcl('core.edit', 'com_templates');
        $model    = $this->styleModel();
        $assigned = $this->assignedMenus($id);
        $prep     = $this->saveItem($model, $id, $changes, JPATH_ADMINISTRATOR . '/components/com_templates/forms', static function (array $data, ?array $before) use ($changes, $assigned): array {
            // Keep "home" as it is: use templates_styles_set_default to change it
            if ($before !== null) {
                $data['home'] = $before['home'];
            }

            // Joomla removes every menu assignment of a style that is saved without "assigned": keep them
            if (!\array_key_exists('assigned', $changes)) {
                $data['assigned'] = $assigned;
            }

            return $data;
        });

        // The validated data must still carry the assignments (the form has no field for them in every version)
        if (!\array_key_exists('assigned', $prep['data'])) {
            $prep['data']['assigned'] = \array_key_exists('assigned', $changes) ? array_map('intval', (array) $changes['assigned']) : $assigned;
        }

        $this->requireMenuItems($ctx, $assigned, array_map('intval', (array) ($prep['data']['assigned'] ?? [])));

        if ($ctx->dryRun) {
            return ['id' => $id] + self::styleChanges($prep['before'], $prep['data']);
        }

        $this->backupRecords($ctx, '#__template_styles', 'id', [$id], 'template_style=' . $id);

        // Menu assignments live in the menu items: always part of the backup
        $menus = array_values(array_unique(array_merge($assigned, array_map('intval', (array) ($prep['data']['assigned'] ?? [])))));
        $this->backupRecords($ctx, '#__menu', 'id', $menus, 'template_style_assignments=' . $id);

        $this->commitSave($model, $prep['data']);
        $this->writeGuardedSettings($id, $changes, $prep);

        return ['id' => $id] + self::styleChanges($prep['before'], $this->getItem($this->styleModel(), $id));
    }

    /**
     * A style of the administrator: a change to it is seen by every administrator, so it is confirmed first.
     */
    private function isAdminStyle(int $id): bool
    {
        $db = $this->services->db();

        return (int) $db->setQuery(
            $db->createQuery()->select($db->quoteName('client_id'))->from($db->quoteName('#__template_styles'))->where($db->quoteName('id') . ' = ' . $id)
        )->loadResult() === 1;
    }

    /**
     * Giving a style to a menu item, or taking it away, changes that menu item: it needs Menus on Write for its menu.
     *
     * @param  list<int>  $before
     * @param  list<int>  $after
     */
    private function requireMenuItems(Context $ctx, array $before, array $after): void
    {
        $changed = array_values(array_filter(array_unique(array_merge(array_diff($before, $after), array_diff($after, $before)))));

        if ($ctx->internal || !$changed) {
            return;
        }

        $this->requireFeature($ctx, 'menus', Features::WRITE);
        $db = $this->services->db();

        foreach (
            $db->setQuery(
                $db->createQuery()->select('DISTINCT ' . $db->quoteName('menutype'))->from($db->quoteName('#__menu'))
                ->where($db->quoteName('id') . ' IN (' . implode(',', array_map('intval', $changed)) . ')')
            )->loadColumn() as $menu
        ) {
            $this->services->gateway()->requireItem($ctx, 'menus', Features::WRITE, strtolower((string) $menu), (string) $menu);
        }
    }

    /**
     * Stores changed settings that the save through Joomla's model did not keep.
     *
     * A template framework (Helix Ultimate) puts its stored settings back whenever a style is saved through Joomla,
     * so that Joomla's own Save button cannot empty them. A change the request asked for is then lost without an
     * error. Only settings that were already stored and that Joomla's form does not know are written here: settings
     * of the form went through its filter and rules and stay as the model saved them.
     *
     * @param  array<string, mixed>  $changes  What the request sent
     * @param  array{before: ?array<string, mixed>, data: array<string, mixed>}  $prep  The result of saveItem()
     */
    private function writeGuardedSettings(int $id, array $changes, array $prep): void
    {
        $sent   = \is_array($changes['params'] ?? null) ? $changes['params'] : [];
        $before = \is_array($prep['before']['params'] ?? null) ? $prep['before']['params'] : [];
        $wanted = \is_array($prep['data']['params'] ?? null) ? $prep['data']['params'] : [];

        if (!$sent || !$before) {
            return;
        }

        $db    = $this->services->db();
        $query = $db->createQuery()
            ->select($db->quoteName('params'))
            ->from($db->quoteName('#__template_styles'))
            ->where($db->quoteName('id') . ' = ' . $id);
        $stored = json_decode((string) $db->setQuery($query)->loadResult(), true);

        if (!\is_array($stored)) {
            return;
        }

        $form  = $this->styleModel()->getForm($prep['before'] ?? [], false);
        $write = false;

        foreach (array_keys($sent) as $name) {
            if (!\array_key_exists($name, $before) || !\array_key_exists($name, $wanted) || !\array_key_exists($name, $stored)) {
                continue;
            }

            if ($form && $form->getField((string) $name, 'params')) {
                continue;
            }

            if ($stored[$name] !== $wanted[$name]) {
                $stored[$name] = $wanted[$name];
                $write         = true;
            }
        }

        if (!$write) {
            return;
        }

        $query = $db->createQuery()
            ->update($db->quoteName('#__template_styles'))
            ->set($db->quoteName('params') . ' = ' . $db->quote(json_encode($stored)))
            ->where($db->quoteName('id') . ' = ' . $id);
        $db->setQuery($query)->execute();
    }

    /**
     * @return array<string, mixed>
     */
    public function duplicate(array $p, Context $ctx): array
    {
        $this->checkStyle($ctx, (int) $p['id'], true);
        $id     = (int) $p['id'];
        $source = $this->getItem($this->styleModel(), $id);

        if ($ctx->dryRun) {
            return ['would_copy' => $id, 'template' => $source['template'], 'title' => $source['title']];
        }

        $db     = $this->services->db();
        $before = (int) $db->setQuery($db->createQuery()->select('MAX(' . $db->quoteName('id') . ')')->from($db->quoteName('#__template_styles')))->loadResult();
        $pks    = [$id];
        $model  = $this->styleModel();

        try {
            $ok = $model->duplicate($pks);
        } catch (\Throwable $e) {
            throw new ApiException(422, 'save_failed', $e->getMessage());
        }

        if (!$ok) {
            throw new ApiException(422, 'save_failed', $this->modelError($model));
        }

        $newId = (int) $db->setQuery($db->createQuery()->select('MAX(' . $db->quoteName('id') . ')')->from($db->quoteName('#__template_styles')))->loadResult();

        if ($newId <= $before) {
            throw new ApiException(422, 'save_failed', Lang::t('COM_SITEMANAGER_ERR_SAVE_FAILED'));
        }

        $this->backupCreate($ctx, 'template_style=' . $newId, 'templates_styles_delete', ['id' => $newId]);
        $copy = $this->getItem($this->styleModel(), $newId);

        return ['id' => $newId, 'title' => $copy['title'], 'template' => $copy['template'], 'copied_from' => $id];
    }

    /**
     * @return array<string, mixed>
     */
    public function setDefault(array $p, Context $ctx): array
    {
        $this->checkStyle($ctx, (int) $p['id'], true);
        $id    = (int) $p['id'];
        $style = $this->getItem($this->styleModel(), $id);
        $db    = $this->services->db();
        $client = (int) $style['client_id'];

        $current = $db->setQuery(
            $db->createQuery()->select($db->quoteName(['id', 'title']))->from($db->quoteName('#__template_styles'))
                ->where($db->quoteName('client_id') . ' = ' . $client)
                ->where($db->quoteName('home') . ' = ' . $db->quote('1'))
        )->loadAssoc();

        $result = ['id' => $id, 'title' => $style['title'], 'template' => $style['template'], 'client' => $client ? 'administrator' : 'site',
            'previous_default' => $current ? ['id' => (int) $current['id'], 'title' => $current['title']] : null];

        if ($ctx->dryRun) {
            return $result;
        }

        $ids = array_map('intval', $db->setQuery(
            $db->createQuery()->select($db->quoteName('id'))->from($db->quoteName('#__template_styles'))
                ->where($db->quoteName('client_id') . ' = ' . $client)
        )->loadColumn());
        $this->backupRecords($ctx, '#__template_styles', 'id', $ids, 'template_default=' . ($client ? 'administrator' : 'site'));

        try {
            $this->styleModel()->setHome($id);
        } catch (\Throwable $e) {
            throw new ApiException(422, 'save_failed', $e->getMessage());
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(array $p, Context $ctx): array
    {
        $this->checkStyle($ctx, (int) $p['id'], true);
        $id    = (int) $p['id'];
        $style = $this->getItem($this->styleModel(), $id);

        if ((string) $style['home'] !== '0') {
            throw new ApiException(403, 'protected', Lang::t('COM_SITEMANAGER_ERR_DEFAULT_STYLE'));
        }

        if ($ctx->dryRun) {
            return ['id' => $id, 'title' => $style['title'], 'deleted' => true];
        }

        $this->backupRecords($ctx, '#__template_styles', 'id', [$id], 'template_style=' . $id);
        $pks   = [$id];
        $model = $this->styleModel();

        try {
            $ok = $model->delete($pks);
        } catch (\Throwable $e) {
            throw new ApiException(422, 'delete_failed', $e->getMessage());
        }

        if (!$ok) {
            throw new ApiException(422, 'delete_failed', $this->modelError($model));
        }

        return ['id' => $id, 'title' => $style['title'], 'deleted' => true];
    }

    /**
     * Like changes(), but lists template parameters one by one.
     *
     * @return array<string, mixed>
     */
    private static function styleChanges(?array $before, array $after): array
    {
        $out = self::changes($before, array_diff_key($after, ['xml' => 1, 'typeAlias' => 1]));

        if (isset($out['changes']['params']) && \is_array($before['params'] ?? null) && \is_array($after['params'] ?? null)) {
            unset($out['changes']['params']);
            $p = self::changes((array) $before['params'], (array) $after['params']);

            foreach ($p['changes'] ?? [] as $k => $v) {
                $out['changes']['params.' . $k] = $v;
            }

            foreach (array_diff_key((array) $before['params'], (array) $after['params']) as $k => $v) {
                $out['changes']['params.' . $k] = ['from' => $v, 'to' => null];
            }
        }

        return $out;
    }
}
