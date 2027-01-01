<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Controller;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Admin\AdminSupport;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

/**
 * Pending approvals: approve or reject.
 */
class ApprovalsController extends BaseController
{
    public function approve(): void
    {
        $this->decide(true);
    }

    public function reject(): void
    {
        $this->decide(false);
    }

    /**
     * Take back an approval that is still waiting for the assistant.
     */
    public function revoke(): void
    {
        $this->checkAccess(false);

        $id = $this->input->post->getInt('id', 0);

        if (AdminSupport::services()->confirmations()->revoke($id, (int) $this->app->getIdentity()->id)) {
            AdminSupport::log('approval_revoked', 'approval=' . $id);
            $this->setMessage(Text::_('COM_SITEMANAGER_MSG_REVOKED'));
        } else {
            $this->setMessage(Text::_('COM_SITEMANAGER_MSG_REVOKE_GONE'), 'warning');
        }

        $this->setRedirect(Route::_('index.php?option=com_sitemanager&view=approvals', false));
    }

    public function approveAll(): void
    {
        $this->decideAll(true);
    }

    public function rejectAll(): void
    {
        $this->decideAll(false);
    }

    private function checkAccess(bool $approve): void
    {
        if (!Session::checkToken()) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        if (!$this->app->getIdentity()->authorise('core.admin', 'com_sitemanager')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        // Approving lets a high-risk or critical action run
        if ($approve) {
            AdminSupport::requireSuperUser();
        }
    }

    /**
     * Decide every request that was on the page when the button was pressed (not ones that arrived since).
     */
    private function decideAll(bool $approve): void
    {
        $this->checkAccess($approve);

        $ids   = array_values(array_unique(array_filter(array_map('intval', (array) $this->input->post->get('ids', [], 'array')))));
        $admin = (int) $this->app->getIdentity()->id;
        $done  = [];

        foreach (\array_slice($ids, 0, 200) as $id) {
            if (AdminSupport::services()->confirmations()->decide($id, $approve, $admin)) {
                $done[] = $id;
            }
        }

        if (!$ids) {
            $this->setMessage(Text::_('COM_SITEMANAGER_APPROVALS_NONE'), 'info');
        } elseif ($done) {
            AdminSupport::log($approve ? 'approval_approved' : 'approval_rejected', 'approval=' . implode(',', $done));
            $this->setMessage(Text::plural($approve ? 'COM_SITEMANAGER_MSG_N_APPROVED' : 'COM_SITEMANAGER_MSG_N_REJECTED', \count($done)));
        } else {
            $this->setMessage(Text::_('COM_SITEMANAGER_MSG_APPROVAL_GONE'), 'warning');
        }

        $this->setRedirect(Route::_('index.php?option=com_sitemanager&view=approvals', false));
    }

    private function decide(bool $approve): void
    {
        $this->checkAccess($approve);

        $id = $this->input->post->getInt('id', 0);

        if (AdminSupport::services()->confirmations()->decide($id, $approve, (int) $this->app->getIdentity()->id)) {
            AdminSupport::log($approve ? 'approval_approved' : 'approval_rejected', 'approval=' . $id);
            $this->setMessage(Text::_($approve ? 'COM_SITEMANAGER_MSG_APPROVED' : 'COM_SITEMANAGER_MSG_REJECTED'));
        } else {
            $this->setMessage(Text::_('COM_SITEMANAGER_MSG_APPROVAL_GONE'), 'warning');
        }

        $this->setRedirect(Route::_('index.php?option=com_sitemanager&view=approvals', false));
    }
}
