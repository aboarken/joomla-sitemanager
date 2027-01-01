<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\View\Features;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Admin\AdminSupport;
use Aboarken\Component\Sitemanager\Administrator\Service\AccessOverview;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\PermissionItems;
use Aboarken\Component\Sitemanager\Administrator\Service\Permissions;
use Aboarken\Component\Sitemanager\Administrator\Service\PermissionUsage;
use Aboarken\Component\Sitemanager\Administrator\View\SitemanagerView;
use Joomla\CMS\Access\Access;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Permissions per user group: every Joomla user group is listed; the selected group's permissions are shown with
 * their position (Off / Read / Write / Modify) and, where possible, the items they are limited to.
 */
class HtmlView extends SitemanagerView
{
    protected string $titleKey = 'FEATURES';

    protected string $icon = 'lock';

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

    /** @var array<string, array<string, string>>  permission => its actions (tool name => label) */
    public array $actions = [];

    /** @var array<string, array<string, int>>  permission => tool name => the position it needs at least */
    public array $actionLevels = [];

    /** Whether the chosen group keeps its permissions to its own members */
    public bool $ownOnly = false;

    /** @var array<int, string>  Public, Guest and Registered, when they have a permission and are on */
    public array $broad = [];

    /** @var array<string, array{lower: int, used: ?string}> */
    public array $suggestions = [];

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
                // The group's own switch, and until when it is on (0: no end)
                'switched' => $perms->isGroupOn((int) $g->id),
                'until'    => $perms->groupUntil((int) $g->id),
            ];
        }

        $ids         = array_column($this->groups, 'id');
        $asked       = Factory::getApplication()->getInput()->getInt('group', 0);
        $this->group = \in_array($asked, $ids, true) ? $asked : (\in_array(8, $ids, true) ? 8 : (int) ($ids[0] ?? 0));

        $this->permissions = $perms->forGroup($this->group);
        $lists             = new PermissionItems($this->services);
        $this->items       = $lists->all();
        $this->ownOnly     = $perms->isOwnOnly($this->group);

        // "Allowed actions": for the permissions whose "Limited to" is not a list of actions already
        foreach (Features::keys() as $key) {
            $actions = Permissions::kind($key) === 'actions' ? [] : $lists->actionsOf($key);

            if (\count($actions) > 1) {
                $this->actions[$key] = $actions;

                // The position each action needs at least: the list offers only what the chosen position allows
                foreach ($this->services->catalog()->byFeature()[$key] ?? [] as $def) {
                    $this->actionLevels[$key][$def->name] = $def->baseLevel();
                }
            }
        }

        // Groups that nearly every account is in: a permission there reaches far
        $users = ComponentHelper::getParams('com_users');
        $broad = array_unique([1, (int) $users->get('guest_usergroup', 9), (int) $users->get('new_usertype', 2)]);

        foreach ($this->groups as $g) {
            if (\in_array($g['id'], $broad, true) && $g['on'] > 0 && $g['switched']) {
                $this->broad[$g['id']] = $g['title'];
            }
        }

        // Permissions that were not used, or were only read, for thirty days
        $under = [$this->group];

        if (!$this->ownOnly) {
            foreach (UserGroupsHelper::getInstance()->getAll() as $g) {
                if (\in_array($this->group, array_map('intval', (array) ($g->path ?? [])), true)) {
                    $under[] = (int) $g->id;
                }
            }
        }

        $usage             = new PermissionUsage($this->services->db(), $this->services->catalog(), $this->services->state(), $this->services->settings()->logDays());
        $this->suggestions = $usage->suggestions($this->permissions, array_values(array_unique($under)), $perms->groupSince($this->group));
        $this->builders    = array_keys($this->services->pageBuilders()->detected());

        foreach ($this->groups as $g) {
            $this->groupTitles[$g['id']] = $g['title'];
        }

        $this->check = trim((string) Factory::getApplication()->getInput()->getString('check', ''), " \f\n\r\t\v\0");

        if ($this->check !== '' && $this->canSeeUsers) {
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
            'access'   => $this->services->permissions()->asMemberOf($direct, fn () => $this->services->permissions()->effective($all)),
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
        return (new AccessOverview($this->services->db(), $this->services->permissions()))
            ->connectChecks($userId, $groups, AdminSupport::canUseApi($userId), AdminSupport::canLoginApi($userId));
    }

    protected function toolbar(): void
    {
        if ($this->canAdmin) {
            ToolbarHelper::apply('features.save');
        }
    }
}
