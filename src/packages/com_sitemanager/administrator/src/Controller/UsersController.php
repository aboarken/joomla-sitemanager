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
use Aboarken\Component\Sitemanager\Administrator\Service\AccessOverview;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

/**
 * The Users screen: switch off users' API tokens.
 */
class UsersController extends BaseController
{
    /**
     * Switch off the API tokens of one user (id) or of the ticked users (cid).
     *
     * It only takes access away, so it needs no password; the token of a Super User is left to Super Users.
     */
    public function disableTokens(): void
    {
        if (!Session::checkToken()) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        if (!$this->app->getIdentity()->authorise('core.admin', 'com_sitemanager')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this->setRedirect(Route::_('index.php?option=com_sitemanager&view=users', false));

        $post = $this->input->post;
        $one  = $post->getUint('id', 0);
        $ids  = $one > 0 ? [$one] : array_filter((array) $post->get('cid', [], 'array'), 'is_scalar');
        $ids  = \array_slice(array_values(array_unique(array_filter(array_map('intval', $ids), static fn ($id) => $id > 0))), 0, 200);

        if (!$ids) {
            $this->setMessage(Text::_('JGLOBAL_NO_ITEM_SELECTED'), 'warning');

            return;
        }

        $allowed = AdminSupport::isSuperUser() ? $ids : array_values(array_filter($ids, static fn ($id) => !AdminSupport::userIsSuper($id)));
        $skipped = \count($ids) - \count($allowed);

        if ($skipped) {
            AdminSupport::log('token_disable', 'user #' . implode(', #', array_diff($ids, $allowed)), 'refused', 'system', 'super_user');
            $this->app->enqueueMessage(Text::plural('COM_SITEMANAGER_MSG_N_TOKENS_SUPER', $skipped), 'warning');
        }

        $services = AdminSupport::services();
        $done     = (new AccessOverview($services->db(), $services->permissions()))->disableTokens($allowed);

        foreach ($done as $id => $username) {
            AdminSupport::log('token_disable', 'user #' . $id . ' (' . $username . ')');
        }

        if ($done) {
            $this->setMessage(Text::plural('COM_SITEMANAGER_MSG_N_TOKENS_DISABLED', \count($done)));
        } elseif ($allowed) {
            $this->setMessage(Text::_('COM_SITEMANAGER_MSG_TOKENS_ALREADY_OFF'), 'info');
        }
    }
}
