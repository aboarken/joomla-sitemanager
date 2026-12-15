<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;

/**
 * Who has access: the users whose groups give them at least one Site Manager permission, what that adds up to,
 * whether Joomla would accept their API token right now, and when they last used the API.
 *
 * Joomla counts a user as a member of every parent group too (a Manager is also Registered and Public), so a group's
 * permissions reach the users of all groups below it. The group tree is passed in, which keeps this class free of
 * Joomla's static helpers and testable.
 */
final class AccessOverview
{
    /** How many users the Dashboard lists before it says "and N more" */
    public const LIMIT = 25;

    /** @var array<string, array<string, mixed>>|null  The two token plugins, read once */
    private ?array $plugins = null;

    public function __construct(private readonly DatabaseInterface $db, private readonly Permissions $permissions)
    {
    }

    /**
     * Users (not blocked) with at least one permission, sorted by name.
     *
     * @param  array<int, int>         $parents  Every user group: id => parent id (0 for the root)
     * @param  callable(int): bool     $hasAcl   Whether a user has the Joomla permission to use the API
     * @param  callable(int): bool     $canLogin Whether Joomla lets a user log in to its web services (default: yes)
     *
     * @return array{users: list<array<string, mixed>>, total: int, blocked: int}
     */
    public function users(array $parents, callable $hasAcl, int $limit = self::LIMIT, ?callable $canLogin = null): array
    {
        $granting = $this->grantingGroups($parents);

        if (!$granting) {
            return ['users' => [], 'total' => 0, 'blocked' => 0];
        }

        $db   = $this->db;
        $rows = $db->setQuery(
            $db->createQuery()
                ->select('DISTINCT ' . implode(', ', $db->quoteName(['u.id', 'u.name', 'u.username', 'u.block'])))
                ->from($db->quoteName('#__users', 'u'))
                ->join('INNER', $db->quoteName('#__user_usergroup_map', 'm') . ' ON ' . $db->quoteName('m.user_id') . ' = ' . $db->quoteName('u.id'))
                ->where($db->quoteName('m.group_id') . ' IN (' . implode(',', array_map('intval', $granting)) . ')')
                ->order($db->quoteName('u.name') . ', ' . $db->quoteName('u.id'))
        )->loadAssocList();

        $active  = array_values(array_filter($rows, static fn ($r) => !(int) $r['block']));
        $blocked = \count($rows) - \count($active);
        $shown   = \array_slice($active, 0, max(0, $limit));
        $direct  = $this->directGroups(array_map(static fn ($r) => (int) $r['id'], $shown));
        $last    = $this->lastApiUse(array_map(static fn ($r) => (int) $r['id'], $shown));
        $users   = [];

        foreach ($shown as $r) {
            $id     = (int) $r['id'];
            $groups = self::withParents($direct[$id] ?? [], $parents);
            $access = $this->permissions->effective($groups);
            $write  = array_filter($access, static fn ($a) => $a['mode'] >= Features::WRITE);
            $via    = [];

            foreach ($access as $a) {
                $via += $a['groups'];
            }

            ksort($via);

            $users[] = [
                'id'       => $id,
                'name'     => (string) $r['name'],
                'username' => (string) $r['username'],
                'via'      => array_keys($via),
                'read'     => \count($access) - \count($write),
                'write'    => \count($write),
                // The position of every permission for this user (Off included), for the counts on the Dashboard
                'modes'    => array_map(static fn (string $key) => (int) ($access[$key]['mode'] ?? Features::OFF), Features::keys()),
                'critical' => (bool) array_filter(array_keys($write), [Features::class, 'isCritical']),
                'connect'  => $this->connectChecks($id, $groups, $hasAcl($id), $canLogin === null || $canLogin($id)),
                'lastUse'  => $last[$id] ?? null,
            ];
        }

        return ['users' => $users, 'total' => \count($active), 'blocked' => $blocked];
    }

    /**
     * What Joomla itself asks before a user's API token works: each check with true (fine) or false (missing).
     *
     * @param  list<int>  $groups  All groups of the user, parent groups included
     *
     * @param  bool       $login   Joomla's "Web Services Login" permission (Global Configuration)
     *
     * @return array{plugins: bool, token: bool, groups: bool, login: bool, acl: bool}
     */
    public function connectChecks(int $userId, array $groups, bool $acl, bool $login = true): array
    {
        $db   = $this->db;
        $rows = $db->setQuery(
            $db->createQuery()->select($db->quoteName(['profile_key', 'profile_value']))->from($db->quoteName('#__user_profiles'))
                ->where($db->quoteName('user_id') . ' = ' . $userId)
                ->where($db->quoteName('profile_key') . ' LIKE ' . $db->quote('joomlatoken.%'))
        )->loadAssocList('profile_key', 'profile_value');

        $plugins = $this->tokenPlugins();

        // The "User - Joomla API Token" plugin holds the groups that may use a token (default: Super Users only)
        $params  = json_decode((string) ($plugins['user']['params'] ?? ''), true);
        $allowed = \is_array($params) && \array_key_exists('allowedUserGroups', $params) ? array_map('intval', (array) $params['allowedUserGroups']) : [8];

        return [
            'plugins' => !empty($plugins['user']['enabled']) && !empty($plugins['api-authentication']['enabled']),
            'token'   => !empty($rows['joomlatoken.token']) && !empty($rows['joomlatoken.enabled']),
            'groups'  => !$allowed || (bool) array_intersect($groups, $allowed),
            'login'   => $login,
            'acl'     => $acl,
        ];
    }

