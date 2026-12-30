<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\Security\ProtectedList;
use PHPUnit\Framework\TestCase;

final class ProtectedListTest extends TestCase
{
    private ProtectedList $list;

    protected function setUp(): void
    {
        $this->list = new ProtectedList(
            ['site' => 'cassiopeia', 'administrator' => 'atum'],
            static fn (string $type, string $element, int $client, string $folder) => $type === 'component' && $element === 'com_content'
        );
    }

    public function testOwnPackage(): void
    {
        self::assertSame('own', $this->list->reason(['type' => 'package', 'element' => 'pkg_sitemanager']));
        self::assertSame('own', $this->list->reason(['type' => 'component', 'element' => 'com_sitemanager']));
        self::assertSame('own', $this->list->reason(['type' => 'plugin', 'element' => 'sitemanager', 'folder' => 'webservices']));
        self::assertSame('own', $this->list->reason(['type' => 'plugin', 'element' => 'sitemanager', 'folder' => 'system']));
    }

    public function testLoginAndTokenPlugins(): void
    {
        self::assertSame('login', $this->list->reason(['type' => 'plugin', 'element' => 'joomla', 'folder' => 'authentication']));
        self::assertSame('login', $this->list->reason(['type' => 'plugin', 'element' => 'anything', 'folder' => 'authentication']));
        self::assertSame('login', $this->list->reason(['type' => 'plugin', 'element' => 'token', 'folder' => 'api-authentication']));
        self::assertSame('login', $this->list->reason(['type' => 'plugin', 'element' => 'token', 'folder' => 'user']));
        self::assertSame('login', $this->list->reason(['type' => 'plugin', 'element' => 'joomla', 'folder' => 'user']));
        self::assertSame('login', $this->list->reason(['type' => 'component', 'element' => 'com_users']));
        self::assertSame('login', $this->list->reason(['type' => 'module', 'element' => 'MOD_LOGIN', 'client_id' => 1]));
    }

    public function testDefaultTemplates(): void
    {
        self::assertSame('default_template', $this->list->reason(['type' => 'template', 'element' => 'cassiopeia', 'client_id' => 0]));
        self::assertSame('default_template', $this->list->reason(['type' => 'template', 'element' => 'atum', 'client_id' => 1]));
        // atum is not the default *site* template
        self::assertNull($this->list->reason(['type' => 'template', 'element' => 'atum', 'client_id' => 0]));
        self::assertNull($this->list->reason(['type' => 'template', 'element' => 'helix_ultimate', 'client_id' => 0]));
    }

    public function testCoreCallback(): void
    {
        self::assertSame('core', $this->list->reason(['type' => 'component', 'element' => 'com_content']));
        self::assertTrue($this->list->isProtected(['type' => 'component', 'element' => 'com_content']));
        self::assertFalse($this->list->isProtected(['type' => 'component', 'element' => 'com_somethirdparty']));
        self::assertNull((new ProtectedList())->reason(['type' => 'component', 'element' => 'com_content']));
    }

    public function testOwnFiles(): void
    {
        foreach (
            [
            'administrator/components/com_sitemanager/config.xml',
            'Administrator/Components/com_sitemanager',
            'api/components/com_sitemanager/src/Controller/SitemanagerController.php',
            'plugins/system/sitemanager/src/Extension/Sitemanager.php',
            'plugins/webservices/sitemanager',
            'media/com_sitemanager/js/admin.js',
            'administrator/manifests/packages/pkg_sitemanager.xml',
            'administrator/language/en-GB/com_sitemanager.ini',
            'language/fr-FR/plg_system_sitemanager.sys.ini',
            ] as $path
        ) {
            self::assertTrue(ProtectedList::isOwnFile($path), $path);
        }

        self::assertFalse(ProtectedList::isOwnFile('plugins/system/sitemanager2/x.php'));
        self::assertFalse(ProtectedList::isOwnFile('images/com_sitemanager.png'));
    }
}
