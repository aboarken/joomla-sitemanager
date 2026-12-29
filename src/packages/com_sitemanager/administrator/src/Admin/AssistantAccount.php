<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Admin;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Service\StateStore;
use Joomla\CMS\Access\Access;
use Joomla\CMS\Factory;
use Joomla\CMS\Table\Asset;
use Joomla\CMS\Table\User as UserTable;
use Joomla\CMS\Table\Usergroup as UsergroupTable;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\UserHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * The account an AI assistant connects with, set up in one go:
 *
 * 1. the user group "AI Assistant" directly under Public: it inherits no rights from Joomla, what it may do comes
 *    from Site Manager only (a group that an earlier version put under Manager is moved);
 * 2. the user "ai" in that group only, with a long random password nobody needs (no mail is sent to it);
 * 3. "Web Services Login" for the group (Global Configuration);
 * 4. the group allowed in the "User - Joomla API Token" plugin, and both token plugins on;
 * 5. "Use the Site Manager API and MCP server" for the group, on Site Manager only;
 * 6. a new API token for the user, shown once (kept as it is when only something else was missing).
 *
 * Site Manager's own permissions for the group are left as they are (all Off for a new group): they are set on the
 * Permissions screen, and they also stand in for Joomla's rights to create, edit, publish and delete during the
 * assistant's requests (see JoomlaRights), so Joomla's permission screens are never needed. Nothing else is changed:
 * no other group, user or setting.
 */
final class AssistantAccount
{
    public const GROUP_TITLE = 'AI Assistant';

    public const USERNAME = 'ai';

    /** Where versions before 1.4.0 put the group */
    public const OLD_PARENT_TITLE = 'Manager';

    /** Site Manager state keys: the group and user the setup made or took over, so they are never taken over twice */
    public const STATE_GROUP = 'assistant_group';
    public const STATE_USER  = 'assistant_user';

    /**
     * Set once an update has looked at the group's place, so a group an administrator moves back later stays there:
     * 1 by version 1.4.0, 2 since 1.4.1 (which also keeps what the group had through Manager)
     */
    public const STATE_MOVED = 'assistant_moved';

    public function __construct(private readonly DatabaseInterface $db, private readonly ?StateStore $state = null)
    {
    }

    /**
     * What is in place now.
     *
     * @return array{group: ?int, user: ?int, parent: ?int, place: bool, login: bool, plugin: bool, api: bool, token: bool, plugins_on: bool, adopt: bool, no_login: bool}
     */
    public function status(): array
    {
        $group  = $this->groupId();
        $user   = $this->userId();
        $parent = $this->parentId();

        return [
            'group'      => $group,
            'user'       => $user,
            'parent'     => $parent,
            // Directly under Public: nothing is inherited from Joomla
            'place'      => $group !== null && $parent !== null && $this->parentOf($group) === $parent,
            'login'      => $group !== null && $this->ruleAllows(1, 'core.login.api', $group),
            'plugin'     => $group !== null && \in_array($group, $this->tokenPluginGroups(), true),
            'api'        => $group !== null && ($id = $this->componentAssetId()) !== null && $this->ruleAllows($id, 'core.api', $group),
            'token'      => $user !== null && $this->hasActiveToken($user),
            'plugins_on' => $this->tokenPluginsEnabled(),
            // The account signs in with its token only: never to the administrator or the site
            // A user "ai" that Site Manager has not set up itself gets a new password and token when the setup runs
            'adopt'      => $user !== null && $this->ownUser() !== $user,
            'no_login'   => $group !== null && $this->ruleIs(1, 'core.login.admin', $group, 0) && $this->ruleIs(1, 'core.login.site', $group, 0),
        ];
    }

