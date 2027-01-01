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
use Aboarken\Component\Sitemanager\Administrator\Service\Confirmations;
use Aboarken\Component\Sitemanager\Tests\Support\Db;
use Aboarken\Component\Sitemanager\Tests\Support\TestServices;
use PHPUnit\Framework\TestCase;

final class ConfirmationsTest extends TestCase
{
    protected function tearDown(): void
    {
        Clock::freeze(null);
    }

    private function fails(callable $fn, int $status, string $code): void
    {
        try {
            $fn();
            self::fail('Expected ' . $code);
        } catch (ApiException $e) {
            self::assertSame($status, $e->status, $e->getMessage());
            self::assertSame($code, $e->errorCode);
        }
    }

    public function testCodeFlow(): void
    {
        $c   = new Confirmations(Db::create());
        $ctx = TestServices::context();
        $p   = ['sql' => 'DELETE FROM #__content WHERE id = 1'];
        $e   = $c->create($ctx, 'db_execute', $p, 'Deletes 1 row');

        self::assertSame(409, $e->status);
        self::assertSame('confirmation_required', $e->errorCode);
        self::assertTrue($e->details['confirmation_required']);
        self::assertSame('Deletes 1 row', $e->details['summary']);
        $code = $e->details['confirm_code'];
        self::assertMatchesRegularExpression('/^[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}$/', $code);

        // confirm and dry_run are not part of the binding; key order does not matter
        $id = $c->consume($ctx, 'db_execute', $p + ['confirm' => $code, 'dry_run' => false], strtolower($code));
        self::assertGreaterThan(0, $id);

        // Used once only
        $this->fails(fn () => $c->consume($ctx, 'db_execute', $p, $code), 409, 'confirmation_used');
    }

    public function testCodeIsBound(): void
    {
        $c    = new Confirmations(Db::create());
        $ctx  = TestServices::context();
        $p    = ['path' => 'a', 'recursive' => true];
        $code = $c->create($ctx, 'folders_delete', $p, 's')->details['confirm_code'];

        $this->fails(fn () => $c->consume(TestServices::context([8], 99), 'folders_delete', $p, $code), 409, 'confirmation_invalid');
        $this->fails(fn () => $c->consume($ctx, 'files_delete', $p, $code), 409, 'confirmation_invalid');
        $this->fails(fn () => $c->consume($ctx, 'folders_delete', ['path' => 'b', 'recursive' => true], $code), 409, 'confirmation_mismatch');
        $this->fails(fn () => $c->consume($ctx, 'folders_delete', $p, 'AAAA-BBBB-CCCC'), 409, 'confirmation_invalid');

        // Different key order is the same request
        self::assertGreaterThan(0, $c->consume($ctx, 'folders_delete', ['recursive' => true, 'path' => 'a'], $code));
    }

    public function testExpiresAfterFiveMinutes(): void
    {
        Clock::freeze(1_800_000_000);
        $c    = new Confirmations(Db::create());
        $ctx  = TestServices::context();
        $code = $c->create($ctx, 'x', [], 's')->details['confirm_code'];
        Clock::freeze(1_800_000_000 + Confirmations::TTL + 1);
        $this->fails(fn () => $c->consume($ctx, 'x', [], $code), 409, 'confirmation_expired');
    }

    public function testStillValidJustBeforeExpiry(): void
    {
        Clock::freeze(1_800_000_000);
        $c    = new Confirmations(Db::create());
        $ctx  = TestServices::context();
        $code = $c->create($ctx, 'x', [], 's')->details['confirm_code'];
        Clock::freeze(1_800_000_000 + Confirmations::TTL - 1);
        self::assertGreaterThan(0, $c->consume($ctx, 'x', [], $code));
    }

    public function testOnlyAWaitingApprovalIsDecided(): void
    {
        Clock::freeze(1_800_000_000);
        $late = new Confirmations(Db::create(), 'approval', 1);
        $id   = $late->create(TestServices::context(), 'x', [], 's')->details['approval_id'];
        Clock::freeze(1_800_000_000 + 3601);
        self::assertFalse($late->decide($id, true, 1), 'An expired request is not approved');

        // A code the assistant confirms itself is not for an administrator to decide
        $own = new Confirmations(Db::create());
        $own->create(TestServices::context(), 'x', [], 's');
        self::assertFalse($own->decide(1, false, 1));
    }

