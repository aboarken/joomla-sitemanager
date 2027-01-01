<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Actions\Support;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\Actions\AbstractActions;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\MVC\Model\FormModel;
use Joomla\CMS\MVC\Model\ListModel;

/**
 * Generic list / get / create / update / delete / state / check-in actions for records that Joomla manages with a
 * list model and an admin model (articles, categories, menus, modules...). Used by the Content, Menus and Modules
 * features, so every Joomla rule, event and plugin trigger still runs.
 *
 * A spec is an array with these keys:
 * - tool        Tool name prefix, e.g. content_articles
 * - path        REST path, e.g. content/articles
 * - label       Name of one record, e.g. article
 * - feature     Feature key
 * - component   e.g. com_content
 * - list, item  List model and admin model names, e.g. Articles, Article
 * - table, key  Database table and key, e.g. #__content, id
 * - filters     param => [schema, state key]
 * - params      Extra parameters for every action (e.g. extension, context, client_id): param => schema
 * - listStates  fn(array $p): array state => value (extra states of the list model, set as given)
 * - itemStates  fn(AdminModel $model, array $p, ?int $id): void (prepare the admin model)
 * - defaults    fn(array $p): array (values added to "data" on create)
 * - prepare     fn(array $data, ?array $before, array $p): array (adjust data before validation)
 * - map         fn(array $row): array (list rows)
 * - clean       fn(array $item): array (single items)
 * - formPath    Extra form path
 * - states      bool: add a state action (publish / unpublish / archive / trash) and a check-in action
 * - beforeChange fn(Context $ctx, int $id, string $op, array $p, ?array $before): void (extra backups, before the row backup)
 * - scope       fn(array $p): [field, value] records must match (e.g. extension, context, client_id)
 * - forced      Keys of defaults() that always win over the client's data
 * - deleteNeedsTrash  bool (Joomla only deletes trashed records): delete trashes first
 * - limit       fn(array $record): list<string|list<string>> the items (of the feature's "Limited to" list) a stored
 *               record belongs to, e.g. ["cat:12"]. The user's groups must reach all of them: Read only to see the
 *               record, Read and write to change it. An entry that is a list is reached when any of its items is
 *               (a category or one of its parents).
 * - limitNew    fn(array $data, array $p): same, for a new record or a record after a change (default: limit)
 * - rebuild     bool: the table is a nested set (categories, tags, menu items). Adds a rebuild action, and every
 *               update/delete records a rebuild as part of its Undo, so restored rows get valid tree values.
 */
abstract class ContentCrudActions extends AbstractActions
{
    public const STATE_VALUES = ['published' => 1, 'unpublished' => 0, 'archived' => 2, 'trashed' => -2];

