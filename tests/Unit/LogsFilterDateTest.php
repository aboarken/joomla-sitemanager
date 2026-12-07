<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Admin\AdminSupport;
use PHPUnit\Framework\TestCase;

final class LogsFilterDateTest extends TestCase
{
    public function testDayMonthYearIsRead(): void
    {
        self::assertSame('2026-12-07', AdminSupport::filterDate('07-12-2026'));
        self::assertSame('2026-02-03', AdminSupport::filterDate('3-2-2026'));
    }

    public function testYearMonthDayStillWorks(): void
    {
        self::assertSame('2026-12-07', AdminSupport::filterDate('2026-12-07'));
    }

    public function testAnythingElseIsDropped(): void
    {
        self::assertSame('', AdminSupport::filterDate('31-02-2026'));
        self::assertSame('', AdminSupport::filterDate('12/07/2026'));
        self::assertSame('', AdminSupport::filterDate("07-12-2026' OR 1=1"));
        self::assertSame('', AdminSupport::filterDate(''));
    }
}
