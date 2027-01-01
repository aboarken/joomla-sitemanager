<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Security;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Permissions;
use Joomla\CMS\Access\Access;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\Database\DatabaseInterface;

/**
 * Keeps the assistant away from accounts and user groups that would give it more than it has: those that open the
 * Joomla administrator, and those with more Site Manager permissions than its own.
 *
 * It looks at the groups one by one, never at what the account may do in total: in Joomla a "Denied" of one group
 * wins over an "Allowed" of another, so an administrator's account that is also put in a group with a "Denied" would
 * look harmless until it leaves that group again.
 *
 * Nothing here applies to what an administrator starts on a Site Manager screen.
 */
final class AccountGuard
{
    private const ADMIN_ACTIONS = ['core.login.admin', 'core.admin'];

    public function __construct(private readonly Permissions $permissions)
    {
    }

    /** An action an administrator started on a Site Manager screen (an Undo from the Logs screen), not the API */
    public static function fromAdmin(Context $ctx): bool
    {
        return $ctx->internal && $ctx->transport === 'admin';
    }

    /**
     * The groups that open the administrator: with "Administrator Login", or Super User groups.
     *
     * @param  list<int>  $groups
     *
     * @return list<int>
     */
    public static function adminGroups(array $groups): array
    {
        return array_values(array_filter(array_map('intval', $groups), static function (int $g): bool {
            foreach (self::ADMIN_ACTIONS as $action) {
                if ($g > 0 && Access::checkGroup($g, $action)) {
                    return true;
                }
            }

            return false;
        }));
    }

    /**
     * The groups an account will get may not open the administrator or bring more Site Manager permissions than the
     * assistant has itself.
     *
     * @param  list<int>  $added
     */
    public function requireJoinable(Context $ctx, array $added): void
    {
        if (self::fromAdmin($ctx) || !$added) {
            return;
        }

        if (self::adminGroups($added)) {
            throw ApiException::forbidden('admin_login_group', 'COM_SITEMANAGER_ERR_ADMIN_LOGIN_GROUP');
        }

        $this->requireNoMorePermissions($ctx, $added);
        $this->requireNoMoreJoomlaRights($ctx, $added);
        $this->requireNoMoreViewLevels($ctx, $added);
    }

