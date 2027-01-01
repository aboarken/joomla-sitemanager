<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Permissions;
use Aboarken\Component\Sitemanager\Administrator\Service\StateStore;
use Aboarken\Component\Sitemanager\Tests\Support\Db;
use Aboarken\Component\Sitemanager\Tests\Support\Fs;
use PHPUnit\Framework\TestCase;

final class PermissionsTest extends TestCase
{
    private StateStore $state;

    protected function setUp(): void
    {
        $this->state = new StateStore(Db::create(), Fs::tempDir('perm') . '/sitemanager.stop');
    }

    private function permissions(array $legacyGroups = [8]): Permissions
    {
        return new Permissions($this->state, $legacyGroups);
    }

    public function testEverythingIsOffAfterInstall(): void
    {
        $p = $this->permissions();

        foreach (Features::keys() as $key) {
            self::assertSame(Features::OFF, $p->mode([1, 2, 3, 4, 5, 6, 7, 8], $key), $key . ' must be off after installation');
        }

        self::assertFalse($p->hasAny([8]));
        self::assertFalse($p->hasAny([1, 2]));
        self::assertSame([], $p->all());
    }

    public function testAnUpdateKeepsWhatSuperUsersHad(): void
    {
        $this->state->set('permissions', '{"8":{"siteinfo":{"mode":1,"scope":null},"health":{"mode":1,"scope":null}}}');
        $p = $this->permissions();

        self::assertSame(Features::READ, $p->mode([8], 'siteinfo'));
        self::assertSame(Features::READ, $p->mode([8], 'health'));
    }

    public function testTheSwitchboardOfEarlierVersionsIsConverted(): void
    {
        // Content on Read and write for groups 6 and 8; Database on Read only for 8; Cache on for group 3,
        // but only groups 6 and 8 were allowed to use the API at all
        $this->state->set(StateStore::FEATURES, (string) json_encode([
            'content'  => ['mode' => Features::WRITE, 'groups' => [6, 8]],
            'database' => ['mode' => Features::READ, 'groups' => [8]],
            'cache'    => ['mode' => Features::WRITE, 'groups' => [3]],
            'siteinfo' => ['mode' => Features::OFF, 'groups' => [8]],
        ]));

        $p = $this->permissions([6, 8]);

        // "Read and write" of those versions also allowed deleting: it is Modify now
        self::assertSame(Features::MODIFY, $p->mode([6], 'content'));
        self::assertSame(Features::MODIFY, $p->mode([8], 'content'));
        self::assertSame(Features::READ, $p->mode([8], 'database'));
        self::assertSame(Features::OFF, $p->mode([6], 'database'));
        self::assertSame(Features::OFF, $p->mode([3], 'cache'), 'Group 3 could not use the API before');
        self::assertSame(Features::OFF, $p->mode([8], 'siteinfo'), 'A feature that was off stays off');
        self::assertSame(Features::OFF, $p->mode([8], 'health'), 'A feature never saved gets its default');

        // Converted once and stored: later changes to the old setting no longer matter
        $this->state->set(StateStore::FEATURES, '{}');
        self::assertSame(Features::MODIFY, $this->permissions([6, 8])->mode([6], 'content'));
    }

    public function testEffectiveAccessOfAUserWithSeveralGroups(): void
    {
        $p = $this->permissions();
        $p->saveGroup(2, ['siteinfo' => ['mode' => Features::READ]]);
        $p->switchGroup(2, true);
        $p->saveGroup(6, ['content' => ['mode' => Features::WRITE, 'scope' => ['cat:8']], 'menus' => ['mode' => Features::READ]]);
        $p->switchGroup(6, true);
        $p->saveGroup(7, ['content' => ['mode' => Features::READ, 'scope' => ['cat:9']]]);
        $p->switchGroup(7, true);

        $e = $this->permissions()->effective([1, 2, 6, 7]);

        self::assertEqualsCanonicalizing(['content', 'menus', 'siteinfo'], array_keys($e));
        self::assertSame(Features::WRITE, $e['content']['mode']);
        self::assertSame([6 => Features::WRITE, 7 => Features::READ], $e['content']['groups']);
        self::assertEqualsCanonicalizing(['cat:8', 'cat:9'], $e['content']['read']);
        self::assertSame(['cat:8'], $e['content']['write']);
        self::assertNull($e['menus']['read']);
        self::assertSame([], $e['menus']['write']);
        self::assertSame([2 => Features::READ], $e['siteinfo']['groups']);

        // A user whose groups have nothing
        self::assertSame([], $this->permissions()->effective([1, 3]));
    }

