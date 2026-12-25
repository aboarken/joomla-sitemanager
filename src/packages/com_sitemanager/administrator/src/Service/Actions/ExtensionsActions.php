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
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SecretMask;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;

/**
 * Feature 10 - Extension settings: read and change the settings of components and plugins, enable or disable
 * extensions. The protected list is never disabled, and Site Manager's own settings are never changed through the API.
 */
final class ExtensionsActions extends AbstractActions
{
    /** Changing these plugins' settings could lock the API user out */
    private const LOCKOUT_PLUGINS = ['api-authentication/token', 'user/token', 'authentication/joomla'];

    /**
     * Settings that decide who gets an account and in which group, or where Joomla fetches code and stores uploads.
     * They are changed in the Joomla administrator only: "new users join Administrator, no activation" would let
     * any visitor register an account that opens the administrator.
     */
    private const SENSITIVE_SETTINGS = [
        'com_users'        => ['allowUserRegistration', 'new_usertype', 'guest_usergroup', 'useractivation'],
        'com_joomlaupdate' => ['updatesource', 'customurl', 'minimum_stability'],
        'com_media'        => ['file_path', 'image_path', 'restrict_uploads', 'upload_extensions', 'ignore_extensions', 'check_mime', 'upload_mime'],
    ];

    /** Plugin folders whose settings decide how people sign in: an LDAP host, for example, is a login server */
    private const SENSITIVE_PLUGIN_FOLDERS = ['authentication', 'api-authentication', 'multifactorauth'];