    /**
     * Set everything up (or complete what is missing).
     *
     * @param  bool  $newToken  Make a new token even when the user has an active one (the old one stops working)
     *
     * @return array{group: int, user: int, token: ?string, created: list<string>, moved: bool}
     *
     * @throws \RuntimeException  with a language key, when something on the site stands in the way
     */
    public function setUp(string $siteSecret, bool $newToken = true): array
    {
        $created = [];
        $parent  = $this->parentId();

        if ($parent === null) {
            throw new \RuntimeException('COM_SITEMANAGER_ASSISTANT_ERR_NO_PUBLIC');
        }

        // Everything that would stop the setup is checked before anything is changed
        $group = $this->groupId();
        $user  = $this->userId();

        // A user called "ai" that is also in other groups (or not in ours) was not made here: it is left alone
        if ($user !== null && ($group === null || $this->groupsOf($user) !== [$group])) {
            throw new \RuntimeException('COM_SITEMANAGER_ASSISTANT_ERR_USER_TAKEN');
        }

        // A group with Super User rights would make the account a Super User
        if ($group !== null && Access::checkGroup($group, 'core.admin')) {
            throw new \RuntimeException('COM_SITEMANAGER_ASSISTANT_ERR_GROUP_SUPER');
        }

        if ($this->componentAssetId() === null) {
            throw new \RuntimeException('COM_SITEMANAGER_ASSISTANT_ERR_NO_ASSET');
        }

        // A group of that name that Site Manager did not make, or that has grown other members or groups under it,
        // is someone else's: taking it over would hand them the assistant's access
        if (
            $group !== null && ($this->hasChildGroups($group) || $this->hasOtherMembers($group, $user)
            || ($this->ownGroup() !== null && $this->ownGroup() !== $group))
        ) {
            throw new \RuntimeException('COM_SITEMANAGER_ASSISTANT_ERR_GROUP_TAKEN');
        }

        // A user "ai" that Site Manager did not make may have a password, an address or a token someone knows:
        // it gets a new random password and a new token
        $adoptUser = $user !== null && $this->ownUser() !== $user;

        // 1. The group. One that is not directly under Public is moved there: it keeps its id, its member and every
        // setting made for it, and loses only what it inherited from Joomla's Manager group
        $moved = false;

        if ($group === null) {
            $group     = $this->saveGroup($parent);
            $created[] = 'group';
        } elseif ($this->parentOf($group) !== $parent) {
            $this->saveGroup($parent, $group);
            $moved = true;
        }

        // 4. The token plugin first: a user saved in a group it does not allow gets no token
        $this->allowInTokenPlugin($group);
        $this->enableTokenPlugins();

        // 2. The user
        if ($user === null) {
            $user      = $this->createUser($group);
            $created[] = 'user';
        } elseif ($adoptUser) {
            $this->resetPassword($user);
            $newToken = true;
        }

        $this->state?->set(self::STATE_GROUP, $group);
        $this->state?->set(self::STATE_USER, $user);

        // The account signs in with its token only: never to the administrator or the site
        $this->setRule(1, 'core.login.admin', $group, 0);
        $this->setRule(1, 'core.login.site', $group, 0);

        // 3. and 5. The two Joomla permissions
        $this->setRule(1, 'core.login.api', $group, 1);
        $asset = $this->componentAssetId();

        if ($asset === null) {
            throw new \RuntimeException('COM_SITEMANAGER_ASSISTANT_ERR_NO_ASSET');
        }

        $this->setRule($asset, 'core.api', $group, 1);

        // 6. A new token (the one shown before stops working), unless only something else had to be completed.
        // An account that was blocked (by hand, or when Site Manager was uninstalled) gets one too, and works again.
        if ($this->isBlocked($user)) {
            $newToken = true;
            $this->unblock($user);
        }

        $token = $newToken || !$this->hasActiveToken($user) ? $this->newToken($user, $siteSecret) : null;

        return ['group' => $group, 'user' => $user, 'token' => $token, 'created' => $created, 'moved' => $moved];
    }

