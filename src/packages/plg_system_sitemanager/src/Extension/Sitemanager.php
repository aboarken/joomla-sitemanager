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
        ];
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

            // Daily housekeeping (administrator requests only)
            if ($this->getApplication()->isClient('administrator')) {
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
     * The AI assistant's account is for Site Manager only. Joomla 6.2.1 and the last Joomla 5 releases refuse its
     * token on their own web services (it lacks the "core.api" permission of those components); Joomla 4 and older
     * Joomla 5 releases have no such check, so it is made here: a token of a user in the group the setup button made
     * opens nothing but Site Manager's API.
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

            // Joomla versions with their own check need no help
            $file = (new \ReflectionClass($app))->getFileName();

            if (\is_string($file) && str_contains((string) @file_get_contents($file), "'core.api'")) {
                return;
            }
        } catch (\Throwable) {
            return;
        }

        $this->loadLanguage();

        throw new NotAllowed($app->getLanguage()->_('PLG_SYSTEM_SITEMANAGER_ASSISTANT_ONLY'), 403);
    }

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
