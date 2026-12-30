<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\ConsoleCommands;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which Joomla console commands can be run, and what may be passed to them.
 */
final class ConsoleCommandsTest extends TestCase
{
    public function testOnlyListedCommandsExist(): void
    {
        self::assertTrue(ConsoleCommands::exists('cache:clean'));

        // Commands that change accounts, settings or what is installed are not offered at all
        foreach (['user:add', 'user:addtogroup', 'user:reset-password', 'config:set', 'extension:install', 'extension:remove', 'core:update', 'database:import'] as $command) {
            self::assertFalse(ConsoleCommands::exists($command), $command);
        }
    }

    public function testReadAndWrite(): void
    {
        self::assertFalse(ConsoleCommands::isWrite('extension:list'));
        self::assertTrue(ConsoleCommands::isWrite('cache:clean'));
        self::assertFalse(ConsoleCommands::isWrite('maintenance:database'));
        self::assertTrue(ConsoleCommands::isWrite('maintenance:database', ['fix' => true]), 'An option can turn a look into a change');
    }

    public function testArgumentsAreBuiltFromCheckedValuesOnly(): void
    {
        self::assertSame(['expired'], ConsoleCommands::buildArgs('cache:clean', ['expired' => true], []));
        self::assertSame(['--id=5'], ConsoleCommands::buildArgs('scheduler:run', [], ['id' => 5]));
        self::assertSame(['--type=plugin'], ConsoleCommands::buildArgs('extension:list', [], ['type' => 'plugin']));
    }

    public static function refusedInput(): array
    {
        return [
            ['user:add', [], []],
            ['scheduler:run', [], ['id' => "5\n"]],
            ['scheduler:run', [], ['id' => '5 --all']],
            ['scheduler:run', [], ['id' => '-1']],
            ['scheduler:run', [], ['live-site' => 'https://evil.example']],
            ['extension:list', [], ['type' => 'plugin --help']],
            ['extension:list', [], ['type' => '@/etc/passwd']],
            ['cache:clean', ['expired' => '--help'], []],
            ['cache:clean', ['other' => 'x'], []],
        ];
    }

    #[DataProvider('refusedInput')]
    public function testAnythingElseIsRefused(string $command, array $arguments, array $options): void
    {
        $this->expectException(ApiException::class);
        ConsoleCommands::buildArgs($command, $arguments, $options);
    }
}
