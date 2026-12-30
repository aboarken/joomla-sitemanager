<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Clock;
use Aboarken\Component\Sitemanager\Administrator\Service\RateLimiter;
use Aboarken\Component\Sitemanager\Tests\Support\Db;
use PHPUnit\Framework\TestCase;

final class RateLimiterTest extends TestCase
{
    protected function tearDown(): void
    {
        Clock::freeze(null);
    }

    public function testLimitPerWindow(): void
    {
        Clock::freeze(1_800_000_020);
        $rl = new RateLimiter(Db::create());

        for ($i = 0; $i < 3; $i++) {
            $rl->hit('token-a', 3);
        }

        try {
            $rl->hit('token-a', 3);
            self::fail('No 429');
        } catch (ApiException $e) {
            self::assertSame(429, $e->status);
            self::assertSame('rate_limited', $e->errorCode);
            self::assertSame(40, $e->details['retry_after']);
        }

        // Another token has its own bucket
        $rl->hit('token-b', 3);

        // Next minute: counting starts again
        Clock::freeze(1_800_000_060);
        self::assertSame(2, $rl->hit('token-a', 3));
    }
}
