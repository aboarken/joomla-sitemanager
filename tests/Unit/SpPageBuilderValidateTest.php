<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\PageBuilder\Adapter\SpPageBuilderAdapter;
use Aboarken\Component\Sitemanager\Tests\Support\Db;
use PHPUnit\Framework\TestCase;

/**
 * Checking SP Page Builder page content before it is saved, including nested rows: the editor stores a row placed
 * inside a column as {"type": "inner_row", "columns": [...]} in that column's add-on list, without a name.
 */
final class SpPageBuilderValidateTest extends TestCase
{
    private SpPageBuilderAdapter $adapter;

    protected function setUp(): void
    {
        $this->adapter = new SpPageBuilderAdapter(Db::create(), SM_TEST_TMP);
    }

    private static function addon(string $name = 'heading'): array
    {
        return ['id' => 1, 'name' => $name, 'visibility' => true, 'settings' => ['title' => 'Hello']];
    }

    /** @param array<int, array<string, mixed>> $columns */
    private static function inner(array $columns, bool $typed = true): array
    {
        $row = ['id' => 2, 'visibility' => true, 'layout' => '6,6', 'settings' => [], 'columns' => $columns];

        return $typed ? ['type' => 'inner_row'] + $row : $row;
    }

    /** @param array<int, mixed> $addons */
    private static function col(array $addons): array
    {
        return ['id' => 3, 'class_name' => 'col-md-6', 'settings' => [], 'addons' => $addons];
    }

    /** @param array<int, mixed> $columns */
    private static function page(array $columns): array
    {
        return ['content' => [['id' => 4, 'settings' => [], 'columns' => $columns]]];
    }

    private function refused(array $data, string $key, string $path): void
    {
        try {
            $this->adapter->validate($data, false);
            self::fail('The content was accepted');
        } catch (ApiException $e) {
            self::assertSame(422, $e->status);
            self::assertStringContainsString($key, $e->getMessage());
            self::assertStringContainsString('(' . $path, $e->getMessage());
        }
    }

    public function testANestedRowIsAccepted(): void
    {
        $data = self::page([
            self::col([self::addon(), self::inner([self::col([self::addon('text_block')]), self::col([self::addon('image')])])]),
            self::col([self::addon('button')]),
        ]);

        $this->adapter->validate($data, false);
        $this->adapter->validate(['content' => json_encode($data['content'])], false);

        $this->addToAssertionCount(2);
    }

    public function testANestedRowWithoutTheTypeMarkerIsAccepted(): void
    {
        // Older data: only columns, no name and no "type"
        $this->adapter->validate(self::page([self::col([self::inner([self::col([self::addon()])], false)])]), false);

        $this->addToAssertionCount(1);
    }

    public function testAnEmptyNestedRowIsAccepted(): void
    {
        $this->adapter->validate(self::page([self::col([self::inner([self::col([])])])]), false);

        $this->addToAssertionCount(1);
    }

    public function testAnAddOnWithoutANameIsStillRefused(): void
    {
        $this->refused(self::page([self::col([self::addon(), ['settings' => []]])]), 'COM_SITEMANAGER_ERR_PAGE_ADDON', '0.0.1');
    }

    public function testAnAddOnWithoutANameInsideANestedRowIsRefusedWithItsFullPosition(): void
    {
        // Row 0, column 1, item 0 is the nested row; its column 1, add-on 2 has no name
        $nested = self::inner([self::col([self::addon()]), self::col([self::addon(), self::addon(), ['settings' => []]])]);

        $this->refused(self::page([self::col([self::addon()]), self::col([$nested])]), 'COM_SITEMANAGER_ERR_PAGE_ADDON', '0.1.0.1.2');
    }

    public function testANestedRowWithoutColumnsIsRefused(): void
    {
        $this->refused(self::page([self::col([['type' => 'inner_row', 'settings' => []]])]), 'COM_SITEMANAGER_ERR_PAGE_ROW', '0.0.0');
        $this->refused(self::page([self::col([['type' => 'inner_row', 'columns' => 'x']])]), 'COM_SITEMANAGER_ERR_PAGE_ROW', '0.0.0');
    }

    public function testABadColumnInsideANestedRowIsRefused(): void
    {
        $bad = self::inner([self::col([self::addon()]), ['addons' => 'not a list']]);

        $this->refused(self::page([self::col([$bad])]), 'COM_SITEMANAGER_ERR_PAGE_COLUMN', '0.0.0.1');
    }

    public function testRowsNestedTooDeepAreRefused(): void
    {
        $three = self::inner([self::col([self::inner([self::col([self::inner([self::col([self::addon()])])])])])]);
        $this->adapter->validate(self::page([self::col([$three])]), false);

        // The fourth level: row 0, then column 0 / item 0 four times
        $four = self::inner([self::col([$three])]);
        $this->refused(self::page([self::col([$four])]), 'COM_SITEMANAGER_ERR_PAGE_NESTING', '0.0.0.0.0.0.0.0.0, 3');
    }
}
