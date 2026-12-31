<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Actions;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\ActionDefinition;
use Aboarken\Component\Sitemanager\Administrator\Service\ActionProviderInterface;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\JoomlaRights;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SecretMask;
use Aboarken\Component\Sitemanager\Administrator\Service\Services;
use Joomla\CMS\Access\Access;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\MVC\Model\FormModel;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\CMS\Table\Table;

/**
 * Base class for the feature action providers, with helpers to use Joomla's own models.
 */
abstract class AbstractActions implements ActionProviderInterface
{
    public function __construct(protected readonly Services $services)
    {
    }

    /**
     * Shorthand to define an action.
     *
     * @param  array<string, array<string, mixed>>  $params
     * @param  list<string>  $required
     * @param  array<string, mixed>  $opts  confirm, destructive, pathVars, target, summary, available, idempotent
     */
    protected function action(
        string $name,
        string $feature,
        bool $write,
        string $method,
        string $path,
        string $description,
        array $params,
        array $required,
        callable $handler,
        array $opts = []
    ): ActionDefinition {
        $pathVars = $opts['pathVars'] ?? [];

        // Path variables are parameters too
        foreach (array_keys($pathVars) as $var) {
            $params[$var] ??= S::str($var);

            if (!\in_array($var, $required, true)) {
                $required[] = $var;
            }
        }

        return new ActionDefinition(
            name: $name,
            feature: $feature,
            write: $write,
            method: $method,
            path: $path,
            description: $description,
            params: $params,
            required: $required,
            handler: \Closure::fromCallable($handler),
            confirm: $opts['confirm'] ?? false,
            destructive: $opts['destructive'] ?? ($method === 'DELETE'),
            pathVars: $pathVars,
            target: $opts['target'] ?? null,
            summary: isset($opts['summary']) ? \Closure::fromCallable($opts['summary']) : null,
            available: isset($opts['available']) ? \Closure::fromCallable($opts['available']) : null,
            idempotent: $opts['idempotent'] ?? ($method === 'PUT' || $method === 'DELETE'),
            item: $opts['item'] ?? null,
            confirmLocked: $opts['confirmLocked'] ?? false,
            deletes: $opts['deletes'] ?? false,
        );
    }

    // ------------------------------------------------------------------ Joomla models

    /**
     * Create a model of a component, the same one the Joomla admin uses.
     */
    protected function model(string $component, string $name, string $prefix = 'Administrator', array $config = ['ignore_request' => true]): BaseDatabaseModel
    {
        $app = Factory::getApplication();
        $app->getLanguage()->load($component, JPATH_ADMINISTRATOR)
            || $app->getLanguage()->load($component, JPATH_ADMINISTRATOR . '/components/' . $component);
        $app->getLanguage()->load('lib_joomla', JPATH_ADMINISTRATOR);

        // In the API application Joomla does not look in other components' forms folders: add them.
        foreach (['/forms', '/models/forms'] as $folder) {
            if (is_dir(JPATH_ADMINISTRATOR . '/components/' . $component . $folder)) {
                \Joomla\CMS\Form\Form::addFormPath(JPATH_ADMINISTRATOR . '/components/' . $component . $folder);
            }
        }

        $model = $app->bootComponent($component)->getMVCFactory()->createModel($name, $prefix, $config);

        if (!$model) {
            throw new ApiException(500, 'model_missing', Lang::t('COM_SITEMANAGER_ERR_MODEL', $component . ' ' . $name));
        }

        return $model;
    }

    /**
     * Read a list from a Joomla list model.
     *
     * @param  array<string, mixed>  $filters  filter.* states
     * @param  array<string, mixed>  $params   limit, offset, ordering, direction
     *
     * @return array{items: list<array<string, mixed>>, total: int, limit: int, offset: int}
     */
    protected function listFromModel(ListModel $model, array $filters, array $params, ?\Closure $map = null, ?\Closure $keep = null): array
    {
        $limit  = max(1, min(500, (int) ($params['limit'] ?? 20)));
        $offset = max(0, (int) ($params['offset'] ?? 0));

        // Populate the default state first, then override it
        $model->getState();

        foreach ($filters as $key => $value) {
            if ($value !== null && $value !== '') {
                $model->setState(str_contains($key, '.') ? $key : 'filter.' . $key, $value);
            }
        }

        if (!empty($params['ordering'])) {
            $model->setState('list.ordering', self::safeOrdering($model, (string) $params['ordering']));
        }

        if (!empty($params['direction'])) {
            $model->setState('list.direction', strtoupper((string) $params['direction']) === 'DESC' ? 'DESC' : 'ASC');
        }

        if ($keep !== null) {
            return $this->keptList($model, $limit, $offset, $map, $keep);
        }

        $model->setState('list.limit', $limit);
        $model->setState('list.start', $offset);

        $items = $model->getItems();

        if ($items === false) {
            // Database error texts are never sent to the client
            throw new ApiException(500, 'model_error', Lang::t('COM_SITEMANAGER_ERR_LIST_FAILED'), [], new \RuntimeException($this->modelError($model)));
        }

        $out = [];

        foreach ($items as $item) {
            $row   = self::toArray($item);
            $out[] = $map ? $map($row) : $row;
        }

        return ['items' => $out, 'total' => (int) $model->getTotal(), 'limit' => $limit, 'offset' => $offset];
    }

