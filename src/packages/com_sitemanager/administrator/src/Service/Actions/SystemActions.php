<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Actions;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Clock;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Permissions;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Aboarken\Component\Sitemanager\Administrator\Service\StateStore;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Version;

/**
 * Tools that are always there while the master switch is on: describe_site, the activity log (read only),
 * backups (read only) and Undo.
 */
final class SystemActions extends AbstractActions
{
    public function actions(): array
    {
        return [
            $this->action('describe_site', 'system', false, 'GET', 'site', 'Describe this site and what Site Manager allows: your permissions and what they are limited to, allowed file areas, templates, page builders and limits. Call this first.', [], [], [$this, 'describe']),
            $this->action('log_list', 'system', false, 'GET', 'log', 'Read the activity log (newest first). The log cannot be changed or deleted through the API.', [
                'feature' => S::str('Only this feature.'),
                'action'  => S::str('Only this action (tool name).'),
                'result'  => S::enum('Only this result.', ['ok', 'dry_run', 'refused', 'error', 'confirm']),
                'search'  => S::str('Text in target, error, user or IP.'),
                'mine'    => S::bool('Only my own requests (default true).'),
            ] + S::paging(), [], [$this, 'logList']),
            $this->action('backups_list', 'system', false, 'GET', 'backups', 'List the automatic backups made before changes (metadata only).', [
                'type' => S::enum('Only this backup type.', ['file', 'folder', 'rows', 'action', 'full']),
            ] + S::paging(), [], [$this, 'backupsList']),
            $this->action('log_restore', 'system', true, 'POST', 'log/:id/restore', 'Undo a logged change: restores every backup made by that request. Needs Write on the permission that made the change, and Modify when the Undo removes what that change created.', [
                'id' => S::int('ID of the activity log entry to undo.'),
            ], ['id'], [$this, 'restore'], [
                'pathVars' => ['id' => '(\d+)'],
                'confirm'  => function (array $p, Context $ctx): bool {
                    $entry = $this->services->log()->get((int) ($p['id'] ?? 0));

                    if (!$entry) {
                        return false;
                    }

                    foreach ($this->restoreFeatures($entry) as $feature) {
                        if (!Features::exists($feature) || \in_array(Features::risk($feature), [Features::RISK_HIGH, Features::RISK_CRITICAL], true)) {
                            return true;
                        }

                        // "Every change" of a permission covers undoing its changes too
                        if ($this->services->permissions()->approval($ctx->groups, $feature) === Features::APPROVAL_ALWAYS) {
                            return true;
                        }
                    }

                    return false;
                },
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function describe(array $p, Context $ctx): array
    {
        $state    = $this->services->state();
        $gateway  = $this->services->gateway();
        $catalog  = $this->services->catalog();
        $settings = $this->services->settings();
        $app      = Factory::getApplication();
        $features = [];
        $perms    = $this->services->permissions();

        foreach ($catalog->byFeature() as $feature => $defs) {
            if ($feature === 'system') {
                continue;
            }

            $mode  = $perms->mode($ctx->groups, $feature);
            $tools = [];

            foreach ($defs as $def) {
                if ($gateway->isListed($def, $ctx)) {
                    $tools[] = $def->name;
                }
            }

            $features[$feature] = [
                'label'     => Lang::t('COM_SITEMANAGER_FEATURE_' . strtoupper($feature)),
                'risk'      => Features::risk($feature),
                'position'  => Features::modeName($mode),
                'available_to_you' => $mode > Features::OFF,
                'tools'     => $tools,
            ];

            // The permission turns itself off at this time (UTC)
            $until = $mode > Features::OFF ? (int) ($perms->effective($ctx->groups)[$feature]['until'] ?? 0) : 0;

            if ($until > 0) {
                $features[$feature]['on_until'] = gmdate('Y-m-d H:i:s', $until);
            }

            if ($mode > Features::OFF && Permissions::isScoped($feature)) {
                // null: every folder, template, extension or table; otherwise only these
                $features[$feature]['limited_to'] = [
                    'read'  => $perms->items($ctx->groups, $feature, Features::READ),
                    'write' => $mode >= Features::WRITE ? $perms->items($ctx->groups, $feature, Features::WRITE) : [],
                    // Deleting and trashing (Modify)
                    'modify' => $mode >= Features::MODIFY ? $perms->items($ctx->groups, $feature, Features::MODIFY) : [],
                ];
            }
        }

        $templates = $this->services->areas()->siteTemplates();
        $builders  = [];

        foreach ($this->services->pageBuilders()->detected() as $adapter) {
            $builders[] = ['id' => $adapter->id(), 'name' => $adapter->name(), 'version' => $adapter->version()];
        }

        $until = $state->getInt(StateStore::MASTER_UNTIL);
        $areas = $gateway->allows($ctx, 'files', Features::READ) || $gateway->allows($ctx, 'templates', Features::READ)
            ? $this->services->files()->areasInfo($ctx, $gateway->allows($ctx, 'files', Features::READ) ? 'files' : 'templates')
            : null;

        return [
            'site' => [
                'name'     => (string) $app->get('sitename'),
                'url'      => Uri::root(),
                'joomla'   => (new Version())->getShortVersion(),
                'php'      => PHP_VERSION,
                'database' => $this->services->db()->getServerType() . ' ' . $this->services->db()->getVersion(),
                'offline'  => (bool) $app->get('offline'),
                'default_template' => $this->services->areas()->defaultTemplate(0),
                'admin_template'   => $this->services->areas()->defaultTemplate(1),
            ],
            'you' => ['user_id' => $ctx->userId, 'username' => $ctx->username],
            'access' => [
                'until'              => $until > 0 ? gmdate('c', $until) : 'until turned off',
                'rate_limit_per_minute' => $settings->rateLimit(),
                'confirmation_mode'  => $settings->confirmMode(),
                'dry_run'            => 'Every write accepts dry_run (REST: ?dry_run=1, MCP: "dry_run": true) and then changes nothing.',
                'two_step'           => 'Some actions answer with confirmation_required and a confirm_code. Repeat the same call with "confirm" set to that code (valid 5 minutes).',
            ],
            'features'      => $features,
            'templates'     => $templates,
            'page_builders' => $builders,
            'file_areas'    => $areas,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function logList(array $p, Context $ctx): array
    {
        $filters = array_intersect_key($p, array_flip(['feature', 'action', 'result', 'search']));

        if (($p['mine'] ?? true) || !$ctx->isSuperUser()) {
            $filters['user_id'] = $ctx->userId;
        }

        $limit  = max(1, min(500, (int) ($p['limit'] ?? 20)));
        $offset = max(0, (int) ($p['offset'] ?? 0));
        $res    = $this->services->log()->search($filters, $limit, $offset);
        $items  = array_map(static fn ($r) => [
            'id' => (int) $r->id, 'created' => gmdate('c', Clock::fromSql($r->created)), 'user' => $r->username, 'ip' => $r->ip,
            'transport' => $r->transport, 'feature' => $r->feature, 'action' => $r->action, 'target' => $r->target,
            'result' => $r->result, 'status' => (int) $r->status, 'error' => $r->error, 'has_backup' => (int) $r->backup_id > 0,
            'restored' => $r->restored ? gmdate('c', Clock::fromSql($r->restored)) : null,
        ], $res['items']);

        return ['items' => $items, 'total' => $res['total'], 'limit' => $limit, 'offset' => $offset];
    }

    /**
     * @return array<string, mixed>
     */
    public function backupsList(array $p, Context $ctx): array
    {
        $limit  = max(1, min(500, (int) ($p['limit'] ?? 20)));
        $offset = max(0, (int) ($p['offset'] ?? 0));
        // Like the activity log: other users' backups are for Super Users only
        $res    = $this->services->backups()->list($limit, $offset, (string) ($p['type'] ?? ''), $ctx->isSuperUser() ? null : $ctx->userId);
        $items  = array_map(fn ($b) => [
            'id' => (int) $b->id, 'created' => gmdate('c', Clock::fromSql($b->created)), 'feature' => $b->feature, 'action' => $b->action,
            'type' => $b->type, 'target' => $b->target, 'size' => (int) $b->size, 'log_id' => (int) $b->log_id,
            'restorable' => $this->services->backups()->isRestorable($b),
            'restored' => $b->restored ? gmdate('c', Clock::fromSql($b->restored)) : null,
        ], $res['items']);

        return ['items' => $items, 'total' => $res['total'], 'limit' => $limit, 'offset' => $offset];
    }

    /**
     * The features behind a log entry's backups (an undo of an undo keeps the original feature).
     *
     * @return list<string>
     */
    private function restoreFeatures(object $entry): array
    {
        $features = (string) $entry->feature === 'system' ? [] : [(string) $entry->feature];

        foreach ($this->services->backups()->forLog((int) $entry->id) as $b) {
            $features[] = (string) $b->feature;
        }

        return array_values(array_unique($features));
    }

    /**
     * @return array<string, mixed>
     */
    public function restore(array $p, Context $ctx): array
    {
        $log   = $this->services->log();
        $entry = $log->get((int) $p['id']);

        if (!$entry) {
            throw ApiException::notFound('COM_SITEMANAGER_ERR_LOG_NOT_FOUND');
        }

        // Through the API a user undoes their own changes; anyone else's are undone on the Logs screen or by a
        // Super User (the log and backup lists show others' entries to Super Users only)
        if (!$ctx->internal && !$ctx->isSuperUser() && (int) $entry->user_id !== $ctx->userId) {
            throw ApiException::notFound('COM_SITEMANAGER_ERR_LOG_NOT_FOUND');
        }

        $feature = (string) $entry->feature;

        if ($feature === '' || $feature === 'system' && $entry->action !== 'log_restore') {
            throw new ApiException(409, 'not_restorable', Lang::t('COM_SITEMANAGER_ERR_NOT_RESTORABLE'));
        }

        // Every permission whose change is undone must be on Write (or Modify) for this user, today
        foreach ($this->restoreFeatures($entry) as $f) {
            if (!Features::exists($f)) {
                throw new ApiException(409, 'not_restorable', Lang::t('COM_SITEMANAGER_ERR_NOT_RESTORABLE'));
            }

            $this->requireFeature($ctx, $f, Features::WRITE);
        }

        if ($entry->restored) {
            throw new ApiException(409, 'not_restorable', Lang::t('COM_SITEMANAGER_ERR_ALREADY_RESTORED'));
        }

        $backups = array_filter($this->services->backups()->forLog((int) $entry->id), fn ($b) => $this->services->backups()->isRestorable($b));

        if (!$backups) {
            throw new ApiException(409, 'not_restorable', Lang::t('COM_SITEMANAGER_ERR_NOT_RESTORABLE'));
        }

        // An Undo that takes something away (a file or folder the change made, rows it added) is a delete, whatever
        // is there by now: it needs Modify. An administrator's Undo on the Logs screen is not held to it.
        if (!$ctx->internal) {
            foreach ($backups as $b) {
                $meta    = (array) ($b->meta ?? []);
                $removes = \in_array($b->type, ['file', 'folder'], true) ? empty($meta['existed']) : ($b->type === 'rows' && !empty($meta['created']));

                if ($removes && Features::exists((string) $b->feature)) {
                    $this->requireFeature($ctx, (string) $b->feature, Features::MODIFY);
                }
            }
        }

        // Rows put back by an Undo are not checked one by one against "Limited to": only a user whose permission is
        // not limited may undo such a change. File and action backups are checked by the file guard and the action.
        foreach ($backups as $b) {
            // Rows that the change created are deleted by the Undo: that needs Modify on all of them
            $mode = !$ctx->internal && !empty(((array) ($b->meta ?? []))['created']) ? Features::MODIFY : Features::WRITE;

            if ($b->type === 'rows' && $this->services->permissions()->items($ctx->groups, (string) $b->feature, $mode) !== null) {
                $this->services->gateway()->requireItem($ctx, (string) $b->feature, $mode, '*', Lang::t('COM_SITEMANAGER_UNDO_NEEDS_ALL'));
            }
        }

        // Restores run with the original feature for logging and permission checks
        $results = [];

        foreach ($backups as $b) {
            $results[] = ['backup_id' => (int) $b->id, 'type' => $b->type, 'target' => $b->target] + $this->services->backups()->restore((int) $b->id, $ctx);
        }

        if (!$ctx->dryRun) {
            $log->markRestored((int) $entry->id);
        }

        return ['log_id' => (int) $entry->id, 'action' => $entry->action, 'restored' => $results];
    }
}
