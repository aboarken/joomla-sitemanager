<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Controller;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Admin\AdminSupport;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

/**
 * The feature switchboard: save the switches, apply presets.
 */
class FeaturesController extends BaseController
{
    private function guard(): void
    {
        if (!Session::checkToken()) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        if (!$this->app->getIdentity()->authorise('core.admin', 'com_sitemanager')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    public function save(): void
    {
        $this->guard();
        $posted  = (array) $this->input->post->get('features', [], 'array');
        $changes = [];

        foreach (Features::keys() as $key) {
            if (!isset($posted[$key]) || !\is_array($posted[$key])) {
                continue;
            }

            $mode   = Features::clampMode($key, (int) ($posted[$key]['mode'] ?? 0));
            $groups = array_values(array_filter(array_map('intval', (array) ($posted[$key]['groups'] ?? []))));
            $changes[$key] = ['mode' => $mode, 'groups' => $groups ?: Features::DEFAULT_GROUPS];
        }

        $this->apply($changes, (string) $this->input->post->get('password', '', 'raw'), 'features_save');
        $this->setRedirect(Route::_('index.php?option=com_sitemanager&view=features', false));
    }

    /**
     * First step: show a summary; second step (confirmed=1): apply.
     */
    public function preset(): void
    {
        $this->guard();
        $name = $this->input->post->getCmd('preset', '');

        if (!\in_array($name, ['look', 'editor', 'designer', 'full'], true)) {
            $this->setRedirect(Route::_('index.php?option=com_sitemanager&view=features', false));

            return;
        }

        if (!$this->input->post->getInt('confirmed', 0)) {
            $this->setRedirect(Route::_('index.php?option=com_sitemanager&view=features&layout=preset&preset=' . $name, false));

            return;
        }

        $changes = [];

        foreach (Features::preset($name) as $key => $mode) {
            $changes[$key] = ['mode' => $mode];
        }

        $ok = $this->apply($changes, (string) $this->input->post->get('password', '', 'raw'), 'preset_' . $name);
        $this->setRedirect(Route::_('index.php?option=com_sitemanager&view=features' . ($ok ? '' : '&layout=preset&preset=' . $name), false));
    }

    /**
     * @param  array<string, array{mode: int, groups?: list<int>}>  $changes
     */
    private function apply(array $changes, string $password, string $action): bool
    {
        $services = AdminSupport::services();
        $state    = $services->state();
        $current  = $state->features();
        $raised   = [];
        $diff     = [];

        foreach ($changes as $key => $c) {
            $old = $current[$key]['mode'];

            if ($c['mode'] !== $old) {
                $diff[] = $key . ':' . Features::modeName($old) . '>' . Features::modeName($c['mode']);
            }

            if (Features::isCritical($key) && $c['mode'] > $old) {
                $raised[] = $key;
            }

            if (isset($c['groups']) && $c['groups'] !== $current[$key]['groups']) {
                $diff[] = $key . ':groups=' . implode('|', $c['groups']);

                // Opening a critical feature to more user groups is as serious as turning it on
                if (Features::isCritical($key) && $c['mode'] > Features::OFF && array_diff($c['groups'], $current[$key]['groups'])) {
                    $raised[] = $key;
                }
            }
        }

        $raised   = array_values(array_unique($raised));
        $password_needed = $raised || ($action === 'preset_full' && $diff);

        if ($password_needed) {
            // Site-wide rights are needed, not only the right to configure this component
            if (!AdminSupport::isSuperUser()) {
                $this->setMessage(Text::_('COM_SITEMANAGER_MSG_SUPER_USER_REQUIRED'), 'error');
                AdminSupport::log($action, implode(',', $raised), 'refused', 'system', 'super_user');

                return false;
            }

            if (AdminSupport::passwordLocked()) {
                $this->setMessage(Text::sprintf('COM_SITEMANAGER_MSG_PASSWORD_LOCKED', (int) (AdminSupport::PASSWORD_LOCK / 60)), 'error');

                return false;
            }

            if (!AdminSupport::verifyPassword($password)) {
                $this->setMessage(Text::_('COM_SITEMANAGER_MSG_PASSWORD_REQUIRED'), 'error');
                AdminSupport::log($action, implode(',', $raised), 'refused', 'system', 'password');

                return false;
            }
        }

        if (!$diff) {
            $this->setMessage(Text::_('COM_SITEMANAGER_MSG_NO_CHANGES'));

            return true;
        }

        $state->saveFeatures($changes);
        AdminSupport::log($action, mb_substr(implode(', ', $diff), 0, 1000));

        if ($raised) {
            $labels = array_map(static fn ($k) => Text::_('COM_SITEMANAGER_FEATURE_' . strtoupper($k)), $raised);
            $services->alerts()->send('COM_SITEMANAGER_ALERT_CRITICAL_SUBJECT', 'COM_SITEMANAGER_ALERT_CRITICAL_BODY', implode(', ', $labels), $this->app->getIdentity()->username);
        }

        $this->setMessage(Text::_('COM_SITEMANAGER_MSG_FEATURES_SAVED'));

        return true;
    }
}
