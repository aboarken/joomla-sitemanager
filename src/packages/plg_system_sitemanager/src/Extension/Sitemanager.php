<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Plugin\System\Sitemanager\Extension;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Service\Actions\MaintenanceActions;
use Aboarken\Component\Sitemanager\Administrator\Service\Clock;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\AuthHeader;
use Aboarken\Component\Sitemanager\Administrator\Service\Services;
use Aboarken\Component\Sitemanager\Administrator\Service\StateStore;
use Joomla\CMS\Access\Access;
use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;

/**
 * Enforces the time limit, the emergency stop file and the maintenance-mode lock, and protects Site Manager's own
 * settings from the core web services.
 */
final class Sitemanager extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'onAfterInitialise' => 'onAfterInitialise',
            'onAfterApiRoute'   => 'onAfterApiRoute',
            'onUserAfterLogin'  => 'onUserAfterLogin',
            'onExtensionBeforeSave' => 'onExtensionBeforeSave',
            'onExtensionAfterSave'  => 'forgetSecrets',
            'onContentAfterSave'    => 'forgetSecrets',
            'onApplicationAfterSave' => 'forgetSecrets',
        ];
    }

    /**
     * Settings were saved in the administrator (an extension, a module, a menu item, the Global Configuration): a key
     * or password may be new, so the list of secret values Site Manager keeps for a few minutes is dropped.
     */
    public function forgetSecrets(): void
    {
        try {
            if (class_exists(Services::class)) {
                Services::joomla()->forgetSecrets();
            }
        } catch (\Throwable) {
            // The list is ten minutes old at most
        }
    }

    public function onAfterInitialise(): void
    {
        if (!class_exists(Services::class)) {
            return;
        }

        try {
            $services = Services::joomla();
            $state    = $services->state();

            // Emergency stop file: everything off, alert once
            if ($state->stopFileExists() && $state->getInt(StateStore::STOPPED) === 0) {
                $state->emergencyStop();
                $services->log()->write(['feature' => 'system', 'action' => 'emergency_stop', 'target' => 'sitemanager.stop', 'result' => 'ok', 'transport' => 'system']);
                $services->alerts()->send('COM_SITEMANAGER_ALERT_STOP_SUBJECT', 'COM_SITEMANAGER_ALERT_STOP_FILE_BODY');
            }

            // Time limit: the master switch turns itself off
            if ($state->isExpired()) {
                $state->turnOff();
                $services->log()->write(['feature' => 'system', 'action' => 'time_limit_expired', 'result' => 'ok', 'transport' => 'system']);
            }

            // Maintenance-mode lock: bring the site back online at the time chosen
            $until = $state->getInt(StateStore::OFFLINE_UNTIL);

            if ($until > 0 && $until <= Clock::now() && $state->getInt(StateStore::OFFLINE_BY_SM) === 1 && class_exists(MaintenanceActions::class)) {
                MaintenanceActions::scheduledOnline($services);
            }

            // Daily housekeeping, on a request to the administrator or to the API (a site nobody signs in to for
            // weeks is still used by its assistant)
            if ($this->getApplication()->isClient('administrator') || $this->getApplication()->isClient('api')) {
                $last = $state->getInt('housekeeping_at');

                if ($last < Clock::now() - 86400) {
                    $state->set('housekeeping_at', Clock::now());
                    $services->housekeeping();
                }
            }
        } catch (\Throwable) {
            // The guard must never break the site
        }
    }

    /**
     * The AI assistant's account is for Site Manager only: a token of a user in the group the setup button made opens
     * nothing but Site Manager's API, on every Joomla version. (Joomla 5.4 and 6 have a "core.api" permission of their
     * own for each component; Joomla 4 and older Joomla 5 releases have no such check. The rule here does not depend
     * on it.)
     *
     * @param  \Joomla\Event\Event  $event  Joomla 5 and 6: an AfterLoginEvent. Joomla 4: a plain event with the options.
     */
    public function onUserAfterLogin($event): void
    {
        $app = $this->getApplication();

        if (!$app->isClient('api') || (string) $app->getInput()->get('option', '', 'cmd') === 'com_sitemanager' || !class_exists(Services::class)) {
            return;
        }

        try {
            $options = method_exists($event, 'getOptions') ? $event->getOptions() : ($event->getArgument('options') ?? $event->getArgument(0));
            $user    = \is_array($options) && isset($options['user']) && \is_object($options['user']) ? $options['user'] : $app->getIdentity();

            if (!$user || (int) $user->id <= 0 || $user->authorise('core.admin')) {
                return;
            }

            $group = Services::joomla()->state()->getInt('assistant_group');

            if ($group <= 0 || !\in_array($group, array_map('intval', Access::getGroupsByUser((int) $user->id, true)), true)) {
                return;
            }
        } catch (\Throwable) {
            return;
        }

        $this->loadLanguage();

        throw new NotAllowed($app->getLanguage()->_('PLG_SYSTEM_SITEMANAGER_ASSISTANT_ONLY'), 403);
    }

    /**
     * Site Manager's options that weaken its protection (what is reachable, which file types and console commands are
     * allowed, the PHP program it runs, the IP allowlist, HTTP, confirmation mode) may only be changed by a Super
     * User. Joomla lets anyone with "Configure Options" save a component's options; for these settings that is not
     * enough, like turning on a Critical permission on the Permissions screen.
     *
     * @param  \Joomla\Event\Event  $event  Joomla 6: a BeforeSaveEvent. Joomla 4 and 5: context, table and isNew as arguments.
     */
    public function onExtensionBeforeSave($event): void
    {
        $context = method_exists($event, 'getContext') ? $event->getContext() : ($event->getArgument('context') ?? $event->getArgument(0));
        $table   = method_exists($event, 'getItem') ? $event->getItem() : ($event->getArgument('subject') ?? $event->getArgument(1));

        if ($context !== 'com_config.component' || !\is_object($table) || (string) ($table->element ?? '') !== 'com_sitemanager') {
            return;
        }

        $user = $this->getApplication()->getIdentity();

        if ($user && $user->authorise('core.admin')) {
            // A list of check boxes with nothing ticked is not sent at all. Stored as an empty list, the form shows it
            // empty the next time; left out, the form would tick the defaults again and the next save would allow them.
            $sent = json_decode((string) ($table->params ?? ''), true);

            if (\is_array($sent) && !empty($sent['settings_saved'])) {
                foreach (self::LIST_OPTIONS as $key) {
                    $sent[$key] ??= [];
                }

                $table->params = json_encode($sent);
            }

            return;
        }

        $db  = \Joomla\CMS\Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $old = json_decode((string) $db->setQuery(
            $db->createQuery()->select($db->quoteName('params'))->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('com_sitemanager'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
        )->loadResult(), true) ?: [];
        $new      = json_decode((string) ($table->params ?? ''), true) ?: [];
        $defaults = self::optionDefaults();
        $kept     = false;

        // An option that the save leaves out would fall back to its default, which can be weaker than what is
        // stored (an emptied IP list, the default file types): the stored value stays
        foreach ([...self::SUPER_USER_OPTIONS, 'settings_saved'] as $key) {
            if (!\array_key_exists($key, $new) && \array_key_exists($key, $old)) {
                $new[$key] = $old[$key];
                $kept      = true;
            }
        }

        // "Saved once" decides whether an empty list means "nothing ticked" or "never set": it is never taken back
        if (!empty($old['settings_saved']) && empty($new['settings_saved'])) {
            $new['settings_saved'] = $old['settings_saved'];
            $kept                  = true;
        }

        if ($kept) {
            $table->params = json_encode($new);
        }

        foreach (self::SUPER_USER_OPTIONS as $key) {
            // An option never saved has its default from config.xml; the site templates default to the site's
            // default template (the form ticks it until the options are saved, see SitetemplatesField)
            $before = \array_key_exists($key, $old) ? $old[$key] : ($defaults[$key] ?? null);

            // Saved before with every box of a list unticked: the list is empty, whatever its default says
            if (!\array_key_exists($key, $old) && !empty($old['settings_saved']) && \in_array($key, self::LIST_OPTIONS, true)) {
                $before = [];
            }

            if ($key === 'area_templates' && !\array_key_exists($key, $old) && empty($old['settings_saved'])) {
                $before = array_map('strval', $db->setQuery(
                    $db->createQuery()->select($db->quoteName('template'))->from($db->quoteName('#__template_styles'))
                        ->where($db->quoteName('client_id') . ' = 0')
                        ->where($db->quoteName('home') . ' = ' . $db->quote('1'))
                )->loadColumn() ?: []);
            }
            $after  = \array_key_exists($key, $new) ? $new[$key] : $before;

            // A list of check boxes has its default as "a,b,c"
            if (\is_array($after) && \is_string($before)) {
                $before = $before === '' ? [] : explode(',', $before);
            }

            if (\is_array($before) && \is_string($after)) {
                $after = $after === '' ? [] : explode(',', $after);
            }

            if (self::optionText($after) !== self::optionText($before)) {
                $this->loadLanguage();
                $message = $this->getApplication()->getLanguage()->_('PLG_SYSTEM_SITEMANAGER_OPTIONS_SUPER_USER');

                // Joomla's Options screen does not show the text of the error it gets: say it here
                $this->getApplication()->enqueueMessage($message, 'error');

                throw new \RuntimeException($message);
            }
        }
    }

    /** An option's value as text, so that 1 and "1", or a list in any order, compare as equal */
    private static function optionText(mixed $value): string
    {
        if (\is_array($value)) {
            $value = array_map('strval', $value);
            sort($value);

            return implode("\n", $value);
        }

        return trim(str_replace("\r\n", "\n", (string) $value), " \f\n\r\t\v\0");
    }

    /**
     * @return array<string, string>  The defaults of the component's options, from its config.xml
     */
    private static function optionDefaults(): array
    {
        $file = JPATH_ADMINISTRATOR . '/components/com_sitemanager/config.xml';
        $xml  = is_file($file) ? @simplexml_load_file($file) : false;
        $out  = [];

        if ($xml !== false) {
            foreach ($xml->xpath('//field[@name]') ?: [] as $field) {
                $out[(string) $field['name']] = (string) ($field['default'] ?? '');
            }
        }

        return $out;
    }

    /** Options only a Super User may change (see onExtensionBeforeSave) */
    /** Options that are lists of check boxes: with nothing ticked the form sends nothing */
    private const LIST_OPTIONS = ['console_commands', 'area_templates'];

    private const SUPER_USER_OPTIONS = [
        'ip_allowlist', 'allow_http_localhost', 'rate_limit', 'area_images', 'area_templates', 'area_extra', 'file_types',
        'max_text_mb', 'max_large_mb', 'folder_delete', 'confirm_mode', 'approval_hours', 'console_commands', 'php_cli',
        'db_row_limit', 'db_time_limit', 'email_alerts', 'log_days', 'backup_days', 'backup_copies', 'backup_max_mb',
    ];

    /**
     * The core web services must not change Site Manager's own settings or turn its plugins off.
     */
    public function onAfterApiRoute(): void
    {
        $app    = $this->getApplication();
        $input  = $app->getInput();
        $method = strtoupper($input->getMethod());
        $option = (string) $input->get('option', '', 'cmd');

        if ($option === 'com_sitemanager') {
            // Errors raised by Joomla before our controller runs (e.g. a wrong token) must keep their HTTP status:
            // the JSON:API error renderer does that, the plain JSON one answers 500.
            $input->set('format', 'jsonapi');

            // No token at all: answer 401 with a WWW-Authenticate header, as MCP and HTTP clients expect
            $server = $input->server;

            if (!AuthHeader::present($server) && $method !== 'OPTIONS') {
                $app->setHeader('Status', '401', true);
                $app->setHeader('WWW-Authenticate', 'Bearer realm="Site Manager"', true);
                $app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
                $app->sendHeaders();
                echo json_encode(['ok' => false, 'error' => ['status' => 401, 'code' => 'unauthorized', 'message' => Lang::tr('COM_SITEMANAGER_ERR_TOKEN_REQUIRED', 'A Joomla API token is required (Authorization: Bearer ... or X-Joomla-Token).')]]);
                $app->close();
            }

            return;
        }

        if ($method === 'GET' || $method === 'OPTIONS') {
            return;
        }

        if ($option === 'com_config' && strtolower((string) $input->get('component_name', '', 'cmd')) === 'com_sitemanager') {
            $this->refuse();
        }

        if ($option === 'com_plugins' || $option === 'com_installer') {
            $id = (int) $input->get('id', 0, 'int');

            if ($id > 0 && $this->isOwnExtension($id)) {
                $this->refuse();
            }
        }
    }

    private function isOwnExtension(int $id): bool
    {
        try {
            $db    = Services::joomla()->db();
            $query = $db->createQuery()
                ->select($db->quoteName(['type', 'element', 'folder']))
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('extension_id') . ' = ' . $id);
            $row = $db->setQuery($query)->loadObject();

            return $row && \in_array($row->element, ['sitemanager', 'com_sitemanager', 'pkg_sitemanager'], true);
        } catch (\Throwable) {
            return false;
        }
    }

    private function refuse(): void
    {
        $this->loadLanguage();

        throw new NotAllowed($this->getApplication()->getLanguage()->_('PLG_SYSTEM_SITEMANAGER_PROTECTED'), 403);
    }
}