    public function testChosenFoldersIncludeTheFoldersInside(): void
    {
        $scope = ['templates/cassiopeia', '/'];

        self::assertTrue(Permissions::matches('wholesite', 'templates/cassiopeia', $scope));
        self::assertTrue(Permissions::matches('wholesite', 'templates/cassiopeia/html/com_content', $scope));
        self::assertTrue(Permissions::matches('php', '/', $scope));
        self::assertFalse(Permissions::matches('php', 'templates/cassiopeia2', $scope));
        self::assertFalse(Permissions::matches('php', 'templates', $scope));
        self::assertFalse(Permissions::matches('wholesite', 'images', ['/']));
        self::assertFalse(Permissions::matches('wholesite', '*', $scope));

        // Only folders work like this: other items must match exactly
        self::assertFalse(Permissions::matches('content', 'cat:12/x', ['cat:12']));
        self::assertSame('templates/x', Permissions::itemKey('php', '/templates/x/'));
        self::assertSame('/', Permissions::itemKey('wholesite', ''));
    }

    public function testReadAndWriteStoredBefore090BecomesModifyOnce(): void
    {
        // Permissions saved by 0.8: 2 was "Read and write", which also deleted
        $this->state->set(Permissions::STATE_KEY, (string) json_encode([
            '8'  => ['content' => ['mode' => 2, 'scope' => null], 'siteinfo' => ['mode' => 1, 'scope' => null]],
            '10' => ['menus' => ['mode' => 2, 'scope' => ['mainmenu']], 'siteinfo' => ['mode' => 2, 'scope' => null]],
        ]));

        $p = $this->permissions();
        self::assertSame(Features::MODIFY, $p->mode([8], 'content'));
        self::assertSame(Features::READ, $p->mode([8], 'siteinfo'));
        self::assertSame(Features::MODIFY, $p->mode([10], 'menus'));
        self::assertSame(['mainmenu'], $p->all()[10]['menus']['scope'], 'The limit is kept');
        self::assertSame(Features::READ, $p->mode([10], 'siteinfo'), 'A read-only permission stays Read');
        self::assertSame(Permissions::LEVELS_VERSION, $this->state->get(Permissions::STATE_LEVELS));

        // Done once: a Write chosen afterwards stays Write
        $p->saveGroup(10, ['menus' => ['mode' => Features::WRITE]]);
        $p->switchGroup(10, true);
        self::assertSame(Features::WRITE, $this->permissions()->mode([10], 'menus'));
    }

    public function testANewInstallationNeverRaisesWrite(): void
    {
        $p = $this->permissions();
        $p->all();
        $p->saveGroup(10, ['content' => ['mode' => Features::WRITE]]);
        $p->switchGroup(10, true);

        self::assertSame(Features::WRITE, $this->permissions()->mode([10], 'content'));
    }

    public function testModeNames(): void
    {
        self::assertSame('modify', Features::modeName(Features::MODIFY));
        self::assertSame('write', Features::modeName(Features::WRITE));
        self::assertSame(Features::MODIFY, Features::modeFromName('read_write'), 'The old name keeps its meaning');
        self::assertSame(Features::WRITE, Features::modeFromName('write'));
        self::assertSame(Features::MODIFY, Features::modeFromName('7'));
    }

    public function testSavingClampsPositionsAndDropsWhatIsOff(): void
    {
        $p = $this->permissions();
        $p->saveGroup(7, [
            'siteinfo' => ['mode' => Features::WRITE],                  // read-only permission: clamped to Read only
            'database' => ['mode' => 99],                               // clamped to Modify
            'content'  => ['mode' => Features::OFF],                    // off: not stored
            'unknown'  => ['mode' => Features::WRITE],                  // not a permission: dropped
            'cache'    => ['mode' => Features::WRITE, 'scope' => ['site']], // limited to the site cache
        ]);
        $p->switchGroup(7, true);

        $p  = $this->permissions();
        $g7 = $p->forGroup(7);
        self::assertSame(Features::READ, $g7['siteinfo']['mode']);
        self::assertSame(Features::MODIFY, $g7['database']['mode']);
        self::assertSame(Features::OFF, $g7['content']['mode']);
        self::assertSame(['site'], $g7['cache']['scope']);
        self::assertArrayNotHasKey('unknown', $g7);
        self::assertEqualsCanonicalizing(['cache', 'database', 'siteinfo'], array_keys($p->all()[7]));

        // A group with everything off is removed
        $p->saveGroup(7, ['database' => ['mode' => Features::OFF]]);
        $p->switchGroup(7, true);
        self::assertArrayNotHasKey(7, $this->permissions()->all());
    }

    public function testSeveralGroupsGiveTheHighestPositionPerItem(): void
    {
        $p = $this->permissions();
        // Group 6: templates Read only for all templates; group 7: Read and write only for "mytheme"
        $p->saveGroup(6, ['templates' => ['mode' => Features::READ, 'scope' => null], 'files' => ['mode' => Features::WRITE, 'scope' => ['media']]]);
        $p->switchGroup(6, true);
        $p->saveGroup(7, ['templates' => ['mode' => Features::WRITE, 'scope' => ['MyTheme']], 'files' => ['mode' => Features::READ, 'scope' => ['template:mytheme']]]);
        $p->switchGroup(7, true);

        self::assertSame(Features::WRITE, $p->modeFor([6, 7], 'templates', 'mytheme'));
        self::assertSame(Features::READ, $p->modeFor([6, 7], 'templates', 'cassiopeia'));
        self::assertSame(Features::OFF, $p->modeFor([7], 'templates', 'cassiopeia'));
        self::assertSame(Features::WRITE, $p->mode([7], 'templates'), 'Without an item: the highest position for any item');

        self::assertNull($p->items([6, 7], 'templates', Features::READ), 'Group 6 reaches every template');
        self::assertSame(['mytheme'], $p->items([6, 7], 'templates', Features::WRITE));
        self::assertSame(['media', 'template:mytheme'], $p->items([6, 7], 'files', Features::READ));
        self::assertSame(['media'], $p->items([6, 7], 'files', Features::WRITE));
        self::assertSame([], $p->items([2], 'files', Features::READ));

        self::assertSame([6 => Features::READ, 7 => Features::WRITE], $p->groupsWith('templates'));
    }

