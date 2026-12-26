<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Actions;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiUser;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Component\Scheduler\Administrator\Scheduler\Scheduler;

/**
 * Feature 13 - Scheduled tasks: list, enable, disable and run Joomla's scheduled tasks (com_scheduler).
 */
final class TasksActions extends AbstractActions
{
    private const FIELDS = ['id', 'title', 'type', 'safeTypeTitle', 'state', 'last_execution', 'next_execution', 'last_exit_code',
        'times_executed', 'times_failed', 'locked', 'priority', 'note', 'cli_exclusive', 'execution_rules', 'cron_rules', 'params'];

    public function actions(): array
    {
        $id = ['pathVars' => ['id' => '(\d+)']];

        return [
            $this->action('tasks_list', 'tasks', false, 'GET', 'tasks', 'List Joomla\'s scheduled tasks with their type, state, last and next run and last result.', [
                'state'  => S::enum('1 enabled, 0 disabled, -2 trashed, * all (default: enabled and disabled).', ['1', '0', '-2', '*']),
                'type'   => S::str('Only this task type (routine id).'),
                'search' => S::str('Text in the title.'),
            ] + S::paging(), [], [$this, 'list']),
            $this->action('tasks_get', 'tasks', false, 'GET', 'tasks/:id', 'Read one scheduled task with its settings.', ['id' => S::int('Task ID.')], [], [$this, 'get'], $id),
            $this->action('tasks_enable', 'tasks', true, 'POST', 'tasks/:id/enable', 'Enable a scheduled task.', ['id' => S::int('Task ID.')], [], fn ($p, $c) => $this->publish($p, $c, 1), $id + ['idempotent' => true]),
            $this->action('tasks_disable', 'tasks', true, 'POST', 'tasks/:id/disable', 'Disable a scheduled task.', ['id' => S::int('Task ID.')], [], fn ($p, $c) => $this->publish($p, $c, 0), $id + ['idempotent' => true]),
            $this->action('tasks_run', 'tasks', true, 'POST', 'tasks/:id/run', 'Run a scheduled task now (what it does depends on the task; a run cannot be undone).', [
                'id'             => S::int('Task ID.'),
                'allow_disabled' => S::bool('Also run the task when it is disabled (default false).'),
            ], [], [$this, 'run'], $id + ['destructive' => false]),
        ];
    }

    private function taskModel(): AdminModel
    {
        /** @var AdminModel $m */
        $m = $this->model('com_scheduler', 'Task');

        return $m;
    }

