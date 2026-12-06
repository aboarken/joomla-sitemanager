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
use Aboarken\Component\Sitemanager\Administrator\Service\StateStore;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

/**
 * Master switch, time limit and emergency stop.
 */
class DashboardController extends BaseController
{
    public const DURATIONS = [3600, 14400, 86400, 604800, 0];

    private function guard(): void
    {
        if (!Session::checkToken()) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        if (!$this->app->getIdentity()->authorise('core.admin', 'com_sitemanager')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    private function back(): void
    {
        $this->setRedirect(Route::_('index.php?option=com_sitemanager&view=dashboard', false));
    }

    public function masterOn(): void
    {
        $this->guard();
        $services = AdminSupport::services();
        $state    = $services->state();
        $duration = $this->input->post->getInt('duration', 3600);

        if (!\in_array($duration, self::DURATIONS, true)) {
            $duration = 3600;
        }

        if ($state->isStopped()) {
            $this->setMessage(Text::_('COM_SITEMANAGER_MSG_CLEAR_STOP_FIRST'), 'error');
            $this->back();

            return;
        }

        $state->turnOn($duration);
        $label = Text::_('COM_SITEMANAGER_DURATION_' . $duration);
        AdminSupport::log('master_on', 'duration=' . $label);
        $user = $this->app->getIdentity();
        $services->alerts()->send('COM_SITEMANAGER_ALERT_MASTER_ON_SUBJECT', 'COM_SITEMANAGER_ALERT_MASTER_ON_BODY', $user->username, $label);
        $this->setMessage(Text::sprintf('COM_SITEMANAGER_MSG_MASTER_ON', $label));
        $this->back();
    }

    public function masterOff(): void
    {
        $this->guard();
        AdminSupport::services()->state()->turnOff();
        AdminSupport::log('master_off');
        $this->setMessage(Text::_('COM_SITEMANAGER_MSG_MASTER_OFF'));
        $this->back();
    }

    public function stop(): void
    {
        // The stop button only needs core.manage: anyone who can see the dashboard may stop everything.
        if (!Session::checkToken()) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        $services = AdminSupport::services();
        $services->state()->emergencyStop();
        AdminSupport::log('emergency_stop', 'button');
        $services->alerts()->send('COM_SITEMANAGER_ALERT_STOP_SUBJECT', 'COM_SITEMANAGER_ALERT_STOP_BUTTON_BODY', $this->app->getIdentity()->username);
        $this->setMessage(Text::_('COM_SITEMANAGER_MSG_STOPPED'), 'warning');
        $this->back();
    }

    public function clearStop(): void
    {
        $this->guard();
        $state = AdminSupport::services()->state();
        $state->clearStop();
        AdminSupport::log('emergency_stop_cleared');

        if ($state->stopFileExists()) {
            $this->setMessage(Text::_('COM_SITEMANAGER_MSG_STOP_FILE_STILL_THERE'), 'warning');
        } else {
            $this->setMessage(Text::_('COM_SITEMANAGER_MSG_STOP_CLEARED'));
        }

        $this->back();
    }
}
