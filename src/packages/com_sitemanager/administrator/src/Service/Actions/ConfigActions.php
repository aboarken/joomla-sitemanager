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
use Aboarken\Component\Sitemanager\Administrator\Service\Security\LockoutGuard;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SecretMask;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Uri\Uri;

/**
 * Feature 15 - Global configuration.
 *
 * Reads and changes the Global Configuration through Joomla's own com_config ApplicationModel, exactly as the
 * administrator form does (form validation, database check, events, Force-HTTPS test). configuration.php is never
 * written directly, its secrets are never shown ("set" / "not set" only), and the keys that would break the site or
 * the API login (database settings, secret, paths, live_site) can never be changed.
 */
final class ConfigActions extends AbstractActions
{
    private const FORMS = JPATH_ADMINISTRATOR . '/components/com_config/forms';

    /** Keys that are not configuration values (they are saved elsewhere or are internal to the form). */
    private const NOT_VALUES = ['rules', 'filters', 'asset_id'];

    /** Group => key prefixes or names. Anything not matched is "server". */
    public const GROUPS = [
        'site'     => ['offline', 'offline_message', 'display_offline_message', 'offline_image', 'sitename', 'editor', 'captcha',
            'list_limit', 'access', 'frontediting', 'feed_limit', 'feed_email'],
        'metadata' => ['MetaDesc', 'MetaKeys', 'MetaRights', 'MetaAuthor', 'MetaVersion', 'robots'],
        'seo'      => ['sef', 'sef_rewrite', 'sef_suffix', 'unicodeslugs', 'sitename_pagetitles'],
        'cache'    => ['caching', 'cache_handler', 'cachetime', 'cache_platformprefix', 'memcached_', 'redis_'],
        'session'  => ['session_', 'lifetime', 'shared_session', 'cookie_domain', 'cookie_path'],
        'mail'     => ['mailonline', 'mailer', 'mailfrom', 'fromname', 'replyto', 'replytoname', 'sendmail', 'smtp', 'massmailoff'],
        'logging'  => ['debug', 'debug_lang', 'debug_lang_const', 'log_', 'log_everything', 'log_deprecated', 'log_priorities', 'log_categories', 'log_category_mode'],
    ];

    public function actions(): array
    {
        return [
            $this->action(
                'config_get',
                'config',
                false,
                'GET',
                'config',
                'Read the Global Configuration, grouped as site, seo, metadata, cache, session, mail, logging and server. Secrets are shown only as "set" or "not set".',
                ['group' => S::enum('Only one group', array_merge(array_keys(self::GROUPS), ['server']))],
                [],
                fn (array $p, Context $c) => $this->get($p, $c)
            ),
            $this->action(
                'config_update',
                'config',
                true,
                'PATCH',
                'config',
                'Change Global Configuration values (only the keys given). Saved through Joomla\'s own Global Configuration model. Database settings, secret, live_site and the log/tmp paths can never be changed. Use dry_run to see the changes first.',
                ['data' => S::obj('Configuration keys and their new values, e.g. {"sitename": "My site", "caching": 1}')],
                ['data'],
                fn (array $p, Context $c) => $this->update($p, $c),
                ['target' => 'configuration.php']
            ),
        ];
    }

    // ------------------------------------------------------------------ actions