    /**
     * During an update: move the group that an earlier version put under Manager to Public, once.
     *
     * Only the assistant's own group: one with other members or with groups under it is left as it is, because those
     * would lose what they inherit from Manager. The group keeps its id, its member, its token and every setting. What
     * it needs to connect and had only through Manager is set on the group itself.
     *
     * Version 1.4.0 moved the group without that last step: such a group gets back what Manager still allows.
     *
     * @return array{group: ?int, moved: bool, kept: list<string>}
     */
    public function migrate(): array
    {
        $done = ['group' => null, 'moved' => false, 'kept' => []];
        $step = $this->state?->getInt(self::STATE_MOVED) ?? 2;

        if ($step >= 2) {
            return $done;
        }

        $parent = $this->parentId();
        $group  = $this->groupId();

        if ($group !== null && $parent !== null && !Access::checkGroup($group, 'core.admin')) {
            if ($step === 1) {
                $old = $this->oldParentId();

                if ($old !== null && $this->parentOf($group) === $parent && $this->movedByUpdate($group)) {
                    $done['kept']  = $this->keepAccess($group, $this->accessOf($old));
                    $done['group'] = $done['kept'] ? $group : null;
                }
            } elseif (
                $this->parentOf($group) !== $parent && !$this->hasChildGroups($group) && !$this->hasOtherMembers($group, $this->userId())
                && ($this->userId() === null || array_map('intval', $this->groupsOf((int) $this->userId())) === [$group])
            ) {
                $access = $this->accessOf($group);
                $done   = ['group' => $this->saveGroup($parent, $group), 'moved' => true, 'kept' => $this->keepAccess($group, $access)];
            }
        }

        $this->state->set(self::STATE_MOVED, 2);

        return $done;
    }

    /**
     * What a group needs to connect, its own or inherited.
     *
     * @return array{login: bool, api: bool, plugin: bool}
     */
    private function accessOf(int $group): array
    {
        $path = [];

        for ($g = $group; $g !== null && $g > 0 && !\in_array($g, $path, true); $g = $this->parentOf($g)) {
            $path[] = $g;
        }

        return [
            'login'  => (bool) Access::checkGroup($group, 'core.login.api'),
            'api'    => (bool) Access::checkGroup($group, 'core.api', 'com_sitemanager'),
            'plugin' => (bool) array_intersect($path, $this->tokenPluginGroups()),
        ];
    }

    /**
     * Set on the group itself what it had through Manager. A right that is denied to the group stays denied.
     *
     * @param  array{login: bool, api: bool, plugin: bool}  $had
     *
     * @return list<string>  what had to be set
     */
    private function keepAccess(int $group, array $had): array
    {
        // Read from the tables: Joomla's own check still knows the group's old place for the rest of this request
        $asset = $this->componentAssetId();
        $kept  = [];

        if ($had['login'] && !$this->ruleAllows(1, 'core.login.api', $group) && !$this->ruleIs(1, 'core.login.api', $group, 0)) {
            $this->setRule(1, 'core.login.api', $group, 1);
            $kept[] = 'login';
        }

        // Only for Site Manager: "Access Web Services" for the whole site would open Joomla's own API
        if ($had['api'] && $asset !== null && !$this->ruleAllows($asset, 'core.api', $group) && !$this->ruleIs($asset, 'core.api', $group, 0)) {
            $this->setRule($asset, 'core.api', $group, 1);
            $kept[] = 'api';
        }

        if ($had['plugin'] && !\in_array($group, $this->tokenPluginGroups(), true)) {
            $this->allowInTokenPlugin($group);
            $kept[] = 'plugin';
        }

        return $kept;
    }

    /** Whether the update to 1.4.0 moved this group (it wrote that to the log) */
    private function movedByUpdate(int $group): bool
    {
        $db     = $this->db;
        $target = 'group #' . $group . ',%';

        return (int) $db->setQuery(
            $db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__sitemanager_log'))
                ->where($db->quoteName('action') . ' = ' . $db->quote('assistant_group_moved'))
                ->where($db->quoteName('target') . ' LIKE :target')->bind(':target', $target)
        )->loadResult() > 0;
    }

    /**
     * The token as Joomla shows it in the user's profile, for a seed: base64("sha256:<user id>:<hmac>").
     */
    public static function tokenFor(int $userId, string $seed, string $siteSecret): string
    {
        $hmac = hash_hmac('sha256', (string) base64_decode($seed, true), $siteSecret);

        return base64_encode('sha256:' . $userId . ':' . $hmac);
    }

