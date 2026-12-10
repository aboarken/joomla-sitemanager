<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\View\Features;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\PermissionItems;
use Aboarken\Component\Sitemanager\Administrator\View\SitemanagerView;
use Joomla\CMS\Access\Access;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Permissions per user group: every Joomla user group is listed; the selected group's permissions are shown with
 * their position (Off / Read only / Read and write) and, where possible, the items they are limited to.
 */
class HtmlView extends SitemanagerView
{
    protected string $titleKey = 'FEATURES';

    /** @var list<array{id: int, title: string, level: int, on: int, critical: bool}> */
    public array $groups = [];

    /** The user group whose permissions are shown */
    public int $group = 0;

    /** @var array<string, array{mode: int, scope: ?list<string>}> */
    public array $permissions = [];

    /**
     * Items a scoped permission can be limited to: permission => [item key => label].
     *
     * @var array<string, array<string, string>>
     */
    public array $items = [];

    public array $builders = [];

    /** What was typed in "Check a user" */
    public string $check = '';

    /**
     * The checked user: id, name, username, groups (id => [title, inherited]) and access (see Permissions::effective).
     *
     * @var array<string, mixed>|null
     */
    public ?array $checked = null;

    /** @var array<int, string> group id => title */
    public array $groupTitles = [];

    protected function prepare(): void
    {
        $perms = $this->services->permissions();

        foreach (UserGroupsHelper::getInstance()->getAll() as $g) {
            $own = $perms->forGroup((int) $g->id);
            $on  = array_filter($own, static fn ($p) => $p['mode'] > Features::OFF);

            $this->groups[] = [
                'id'       => (int) $g->id,
                'title'    => (string) $g->title,
                'level'    => (int) $g->level,
                'on'       => \count($on),
                'critical' => (bool) array_filter(array_keys($on), [Features::class, 'isCritical']),
            ];
        }

        $ids         = array_column($this->groups, 'id');
        $asked       = Factory::getApplication()->getInput()->getInt('group', 0);
        $this->group = \in_array($asked, $ids, true) ? $asked : (\in_array(8, $ids, true) ? 8 : (int) ($ids[0] ?? 0));

        $this->permissions = $perms->forGroup($this->group);
        $this->items       = (new PermissionItems($this->services))->all();
        $this->builders    = array_keys($this->services->pageBuilders()->detected());

        foreach ($this->groups as $g) {
            $this->groupTitles[$g['id']] = $g['title'];
        }

        $this->check = trim((string) Factory::getApplication()->getInput()->getString('check', ''));

        if ($this->check !== '') {
            $this->checked = $this->checkUser($this->check);
        }
    }

    /**
     * Effective access of one user: the groups the API sees (inherited groups included) and what they give.
     *
     * @return array<string, mixed>|null  null when no such user
     */
    private function checkUser(string $who): ?array
    {
        $db    = $this->services->db();
        $query = $db->createQuery()->select($db->quoteName(['id', 'name', 'username', 'block']))->from($db->quoteName('#__users'));

        if (ctype_digit($who)) {
            $query->where($db->quoteName('id') . ' = ' . (int) $who);
        } else {
            $query->where($db->quoteName('username') . ' = ' . $db->quote($who));
        }

        $user = $db->setQuery($query, 0, 1)->loadAssoc();

        if (!$user) {
            return null;
        }

        $direct = array_map('intval', $db->setQuery(
            $db->createQuery()->select($db->quoteName('group_id'))->from($db->quoteName('#__user_usergroup_map'))
                ->where($db->quoteName('user_id') . ' = ' . (int) $user['id'])
        )->loadColumn());
        $all    = array_values(array_unique(array_map('intval', Access::getGroupsByUser((int) $user['id'], true))));
        $groups = [];

        foreach ($all as $g) {
            $groups[$g] = ['title' => $this->groupTitles[$g] ?? ('#' . $g), 'inherited' => !\in_array($g, $direct, true)];
        }

        return [
            'id'       => (int) $user['id'],
            'name'     => (string) $user['name'],
            'username' => (string) $user['username'],
            'blocked'  => (bool) $user['block'],
            'groups'   => $groups,
            'access'   => $this->services->permissions()->effective($all),
            'connect'  => $this->connectChecks((int) $user['id'], $all),
        ];
    }

    /**
     * What Joomla itself asks before a user's API token works: each check with true (fine) or false (missing).
     *
     * @param  list<int>  $groups  All groups of the user, inherited ones included
     *
     * @return array<string, bool>
     */
    private function connectChecks(int $userId, array $groups): array
    {
        $db   = $this->services->db();
        $rows = $db->setQuery(
            $db->createQuery()->select($db->quoteName(['profile_key', 'profile_value']))->from($db->quoteName('#__user_profiles'))
                ->where($db->quoteName('user_id') . ' = ' . $userId)
                ->where($db->quoteName('profile_key') . ' LIKE ' . $db->quote('joomlatoken.%'))
        )->loadAssocList('profile_key', 'profile_value');

        $plugins = $db->setQuery(
            $db->createQuery()->select($db->quoteName(['folder', 'enabled', 'params']))->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('token'))
        )->loadAssocList('folder');

        // The "User - Joomla API Token" plugin holds the groups that may use a token (default: Super Users only)
        $params  = json_decode((string) ($plugins['user']['params'] ?? ''), true);
        $allowed = \is_array($params) && \array_key_exists('allowedUserGroups', $params) ? array_map('intval', (array) $params['allowedUserGroups']) : [8];

        return [
            'plugins' => !empty($plugins['user']['enabled']) && !empty($plugins['api-authentication']['enabled']),
            'token'   => !empty($rows['joomlatoken.token']) && !empty($rows['joomlatoken.enabled']),
            'groups'  => !$allowed || (bool) array_intersect($groups, $allowed),
            'acl'     => Access::check($userId, 'core.admin') || Access::check($userId, 'core.api', 'com_sitemanager'),
        ];
    }

    protected function toolbar(): void
    {
        if ($this->canAdmin) {
            ToolbarHelper::apply('features.save');
        }
    }
}
