<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\IpMatcher;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\PathGuard;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SecretMask;

/**
 * The gateway: every REST request and every MCP tool call goes through run(), so every check runs in one place.
 *
 * Order of checks: emergency stop, master switch and time limit, HTTPS, IP allowlist, user groups, rate limit,
 * the action, the permission of the user's groups (Off / Read / Write / Modify, and the items it is limited to),
 * parameters, two-step confirmation.
 * Every request is logged, refused ones too.
 */
class Gateway
{
    public const REFUSAL_ALERT = 10;

    /** The result of a log entry whose change has started and not ended (yet) */
    public const STARTED = 'started';

    public function __construct(private readonly Services $services)
    {
    }

    // ------------------------------------------------------------------ permission helpers

    /**
     * The user's groups give this permission at the given level (for at least one item).
     */
    public function allows(Context $ctx, string $feature, int $mode): bool
    {
        if ($feature === 'system') {
            return true;
        }

        return $this->services->permissions()->mode($ctx->groups, $feature) >= self::need($ctx, $mode);
    }

    /**
     * While an action that deletes runs, every Write check it makes (its own permission, a limited item, PHP files,
     * a category…) asks for Modify: deleting needs Modify on everything it touches.
     */
    public static function need(Context $ctx, int $mode): int
    {
        return $mode === Features::WRITE && $ctx->level === Features::MODIFY ? Features::MODIFY : $mode;
    }

    /**
     * The user's groups give this permission at the given level for this item (folder, template, extension, table).
     */
    public function allowsItem(Context $ctx, string $feature, int $mode, string $item): bool
    {
        return $this->services->permissions()->modeFor($ctx->groups, $feature, $item) >= self::need($ctx, $mode);
    }

    /**
     * Throws when the user's groups do not give the access.
     */
    public function requireFeature(Context $ctx, string $feature, int $mode): void
    {
        if ($this->allows($ctx, $feature, $mode)) {
            return;
        }

        $this->refusePermission($ctx, $feature, self::need($ctx, $mode));
    }

    /**
     * Throws when the user's groups do not give the access to this item.
     *
     * @param  string  $label  How the item is shown in the message (for example the template name)
     */
    public function requireItem(Context $ctx, string $feature, int $mode, string $item, string $label = ''): void
    {
        if ($this->allowsItem($ctx, $feature, $mode, $item)) {
            return;
        }

        $this->requireFeature($ctx, $feature, $mode);
        $mode = self::need($ctx, $mode);

        // The permission is on, but this item only allows changing, not deleting
        if ($mode === Features::MODIFY && $this->services->permissions()->modeFor($ctx->groups, $feature, $item) === Features::WRITE) {
            throw new ApiException(403, 'item_no_delete', Lang::t('COM_SITEMANAGER_ERR_ITEM_NO_DELETE', $label !== '' ? $label : $item), ['permission' => $feature, 'item' => $item]);
        }

        // The permission is on, but not for this item (or only Read only for it)
        if ($mode >= Features::WRITE && $this->allowsItem($ctx, $feature, Features::READ, $item)) {
            throw new ApiException(403, 'item_read_only', Lang::t('COM_SITEMANAGER_ERR_ITEM_READ_ONLY', $label !== '' ? $label : $item), ['permission' => $feature, 'item' => $item]);
        }

        throw new ApiException(403, 'outside_permission', Lang::t('COM_SITEMANAGER_ERR_ITEM_NOT_ALLOWED', $label !== '' ? $label : $item, Lang::t('COM_SITEMANAGER_FEATURE_' . strtoupper($feature))), ['permission' => $feature, 'item' => $item]);
    }