    /**
     * @return array<string, mixed>
     */
    private function get(array $p, ?Context $ctx = null): array
    {
        $gateway = $this->services->gateway();

        // "Limited to": only the chosen groups of settings
        if ($ctx !== null && !empty($p['group'])) {
            $gateway->requireItem($ctx, 'config', Features::READ, (string) $p['group']);
        }

        $model  = self::configModel();
        $data   = $model->getData();
        $out    = [];
        $secret = self::secretKeys($model);

        foreach ($data as $key => $value) {
            if (\in_array($key, self::NOT_VALUES, true)) {
                continue;
            }

            $group = self::groupOf((string) $key);

            if (!empty($p['group']) && $p['group'] !== $group) {
                continue;
            }

            if ($ctx !== null && !$gateway->allowsItem($ctx, 'config', Features::READ, $group)) {
                continue;
            }

            $out[$group][$key] = self::show((string) $key, $value, $secret);
        }

        ksort($out);

        return [
            'groups'    => $out,
            'read_only' => array_values(array_intersect(LockoutGuard::FORBIDDEN_CONFIG, array_keys($data))),
            'secrets'   => Lang::tr('COM_SITEMANAGER_CONFIG_SECRETS_NOTE', 'Secrets are never shown: only "set" or "not set".'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function update(array $p, Context $ctx): array
    {
        $changes = self::data($p);

        if (!$changes) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_PARAM_REQUIRED', 'data');
        }

        $model   = self::configModel();
        $current = $model->getData();
        $secret  = self::secretKeys($model);
        $allowed = self::allowedKeys($model, $current);

        foreach (array_keys($changes) as $key) {
            if (\in_array(strtolower((string) $key), LockoutGuard::FORBIDDEN_CONFIG, true)) {
                continue; // reported by checkConfigChange() below with a 403
            }

            if (!\in_array($key, $allowed, true)) {
                throw new ApiException(422, 'config_unknown_key', Lang::t('COM_SITEMANAGER_ERR_CONFIG_UNKNOWN_KEY', (string) $key));
            }

            if (\is_object($changes[$key]) || (\is_array($changes[$key]) && $key !== 'log_priorities')) {
                throw ApiException::invalid('COM_SITEMANAGER_ERR_CONFIG_VALUE', (string) $key);
            }
        }

        // As a plain number: "0.2e1" counts as 2 here and becomes 0 in Joomla's form filter
        if (\array_key_exists('force_ssl', $changes) && !\in_array($changes['force_ssl'], [0, 1, 2, '0', '1', '2'], true)) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_CONFIG_VALUE', 'force_ssl');
        }

        if (\array_key_exists('lifetime', $changes) && !\is_int($changes['lifetime']) && !(\is_string($changes['lifetime']) && ctype_digit($changes['lifetime']))) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_CONFIG_VALUE', 'lifetime');
        }

        // "Force HTTPS" is only ever raised through the API: lowering it would send logins and tokens in the clear
        if (isset($changes['force_ssl']) && (int) $changes['force_ssl'] < (int) ($current['force_ssl'] ?? 0)) {
            throw ApiException::forbidden('config_protected', 'COM_SITEMANAGER_ERR_CONFIG_FORCE_SSL');
        }

        foreach (array_keys($changes) as $key) {
            $this->services->gateway()->requireItem($ctx, 'config', Features::WRITE, self::groupOf((string) $key), (string) $key);
        }

        $this->services->lockout($ctx)->checkConfigChange($changes);
        self::checkSafe($changes);

        // Only the keys that really change
        $diff     = [];
        $previous = [];

        foreach ($changes as $key => $value) {
            $old = $current[$key] ?? null;

            if (json_encode($old) === json_encode($value) || (\is_scalar($old) && \is_scalar($value) && (string) $old === (string) $value)) {
                continue;
            }

            $previous[$key] = $old;
            $diff[$key]     = ['from' => self::show($key, $old, $secret), 'to' => self::show($key, $value, $secret)];
        }

        $ctx->target = 'configuration.php: ' . implode(', ', array_keys($changes));

        if (!$diff) {
            return ['changed' => false, 'changes' => []];
        }

        if ($ctx->dryRun) {
            return ['changed' => false, 'would_change' => $diff];
        }

        // Undo: the previous values. Secrets are never stored in a backup record, so they cannot be undone.
        $restorable  = array_diff_key($previous, array_flip($secret));
        $notUndoable = array_values(array_intersect(array_keys($previous), $secret));

        if ($restorable) {
            $this->services->backups()->backupAction($ctx, 'configuration.php', 'config_update', ['data' => $restorable], ['keys' => array_keys($restorable)]);
        }

        $saved = self::saveChanges(array_intersect_key($changes, $diff));

        // A value Joomla refused or adjusted (e.g. Force HTTPS when HTTPS does not answer)
        foreach ($diff as $key => $d) {
            if (!\array_key_exists($key, $saved['data'])) {
                continue;
            }

            $got  = $saved['data'][$key];
            $want = $changes[$key];
            $same = \is_scalar($got) && \is_scalar($want) ? (string) $got === (string) $want : json_encode($got) === json_encode($want);

            if (!$same) {
                $diff[$key]['to'] = self::show($key, $got, $secret);
            }
        }

        $out = ['changed' => true, 'changes' => $diff];

        if ($saved['messages']) {
            $out['messages'] = $saved['messages'];
        }

        if ($notUndoable) {
            $out['not_undoable'] = $notUndoable;
        }

        return $out;
    }

