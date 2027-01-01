<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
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

    /** @var array<int, true>|null  Read once: the users with an active token */
    private ?array $holders = null;

    /** @var array<int, true>|null  Read once: the token holders whose account Joomla refuses */
    private ?array $refused = null;

    public function __construct(private readonly DatabaseInterface $db, private readonly Permissions $permissions)
    {
    }

    /**
     * Users (not blocked) with at least one permission, sorted by name: those who can connect right now, and apart
     * from them those who have permissions but whom Joomla or Site Manager would refuse (no token, group not allowed...).
     *
     * @param  array<int, int>         $parents  Every user group: id => parent id (0 for the root)
     * @param  callable(int): bool     $hasAcl   Whether a user has the Joomla permission to use the API
     * @param  callable(int): bool     $canLogin Whether Joomla lets a user log in to its web services (default: yes)
     *
     * @return array{users: list<array<string, mixed>>, total: int, waiting: list<array<string, mixed>>, waitingTotal: int, blocked: int}
     */
    public function users(array $parents, callable $hasAcl, int $limit = self::LIMIT, ?callable $canLogin = null): array
    {
        $granting = $this->grantingGroups($parents);

        if (!$granting) {
            return ['users' => [], 'total' => 0, 'waiting' => [], 'waitingTotal' => 0, 'blocked' => 0];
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

        $active = array_values(array_filter($rows, static fn ($r) => !(int) $r['block']));
        $tokens = $this->tokenHolders();
        $ready  = [];
        $not    = [];
        $limit  = max(0, $limit);

        // Without an active token nobody can connect: only the token holders need the full check
        $direct = $this->directGroups(array_values(array_filter(array_map(static fn ($r) => (int) $r['id'], $active), static fn ($id) => isset($tokens[$id]))));

        foreach ($active as $r) {
            $id = (int) $r['id'];

            if (isset($tokens[$id]) && !\in_array(false, $this->connectChecks($id, self::withParents($direct[$id] ?? [], $parents), $hasAcl($id), $canLogin === null || $canLogin($id)), true)) {
                $ready[] = $r;
            } else {
                $not[] = $r;
            }
        }

        return [
            'users'        => $this->describe(\array_slice($ready, 0, $limit), $parents, $hasAcl, $canLogin),
            'total'        => \count($ready),
            'waiting'      => $this->describe(\array_slice($not, 0, $limit), $parents, $hasAcl, $canLogin),
            'waitingTotal' => \count($not),
            'blocked'      => \count($rows) - \count($active),
        ];
    }

    /**
     * Every user with an active Joomla API token, blocked ones included, sorted by name.
     *
     * @param  array<int, int>      $parents   Every user group: id => parent id (0 for the root)
     * @param  callable(int): bool  $hasAcl    Whether a user has the Joomla permission to use the API
     * @param  callable(int): bool  $canLogin  Whether Joomla lets a user log in to its web services
     * @param  string               $search    Part of a name or username
     *
     * @return array{users: list<array<string, mixed>>, total: int}
     */
    public function tokenUsers(array $parents, callable $hasAcl, callable $canLogin, string $search = '', int $limit = 50, int $start = 0): array
    {
        $ids = array_keys($this->tokenHolders());

        if (!$ids) {
            return ['users' => [], 'total' => 0];
        }

        $db   = $this->db;
        $rows = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'name', 'username', 'block']))
                ->from($db->quoteName('#__users'))
                ->where($db->quoteName('id') . ' IN (' . implode(',', $ids) . ')')
                ->order($db->quoteName('name') . ', ' . $db->quoteName('id'))
        )->loadAssocList();

        if ($search !== '') {
            $rows = array_values(array_filter($rows, static fn ($r) => mb_stripos((string) $r['name'], $search) !== false || mb_stripos((string) $r['username'], $search) !== false));
        }

        return ['users' => $this->describe(\array_slice($rows, max(0, $start), max(1, $limit)), $parents, $hasAcl, $canLogin), 'total' => \count($rows)];
    }

    /**
     * Switch off the active API tokens of these users. The token itself is kept, as Joomla does on the user's profile.
     *
     * @param  list<int>  $userIds
     *
     * @return array<int, string>  the users whose token was active and is now off: id => username
     */
    public function disableTokens(array $userIds): array
    {
        $ids = array_values(array_intersect(array_map('intval', $userIds), array_keys($this->tokenHolders())));

        if (!$ids) {
            return [];
        }

        $db    = $this->db;
        $names = $db->setQuery(
            $db->createQuery()->select($db->quoteName(['id', 'username']))->from($db->quoteName('#__users'))
                ->where($db->quoteName('id') . ' IN (' . implode(',', $ids) . ')')
        )->loadAssocList('id', 'username');

        $db->setQuery(
            $db->createQuery()->update($db->quoteName('#__user_profiles'))
                ->set($db->quoteName('profile_value') . ' = ' . $db->quote('0'))
                ->where($db->quoteName('profile_key') . ' = ' . $db->quote('joomlatoken.enabled'))
                ->where($db->quoteName('user_id') . ' IN (' . implode(',', $ids) . ')')
        )->execute();
        $this->holders = null;
        $this->refused = null;

        return array_map('strval', $names);
    }

    /**
     * Whose tokens Joomla accepts, as its "API Authentication - Joomla Token" plugin decides it.
     *
     * That plugin reads the allowed groups from the "User - Joomla API Token" plugin. No list saved there, or that
     * plugin switched off, means its default: Super Users. An empty list means every group.
     *
     * @return array{on: bool, userPlugin: bool, groups: list<int>}  groups: empty for every group
     */
    public function tokenRules(): array
    {
        $plugins = $this->tokenPlugins();
        $user    = !empty($plugins['user']['enabled']);
        $params  = $user ? json_decode((string) ($plugins['user']['params'] ?? ''), true) : null;
        $groups  = [8];

        if (\is_array($params) && \array_key_exists('allowedUserGroups', $params)) {
            $groups = empty($params['allowedUserGroups']) ? [] : array_values(array_map('intval', (array) $params['allowedUserGroups']));
        }

        return ['on' => !empty($plugins['api-authentication']['enabled']), 'userPlugin' => $user, 'groups' => $groups];
    }

    /**
     * @param  list<array<string, mixed>>  $rows  id, name, username and block of each user
     * @param  array<int, int>             $parents
     *
     * @return list<array<string, mixed>>
     */
    private function describe(array $rows, array $parents, callable $hasAcl, ?callable $canLogin): array
    {
        $ids    = array_map(static fn ($r) => (int) $r['id'], $rows);
        $direct = $this->directGroups($ids);
        $last   = $this->lastApiUse($ids);
        $users  = [];

        foreach ($rows as $r) {
            $id     = (int) $r['id'];
            $groups = self::withParents($direct[$id] ?? [], $parents);
            $access = $this->permissions->asMemberOf($direct[$id] ?? [], fn () => $this->permissions->effective($groups));
            $write  = array_filter($access, static fn ($a) => $a['mode'] >= Features::WRITE);
            $via    = [];

            foreach ($access as $a) {
                $via += $a['groups'];
            }

            ksort($via);
            $own = $direct[$id] ?? [];
            sort($own);

            $users[] = [
                'id'       => $id,
                'name'     => (string) $r['name'],
                'username' => (string) $r['username'],
                'blocked'  => (bool) $r['block'],
                'groups'   => $own,
                'via'      => array_keys($via),
                'read'     => \count($access) - \count($write),
                'write'    => \count($write),
                // The position of every permission for this user (Off included), for the counts on the screens
                'modes'    => array_map(static fn (string $key) => (int) ($access[$key]['mode'] ?? Features::OFF), Features::keys()),
                'critical' => (bool) array_filter(array_keys($write), [Features::class, 'isCritical']),
                'connect'  => $this->connectChecks($id, $groups, $hasAcl($id), $canLogin === null || $canLogin($id)),
                'lastUse'  => $last[$id] ?? null,
            ];
        }

        return $users;
    }

    /**
     * What Joomla itself asks before a user's API token works: each check with true (fine) or false (missing).
     *
     * @param  list<int>  $groups  All groups of the user, parent groups included
     *
     * @param  bool       $login   Joomla's "Web Services Login" permission (Global Configuration)
     *
     * @return array{account: bool, plugins: bool, token: bool, groups: bool, login: bool, acl: bool}
     */
    public function connectChecks(int $userId, array $groups, bool $acl, bool $login = true): array
    {
        $holders = $this->tokenHolders();
        $rules   = $this->tokenRules();

        return [
            // Joomla refuses the token of an account that is blocked, not activated or must reset its password
            'account' => !isset($this->refusedAccounts()[$userId]),
            'plugins' => $rules['on'],
            'token'   => isset($holders[$userId]),
            'groups'  => !$rules['groups'] || (bool) array_intersect($groups, $rules['groups']),
            'login'   => $login,
            'acl'     => $acl,
        ];
    }

    /**
     * Users of the given groups whose Joomla API token works: active, and accepted by Joomla's token plugins.
     *
     * Used for the Super User groups: such a token opens Joomla's own Web Services API with every right, whatever
     * the master switch says.
     *
     * @param  list<int>        $groupIds
     * @param  array<int, int>  $parents   Every user group: id => parent id (0 for the root)
     *
     * @return list<string>  usernames, sorted
     */
    public function usersWithWorkingToken(array $groupIds, array $parents = []): array
    {
        $groupIds = array_map('intval', $groupIds);
        $holders  = $this->tokenHolders();
        $out      = [];

        foreach ($this->directGroups(array_keys($holders)) as $id => $groups) {
            if (!array_intersect($groups, $groupIds)) {
                continue;
            }

            $c = $this->connectChecks($id, self::withParents($groups, $parents), true);

            if ($c['account'] && $c['plugins'] && $c['groups']) {
                $out[] = $id;
            }
        }

        if (!$out) {
            return [];
        }

        $db = $this->db;

        return array_map('strval', $db->setQuery(
            $db->createQuery()->select($db->quoteName('username'))->from($db->quoteName('#__users'))
                ->where($db->quoteName('id') . ' IN (' . implode(',', $out) . ')')
                ->order($db->quoteName('username'))
        )->loadColumn());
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

        foreach (
            $db->setQuery(
                $db->createQuery()->select($db->quoteName(['user_id', 'group_id']))->from($db->quoteName('#__user_usergroup_map'))
                ->where($db->quoteName('user_id') . ' IN (' . implode(',', array_map('intval', $userIds)) . ')')
            )->loadAssocList() as $r
        ) {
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
     * The users with an active Joomla API token.
     *
     * @return array<int, true>  user id => true
     */
    private function tokenHolders(): array
    {
        if ($this->holders !== null) {
            return $this->holders;
        }

        $db  = $this->db;
        $all = [];

        foreach (
            $db->setQuery(
                $db->createQuery()->select($db->quoteName(['user_id', 'profile_key', 'profile_value']))->from($db->quoteName('#__user_profiles'))
                ->where($db->quoteName('profile_key') . ' IN (' . $db->quote('joomlatoken.token') . ', ' . $db->quote('joomlatoken.enabled') . ')')
            )->loadAssocList() as $r
        ) {
            if (!empty($r['profile_value'])) {
                $all[(int) $r['user_id']][(string) $r['profile_key']] = true;
            }
        }

        return $this->holders = array_map(static fn () => true, array_filter($all, static fn ($keys) => \count($keys) === 2));
    }

    /**
     * Token holders whose account Joomla refuses: blocked, not activated yet, or a password reset is required.
     *
     * @return array<int, true>  user id => true
     */
    private function refusedAccounts(): array
    {
        if ($this->refused !== null) {
            return $this->refused;
        }

        $ids = array_keys($this->tokenHolders());

        if (!$ids) {
            return $this->refused = [];
        }

        $db  = $this->db;
        $out = [];

        foreach (
            $db->setQuery(
                $db->createQuery()->select($db->quoteName(['id', 'block', 'activation', 'requireReset']))->from($db->quoteName('#__users'))
                ->where($db->quoteName('id') . ' IN (' . implode(',', $ids) . ')')
            )->loadAssocList() as $r
        ) {
            // As Joomla tests it: "0" (which its installer stores for the first Super User) counts as activated
            if ((int) $r['block'] || !empty(trim((string) $r['activation'], " \f\n\r\t\v\0")) || (int) $r['requireReset']) {
                $out[(int) $r['id']] = true;
            }
        }

        return $this->refused = $out;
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