    private function refusePermission(Context $ctx, string $feature, int $needed = Features::WRITE): never
    {
        $perms = $this->services->permissions();
        $has   = Features::exists($feature) ? $perms->mode($ctx->groups, $feature) : Features::OFF;

        // The permission is on, but this action is not among the actions the user's groups allow
        if ($feature === $ctx->feature && $has < $needed && (int) $perms->anyAction(fn () => $perms->mode($ctx->groups, $feature)) >= $needed) {
            throw new ApiException(403, 'action_not_allowed', Lang::t('COM_SITEMANAGER_ERR_ACTION_NOT_ALLOWED'), ['permission' => $feature, 'feature' => $feature]);
        }

        // Write is on, but deleting (or trashing) needs Modify
        if ($needed === Features::MODIFY && $has === Features::WRITE) {
            throw new ApiException(403, 'feature_no_delete', Lang::t('COM_SITEMANAGER_ERR_FEATURE_NO_DELETE'), ['permission' => $feature, 'feature' => $feature]);
        }

        if ($has === Features::READ) {
            throw new ApiException(403, 'feature_read_only', Lang::t('COM_SITEMANAGER_ERR_FEATURE_READ_ONLY'), ['permission' => $feature, 'feature' => $feature]);
        }

        throw new ApiException(403, 'feature_off', Lang::t('COM_SITEMANAGER_ERR_FEATURE_OFF'), ['permission' => $feature, 'feature' => $feature]);
    }

    /**
     * The action is listed for this user (MCP tools/list, describe_site).
     */
    public function isListed(ActionDefinition $def, Context $ctx): bool
    {
        // Listing is not part of a running action: a delete that ran before in the same batch must not raise the checks
        $running    = $ctx->level;
        $ctx->level = Features::READ;
        $before     = $this->services->permissions()->enter($ctx->ownGroups, $def->feature, $def->name);

        try {
            return $this->listed($def, $ctx);
        } finally {
            $ctx->level = $running;
            $this->services->permissions()->leave($before);
        }
    }

    private function listed(ActionDefinition $def, Context $ctx): bool
    {
        $level = $def->baseLevel();

        if (!$this->allows($ctx, $def->feature, $level)) {
            return false;
        }

        if (Permissions::kind($def->feature) === 'actions' && !$this->allowsItem($ctx, $def->feature, $level, $def->name)) {
            return false;
        }

        if ($def->item !== null && !$this->allowsItem($ctx, $def->feature, $level, $def->item)) {
            return false;
        }

        if ($def->available !== null) {
            try {
                return (bool) ($def->available)($ctx);
            } catch (\Throwable) {
                return false;
            }
        }

        return true;
    }

    // ------------------------------------------------------------------ request checks

    /**
     * Checks that apply to every request, whatever the action. Runs once per HTTP request.
     */
    public function preflight(Context $ctx): void
    {
        $state    = $this->services->state();
        $settings = $this->services->settings();

        if ($state->stopFileExists() && $state->getInt(StateStore::STOPPED) === 0) {
            // The stop file appeared: record the stop (and alert) once
            $state->emergencyStop();
            $this->services->alerts()->send('COM_SITEMANAGER_ALERT_STOP_SUBJECT', 'COM_SITEMANAGER_ALERT_STOP_FILE_BODY');
        }

        if ($state->isStopped()) {
            throw new ApiException(403, 'emergency_stop', Lang::t('COM_SITEMANAGER_ERR_STOPPED'));
        }

        if ($state->isExpired()) {
            $state->turnOff();
        }

        if (!$state->isMasterOn()) {
            throw new ApiException(403, 'api_off', Lang::t('COM_SITEMANAGER_ERR_API_OFF'));
        }

        if (!$ctx->https && !($settings->allowHttpLocalhost() && !$ctx->forwarded && \in_array($ctx->ip, ['127.0.0.1', '::1'], true))) {
            throw new ApiException(403, 'https_required', Lang::t('COM_SITEMANAGER_ERR_HTTPS'));
        }

        if (!IpMatcher::allowed($ctx->ip, $settings->ipAllowlist())) {
            throw new ApiException(403, 'ip_not_allowed', Lang::t('COM_SITEMANAGER_ERR_IP'));
        }

        if (!$ctx->byToken) {
            throw new ApiException(401, 'unauthorized', Lang::t('COM_SITEMANAGER_ERR_TOKEN_ONLY'));
        }

        if (!$ctx->pluginOn) {
            throw new ApiException(503, 'plugin_off', Lang::t('COM_SITEMANAGER_ERR_PLUGIN_OFF'));
        }

        if (!$ctx->apiAllowed) {
            throw new ApiException(403, 'api_not_allowed', Lang::t('COM_SITEMANAGER_ERR_API_NOT_ALLOWED'));
        }

        // A user may use the API only when one of their user groups has at least one permission on
        if (!$this->services->permissions()->asMemberOf($ctx->ownGroups, fn () => $this->services->permissions()->hasAny($ctx->groups))) {
            // The permissions are there, but the user's groups are switched off
            if ($this->services->permissions()->hasAnyStored($ctx->groups)) {
                throw new ApiException(403, 'group_off', Lang::t('COM_SITEMANAGER_ERR_GROUP_OFF'));
            }

            throw new ApiException(403, 'group_not_allowed', Lang::t('COM_SITEMANAGER_ERR_GROUP'));
        }

        $this->countRequest($ctx);
    }