    // ------------------------------------------------------------------ shared with MaintenanceActions

    /**
     * The com_config Global Configuration model.
     */
    public static function configModel(): object
    {
        $app = Factory::getApplication();
        $app->getLanguage()->load('com_config', JPATH_ADMINISTRATOR);
        $app->getLanguage()->load('lib_joomla', JPATH_ADMINISTRATOR);
        Form::addFormPath(self::FORMS);

        $model = $app->bootComponent('com_config')->getMVCFactory()->createModel('Application', 'Administrator', ['ignore_request' => true]);

        if (!$model) {
            throw new ApiException(500, 'model_missing', Lang::t('COM_SITEMANAGER_ERR_MODEL', 'com_config Application'));
        }

        return $model;
    }

    /**
     * Save configuration changes the way the Global Configuration screen does: the full current configuration with
     * the changes merged in, validated by the form, the database settings checked, then ApplicationModel::save().
     *
     * @param  array<string, mixed>  $changes
     *
     * @return array{data: array<string, mixed>, messages: list<string>}
     */
    public static function saveChanges(array $changes, bool $validate = true): array
    {
        $app   = Factory::getApplication();
        $model = self::configModel();
        $data  = array_replace($model->getData(), $changes);

        $app->getMessageQueue(true);

        if ($validate) {
            $form = $model->getForm();

            if (!$form) {
                throw new ApiException(500, 'form_error', Lang::t('COM_SITEMANAGER_ERR_SAVE_FAILED'));
            }

            $valid = $model->validate($form, $data);

            if ($valid === false) {
                throw new ApiException(422, 'validation_failed', self::errors($model));
            }

            $data = $valid;

            if (method_exists($model, 'validateDbConnection')) {
                $checked = $model->validateDbConnection($data);

                if ($checked === false) {
                    throw new ApiException(422, 'validation_failed', self::errors($model));
                }

                $data = $checked;
            }
        }

        // Secrets that do not change are not sent at all: save() takes them from the running configuration.
        foreach (self::secretKeys($model) as $key) {
            if (!\array_key_exists($key, $changes)) {
                unset($data[$key]);
            }
        }

        try {
            $ok = $model->save($data);
        } catch (\RuntimeException $e) {
            throw new ApiException(500, 'save_failed', $e->getMessage());
        }

        if (!$ok) {
            throw new ApiException(422, 'save_failed', self::errors($model));
        }

        $messages = [];

        foreach ($app->getMessageQueue(true) as $m) {
            if (\in_array($m['type'] ?? '', ['warning', 'error', 'notice'], true)) {
                $messages[] = strip_tags((string) $m['message']);
            }
        }

        return ['data' => array_intersect_key($data, $changes), 'messages' => $messages];
    }

    // ------------------------------------------------------------------ helpers

