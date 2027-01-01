<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\AccessOverview;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Permissions;
use Aboarken\Component\Sitemanager\Administrator\Service\StateStore;
use Aboarken\Component\Sitemanager\Tests\Support\Db;
use Aboarken\Component\Sitemanager\Tests\Support\Fs;
use Joomla\Database\DatabaseInterface;
use PHPUnit\Framework\TestCase;

/**
 * The Dashboard's "Who has access" list.
 */
final class AccessOverviewTest extends TestCase
{
    /** Joomla's default group tree: id => parent */
    private const TREE = [1 => 0, 2 => 1, 3 => 2, 4 => 3, 5 => 4, 6 => 1, 7 => 6, 8 => 1, 9 => 1];

    private DatabaseInterface $db;

    private Permissions $permissions;

    protected function setUp(): void
    {
        $this->db = Db::create();

        foreach (
            [
            'CREATE TABLE #__users ("id" INTEGER PRIMARY KEY, "name" TEXT NOT NULL, "username" TEXT NOT NULL, "block" INTEGER NOT NULL DEFAULT 0, "activation" TEXT NOT NULL DEFAULT \'\', "requireReset" INTEGER NOT NULL DEFAULT 0)',
            'CREATE TABLE #__user_usergroup_map ("user_id" INTEGER NOT NULL, "group_id" INTEGER NOT NULL)',
            'CREATE TABLE #__user_profiles ("user_id" INTEGER NOT NULL, "profile_key" TEXT NOT NULL, "profile_value" TEXT NOT NULL, "ordering" INTEGER NOT NULL DEFAULT 0)',
            'CREATE TABLE #__extensions ("extension_id" INTEGER PRIMARY KEY, "type" TEXT NOT NULL, "element" TEXT NOT NULL, "folder" TEXT NOT NULL, "enabled" INTEGER NOT NULL, "params" TEXT NOT NULL)',
            ] as $sql
        ) {
            $this->db->setQuery($sql)->execute();
        }

        $this->permissions = new Permissions(new StateStore($this->db, Fs::tempDir('who') . '/sitemanager.stop'), [8]);
        $this->permissions->saveGroup(8, ['siteinfo' => ['mode' => 1, 'scope' => null], 'health' => ['mode' => 1, 'scope' => null]]);
        $this->permissions->switchGroup(8, true);
        $this->plugins(true, true, null);
    }

    private function user(int $id, string $name, array $groups, bool $blocked = false, bool $token = false): void
    {
        $this->db->setQuery('INSERT INTO #__users (id, name, username, block) VALUES (' . $id . ', ' . $this->db->quote($name) . ', ' . $this->db->quote(strtolower($name)) . ', ' . (int) $blocked . ')')->execute();

        foreach ($groups as $g) {
            $this->db->setQuery('INSERT INTO #__user_usergroup_map VALUES (' . $id . ', ' . (int) $g . ')')->execute();
        }

        if ($token) {
            $this->db->setQuery("INSERT INTO #__user_profiles VALUES ($id, 'joomlatoken.token', 'abc', 1), ($id, 'joomlatoken.enabled', '1', 2)")->execute();
        }
    }

    private function plugins(bool $user, bool $auth, ?array $allowedGroups): void
    {
        $params = $allowedGroups === null ? '{}' : (string) json_encode(['allowedUserGroups' => array_map('strval', $allowedGroups)]);
        $this->db->setQuery('DELETE FROM #__extensions')->execute();
        $this->db->setQuery("INSERT INTO #__extensions VALUES (1, 'plugin', 'token', 'user', " . (int) $user . ', ' . $this->db->quote($params) . ')')->execute();
        $this->db->setQuery("INSERT INTO #__extensions VALUES (2, 'plugin', 'token', 'api-authentication', " . (int) $auth . ", '{}')")->execute();
    }

    private function log(int $userId, string $transport, string $created): void
    {
        $this->db->setQuery("INSERT INTO #__sitemanager_log (created, user_id, transport) VALUES ('$created', $userId, '$transport')")->execute();
    }

    private function overview(): AccessOverview
    {
        return new AccessOverview($this->db, $this->permissions);
    }