    /**
     * A list limited to the items the user's permission reaches: every page of the model is read (at most 20 000
     * records), the records outside the permission are dropped, then the requested page is returned.
     *
     * @return array{items: list<array<string, mixed>>, total: int, limit: int, offset: int}
     */
    private function keptList(ListModel $model, int $limit, int $offset, ?\Closure $map, \Closure $keep): array
    {
        $kept  = [];
        $total = (int) $model->getTotal();

        // Joomla moves a start past the end back to the last page, so the loop stops at the total
        for ($start = 0; $start < min($total, 20000); $start += 500) {
            $model->setState('list.limit', 500);
            $model->setState('list.start', $start);
            $items = $model->getItems();

            if ($items === false) {
                throw new ApiException(500, 'model_error', Lang::t('COM_SITEMANAGER_ERR_LIST_FAILED'), [], new \RuntimeException($this->modelError($model)));
            }

            foreach ($items as $item) {
                $row = self::toArray($item);

                if ($keep($row)) {
                    $kept[] = $map ? $map($row) : $row;
                }
            }

            if (\count($items) < 500) {
                break;
            }
        }

        return ['items' => \array_slice($kept, $offset, $limit), 'total' => \count($kept), 'limit' => $limit, 'offset' => $offset, 'limited' => true];
    }