    /**
     * Between the calls of one batch: a stop, or the master switch turned off, ends the rest of the batch too.
     */
    public function requireRunning(): void
    {
        $state = $this->services->state();
        $state->refresh();

        if ($state->stopFileExists() || $state->isStopped()) {
            throw new ApiException(403, 'emergency_stop', Lang::t('COM_SITEMANAGER_ERR_STOPPED'));
        }

        if ($state->isExpired() || !$state->isMasterOn()) {
            throw new ApiException(403, 'api_off', Lang::t('COM_SITEMANAGER_ERR_API_OFF'));
        }
    }

    private function refusalFitsInLog(Context $ctx): bool
    {
        try {
            $this->services->rateLimiter()->hit('refused:' . $ctx->userId . ':' . $ctx->ip, max(10, $this->services->settings()->rateLimit()));
        } catch (ApiException) {
            return false;
        } catch (\Throwable) {
            // The log matters more than its limit
        }

        return true;
    }

    /**
     * Rate limit. Counted per user: Joomla accepts several spellings of one token, so the token text is no safe key.
     */
    public function countRequest(Context $ctx): void
    {
        $this->services->rateLimiter()->hit('user:' . $ctx->userId, $this->services->settings()->rateLimit());
    }

    /**
     * Run one action. Never throws: errors become a Response.
     *
     * @param  array<string, mixed>  $params
     */
    public function run(string $actionName, array $params, Context $ctx, bool $preflightDone = false): Response
    {
        // The permissions answer for this request: the user's own groups, and the action that runs
        $known  = $this->services->catalog()->get($actionName);
        $before = $this->services->permissions()->enter($ctx->ownGroups, $known?->feature ?? '', $known?->name ?? '');

        try {
            return $this->runAction($actionName, $params, $ctx, $preflightDone);
        } finally {
            $this->services->permissions()->leave($before);
        }
    }