    /**
     * @param  array<string, mixed>  $r
     *
     * @return array<string, mixed>
     */
    private static function clean(array $r): array
    {
        $out = self::only($r, self::FIELDS);

        // Task settings can hold keys and passwords (e.g. the authorisation of a "requests" task)
        if (\is_array($out['params'] ?? null)) {
            array_walk_recursive($out['params'], static function (&$value, $key): void {
                if (\is_string($value) && $value !== '' && preg_match('/(auth|key|token|secret|pass|credential)/i', (string) $key)) {
                    $value = '***';
                } elseif (\is_string($value) && str_contains($value, '://')) {
                    // An address can carry a user name and password, or a key among its parameters
                    $value = (string) preg_replace('~([a-z][a-z0-9+.-]*://)[^\s/@]+@~i', '$1***@', $value);
                    $value = (string) preg_replace('/([?&;][^=&#;]*(key|token|secret|pass|pwd|sig|auth|credential)[^=&#;]*=)[^&#;]*/i', '$1***', $value);
                }
            });
        }

        if (isset($out['safeTypeTitle'])) {
            $out['type_title'] = $out['safeTypeTitle'];
            unset($out['safeTypeTitle']);
        }

        foreach (['id', 'state', 'last_exit_code', 'times_executed', 'times_failed', 'priority'] as $k) {
            if (isset($out[$k])) {
                $out[$k] = (int) $out[$k];
            }
        }

        foreach (['execution_rules', 'cron_rules', 'params'] as $k) {
            if (isset($out[$k]) && \is_string($out[$k])) {
                $out[$k] = json_decode($out[$k], true) ?? $out[$k];
            }
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    public function list(array $p, Context $ctx): array
    {
        /** @var ListModel $model */
        $model = $this->model('com_scheduler', 'Tasks');
        $model->getState();
        $model->setState('filter.state', (string) ($p['state'] ?? ''));
        $model->setState('filter.orphaned', 0);

        $gateway = $this->services->gateway();
        $keep    = $this->services->permissions()->items($ctx->groups, 'tasks', Features::READ) === null
            ? null
            : static fn (array $r) => $gateway->allowsItem($ctx, 'tasks', Features::READ, (string) (int) ($r['id'] ?? 0));

        return $this->listFromModel($model, ['type' => $p['type'] ?? null, 'search' => $p['search'] ?? null], $p, static fn ($r) => self::clean($r), $keep);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(array $p, Context $ctx): array
    {
        // Before the task is loaded, and without its title: a refusal must not name a task outside the limit
        $this->services->gateway()->requireItem($ctx, 'tasks', Features::READ, (string) (int) $p['id'], '#' . (int) $p['id']);
        $task = $this->getItem($this->taskModel(), (int) $p['id']);

        return self::clean($task);
    }

    /**
     * @return array<string, mixed>
     */
    public function publish(array $p, Context $ctx, int $value): array
    {
        $id   = (int) $p['id'];
        $task = $this->get($p, $ctx);
        $this->services->gateway()->requireItem($ctx, 'tasks', Features::WRITE, (string) $id, (string) $task['title']);
        $out  = ['id' => $id, 'title' => $task['title'], 'state_before' => $task['state'], 'state' => $value];

        if ($ctx->dryRun || (int) $task['state'] === $value) {
            return $out + ['changed' => (int) $task['state'] !== $value];
        }

        $this->backupRecords($ctx, '#__scheduler_tasks', 'id', [$id], 'task=' . $id);
        $model = $this->taskModel();
        $pks   = [$id];

        if (!$model->publish($pks, $value)) {
            throw new ApiException(422, 'save_failed', $this->modelError($model));
        }

        return $out + ['changed' => true];
    }

    /**
     * @return array<string, mixed>
     */
    public function run(array $p, Context $ctx): array
    {
        $id   = (int) $p['id'];
        $task = $this->get($p, $ctx);
        $this->services->gateway()->requireItem($ctx, 'tasks', Features::WRITE, (string) $id, (string) $task['title']);
        $this->requireAcl('core.testrun', 'com_scheduler');
        $allowDisabled = (bool) ($p['allow_disabled'] ?? false);

        if ((int) $task['state'] !== 1 && !$allowDisabled) {
            throw new ApiException(409, 'task_disabled', Lang::t('COM_SITEMANAGER_ERR_TASK_DISABLED'));
        }

        if ($ctx->dryRun) {
            return ['id' => $id, 'title' => $task['title'], 'type' => $task['type'], 'would_run' => true];
        }

        @set_time_limit(300);
        $this->model('com_scheduler', 'Tasks');

        try {
            // The task's routine is code Site Manager does not control: it runs with Joomla's own rights only
            $result = ApiUser::withoutExtraRights(static fn () => (new Scheduler())->runTask(['id' => $id, 'allowDisabled' => $allowDisabled, 'allowConcurrent' => false]));
        } catch (\Throwable $e) {
            throw new ApiException(422, 'task_failed', Lang::t('COM_SITEMANAGER_ERR_TASK_FAILED'), [], $e);
        }

        if ($result === null) {
            throw new ApiException(409, 'task_not_run', Lang::t('COM_SITEMANAGER_ERR_TASK_NOT_RUN'));
        }

        $snap = $result->getContent();

        return [
            'id'          => $id,
            'title'       => $task['title'],
            'status'      => (int) ($snap['status'] ?? -1),
            'success'     => $result->isSuccess(),
            'duration_s'  => round((float) ($snap['netDuration'] ?? 0), 3),
            'output'      => isset($snap['output']) && \is_string($snap['output']) ? mb_substr($snap['output'], 0, 5000) : null,
            'error'       => isset($snap['exception']) && $snap['exception'] instanceof \Throwable ? $snap['exception']->getMessage() : null,
        ];
    }
}