    // ------------------------------------------------------------------ finding

    /**
     * The group "AI Assistant" directly under Public, or under Manager, where earlier versions made it. The one the
     * setup made comes first. A group of that name anywhere else is someone else's.
     */
    public function groupId(): ?int
    {
        $places = array_values(array_filter([$this->parentId(), $this->oldParentId()]));

        if (!$places) {
            return null;
        }

        $db    = $this->db;
        $title = self::GROUP_TITLE;
        $rows  = $db->setQuery(
            $db->createQuery()->select($db->quoteName(['id', 'parent_id']))->from($db->quoteName('#__usergroups'))
                ->where($db->quoteName('title') . ' = :title')->bind(':title', $title)
                ->where($db->quoteName('parent_id') . ' IN (' . implode(', ', $places) . ')')
                ->order($db->quoteName('id'))
        )->loadAssocList('id', 'parent_id');

        $own = $this->ownGroup();

        if ($own !== null && isset($rows[$own])) {
            return $own;
        }

        foreach ($places as $place) {
            foreach ($rows as $id => $parent) {
                if ((int) $parent === $place) {
                    return (int) $id;
                }
            }
        }

        return null;
    }

    public function userId(): ?int
    {
        $db   = $this->db;
        $name = self::USERNAME;
        $id   = $db->setQuery(
            $db->createQuery()->select($db->quoteName('id'))->from($db->quoteName('#__users'))
                ->where($db->quoteName('username') . ' = :name')->bind(':name', $name),
            0,
            1
        )->loadResult();

        return $id ? (int) $id : null;
    }

    /**
     * Joomla's "Public" group, the one at the top of the tree (whatever it is called on this site).
     */
    private function parentId(): ?int
    {
        $db = $this->db;
        $id = (int) $db->setQuery(
            $db->createQuery()->select($db->quoteName('id'))->from($db->quoteName('#__usergroups'))
                ->where($db->quoteName('parent_id') . ' = 0')->order($db->quoteName('id')),
            0,
            1
        )->loadResult();

        // Under a group with Super User rights the account would be a Super User
        return $id > 0 && !Access::checkGroup($id, 'core.admin') ? $id : null;
    }

    /**
     * Joomla's "Manager" group: by its title, or the group Joomla installs it as (id 6) when it was renamed.
     */
    private function oldParentId(): ?int
    {
        $db    = $this->db;
        $title = self::OLD_PARENT_TITLE;
        $id    = (int) $db->setQuery(
            $db->createQuery()->select($db->quoteName('id'))->from($db->quoteName('#__usergroups'))
                ->where($db->quoteName('title') . ' = :title')->bind(':title', $title)
                ->order($db->quoteName('id')),
            0,
            1
        )->loadResult();

        return $id ?: ($this->parentOf(6) !== null ? 6 : null);
    }

    private function parentOf(int $group): ?int
    {
        $db = $this->db;
        $id = $db->setQuery(
            $db->createQuery()->select($db->quoteName('parent_id'))->from($db->quoteName('#__usergroups'))->where($db->quoteName('id') . ' = ' . $group)
        )->loadResult();

        return $id === null ? null : (int) $id;
    }

    /**
     * @return list<int>
     */
    private function groupsOf(int $userId): array
    {
        $db  = $this->db;
        $ids = array_map('intval', $db->setQuery(
            $db->createQuery()->select($db->quoteName('group_id'))->from($db->quoteName('#__user_usergroup_map'))
                ->where($db->quoteName('user_id') . ' = ' . $userId)
        )->loadColumn());
        sort($ids);

        return $ids;
    }

    private function componentAssetId(): ?int
    {
        $db = $this->db;
        $id = $db->setQuery(
            $db->createQuery()->select($db->quoteName('id'))->from($db->quoteName('#__assets'))
                ->where($db->quoteName('name') . ' = ' . $db->quote('com_sitemanager'))
        )->loadResult();

        return $id ? (int) $id : null;
    }