    private function runAction(string $actionName, array $params, Context $ctx, bool $preflightDone): Response
    {
        $start     = microtime(true);
        $def       = null;
        $confirmId = 0;

        // One context can serve several calls (MCP batch, nested undo actions): nothing may leak from one to the next
        $ctx->backupIds = [];
        $ctx->target    = '';
        $ctx->action    = '';
        $ctx->feature   = '';
        $ctx->level     = Features::READ;
        $ctx->dryRun    = false;
        $ctx->confirm   = null;
        $ctx->sources   = [];
        $ctx->approved  = null;

        try {
            if (!$preflightDone) {
                $this->preflight($ctx);
            }

            $def = $this->services->catalog()->get($actionName);

            if ($def === null) {
                throw new ApiException(404, 'unknown_action', Lang::t('COM_SITEMANAGER_ERR_UNKNOWN_ACTION', $actionName));
            }

            $ctx->action  = $def->name;
            $ctx->feature = $def->feature;

            // The lowest position first (so a refusal comes before any check of the parameters), then the one this call needs
            $this->checkFeature($def, $ctx, $def->baseLevel());
            $params     = $this->validate($def, $params);
            $ctx->level = $def->level($params);

            if ($ctx->level > $def->baseLevel()) {
                $this->checkFeature($def, $ctx, $ctx->level);
            }

            $ctx->target = $this->target($def, $params);

            if ($def->write) {
                $ctx->dryRun  = (bool) ($params['dry_run'] ?? false);
                $ctx->confirm = isset($params['confirm']) && $params['confirm'] !== '' ? (string) $params['confirm'] : null;

                if (!$ctx->dryRun && !$ctx->internal && $def->needsConfirmation($params, $ctx, $this->services->permissions()->approval($ctx->groups, $def->feature))) {
                    if ($ctx->confirm === null) {
                        $summary = $this->summary($def, $params, $ctx);

                        throw $this->services->confirmations()->create($ctx, $def->name, $params, $summary);
                    }

                    $confirmId = $this->services->confirmations()->consume($ctx, $def->name, $params, $ctx->confirm);
                }
            }

            // A change is written in the log before it starts, and the entry is completed when it ends: a request
            // that dies half way (time limit, memory) leaves "started" behind, with its backups tied to it. No entry,
            // no change.
            $ctx->logId = 0;

            if ($def->write && !$ctx->dryRun) {
                // A change can bring a new key or password: the kept list of secret values is read afresh
                $this->services->forgetSecrets();
                $ctx->logId = $this->log($ctx, $def, self::STARTED, 0, '', $start);

                if ($ctx->logId < 1) {
                    throw new ApiException(500, 'log_failed', Lang::t('COM_SITEMANAGER_ERR_LOG_FAILED'));
                }
            }

            $data = ($def->handler)($params, $ctx);

            // Global Configuration has its own "set / not set" display
            if ($def->feature !== 'config') {
                $data = SecretMask::mask($data);
            }

            // The last line: a secret this site holds never leaves in a response, whatever tool produced it
            if (!$data instanceof BinaryResult) {
                $data = $this->services->secretValues()->redact($data);
            }

            $logId = $this->log($ctx, $def, $ctx->dryRun ? 'dry_run' : 'ok', 200, '', $start);
            $this->services->backups()->linkToLog($ctx->backupIds, $logId);
            $this->services->confirmations()->linkToLog($confirmId, $logId);
            $this->services->state()->resetRefusals();

            if ($data instanceof BinaryResult) {
                return new Response(200, $data, ['X-SiteManager-Log' => (string) $logId]);
            }

            $body = ['ok' => true, 'action' => $def->name, 'data' => $data];

            if ($def->write) {
                $body['dry_run'] = $ctx->dryRun;

                if ($ctx->backupIds) {
                    $body['backup_ids'] = $ctx->backupIds;
                    $body['undo']       = Lang::t('COM_SITEMANAGER_UNDO_HINT', $logId);
                }
            }

            $body['log_id'] = $logId;

            return new Response(200, $body);
        } catch (ApiException $e) {
            return $this->fail($e, $ctx, $def, $actionName, $start, $confirmId);
        } catch (\Throwable $e) {
            $msg = PathGuard::maskPaths($e->getMessage(), JPATH_ROOT, \dirname(JPATH_ROOT));
            $err = new ApiException(500, 'server_error', Lang::t('COM_SITEMANAGER_ERR_SERVER', mb_substr($msg, 0, 300)));

            return $this->fail($err, $ctx, $def, $actionName, $start, $confirmId);
        }
    }

    private function fail(ApiException $e, Context $ctx, ?ActionDefinition $def, string $actionName, float $start, int $confirmId = 0): Response
    {
        $result = match (true) {
            \in_array($e->errorCode, ['confirmation_required', 'approval_required'], true)                      => 'confirm',
            \in_array($e->status, [401, 403, 423, 429], true)                                                    => 'refused',
            default                                                                                               => 'error',
        };

        $message = PathGuard::maskPaths($e->getMessage(), JPATH_ROOT, \dirname(JPATH_ROOT));

        // An error message can quote what failed (a query, a line of a file): the site's secrets are taken out here too
        try {
            $message = $this->services->secretValues()->redactText($message);
        } catch (\Throwable) {
            // The message goes out as it is rather than hiding the real error behind this one
        }
        // Refused requests are logged up to the rate limit a minute: a token cannot be used to fill the log, not even
        // while the API is off (those requests are refused before they are counted)
        $logId = $result === 'refused' && $ctx->logId < 1 && !$this->refusalFitsInLog($ctx) ? 0 : $this->log($ctx, $def, $result, $e->status, $message, $start, $actionName);

        // Backups made before a failure stay available for Undo
        $this->services->backups()->linkToLog($ctx->backupIds, $logId);

        // An approved request that was used but then failed: the Approvals screen shows it as failed
        $this->services->confirmations()->linkToLog($confirmId, $logId);

        if ($result === 'refused') {
            $streak = $this->services->state()->incrementRefusals();

            if ($streak === self::REFUSAL_ALERT) {
                $this->services->alerts()->send('COM_SITEMANAGER_ALERT_REFUSED_SUBJECT', 'COM_SITEMANAGER_ALERT_REFUSED_BODY', self::REFUSAL_ALERT, $ctx->username, $ctx->ip);
            }
        }

        $error = ['status' => $e->status, 'code' => $e->errorCode, 'message' => $message];

        if ($e->details) {
            try {
                $error['details'] = $this->services->secretValues()->redact($e->details);
            } catch (\Throwable) {
                $error['details'] = [];
            }
        }

        $body = ['ok' => false, 'action' => $def?->name ?? $actionName, 'error' => $error, 'log_id' => $logId];

        // Two-step confirmation: the details are the main answer
        if ($result === 'confirm') {
            $body = ['ok' => false, 'action' => $def?->name ?? $actionName] + $e->details + ['message' => $message, 'error' => $error, 'log_id' => $logId];
        }

        $headers = [];

        if ($e->status === 429 && isset($e->details['retry_after'])) {
            $headers['Retry-After'] = (string) $e->details['retry_after'];
        }

        return new Response($e->status, $body, $headers);
    }

