<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\Permissions;
use Aboarken\Component\Sitemanager\Tests\Support\TestServices;
use PHPUnit\Framework\TestCase;

/**
 * Safety net for the "Limited to" lists: every action of a permission that can be
 * limited must apply that limit. An action is covered when the gateway applies it
 * (the permission is limited by tool, or the action names a fixed item), or when it
 * is listed below after its handler was reviewed. A new action fails this test until
 * someone checks that it respects the limit and adds it here.
 */
final class LimitCoverageTest extends TestCase
{
    /** Actions whose handler applies the limit itself, reviewed by hand. */
    private const HANDLER_ENFORCED = [
        // the handler filters lists and checks each item (category, tag, field, contact, workflow)
        'content_articles_list' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_articles_get' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_articles_create' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_articles_update' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_articles_delete' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_articles_state' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_articles_checkin' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_articles_feature' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_articles_transition' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_categories_list' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_categories_get' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_categories_create' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_categories_update' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_categories_delete' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_categories_state' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_categories_checkin' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_categories_rebuild' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_tags_list' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_tags_get' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_tags_create' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_tags_update' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_tags_delete' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_tags_state' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_tags_checkin' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_tags_rebuild' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_fields_list' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_fields_get' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_fields_create' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_fields_update' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_fields_delete' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_fields_state' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_fields_checkin' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_field_groups_list' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_field_groups_get' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_field_groups_create' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_field_groups_update' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_field_groups_delete' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_field_groups_state' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_field_groups_checkin' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_contacts_list' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_contacts_get' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_contacts_create' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_contacts_update' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_contacts_delete' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_contacts_state' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_contacts_checkin' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_workflows_list' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        'content_workflow_transitions_list' => 'the handler filters lists and checks each item (category, tag, field, contact, workflow)',
        // the handler checks the section or cache
        'siteinfo_get' => 'the handler checks the section or cache',
        'cache_list' => 'the handler checks the section or cache',
        'cache_clear' => 'the handler checks the section or cache',
        // the handler checks the settings group of every key
        'config_get' => 'the handler checks the settings group of every key',
        'config_update' => 'the handler checks the settings group of every key',
        // the handler filters and checks the command
        'console_list' => 'the handler filters and checks the command',
        'console_read' => 'the handler filters and checks the command',
        'console_run' => 'the handler filters and checks the command',
        // the SQL guard and table list follow the chosen tables
        'db_tables' => 'the SQL guard and table list follow the chosen tables',
        'db_describe' => 'the SQL guard and table list follow the chosen tables',
        'db_query' => 'the SQL guard and table list follow the chosen tables',
        'db_execute' => 'the SQL guard and table list follow the chosen tables',
        // the handler filters and checks the extension
        'extensions_list' => 'the handler filters and checks the extension',
        'extensions_get' => 'the handler filters and checks the extension',
        'extensions_update' => 'the handler filters and checks the extension',
        'extensions_enable' => 'the handler filters and checks the extension',
        'extensions_disable' => 'the handler filters and checks the extension',
        'updates_check' => 'the handler filters and checks the extension',
        'updates_list' => 'the handler filters and checks the extension',
        'updates_install' => 'the handler filters and checks the extension',
        // FileService checks the folder of every path
        'files_areas' => 'FileService checks the folder of every path',
        'files_list' => 'FileService checks the folder of every path',
        'files_read' => 'FileService checks the folder of every path',
        'files_write' => 'FileService checks the folder of every path',
        'files_move' => 'FileService checks the folder of every path',
        'files_copy' => 'FileService checks the folder of every path',
        'files_delete' => 'FileService checks the folder of every path',
        'folders_create' => 'FileService checks the folder of every path',
        'folders_move' => 'FileService checks the folder of every path',
        'folders_copy' => 'FileService checks the folder of every path',
        'folders_delete' => 'FileService checks the folder of every path',
        'folders_zip' => 'FileService checks the folder of every path',
        'folders_unzip' => 'FileService checks the folder of every path',
        'files_search' => 'FileService checks the folder of every path',
        'php_list' => 'FileService checks the folder of every path',
        'php_read' => 'FileService checks the folder of every path',
        'php_write' => 'FileService checks the folder of every path',
        'php_delete' => 'FileService checks the folder of every path',
        'php_lint' => 'FileService checks the folder of every path',
        'php_overrides_list' => 'FileService checks the folder of every path',
        // the handler filters and checks the menu
        'menus_list' => 'the handler filters and checks the menu',
        'menus_get' => 'the handler filters and checks the menu',
        'menus_create' => 'the handler filters and checks the menu',
        'menus_update' => 'the handler filters and checks the menu',
        'menus_delete' => 'the handler filters and checks the menu',
        'menus_items_list' => 'the handler filters and checks the menu',
        'menus_items_get' => 'the handler filters and checks the menu',
        'menus_items_create' => 'the handler filters and checks the menu',
        'menus_items_update' => 'the handler filters and checks the menu',
        'menus_items_delete' => 'the handler filters and checks the menu',
        'menus_items_state' => 'the handler filters and checks the menu',
        'menus_items_checkin' => 'the handler filters and checks the menu',
        'menus_items_rebuild' => 'the handler filters and checks the menu',
        'menus_types_list' => 'the handler filters and checks the menu',
        // the handler filters and checks the position
        'modules_list' => 'the handler filters and checks the position',
        'modules_get' => 'the handler filters and checks the position',
        'modules_create' => 'the handler filters and checks the position',
        'modules_update' => 'the handler filters and checks the position',
        'modules_delete' => 'the handler filters and checks the position',
        'modules_state' => 'the handler filters and checks the position',
        'modules_checkin' => 'the handler filters and checks the position',
        'modules_assign' => 'the handler filters and checks the position',
        'modules_positions' => 'the handler filters and checks the position',
        'modules_types_list' => 'the handler filters and checks the position',
        // the handler checks the language and client
        'overrides_list' => 'the handler checks the language and client',
        'overrides_strings' => 'the handler checks the language and client',
        'overrides_get' => 'the handler checks the language and client',
        'overrides_save' => 'the handler checks the language and client',
        'overrides_delete' => 'the handler checks the language and client',
        // the handler filters and checks the builder
        'pages_builders' => 'the handler filters and checks the builder',
        'pages_list' => 'the handler filters and checks the builder',
        'pages_get' => 'the handler filters and checks the builder',
        'pages_update' => 'the handler filters and checks the builder',
        'pages_create' => 'the handler filters and checks the builder',
        'pages_delete' => 'the handler filters and checks the builder',
        // the handler filters and checks the task
        'tasks_list' => 'the handler filters and checks the task',
        'tasks_get' => 'the handler filters and checks the task',
        'tasks_enable' => 'the handler filters and checks the task',
        'tasks_disable' => 'the handler filters and checks the task',
        'tasks_run' => 'the handler filters and checks the task',
        // the handler filters and checks the template
        'templates_list' => 'the handler filters and checks the template',
        'templates_styles_get' => 'the handler filters and checks the template',
        'templates_styles_update' => 'the handler filters and checks the template',
        'templates_styles_duplicate' => 'the handler filters and checks the template',
        'templates_styles_set_default' => 'the handler filters and checks the template',
        'templates_styles_delete' => 'the handler filters and checks the template',
        'templates_files_areas' => 'the handler filters and checks the template',
        'templates_files_list' => 'the handler filters and checks the template',
        'templates_files_read' => 'the handler filters and checks the template',
        'templates_files_write' => 'the handler filters and checks the template',
        'templates_files_move' => 'the handler filters and checks the template',
        'templates_files_copy' => 'the handler filters and checks the template',
        'templates_files_delete' => 'the handler filters and checks the template',
        'templates_folders_create' => 'the handler filters and checks the template',
        'templates_folders_move' => 'the handler filters and checks the template',
        'templates_folders_copy' => 'the handler filters and checks the template',
        'templates_folders_delete' => 'the handler filters and checks the template',
        'templates_folders_zip' => 'the handler filters and checks the template',
        'templates_folders_unzip' => 'the handler filters and checks the template',
        'templates_files_search' => 'the handler filters and checks the template',
        // the handler checks the groups of the user or group
        'users_list' => 'the handler checks the groups of the user or group',
        'users_get' => 'the handler checks the groups of the user or group',
        'users_create' => 'the handler checks the groups of the user or group',
        'users_update' => 'the handler checks the groups of the user or group',
        'users_delete' => 'the handler checks the groups of the user or group',
        'users_block' => 'the handler checks the groups of the user or group',
        'users_groups' => 'the handler checks the groups of the user or group',
        'users_activate' => 'the handler checks the groups of the user or group',
        'groups_list' => 'the handler checks the groups of the user or group',
        'groups_get' => 'the handler checks the groups of the user or group',
        'groups_create' => 'the handler checks the groups of the user or group',
        'groups_update' => 'the handler checks the groups of the user or group',
        'groups_delete' => 'the handler checks the groups of the user or group',
    ];

