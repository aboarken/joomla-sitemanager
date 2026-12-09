<?php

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

    public function testDefaultsAfterInstallAreForSuperUsersOnly(): void
    {
        $p = $this->permissions();

        self::assertSame(Features::READ, $p->mode([8], 'siteinfo'));
        self::assertSame(Features::READ, $p->mode([8], 'health'));

        foreach (Features::keys() as $key) {
            if (!\in_array($key, ['siteinfo', 'health'], true)) {
                self::assertSame(Features::OFF, $p->mode([8], $key), $key . ' must be off after installation');
            }

            self::assertSame(Features::OFF, $p->mode([2, 3, 4, 5, 6, 7], $key), $key . ' must be off for other groups');
        }

        self::assertTrue($p->hasAny([8]));
        self::assertFalse($p->hasAny([1, 2]));
        self::assertSame([8], array_keys($p->all()));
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

        self::assertSame(Features::WRITE, $p->mode([6], 'content'));
        self::assertSame(Features::WRITE, $p->mode([8], 'content'));
        self::assertSame(Features::READ, $p->mode([8], 'database'));
        self::assertSame(Features::OFF, $p->mode([6], 'database'));
        self::assertSame(Features::OFF, $p->mode([3], 'cache'), 'Group 3 could not use the API before');
        self::assertSame(Features::OFF, $p->mode([8], 'siteinfo'), 'A feature that was off stays off');
        self::assertSame(Features::READ, $p->mode([8], 'health'), 'A feature never saved keeps its default');

        // Converted once and stored: later changes to the old setting no longer matter
        $this->state->set(StateStore::FEATURES, '{}');
        self::assertSame(Features::WRITE, $this->permissions([6, 8])->mode([6], 'content'));
    }

    public function testEffectiveAccessOfAUserWithSeveralGroups(): void
    {
        $p = $this->permissions();
        $p->saveGroup(2, ['siteinfo' => ['mode' => Features::READ]]);
        $p->saveGroup(6, ['content' => ['mode' => Features::WRITE, 'scope' => ['cat:8']], 'menus' => ['mode' => Features::READ]]);
        $p->saveGroup(7, ['content' => ['mode' => Features::READ, 'scope' => ['cat:9']]]);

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

    public function testSavingClampsPositionsAndDropsWhatIsOff(): void
    {
        $p = $this->permissions();
        $p->saveGroup(7, [
            'siteinfo' => ['mode' => Features::WRITE],                  // read-only permission: clamped to Read only
            'database' => ['mode' => 99],                               // clamped to Read and write
            'content'  => ['mode' => Features::OFF],                    // off: not stored
            'unknown'  => ['mode' => Features::WRITE],                  // not a permission: dropped
            'cache'    => ['mode' => Features::WRITE, 'scope' => ['site']], // limited to the site cache
        ]);

        $p  = $this->permissions();
        $g7 = $p->forGroup(7);
        self::assertSame(Features::READ, $g7['siteinfo']['mode']);
        self::assertSame(Features::WRITE, $g7['database']['mode']);
        self::assertSame(Features::OFF, $g7['content']['mode']);
        self::assertSame(['site'], $g7['cache']['scope']);
        self::assertArrayNotHasKey('unknown', $g7);
        self::assertEqualsCanonicalizing(['cache', 'database', 'siteinfo'], array_keys($p->all()[7]));

        // A group with everything off is removed
        $p->saveGroup(7, ['database' => ['mode' => Features::OFF]]);
        self::assertArrayNotHasKey(7, $this->permissions()->all());
    }

    public function testSeveralGroupsGiveTheHighestPositionPerItem(): void
    {
        $p = $this->permissions();
        // Group 6: templates Read only for all templates; group 7: Read and write only for "mytheme"
        $p->saveGroup(6, ['templates' => ['mode' => Features::READ, 'scope' => null], 'files' => ['mode' => Features::WRITE, 'scope' => ['media']]]);
        $p->saveGroup(7, ['templates' => ['mode' => Features::WRITE, 'scope' => ['MyTheme']], 'files' => ['mode' => Features::READ, 'scope' => ['template:mytheme']]]);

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

        self::assertSame(Features::READ, $p->modeFor([7], 'database', '#__content'));
        self::assertSame(Features::READ, $p->modeFor([7], 'database', '#__CONTENT'));
        self::assertSame(Features::OFF, $p->modeFor([7], 'database', '#__users'));
    }
}
