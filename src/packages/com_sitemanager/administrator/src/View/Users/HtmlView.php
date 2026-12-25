<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\View\Users;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Admin\AdminSupport;
use Aboarken\Component\Sitemanager\Administrator\Service\AccessOverview;
use Aboarken\Component\Sitemanager\Administrator\View\SitemanagerView;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\CMS\Pagination\Pagination;

/**
 * Users with an active Joomla API token: whether it works, what it reaches in Site Manager, and a way to switch it off.
 */
class HtmlView extends SitemanagerView
{
    protected string $titleKey = 'USERS';

    /** @var list<array<string, mixed>>  See AccessOverview::tokenUsers() */
    public array $users = [];

    public ?Pagination $pagination = null;

    public string $search = '';

    /** @var array{on: bool, userPlugin: bool, groups: list<int>} */
    public array $rules = ['on' => true, 'userPlugin' => true, 'groups' => [8]];

    /** @var array<int, string>  group id => title */
    public array $groupTitles = [];

    /** @var array<int, true>  Users on this page who are Super Users */
    public array $super = [];

    public bool $isSuperUser = false;

    /** Id of Joomla's "User - Joomla API Token" plugin, for the link to it (0: not shown) */
    public int $userPluginId = 0;

    protected function prepare(): void
    {
        if (!$this->canSeeUsers) {
            return;
        }

        $app          = Factory::getApplication();
        $search       = $app->getUserStateFromRequest('com_sitemanager.users.search', 'search', '', 'string');
        $this->search = \is_scalar($search) ? mb_substr(trim((string) $search, " \f\n\r\t\v\0"), 0, 100) : '';
        $limit        = (int) $app->getUserStateFromRequest('com_sitemanager.users.limit', 'limit', 50, 'uint');
        $limit        = $limit > 0 ? min($limit, 200) : 50;
        $start        = $app->getInput()->getUint('limitstart', 0);

        $overview    = new AccessOverview($this->services->db(), $this->services->permissions());
        $this->rules = $overview->tokenRules();
        $found       = $overview->tokenUsers(AdminSupport::groupParents(), [AdminSupport::class, 'canUseApi'], [AdminSupport::class, 'canLoginApi'], $this->search, $limit, $start);

        $this->users       = $found['users'];
        $this->pagination  = new Pagination($found['total'], $start, $limit);
        $this->isSuperUser = AdminSupport::isSuperUser();

        foreach ($this->users as $u) {
            if (AdminSupport::userIsSuper($u['id'])) {
                $this->super[$u['id']] = true;
            }
        }

        foreach (UserGroupsHelper::getInstance()->getAll() as $g) {
            $this->groupTitles[(int) $g->id] = (string) $g->title;
        }

        if ($app->getIdentity()->authorise('core.edit', 'com_plugins')) {
            foreach (AdminSupport::tokenPlugins() as $p) {
                if ($p['folder'] === 'user') {
                    $this->userPluginId = $p['id'];
                }
            }
        }
    }

    protected function toolbar(): void
    {
        if ($this->canAdmin && $this->users) {
            $this->pageToolbar()->confirmButton('disable-tokens', 'COM_SITEMANAGER_USERS_DISABLE_SELECTED', 'users.disableTokens')
                ->message('COM_SITEMANAGER_USERS_DISABLE_CONFIRM')
                ->listCheck(true)
                ->icon('icon-times')
                ->buttonClass('btn btn-danger');
        }
    }
}