    /**
     * @param  array<string, mixed>  $spec
     *
     * @return list<\Aboarken\Component\Sitemanager\Administrator\Service\ActionDefinition>
     */
    protected function crud(array $spec): array
    {
        $t      = $spec['tool'];
        $path   = $spec['path'];
        $label  = $spec['label'];
        $f      = $spec['feature'];
        $extra  = $spec['params'] ?? [];
        $filters = [];

        foreach ($spec['filters'] ?? [] as $name => $def) {
            $filters[$name] = $def[0];
        }

        $idVar = ['pathVars' => ['id' => '(\d+)']];
        $id    = ['id' => S::int('ID of the ' . $label . '.')];

        $actions = [
            $this->action($t . '_list', $f, false, 'GET', $path, 'List ' . $label . ' records with filters.', $extra + $filters + [
                'ordering'  => S::str('Column to sort on (as in the Joomla admin list).'),
                'direction' => S::enum('Sort direction.', ['asc', 'desc']),
            ] + S::paging(), [], fn ($p, $c) => $this->crudList($spec, $p, $c)),
            $this->action(
                $t . '_get',
                $f,
                false,
                'GET',
                $path . '/:id',
                'Get one ' . $label . ' with all its fields.',
                $extra + $id,
                ['id'],
                fn ($p, $c) => $this->crudGet($spec, $p, $c),
                $idVar
            ),
            $this->action(
                $t . '_create',
                $f,
                true,
                'POST',
                $path,
                'Create a ' . $label . ' through Joomla\'s own model (validation, events and plugins run).',
                $extra + self::dataParam($label),
                ['data'],
                fn ($p, $c) => $this->crudCreate($spec, $p, $c)
            ),
            $this->action(
                $t . '_update',
                $f,
                true,
                'PATCH',
                $path . '/:id',
                'Change a ' . $label . '. Send only the fields to change in "data"; the old version is backed up.',
                $extra + $id + self::dataParam($label),
                ['id', 'data'],
                fn ($p, $c) => $this->crudUpdate($spec, $p, $c),
                $idVar + ['idempotent' => true]
            ),
            $this->action(
                $t . '_delete',
                $f,
                true,
                'DELETE',
                $path . '/:id',
                'Delete a ' . $label . ($spec['deleteNeedsTrash'] ?? false ? ' (it is trashed first, as Joomla requires)' : '') . '. It is backed up first.',
                $extra + $id,
                ['id'],
                fn ($p, $c) => $this->crudDelete($spec, $p, $c),
                $idVar
            ),
        ];

        if ($spec['states'] ?? true) {
            $actions[] = $this->action($t . '_state', $f, true, 'PATCH', $path . '/state', 'Publish, unpublish, archive or trash ' . $label . ' records.', $extra + [
                'ids'   => S::arr('IDs of the records.', ['type' => 'integer']),
                'state' => S::enum('New state.', array_keys(self::STATE_VALUES)),
            ], ['ids', 'state'], fn ($p, $c) => $this->crudState($spec, $p, $c), ['target' => 'state', 'idempotent' => true]);
            $actions[] = $this->action($t . '_checkin', $f, true, 'PATCH', $path . '/checkin', 'Check in (unlock) ' . $label . ' records left checked out.', $extra + [
                'ids' => S::arr('IDs of the records.', ['type' => 'integer']),
            ], ['ids'], fn ($p, $c) => $this->crudCheckin($spec, $p, $c), ['idempotent' => true]);
        }

        if ($spec['rebuild'] ?? false) {
            $actions[] = $this->action(
                $t . '_rebuild',
                $f,
                true,
                'PATCH',
                $path . '/rebuild',
                'Rebuild the ' . $label . ' tree (repairs the nested-set values, like the Rebuild button in the Joomla admin).',
                $extra,
                [],
                fn ($p, $c) => $this->crudRebuild($spec, $p, $c),
                ['idempotent' => true]
            );
        }

        return $actions;
    }

    /**
     * @param  array<string, mixed>  $spec
     *
     * @return array<string, mixed>
     */
    protected function crudRebuild(array $spec, array $p, Context $ctx): array
    {
        // A tree is rebuilt as a whole: the items of an empty record are reached only without a limit (or, for
        // tags, when "Tags" is ticked)
        $this->requireLimit($spec, $ctx, Features::WRITE, []);

        if ($ctx->dryRun) {
            return ['would_rebuild' => $spec['label'] . ' tree'];
        }

        $model = $this->itemModel($spec, $p, null);

        if (!$model->rebuild()) {
            throw new ApiException(422, 'rebuild_failed', $this->modelError($model));
        }

        return ['rebuilt' => true];
    }

    /**
     * Nested sets: Undo restores rows, then rebuilds the tree.
     *
     * @param  array<string, mixed>  $spec
     */
    protected function backupRebuild(array $spec, array $p, Context $ctx, string $target): void
    {
        if (!($spec['rebuild'] ?? false) || $ctx->dryRun) {
            return;
        }

        $params = array_intersect_key($p, $spec['params'] ?? []);
        $this->services->backups()->backupAction($ctx, $target, $spec['tool'] . '_rebuild', $params);
    }

    // ------------------------------------------------------------------ models

