<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Actions;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\Actions\Support\ContentCrudActions;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\MVC\Model\FormModel;

/**
 * Feature 8 - Modules: site and administrator modules, positions, settings and menu assignments,
 * through com_modules' own models.
 */
final class ModulesActions extends ContentCrudActions
{
    /** API value => Joomla's assignment value */
    private const ASSIGNMENT = ['all' => '0', 'none' => '-', 'only' => '1', 'except' => '-1'];

    public function actions(): array
    {
        $client = ['client_id' => S::enum('0 = site modules (default), 1 = administrator modules.', [0, 1], 'integer')];

        return array_merge(
            $this->crud($this->spec()),
            [
                $this->action('modules_assign', 'modules', true, 'PATCH', 'modules/:id/assignment', 'Choose the menu items (pages) a site module is shown on.', [
                    'id'         => S::int('ID of the module.'),
                    'assignment' => S::enum('all = on all pages, none = on no page, only = only on the pages listed, except = on all pages except those listed.', array_keys(self::ASSIGNMENT)),
                    'menu_ids'   => S::arr('Menu item IDs for "only" and "except".', ['type' => 'integer']),
                ], ['id', 'assignment'], [$this, 'assign'], ['pathVars' => ['id' => '(\d+)'], 'idempotent' => true]),
                $this->action('modules_positions', 'modules', false, 'GET', 'modules/positions', 'List module positions: the positions declared by the installed templates and the positions modules already use.', $client, [], [$this, 'positions']),
                $this->action('modules_types_list', 'modules', false, 'GET', 'modules/types', 'List the module types that can be created (e.g. mod_custom, mod_menu).', $client, [], [$this, 'types']),
            ]
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function spec(): array
    {
        return [
            'tool' => 'modules', 'path' => 'modules', 'label' => 'module', 'feature' => 'modules',
            'limit' => static fn (array $r) => [self::positionKey((int) ($r['client_id'] ?? 0), (string) ($r['position'] ?? ''))],
            'limitNew' => static fn (array $d, array $p) => [self::positionKey((int) ($d['client_id'] ?? $p['client_id'] ?? 0), (string) ($d['position'] ?? ''))],
            'component' => 'com_modules', 'list' => 'Modules', 'item' => 'Module',
            'table' => '#__modules', 'key' => 'id', 'stateField' => 'published', 'deleteNeedsTrash' => true,
            'params'  => ['client_id' => S::enum('0 = site modules (default), 1 = administrator modules.', [0, 1], 'integer')],
            'filters' => [
                'search'   => [S::str('Text in the title or note; "id:12" works too.'), 'search'],
                'state'    => [S::enum('State.', ['published', 'unpublished', 'trashed', 'all']), 'state'],
                'position' => [S::str('Only this position.'), 'position'],
                'module'   => [S::str('Only this module type, e.g. mod_custom.'), 'module'],
                'menuitem' => [S::int('Only modules shown on this menu item.'), 'menuitem'],
                'access'   => [S::int('Only this access level.'), 'access'],
                'language' => [S::str('Language tag.'), 'language'],
            ],
            'listStates' => static fn (array $p) => ['client_id' => (int) ($p['client_id'] ?? 0)],
            'itemStates' => static function (FormModel $m, array $p): void {
                $m->setState('item.client_id', (int) ($p['client_id'] ?? 0));
            },
            'defaults' => fn (array $p) => ['client_id' => (int) ($p['client_id'] ?? 0), 'published' => 1, 'language' => '*', 'assignment' => '0', 'assigned' => [], 'showtitle' => 1],
            'forced'   => ['client_id'],
            'scope'    => fn (array $p) => ['client_id', (int) ($p['client_id'] ?? 0)],
            'prepare'  => fn (array $data, ?array $before, array $p, array $changes) => $this->prepareModule($data, $before, $changes),
            'beforeChange' => function (Context $ctx, int $id, string $op, array $p, ?array $before): void {
                $changes = \is_array($p['data'] ?? null) ? $p['data'] : [];

                if ($before && ($op === 'delete' || \array_key_exists('assignment', $changes) || \array_key_exists('assigned', $changes))) {
                    $this->backupAssignment($ctx, $id, $before);
                }
            },
            'map' => static fn (array $r) => self::only($r, ['id', 'title', 'note', 'module', 'name', 'position', 'published', 'ordering', 'access', 'access_level',
                'language', 'client_id', 'pages', 'publish_up', 'publish_down', 'checked_out']),
            'clean' => static function (array $item): array {
                unset($item['xml']);

                if (isset($item['assignment'])) {
                    $item['assignment_mode'] = array_search((string) $item['assignment'], self::ASSIGNMENT, true) ?: 'all';
                }

                if (isset($item['assigned']) && \is_array($item['assigned'])) {
                    $item['assigned'] = array_values(array_map(static fn ($v) => abs((int) $v), $item['assigned']));
                }

                return $item;
            },
        ];
    }

    /**
     * The "Limited to" item of a module position: "site:position-7", "administrator:cpanel", or "site:" for modules
     * without a position.
     */
    public static function positionKey(int $clientId, string $position): string
    {
        return ($clientId === 1 ? 'administrator' : 'site') . ':' . strtolower(trim($position, " \f\n\r\t\v\0"));
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>  $changes
     *
     * @return array<string, mixed>
     */
    private function prepareModule(array $data, ?array $before, array $changes): array
    {
        $src = $before === null ? $data : $changes;

        // Friendly assignment values: all / none / only / except
        if (isset($src['assignment']) && isset(self::ASSIGNMENT[(string) $src['assignment']])) {
            $data['assignment'] = self::ASSIGNMENT[(string) $src['assignment']];
        }

        if (isset($data['assigned'])) {
            $data['assigned'] = array_values(array_map(static fn ($v) => abs((int) $v), (array) $data['assigned']));
        }

        // The layout field refuses an empty value; the admin form sends its default
        if (!\is_array($data['params'] ?? null)) {
            $data['params'] = [];
        }

        if (($data['params']['layout'] ?? '') === '') {
            $data['params']['layout'] = '_:default';
        }

        if ($before === null && empty($data['module'])) {
            throw new ApiException(422, 'validation_failed', Lang::t('COM_SITEMANAGER_ERR_PARAM_REQUIRED', 'data.module'));
        }

        return $data;
    }

    /**
     * Undo of assignment changes: put the previous assignment back.
     *
     * @param  array<string, mixed>  $before
     */
    private function backupAssignment(Context $ctx, int $id, array $before): void
    {
        if ($ctx->dryRun || (int) ($before['client_id'] ?? 0) !== 0) {
            return;
        }

        $mode = array_search((string) ($before['assignment'] ?? '0'), self::ASSIGNMENT, true) ?: 'all';
        $ids  = array_values(array_map(static fn ($v) => abs((int) $v), (array) ($before['assigned'] ?? [])));
        $this->services->backups()->backupAction($ctx, 'module ' . $id . ' assignment', 'modules_assign', ['id' => $id, 'assignment' => $mode, 'menu_ids' => $ids]);
    }

    /**
     * @return array<string, mixed>
     */
    public function assign(array $p, Context $ctx): array
    {
        $id   = (int) $p['id'];
        $mode = (string) $p['assignment'];
        $ids  = array_values(array_unique(array_filter(array_map('intval', (array) ($p['menu_ids'] ?? [])))));

        if (\in_array($mode, ['only', 'except'], true) && !$ids) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_PARAM_REQUIRED', 'menu_ids');
        }

        $spec  = $this->spec();
        $model = $this->itemModel($spec, ['client_id' => 0], $id);
        $item  = $this->getItem($model, $id);
        $this->assertNotCheckedOut($item, $ctx);

        if ((int) $item['client_id'] !== 0) {
            throw new ApiException(422, 'validation_failed', Lang::t('COM_SITEMANAGER_ERR_MODULE_ADMIN_ASSIGN'));
        }

        $this->requireLimit($spec, $ctx, Features::WRITE, $item);

        $changes = ['assignment' => $mode, 'assigned' => \in_array($mode, ['only', 'except'], true) ? $ids : []];
        $prep    = $this->saveItem($model, $id, $changes, $this->formPath($spec), fn (array $data, ?array $before) => $this->prepareModule($data, $before, $changes));
        $old     = array_search((string) ($item['assignment'] ?? '0'), self::ASSIGNMENT, true) ?: 'all';
        $oldIds  = array_values(array_map(static fn ($v) => abs((int) $v), (array) ($item['assigned'] ?? [])));
        $result  = ['id' => $id, 'from' => ['assignment' => $old, 'menu_ids' => $oldIds], 'to' => ['assignment' => $mode, 'menu_ids' => $changes['assigned']]];

        if ($ctx->dryRun) {
            return $result;
        }

        $this->backupAssignment($ctx, $id, $item);
        $this->backupRecords($ctx, '#__modules', 'id', [$id], 'module ' . $id);
        $this->commitSave($model, $prep['data']);

        return $result + ['changed' => true];
    }

    /**
     * @return array<string, mixed>
     */
    public function positions(array $p, Context $ctx): array
    {
        $clientId  = (int) ($p['client_id'] ?? 0);
        $db        = $this->services->db();
        $templates = $db->setQuery(
            $db->createQuery()->select($db->quoteName('element'))->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('template'))
                ->where($db->quoteName('client_id') . ' = ' . $clientId)
        )->loadColumn();
        $base      = $clientId === 1 ? JPATH_ADMINISTRATOR : JPATH_SITE;
        $declared  = [];

        foreach ($templates as $t) {
            $file = $base . '/templates/' . $t . '/templateDetails.xml';

            if (!is_file($file)) {
                continue;
            }

            $xml = @simplexml_load_file($file, 'SimpleXMLElement', LIBXML_NONET);

            if ($xml && isset($xml->positions)) {
                foreach ($xml->positions->position as $pos) {
                    $declared[(string) $pos][] = (string) $t;
                }
            }
        }

        $used = $db->setQuery(
            $db->createQuery()->select([$db->quoteName('position'), 'COUNT(*) AS ' . $db->quoteName('modules')])->from($db->quoteName('#__modules'))
                ->where($db->quoteName('client_id') . ' = ' . $clientId)
                ->where($db->quoteName('published') . ' >= 0')
                ->group($db->quoteName('position'))
        )->loadAssocList('position', 'modules');

        $out = [];

        foreach (array_unique(array_merge(array_keys($declared), array_keys($used))) as $pos) {
            // "Limited to": only the chosen positions
            if ($pos === '' || !$this->services->gateway()->allowsItem($ctx, 'modules', Features::READ, self::positionKey($clientId, (string) $pos))) {
                continue;
            }

            $out[] = ['position' => $pos, 'templates' => $declared[$pos] ?? [], 'modules' => (int) ($used[$pos] ?? 0)];
        }

        usort($out, static fn ($a, $b) => strcmp($a['position'], $b['position']));

        return ['client_id' => $clientId, 'items' => $out, 'total' => \count($out)];
    }

    /**
     * @return array<string, mixed>
     */
    public function types(array $p, Context $ctx): array
    {
        /** @var \Joomla\CMS\MVC\Model\ListModel $model */
        $model = $this->model('com_modules', 'Select');
        $model->setState('client_id', (int) ($p['client_id'] ?? 0));
        $items = $model->getItems() ?: [];
        $out   = [];

        foreach ($items as $i) {
            $out[] = ['module' => (string) $i->module, 'name' => (string) ($i->name ?? ''), 'description' => strip_tags((string) ($i->desc ?? '')), 'extension_id' => (int) ($i->extension_id ?? 0)];
        }

        return ['items' => $out, 'total' => \count($out)];
    }
}
