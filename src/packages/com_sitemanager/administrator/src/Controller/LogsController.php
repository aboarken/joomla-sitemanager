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
 * Activity log: CSV export and Restore. Log entries cannot be edited or deleted here.
 */
class LogsController extends BaseController
{
    public function export(): void
    {
        if (!Session::checkToken('get')) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        $filters = (array) $this->app->getUserState('com_sitemanager.logs.filter', []);
        $csv     = AdminSupport::services()->log()->csv(AdminSupport::dayBounds($filters));

        $this->app->setHeader('Content-Type', 'text/csv; charset=utf-8', true);
        $this->app->setHeader('Content-Disposition', 'attachment; filename="sitemanager-log-' . gmdate('Ymd-His') . '.csv"', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();
        echo "\xEF\xBB\xBF" . $csv;
        $this->app->close();
    }

    public function restore(): void
    {
        if (!Session::checkToken()) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        if (!$this->app->getIdentity()->authorise('core.admin', 'com_sitemanager')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        AdminSupport::requireSuperUser();
        $id     = $this->input->post->getInt('id', 0);
        $result = AdminSupport::restoreLog($id);

        if ($result['errors']) {
            $this->setMessage(Text::sprintf('COM_SITEMANAGER_MSG_RESTORE_FAILED', htmlspecialchars(implode(' ', $result['errors']), ENT_QUOTES, 'UTF-8')), 'error');
        } elseif ($result['restored'] === 0) {
            $this->setMessage(Text::_('COM_SITEMANAGER_MSG_NOTHING_TO_RESTORE'), 'warning');
        } else {
            $this->setMessage(Text::plural('COM_SITEMANAGER_MSG_RESTORED', $result['restored']));
        }

        $this->setRedirect(Route::_('index.php?option=com_sitemanager&view=logs', false));
    }
}
