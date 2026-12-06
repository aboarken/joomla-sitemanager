<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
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
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Aboarken\Component\Sitemanager\Administrator\Service\Services;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\AdminModel;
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
    protected function listFromModel(ListModel $model, array $filters, array $params, ?\Closure $map = null): array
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
            $model->setState('list.ordering', (string) $params['ordering']);
        }

        if (!empty($params['direction'])) {
            $model->setState('list.direction', strtoupper((string) $params['direction']) === 'DESC' ? 'DESC' : 'ASC');
        }

        $model->setState('list.limit', $limit);
        $model->setState('list.start', $offset);

        $items = $model->getItems();

        if ($items === false) {
            throw new ApiException(500, 'model_error', $this->modelError($model));
        }

        $out = [];

        foreach ($items as $item) {
            $row   = self::toArray($item);
            $out[] = $map ? $map($row) : $row;
        }

        return ['items' => $out, 'total' => (int) $model->getTotal(), 'limit' => $limit, 'offset' => $offset];
    }

    /**
     * Load one item with an admin model.
     *
     * @return array<string, mixed>
     */
    protected function getItem(AdminModel $model, int $id): array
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
    protected function saveItem(AdminModel $model, ?int $id, array $changes, ?string $formPath = null, ?\Closure $prepare = null): array
    {
        $table = $model->getTable();
        $key   = $table->getKeyName();
        $before = null;

        if ($formPath) {
            Form::addFormPath($formPath);
        }

        if ($id) {
            $before = $this->getItem($model, $id);
            $data   = self::merge($before, $changes);
        } else {
            $data = $changes;
        }

        $data[$key] = $id ?: 0;

        if ($prepare) {
            $data = $prepare($data, $before);
        }

        // Some models read jform from the request (custom fields, workflows)
        Factory::getApplication()->getInput()->set('jform', $data);

        $form = $model->getForm($data, false);

        if (!$form) {
            throw new ApiException(500, 'form_error', $this->modelError($model));
        }

        $valid = $model->validate($form, $data);

        if ($valid === false) {
            throw new ApiException(422, 'validation_failed', $this->modelError($model));
        }

        // Stored dates are already UTC: do not let the form filter convert them a second time
        if ($before) {
            foreach ($before as $field => $value) {
                if (!\array_key_exists($field, $changes) && \array_key_exists($field, $valid)
                    && \in_array(strtoupper((string) $form->getFieldAttribute($field, 'filter', '')), ['SERVER_UTC', 'USER_UTC'], true)) {
                    $valid[$field] = $value;
                }
            }
        }

        return ['id' => (int) ($id ?: 0), 'before' => $before, 'data' => $valid];
    }

    /**
     * Second half of saveItem(): actually save (after backups were made).
     *
     * @param  array<string, mixed>  $valid
     */
    protected function commitSave(AdminModel $model, array $valid): int
    {
        if (!$model->save($valid)) {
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
    protected static function changes(?array $before, array $after, array $hide = []): array
    {
        if ($before === null) {
            return ['action' => 'create', 'values' => array_diff_key($after, array_flip($hide))];
        }

        $diff = [];

        foreach ($after as $k => $v) {
            if (\in_array($k, $hide, true)) {
                continue;
            }

            $old = $before[$k] ?? null;

            if (\is_array($v) || \is_array($old)) {
                if (json_encode($v) !== json_encode($old)) {
                    $diff[$k] = ['from' => $old, 'to' => $v];
                }
            } elseif ((string) $old !== (string) $v) {
                $diff[$k] = ['from' => $old, 'to' => $v];
            }
        }

        return ['action' => 'update', 'changes' => $diff];
    }

    /** Standard "data" parameter. */
    protected static function dataParam(string $what): array
    {
        return ['data' => S::obj('Fields of the ' . $what . ' (same names as in the Joomla admin form). For updates, only the fields to change.')];
    }
}