    /** @return array<string, array<string, mixed>> username => entry */
    private function listed(callable $acl, int $limit = AccessOverview::LIMIT): array
    {
        $out = [];

        // Both lists: those who can connect and those who cannot (yet)
        $all = $this->overview()->users(self::TREE, $acl, $limit);

        foreach ([...$all['users'], ...$all['waiting']] as $u) {
            $out[$u['username']] = $u;
        }

        return $out;
    }

    public function testOnlyUsersWhoseGroupsGivePermissionsAreListed(): void
    {
        // After installation only Super Users have permissions (Site information and Health check, read only)
        $this->user(1, 'Admin', [8], token: true);
        $this->user(2, 'Writer', [3]);
        $this->user(3, 'Visitor', [2]);

        $list = $this->listed(static fn () => true);

        self::assertSame(['admin'], array_keys($list));
        self::assertSame([8], $list['admin']['via']);
        self::assertSame(2, $list['admin']['read']);
        self::assertSame(0, $list['admin']['write']);
        self::assertFalse($list['admin']['critical']);
    }

    public function testPermissionsOfAParentGroupReachTheGroupsBelowIt(): void
    {
        // Registered can read content: Authors, Editors and Publishers are below Registered, so they get it too
        $this->permissions->saveGroup(2, ['content' => ['mode' => Features::READ]]);
        $this->permissions->switchGroup(2, true);
        $this->user(1, 'Publisher', [5]);
        $this->user(2, 'Manager', [6]);

        $list = $this->listed(static fn () => false);

        self::assertSame(['publisher'], array_keys($list), 'Manager is not below Registered');
        self::assertSame([2], $list['publisher']['via'], 'the permission comes from Registered');
        self::assertSame(1, $list['publisher']['read']);
    }

    public function testChangesAndCriticalPermissionsAreCounted(): void
    {
        $this->permissions->saveGroup(7, ['content' => ['mode' => Features::WRITE], 'database' => ['mode' => Features::WRITE], 'menus' => ['mode' => Features::READ]]);
        $this->permissions->switchGroup(7, true);
        $this->permissions->saveGroup(6, ['cache' => ['mode' => Features::WRITE]]);
        $this->permissions->switchGroup(6, true);
        $this->user(1, 'Administrator', [7]);

        $u = $this->listed(static fn () => false)['administrator'];

        self::assertSame([6, 7], $u['via']);
        self::assertSame(3, $u['write']);
        self::assertSame(1, $u['read']);
        self::assertTrue($u['critical'], 'Database is a critical permission');
    }

    public function testBlockedUsersAreCountedButNotListed(): void
    {
        $this->user(1, 'Admin', [8], token: true);
        $this->user(2, 'Former', [8], blocked: true, token: true);

        $result = $this->overview()->users(self::TREE, static fn () => true);

        self::assertSame(['admin'], array_column($result['users'], 'username'));
        self::assertSame(1, $result['total']);
        self::assertSame(1, $result['blocked']);
    }

    public function testTheListStopsAtTheLimitAndCountsTheRest(): void
    {
        foreach (range(1, 5) as $i) {
            $this->user($i, 'User ' . $i, [8], token: true);
        }

        $result = $this->overview()->users(self::TREE, static fn () => true, 3);

        self::assertSame(['user 1', 'user 2', 'user 3'], array_column($result['users'], 'username'), 'sorted by name');
        self::assertSame(5, $result['total']);
    }

    public function testNobodyIsListedWhenNoGroupHasAPermission(): void
    {
        $this->permissions->saveGroup(8, []);
        $this->permissions->switchGroup(8, true);
        $this->user(1, 'Admin', [8]);

        self::assertSame(['users' => [], 'total' => 0, 'waiting' => [], 'waitingTotal' => 0, 'blocked' => 0], $this->overview()->users(self::TREE, static fn () => true));
    }

    public function testConnectChecksShowWhatJoomlaStillNeeds(): void
    {
        $this->user(1, 'Ready', [8], token: true);
        $this->user(2, 'Tokenless', [8]);

        $list = $this->listed(static fn (int $id) => $id === 1);

        self::assertSame(['account' => true, 'plugins' => true, 'token' => true, 'groups' => true, 'login' => true, 'acl' => true], $list['ready']['connect']);
        self::assertSame(['account' => true, 'plugins' => true, 'token' => false, 'groups' => true, 'login' => true, 'acl' => false], $list['tokenless']['connect']);
    }

