<?php

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\Clock;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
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

    public function testDefaultsAfterInstall(): void
    {
        $features = $this->state->features();
        self::assertCount(23, $features);
        self::assertSame(Features::READ, $features['siteinfo']['mode']);
        self::assertSame(Features::READ, $features['health']['mode']);

        foreach ($features as $key => $f) {
            if (!\in_array($key, ['siteinfo', 'health'], true)) {
                self::assertSame(Features::OFF, $f['mode'], $key . ' must be off after installation');
            }

            self::assertSame([8], $f['groups']);
        }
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

    public function testSaveFeaturesClampsAndPersists(): void
    {
        $this->state->saveFeatures([
            'siteinfo' => ['mode' => Features::WRITE],          // read-only feature: clamped to READ
            'files'    => ['mode' => Features::WRITE, 'groups' => [7, 8, 8, 0]],
            'unknown'  => ['mode' => 2],
            'database' => ['mode' => 99, 'groups' => []],
        ]);
        $this->state->reload();
        $f = $this->state->features();
        self::assertSame(Features::READ, $f['siteinfo']['mode']);
        self::assertSame(Features::WRITE, $f['files']['mode']);
        self::assertSame([7, 8], $f['files']['groups']);
        self::assertSame(Features::WRITE, $f['database']['mode']);
        self::assertSame([8], $f['database']['groups']);
        self::assertArrayNotHasKey('unknown', $f);
    }

    public function testRefusalStreak(): void
    {
        self::assertSame(1, $this->state->incrementRefusals());
        self::assertSame(2, $this->state->incrementRefusals());
        $this->state->resetRefusals();
        self::assertSame(0, $this->state->getInt(StateStore::REFUSAL_STREAK));
    }

    public function testPresets(): void
    {
        $full = Features::preset('full');
        self::assertSame(Features::WRITE, $full['database']);
        self::assertSame(Features::READ, $full['siteinfo']);
        $look = Features::preset('look');

        foreach ($look as $key => $mode) {
            $risk = Features::risk($key);
            self::assertSame(\in_array($risk, ['low', 'medium'], true) ? Features::READ : Features::OFF, $mode, $key);
        }

        self::assertSame(Features::OFF, Features::preset('editor')['php']);
        self::assertSame(Features::WRITE, Features::preset('designer')['templates']);
    }
}
