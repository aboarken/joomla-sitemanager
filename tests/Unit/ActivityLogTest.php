<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ActivityLog;
use Aboarken\Component\Sitemanager\Administrator\Service\Clock;
use Aboarken\Component\Sitemanager\Tests\Support\Db;
use PHPUnit\Framework\TestCase;

final class ActivityLogTest extends TestCase
{
    protected function tearDown(): void
    {
        Clock::freeze(null);
    }

    public function testWriteSearchPurgeCsv(): void
    {
        $log = new ActivityLog(Db::create());
        Clock::freeze(1_800_000_000);
        $old = $log->write(['user_id' => 1, 'username' => 'a', 'feature' => 'files', 'action' => 'files_write', 'result' => 'ok', 'target' => 'path=images/x']);
        Clock::freeze(1_800_000_000 + 100 * 86400);
        $log->write(['user_id' => 2, 'username' => 'b', 'feature' => 'database', 'action' => 'db_query', 'result' => 'refused', 'status' => 403, 'target' => '=cmd|calc']);

        self::assertGreaterThan(0, $old);
        self::assertSame(2, $log->search([])['total']);
        self::assertSame(1, $log->search(['feature' => 'files'])['total']);
        self::assertSame(1, $log->search(['result' => 'refused'])['total']);
        self::assertSame(1, $log->search(['user_id' => 2])['total']);
        self::assertSame(1, $log->search(['search' => 'images'])['total']);

        $csv = $log->csv([]);
        self::assertStringContainsString('db_query', $csv);
        // Spreadsheet formulas are neutralised
        self::assertStringContainsString("'=cmd|calc", $csv);

        $log->markRestored($old);
        self::assertNotNull($log->get($old)->restored);

        self::assertSame(1, $log->purge(90));
        self::assertSame(1, $log->search([])['total']);
    }

    public function testNoUpdateOrDeleteMethodsForTheApi(): void
    {
        // The only removal is the retention purge; there is no method to edit or delete one entry
        $methods = get_class_methods(ActivityLog::class);
        self::assertNotContains('delete', $methods);
        self::assertNotContains('update', $methods);
    }
}