    public function testWebServicesLoginIsOneOfTheChecks(): void
    {
        $this->user(1, 'Ready', [8], token: true);
        $this->user(2, 'Nologin', [8], token: true);

        $users = [];

        $all = $this->overview()->users(self::TREE, static fn () => true, AccessOverview::LIMIT, static fn (int $id) => $id === 1);
        self::assertSame(['ready'], array_column($all['users'], 'username'));

        foreach ([...$all['users'], ...$all['waiting']] as $u) {
            $users[$u['username']] = $u['connect'];
        }

        self::assertTrue($users['ready']['login']);
        self::assertFalse($users['nologin']['login']);
    }

    public function testSuperUsersWithAnActiveTokenAreFound(): void
    {
        $this->user(1, 'Zed', [8], token: true);
        $this->user(2, 'Amy', [8], token: true);
        $this->user(3, 'Tokenless', [8]);
        $this->user(4, 'Blocked', [8], blocked: true, token: true);
        $this->user(5, 'Manager', [6], token: true);
        // A token that is switched off does not count
        $this->user(6, 'Off', [8]);
        $this->db->setQuery("INSERT INTO #__user_profiles VALUES (6, 'joomlatoken.token', 'abc', 1), (6, 'joomlatoken.enabled', '0', 2)")->execute();

        self::assertSame(['amy', 'zed'], $this->overview()->usersWithWorkingToken([8]));
        self::assertSame([], $this->overview()->usersWithWorkingToken([]));
    }

    public function testTokenPluginSettingsAreRespected(): void
    {
        $this->permissions->saveGroup(6, ['content' => ['mode' => Features::READ]]);
        $this->permissions->switchGroup(6, true);
        $this->user(1, 'Manager', [6], token: true);

        // Default: only Super Users may have a token
        self::assertFalse($this->listed(static fn () => true)['manager']['connect']['groups']);

        // Managers allowed; parent groups count, so allowing Registered would not help, but allowing Manager does
        $this->plugins(true, true, [6]);
        self::assertTrue($this->listed(static fn () => true)['manager']['connect']['groups']);

        // An empty list in the plugin means every group may have a token
        $this->plugins(true, true, []);
        self::assertTrue($this->listed(static fn () => true)['manager']['connect']['groups']);

        // One plugin off: nobody can connect
        $this->plugins(true, false, []);
        self::assertFalse($this->listed(static fn () => true)['manager']['connect']['plugins']);
    }

    public function testLastUseCountsOnlyTheApi(): void
    {
        $this->user(1, 'Admin', [8]);
        $this->user(2, 'Quiet', [8]);
        $this->log(1, 'rest', '2026-12-01 10:00:00');
        $this->log(1, 'mcp', '2026-12-09 08:30:00');
        $this->log(1, 'admin', '2026-12-10 09:00:00');
        $this->log(2, 'admin', '2026-12-10 09:00:00');

        $list = $this->listed(static fn () => true);

        self::assertSame('2026-12-09 08:30:00', $list['admin']['lastUse']);
        self::assertNull($list['quiet']['lastUse'], 'work on the admin screens is not API use');
    }

    public function testParentsAreFollowedSafely(): void
    {
        self::assertSame([1, 2, 3, 4], AccessOverview::withParents([4], self::TREE));
        self::assertSame([1, 6, 7, 8], AccessOverview::withParents([7, 8], self::TREE));
        self::assertSame([10, 11], AccessOverview::withParents([10], [10 => 11, 11 => 10]), 'a looping tree ends');
        self::assertSame([12], AccessOverview::withParents([12], self::TREE), 'a group missing from the tree keeps itself');
    }

    public function testRemovingAGroupFromTheTokenPluginTakesItsUsersOffTheList(): void
    {
        $this->user(1, 'Admin', [8], token: true);
        self::assertSame(1, $this->overview()->users(self::TREE, static fn () => true)['total']);
        self::assertSame(['admin'], $this->overview()->usersWithWorkingToken([8], self::TREE));

        // Super Users taken out of "User - Joomla API Token", another group stays
        $this->plugins(true, true, [6]);
        $result = $this->overview()->users(self::TREE, static fn () => true);

        self::assertSame([], $result['users']);
        self::assertSame(0, $result['total']);
        self::assertSame(['admin'], array_column($result['waiting'], 'username'));
        self::assertFalse($result['waiting'][0]['connect']['groups']);
        self::assertSame([], $this->overview()->usersWithWorkingToken([8], self::TREE), 'no warning about a token Joomla refuses');
    }

