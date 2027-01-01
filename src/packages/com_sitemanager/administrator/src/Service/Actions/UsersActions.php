<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Actions;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Gateway;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\AccountGuard;
use Joomla\CMS\Access\Access;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\MVC\Model\FormModel;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;

/**
 * Feature 14 - Users and groups: users, user groups, access levels, user notes.
 *
 * Password hashes and other secrets are never returned. Lock-out protection: the user whose token is in use cannot be
 * blocked, deleted, or have the password or groups changed, and the last active Super User cannot be removed.
 */
final class UsersActions extends AbstractActions
{
    /** Columns that never leave the server */
    private const FORMS = JPATH_ADMINISTRATOR . '/components/com_users/forms';

    public const SECRET_FIELDS = ['password', 'password1', 'password2', 'password_clear', 'otpKey', 'otep', 'activation', 'aid'];

    public function actions(): array
    {
        $id = ['pathVars' => ['id' => '(\d+)']];

        return [
            // Users
            $this->action('users_list', 'users', false, 'GET', 'users', 'List user accounts (no password hashes).', [
                'search'   => S::str('Search in name, username and email (prefix "id:" for an ID).'),
                'state'    => S::enum('0 = enabled, 1 = blocked.', ['0', '1']),
                'active'   => S::enum('0 = activated, 1 = not activated.', ['0', '1']),
                'group_id' => S::int('Only users in this group.'),
                'ordering' => S::str('Column to sort on, e.g. a.name, a.registerDate.'),
                'direction' => S::enum('Sort direction.', ['ASC', 'DESC']),
            ] + S::paging(), [], [$this, 'usersList']),
            $this->action('users_get', 'users', false, 'GET', 'users/:id', 'Get one user account with its groups (no password hash).', S::id('user'), ['id'], [$this, 'usersGet'], $id),
            $this->action('users_create', 'users', true, 'POST', 'users', 'Create a user account. data: name, username, email, password (optional), groups (list of group IDs), block, sendEmail, requireReset, params.', self::dataParam('user'), ['data'], [$this, 'usersCreate']),
            $this->action('users_update', 'users', true, 'PATCH', 'users/:id', 'Change a user account (only the fields given). The account whose token is in use cannot have its password, groups or block state changed.', S::id('user') + self::dataParam('user'), ['id', 'data'], [$this, 'usersUpdate'], $id + ['destructive' => true]),
            $this->action('users_delete', 'users', true, 'DELETE', 'users/:id', 'Delete a user account. Never the account whose token is in use, never the last Super User.', S::id('user'), ['id'], [$this, 'usersDelete'], $id + ['confirm' => true]),
            $this->action('users_block', 'users', true, 'POST', 'users/:id/block', 'Block or unblock a user account.', S::id('user') + ['block' => S::bool('true = block (default), false = unblock.')], ['id'], [$this, 'usersBlock'], $id),
            $this->action('users_groups', 'users', true, 'POST', 'users/:id/groups', 'Set the groups of a user account (replaces the current groups). Not for the account whose token is in use; never removes the last Super User.', S::id('user') + [
                'groups' => S::arr('IDs of the groups.', ['type' => 'integer']),
            ], ['id', 'groups'], [$this, 'usersGroups'], $id),
            $this->action('users_activate', 'users', true, 'POST', 'users/:id/activate', 'Activate a user account that is waiting for activation.', S::id('user'), ['id'], [$this, 'usersActivate'], $id),

            // Groups
            $this->action('groups_list', 'users', false, 'GET', 'users/groups', 'List user groups (with the number of users and whether the group is a Super User group).', ['search' => S::str('Search in titles.')] + S::paging(), [], [$this, 'groupsList']),
            $this->action('groups_get', 'users', false, 'GET', 'users/groups/:id', 'Get one user group.', S::id('group'), ['id'], fn ($p, $c) => $this->groupsGet($p, $c), $id),
            $this->action('groups_create', 'users', true, 'POST', 'users/groups', 'Create a user group. data: title, parent_id.', self::dataParam('group'), ['data'], fn ($p, $c) => $this->groupsCreate($p, $c)),
            $this->action('groups_update', 'users', true, 'PATCH', 'users/groups/:id', 'Change a user group (title, parent_id).', S::id('group') + self::dataParam('group'), ['id', 'data'], [$this, 'groupsUpdate'], $id),
            $this->action('groups_delete', 'users', true, 'DELETE', 'users/groups/:id', 'Delete a user group. Refused for groups of the token user and when it would remove the last Super User.', S::id('group'), ['id'], [$this, 'groupsDelete'], $id + ['confirm' => true]),

            // Access levels
            $this->action('levels_list', 'users', false, 'GET', 'users/levels', 'List viewing access levels.', ['search' => S::str('Search in titles.')] + S::paging(), [], fn ($p, $c) => $this->listFromModel($this->levelsModel(), ['search' => $p['search'] ?? null], $p), ['item' => 'levels']),
            $this->action('levels_get', 'users', false, 'GET', 'users/levels/:id', 'Get one viewing access level.', S::id('access level'), ['id'], fn ($p, $c) => $this->getItem($this->model('com_users', 'Level'), (int) $p['id']), $id + ['item' => 'levels']),
            $this->action('levels_create', 'users', true, 'POST', 'users/levels', 'Create a viewing access level. data: title, rules (list of group IDs).', self::dataParam('access level'), ['data'], fn ($p, $c) => $this->simpleSave($c, $this->model('com_users', 'Level'), '#__viewlevels', null, self::data($p), 'levels_delete'), ['item' => 'levels']),
            $this->action('levels_update', 'users', true, 'PATCH', 'users/levels/:id', 'Change a viewing access level (title, rules).', S::id('access level') + self::dataParam('access level'), ['id', 'data'], fn ($p, $c) => $this->simpleSave($c, $this->model('com_users', 'Level'), '#__viewlevels', (int) $p['id'], self::data($p)), $id + ['item' => 'levels']),
            $this->action('levels_delete', 'users', true, 'DELETE', 'users/levels/:id', 'Delete a viewing access level (refused while it is in use).', S::id('access level'), ['id'], fn ($p, $c) => $this->simpleDelete($c, $this->model('com_users', 'Level'), '#__viewlevels', (int) $p['id']), $id + ['item' => 'levels']),

            // Notes
            $this->action('notes_list', 'users', false, 'GET', 'users/notes', 'List user notes.', [
                'search'  => S::str('Search in subjects and user names.'),
                'user_id' => S::int('Only notes about this user.'),
                'published' => S::enum('1 published, 0 unpublished, -2 trashed.', ['1', '0', '-2']),
            ] + S::paging(), [], fn ($p, $c) => $this->listFromModel($this->model('com_users', 'Notes'), ['search' => $p['search'] ?? null, 'user_id' => $p['user_id'] ?? null, 'published' => $p['published'] ?? null], $p, null, $this->noteFilter($c)), ['item' => 'notes']),
            $this->action('notes_get', 'users', false, 'GET', 'users/notes/:id', 'Get one user note.', S::id('note'), ['id'], fn ($p, $c) => $this->noteFor($c, (int) $p['id'], Features::READ, fn () => $this->getItem($this->model('com_users', 'Note'), (int) $p['id'])), $id + ['item' => 'notes']),
            $this->action('notes_create', 'users', true, 'POST', 'users/notes', 'Create a user note. data: user_id, subject, body, catid, state.', self::dataParam('note'), ['data'], function ($p, $c) {
                $data = $this->noteData(self::data($p));
                $this->requireUser($c, (int) ($data['user_id'] ?? 0), Features::WRITE);

                return $this->simpleSave($c, $this->model('com_users', 'Note'), '#__user_notes', null, $data, 'notes_delete');
            }, ['item' => 'notes']),
            $this->action('notes_update', 'users', true, 'PATCH', 'users/notes/:id', 'Change a user note.', S::id('note') + self::dataParam('note'), ['id', 'data'], function ($p, $c) {
                $data = self::data($p);

                if (isset($data['user_id'])) {
                    $this->requireUser($c, (int) $data['user_id'], Features::WRITE);
                }

                return $this->noteFor($c, (int) $p['id'], Features::WRITE, fn () => $this->simpleSave($c, $this->model('com_users', 'Note'), '#__user_notes', (int) $p['id'], $data));
            }, $id + ['item' => 'notes']),
            $this->action('notes_delete', 'users', true, 'DELETE', 'users/notes/:id', 'Delete a user note.', S::id('note'), ['id'], fn ($p, $c) => $this->noteFor($c, (int) $p['id'], Features::WRITE, fn () => $this->simpleDelete($c, $this->model('com_users', 'Note'), '#__user_notes', (int) $p['id'])), $id + ['item' => 'notes']),
        ];
    }