    /**
     * The viewing access levels the assistant's account has during this request (null: every level, or not known).
     *
     * @return list<int>|null
     */
    private static function ownLevels(): ?array
    {
        try {
            $user = \Joomla\CMS\Factory::getApplication()->getIdentity();

            return !$user || $user->authorise('core.admin') ? null : array_values(array_map('intval', $user->getAuthorisedViewLevels()));
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * An account in one of these groups would see what a viewing access level hides from the assistant (members-only
     * pages, for example): the assistant, who can set that account's password, does not put anyone there.
     *
     * @param  list<int>  $groups
     */
    private function requireNoMoreViewLevels(Context $ctx, array $groups): void
    {
        $mine = self::ownLevels();

        if ($mine === null) {
            return;
        }

        $reach = [];

        foreach ($groups as $g) {
            $reach = array_merge($reach, self::path((int) $g));
        }

        try {
            $db     = \Joomla\CMS\Factory::getContainer()->get(DatabaseInterface::class);
            $levels = $db->setQuery($db->createQuery()->select($db->quoteName(['id', 'rules']))->from($db->quoteName('#__viewlevels')))->loadAssocList();
        } catch (\Throwable) {
            return;
        }

        foreach ($levels as $level) {
            if (!\in_array((int) $level['id'], $mine, true) && array_intersect(array_map('intval', (array) json_decode((string) $level['rules'], true)), $reach)) {
                throw ApiException::forbidden('view_level_group', 'COM_SITEMANAGER_ERR_VIEW_LEVEL_GROUP');
            }
        }
    }

    /**
     * A viewing access level the assistant's account does not have is not opened to one of its own groups.
     *
     * @param  list<int|string>  $rules  The groups the level is for after the change
     */
    public function requireNoOwnLevel(Context $ctx, ?int $level, array $rules): void
    {
        $mine = self::ownLevels();

        if (self::fromAdmin($ctx) || $mine === null || $level === null || \in_array($level, $mine, true)) {
            return;
        }

        if (array_intersect(array_map('intval', $rules), array_map('intval', $ctx->groups))) {
            throw ApiException::forbidden('outside_permission', 'COM_SITEMANAGER_ERR_PAGE_ACCESS');
        }
    }

    /**
     * Nobody's groups or sign-in details are changed when the account opens the administrator (blocked accounts too)
     * or has more Site Manager permissions than the assistant.
     *
     * @param  list<int>  $groups  The groups the account is directly in
     */
    public function requireOrdinaryAccount(Context $ctx, array $groups): void
    {
        if (self::fromAdmin($ctx)) {
            return;
        }

        if (self::adminGroups($groups)) {
            throw ApiException::forbidden('admin_account', 'COM_SITEMANAGER_ERR_ADMIN_ACCOUNT');
        }

        $this->requireNoMorePermissions($ctx, $groups);
        $this->requireNoMoreJoomlaRights($ctx, $groups);
    }

    /**
     * Where a group stands decides what its members may do. A new or moved group may not end up opening the
     * administrator or with more Site Manager permissions, and a group that opens the administrator (or holds one
     * that does) is not moved at all: moved away and back it would let the assistant change its members in between.
     */
    public function requireSafePlace(Context $ctx, int $parent, ?int $group = null): void
    {
        if (self::fromAdmin($ctx)) {
            return;
        }

        if (self::adminGroups([$parent])) {
            throw ApiException::forbidden('admin_login_group', 'COM_SITEMANAGER_ERR_ADMIN_LOGIN_PARENT');
        }

        $above = self::path($parent);
        $this->requireNoMorePermissions($ctx, $above);
        $this->requireNoMoreJoomlaRights($ctx, [$parent]);

        if ($group === null) {
            return;
        }

        $branch = self::branch($group);
        $this->requireNoAdminGroups($ctx, $branch);
        $rules = Access::getAssetRules(1);

        // A group can have "Administrator Login" itself and be held back only by a "Denied" above it
        foreach ($branch as $g) {
            $own = \array_slice(self::path($g), (int) array_search($group, self::path($g), true));

            foreach (self::ADMIN_ACTIONS as $action) {
                if ($rules->allow($action, array_merge($above, $own))) {
                    throw ApiException::forbidden('admin_login_group', 'COM_SITEMANAGER_ERR_ADMIN_LOGIN_PARENT');
                }
            }
        }
    }

    /**
     * @param  list<int>  $groups  Groups about to be moved or deleted
     */
    public function requireNoAdminGroups(Context $ctx, array $groups): void
    {
        if (!self::fromAdmin($ctx) && self::adminGroups($groups)) {
            throw ApiException::forbidden('admin_login_group', 'COM_SITEMANAGER_ERR_ADMIN_GROUP_FIXED');
        }
    }

    /**
     * An Undo writes rows straight to the database, past Joomla's models: the same rules for accounts and groups.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    public function requireRestorable(Context $ctx, DatabaseInterface $db, string $table, array $rows): void
    {
        if (self::fromAdmin($ctx) || !\in_array($table, ['#__users', '#__usergroups'], true)) {
            return;
        }

        foreach ($rows as $row) {
            $id  = (int) ($row['id'] ?? 0);
            $now = $db->setQuery($db->createQuery()->select('*')->from($db->quoteName($table))->where($db->quoteName('id') . ' = ' . $id))->loadAssoc();

            if ($table === '#__users') {
                foreach (['email', 'username', 'password'] as $field) {
                    if ($now && \array_key_exists($field, $row) && (string) $row[$field] !== (string) $now[$field]) {
                        $this->requireOrdinaryAccount($ctx, array_map('intval', $db->setQuery(
                            $db->createQuery()->select($db->quoteName('group_id'))->from($db->quoteName('#__user_usergroup_map'))->where($db->quoteName('user_id') . ' = ' . $id)
                        )->loadColumn()));
                        break;
                    }
                }
            } elseif (!$now || (int) $now['parent_id'] !== (int) ($row['parent_id'] ?? 0)) {
                $this->requireSafePlace($ctx, (int) ($row['parent_id'] ?? 0), $now ? $id : null);
            }
        }
    }

    /**
     * @param  list<int>  $groups
     */
    private function requireNoMorePermissions(Context $ctx, array $groups): void
    {
        $all = [];

        foreach ($groups as $g) {
            $all = array_merge($all, self::path((int) $g));
        }

        $more = $this->permissions->beyond($all, $ctx->groups);

        if ($more !== null) {
            throw ApiException::forbidden('more_permissions', 'COM_SITEMANAGER_ERR_MORE_PERMISSIONS', Lang::t('COM_SITEMANAGER_FEATURE_' . strtoupper($more)));
        }
    }

    /**
     * The groups that may write on the site with Joomla's own rights (create, edit, publish or delete articles in the
     * site's own edit form): Author, Editor, Publisher and any group set up like them.
     *
     * @param  list<int>  $groups
     *
     * @return array{write: list<int>, delete: list<int>}
     */
    public static function writerGroups(array $groups): array
    {
        $out = ['write' => [], 'delete' => []];

        foreach (array_map('intval', $groups) as $g) {
            foreach (['core.create', 'core.edit', 'core.edit.own', 'core.edit.state', 'core.delete'] as $action) {
                if ($g > 0 && (Access::checkGroup($g, $action) || Access::checkGroup($g, $action, 'com_content'))) {
                    $out[$action === 'core.delete' ? 'delete' : 'write'][] = $g;
                }
            }
        }

        return ['write' => array_values(array_unique($out['write'])), 'delete' => array_values(array_unique($out['delete']))];
    }

    /**
     * An account in such a group works on the site outside Site Manager: no token, so no master switch, no limit, no
     * approval and no log. The assistant only makes or changes one when it may do the same itself through Site
     * Manager: Content on Write for everything (Modify when the group may delete).
     *
     * @param  list<int>  $groups
     */
    private function requireNoMoreJoomlaRights(Context $ctx, array $groups): void
    {
        $writers = self::writerGroups($groups);

        foreach (['write' => Features::WRITE, 'delete' => Features::MODIFY] as $kind => $mode) {
            if ($writers[$kind] && ($this->permissions->mode($ctx->groups, 'content') < $mode || $this->permissions->items($ctx->groups, 'content', $mode) !== null)) {
                throw ApiException::forbidden('joomla_rights_group', 'COM_SITEMANAGER_ERR_JOOMLA_RIGHTS_GROUP');
            }
        }
    }

    /**
     * @return list<int>  the groups above a group, from the top, then the group itself
     */
    private static function path(int $group): array
    {
        $g = $group > 0 ? UserGroupsHelper::getInstance()->get($group) : null;

        return $g ? array_values(array_map('intval', (array) ($g->path ?? [$group]))) : [];
    }

    /**
     * @return list<int>  a group and every group under it
     */
    private static function branch(int $group): array
    {
        $out = [$group];

        foreach (UserGroupsHelper::getInstance()->getAll() as $g) {
            if ((int) $g->id !== $group && \in_array($group, self::path((int) $g->id), true)) {
                $out[] = (int) $g->id;
            }
        }

        return $out;
    }
}
