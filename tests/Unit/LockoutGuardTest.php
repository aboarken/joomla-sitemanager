<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\LockoutGuard;
use PHPUnit\Framework\TestCase;

final class LockoutGuardTest extends TestCase
{
    private LockoutGuard $guard;

    protected function setUp(): void
    {
        $this->guard = new LockoutGuard(42);
    }

    private function locked(callable $fn): void
    {
        try {
            $fn();
            self::fail('Lock-out not prevented');
        } catch (ApiException $e) {
            self::assertSame(423, $e->status);
            self::assertSame('lockout', $e->errorCode);
        }
    }

    public function testTokenUserCannotLockThemselvesOut(): void
    {
        $this->locked(fn () => $this->guard->checkUserChange(42, ['delete' => true], true, 5));
        $this->locked(fn () => $this->guard->checkUserChange(42, ['block' => 1], true, 5));
        $this->locked(fn () => $this->guard->checkUserChange(42, ['password' => 'new-secret'], true, 5));
        $this->locked(fn () => $this->guard->checkUserChange(42, ['groups' => [2]], true, 5));
        $this->locked(fn () => $this->guard->checkUserChange(42, ['groups' => [8, 2]], true, 5, true));
        $this->locked(fn () => $this->guard->checkUserChange(42, ['activation' => 'abc'], true, 5));
        $this->locked(fn () => $this->guard->checkUserChange(42, ['requireReset' => 1], true, 5));
    }

    public function testTokenUserMayChangeHarmlessFields(): void
    {
        $this->guard->checkUserChange(42, ['name' => 'New name', 'email' => 'a@example.com', 'password' => ''], true, 1);
        self::assertTrue(true);
    }

    public function testLastSuperUser(): void
    {
        $this->locked(fn () => $this->guard->checkUserChange(7, ['block' => 1], true, 1));
        $this->locked(fn () => $this->guard->checkUserChange(7, ['delete' => true], true, 1));
        $this->locked(fn () => $this->guard->checkUserChange(7, ['groups' => [2]], true, 1, false));
        // Changing groups but keeping Super User is fine
        $this->guard->checkUserChange(7, ['groups' => [8, 2]], true, 1, true);
        // With other Super Users it is fine
        $this->guard->checkUserChange(7, ['block' => 1], true, 2);
        // Not a Super User
        $this->guard->checkUserChange(7, ['delete' => true], false, 1);
        self::assertTrue(true);
    }

    public function testGroupDelete(): void
    {
        $this->locked(fn () => $this->guard->checkGroupDelete(true, 0));
        $this->guard->checkGroupDelete(true, 1);
        $this->guard->checkGroupDelete(false, 0);
        self::assertTrue(true);
    }

    public function testForbiddenConfig(): void
    {
        foreach (['secret', 'password', 'dbprefix', 'host', 'DB', 'user', 'dbtype', 'live_site', 'tmp_path'] as $key) {
            try {
                $this->guard->checkConfigChange([$key => 'x']);
                self::fail('Allowed: ' . $key);
            } catch (ApiException $e) {
                self::assertSame(403, $e->status);
            }
        }

        $this->guard->checkConfigChange(['sitename' => 'x', 'offline' => 1, 'smtppass' => 'new']);

        $this->expectException(ApiException::class);
        $this->guard->checkConfigChange(['session_handler' => 'evil']);
    }
}
