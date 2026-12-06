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

    private function decide(bool $approve): void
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