    public function testTableNamesAreComparedWithoutCase(): void
    {
        $p = $this->permissions();
        $p->saveGroup(7, ['database' => ['mode' => Features::READ, 'scope' => ['#__Content']]]);
        $p->switchGroup(7, true);

        self::assertSame(Features::READ, $p->modeFor([7], 'database', '#__content'));
        self::assertSame(Features::READ, $p->modeFor([7], 'database', '#__CONTENT'));
        self::assertSame(Features::OFF, $p->modeFor([7], 'database', '#__users'));
    }

    public function testBeyondFindsWhatOtherGroupsHaveMore(): void
    {
        $p    = $this->permissions();
        $give = static fn (int $mode, ?array $scope = null, string $approval = '') => ['mode' => $mode, 'scope' => $scope, 'approval' => $approval];
        $p->saveGroup(20, ['content' => $give(Features::WRITE, ['cat:5', 'cat:6']), 'wholesite' => $give(Features::WRITE, ['images'])]);
        $p->switchGroup(20, true);

        $p->saveGroup(21, []);
        $p->switchGroup(21, true);
        self::assertNull($p->beyond([1, 21], [20]), 'a group without permissions has nothing more');

        $p->saveGroup(21, ['content' => $give(Features::WRITE, ['cat:5']), 'wholesite' => $give(Features::READ, ['images/blog'])]);
        $p->switchGroup(21, true);
        self::assertNull($p->beyond([21], [20]), 'less than the own groups, a folder inside an own folder included');

        $p->saveGroup(21, ['database' => $give(Features::READ)]);
        $p->switchGroup(21, true);
        self::assertSame('database', $p->beyond([21], [20]), 'another permission');

        $p->saveGroup(21, ['content' => $give(Features::MODIFY, ['cat:5'])]);
        $p->switchGroup(21, true);
        self::assertSame('content', $p->beyond([21], [20]), 'a higher position');

        $p->saveGroup(21, ['content' => $give(Features::READ, ['cat:9'])]);
        $p->switchGroup(21, true);
        self::assertSame('content', $p->beyond([21], [20]), 'items outside the own limit');

        $p->saveGroup(21, ['content' => $give(Features::READ)]);
        $p->switchGroup(21, true);
        self::assertSame('content', $p->beyond([21], [20]), 'no limit');

        $p->saveGroup(21, ['content' => $give(Features::WRITE, ['cat:5'], Features::APPROVAL_NONE)]);
        $p->switchGroup(21, true);
        self::assertSame('content', $p->beyond([21], [20]), 'fewer approvals');
        self::assertNull($p->beyond([20], [20, 21]), 'the own groups are never more');
    }

    public function testGroupsAreOffByDefaultAndASiteFromBeforeKeepsItsGroupsOn(): void
    {
        // A site set up before groups were off by default: the groups that have a permission stay on, once
        $this->state->set(Permissions::STATE_KEY, (string) json_encode([
            '8' => ['content' => ['mode' => Features::WRITE, 'scope' => null]],
            '6' => ['content' => ['mode' => Features::OFF, 'scope' => null]],
        ]));
        $this->state->set(Permissions::STATE_LEVELS, Permissions::LEVELS_VERSION);
        $this->state->set(Permissions::STATE_SWITCH, '{"7":0}');
        $perms = $this->permissions();

        self::assertTrue($perms->isGroupOn(8));
        self::assertFalse($perms->isGroupOn(6), 'a group without a permission is not turned on');
        self::assertFalse($perms->isGroupOn(7), 'a group that was turned off stays off');
        self::assertSame(Features::WRITE, $perms->mode([8], 'content'));

        // From then on a group is off until it is turned on, also when it gets permissions
        $perms->saveGroup(5, ['content' => ['mode' => Features::READ, 'scope' => null]] + $perms->forGroup(5));
        $again = $this->permissions();
        self::assertFalse($again->isGroupOn(5));
        self::assertSame(Features::OFF, $again->mode([5], 'content'));
        $again->switchGroup(5, true);
        self::assertSame(Features::READ, $this->permissions()->mode([5], 'content'));

        // A new site: nothing is on
        $this->state->set(Permissions::STATE_KEY, '{}');
        $this->state->set(Permissions::STATE_SWITCH, '{}');
        self::assertFalse($this->permissions()->isGroupOn(8));
    }
}