    private function checkFeature(ActionDefinition $def, Context $ctx, int $level): void
    {
        if ($def->feature === 'system') {
            return;
        }

        if (!$this->allows($ctx, $def->feature, $level)) {
            $this->refusePermission($ctx, $def->feature, $level);
        }

        // Permissions limited to chosen tools
        if (Permissions::kind($def->feature) === 'actions') {
            $this->requireItem($ctx, $def->feature, $level, $def->name);
        }

        // Actions that belong to one fixed item of the list (e.g. Tags, Access levels)
        if ($def->item !== null) {
            $this->requireItem($ctx, $def->feature, $level, $def->item);
        }

        if ($def->available !== null && !($def->available)($ctx)) {
            throw new ApiException(404, 'unavailable', Lang::t('COM_SITEMANAGER_ERR_UNAVAILABLE'));
        }
    }

    /**
     * Check the parameters against the action's schema (types, required, enums). Unknown parameters are refused.
     *
     * @param  array<string, mixed>  $params
     *
     * @return array<string, mixed>
     */
    public function validate(ActionDefinition $def, array $params): array
    {
        self::requireClean($params);
        $schema = $def->inputSchema();
        $props  = (array) $schema['properties'];
        $out    = [];

        foreach ($params as $key => $value) {
            $key = (string) $key;

            if (!isset($props[$key])) {
                // Joomla adds some route variables; they are not client parameters
                if (\in_array($key, ['option', 'controller', 'task', 'format', 'sm_action', 'public', 'component', 'Itemid', 'lang'], true)) {
                    continue;
                }

                throw new ApiException(400, 'unknown_parameter', Lang::t('COM_SITEMANAGER_ERR_UNKNOWN_PARAM', $key));
            }

            $out[$key] = $this->coerce($key, $value, (array) $props[$key]);
        }

        // Again: an object can come as JSON text
        self::requireClean($out);

        foreach ($schema['required'] ?? [] as $req) {
            if (!\array_key_exists($req, $out) || $out[$req] === null || $out[$req] === '') {
                throw new ApiException(400, 'missing_parameter', Lang::t('COM_SITEMANAGER_ERR_PARAM_REQUIRED', $req));
            }
        }

        return $out;
    }