    /**
     * A sort column for a Joomla list model.
     *
     * Joomla checks the column against the model's list of sortable fields only when it reads the request itself.
     * Here the value is set directly, and the core models put it into ORDER BY as it is: so it is checked here.
     */
    public static function safeOrdering(object $model, string $ordering): string
    {
        $ordering = trim($ordering, " \f\n\r\t\v\0");

        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/', $ordering)) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_ORDERING', mb_substr($ordering, 0, 60));
        }

        $allowed = [];

        try {
            $prop = new \ReflectionProperty($model, 'filter_fields');
            $allowed = array_map('strval', (array) $prop->getValue($model));
        } catch (\Throwable) {
        }

        if ($allowed && !\in_array($ordering, $allowed, true)) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_ORDERING', $ordering);
        }

        return $ordering;
    }

    // ------------------------------------------------------------------ Joomla permissions (ACL)

    /**
     * Joomla's own permission check for the token's user. The switches of Site Manager decide what the API offers;
     * Joomla's permissions still decide what this user may do, exactly as in the Joomla administrator.
     */
    protected function can(string $action, string $asset): bool
    {
        $user = Factory::getApplication()->getIdentity();

        return $user !== null && (bool) $user->authorise($action, $asset);
    }

    protected function requireAcl(string $action, string $asset): void
    {
        if (!$this->can($action, $asset)) {
            throw ApiException::forbidden('acl_denied', 'COM_SITEMANAGER_ERR_ACL', $action, $asset);
        }
    }

    /**
     * Create or edit permission for a record, as Joomla's form controllers check it.
     *
     * @param  array<string, mixed>|null  $before  The stored record (null = create)
     * @param  array<string, mixed>       $data    The new values
     */
    protected function requireSaveAcl(string $component, ?array $before, array $data): void
    {
        $catid = (int) ($data['catid'] ?? $before['catid'] ?? 0);

        if ($before === null) {
            $this->requireAcl('core.create', $catid > 0 && $component !== 'com_categories' ? $component . '.category.' . $catid : $component);

            return;
        }

        $asset = $component;

        if (!empty($before['asset_id'])) {
            $db   = $this->services->db();
            $name = (string) $db->setQuery(
                $db->createQuery()->select($db->quoteName('name'))->from($db->quoteName('#__assets'))->where($db->quoteName('id') . ' = ' . (int) $before['asset_id'])
            )->loadResult();
            $asset = $name !== '' ? $name : $asset;
        } elseif ($catid > 0 && $component !== 'com_categories') {
            $asset = $component . '.category.' . $catid;
        }

        if ($this->can('core.edit', $asset)) {
            return;
        }

        $owner = (int) ($before['created_by'] ?? $before['created_user_id'] ?? 0);
        $user  = Factory::getApplication()->getIdentity();

        if ($owner > 0 && $user && $owner === (int) $user->id && $this->can('core.edit.own', $asset)) {
            return;
        }

        throw ApiException::forbidden('acl_denied', 'COM_SITEMANAGER_ERR_ACL', 'core.edit', $asset);
    }

    /**
     * Load one item with an admin model.
     *
     * @return array<string, mixed>
     */
    protected function getItem(FormModel $model, int $id): array
    {
        $item = $model->getItem($id);

        if (!$item || empty($item->{$model->getTable()->getKeyName()})) {
            throw ApiException::notFound();
        }

        return self::toArray($item);
    }

    /**
     * Create or update an item through the admin model: form validation, save, events and plugins all run.
     *
     * @param  array<string, mixed>  $changes   Only the fields to change (updates keep the other values)
     * @param  string|null  $formPath  Extra form path (component forms folder)
     *
     * @return array{id: int, before: array<string, mixed>|null, data: array<string, mixed>}
     */
    protected function saveItem(FormModel $model, ?int $id, array $changes, ?string $formPath = null, ?\Closure $prepare = null): array
    {
        $table = $model->getTable();
        $key   = $table->getKeyName();
        $before = null;

        if ($formPath) {
            Form::addFormPath($formPath);
        }

        if ($id) {
            $before = $this->getItem($model, $id);
            // A masked secret that comes back unchanged keeps its stored value
            $data   = self::merge($before, SecretMask::restore($changes, $before));
        } else {
            $data = $changes;
        }

        $data[$key] = $id ?: 0;

        if ($prepare) {
            $data = $prepare($data, $before);
        }

        // Joomla finds the form of a module, template, menu item type or custom field by these names
        self::requireSafeNames($data);

        // Some models read jform from the request (custom fields, workflows)
        Factory::getApplication()->getInput()->set('jform', $data);

        $form = $model->getForm($data, false);

        if (!$form) {
            throw new ApiException(500, 'form_error', $this->modelError($model));
        }

        self::refuseCallbackFilters($form, $changes);

        // Fields Joomla locks for this user (publishing dates, state, featured without the "Edit State" right) are
        // not sent back with their stored values: Joomla refuses a locked field that carries a value, and keeps the
        // stored one when it is left out. A locked field the caller asked to change is refused here, with the reason:
        // Joomla itself would drop the change without a word.
        foreach (array_keys($data) as $field) {
            if (
                !\is_string($field) || !$form->getField($field)
                || !\in_array(strtolower((string) $form->getFieldAttribute($field, 'disabled', '')), ['true', '1', 'disabled'], true)
            ) {
                continue;
            }

            if (\array_key_exists($field, $changes) && ($before === null || (string) json_encode($changes[$field]) !== (string) json_encode($before[$field] ?? null))) {
                throw ApiException::forbidden('acl_denied', 'COM_SITEMANAGER_ERR_FIELD_LOCKED', $field);
            }

            unset($data[$field]);
        }

        $valid = $this->withTextFilters(static fn () => $model->validate($form, $data));

        if ($valid === false) {
            throw new ApiException(422, 'validation_failed', $this->modelError($model));
        }

        // Longer texts are filtered on purpose, and nothing is decided on them. A friendly value that the action itself
        // translated ("all" for a module's pages) is compared as translated.
        self::requireSameValues(array_filter(array_intersect_key($data, $changes) + $changes, static fn ($field): bool => !\is_string($field)
            || !\in_array(strtolower((string) ($form->getField($field)->type ?? '')), ['editor', 'textarea'], true), ARRAY_FILTER_USE_KEY), $valid);

        // Dates in the API are UTC, in both directions. Joomla's form filter reads them as the user's or the
        // server's local time: put the stored value back (not sent) or the client's own UTC value (sent).
        foreach (array_keys($valid) as $field) {
            if (!\in_array(strtoupper((string) $form->getFieldAttribute((string) $field, 'filter', '')), ['SERVER_UTC', 'USER_UTC'], true)) {
                continue;
            }

            if (\array_key_exists($field, $changes)) {
                $utc = self::utcDate($changes[$field]);

                if ($utc !== null) {
                    $valid[$field] = $utc;
                }
            } elseif ($before && \array_key_exists($field, $before)) {
                $valid[$field] = $before[$field];
            }
        }

        $valid = self::keepStoredSettings($valid, $before, $changes);

        return ['id' => (int) ($id ?: 0), 'before' => $before, 'data' => $valid];
    }

    /**
     * Run Joomla's form filter with a text filter for the user's groups that have none (see
     * JoomlaRights::groupsWithoutTextFilter). Only in memory and only for this call: nothing is stored.
     *
     * @template T
     * @param  \Closure(): T  $run
     *
     * @return T
     */
    protected function withTextFilters(\Closure $run): mixed
    {
        $user    = Factory::getApplication()->getIdentity();
        $params  = ComponentHelper::getParams('com_config');
        $stored  = $params->get('filters');
        $filters = json_decode((string) json_encode($stored ?? []), true) ?: [];
        $groups  = $user && $user->id ? array_map('intval', Access::getGroupsByUser((int) $user->id)) : [];
        $missing = JoomlaRights::groupsWithoutTextFilter($this->services->permissions(), $groups, $filters);

        if (!$missing) {
            return $run();
        }

        foreach ($missing as $g) {
            $filters[$g] = ['filter_type' => 'BL', 'filter_tags' => '', 'filter_attributes' => ''];
        }

        $params->set('filters', json_decode((string) json_encode($filters, JSON_FORCE_OBJECT)));

        try {
            return $run();
        } finally {
            $params->set('filters', $stored);
        }
    }

    /** For tests: the text filter to use in place of Joomla's (fn(string): string) */
    public static ?\Closure $textFilter = null;

    /** Settings that hold script, by name: custom JavaScript of a page or an element, and event handlers */
    protected const SCRIPT_KEYS = '/^(custom_?)?(js|javascript|script|scripts)$|_js$|^js_|^on(click|dblclick|load|error|focus|blur|change|submit|input|mouse[a-z]+|key[a-z]+|touch[a-z]+|pointer[a-z]+|animation[a-z]+|transition[a-z]+)$/i';

    /**
     * Texts that end up in a page (the content of a page builder page, the settings of a template style): for a user
     * whose texts Joomla filters, every text goes through that filter (scripts, frames and event handlers are removed),
     * and settings that hold script, or links that run script, are refused. For a user whose texts are not filtered (a
     * Super User) nothing changes.
     *
     * @param  array<string|int, mixed>                                $data
     * @param  (\Closure(array<string|int, mixed>): array<string|int, mixed>)|null  $first  Run first, only when the user is filtered
     *
     * @return array<string|int, mixed>
     */
    protected function cleanTexts(array $data, ?\Closure $first = null): array
    {
        $filter = $this->scriptFilter();

        if ($filter === null) {
            return $data;
        }

        $run = static fn (array $data): array => self::filterTexts($first ? $first($data) : $data, $filter);

        return self::$textFilter !== null ? $run($data) : $this->withTextFilters(static fn () => $run($data));
    }

    /**
     * @return \Closure(string): string|null  Null when this user's texts are not filtered
     */
    protected function scriptFilter(): ?\Closure
    {
        $filter = self::$textFilter;

        if ($filter === null) {
            if (!class_exists(\Joomla\CMS\Component\ComponentHelper::class)) {
                return null;
            }

            $filter = static fn (string $text): string => (string) \Joomla\CMS\Component\ComponentHelper::filterText($text);
            $probe  = (string) $this->withTextFilters(static fn () => $filter('<script>1</script>'));
        } else {
            $probe = $filter('<script>1</script>');
        }

        return stripos($probe, '<script') !== false ? null : $filter;
    }

    /**
     * @param  \Closure(string): string  $filter
     */
    protected static function filterTexts(mixed $value, \Closure $filter, string $key = '', int $depth = 0): mixed
    {
        if ($depth > 200) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_VALUE_SPELLING', 'content');
        }

        if (\is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = self::filterTexts($v, $filter, \is_string($k) ? $k : $key, $depth + 1);
            }

            return $value;
        }

        if (!\is_string($value) || $value === '') {
            return $value;
        }

        if (preg_match(self::SCRIPT_KEYS, $key) === 1) {
            throw new ApiException(403, 'script_not_allowed', Lang::t('COM_SITEMANAGER_ERR_PAGE_SCRIPT', $key));
        }

        // A link that runs script, however it is spelled
        if (preg_match('/^(javascript|vbscript|livescript)\s*:|^data:text\/html/i', (string) preg_replace('/[\s\x00-\x1f]+/', '', html_entity_decode($value, ENT_QUOTES | ENT_HTML5))) === 1) {
            throw new ApiException(403, 'script_not_allowed', Lang::t('COM_SITEMANAGER_ERR_PAGE_SCRIPT', $key));
        }

        return str_contains($value, '<') ? $filter($value) : $value;
    }

    /**
     * An item is read and changed only by a user who has its viewing access level (an item for Super Users only stays
     * out of reach), and it is given only a level the user has. Lists leave such items out; this is the same rule for
     * one item asked for by its id.
     */
    protected function requireAccessLevel(mixed $level, ?Context $ctx = null): void
    {
        if ($level === null || $level === '' || !is_numeric($level) || (int) $level < 1 || $ctx?->internal || !class_exists(\Joomla\CMS\Factory::class)) {
            return;
        }

        try {
            $user = \Joomla\CMS\Factory::getApplication()->getIdentity();
        } catch (\Throwable) {
            return;
        }

        if ($user && !$user->authorise('core.admin') && !\in_array((int) $level, array_map('intval', $user->getAuthorisedViewLevels()), true)) {
            throw ApiException::forbidden('outside_permission', 'COM_SITEMANAGER_ERR_PAGE_ACCESS');
        }
    }

    /** Fields by which Joomla picks a form file, a class or a table: plain names only */
    private const NAME_FIELDS = ['module', 'template', 'extension', 'context', 'type', 'component', 'option', 'view', 'layout', 'folder', 'element'];

    /** Fields that hold a whole number: an id, a switch or a position */
    private const INTEGER_FIELDS = ['id', 'client_id', 'catid', 'parent_id', 'access', 'user_id', 'created_by', 'modified_by', 'home', 'published', 'state',
        'featured', 'checked_out', 'ordering', 'level', 'template_style_id', 'component_id', 'browserNav', 'block', 'asset_id', 'workflow_id', 'stage_id'];

    /**
     * The names in the data from which Joomla builds the path of a form file ("module", the view of a menu link…)
     * are plain names: "../images/x" would make it load a form file the caller wrote. Whole numbers are whole.
     *
     * @param  array<string|int, mixed>  $data
     */
    public static function requireSafeNames(array $data): void
    {
        $check = static function (string $field, mixed $value): void {
            if ($value !== null && (!\is_scalar($value) || preg_match('/^[A-Za-z0-9_.:\-]*$/', (string) $value) !== 1 || str_contains((string) $value, '..'))) {
                throw ApiException::invalid('COM_SITEMANAGER_ERR_VALUE_SPELLING', $field);
            }
        };

        foreach (self::NAME_FIELDS as $field) {
            if (\array_key_exists($field, $data)) {
                $check($field, $data[$field]);
            }

            if (\is_array($data['request'] ?? null) && \array_key_exists($field, $data['request'])) {
                $check('request.' . $field, $data['request'][$field]);
            }
        }

        if (\is_string($data['link'] ?? null) && str_contains($data['link'], '?') && !preg_match('~^[a-z][a-z0-9+.-]*:~i', $data['link'])) {
            parse_str(html_entity_decode((string) substr($data['link'], strpos($data['link'], '?') + 1)), $query);

            foreach (['option', 'view', 'layout', 'task', 'controller', 'format', 'tmpl'] as $field) {
                if (\array_key_exists($field, $query)) {
                    $check('link.' . $field, $query[$field]);
                }
            }
        }

        // Addresses hold no line breaks or other control characters (they end up in a "Location" header)
        foreach (['link', 'new_url', 'old_url', 'referer', 'webpage', 'url'] as $field) {
            if (\is_string($data[$field] ?? null) && preg_match('/[\x00-\x1f\x7f]/', $data[$field]) === 1) {
                throw ApiException::invalid('COM_SITEMANAGER_ERR_VALUE_SPELLING', $field);
            }
        }

        // A link that runs script when it is followed
        $links = array_merge(array_intersect_key($data, array_flip(['link', 'new_url', 'webpage', 'url'])), \is_array($data['urls'] ?? null) ? array_values($data['urls']) : []);

        foreach ($links as $field => $value) {
            if (\is_string($value) && preg_match('/^(javascript|vbscript|data|livescript)\s*:/i', (string) preg_replace('/[\s\x00-\x1f]+/', '', html_entity_decode($value, ENT_QUOTES | ENT_HTML5))) === 1) {
                throw ApiException::invalid('COM_SITEMANAGER_ERR_VALUE_SPELLING', \is_string($field) ? $field : 'urls');
            }
        }

        // The ids of the records in other languages
        foreach (\is_array($data['associations'] ?? null) ? $data['associations'] : [] as $id) {
            if ($id !== null && $id !== '' && !\is_int($id) && !(\is_string($id) && ctype_digit($id))) {
                throw ApiException::invalid('COM_SITEMANAGER_ERR_VALUE_SPELLING', 'associations');
            }
        }

        foreach (self::INTEGER_FIELDS as $field) {
            $value = $data[$field] ?? null;

            // A template style that is the default for one language has that language's code as its "home"
            if ($field === 'home' && \is_string($value) && preg_match('/^[a-z]{2,3}-[A-Z]{2}\z/', $value) === 1) {
                continue;
            }

            if (
                $value !== null && $value !== '' && !\is_bool($value) && !\is_int($value) && !(\is_string($value) && preg_match('/^-?[0-9]+$/', $value) === 1)
                && !(\is_float($value) && floor($value) === $value) && !\is_array($value)
            ) {
                throw ApiException::invalid('COM_SITEMANAGER_ERR_VALUE_SPELLING', $field);
            }
        }
    }

    /** What Joomla's form filter does by itself; anything else in "filter" is a PHP function or method it would call */
    private const FORM_FILTERS = ['INT', 'INTEGER', 'UINT', 'FLOAT', 'DOUBLE', 'BOOL', 'BOOLEAN', 'WORD', 'ALNUM', 'CMD', 'BASE64', 'STRING', 'HTML', 'ARRAY',
        'PATH', 'TRIM', 'USERNAME', 'RAW', 'UNSET', 'INT_ARRAY', 'SAFEHTML', 'SERVER_UTC', 'USER_UTC', 'URL', 'TEL', 'RULES', 'UNITS', 'OPTIONS', 'COLOR',
        'INTVAL', 'FLOATVAL', 'STRVAL', 'JCOMPONENTHELPER::FILTERTEXT', 'JOOMLA\\CMS\\COMPONENT\\COMPONENTHELPER::FILTERTEXT'];

    /**
     * A form field can name any PHP function as its filter, and Joomla calls it with the value that was sent
     * (filter="system" would run a command). A value for such a field is not accepted.
     *
     * @param  array<string|int, mixed>  $changes
     */
    private static function refuseCallbackFilters(Form $form, array $changes): void
    {
        $sent = [];
        array_walk_recursive($changes, static function ($v, $k) use (&$sent): void {
            $sent[(string) $k] = true;
        });

        foreach (array_keys($changes) as $k) {
            $sent[(string) $k] = true;
        }

        foreach ($form->getXml()->xpath('//field[@filter]') ?: [] as $field) {
            $filter = ltrim(strtoupper(trim((string) $field['filter'], " \f\n\r\t\v\0")), '\\');

            if ($filter === '' || \in_array($filter, self::FORM_FILTERS, true) || !(str_contains($filter, '::') || \function_exists($filter))) {
                continue;
            }

            if (isset($sent[(string) $field['name']])) {
                throw ApiException::forbidden('field_filter', 'COM_SITEMANAGER_ERR_FIELD_FILTER', (string) $field['name']);
            }
        }
    }

    /**
     * The checks before this point saw the values as they were sent; Joomla saves them after its form filter, which
     * decodes "&#55;" and reads "0.2e1" as 0. A number, or a name written with codes or tags, that changes on the way
     * is refused: otherwise a value could be checked as one thing and saved as another.
     *
     * @param  array<string|int, mixed>  $sent
     * @param  array<string|int, mixed>  $valid
     */
    public static function requireSameValues(array $sent, array $valid, string $field = ''): void
    {
        foreach ($sent as $key => $raw) {
            $name = $field !== '' ? $field : (string) $key;

            if (!\array_key_exists($key, $valid) || \in_array($name, ['title', 'name', 'alias', 'note', 'params', 'attribs', 'metadata'], true)) {
                continue;
            }

            $got = $valid[$key];

            if (\is_array($raw) && \is_array($got)) {
                if (array_is_list($raw)) {
                    self::requireSameValues($raw, $got, $name);
                }

                continue;
            }

            if ((!\is_string($raw) && !\is_int($raw) && !\is_float($raw)) || !\is_scalar($got) || trim((string) $raw, " \f\n\r\t\v\0") === (string) $got || $raw === '') {
                continue;
            }

            // "&#55;" and "<b>7" are decoded and stripped by the filter; a number may be written in one way only
            if (preg_match('/[&<]/', (string) $raw) === 1 || is_numeric($got)) {
                throw ApiException::invalid('COM_SITEMANAGER_ERR_VALUE_SPELLING', $name);
            }
        }
    }

    /** Fields that hold a set of named settings */
    private const SETTINGS_FIELDS = ['params', 'attribs', 'metadata'];

    /**
     * Puts back stored settings that Joomla's form filter removed because the form does not know them.
     *
     * Other extensions keep their own settings in the same field (a template framework stores its menu layout and
     * page title options in a menu item's params). They are not in the form this request is checked against, so the
     * filter drops them and a save would delete them. A stored setting is put back, with the value the request sent
     * for it if it sent one. Settings that are neither stored nor in the form stay out.
     *
     * @param  array<string, mixed>       $valid    The data after the form filter
     * @param  array<string, mixed>|null  $before   The stored item
     * @param  array<string, mixed>       $changes  What the request sent
     *
     * @return array<string, mixed>
     */
    public static function keepStoredSettings(array $valid, ?array $before, array $changes): array
    {
        if ($before === null) {
            return $valid;
        }

        foreach (self::SETTINGS_FIELDS as $field) {
            $stored = $before[$field] ?? null;

            if (\is_string($stored) && $stored !== '') {
                $stored = json_decode($stored, true);
            }

            if (!\is_array($stored)) {
                continue;
            }

            $sent = isset($changes[$field]) && \is_array($changes[$field]) ? $changes[$field] : [];

            if (!\array_key_exists($field, $valid) || !\is_array($valid[$field])) {
                // The form has no such field at all (a template framework's style): Joomla would keep what is
                // stored. Only step in when the request changes a stored setting.
                if (!array_intersect_key($sent, $stored)) {
                    continue;
                }

                $valid[$field] = [];
            }

            foreach ($stored as $name => $value) {
                if (\array_key_exists($name, $valid[$field])) {
                    continue;
                }

                // Not a setting of Joomla's form: keep it, or change it when the request names it
                $valid[$field][$name] = \array_key_exists($name, $sent) ? $sent[$name] : $value;
            }
        }

        return $valid;
    }

    /**
     * A date sent by the client, read as UTC. Null for empty or unreadable values (Joomla's result is kept then).
     */
    public static function utcDate(mixed $value): ?string
    {
        if (!\is_string($value) || trim($value, " \f\n\r\t\v\0") === '' || str_starts_with($value, '0000-00-00')) {
            return null;
        }

        try {
            return (new \DateTimeImmutable(trim($value, " \f\n\r\t\v\0"), new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Second half of saveItem(): actually save (after backups were made).
     *
     * @param  array<string, mixed>  $valid
     */
    protected function commitSave(FormModel $model, array $valid): int
    {
        try {
            $saved = $model->save($valid);
        } catch (\Error $e) {
            // Joomla builds an administrator link into its "this alias is already used" message for menu items,
            // which the API application cannot do: say what is wrong instead of a server error
            if (str_contains($e->getMessage(), 'Router::build')) {
                throw new ApiException(422, 'save_failed', Lang::t('COM_SITEMANAGER_ERR_ALIAS_TAKEN'));
            }

            throw $e;
        }

        if (!$saved) {
            throw new ApiException(422, 'save_failed', $this->modelError($model));
        }

        $id = (int) $model->getState($model->getName() . '.id');

        if (!$id) {
            $key = $model->getTable()->getKeyName();
            $id  = (int) ($valid[$key] ?? 0);
        }

        return $id;
    }

    protected function modelError(object $model): string
    {
        $messages = [];

        if (method_exists($model, 'getErrors')) {
            foreach ((array) $model->getErrors() as $e) {
                $messages[] = $e instanceof \Throwable ? $e->getMessage() : (string) $e;

                if (\count($messages) >= 3) {
                    break;
                }
            }
        }

        if (!$messages && method_exists($model, 'getError')) {
            $err = $model->getError();
            $messages[] = $err instanceof \Throwable ? $err->getMessage() : (string) $err;
        }

        $messages = array_filter($messages);

        return $messages ? implode(' ', $messages) : Lang::t('COM_SITEMANAGER_ERR_SAVE_FAILED');
    }

    // ------------------------------------------------------------------ backups for records

    /**
     * Back up rows of a Joomla table before they change.
     *
     * @param  list<int>  $ids
     * @param  list<string>  $exclude  Columns never written to the backup (e.g. password)
     */
    protected function backupRecords(Context $ctx, string $table, string $key, array $ids, string $target, array $exclude = []): void
    {
        if ($ctx->dryRun || !$ids) {
            return;
        }

        $rows = $this->services->backups()->loadRows($table, $key, $ids);
        $this->services->backups()->backupRows($ctx, $table, $key, $rows, $target, [], $exclude);
    }

    /**
     * After a create: record how to undo it (normally the matching delete action).
     *
     * @param  array<string, mixed>  $params
     */
    protected function backupCreate(Context $ctx, string $target, string $undoAction, array $params): void
    {
        if (!$ctx->dryRun) {
            $this->services->backups()->backupAction($ctx, $target, $undoAction, $params);
        }
    }

    // ------------------------------------------------------------------ helpers

    protected function requireFeature(Context $ctx, string $feature, int $mode = Features::READ): void
    {
        $this->services->gateway()->requireFeature($ctx, $feature, $mode);
    }

    /**
     * Convert an object (and nested objects, Registry) to an array.
     *
     * @return array<string, mixed>
     */
    public static function toArray(mixed $item): array
    {
        if ($item instanceof \Joomla\Registry\Registry) {
            return $item->toArray();
        }

        if ($item instanceof Table) {
            $item = $item->getProperties();
        }

        $json = json_encode($item, JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
        $arr  = json_decode((string) $json, true);

        return \is_array($arr) ? $arr : [];
    }

    /**
     * Merge changes into stored data; nested arrays (params, attribs, metadata) are merged key by key.
     *
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $changes
     *
     * @return array<string, mixed>
     */
    public static function merge(array $base, array $changes): array
    {
        foreach ($changes as $k => $v) {
            if (\is_array($v) && isset($base[$k]) && \is_array($base[$k]) && !array_is_list($v) && !array_is_list($base[$k])) {
                $base[$k] = self::merge($base[$k], $v);
            } else {
                $base[$k] = $v;
            }
        }

        return $base;
    }

    /**
     * Keep only some keys.
     *
     * @param  array<string, mixed>  $row
     * @param  list<string>  $keys
     *
     * @return array<string, mixed>
     */
    protected static function only(array $row, array $keys): array
    {
        return array_intersect_key($row, array_flip($keys));
    }

    /**
     * The "data" object of create/update actions.
     *
     * @param  array<string, mixed>  $params
     *
     * @return array<string, mixed>
     */
    protected static function data(array $params): array
    {
        $data = $params['data'] ?? [];

        if (!\is_array($data)) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_PARAM_TYPE', 'data', 'object');
        }

        return $data;
    }

    /**
     * Describe what a save would change (for dry runs).
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>  $after
     *
     * @return array<string, mixed>
     */
    private static function withoutSecrets(mixed $value, bool &$found): mixed
    {
        if (!\is_array($value)) {
            return $value;
        }

        foreach ($value as $k => $v) {
            if (\is_string($k) && SecretMask::isSecretKey($k)) {
                $found = true;
                unset($value[$k]);
            } else {
                $value[$k] = self::withoutSecrets($v, $found);
            }
        }

        return $value;
    }

    /**
     * What an update changes. Settings that hold keys or passwords are left out (see inside); the result then carries
     * "secrets_not_listed".
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>       $after
     * @param  list<string>               $hide
     *
     * @return array<string, mixed>
     */
    protected static function changes(?array $before, array $after, array $hide = []): array
    {
        if ($before === null) {
            return ['action' => 'create', 'values' => array_diff_key($after, array_flip($hide))];
        }

        $diff    = [];
        $secrets = false;

        foreach ($after as $k => $v) {
            if (\in_array($k, $hide, true)) {
                continue;
            }

            // A setting that holds a key or a password takes no part in the list: whether a value that was sent is
            // the stored one would otherwise show ("no change" for a right guess, a change for a wrong one)
            if (\is_string($k) && SecretMask::isSecretKey($k)) {
                $secrets = true;

                continue;
            }

            $old = $before[$k] ?? null;

            if (\is_array($v) || \is_array($old)) {
                if (json_encode(self::withoutSecrets($v, $secrets)) !== json_encode(self::withoutSecrets($old, $secrets))) {
                    $diff[$k] = ['from' => $old, 'to' => $v];
                }
            } elseif ((string) $old !== (string) $v) {
                $diff[$k] = ['from' => $old, 'to' => $v];
            }
        }

        return ['action' => 'update', 'changes' => $diff] + ($secrets ? ['secrets_not_listed' => true] : []);
    }

    /** Standard "data" parameter. */
    protected static function dataParam(string $what): array
    {
        return ['data' => S::obj('Fields of the ' . $what . ' (same names as in the Joomla admin form). For updates, only the fields to change.')];
    }
}
