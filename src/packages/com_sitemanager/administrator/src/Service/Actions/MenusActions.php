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
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\MVC\Model\FormModel;

/**
 * Feature 7 - Menus: menus (menu types) and menu items, through com_menus' own models.
 */
final class MenusActions extends ContentCrudActions
{
    public function actions(): array
    {
        return array_merge(
            $this->crud($this->menus()),
            $this->crud($this->items()),
            [
                $this->action('menus_types_list', 'menus', false, 'GET', 'menus/types', 'List the menu item types that can be created (component views, URL, alias, separator, heading), with the link to use for each.', [
                    'client_id' => S::enum('0 = site (default), 1 = administrator.', [0, 1], 'integer'),
                ], [], [$this, 'types']),
            ]
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function menus(): array
    {
        $client = ['client_id' => S::enum('0 = site menus (default), 1 = administrator menus.', [0, 1], 'integer')];

        return [
            'tool' => 'menus', 'path' => 'menus', 'label' => 'menu', 'feature' => 'menus',
            'limit' => static fn (array $r) => [strtolower((string) ($r['menutype'] ?? ''))],
            'component' => 'com_menus', 'list' => 'Menus', 'item' => 'Menu',
            'table' => '#__menu_types', 'key' => 'id', 'states' => false,
            'params' => $client,
            'filters' => ['search' => [S::str('Text in the title or menu type.'), 'search']],
            'listStates' => fn (array $p) => ['client_id' => (int) ($p['client_id'] ?? 0)],
            'itemStates' => static fn (FormModel $m, array $p) => $m->setState('client_id', (int) ($p['client_id'] ?? 0)),
            'defaults' => fn (array $p) => ['client_id' => (int) ($p['client_id'] ?? 0)],
            'forced'   => ['client_id'],
            'scope'    => fn (array $p) => ['client_id', (int) ($p['client_id'] ?? 0)],
            'map' => static fn (array $r) => self::only($r, ['id', 'menutype', 'title', 'description', 'client_id', 'count_published', 'count_unpublished', 'count_trashed']),
            // Deleting a menu deletes its items too: back them up, and rebuild the tree on Undo
            'beforeChange' => function (Context $ctx, int $id, string $op, array $p, ?array $before): void {
                // Delete removes the menu's items and menu modules; renaming the menutype changes them too
                $renamed = $op === 'update' && isset($p['data']['menutype']) && (string) $p['data']['menutype'] !== (string) ($before['menutype'] ?? '');

                if (!$before || ($op !== 'delete' && !$renamed)) {
                    return;
                }

                $db   = $this->services->db();
                $rows = $db->setQuery(
                    $db->createQuery()->select('*')->from($db->quoteName('#__menu'))
                        ->where($db->quoteName('menutype') . ' = ' . $db->quote((string) $before['menutype']))
                )->loadAssocList();

                // Joomla also deletes the menu modules (mod_menu) that show this menu
                $modules = $db->setQuery(
                    $db->createQuery()->select('*')->from($db->quoteName('#__modules'))
                        ->where($db->quoteName('module') . ' = ' . $db->quote('mod_menu'))
                        ->where($db->quoteName('params') . ' LIKE ' . $db->quote('%"menutype":' . json_encode((string) $before['menutype']) . '%'))
                )->loadAssocList();

                // Removing them is a delete in Modules: it needs Modify there, for each module's position
                if ($modules && $op === 'delete' && !$ctx->internal) {
                    foreach ($modules as $module) {
                        $this->services->gateway()->requireItem(
                            $ctx,
                            'modules',
                            Features::MODIFY,
                            ModulesActions::positionKey((int) ($module['client_id'] ?? 0), (string) ($module['position'] ?? '')),
                            (string) ($module['title'] ?? '')
                        );
                    }
                }

                if ($rows) {
                    $this->services->backups()->backupAction($ctx, 'menu ' . $id . ' tree', 'menus_items_rebuild', []);
                    $this->services->backups()->backupRows($ctx, '#__menu', 'id', $rows, 'menu ' . $id . ' items');
                }

                if ($modules) {
                    $this->services->backups()->backupRows($ctx, '#__modules', 'id', $modules, 'menu ' . $id . ' modules');
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function items(): array
    {
        return [
            'tool' => 'menus_items', 'path' => 'menus/items', 'label' => 'menu item', 'feature' => 'menus',
            'limit' => static fn (array $r) => [strtolower((string) ($r['menutype'] ?? ''))],
            // Making an item the home page takes that from the current home item, which may be in another menu
            'limitNew' => fn (array $d) => array_values(array_unique(array_merge(
                [strtolower((string) ($d['menutype'] ?? ''))],
                !empty($d['home']) ? $this->homeMenus((string) ($d['language'] ?? '*')) : []
            ))),
            'component' => 'com_menus', 'list' => 'Items', 'item' => 'Item',
            'table' => '#__menu', 'key' => 'id', 'stateField' => 'published', 'deleteNeedsTrash' => true, 'rebuild' => true,
            'filters' => [
                'menutype'  => [S::str('Only items of this menu (menu type, e.g. mainmenu).'), 'menutype'],
                'client_id' => [S::enum('0 = site (default), 1 = administrator.', [0, 1], 'integer'), 'client_id'],
                'search'    => [S::str('Text in the title, alias or link.'), 'search'],
                'published' => [S::enum('State.', ['published', 'unpublished', 'trashed', 'all']), 'published'],
                'level'     => [S::int('Maximum depth.'), 'level'],
                'parent_id' => [S::int('Only children of this item.'), 'parent_id'],
                'language'  => [S::str('Language tag.'), 'language'],
                'access'    => [S::int('Only this access level.'), 'access'],
            ],
            'listStates' => static fn (array $p) => ['filter.client_id' => (int) ($p['client_id'] ?? 0)],
            'itemStates' => fn (FormModel $m, array $p, ?int $id) => $this->itemState($m, $p, $id),
            'defaults' => fn () => ['parent_id' => 1, 'published' => 1, 'language' => '*', 'type' => 'component', 'browserNav' => 0],
            // The administrator's built-in component menu is protected in Joomla and not shown in its menu manager
            'protect'  => static fn (array $item) => (string) ($item['menutype'] ?? '') === 'main',
            'prepare'  => fn (array $data, ?array $before) => $this->prepareItem($data, $before),
            'map' => static fn (array $r) => self::only($r, ['id', 'menutype', 'menutype_title', 'title', 'alias', 'path', 'link', 'type', 'published', 'parent_id',
                'level', 'lft', 'home', 'language', 'access', 'access_level', 'component_id', 'browserNav', 'client_id', 'checked_out']),
            // Joomla merges the link's request arguments into params when it loads an item; show params as stored
            'clean' => static function (array $item): array {
                if (\is_array($item['params'] ?? null) && \is_array($item['request'] ?? null)) {
                    $item['params'] = array_diff_key($item['params'], $item['request'] + ['option' => 1]);
                }

                return $item;
            },
        ];
    }

    /**
     * Menus (lowercased) of the current home items for a language.
     *
     * @return list<string>
     */
    private function homeMenus(string $language): array
    {
        $db = $this->services->db();

        try {
            $rows = $db->setQuery(
                $db->createQuery()->select($db->quoteName('menutype'))->from($db->quoteName('#__menu'))
                    ->where($db->quoteName('home') . ' = 1')->where($db->quoteName('client_id') . ' = 0')
                    ->where($db->quoteName('language') . ' = :lang')->bind(':lang', $language)
            )->loadColumn();
        } catch (\Throwable) {
            $rows = [];
        }

        return array_map(static fn ($m) => strtolower((string) $m), $rows);
    }

    /**
     * The menu item model reads its type, link, menu and client from its state (normally from the request).
     */
    private function itemState(FormModel $m, array $p, ?int $id): void
    {
        $data = \is_array($p['data'] ?? null) ? $p['data'] : [];
        $row  = null;

        if ($id) {
            $table = $m->getTable();

            if ($table->load($id)) {
                $row = $table;
            }
        }

        $menutype = (string) ($data['menutype'] ?? $row->menutype ?? '');
        $clientId = $row->client_id ?? null;
        $typeId   = 0;

        if ($menutype !== '') {
            $db  = $this->services->db();
            $obj = $db->setQuery(
                $db->createQuery()->select($db->quoteName(['id', 'client_id']))->from($db->quoteName('#__menu_types'))
                    ->where($db->quoteName('menutype') . ' = ' . $db->quote($menutype))
            )->loadObject();

            if (!$obj && !$row) {
                throw new ApiException(422, 'validation_failed', Lang::t('COM_SITEMANAGER_ERR_MENUTYPE', $menutype));
            }

            if ($obj) {
                $typeId   = (int) $obj->id;
                $clientId ??= (int) $obj->client_id;
            }
        }

        $m->setState('item.id', $id ?: 0);
        $m->setState('item.menutype', $menutype);
        $m->setState('item.menutypeid', $typeId);
        $m->setState('item.client_id', (int) ($clientId ?? ($data['client_id'] ?? 0)));
        $m->setState('item.parent_id', (int) ($data['parent_id'] ?? $row->parent_id ?? 1));

        $type = $data['type'] ?? ($row->type ?? 'component');
        $m->setState('item.type', $type);

        $link = $data['link'] ?? ($row->link ?? null);

        if ($link) {
            $m->setState('item.link', $link);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>|null  $before
     *
     * @return array<string, mixed>
     */
    private function prepareItem(array $data, ?array $before): array
    {
        $type   = (string) ($data['type'] ?? 'component');
        $parent = (int) ($data['parent_id'] ?? 1);
        $menu   = (string) ($data['menutype'] ?? '');
        $moved  = $before === null || (string) ($before['menutype'] ?? '') !== $menu || (int) ($before['parent_id'] ?? 1) !== $parent;

        // The parent decides the item's place and address: it must be in the same menu
        if ($parent > 1 && $moved) {
            $db    = $this->services->db();
            $other = $db->setQuery(
                $db->createQuery()->select($db->quoteName('menutype'))->from($db->quoteName('#__menu'))->where($db->quoteName('id') . ' = ' . $parent)
            )->loadResult();

            if ($other === null || strtolower((string) $other) !== strtolower($menu)) {
                throw new ApiException(422, 'validation_failed', Lang::t('COM_SITEMANAGER_ERR_MENU_PARENT'));
            }
        }

        if ($type === 'component' && !empty($data['link'])) {
            parse_str((string) parse_url(htmlspecialchars_decode((string) $data['link']), PHP_URL_QUERY), $args);

            if (empty($args['option'])) {
                throw new ApiException(422, 'validation_failed', Lang::t('COM_SITEMANAGER_ERR_MENU_LINK'));
            }

            $component = ComponentHelper::getComponent((string) $args['option'], true);

            if (empty($component->id)) {
                throw new ApiException(422, 'validation_failed', Lang::t('COM_SITEMANAGER_ERR_MENU_LINK'));
            }

            $data['component_id'] = (int) $component->id;

            // A new link replaces the stored request variables
            if ($before !== null && ($before['link'] ?? '') !== $data['link']) {
                $data['request'] = $args;
            } elseif ($before === null) {
                $data['request'] = $args;
            }
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function types(array $p, Context $ctx): array
    {
        /** @var \Joomla\Component\Menus\Administrator\Model\MenutypesModel $model */
        $model = $this->model('com_menus', 'Menutypes');
        $model->setState('client_id', (int) ($p['client_id'] ?? 0));
        $out  = [];
        $lang = \Joomla\CMS\Factory::getApplication()->getLanguage();

        foreach ((array) $model->getTypeOptions() as $component => $options) {
            $lang->load($component . '.sys', JPATH_ADMINISTRATOR) || $lang->load($component . '.sys', JPATH_ADMINISTRATOR . '/components/' . $component);
            $lang->load($component, JPATH_SITE) || $lang->load($component, JPATH_SITE . '/components/' . $component);

            foreach ((array) $options as $o) {
                $request = (array) ($o->request ?? []);
                $out[]   = [
                    'component'   => (string) $component,
                    'title'       => Text::_((string) ($o->title ?? '')),
                    'description' => trim(strip_tags(Text::_((string) ($o->description ?? ''))), " \f\n\r\t\v\0"),
                    'type'        => 'component',
                    'link'        => $request ? 'index.php?' . http_build_query($request) : '',
                ];
            }
        }

        foreach (['url', 'alias', 'separator', 'heading'] as $special) {
            $out[] = ['component' => 'system', 'title' => $special, 'description' => '', 'type' => $special, 'link' => $special === 'url' ? 'https://...' : ''];
        }

        return ['items' => $out, 'total' => \count($out)];
    }
}