    public function testApprovalMode(): void
    {
        $c   = new Confirmations(Db::create(), 'approval', 24);
        $ctx = TestServices::context();
        $e   = $c->create($ctx, 'extensions_install', ['url' => 'https://example.org/x.zip'], 'Install x');
        self::assertSame(202, $e->status);
        self::assertSame('approval_required', $e->errorCode);
        self::assertTrue($e->details['needs_admin_approval']);
        $code = $e->details['confirm_code'];
        $id   = $e->details['approval_id'];

        self::assertCount(1, $c->pending());
        $this->fails(fn () => $c->consume($ctx, 'extensions_install', ['url' => 'https://example.org/x.zip'], $code), 423, 'approval_pending');

        self::assertTrue($c->decide($id, true, 1));
        self::assertFalse($c->decide($id, false, 1), 'A decision is final');
        self::assertCount(0, $c->pending());
        self::assertSame($id, $c->consume($ctx, 'extensions_install', ['url' => 'https://example.org/x.zip'], $code));
    }

    public function testApprovalRejected(): void
    {
        $c    = new Confirmations(Db::create(), 'approval', 24);
        $ctx  = TestServices::context();
        $e    = $c->create($ctx, 'a', [], 's');
        $c->decide($e->details['approval_id'], false, 1);
        $this->fails(fn () => $c->consume($ctx, 'a', [], $e->details['confirm_code']), 403, 'approval_rejected');
    }

    public function testRequestParametersAreNotStored(): void
    {
        $db  = Db::create();
        $c   = new Confirmations($db);
        $c->create(TestServices::context(), 'users_update', ['id' => 5, 'data' => ['password' => 'Secret-Pass-123'], 'content' => str_repeat('x', 5000)], 's');
        $request = (string) $db->setQuery('SELECT request FROM jos_sitemanager_confirmations')->loadResult();

        // Only who asked and from where: passwords and contents stay out of the table
        self::assertSame(['ip' => '203.0.113.5', 'username' => 'tester'], json_decode($request, true));
        self::assertStringNotContainsString('Secret-Pass-123', $request);
    }

    public function testAnApprovalCanBeRevokedUntilItIsUsed(): void
    {
        $c      = new Confirmations(Db::create(), 'approval', 24);
        $ctx    = TestServices::context();
        $params = ['url' => 'https://example.org/x.zip'];
        $ask    = fn () => $c->create($ctx, 'extensions_install', $params, 'Install x')->details;

        // Pending: there is nothing to revoke yet (Reject is for that)
        $first = $ask();
        self::assertFalse($c->revoke($first['approval_id'], 1));

        // Approved and waiting for the assistant: revoked, and the assistant's code no longer works
        self::assertTrue($c->decide($first['approval_id'], true, 1));
        self::assertSame('waiting', Confirmations::state($c->recent()[0])['applied']);
        self::assertTrue($c->revoke($first['approval_id'], 2));
        $this->fails(fn () => $c->consume($ctx, 'extensions_install', $params, $first['confirm_code']), 403, 'approval_revoked');
        $row = $c->recent()[0];
        self::assertSame(['decision' => 'revoked', 'applied' => 'none'], Confirmations::state($row));
        self::assertSame(2, (int) $row->decided_by);
        self::assertFalse($c->revoke($first['approval_id'], 1), 'once');
        self::assertFalse($c->decide($first['approval_id'], true, 1), 'a revoked approval is not approved again');

        // Already used by the assistant: too late
        $second = $ask();
        self::assertTrue($c->decide($second['approval_id'], true, 1));
        self::assertSame($second['approval_id'], $c->consume($ctx, 'extensions_install', $params, $second['confirm_code']));
        self::assertFalse($c->revoke($second['approval_id'], 1));
    }
}
