<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\Clock;
use Aboarken\Component\Sitemanager\Administrator\Service\StateStore;
use Aboarken\Component\Sitemanager\Tests\Support\Db;
use Aboarken\Component\Sitemanager\Tests\Support\Fs;
use PHPUnit\Framework\TestCase;

final class StateStoreTest extends TestCase
{
    private string $stop;

    private StateStore $state;

    protected function setUp(): void
    {
        $this->stop  = Fs::tempDir('state') . '/sitemanager.stop';
        $this->state = new StateStore(Db::create(), $this->stop);
    }

    protected function tearDown(): void
    {
        Clock::freeze(null);
    }

    public function testMasterIsOffAfterInstall(): void
    {
        self::assertFalse($this->state->isMasterOn());
        self::assertFalse($this->state->isStopped());
    }

    public function testTurnOnUntilTurnedOff(): void
    {
        $this->state->turnOn(0);
        self::assertTrue($this->state->isMasterOn());
        self::assertFalse($this->state->isExpired());
        $this->state->turnOff();
        self::assertFalse($this->state->isMasterOn());
    }

    public function testTimeLimit(): void
    {
        Clock::freeze(1_800_000_000);
        $this->state->turnOn(3600);
        self::assertTrue($this->state->isMasterOn());

        Clock::freeze(1_800_000_000 + 3599);
        self::assertTrue($this->state->isMasterOn());
        self::assertFalse($this->state->isExpired());

        Clock::freeze(1_800_000_000 + 3600);
        self::assertFalse($this->state->isMasterOn());
        self::assertTrue($this->state->isExpired());

        $this->state->turnOff();
        self::assertFalse($this->state->isExpired());
    }

    public function testStopFile(): void
    {
        $this->state->turnOn(0);
        touch($this->stop);
        self::assertTrue($this->state->stopFileExists());
        self::assertTrue($this->state->isStopped());
        self::assertFalse($this->state->isMasterOn());
        unlink($this->stop);
        self::assertTrue($this->state->isMasterOn());
    }

    public function testEmergencyStopButton(): void
    {
        $this->state->turnOn(0);
        $this->state->emergencyStop();
        self::assertTrue($this->state->isStopped());
        self::assertFalse($this->state->isMasterOn());
        // Turning on again clears the stop
        $this->state->turnOn(0);
        self::assertFalse($this->state->isStopped());
    }

    public function testRefusalStreak(): void
    {
        self::assertSame(1, $this->state->incrementRefusals());
        self::assertSame(2, $this->state->incrementRefusals());
        $this->state->resetRefusals();
        self::assertSame(0, $this->state->getInt(StateStore::REFUSAL_STREAK));
    }
}