    /**
     * A note needs a category: use the com_users "Uncategorised" one when none is given.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function noteData(array $data): array
    {
        if (empty($data['catid'])) {
            $db    = $this->services->db();
            $query = $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__categories'))
                ->where($db->quoteName('extension') . ' = ' . $db->quote('com_users'))
                ->where($db->quoteName('published') . ' = 1')
                ->order($db->quoteName('id') . ' ASC');
            $catid = (int) $db->setQuery($query, 0, 1)->loadResult();

            if ($catid > 0) {
                $data['catid'] = $catid;
            }
        }

        return $data;
    }

    // ------------------------------------------------------------------ models

    private function userModel(): AdminModel
    {
        /** @var AdminModel */
        return $this->model('com_users', 'User');
    }

    private function groupModel(): AdminModel
    {
        /** @var AdminModel */
        return $this->model('com_users', 'Group');
    }

    private function levelsModel(): ListModel
    {
        /** @var ListModel */
        return $this->model('com_users', 'Levels');
    }

    // ------------------------------------------------------------------ Super User helpers

    /**
     * Groups that have core.admin (Super User groups).
     *
     * @return list<int>
     */
    public function superGroups(): array
    {
        $db  = $this->services->db();
        $ids = $db->setQuery($db->createQuery()->select($db->quoteName('id'))->from($db->quoteName('#__usergroups')))->loadColumn();

        return array_values(array_filter(array_map('intval', $ids), static fn ($g) => (bool) Access::checkGroup($g, 'core.admin')));
    }

    /**
     * Active (not blocked, activated) users in any Super User group, optionally excluding some groups.
     *
     * @param  list<int>  $withoutGroups  Ignore memberships of these groups
     *
     * @return list<int>
     */
    private function activeSuperUsers(array $withoutGroups = []): array
    {
        $groups = array_values(array_diff($this->superGroups(), $withoutGroups));

        if (!$groups) {
            return [];
        }

        $db    = $this->services->db();
        $query = $db->createQuery()
            ->select('DISTINCT ' . $db->quoteName('u.id'))
            ->from($db->quoteName('#__users', 'u'))
            ->join('INNER', $db->quoteName('#__user_usergroup_map', 'm'), $db->quoteName('m.user_id') . ' = ' . $db->quoteName('u.id'))
            ->whereIn($db->quoteName('m.group_id'), $groups)
            ->where($db->quoteName('u.block') . ' = 0')
            ->where('(' . $db->quoteName('u.activation') . ' = ' . $db->quote('') . ' OR ' . $db->quoteName('u.activation') . ' = ' . $db->quote('0') . ')');

        return array_map('intval', $db->setQuery($query)->loadColumn());
    }

    /**
     * @return list<int>
     */
    private function userGroups(int $userId): array
    {
        $db = $this->services->db();

        return array_map('intval', $db->setQuery(
            $db->createQuery()->select($db->quoteName('group_id'))->from($db->quoteName('#__user_usergroup_map'))
                ->where($db->quoteName('user_id') . ' = :uid')->bind(':uid', $userId, ParameterType::INTEGER)
        )->loadColumn());
    }

    // ------------------------------------------------------------------ "Limited to" chosen user groups

    private function limitedGroups(Context $ctx, int $mode = Features::READ): bool
    {
        // Per mode: a group with unlimited Read only must not lift the limit of a group with Read and write, nor one
        // with unlimited Write the limit of a group with Modify when something is deleted
        return $this->services->permissions()->items($ctx->groups, 'users', Gateway::need($ctx, $mode)) !== null;
    }

    /**
     * Read only: the account is in at least one chosen group. Read and write: every group of the account is chosen
     * with Read and write, so a limited group can never change a Super User unless Super Users is chosen too.
     */
    private function requireUser(Context $ctx, int $userId, int $mode): void
    {
        if (!$this->limitedGroups($ctx, $mode)) {
            return;
        }

        $groups  = $this->userGroups($userId);
        $gateway = $this->services->gateway();

        if ($mode === Features::READ) {
            foreach ($groups as $g) {
                if ($gateway->allowsItem($ctx, 'users', Features::READ, (string) $g)) {
                    return;
                }
            }

            $gateway->requireItem($ctx, 'users', Features::READ, (string) ($groups[0] ?? 0), 'user ' . $userId);
        }

        $this->requireGroups($ctx, $groups ?: [0], $mode);
    }

    /**
     * @param  list<int>  $groups
     */
    private function requireGroups(Context $ctx, array $groups, int $mode): void
    {
        foreach ($groups as $g) {
            $this->services->gateway()->requireItem($ctx, 'users', $mode, (string) (int) $g, 'group ' . (int) $g);
        }
    }

    /**
     * A note follows the user it is about: the user must be within the chosen user groups.
     */
    private function noteFor(Context $ctx, int $noteId, int $mode, \Closure $then): array
    {
        $db     = $this->services->db();
        $userId = $db->setQuery(
            $db->createQuery()->select($db->quoteName('user_id'))->from($db->quoteName('#__user_notes'))
                ->where($db->quoteName('id') . ' = :id')->bind(':id', $noteId, ParameterType::INTEGER)
        )->loadResult();

        if ($userId !== null) {
            $this->requireUser($ctx, (int) $userId, $mode);
        }

        return $then();
    }

    private function noteFilter(Context $ctx): ?\Closure
    {
        $users = $this->reachableUsers($ctx);

        if ($users === null) {
            return null;
        }

        // Joomla's list of notes does not carry the user id: look the notes of the reachable users up
        $notes = [];

        if ($users) {
            $db    = $this->services->db();
            $notes = array_map('intval', $db->setQuery(
                $db->createQuery()->select($db->quoteName('id'))->from($db->quoteName('#__user_notes'))->whereIn($db->quoteName('user_id'), $users)
            )->loadColumn());
        }

        return static fn (array $r) => \in_array((int) ($r['id'] ?? 0), $notes, true);
    }

    /**
     * Ids of the users in the chosen groups (null: every user).
     *
     * @return list<int>|null
     */
    private function reachableUsers(Context $ctx): ?array
    {
        $groups = $this->services->permissions()->items($ctx->groups, 'users', Features::READ);

        if ($groups === null) {
            return null;
        }

        $groups = array_values(array_filter(array_map('intval', $groups)));

        if (!$groups) {
            return [];
        }

        $db = $this->services->db();

        return array_map('intval', $db->setQuery(
            $db->createQuery()->select('DISTINCT ' . $db->quoteName('user_id'))->from($db->quoteName('#__user_usergroup_map'))
                ->whereIn($db->quoteName('group_id'), $groups)
        )->loadColumn());
    }

    /**
     * Run the lock-out checks for a change to a user.
     *
     * @param  array<string, mixed>  $changes
     */
    private function checkLockout(Context $ctx, int $userId, array $changes): void
    {
        $super       = $this->superGroups();
        $current     = $this->userGroups($userId);
        $isSuper     = (bool) array_intersect($current, $super);
        $active      = $this->activeSuperUsers();
        $keepsSuper  = !isset($changes['groups']) || $changes['groups'] === null || (bool) array_intersect($changes['groups'], $super);

        $this->services->lockout($ctx)->checkUserChange($userId, $changes, $isSuper && \in_array($userId, $active, true), \count($active), $keepsSuper);
    }

    /**
     * @param  array<string, mixed>  $row
     *
     * @return array<string, mixed>
     */
    public static function clean(array $row): array
    {
        foreach (self::SECRET_FIELDS as $f) {
            unset($row[$f]);
        }

        if (isset($row['activation'])) {
            unset($row['activation']);
        }

        return $row;
    }

    // ------------------------------------------------------------------ users

    /**
     * @return array<string, mixed>
     */
    public function usersList(array $p, Context $ctx): array
    {
        $users = $this->reachableUsers($ctx);
        $keep  = $users === null ? null : static fn (array $r) => \in_array((int) ($r['id'] ?? 0), $users, true);
        $res   = $this->listFromModel($this->model('com_users', 'Users'), [
            'search'   => $p['search'] ?? null,
            'state'    => $p['state'] ?? null,
            'active'   => $p['active'] ?? null,
            'group_id' => $p['group_id'] ?? null,
        ], $p, static fn (array $r) => self::only($r, ['id', 'name', 'username', 'email', 'block', 'sendEmail', 'registerDate', 'lastvisitDate', 'requireReset', 'group_names', 'group_count', 'note_count']) + ['activated' => empty($r['activation']) || $r['activation'] === '0'], $keep);

        return $res;
    }

    /**
     * @return array<string, mixed>
     */
    public function usersGet(array $p, Context $ctx): array
    {
        $item = $this->getItem($this->userModel(), (int) $p['id']);
        $this->requireUser($ctx, (int) $p['id'], Features::READ);
        $out  = self::clean($item);
        $out['activated'] = empty($item['activation']) || $item['activation'] === '0';
        $out['groups']    = $this->userGroups((int) $p['id']);
        $out['is_super_user'] = (bool) array_intersect($out['groups'], $this->superGroups());
        $out['mfa_enabled']   = !empty($item['otpKey']);

        return $out;
    }

    // ------------------------------------------------------------------ accounts that open the administrator

    /** Fields that decide who can sign in to an account: its address (for "Forgot password"), name and password */
    private const SIGN_IN_FIELDS = ['email', 'username', 'password', 'password2', 'requireReset'];

    private function accounts(): AccountGuard
    {
        return new AccountGuard($this->services->permissions());
    }

    /**
     * A group is not put where it would open the administrator, and the groups the token user is in, or under, are
     * not moved: their place decides what the assistant itself may do.
     */
    private function requireSafeParent(Context $ctx, int $parent, ?int $group = null): void
    {
        if (AccountGuard::fromAdmin($ctx)) {
            return;
        }

        if ($group !== null && \in_array($group, array_map('intval', Access::getGroupsByUser($ctx->userId, true)), true)) {
            throw new ApiException(423, 'lockout', Lang::t('COM_SITEMANAGER_ERR_LOCKOUT_SELF_GROUPS'));
        }

        $this->accounts()->requireSafePlace($ctx, $parent, $group);
    }

    /**
     * The assistant may not put anyone into a group that can sign in to the administrator: that would be an account
     * outside Site Manager, with a password the assistant chose. Nor may it change the groups of an account that is
     * in such a group already. Joomla's own Super User checks stay as they are. Only an Undo that an administrator
     * starts in the Joomla administrator is not checked.
     *
     * @param  list<int>  $groups   The groups the account will have
     * @param  list<int>  $current  The groups it has now
     */
    private function requireNoAdminLogin(Context $ctx, array $groups, array $current = []): void
    {
        $groups = array_map('intval', $groups);
        $added  = array_values(array_diff($groups, $current));

        if ($added || array_diff($current, $groups)) {
            $this->accounts()->requireOrdinaryAccount($ctx, $current);
            $this->accounts()->requireJoinable($ctx, $added);
        }
    }

    /**
     * Who can sign in to an account that opens the administrator, or to the assistant's own account, is not the
     * assistant's to change: a new address followed by "Forgot password" would give it that account.
     *
     * @param  array<string, mixed>  $data
     */
    private function requireSignInUntouched(Context $ctx, int $userId, array $data): void
    {
        if (AccountGuard::fromAdmin($ctx) || !array_intersect(array_keys($data), self::SIGN_IN_FIELDS)) {
            return;
        }

        $current = $this->getItem($this->userModel(), $userId);
        $changed = false;

        foreach (self::SIGN_IN_FIELDS as $field) {
            if (!\array_key_exists($field, $data)) {
                continue;
            }

            $new = $data[$field];

            if (\in_array($field, ['password', 'password2'], true) ? (string) $new !== '' : (string) $new !== (string) ($current[$field] ?? '')) {
                $changed = true;
            }
        }

        if (!$changed) {
            return;
        }

        if ($userId === $ctx->userId) {
            throw ApiException::forbidden('admin_account', 'COM_SITEMANAGER_ERR_ADMIN_ACCOUNT');
        }

        $this->accounts()->requireOrdinaryAccount($ctx, $this->userGroups($userId));
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @return array<string, mixed>
     */
    private function prepareUserData(array $data): array
    {
        // "joomlatoken" is the API token of the account (User - Joomla API Token plugin): never set through the API
        unset($data['otpKey'], $data['otep'], $data['activation'], $data['lastvisitDate'], $data['registerDate'], $data['lastResetTime'], $data['resetCount'], $data['joomlatoken']);

        if (isset($data['groups'])) {
            $data['groups'] = array_values(array_unique(array_map('intval', (array) $data['groups'])));
        }

        if (!empty($data['password'])) {
            $data['password2'] = $data['password'];
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function usersCreate(array $p, Context $ctx): array
    {
        $data  = $this->prepareUserData(self::data($p));
        $model = $this->userModel();

        if (empty($data['groups'])) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_USER_GROUPS_REQUIRED');
        }

        if ($this->limitedGroups($ctx, Features::WRITE)) {
            $this->requireGroups($ctx, array_map('intval', (array) $data['groups']), Features::WRITE);
        }

        $this->requireNoAdminLogin($ctx, array_map('intval', (array) $data['groups']));
        $groups = $data['groups'];
        $prep   = $this->saveItem($model, null, $data, self::FORMS, static function (array $d) {
            $d['password']  = $d['password'] ?? '';
            $d['password2'] = $d['password2'] ?? '';

            return $d;
        });
        $prep['data']['groups'] = $groups;

        if ($ctx->dryRun) {
            return self::changes(null, $prep['data'], self::SECRET_FIELDS) + ['groups' => $groups];
        }

        $id = $this->commitSave($model, $prep['data']);
        $this->backupCreate($ctx, 'user ' . $id, 'users_delete', ['id' => $id]);

        return ['id' => $id, 'created' => true] + $this->usersGet(['id' => $id], $ctx);
    }

    /**
     * @return array<string, mixed>
     */
    public function usersUpdate(array $p, Context $ctx): array
    {
        $id      = (int) $p['id'];
        $data    = $this->prepareUserData(self::data($p));
        $current = $this->userGroups($id);
        $groups  = null;
        $this->requireUser($ctx, $id, Features::WRITE);

        if (isset($data['groups']) && $this->limitedGroups($ctx, Features::WRITE)) {
            $this->requireGroups($ctx, array_map('intval', (array) $data['groups']), Features::WRITE);
        }

        if (isset($data['groups'])) {
            $sorted = $data['groups'];
            sort($sorted);
            $cur = $current;
            sort($cur);
            $groups = $sorted === $cur ? null : $data['groups'];
            $this->requireNoAdminLogin($ctx, $data['groups'], $current);
        }

        $this->requireSignInUntouched($ctx, $id, $data);

        $this->checkLockout($ctx, $id, [
            'password' => (string) ($data['password'] ?? ''),
            'block'    => !empty($data['block']),
            'groups'   => $groups,
            'requireReset' => !empty($data['requireReset']),
        ]);

        $model = $this->userModel();
        $newPassword = (string) ($data['password'] ?? '');
        $prep        = $this->saveItem($model, $id, $data, self::FORMS, static function (array $d) use ($newPassword) {
            // Never send the stored hash back through the form: empty = keep the current password
            $d['password']  = $newPassword;
            $d['password2'] = $newPassword;
            unset($d['otpKey'], $d['otep']);

            return $d;
        });
        $prep['data']['groups'] = $groups ?? $current;

        if ($ctx->dryRun) {
            $diff = self::changes(self::clean($prep['before']), self::clean($prep['data']), self::SECRET_FIELDS);
            unset($diff['changes']['groups']);

            if ($groups !== null) {
                $diff['changes']['groups'] = ['from' => $current, 'to' => $groups];
            }

            if (!empty($data['password'])) {
                $diff['changes']['password'] = 'will be changed';
            }

            return $diff;
        }

        if ($groups !== null) {
            $this->services->backups()->backupAction($ctx, 'user ' . $id . ' groups', 'users_groups', ['id' => $id, 'groups' => $current]);
        }

        $this->backupRecords($ctx, '#__users', 'id', [$id], 'user ' . $id, ['password', 'otpKey', 'otep']);
        $this->commitSave($model, $prep['data']);

        return ['id' => $id, 'updated' => true, 'password_changed' => !empty($data['password']), 'groups' => $this->userGroups($id)];
    }

    /**
     * @return array<string, mixed>
     */
    public function usersDelete(array $p, Context $ctx): array
    {
        $id   = (int) $p['id'];
        $item = $this->usersGet(['id' => $id], $ctx);
        $this->requireUser($ctx, $id, Features::WRITE);
        $this->checkLockout($ctx, $id, ['delete' => true]);

        if ($ctx->dryRun) {
            return ['id' => $id, 'would_delete' => self::only($item, ['id', 'name', 'username', 'email', 'groups'])];
        }

        // Undo: the account row comes back (without its password: a new password must be set), then its groups
        $this->services->backups()->backupAction($ctx, 'user ' . $id . ' groups', 'users_groups', ['id' => $id, 'groups' => $item['groups']]);
        $this->backupRecords($ctx, '#__users', 'id', [$id], 'user ' . $id, ['password', 'otpKey', 'otep']);

        $model = $this->userModel();
        $pks   = [$id];

        if (!$model->delete($pks)) {
            throw new ApiException(422, 'delete_failed', $this->failMessage($model));
        }

        return ['id' => $id, 'deleted' => true, 'note' => Lang::t('COM_SITEMANAGER_USERS_RESTORE_PASSWORD_NOTE')];
    }

    /**
     * @return array<string, mixed>
     */
    public function usersBlock(array $p, Context $ctx): array
    {
        $id    = (int) $p['id'];
        $block = (bool) ($p['block'] ?? true);
        $item  = $this->usersGet(['id' => $id], $ctx);
        $this->requireUser($ctx, $id, Features::WRITE);

        if ($block) {
            $this->checkLockout($ctx, $id, ['block' => true]);
        }

        if ($ctx->dryRun || (bool) $item['block'] === $block) {
            return ['id' => $id, 'block' => $block, 'changed' => (bool) $item['block'] !== $block];
        }

        $this->backupRecords($ctx, '#__users', 'id', [$id], 'user ' . $id, ['password', 'otpKey', 'otep']);
        $model = $this->userModel();
        $pks   = [$id];

        if (!$model->block($pks, $block ? 1 : 0)) {
            throw new ApiException(422, 'save_failed', $this->failMessage($model));
        }

        return ['id' => $id, 'block' => $block, 'changed' => true];
    }

    /**
     * @return array<string, mixed>
     */
    public function usersGroups(array $p, Context $ctx): array
    {
        $id     = (int) $p['id'];
        $groups = array_values(array_unique(array_filter(array_map('intval', (array) $p['groups']))));
        $db     = $this->services->db();
        $exists = (int) $db->setQuery($db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__users'))->where($db->quoteName('id') . ' = ' . $id))->loadResult();

        if (!$exists) {
            // During the preview of an Undo the account may not be back yet
            if ($ctx->dryRun || $ctx->internal) {
                return ['id' => $id, 'groups' => $groups, 'skipped' => 'user does not exist'];
            }

            throw ApiException::notFound();
        }

        if ($this->limitedGroups($ctx, Features::WRITE)) {
            $this->requireUser($ctx, $id, Features::WRITE);
            $this->requireGroups($ctx, $groups, Features::WRITE);
        }

        if (!$groups) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_USER_GROUPS_REQUIRED');
        }

        $current = $this->userGroups($id);
        $a = $groups;
        $b = $current;
        sort($a);
        sort($b);

        if ($a === $b) {
            return ['id' => $id, 'groups' => $current, 'changed' => false];
        }

        $this->requireNoAdminLogin($ctx, $groups, $current);
        $this->checkLockout($ctx, $id, ['groups' => $groups]);

        if ($ctx->dryRun) {
            return ['id' => $id, 'groups' => ['from' => $current, 'to' => $groups], 'changed' => true];
        }

        $this->services->backups()->backupAction($ctx, 'user ' . $id . ' groups', 'users_groups', ['id' => $id, 'groups' => $current]);

        $model = $this->userModel();
        $prep  = $this->saveItem($model, $id, [], self::FORMS, static function (array $d) {
            $d['password']  = '';
            $d['password2'] = '';
            unset($d['otpKey'], $d['otep']);

            return $d;
        });
        $prep['data']['groups'] = $groups;
        $this->commitSave($model, $prep['data']);

        return ['id' => $id, 'groups' => $this->userGroups($id), 'changed' => true];
    }

    /**
     * @return array<string, mixed>
     */
    public function usersActivate(array $p, Context $ctx): array
    {
        $id   = (int) $p['id'];
        $item = $this->usersGet(['id' => $id], $ctx);
        $this->requireUser($ctx, $id, Features::WRITE);

        if ($item['activated']) {
            return ['id' => $id, 'activated' => true, 'changed' => false];
        }

        if ($ctx->dryRun) {
            return ['id' => $id, 'activated' => true, 'changed' => true];
        }

        // The activation code is a secret: back it up, but never return it
        $this->backupRecords($ctx, '#__users', 'id', [$id], 'user ' . $id, ['password', 'otpKey', 'otep']);
        $model = $this->userModel();
        $pks   = [$id];

        if (!$model->activate($pks)) {
            throw new ApiException(422, 'save_failed', $this->failMessage($model));
        }

        return ['id' => $id, 'activated' => true, 'changed' => true];
    }

    // ------------------------------------------------------------------ groups

    /**
     * @return array<string, mixed>
     */
    public function groupsList(array $p, Context $ctx): array
    {
        $super   = $this->superGroups();
        $gateway = $this->services->gateway();
        $keep    = $this->limitedGroups($ctx) ? static fn (array $r) => $gateway->allowsItem($ctx, 'users', Features::READ, (string) (int) ($r['id'] ?? 0)) : null;

        return $this->listFromModel($this->model('com_users', 'Groups'), ['search' => $p['search'] ?? null], $p, static fn (array $r) => self::only($r, ['id', 'parent_id', 'title', 'level', 'count_enabled', 'count_disabled']) + ['super_user_group' => \in_array((int) $r['id'], $super, true)], $keep);
    }

    /**
     * @return array<string, mixed>
     */
    public function groupsGet(array $p, Context $ctx): array
    {
        $this->requireGroups($ctx, [(int) $p['id']], Features::READ);

        return $this->getItem($this->groupModel(), (int) $p['id']);
    }

    /**
     * A new group goes under a chosen group (with Read and write).
     *
     * @return array<string, mixed>
     */
    public function groupsCreate(array $p, Context $ctx): array
    {
        $data = self::withParent(self::data($p));
        $this->requireGroups($ctx, [$data['parent_id'] ?? 1], Features::WRITE);
        $this->requireSafeParent($ctx, $data['parent_id'] ?? 1);

        return $this->simpleSave($ctx, $this->groupModel(), '#__usergroups', null, $data, 'groups_delete');
    }

    /**
     * @return array<string, mixed>
     */
    public function groupsUpdate(array $p, Context $ctx): array
    {
        $id   = (int) $p['id'];
        $data = self::withParent(self::data($p));
        $this->requireGroups($ctx, isset($data['parent_id']) ? [$id, (int) $data['parent_id']] : [$id], Features::WRITE);

        // Moving a group under itself or changing the core Public group is refused by the model; moving the token
        // user's Super User group is refused here.
        if (isset($data['parent_id']) && \in_array($id, $this->superGroups(), true) && \in_array($id, $this->userGroups($ctx->userId), true)) {
            throw new ApiException(423, 'lockout', Lang::t('COM_SITEMANAGER_ERR_LOCKOUT_SELF_GROUPS'));
        }

        if (isset($data['parent_id']) && (int) $data['parent_id'] !== (int) ($this->getItem($this->groupModel(), $id)['parent_id'] ?? 0)) {
            $this->requireSafeParent($ctx, (int) $data['parent_id'], $id);
        }

        return $this->simpleSave($ctx, $this->groupModel(), '#__usergroups', $id, $data);
    }

    /**
     * The parent group as a plain number. Joomla's form filter reads other spellings ("&#55;" becomes 7) after our
     * checks have seen something else.
     *
     * @param  array<string, mixed>  $data
     *
     * @return array<string, mixed>
     */
    private static function withParent(array $data): array
    {
        if (!\array_key_exists('parent_id', $data)) {
            return $data;
        }

        $parent = $data['parent_id'];

        if (!(\is_int($parent) || (\is_string($parent) && ctype_digit($parent))) || (int) $parent < 1) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_PARAM_TYPE', 'parent_id', 'integer');
        }

        $data['parent_id'] = (int) $parent;

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function groupsDelete(array $p, Context $ctx): array
    {
        $id = (int) $p['id'];

        if (\in_array($id, Access::getGroupsByUser($ctx->userId, true), true)) {
            throw new ApiException(423, 'lockout', Lang::t('COM_SITEMANAGER_ERR_LOCKOUT_SELF_GROUPS'));
        }

        // The group and its children disappear
        $db       = $this->services->db();
        $group    = $this->getItem($this->groupModel(), $id);
        $children = array_map('intval', $db->setQuery(
            $db->createQuery()->select($db->quoteName('id'))->from($db->quoteName('#__usergroups'))
                ->where($db->quoteName('lft') . ' >= ' . (int) $group['lft'])
                ->where($db->quoteName('rgt') . ' <= ' . (int) $group['rgt'])
        )->loadColumn());

        // The group and every group under it must be chosen
        $this->requireGroups($ctx, $children, Features::WRITE);
        $this->accounts()->requireNoAdminGroups($ctx, $children);

        $isSuper = (bool) array_intersect($children, $this->superGroups());
        $this->services->lockout($ctx)->checkGroupDelete($isSuper, \count($this->activeSuperUsers($children)));

        return $this->simpleDelete($ctx, $this->groupModel(), '#__usergroups', $id, $children);
    }

    // ------------------------------------------------------------------ generic save/delete

    /**
     * @param  array<string, mixed>  $data
     *
     * @return array<string, mixed>
     */
    private function simpleSave(Context $ctx, FormModel $model, string $table, ?int $id, array $data, ?string $undoAction = null): array
    {
        $prep = $this->saveItem($model, $id, $data, self::FORMS);

        // A viewing access level the account does not have is not opened to one of the account's own groups
        if ($table === '#__viewlevels' && isset($prep['data']['rules'])) {
            $rules = $prep['data']['rules'];
            $this->accounts()->requireNoOwnLevel($ctx, $id, \is_string($rules) ? (array) json_decode($rules, true) : (array) $rules);
        }

        if ($ctx->dryRun) {
            return self::changes($prep['before'], $prep['data']);
        }

        if ($id) {
            $this->backupRecords($ctx, $table, 'id', [$id], $table . ' ' . $id);
        }

        $newId = $this->commitSave($model, $prep['data']);

        if (!$id && $undoAction) {
            $this->backupCreate($ctx, $table . ' ' . $newId, $undoAction, ['id' => $newId]);
        }

        return ['id' => $newId, $id ? 'updated' : 'created' => true] + $this->getItem($model, $newId);
    }

    /**
     * @param  list<int>  $alsoBackup  Extra rows of the same table that disappear too (e.g. child groups)
     *
     * @return array<string, mixed>
     */
    private function simpleDelete(Context $ctx, FormModel $model, string $table, int $id, array $alsoBackup = []): array
    {
        $item = $this->getItem($model, $id);

        if ($ctx->dryRun) {
            return ['id' => $id, 'would_delete' => $item, 'also_deleted' => array_values(array_diff($alsoBackup, [$id]))];
        }

        $this->backupRecords($ctx, $table, 'id', array_values(array_unique(array_merge([$id], $alsoBackup))), $table . ' ' . $id);
        $pks = [$id];

        if (!$model->delete($pks)) {
            throw new ApiException(422, 'delete_failed', $this->failMessage($model));
        }

        return ['id' => $id, 'deleted' => true];
    }

    private function failMessage(object $model): string
    {
        $msg = $this->modelError($model);

        return $msg === Lang::t('COM_SITEMANAGER_ERR_SAVE_FAILED') ? $this->appMessages() : $msg;
    }

    /**
     * Error messages that a model queued on the application instead of setError().
     */
    private function appMessages(): string
    {
        $msgs = [];

        foreach (Factory::getApplication()->getMessageQueue(true) as $m) {
            if (($m['type'] ?? '') === 'error' || ($m['type'] ?? '') === 'warning') {
                $msgs[] = strip_tags((string) $m['message']);
            }
        }

        return $msgs ? implode(' ', $msgs) : Lang::t('COM_SITEMANAGER_ERR_SAVE_FAILED');
    }
}