    public function testWithTheUserPluginOffJoomlaStillAcceptsSuperUsers(): void
    {
        $this->permissions->saveGroup(6, ['content' => ['mode' => Features::READ]]);
        $this->permissions->switchGroup(6, true);
        $this->user(1, 'Admin', [8], token: true);
        $this->user(2, 'Manager', [6], token: true);
        // Its list of groups counts only while the plugin is on
        $this->plugins(false, true, [6]);

        self::assertSame(['admin'], array_column($this->overview()->users(self::TREE, static fn () => true)['users'], 'username'));
        self::assertSame(['on' => true, 'userPlugin' => false, 'groups' => [8]], $this->overview()->tokenRules());
        self::assertSame(['admin'], $this->overview()->usersWithWorkingToken([8], self::TREE));

        $this->plugins(true, false, [8]);
        self::assertSame([], $this->overview()->usersWithWorkingToken([8], self::TREE), 'no token works without the authentication plugin');
    }

    public function testAccountsJoomlaRefusesCannotConnect(): void
    {
        $this->user(1, 'Fine', [8], token: true);
        $this->user(2, 'Reset', [8], token: true);
        $this->user(3, 'Pending', [8], token: true);
        $this->db->setQuery("UPDATE #__users SET \"requireReset\" = 1 WHERE id = 2")->execute();
        $this->db->setQuery("UPDATE #__users SET activation = 'abc' WHERE id = 3")->execute();
        // Joomla's installer stores "0" for the first Super User: activated
        $this->db->setQuery("UPDATE #__users SET activation = '0' WHERE id = 1")->execute();

        $result = $this->overview()->users(self::TREE, static fn () => true);

        self::assertSame(['fine'], array_column($result['users'], 'username'));
        self::assertSame(['pending', 'reset'], array_column($result['waiting'], 'username'));
        self::assertSame(['fine'], $this->overview()->usersWithWorkingToken([8], self::TREE));
    }

    public function testTokenUsersAreListedSearchedAndPaged(): void
    {
        $this->user(1, 'Zed', [8], token: true);
        $this->user(2, 'Amy', [2], token: true);
        $this->user(3, 'Tokenless', [8]);
        $this->user(4, 'Blocked', [8], blocked: true, token: true);
        $yes  = static fn () => true;
        $list = fn (string $search = '', int $limit = 50, int $start = 0) => $this->overview()->tokenUsers(self::TREE, $yes, $yes, $search, $limit, $start);

        self::assertSame(['amy', 'blocked', 'zed'], array_column($list()['users'], 'username'));
        self::assertSame(3, $list()['total']);
        self::assertSame(['amy'], array_column($list('AM')['users'], 'username'));
        self::assertSame([], $list('%')['users'], 'a wildcard is plain text');
        self::assertSame(['blocked'], array_column($list('', 1, 1)['users'], 'username'));

        $blocked = $list('blocked')['users'][0];
        self::assertTrue($blocked['blocked']);
        self::assertFalse($blocked['connect']['account']);
        self::assertSame([8], $blocked['groups']);
    }

    public function testDisablingATokenSwitchesOnlyThatTokenOff(): void
    {
        $this->user(1, 'Zed', [8], token: true);
        $this->user(2, 'Amy', [8], token: true);
        $this->user(3, 'Tokenless', [8]);
        $overview = $this->overview();

        self::assertSame([1 => 'zed'], $overview->disableTokens([1, 3, 99]));
        self::assertSame([], $overview->disableTokens([1]), 'already off');
        self::assertSame(['amy'], $overview->usersWithWorkingToken([8], self::TREE));
        self::assertSame('abc', $this->db->setQuery("SELECT profile_value FROM #__user_profiles WHERE user_id = 1 AND profile_key = 'joomlatoken.token'")->loadResult(), 'the token is kept');
    }
}
