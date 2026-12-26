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
use Aboarken\Component\Sitemanager\Administrator\Admin\AssistantAccount;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

/**
 * The Connect screen: set up the account an AI assistant connects with.
 */
class ConnectController extends BaseController
{
    /** Where the new token waits, in the session of the Super User who asked for it, to be shown once */
    public const TOKEN_KEY = 'com_sitemanager.assistant_token';

    public function setupAssistant(): void
    {
        $back = Route::_('index.php?option=com_sitemanager&view=connect', false) . '#sm-account';
        $this->setRedirect($back);

        if (!Session::checkToken()) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        // It creates a user, changes Joomla permissions and makes an API token: a Super User, who types the password
        if (!AdminSupport::isSuperUser()) {
            $this->setMessage(Text::_('COM_SITEMANAGER_MSG_SUPER_USER_REQUIRED'), 'error');
            AdminSupport::log('assistant_setup', '', 'refused', 'system', 'super_user');

            return;
        }

        if (AdminSupport::passwordLocked()) {
            $this->setMessage(Text::sprintf('COM_SITEMANAGER_MSG_PASSWORD_LOCKED', (int) (AdminSupport::PASSWORD_LOCK / 60)), 'error');

            return;
        }

        if (!AdminSupport::verifyPassword((string) $this->input->post->get('password', '', 'raw'))) {
            $this->setMessage(Text::_('COM_SITEMANAGER_ASSISTANT_PASSWORD'), 'error');
            AdminSupport::log('assistant_setup', '', 'refused', 'system', 'password');

            return;
        }

        $account = new AssistantAccount(AdminSupport::services()->db(), AdminSupport::services()->state());
        $before  = $account->status();
        // When everything is in place the button asks for a new token; otherwise it completes what is missing and
        // keeps a token that works
        $ready   = $before['group'] && $before['place'] && $before['user'] && $before['login'] && $before['plugin'] && $before['api'] && $before['token'] && $before['plugins_on'] && $before['no_login'];

        try {
            $done = $account->setUp((string) $this->app->get('secret'), (bool) $ready);
        } catch (\Throwable $e) {
            $key = str_starts_with($e->getMessage(), 'COM_SITEMANAGER_') ? $e->getMessage() : 'COM_SITEMANAGER_ASSISTANT_ERR_SAVE';
            $this->setMessage(Text::_($key), 'error');
            // The log keeps what went wrong (without server paths) for whoever looks into it
            AdminSupport::log('assistant_setup', '', 'error', 'system', $key === $e->getMessage() ? $key : mb_substr(\get_class($e) . ': ' . $e->getMessage(), 0, 250));

            return;
        }

        if ($done['token'] !== null) {
            $this->app->getSession()->set(self::TOKEN_KEY, ['token' => $done['token'], 'user' => $done['user'], 'group' => $done['group'], 'time' => time()]);
        }

        AdminSupport::log('assistant_setup', 'group #' . $done['group'] . ', user #' . $done['user'] . ($done['created'] ? ' (created: ' . implode(', ', $done['created']) . ')' : '') . ($done['moved'] ? ', group moved under Public' : '')
            . ($done['token'] !== null ? ', new API token' : ', token kept'));
        $this->setMessage(Text::_($done['token'] === null ? 'COM_SITEMANAGER_ASSISTANT_DONE_COMPLETED' : ($ready || $before['adopt'] ? 'COM_SITEMANAGER_ASSISTANT_DONE_TOKEN' : 'COM_SITEMANAGER_ASSISTANT_DONE')));
    }
}