    /**
     * @return list<string>
     */
    private static function secretKeys(object $model): array
    {
        $keys = LockoutGuard::SECRET_CONFIG;

        if (method_exists($model, 'getProtectedConfigurationFields')) {
            $keys = array_merge($keys, $model->getProtectedConfigurationFields());
        }

        return array_values(array_unique(array_merge($keys, ['smtp_oauth2_client_secret', 'smtp_oauth2_refresh_token', 'proxy_pass'])));
    }

    private static function isSecret(string $key, array $secret): bool
    {
        return \in_array($key, $secret, true) || preg_match('/(pass|secret|token|_auth)$/i', $key) === 1 || SecretMask::isSecretConfigKey($key);
    }

    private static function show(string $key, mixed $value, array $secret): mixed
    {
        if (self::isSecret($key, $secret)) {
            return ($value === null || $value === '') ? 'not set' : 'set';
        }

        return $value;
    }

    private static function groupOf(string $key): string
    {
        foreach (self::GROUPS as $group => $names) {
            foreach ($names as $name) {
                if ($key === $name || (str_ends_with($name, '_') && str_starts_with($key, $name)) || ($name === 'smtp' && str_starts_with($key, 'smtp'))) {
                    return $group;
                }
            }
        }

        return 'server';
    }

    /**
     * Keys that can be changed: those of the configuration and of the Global Configuration form, less the forbidden ones.
     *
     * @return list<string>
     */
    private static function allowedKeys(object $model, array $current): array
    {
        $keys = array_keys($current);

        try {
            $form = $model->getForm([], false);

            if ($form) {
                foreach ($form->getFieldset() as $field) {
                    $keys[] = (string) $field->fieldname;
                }
            }
        } catch (\Throwable) {
            // The configuration keys are enough
        }

        $keys = array_diff(array_unique($keys), self::NOT_VALUES);

        return array_values(array_filter($keys, static fn ($k) => !\in_array(strtolower((string) $k), LockoutGuard::FORBIDDEN_CONFIG, true)));
    }

    /**
     * Values that would lock the administrators out of the site (cookies for another host or path, no session time).
     *
     * @param  array<string, mixed>  $changes
     */
    private static function checkSafe(array $changes): void
    {
        if (isset($changes['cookie_domain']) && $changes['cookie_domain'] !== '') {
            $host   = strtolower((string) Uri::getInstance()->getHost());
            $domain = ltrim(strtolower((string) $changes['cookie_domain']), '.');

            if ($host !== $domain && !str_ends_with($host, '.' . $domain)) {
                throw new ApiException(423, 'lockout', Lang::t('COM_SITEMANAGER_ERR_LOCKOUT_CONFIG', 'cookie_domain'));
            }
        }

        if (isset($changes['cookie_path']) && $changes['cookie_path'] !== '') {
            $root = rtrim(str_replace('/api', '', Uri::base(true)), '/') . '/';

            if (!str_starts_with($root, rtrim((string) $changes['cookie_path'], '/') . '/')) {
                throw new ApiException(423, 'lockout', Lang::t('COM_SITEMANAGER_ERR_LOCKOUT_CONFIG', 'cookie_path'));
            }
        }

        if (\array_key_exists('lifetime', $changes) && (int) $changes['lifetime'] < 1) {
            throw new ApiException(423, 'lockout', Lang::t('COM_SITEMANAGER_ERR_LOCKOUT_CONFIG', 'lifetime'));
        }
    }

    private static function errors(object $model): string
    {
        $messages = [];

        if (method_exists($model, 'getErrors')) {
            foreach ((array) $model->getErrors() as $e) {
                $messages[] = $e instanceof \Throwable ? $e->getMessage() : (string) $e;
            }
        }

        foreach (Factory::getApplication()->getMessageQueue(true) as $m) {
            if (($m['type'] ?? '') !== 'message') {
                $messages[] = strip_tags((string) $m['message']);
            }
        }

        $messages = array_slice(array_values(array_unique(array_filter($messages))), 0, 3);

        return $messages ? implode(' ', $messages) : Lang::t('COM_SITEMANAGER_ERR_SAVE_FAILED');
    }
}