    /**
     * Text must be valid UTF-8 and numbers finite, in names and values at any depth. Such a value cannot be written as
     * JSON, so the fingerprint that ties an approval to its request could not tell one request from another.
     */
    private static function requireClean(mixed $value, string $name = 'data', int $depth = 0): void
    {
        $bad = (\is_string($value) && !mb_check_encoding($value, 'UTF-8')) || (\is_float($value) && !is_finite($value)) || $depth > 100;

        if ($bad) {
            throw new ApiException(400, 'invalid_parameter', Lang::t('COM_SITEMANAGER_ERR_PARAM_ENCODING', mb_scrub($name, 'UTF-8')));
        }

        if (\is_array($value)) {
            foreach ($value as $key => $one) {
                self::requireClean($key, (string) $key, $depth);
                self::requireClean($one, $depth === 0 ? (string) $key : $name, $depth + 1);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $prop
     */
    private function coerce(string $key, mixed $value, array $prop): mixed
    {
        $type = $prop['type'] ?? null;
        $type = \is_array($type) ? $type : [$type];

        if ($value === null && \in_array('null', $type, true)) {
            return null;
        }

        $bad = static fn () => new ApiException(400, 'invalid_parameter', Lang::t('COM_SITEMANAGER_ERR_PARAM_TYPE', $key, implode('|', array_filter($type))));

        if (\in_array('integer', $type, true) && (\is_int($value) || (\is_string($value) && preg_match('/^-?\d+$/', $value)))) {
            $value = (int) $value;
        } elseif (\in_array('number', $type, true) && is_numeric($value)) {
            $value = $value + 0;
        } elseif (\in_array('boolean', $type, true) && (\is_bool($value) || \in_array($value, ['0', '1', 'true', 'false', 0, 1, 'yes', 'no'], true))) {
            $value = \is_bool($value) ? $value : \in_array($value, ['1', 'true', 1, 'yes'], true);
        } elseif (\in_array('string', $type, true) && (\is_string($value) || \is_int($value) || \is_float($value))) {
            $value = (string) $value;
        } elseif (\in_array('array', $type, true) && \is_array($value) && array_is_list($value)) {
            // ok
        } elseif (\in_array('array', $type, true) && \is_string($value)) {
            // REST query strings: a,b,c
            $value = $value === '' ? [] : array_map('trim', explode(',', $value));
        } elseif (\in_array('object', $type, true) && \is_array($value)) {
            // ok
        } elseif (\in_array('object', $type, true) && \is_string($value) && \is_array($decoded = json_decode($value, true))) {
            $value = $decoded;
        } elseif ($type === [null]) {
            // untyped
        } else {
            throw $bad();
        }

        if (isset($prop['enum']) && !\in_array($value, $prop['enum'], true)) {
            throw new ApiException(400, 'invalid_parameter', Lang::t('COM_SITEMANAGER_ERR_PARAM_ENUM', $key, implode(', ', $prop['enum'])));
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function target(ActionDefinition $def, array $params): string
    {
        $keys = $def->target !== null ? [$def->target] : ['path', 'id', 'name', 'element', 'key', 'command', 'to', 'url'];

        foreach ($keys as $k) {
            if (isset($params[$k]) && is_scalar($params[$k]) && (string) $params[$k] !== '') {
                return $k . '=' . mb_substr((string) $params[$k], 0, 900);
            }
        }

        return '';
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function summary(ActionDefinition $def, array $params, Context $ctx): string
    {
        if ($def->summary !== null) {
            return (string) ($def->summary)($params, $ctx);
        }

        // Default: a dry run tells exactly what would change
        $ctx->dryRun = true;

        try {
            $preview = ($def->handler)($params, $ctx);

            if ($def->feature !== 'config') {
                $preview = SecretMask::mask($preview);
            }

            if (!$preview instanceof BinaryResult) {
                $preview = $this->services->secretValues()->redact($preview);
            }
        } catch (ApiException $e) {
            throw $e;
        } finally {
            $ctx->dryRun = false;
            $ctx->backupIds = [];
        }

        $text = Lang::t('COM_SITEMANAGER_CONFIRM_SUMMARY', $def->name, Lang::t('COM_SITEMANAGER_RISK_' . strtoupper(Features::exists($def->feature) ? Features::risk($def->feature) : 'low')));

        return $text . "\n" . json_encode($preview, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }

    private function log(Context $ctx, ?ActionDefinition $def, string $result, int $status, string $error, float $start, string $actionName = ''): int
    {
        $entry = [
            'user_id'     => $ctx->userId,
            'username'    => $ctx->username,
            'ip'          => $ctx->ip,
            'transport'   => $ctx->transport,
            'feature'     => $def?->feature ?? '',
            'action'      => $def?->name ?? $actionName,
            'target'      => $ctx->target,
            'result'      => $result,
            'status'      => $status,
            'error'       => $error,
            'backup_id'   => $ctx->backupIds[0] ?? 0,
            'duration_ms' => (int) round((microtime(true) - $start) * 1000),
        ];

        // The entry that was written when the change started gets its ending
        if ($ctx->logId > 0 && $result !== self::STARTED) {
            $id         = $ctx->logId;
            $ctx->logId = 0;
            $this->services->log()->finish($id, $entry);

            return $id;
        }

        return $this->services->log()->write($entry);
    }

    /**
     * Log a refused request that never reached an action (e.g. preflight failed in the MCP endpoint).
     */
    public function refuse(ApiException $e, Context $ctx, string $action): Response
    {
        return $this->fail($e, $ctx, null, $action, microtime(true));
    }
}