    /** @return list<\Aboarken\Component\Sitemanager\Administrator\Service\ActionDefinition> */
    private function allActions(): array
    {
        $services = TestServices::make();
        $out      = [];

        foreach (glob(__DIR__ . '/../../src/packages/com_sitemanager/administrator/src/Service/Actions/*Actions.php') as $file) {
            $class = 'Aboarken\\Component\\Sitemanager\\Administrator\\Service\\Actions\\' . basename($file, '.php');

            if ((new \ReflectionClass($class))->isAbstract()) {
                continue;
            }

            foreach ((new $class($services))->actions() as $def) {
                $out[] = $def;
            }
        }

        return $out;
    }

    public function testEveryActionAppliesTheLimitOfItsPermission(): void
    {
        $missing = [];
        $count   = 0;

        foreach ($this->allActions() as $def) {
            if ($def->feature === 'system') {
                continue;
            }

            $count++;
            self::assertNotSame('', Permissions::kind($def->feature), $def->name . ': its permission has no kind of limit');

            if (Permissions::kind($def->feature) === 'actions' || $def->item !== null || isset(self::HANDLER_ENFORCED[$def->name])) {
                continue;
            }

            $missing[] = $def->name . ' (' . $def->feature . ')';
        }

        self::assertGreaterThan(150, $count, 'The actions were not found');
        self::assertSame([], $missing, 'These actions are not checked against the "Limited to" list of their permission');
    }

    public function testTheReviewedListHasNoStaleNames(): void
    {
        $names = array_map(static fn ($def) => $def->name, $this->allActions());

        self::assertSame([], array_values(array_diff(array_keys(self::HANDLER_ENFORCED), $names)));
    }
}