    private function hasActiveToken(int $userId): bool
    {
        $db   = $this->db;
        $rows = $db->setQuery(
            $db->createQuery()->select($db->quoteName(['profile_key', 'profile_value']))->from($db->quoteName('#__user_profiles'))
                ->where($db->quoteName('user_id') . ' = ' . $userId)
                ->where($db->quoteName('profile_key') . ' LIKE ' . $db->quote('joomlatoken.%'))
        )->loadAssocList('profile_key', 'profile_value');

        // A blocked account cannot use its token: Joomla refuses it
        return !empty($rows['joomlatoken.token']) && !empty($rows['joomlatoken.enabled']) && !$this->isBlocked($userId);
    }

    private function isBlocked(int $userId): bool
    {
        $db = $this->db;

        return (int) $db->setQuery(
            $db->createQuery()->select($db->quoteName('block'))->from($db->quoteName('#__users'))
                ->where($db->quoteName('id') . ' = ' . $userId)
        )->loadResult() !== 0;
    }

    private function unblock(int $userId): void
    {
        $db = $this->db;

        $db->setQuery(
            $db->createQuery()->update($db->quoteName('#__users'))->set($db->quoteName('block') . ' = 0')
                ->where($db->quoteName('id') . ' = ' . $userId)
        )->execute();
    }

    // ------------------------------------------------------------------ rules

    private function ruleAllows(int $assetId, string $action, int $group): bool
    {
        $rules = json_decode((string) $this->db->setQuery(
            $this->db->createQuery()->select($this->db->quoteName('rules'))->from($this->db->quoteName('#__assets'))
                ->where($this->db->quoteName('id') . ' = ' . $assetId)
        )->loadResult(), true);

        return \is_array($rules) && (int) ($rules[$action][(string) $group] ?? 0) === 1;
    }

    /** Whether one action is set explicitly to $value (1 allowed, 0 denied) for one group on one asset */
    private function ruleIs(int $assetId, string $action, int $group, int $value): bool
    {
        $rules = json_decode((string) $this->db->setQuery(
            $this->db->createQuery()->select($this->db->quoteName('rules'))->from($this->db->quoteName('#__assets'))
                ->where($this->db->quoteName('id') . ' = ' . $assetId)
        )->loadResult(), true);

        return \is_array($rules) && \is_array($rules[$action] ?? null) && \array_key_exists((string) $group, $rules[$action])
            && (int) $rules[$action][(string) $group] === $value;
    }

    /**
     * Set one action for one group on one asset (1 allowed, 0 denied), keeping every other rule as it is.
     */
    private function setRule(int $assetId, string $action, int $group, int $value): void
    {
        $table = new Asset($this->db);

        if (!$table->load($assetId)) {
            throw new \RuntimeException('COM_SITEMANAGER_ASSISTANT_ERR_NO_ASSET');
        }

        $rules = json_decode((string) $table->rules, true);
        $rules = \is_array($rules) ? $rules : [];

        if (\is_array($rules[$action] ?? null) && \array_key_exists((string) $group, $rules[$action]) && (int) $rules[$action][(string) $group] === $value) {
            return;
        }

        $rules[$action]                  = \is_array($rules[$action] ?? null) ? $rules[$action] : [];
        $rules[$action][(string) $group] = $value;
        $table->rules                    = (string) json_encode($rules);

        if (!$table->store()) {
            throw new \RuntimeException('COM_SITEMANAGER_ASSISTANT_ERR_SAVE');
        }

        // Joomla keeps the rules in memory for the rest of the request
        Access::clearStatics();
    }

    // ------------------------------------------------------------------ token plugins

    /**
     * @return list<int>
     */
    private function tokenPluginGroups(): array
    {
        $params = json_decode((string) $this->pluginParams(), true);

        if (!\is_array($params) || !\array_key_exists('allowedUserGroups', $params)) {
            // Joomla's default: Super Users only
            return [8];
        }

        return array_map('intval', (array) $params['allowedUserGroups']);
    }

    private function pluginParams(): string
    {
        $db = $this->db;

        return (string) $db->setQuery(
            $db->createQuery()->select($db->quoteName('params'))->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('folder') . ' = ' . $db->quote('user'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('token'))
        )->loadResult();
    }