    /**
     * @param  array<string, mixed>  $spec
     */
    protected function itemModel(array $spec, array $p, ?int $id = null): FormModel
    {
        /** @var AdminModel $model */
        $model = $this->model($spec['component'], $spec['item']);
        $model->setState($model->getName() . '.id', $id ?: 0);

        if (isset($spec['itemStates'])) {
            $spec['itemStates']($model, $p, $id);
        }

        return $model;
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    /**
     * Why Joomla refused: the model error, or else the error messages plugins put in the message queue.
     */
    protected function reason(object $model, string $fallbackKey): string
    {
        $msg = $this->modelError($model);

        if ($msg !== Lang::t('COM_SITEMANAGER_ERR_SAVE_FAILED')) {
            return $msg;
        }

        $out = [];

        foreach (Factory::getApplication()->getMessageQueue(true) as $m) {
            if (\in_array($m['type'] ?? '', ['error', 'danger', 'warning'], true)) {
                $out[] = trim(strip_tags((string) $m['message']), " \f\n\r\t\v\0");
            }
        }

        return $out ? implode(' ', array_unique($out)) : Lang::t($fallbackKey);
    }

    /**
     * @param  array<string, mixed>  $spec
     * @param  array<string, mixed>|null  $item
     *
     * @return array<string, mixed>|null
     */
    protected function view(array $spec, ?array $item): ?array
    {
        if ($item === null) {
            return null;
        }

        unset($item['typeAlias'], $item['tagsHelper']);

        return isset($spec['clean']) ? $spec['clean']($item) : $item;
    }

    /**
     * The admin forms always post every text field, at least as an empty string. Clients of the API send only what
     * they need, so fill empty strings into text columns that do not allow NULL (PostgreSQL refuses NULL there).
     *
     * @param  array<string, mixed>  $spec
     * @param  array<string, mixed>  $data
     *
     * @return array<string, mixed>
     */
    protected function fillText(array $spec, array $data): array
    {
        $db = $this->services->db();

        foreach ($db->getTableColumns($spec['table'], false) as $name => $col) {
            $col  = (array) $col;
            $type = strtolower((string) ($col['Type'] ?? $col['type'] ?? ''));

            if (
                ($data[$name] ?? null) === null && strtoupper((string) ($col['Null'] ?? $col['null'] ?? 'YES')) === 'NO' && ($col['Default'] ?? null) === null
                && preg_match('/char|text/', $type)
            ) {
                $data[$name] = '';
            }
        }

        return $data;
    }

    /**
     * The API application does not know the administrator form folder of the component, so add it.
     *
     * @param  array<string, mixed>  $spec
     */
    protected function formPath(array $spec): string
    {
        return $spec['formPath'] ?? JPATH_ADMINISTRATOR . '/components/' . $spec['component'] . '/forms';
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    protected function listModel(array $spec): ListModel
    {
        /** @var ListModel $model */
        $model = $this->model($spec['component'], $spec['list']);

        return $model;
    }

    // ------------------------------------------------------------------ handlers

    /**
     * @param  array<string, mixed>  $spec
     *
     * @return array<string, mixed>
     */
    protected function crudList(array $spec, array $p, ?Context $ctx = null): array
    {
        $model = $this->listModel($spec);

        // Populate the model's default state, then set the raw states (e.g. client_id, filter.extension)
        $model->getState();

        foreach (isset($spec['listStates']) ? $spec['listStates']($p) : [] as $key => $value) {
            $model->setState($key, $value);
        }

        $states = [];

        foreach ($spec['filters'] ?? [] as $name => $def) {
            if (\array_key_exists($name, $p) && $p[$name] !== null && $p[$name] !== '') {
                $value = $p[$name];

                if (\is_bool($value)) {
                    $value = (int) $value;
                }

                if ($name === 'state' || $name === 'published') {
                    $value = $value === 'all' ? '*' : (\is_string($value) && isset(self::STATE_VALUES[$value]) ? self::STATE_VALUES[$value] : $value);
                }

                $states[$def[1]] = $value;
            }
        }

        // listFromModel prefixes "filter." when the key has no dot
        return $this->listFromModel($model, $states, $p, $spec['map'] ?? null, $this->limitFilter($spec, $ctx));
    }

    // ------------------------------------------------------------------ "Limited to" of the permission

    /**
     * Null when the user reaches every record; otherwise a test for the records of a list.
     *
     * @param  array<string, mixed>  $spec
     */
    protected function limitFilter(array $spec, ?Context $ctx): ?\Closure
    {
        if ($ctx === null || !isset($spec['limit']) || $this->services->permissions()->items($ctx->groups, $spec['feature'], Features::READ) === null) {
            return null;
        }

        $gateway = $this->services->gateway();

        return function (array $row) use ($spec, $ctx, $gateway): bool {
            foreach ($spec['limit']($row) as $item) {
                if (!$this->reaches($ctx, $spec['feature'], Features::READ, $item)) {
                    return false;
                }
            }

            return true;
        };
    }

    /**
     * @param  string|list<string>  $item  one item, or alternatives of which one is enough
     */
    private function reaches(Context $ctx, string $feature, int $mode, string|array $item): bool
    {
        foreach ((array) $item as $one) {
            if ($this->services->gateway()->allowsItem($ctx, $feature, $mode, $one)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ids of a category and of its parents (the root excluded), as "cat:" items: ticking a category in "Limited to"
     * includes its subcategories.
     *
     * @return list<string>
     */
    protected function categoryOf(mixed $id): array
    {
        // Joomla turns a category that is not a number into a new category at the top: only "All" reaches it
        if (\is_int($id) || (\is_string($id) && ctype_digit($id))) {
            return $this->categoryPath((int) $id);
        }

        return $id === null || $id === '' ? $this->categoryPath(0) : ['cat:new'];
    }

    /**
     * @return list<string>
     */
    protected function categoryPath(int $id): array
    {
        static $cache = [];

        if ($id <= 1) {
            return ['cat:root'];
        }

        if (!isset($cache[$id])) {
            $db = $this->services->db();

            try {
                $ids = $db->setQuery(
                    'SELECT ' . $db->quoteName('p.id') . ' FROM ' . $db->quoteName('#__categories') . ' AS ' . $db->quoteName('n')
                    . ' INNER JOIN ' . $db->quoteName('#__categories') . ' AS ' . $db->quoteName('p')
                    . ' ON ' . $db->quoteName('n.lft') . ' >= ' . $db->quoteName('p.lft') . ' AND ' . $db->quoteName('n.rgt') . ' <= ' . $db->quoteName('p.rgt')
                    . ' WHERE ' . $db->quoteName('n.id') . ' = ' . $id . ' AND ' . $db->quoteName('p.id') . ' > 1'
                )->loadColumn();
            } catch (\Throwable) {
                $ids = [];
            }

            $ids = array_map('intval', $ids ?: [$id]);
            $cache[$id] = array_values(array_unique(array_map(static fn ($i) => 'cat:' . $i, array_merge([$id], $ids))));
        }

        return $cache[$id];
    }

    /**
     * The user's groups must reach every item a record belongs to.
     *
     * @param  array<string, mixed>  $spec
     * @param  list<string>|null  $items  null: the items of $record
     */
    protected function requireLimit(array $spec, Context $ctx, int $mode, array $record, ?array $items = null): void
    {
        // Every tool that reaches one record comes through here: the record's viewing access level first
        $this->requireAccessLevel($record['access'] ?? null, $ctx);

        if (!isset($spec['limit'])) {
            return;
        }

        $label = (string) ($record['title'] ?? $record['name'] ?? '');

        foreach ($items ?? $spec['limit']($record) as $item) {
            if (!$this->reaches($ctx, $spec['feature'], $mode, $item)) {
                $first = \is_array($item) ? (string) ($item[0] ?? '') : $item;
                $this->services->gateway()->requireItem($ctx, $spec['feature'], $mode, $first, $label !== '' ? $label . ' (' . $first . ')' : $first);
            }
        }
    }

    /**
     * Joomla rewrites the language associations of every record that is linked, and of those no longer linked: the
     * user's groups must reach all of them.
     *
     * @param  array<string, mixed>       $spec
     * @param  array<string, mixed>       $data     The new values
     * @param  array<string, mixed>|null  $current  The record before the change
     */
    private function requireAssociations(array $spec, array $p, Context $ctx, array $data, ?array $current = null): void
    {
        if ($ctx->internal || !isset($data['associations']) || !isset($spec['limit'])) {
            return;
        }

        $limited = $this->services->permissions()->items($ctx->groups, $spec['feature'], Features::WRITE) !== null;

        // As plain numbers: "&#55;3" is 0 here and 73 after Joomla's filter
        foreach ((array) $data['associations'] as $id) {
            if ($id !== null && $id !== '' && !\is_int($id) && !(\is_string($id) && ctype_digit($id))) {
                throw ApiException::invalid('COM_SITEMANAGER_ERR_VALUE_SPELLING', 'associations');
            }
        }

        $ids = static fn (mixed $list): array => array_filter(array_map(static fn ($id) => \is_scalar($id) ? (int) $id : 0, (array) $list));
        $new = $ids($data['associations']);
        $old = $ids($current['associations'] ?? []);

        foreach (array_unique(array_merge(array_diff($new, $old), array_diff($old, $new))) as $id) {
            if ($id !== (int) ($current['id'] ?? 0)) {
                $linked = $this->getItem($this->itemModel($spec, $p, $id), $id);

                if ($limited) {
                    $this->requireLimit($spec, $ctx, Features::WRITE, $linked);
                } else {
                    // Not limited to chosen items: the viewing level of the linked record still counts
                    $this->requireAccessLevel($linked['access'] ?? null, $ctx);
                }
            }
        }
    }

    /**
     * Joomla creates a tag for every tag given as text ("#new#Name") when an article, contact or category is saved:
     * creating tags needs "Tags" in "Limited to".
     *
     * @param  array<string, mixed>  $spec
     * @param  array<string, mixed>  $data
     */
    protected function requireNewTags(array $spec, Context $ctx, array $data): void
    {
        if (!isset($spec['limit']) || !isset($data['tags'])) {
            return;
        }

        foreach ((array) $data['tags'] as $tag) {
            if (!\is_int($tag) && !(\is_string($tag) && ctype_digit($tag))) {
                $this->services->gateway()->requireItem($ctx, $spec['feature'], Features::WRITE, 'tags', Lang::t('COM_SITEMANAGER_SCOPE_NEW_TAG', (string) (\is_scalar($tag) ? $tag : '')));
            }
        }
    }

    /**
     * @param  array<string, mixed>  $spec
     * @param  array<string, mixed>  $data
     *
     * @return list<string>
     */
    protected function limitOfNew(array $spec, array $data, array $p): array
    {
        if (isset($spec['limitNew'])) {
            return $spec['limitNew']($data, $p);
        }

        return isset($spec['limit']) ? $spec['limit']($data) : [];
    }

    /**
     * @param  array<string, mixed>  $spec
     *
     * @return array<string, mixed>
     */
    protected function crudGet(array $spec, array $p, ?Context $ctx = null): array
    {
        $id   = (int) $p['id'];
        $item = $this->getItem($this->itemModel($spec, $p, $id), $id);
        $this->assertScope($spec, $item, $p);

        if ($ctx !== null) {
            $this->requireLimit($spec, $ctx, Features::READ, $item);
        }

        return $this->view($spec, $item);
    }

    /**
     * Records of another extension/context/client must not be reached through the wrong tool.
     *
     * @param  array<string, mixed>  $spec
     * @param  array<string, mixed>  $item
     */
    protected function assertScope(array $spec, array $item, array $p): void
    {
        if (isset($spec['scope'])) {
            [$field, $value] = $spec['scope']($p);

            if ($value !== null && isset($item[$field]) && (string) $item[$field] !== (string) $value) {
                throw ApiException::notFound();
            }
        }

        // Records Joomla itself hides and protects (e.g. the administrator's own menu entries)
        if (isset($spec['protect']) && $spec['protect']($item)) {
            throw ApiException::notFound();
        }
    }

    /**
     * The component whose Joomla permissions apply (categories and fields belong to their extension).
     *
     * @param  array<string, mixed>  $spec
     */
    protected function aclComponent(array $spec, array $p): string
    {
        if (isset($spec['scope'])) {
            $value = (string) ($spec['scope']($p)[1] ?? '');

            if (str_starts_with($value, 'com_')) {
                return explode('.', $value)[0];
            }
        }

        return (string) $spec['component'];
    }

    /**
     * The ids and their whole subtrees for a nested-set table (Joomla cascades state changes to the children,
     * and a delete moves the children up): all of them must be in the backup for Undo to be complete.
     *
     * @param  array<string, mixed>  $spec
     * @param  list<int>  $ids
     *
     * @return list<int>
     */
    protected function withDescendants(array $spec, array $ids): array
    {
        if (!($spec['rebuild'] ?? false) || !$ids) {
            return $ids;
        }

        $db    = $this->services->db();
        $table = $db->quoteName($spec['table']);
        $key   = $db->quoteName($spec['key']);

        try {
            $query = 'SELECT DISTINCT ' . $db->quoteName('c.' . $spec['key']) . ' FROM ' . $table . ' AS ' . $db->quoteName('n')
                . ' INNER JOIN ' . $table . ' AS ' . $db->quoteName('c')
                . ' ON ' . $db->quoteName('c.lft') . ' >= ' . $db->quoteName('n.lft') . ' AND ' . $db->quoteName('c.rgt') . ' <= ' . $db->quoteName('n.rgt')
                . ' WHERE ' . $db->quoteName('n.' . $spec['key']) . ' IN (' . implode(',', array_map('intval', $ids)) . ')';
            $all = array_map('intval', $db->setQuery($query, 0, 5000)->loadColumn());
        } catch (\Throwable) {
            return $ids;
        }

        return array_values(array_unique(array_merge($ids, $all)));
    }

    /**
     * Current state values of records.
     *
     * @param  array<string, mixed>  $spec
     * @param  list<int>  $ids
     *
     * @return array<int, int>
     */
    protected function statesOf(array $spec, array $ids): array
    {
        // A record without a state (a menu) has nothing to put back
        if (!$ids || ($spec['states'] ?? true) === false) {
            return [];
        }

        $db    = $this->services->db();
        $field = $spec['stateField'] ?? 'published';
        $rows  = $db->setQuery(
            $db->createQuery()->select($db->quoteName([$spec['key'], $field]))->from($db->quoteName($spec['table']))
                ->whereIn($db->quoteName($spec['key']), array_map('intval', $ids))
        )->loadAssocList($spec['key'], $field);

        return array_map('intval', $rows);
    }

    /**
     * Put state values back (after a delete that Joomla refused once the records were already trashed).
     *
     * @param  array<string, mixed>  $spec
     * @param  array<int, int>  $states
     */
    protected function putStatesBack(array $spec, array $states): void
    {
        $db    = $this->services->db();
        $field = $spec['stateField'] ?? 'published';
        $by    = [];

        foreach ($states as $id => $state) {
            $by[$state][] = (int) $id;
        }

        foreach ($by as $state => $ids) {
            $db->setQuery(
                $db->createQuery()->update($db->quoteName($spec['table']))
                    ->set($db->quoteName($field) . ' = ' . (int) $state)
                    ->whereIn($db->quoteName($spec['key']), $ids)
            )->execute();
        }
    }

    /**
     * Refuse to change a record that another user has open in the Joomla editor.
     *
     * @param  array<string, mixed>  $item
     */
    protected function assertNotCheckedOut(array $item, Context $ctx): void
    {
        $by = (int) ($item['checked_out'] ?? 0);

        if ($by > 0 && $by !== $ctx->userId) {
            throw ApiException::conflict('checked_out', 'COM_SITEMANAGER_ERR_CHECKED_OUT', $by);
        }
    }

    /**
     * @param  array<string, mixed>  $spec
     *
     * @return array<string, mixed>
     */
    protected function crudCreate(array $spec, array $p, Context $ctx): array
    {
        $data = self::data($p);
        unset($data['id']);

        if (isset($spec['defaults'])) {
            $defaults = $spec['defaults']($p);
            $data     = array_merge($data + $defaults, array_intersect_key($defaults, array_flip($spec['forced'] ?? [])));
        }

        $this->requireLimit($spec, $ctx, Features::WRITE, $data, $this->limitOfNew($spec, $data, $p));
        $this->requireNewTags($spec, $ctx, $data);
        $this->requireAssociations($spec, $p, $ctx, $data);
        $this->requireSaveAcl($this->aclComponent($spec, $p), null, $data);
        $model = $this->itemModel($spec, $p, null);
        $prep  = $this->saveItem($model, null, $data, $this->formPath($spec), $this->preparer($spec, $p));

        if ($ctx->dryRun) {
            return self::changes(null, array_diff_key($prep['data'], [$spec['key'] => 0]), $spec['hide'] ?? []);
        }

        $id = $this->commitSave($model, $this->fillText($spec, $prep['data']));

        if ($id < 1) {
            throw new ApiException(422, 'save_failed', Lang::t('COM_SITEMANAGER_ERR_SAVE_FAILED'));
        }

        $undo = ['id' => $id];

        foreach (array_keys($spec['params'] ?? []) as $k) {
            if (isset($p[$k])) {
                $undo[$k] = $p[$k];
            }
        }

        $this->backupCreate($ctx, $spec['label'] . ' ' . $id, $spec['tool'] . '_delete', $undo);
        $item = $this->getItem($this->itemModel($spec, $p, $id), $id);

        return ['id' => $id, 'created' => true, 'item' => $this->view($spec, $item)];
    }

    /**
     * @param  array<string, mixed>  $spec
     *
     * @return array<string, mixed>
     */
    protected function crudUpdate(array $spec, array $p, Context $ctx): array
    {
        $id      = (int) $p['id'];
        $changes = self::data($p);
        unset($changes['id']);

        $model   = $this->itemModel($spec, $p, $id);
        $current = $this->getItem($this->itemModel($spec, $p, $id), $id);
        $this->assertScope($spec, $current, $p);
        $this->requireLimit($spec, $ctx, Features::WRITE, $current);

        if (isset($spec['limit'])) {
            // Moving a record (other category, menu or position) needs the new place too
            $new = $this->limitOfNew($spec, $changes + $current, $p);

            if ($new !== $this->limitOfNew($spec, $current, $p)) {
                $this->requireLimit($spec, $ctx, Features::WRITE, $current, $new);
            }
        }

        // A new viewing level must be one the user has, like the current one
        $this->requireAccessLevel($changes['access'] ?? null, $ctx);
        $this->requireNewTags($spec, $ctx, $changes);
        $this->requireAssociations($spec, $p, $ctx, $changes, $current);
        $this->requireSaveAcl($this->aclComponent($spec, $p), $current, $changes);
        $this->assertNotCheckedOut($current, $ctx);
        $prep = $this->saveItem($model, $id, $changes, $this->formPath($spec), $this->preparer($spec, $p, $changes));

        if ($ctx->dryRun) {
            return ['id' => $id] + self::changes($this->view($spec, $prep['before']), array_intersect_key($this->view($spec, $prep['data']), $changes), $spec['hide'] ?? []);
        }

        if (isset($spec['beforeChange'])) {
            $spec['beforeChange']($ctx, $id, 'update', $p, $prep['before']);
        }

        $this->backupRebuild($spec, $p, $ctx, $spec['label'] . ' ' . $id);

        // The links to the same record in other languages are kept in a table of their own: Undo sets them again
        if (\array_key_exists('associations', $changes) && \is_array($current['associations'] ?? null) && $ctx->action !== '') {
            $this->services->backups()->backupAction(
                $ctx,
                $spec['label'] . ' ' . $id . ' associations',
                $ctx->action,
                array_diff_key($p, ['data' => 1, 'confirm' => 1, 'dry_run' => 1]) + ['id' => $id, 'data' => ['associations' => array_map('intval', $current['associations'])]]
            );
        }

        // A changed state or parent of a tree record reaches its children too
        $this->backupRecords($ctx, $spec['table'], $spec['key'], $this->withDescendants($spec, [$id]), $spec['label'] . ' ' . $id);
        $this->commitSave($model, $prep['data']);
        $item = $this->getItem($this->itemModel($spec, $p, $id), $id);

        return ['id' => $id, 'updated' => true, 'changes' => self::changes($this->view($spec, $prep['before']), array_intersect_key($this->view($spec, $item), $changes), $spec['hide'] ?? [])['changes'] ?? [], 'item' => $this->view($spec, $item)];
    }

    /**
     * @param  array<string, mixed>  $spec
     *
     * @return array<string, mixed>
     */
    protected function crudDelete(array $spec, array $p, Context $ctx): array
    {
        $id     = (int) $p['id'];
        $model  = $this->itemModel($spec, $p, $id);
        $before = $this->getItem($model, $id);
        $this->assertScope($spec, $before, $p);
        $this->requireLimit($spec, $ctx, Features::WRITE, $before);
        $this->assertNotCheckedOut($before, $ctx);
        $title  = (string) ($before['title'] ?? $before['name'] ?? '');
        $stateField = $spec['stateField'] ?? 'published';

        if ($ctx->dryRun) {
            return ['id' => $id, 'title' => $title, 'would_delete' => true, 'trashed_first' => ($spec['deleteNeedsTrash'] ?? false) && (int) ($before[$stateField] ?? 0) !== -2];
        }

        // Joomla deletes the record's permissions asset too. Undo restores the row, then saves the record once
        // through the update action, which makes Joomla create a fresh asset (with default permissions).
        $nameField = isset($before['title']) ? 'title' : (isset($before['name']) ? 'name' : null);

        if (!empty($before['asset_id']) && $nameField) {
            $this->services->backups()->backupAction(
                $ctx,
                $spec['label'] . ' ' . $id . ' permissions',
                $spec['tool'] . '_update',
                array_intersect_key($p, $spec['params'] ?? []) + ['id' => $id, 'data' => [$nameField => $before[$nameField]]]
            );
        }

        if (isset($spec['beforeChange'])) {
            $spec['beforeChange']($ctx, $id, 'delete', $p, $before);
        }

        $this->backupRebuild($spec, $p, $ctx, $spec['label'] . ' ' . $id);

        $touched = $this->withDescendants($spec, [$id]);
        $states  = $this->statesOf($spec, $touched);
        $this->backupRecords($ctx, $spec['table'], $spec['key'], $touched, $spec['label'] . ' ' . $id);
        $trashed = false;

        if (($spec['deleteNeedsTrash'] ?? false) && (int) ($before[$stateField] ?? 0) !== -2) {
            $pks = [$id];

            if (!$model->publish($pks, -2)) {
                throw new ApiException(422, 'delete_failed', $this->modelError($model));
            }

            $trashed = true;
            $model   = $this->itemModel($spec, $p, $id);
        }

        $pks = [$id];

        try {
            $ok = $model->delete($pks);
        } catch (\Throwable $e) {
            $ok = false;
        }

        // AdminModel::delete() can also return true when the record was skipped for lack of permission
        if (!$ok || $this->recordExists($spec, $id)) {
            // Joomla refused (records inside, permissions, a plugin): nothing may stay trashed because of this call
            if ($trashed) {
                $this->putStatesBack($spec, $states);
            }

            throw new ApiException(409, 'delete_refused', $this->reason($model, 'COM_SITEMANAGER_ERR_DELETE_REFUSED'));
        }

        return ['id' => $id, 'title' => $title, 'deleted' => true];
    }

    /**
     * @param  array<string, mixed>  $spec
     *
     * @return array<string, mixed>
     */
    protected function crudState(array $spec, array $p, Context $ctx): array
    {
        $ids   = $this->ids($p);
        $value = self::STATE_VALUES[(string) $p['state']];
        $model = $this->itemModel($spec, $p, null);

        foreach ($ids as $id) {
            $record = $this->getItem($this->itemModel($spec, $p, $id), $id);
            $this->assertScope($spec, $record, $p);
            $this->requireLimit($spec, $ctx, Features::WRITE, $record);
        }

        if ($ctx->dryRun) {
            return ['ids' => $ids, 'state' => $p['state'], 'would_change' => \count($ids)];
        }

        $this->backupRecords($ctx, $spec['table'], $spec['key'], $this->withDescendants($spec, $ids), $spec['label'] . ' state');
        $pks = $ids;

        if (!$model->publish($pks, $value)) {
            throw new ApiException(409, 'state_refused', $this->reason($model, 'COM_SITEMANAGER_ERR_STATE_REFUSED'));
        }

        // Joomla quietly skips records it may not change (checked out by someone else, the home page, no
        // permission): report what really happened.
        $now     = $this->statesOf($spec, $ids);
        $changed = array_values(array_filter($ids, static fn ($id) => ($now[$id] ?? null) === $value));
        $skipped = array_values(array_diff($ids, $changed));

        if (!$changed) {
            throw new ApiException(409, 'state_refused', $this->reason($model, 'COM_SITEMANAGER_ERR_STATE_REFUSED'));
        }

        return ['ids' => $changed, 'state' => $p['state'], 'changed' => true] + ($skipped ? ['skipped' => $skipped] : []);
    }

    /**
     * @param  array<string, mixed>  $spec
     *
     * @return array<string, mixed>
     */
    protected function crudCheckin(array $spec, array $p, Context $ctx): array
    {
        $ids = $this->ids($p);

        foreach ($ids as $id) {
            $record = $this->getItem($this->itemModel($spec, $p, $id), $id);
            $this->assertScope($spec, $record, $p);
            $this->requireLimit($spec, $ctx, Features::WRITE, $record);
        }

        if ($ctx->dryRun) {
            return ['ids' => $ids, 'would_check_in' => \count($ids)];
        }

        $this->backupRecords($ctx, $spec['table'], $spec['key'], $ids, $spec['label'] . ' check-in');
        $model = $this->itemModel($spec, $p, null);
        $count = $model->checkin($ids);

        if ($count === false) {
            throw new ApiException(422, 'checkin_failed', $this->modelError($model));
        }

        return ['ids' => $ids, 'checked_in' => (int) $count];
    }

    // ------------------------------------------------------------------ helpers

    /**
     * @return list<int>
     */
    protected function ids(array $p): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($p['ids'] ?? [])))));

        if (!$ids) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_PARAM_REQUIRED', 'ids');
        }

        if (\count($ids) > 500) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_TOO_MANY_IDS', 500);
        }

        return $ids;
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    protected function recordExists(array $spec, int $id): bool
    {
        $db = $this->services->db();

        return (int) $db->setQuery(
            $db->createQuery()->select('COUNT(*)')->from($db->quoteName($spec['table']))
                ->where($db->quoteName($spec['key']) . ' = ' . $id)
        )->loadResult() > 0;
    }

    /**
     * @param  array<string, mixed>  $spec
     * @param  array<string, mixed>  $changes
     */
    protected function preparer(array $spec, array $p, array $changes = []): ?\Closure
    {
        if (!isset($spec['prepare'])) {
            return null;
        }

        return static fn (array $data, ?array $before) => $spec['prepare']($data, $before, $p, $changes);
    }

    /**
     * Comma separated id list or list of ids → list<int>.
     *
     * @return list<int>
     */
    protected static function intList(mixed $value): array
    {
        if (\is_string($value)) {
            $value = explode(',', $value);
        }

        if (\is_array($value) && isset($value['tags']) && \is_string($value['tags'])) {
            $value = explode(',', $value['tags']);
        }

        return \is_array($value) ? array_values(array_filter(array_map('intval', $value))) : [];
    }
}