    public function actions(): array
    {
        $id = ['pathVars' => ['id' => '(\d+)']];

        return [
            $this->action('extensions_list', 'extensions', false, 'GET', 'extensions', 'List installed extensions with type, version, enabled state and whether they are protected (never disabled or uninstalled).', [
                'type'   => S::enum('Only this type.', ['component', 'module', 'plugin', 'template', 'library', 'language', 'file', 'package']),
                'folder' => S::str('Plugin group, e.g. "system" or "content".'),
                'client' => S::enum('site or administrator.', ['site', 'administrator']),
                'status' => S::enum('enabled or disabled.', ['enabled', 'disabled']),
                'core'   => S::bool('true: only Joomla core extensions, false: only third-party.'),
                'search' => S::str('Text in the name or element.'),
            ] + S::paging(), [], [$this, 'list']),
            $this->action('extensions_get', 'extensions', false, 'GET', 'extensions/:id', 'Read one extension: details, current settings (params) and the names of the available settings.', [
                'id' => S::int('Extension ID.'),
            ], [], [$this, 'get'], $id),
            $this->action('extensions_update', 'extensions', true, 'PATCH', 'extensions/:id', 'Change the settings of a component or plugin (only the keys you send change). Module settings belong to each module (Modules feature); template settings to template styles (Templates feature).', [
                'id'     => S::int('Extension ID.'),
                'params' => S::obj('Settings to change, e.g. {"show_title": "0"}.'),
            ], ['params'], [$this, 'update'], $id),
            $this->action('extensions_enable', 'extensions', true, 'POST', 'extensions/:id/enable', 'Enable an extension.', [
                'id' => S::int('Extension ID.'),
            ], [], fn ($p, $c) => $this->publish($p, $c, 1), $id + ['idempotent' => true]),
            $this->action('extensions_disable', 'extensions', true, 'POST', 'extensions/:id/disable', 'Disable an extension. Refused for the protected list (this package, login and API token plugins, default templates, Joomla core).', [
                'id' => S::int('Extension ID.'),
            ], [], fn ($p, $c) => $this->publish($p, $c, 0), $id + ['idempotent' => true, 'destructive' => true]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function row(int $id): array
    {
        $db  = $this->services->db();
        $row = $db->setQuery(
            $db->createQuery()->select('*')->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('extension_id') . ' = :id')->bind(':id', $id, ParameterType::INTEGER)
        )->loadAssoc();

        if (!$row) {
            throw ApiException::notFound('COM_SITEMANAGER_ERR_EXTENSION_NOT_FOUND');
        }

        return $row;
    }

    /**
     * @param  array<string, mixed>  $row
     *
     * @return array<string, mixed>
     */
    private function describe(array $row): array
    {
        $manifest = json_decode((string) ($row['manifest_cache'] ?? ''), true) ?: [];
        $reason   = $this->services->protectedList()->reason([
            'type' => (string) $row['type'], 'element' => (string) $row['element'], 'folder' => (string) $row['folder'], 'client_id' => (int) $row['client_id'],
        ]);

        return [
            'id'          => (int) $row['extension_id'],
            'name'        => Lang::t((string) $row['name']),
            'type'        => $row['type'],
            'element'     => $row['element'],
            'folder'      => $row['folder'],
            'client'      => (int) $row['client_id'] === 1 ? 'administrator' : 'site',
            'enabled'     => (int) $row['enabled'] === 1,
            'version'     => $manifest['version'] ?? null,
            'author'      => $manifest['author'] ?? null,
            'package_id'  => (int) ($row['package_id'] ?? 0),
            'protected'   => $reason !== null,
            'protected_reason' => $reason,
        ];
    }

    private function isOwn(array $row): bool
    {
        return \in_array((string) $row['element'], ['com_sitemanager', 'pkg_sitemanager', 'sitemanager'], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function list(array $p, Context $ctx): array
    {
        /** @var ListModel $model */
        $model   = $this->model('com_installer', 'Manage');
        $filters = [
            'type'      => $p['type'] ?? null,
            'folder'    => $p['folder'] ?? null,
            'client_id' => isset($p['client']) ? ($p['client'] === 'administrator' ? 1 : 0) : null,
            // Joomla's Manage model compares these two filters as strings ('1' / '0'), so integers are ignored
            'status'    => isset($p['status']) ? ($p['status'] === 'enabled' ? '1' : '0') : null,
            'core'      => isset($p['core']) ? ($p['core'] ? '1' : '0') : null,
            'search'    => $p['search'] ?? null,
        ];

        // Reset defaults set from the user state
        foreach (['type', 'folder', 'client_id', 'status', 'core', 'package_id', 'search'] as $k) {
            $model->setState('filter.' . $k, '');
        }

        $reach = $this->services->permissions()->items($ctx->groups, 'extensions', Features::READ);

        if ($reach === null) {
            return $this->listFromModel($model, $filters, $p + ['ordering' => 'name'], fn ($r) => $this->describe($r));
        }

        // Limited to chosen extensions: read every page, keep those, then cut the requested page
        $limit  = max(1, min(500, (int) ($p['limit'] ?? 20)));
        $offset = max(0, (int) ($p['offset'] ?? 0));
        $all    = [];
        $start  = 0;

        do {
            $page  = $this->listFromModel($model, $filters, ['limit' => 500, 'offset' => $start] + $p + ['ordering' => 'name'], fn ($r) => $this->describe($r));
            $all   = array_merge($all, array_filter($page['items'], static fn ($e) => \in_array((string) $e['id'], $reach, true)));
            $start += 500;
        } while ($start < $page['total'] && $start < 20000);

        return ['items' => \array_slice(array_values($all), $offset, $limit), 'total' => \count($all), 'limit' => $limit, 'offset' => $offset];
    }

    /**
     * The extension must be one the user's Extensions permission reaches.
     */
    private function checkExtension(Context $ctx, int $id, bool $write, string $label = ''): void
    {
        $this->services->gateway()->requireItem($ctx, 'extensions', $write ? Features::WRITE : Features::READ, (string) $id, $label);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(array $p, Context $ctx): array
    {
        $this->checkExtension($ctx, (int) $p['id'], false);
        $row  = $this->row((int) $p['id']);
        $out  = $this->describe($row);
        $out['params'] = json_decode((string) $row['params'], true) ?: [];
        $out['setting_names'] = $this->settingNames($row);

        if ($row['type'] === 'template') {
            $out['note'] = Lang::t('COM_SITEMANAGER_EXT_TEMPLATE_NOTE');
        } elseif ($row['type'] === 'module') {
            $out['note'] = Lang::t('COM_SITEMANAGER_EXT_MODULE_NOTE');
        }

        return $out;
    }

    /**
     * Names of the settings defined in the extension's XML (cheap: no form rendering).
     *
     * @param  array<string, mixed>  $row
     *
     * @return list<string>
     */
    private function settingNames(array $row): array
    {
        $file = match ((string) $row['type']) {
            'component' => JPATH_ADMINISTRATOR . '/components/' . $row['element'] . '/config.xml',
            'plugin'    => JPATH_PLUGINS . '/' . $row['folder'] . '/' . $row['element'] . '/' . $row['element'] . '.xml',
            default     => '',
        };

        if ($file === '' || !is_file($file)) {
            return [];
        }

        $xml = @simplexml_load_file($file);

        if (!$xml) {
            return [];
        }

        $names = [];
        $nodes = $row['type'] === 'component' ? $xml->xpath('//fieldset/field[@name]') : $xml->xpath('//config//field[@name]');

        foreach ($nodes ?: [] as $field) {
            $type = strtolower((string) $field['type']);

            if (\in_array($type, ['spacer', 'note', 'rules'], true)) {
                continue;
            }

            $names[] = (string) $field['name'];
        }

        return array_values(array_unique($names));
    }

    /** A setting's value as text, so that 1 and "1" (a form posts text) count as the same value */
    private static function settingText(mixed $value): string
    {
        return \is_scalar($value) || $value === null ? (string) $value : (string) json_encode($value);
    }

    /**
     * @return array<string, mixed>
     */
    public function update(array $p, Context $ctx): array
    {
        $id     = (int) $p['id'];
        $this->checkExtension($ctx, $id, true);
        $row    = $this->row($id);
        $params = (array) $p['params'];
        unset($params['rules']);

        if ($this->isOwn($row)) {
            throw new ApiException(403, 'protected', Lang::t('COM_SITEMANAGER_ERR_OWN_SETTINGS'));
        }

        if ($row['type'] === 'plugin' && \in_array($row['folder'] . '/' . $row['element'], self::LOCKOUT_PLUGINS, true)) {
            throw new ApiException(423, 'lockout', Lang::t('COM_SITEMANAGER_ERR_LOCKOUT_TOKEN_PLUGIN'));
        }

        if (!$params) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_NOTHING_TO_CHANGE');
        }

        $old    = json_decode((string) $row['params'], true) ?: [];
        $params = SecretMask::restore($params, $old);

        if (!$ctx->internal) {
            if ($row['type'] === 'plugin' && \in_array((string) $row['folder'], self::SENSITIVE_PLUGIN_FOLDERS, true)) {
                throw ApiException::forbidden('protected', 'COM_SITEMANAGER_ERR_SENSITIVE_PLUGIN');
            }

            foreach (self::SENSITIVE_SETTINGS[$row['type'] === 'component' ? (string) $row['element'] : ''] ?? [] as $key) {
                if (\array_key_exists($key, $params) && self::settingText($params[$key]) !== self::settingText($old[$key] ?? null)) {
                    throw ApiException::forbidden('protected', 'COM_SITEMANAGER_ERR_SENSITIVE_SETTING', $key);
                }
            }
        }

        if ($row['type'] === 'component') {
            /** @var \Joomla\Component\Config\Administrator\Model\ComponentModel $model */
            $model  = $this->model('com_config', 'Component');
            $option = (string) $row['element'];
            $model->setState('component.option', $option);
            Form::addFormPath(JPATH_ADMINISTRATOR . '/components/' . $option);

            try {
                $form = $model->getForm([], false);
            } catch (\Throwable $e) {
                throw new ApiException(422, 'form_error', Lang::t('COM_SITEMANAGER_ERR_NO_SETTINGS'));
            }

            if (!$form) {
                throw new ApiException(422, 'form_error', Lang::t('COM_SITEMANAGER_ERR_NO_SETTINGS'));
            }

            $valid = $model->validate($form, array_replace($old, $params));

            if ($valid === false) {
                throw new ApiException(422, 'validation_failed', $this->modelError($model));
            }

            unset($valid['rules']);
            $result = ['id' => $id, 'element' => $option] + self::changes($old, $valid);

            if ($ctx->dryRun) {
                return $result;
            }

            $this->backupRecords($ctx, '#__extensions', 'extension_id', [$id], 'extension=' . $option);

            try {
                $model->save(['params' => $valid, 'id' => $id, 'option' => $option]);
            } catch (\Throwable $e) {
                throw new ApiException(422, 'save_failed', $e->getMessage());
            }

            return $result;
        }

        if ($row['type'] === 'plugin') {
            /** @var AdminModel $model */
            $model = $this->model('com_plugins', 'Plugin');
            $prep  = $this->saveItem($model, $id, ['params' => $params], JPATH_ADMINISTRATOR . '/components/com_plugins/forms', static function (array $data, ?array $before): array {
                // Only settings change here; enabling is done with extensions_enable/disable
                $data['enabled'] = $before['enabled'] ?? $data['enabled'] ?? 0;

                return $data;
            });
            $result = ['id' => $id, 'element' => $row['folder'] . '/' . $row['element']] + self::changes($old, (array) ($prep['data']['params'] ?? []));

            if ($ctx->dryRun) {
                return $result;
            }

            $this->backupRecords($ctx, '#__extensions', 'extension_id', [$id], 'extension=plg_' . $row['folder'] . '_' . $row['element']);
            $this->commitSave($model, $prep['data']);

            return $result;
        }

        throw new ApiException(422, 'not_supported', Lang::t($row['type'] === 'template' ? 'COM_SITEMANAGER_EXT_TEMPLATE_NOTE' : 'COM_SITEMANAGER_EXT_MODULE_NOTE'));
    }

    /**
     * @return array<string, mixed>
     */
    public function publish(array $p, Context $ctx, int $value): array
    {
        $id  = (int) $p['id'];
        $this->checkExtension($ctx, $id, true);
        $row = $this->row($id);
        $out = $this->describe($row);

        if ($value === 0) {
            if ($this->isOwn($row)) {
                throw new ApiException(403, 'protected', Lang::t('COM_SITEMANAGER_ERR_PROTECTED_EXTENSION', $out['name']));
            }

            if ($out['protected']) {
                throw new ApiException(403, 'protected', Lang::t('COM_SITEMANAGER_ERR_PROTECTED_EXTENSION', $out['name']), ['reason' => $out['protected_reason']]);
            }
        } elseif (!$ctx->internal && $row['type'] === 'plugin' && (int) $row['enabled'] !== 1 && \in_array((string) $row['folder'], self::SENSITIVE_PLUGIN_FOLDERS, true)) {
            // Another way to sign in (e.g. "API Authentication - Basic": username and password) is not the assistant's to open
            throw ApiException::forbidden('protected', 'COM_SITEMANAGER_ERR_SENSITIVE_PLUGIN_ENABLE');
        }

        $out['enabled_before'] = (int) $row['enabled'] === 1;
        $out['enabled']        = $value === 1;

        if ($ctx->dryRun || (int) $row['enabled'] === $value) {
            return $out + ['changed' => (int) $row['enabled'] !== $value];
        }

        $this->backupRecords($ctx, '#__extensions', 'extension_id', [$id], 'extension=' . $row['element']);
        $model = $this->model('com_installer', 'Manage');
        $eids  = [$id];

        if (!$model->publish($eids, $value)) {
            throw new ApiException(422, 'save_failed', $this->modelError($model));
        }

        $now = (int) $this->services->db()->setQuery(
            $this->services->db()->createQuery()->select($this->services->db()->quoteName('enabled'))->from($this->services->db()->quoteName('#__extensions'))
                ->where($this->services->db()->quoteName('extension_id') . ' = ' . $id)
        )->loadResult();

        if ($now !== $value) {
            throw new ApiException(422, 'save_failed', Lang::t('COM_SITEMANAGER_ERR_EXTENSION_STATE', $out['name']));
        }

        return $out + ['changed' => true];
    }
}