    private function allowInTokenPlugin(int $group): void
    {
        $params = json_decode($this->pluginParams(), true);
        $params = \is_array($params) ? $params : [];
        $groups = $this->tokenPluginGroups();

        // An empty list means "every group" to the plugin: adding one would shut all the others out
        if (\array_key_exists('allowedUserGroups', $params) && (array) $params['allowedUserGroups'] === []) {
            return;
        }

        if (\in_array($group, $groups, true)) {
            return;
        }

        $groups[]                  = $group;
        $params['allowedUserGroups'] = array_map('strval', $groups);
        $db                        = $this->db;
        $json                      = (string) json_encode($params);

        $db->setQuery(
            $db->createQuery()->update($db->quoteName('#__extensions'))->set($db->quoteName('params') . ' = :params')
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('folder') . ' = ' . $db->quote('user'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('token'))
                ->bind(':params', $json)
        )->execute();
    }

    private function tokenPluginsEnabled(): bool
    {
        $db = $this->db;

        return (int) $db->setQuery(
            $db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('token'))
                ->where($db->quoteName('folder') . ' IN (' . $db->quote('user') . ', ' . $db->quote('api-authentication') . ')')
                ->where($db->quoteName('enabled') . ' = 1')
        )->loadResult() === 2;
    }

    private function enableTokenPlugins(): void
    {
        $db = $this->db;
        $db->setQuery(
            $db->createQuery()->update($db->quoteName('#__extensions'))->set($db->quoteName('enabled') . ' = 1')
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('token'))
                ->where($db->quoteName('folder') . ' IN (' . $db->quote('user') . ', ' . $db->quote('api-authentication') . ')')
        )->execute();
    }

    // ------------------------------------------------------------------ taking over

    private function ownGroup(): ?int
    {
        $id = $this->state?->getInt(self::STATE_GROUP) ?? 0;

        return $id > 0 ? $id : null;
    }

    private function ownUser(): ?int
    {
        $id = $this->state?->getInt(self::STATE_USER) ?? 0;

        return $id > 0 ? $id : null;
    }

    private function hasChildGroups(int $group): bool
    {
        $db = $this->db;

        return (int) $db->setQuery(
            $db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__usergroups'))->where($db->quoteName('parent_id') . ' = ' . $group)
        )->loadResult() > 0;
    }

    private function hasOtherMembers(int $group, ?int $user): bool
    {
        $db = $this->db;

        return (int) $db->setQuery(
            $db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__user_usergroup_map'))
                ->where($db->quoteName('group_id') . ' = ' . $group)->where($db->quoteName('user_id') . ' <> ' . (int) $user)
        )->loadResult() > 0;
    }

    /** A long random password nobody knows (the account uses its token only); a password reset it asked for is cleared */
    private function resetPassword(int $userId): void
    {
        $hash = UserHelper::hashPassword(rtrim(strtr(base64_encode(random_bytes(36)), '+/', '-_'), '=') . 'A1!');
        $db   = $this->db;

        $db->setQuery(
            $db->createQuery()->update($db->quoteName('#__users'))
                ->set($db->quoteName('password') . ' = :hash')->set($db->quoteName('requireReset') . ' = 0')
                ->set($db->quoteName('activation') . ' = ' . $db->quote(''))
                ->where($db->quoteName('id') . ' = ' . $userId)->bind(':hash', $hash)
        )->execute();
    }

    // ------------------------------------------------------------------ creating

    /** Create the group under $parent, or move the group $id there */
    private function saveGroup(int $parent, int $id = 0): int
    {
        if ($id > 0) {
            // Through the table (it also rebuilds the tree), not the Users component: on Joomla 4 that needs a web
            // session, which an update from the command line does not have
            $table = new UsergroupTable($this->db);
            $fine  = $table->load($id) && $table->bind(['parent_id' => $parent]) && $table->check() && $table->store();
        } else {
            $model = Factory::getApplication()->bootComponent('com_users')->getMVCFactory()->createModel('Group', 'Administrator', ['ignore_request' => true]);
            $fine  = $model && $model->save(['id' => 0, 'title' => self::GROUP_TITLE, 'parent_id' => $parent]);
        }

        if (!$fine) {
            throw new \RuntimeException('COM_SITEMANAGER_ASSISTANT_ERR_SAVE');
        }

        // Joomla keeps the groups and their rights in memory for the rest of the request
        Access::clearStatics();
        $saved = $this->groupId();

        if ($saved === null || ($id > 0 && $saved !== $id) || $this->parentOf($saved) !== $parent) {
            throw new \RuntimeException('COM_SITEMANAGER_ASSISTANT_ERR_SAVE');
        }

        return $saved;
    }

    private function createUser(int $group): int
    {
        // Through the users table, not User::save(): that runs the user plugins, and Joomla's own one mails a new
        // account its password. The account gets no mail; its token is made below.
        $password = rtrim(strtr(base64_encode(random_bytes(36)), '+/', '-_'), '=') . 'A1!';
        $table    = new UserTable($this->db, Factory::getApplication()->getDispatcher());
        $data     = [
            'name'          => self::GROUP_TITLE,
            'username'      => self::USERNAME,
            'email'         => $this->freeEmail(),
            'password'      => UserHelper::hashPassword($password),
            'block'         => 0,
            'sendEmail'     => 0,
            'registerDate'  => Factory::getDate()->toSql(),
            'requireReset'  => 0,
            'params'        => '{}',
            'groups'        => [$group],
        ];

        if (!$table->bind($data) || !$table->check() || !$table->store()) {
            throw new \RuntimeException('COM_SITEMANAGER_ASSISTANT_ERR_SAVE');
        }

        $id = (int) $table->id;

        // The table writes the group map from "groups"; make sure it is exactly the one group
        if ($id <= 0 || $this->groupsOf($id) !== [$group]) {
            throw new \RuntimeException('COM_SITEMANAGER_ASSISTANT_ERR_SAVE');
        }

        return $id;
    }

    /**
     * An address for the account. Joomla needs one and it must be unique; the account never sends or receives mail.
     */
    private function freeEmail(): string
    {
        $host = strtolower((string) Uri::getInstance(Uri::root())->getHost());
        $host = preg_replace('/^www\./', '', $host) ?? '';

        if (!str_contains($host, '.') || filter_var($host, FILTER_VALIDATE_IP) !== false) {
            $host = 'example.com';
        }

        $db = $this->db;

        for ($i = 0; $i < 100; $i++) {
            $email = 'ai' . ($i ? '-' . $i : '') . '@' . $host;
            $taken = (int) $db->setQuery(
                $db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__users'))
                    ->where('LOWER(' . $db->quoteName('email') . ') = :email')->bind(':email', $email)
            )->loadResult();

            if (!$taken) {
                return $email;
            }
        }

        throw new \RuntimeException('COM_SITEMANAGER_ASSISTANT_ERR_SAVE');
    }

    /**
     * Store a new token seed for the user (as the token plugin does) and return the token for display.
     */
    private function newToken(int $userId, string $siteSecret): string
    {
        $seed = base64_encode(random_bytes(32));
        $db   = $this->db;

        $db->setQuery(
            $db->createQuery()->delete($db->quoteName('#__user_profiles'))
                ->where($db->quoteName('user_id') . ' = ' . $userId)
                ->where($db->quoteName('profile_key') . ' LIKE ' . $db->quote('joomlatoken.%'))
        )->execute();

        $db->setQuery(
            $db->createQuery()->insert($db->quoteName('#__user_profiles'))
                ->columns($db->quoteName(['user_id', 'profile_key', 'profile_value', 'ordering']))
                ->values($userId . ', ' . $db->quote('joomlatoken.token') . ', ' . $db->quote($seed) . ', 1')
                ->values($userId . ', ' . $db->quote('joomlatoken.enabled') . ', ' . $db->quote('1') . ', 2')
        )->execute();

        return self::tokenFor($userId, $seed, $siteSecret);
    }
}
