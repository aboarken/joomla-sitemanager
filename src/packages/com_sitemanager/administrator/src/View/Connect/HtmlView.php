<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\View\Connect;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Admin\AdminSupport;
use Aboarken\Component\Sitemanager\Administrator\Admin\AssistantAccount;
use Aboarken\Component\Sitemanager\Administrator\Controller\ConnectController;
use Aboarken\Component\Sitemanager\Administrator\View\SitemanagerView;
use Joomla\CMS\Factory;

/**
 * How to connect an AI client.
 */
class HtmlView extends SitemanagerView
{
    protected string $titleKey = 'CONNECT';

    protected string $icon = 'link';

    public array $urls = [];

    public array $plugins = [];

    public int $userId = 0;

    public string $site = '';

    /** What is in place for the AI assistant's account (see AssistantAccount::status()) */
    public array $assistant = [];

    /** Whether the master switch is on */
    public bool $master = false;

    /** Whether the AI assistant's group has at least one Site Manager permission */
    public bool $groupHasPermissions = false;

    /** A token that was just made, shown once: ['token' => ..., 'user' => ..., 'group' => ...] */
    public ?array $newToken = null;

    protected function prepare(): void
    {
        $this->urls    = AdminSupport::urls();
        $this->plugins = AdminSupport::tokenPlugins();
        $this->userId  = (int) Factory::getApplication()->getIdentity()->id;
        $this->site    = preg_replace('/[^a-z0-9-]+/', '-', strtolower((string) Factory::getApplication()->get('sitename', 'site'))) ?: 'site';

        try {
            $this->assistant = (new AssistantAccount($this->services->db(), $this->services->state()))->status();
        } catch (\Throwable) {
            $this->assistant = [];
        }

        $this->master              = $this->services->state()->isMasterOn();
        $this->groupHasPermissions = !empty($this->assistant['group']) && $this->services->permissions()->hasAny([(int) $this->assistant['group']]);

        // Shown once, and only for a few minutes after it was made
        $session = Factory::getApplication()->getSession();
        $token   = $session->get(ConnectController::TOKEN_KEY);
        $session->remove(ConnectController::TOKEN_KEY);

        if (\is_array($token) && (int) ($token['time'] ?? 0) > time() - 600) {
            $this->newToken = $token;
        }
    }
}