    /**
     * Users (not blocked) of the given groups who have an active Joomla API token, sorted by username.
     *
     * Used for the Super User groups: such a token opens Joomla's own Web Services API with every right, whatever
     * the master switch says.
     *
     * @param  list<int>  $groupIds
     *
     * @return list<string>  usernames
     */
    public function usersWithActiveToken(array $groupIds): array
    {
        $groupIds = array_values(array_filter(array_map('intval', $groupIds)));

        if (!$groupIds) {
            return [];
        }

        $db   = $this->db;
        $rows = $db->setQuery(
            $db->createQuery()
                ->select('DISTINCT ' . implode(', ', $db->quoteName(['u.id', 'u.username'])))
                ->from($db->quoteName('#__users', 'u'))
                ->join('INNER', $db->quoteName('#__user_usergroup_map', 'm') . ' ON ' . $db->quoteName('m.user_id') . ' = ' . $db->quoteName('u.id'))
                ->where($db->quoteName('m.group_id') . ' IN (' . implode(',', $groupIds) . ')')
                ->where($db->quoteName('u.block') . ' = 0')
                ->order($db->quoteName('u.username'))
        )->loadAssocList();

        if (!$rows) {
            return [];
        }

        $profiles = [];

        foreach ($db->setQuery(
            $db->createQuery()->select($db->quoteName(['user_id', 'profile_key', 'profile_value']))->from($db->quoteName('#__user_profiles'))
                ->where($db->quoteName('user_id') . ' IN (' . implode(',', array_map(static fn ($r) => (int) $r['id'], $rows)) . ')')
                ->where($db->quoteName('profile_key') . ' LIKE ' . $db->quote('joomlatoken.%'))
        )->loadAssocList() as $p) {
            $profiles[(int) $p['user_id']][(string) $p['profile_key']] = (string) $p['profile_value'];
        }

        $out = [];

        foreach ($rows as $r) {
            $p = $profiles[(int) $r['id']] ?? [];

            if (!empty($p['joomlatoken.token']) && !empty($p['joomlatoken.enabled'])) {
                $out[] = (string) $r['username'];
            }
        }

        return $out;
    }

    /**
     * A group and all the groups above it.
     *
     * @param  list<int>         $groups
     * @param  array<int, int>   $parents
     *
     * @return list<int>
     */
    public static function withParents(array $groups, array $parents): array
    {
        $out = [];

        foreach ($groups as $g) {
            // The depth guard stops a broken tree (a group that is its own ancestor) from looping
            for ($depth = 0; $g > 0 && !isset($out[$g]) && $depth < 64; $depth++) {
                $out[$g] = $g;
                $g       = (int) ($parents[$g] ?? 0);
            }
        }

        sort($out);

        return array_values($out);
    }

    /**
     * Groups whose members get at least one permission: a group with a permission and every group below it.
     *
     * @param  array<int, int>  $parents
     *
     * @return list<int>
     */
    private function grantingGroups(array $parents): array
    {
        $with = array_values(array_filter(array_map('intval', array_keys($this->permissions->all())), fn ($g) => $this->permissions->hasAny([$g])));
        $out  = [];

        if (!$with) {
            return [];
        }

        foreach (array_keys($parents) as $g) {
            if (array_intersect(self::withParents([(int) $g], $parents), $with)) {
                $out[] = (int) $g;
            }
        }

        // Groups with permissions that are missing from the tree (deleted since) still count for their own members
        return array_values(array_unique(array_merge($out, $with)));
    }

    /**
     * @param  list<int>  $userIds
     *
     * @return array<int, list<int>>  user id => the groups they are directly in
     */
    private function directGroups(array $userIds): array
    {
        if (!$userIds) {
            return [];
        }

        $db  = $this->db;
        $out = [];

        foreach ($db->setQuery(
            $db->createQuery()->select($db->quoteName(['user_id', 'group_id']))->from($db->quoteName('#__user_usergroup_map'))
                ->where($db->quoteName('user_id') . ' IN (' . implode(',', array_map('intval', $userIds)) . ')')
        )->loadAssocList() as $r) {
            $out[(int) $r['user_id']][] = (int) $r['group_id'];
        }

        return $out;
    }

    /**
     * When each user last used the REST API or the MCP server (actions on the admin screens do not count).
     *
     * @param  list<int>  $userIds
     *
     * @return array<int, string>  user id => date and time (UTC)
     */
    private function lastApiUse(array $userIds): array
    {
        if (!$userIds) {
            return [];
        }

        $db = $this->db;

        return array_map('strval', $db->setQuery(
            $db->createQuery()->select([$db->quoteName('user_id'), 'MAX(' . $db->quoteName('created') . ') AS ' . $db->quoteName('last')])
                ->from($db->quoteName('#__sitemanager_log'))
                ->where($db->quoteName('user_id') . ' IN (' . implode(',', array_map('intval', $userIds)) . ')')
                ->where($db->quoteName('transport') . ' IN (' . $db->quote('rest') . ', ' . $db->quote('mcp') . ')')
                ->group($db->quoteName('user_id'))
        )->loadAssocList('user_id', 'last'));
    }

    /**
     * @return array<string, array{enabled: mixed, params: mixed}>  plugin folder => row
     */
    private function tokenPlugins(): array
    {
        if ($this->plugins === null) {
            $db            = $this->db;
            $this->plugins = $db->setQuery(
                $db->createQuery()->select($db->quoteName(['folder', 'enabled', 'params']))->from($db->quoteName('#__extensions'))
                    ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                    ->where($db->quoteName('element') . ' = ' . $db->quote('token'))
            )->loadAssocList('folder');
        }

        return $this->plugins;
    }
}
