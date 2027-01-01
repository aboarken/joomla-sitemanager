<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\JoomlaRights;
use Aboarken\Component\Sitemanager\Tests\Support\TestServices;
use PHPUnit\Framework\TestCase;

/**
 * Site Manager's permissions stand in for Joomla's rights to create, edit, publish and delete during its requests,
 * and for nothing else.
 */
final class JoomlaRightsTest extends TestCase
{
    public function testEachComponentAnswersToItsPermission(): void
    {
        self::assertSame('content', JoomlaRights::permissionFor('core.edit', 'com_content.article.224'));
        self::assertSame('content', JoomlaRights::permissionFor('core.create', 'com_content.category.8'));
        self::assertSame('content', JoomlaRights::permissionFor('core.edit.state', 'com_contact'));
        self::assertSame('menus', JoomlaRights::permissionFor('core.delete', 'com_menus.menu.2'));
        self::assertSame('modules', JoomlaRights::permissionFor('core.edit', 'com_modules.module.110'));
        self::assertSame('users', JoomlaRights::permissionFor('core.edit', 'com_users'));
        self::assertSame('tasks', JoomlaRights::permissionFor('core.testrun', 'com_scheduler'));
        self::assertSame('content', JoomlaRights::permissionFor('core.execute.transition', 'com_content.article.1'));
    }

    public function testAGroupWithoutATextFilterKeepsItsHtml(): void
    {
        $s = TestServices::make();
        $s->enable(['content' => Features::WRITE], [13]);
        $s->enable(['content' => Features::READ], [14]);
        $p      = $s->permissions();
        $public = ['1' => ['filter_type' => 'NH']];

        self::assertSame([13], JoomlaRights::groupsWithoutTextFilter($p, [1, 13], $public));
        // Reading only, or a filter that was chosen: Joomla's answer stands
        self::assertSame([], JoomlaRights::groupsWithoutTextFilter($p, [1, 14], $public));
        self::assertSame([], JoomlaRights::groupsWithoutTextFilter($p, [1, 13], $public + ['13' => ['filter_type' => 'NH']]));
    }

    public function testOtherRightsAndComponentsKeepJoomlasAnswer(): void
    {
        // Super User, the administrator login, Joomla's own API, options and admin screens are never given
        foreach (['core.admin', 'core.login.admin', 'core.login.api', 'core.api', 'core.manage', 'core.options'] as $action) {
            self::assertNull(JoomlaRights::permissionFor($action, 'com_content'), $action);
        }

        self::assertNull(JoomlaRights::permissionFor('core.edit', 'com_config'));
        self::assertNull(JoomlaRights::permissionFor('core.edit', 'com_installer'));
        self::assertNull(JoomlaRights::permissionFor('core.edit', null));
        self::assertNull(JoomlaRights::permissionFor('core.edit', ''));
    }

    public function testOnlyWriteAndModifyGiveTheRights(): void
    {
        $s = TestServices::make();
        $s->permissions()->saveGroup(10, ['content' => ['mode' => Features::MODIFY], 'menus' => ['mode' => Features::READ], 'redirects' => ['mode' => Features::WRITE]]);
        $s->permissions()->switchGroup(10, true);

        self::assertTrue(JoomlaRights::allows($s->permissions(), [10], 'core.edit', 'com_content.article.1'));
        self::assertTrue(JoomlaRights::allows($s->permissions(), [10], 'core.delete', 'com_content.article.1'));
        // Write: creating and changing, but Joomla's delete right only comes with Modify
        self::assertTrue(JoomlaRights::allows($s->permissions(), [10], 'core.create', 'com_redirect'));
        self::assertTrue(JoomlaRights::allows($s->permissions(), [10], 'core.edit.state', 'com_redirect.link.1'));
        self::assertFalse(JoomlaRights::allows($s->permissions(), [10], 'core.delete', 'com_redirect.link.1'));
        // Read only: Site Manager refuses the change anyway, and Joomla's answer stands
        self::assertFalse(JoomlaRights::allows($s->permissions(), [10], 'core.edit', 'com_menus.menu.2'));
        // Off, and no groups
        self::assertFalse(JoomlaRights::allows($s->permissions(), [10], 'core.edit', 'com_modules.module.1'));
        self::assertFalse(JoomlaRights::allows($s->permissions(), [], 'core.edit', 'com_content.article.1'));
    }

    public function testAPermissionShowsTheItemsTheManagerGroupSees(): void
    {
        $tree   = [1 => ['title' => 'Public', 'parent_id' => 0], 6 => ['title' => 'Manager', 'parent_id' => 1], 8 => ['title' => 'Super Users', 'parent_id' => 1],
            14 => ['title' => 'AI Assistant', 'parent_id' => 1]];
        $levels = [1 => [1], 2 => [6, 2, 8], 3 => [6, 3, 8], 5 => [9], 6 => [8]];

        $s = TestServices::make();
        self::assertSame([], JoomlaRights::viewLevels($s->permissions(), [1, 14], $tree, $levels), 'Nothing without a permission');

        $s->enable(['cache' => Features::WRITE, 'users' => Features::MODIFY], [14]);
        self::assertSame([], JoomlaRights::viewLevels($s->permissions(), [1, 14], $tree, $levels), 'Only permissions on items with an access level count');

        $s->enable(['content' => Features::READ], [14]);
        self::assertSame([1, 2, 3], JoomlaRights::viewLevels($s->permissions(), [1, 14], $tree, $levels), 'Never the level for Super Users only');

        $tree[6]['title'] = 'Redacteurs';
        self::assertSame([1, 2, 3], JoomlaRights::viewLevels($s->permissions(), [1, 14], $tree, $levels), 'A renamed Manager group');

        unset($tree[6]);
        self::assertSame([], JoomlaRights::viewLevels($s->permissions(), [1, 14], $tree, $levels));
    }
}
