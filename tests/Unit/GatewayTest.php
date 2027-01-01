<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\Clock;
use Aboarken\Component\Sitemanager\Administrator\Service\Confirmations;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Permissions;
use Aboarken\Component\Sitemanager\Administrator\Service\Response;
use Aboarken\Component\Sitemanager\Administrator\Service\StateStore;
use Aboarken\Component\Sitemanager\Tests\Support\FakeActions;
use Aboarken\Component\Sitemanager\Tests\Support\TestServices;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GatewayTest extends TestCase
{
    private FakeActions $fake;

    private TestServices $s;

    protected function setUp(): void
    {
        $this->fake = new FakeActions();
        $this->s    = TestServices::make([], [$this->fake]);
    }

    protected function tearDown(): void
    {
        Clock::freeze(null);
    }

    private function call(string $action, array $params = [], ?\Aboarken\Component\Sitemanager\Administrator\Service\Context $ctx = null): Response
    {
        return $this->s->gateway()->run($action, $params, $ctx ?? TestServices::context());
    }

    private function assertError(Response $r, int $status, string $code): void
    {
        self::assertSame($status, $r->status, json_encode($r->body));
        self::assertFalse($r->body['ok']);
        self::assertSame($code, $r->body['error']['code']);
    }

    // ------------------------------------------------------------------ master switch, stop, time limit

    public function testEverythingOffAfterInstall(): void
    {
        $r = $this->call('sys_ping');
        $this->assertError($r, 403, 'api_off');
        self::assertSame('COM_SITEMANAGER_ERR_API_OFF', $r->body['error']['message']);
    }

    public function testMasterOn(): void
    {
        $this->s->enable();
        $r = $this->call('sys_ping');
        self::assertSame(200, $r->status);
        self::assertTrue($r->body['ok']);
        self::assertSame(['pong' => true], $r->body['data']);
        self::assertGreaterThan(0, $r->body['log_id']);
    }

    public function testTimeLimitTurnsTheSwitchOff(): void
    {
        Clock::freeze(1_800_000_000);
        $this->s->state()->turnOn(3600);
        self::assertSame(200, $this->call('sys_ping')->status);

        Clock::freeze(1_800_000_000 + 3601);
        $this->assertError($this->call('sys_ping'), 403, 'api_off');
        // The switch really turned itself off
        self::assertSame(0, $this->s->state()->getInt(StateStore::MASTER));

        // Even when the clock would go back, it stays off
        Clock::freeze(1_800_000_000 + 10);
        $this->assertError($this->call('sys_ping'), 403, 'api_off');
    }

    public function testEmergencyStopFile(): void
    {
        $this->s->enable();
        touch($this->s->root() . '/sitemanager.stop');
        $this->assertError($this->call('sys_ping'), 403, 'emergency_stop');
        // The stop is recorded and the master switch is off
        self::assertGreaterThan(0, $this->s->state()->getInt(StateStore::STOPPED));
        self::assertSame(0, $this->s->state()->getInt(StateStore::MASTER));

        // Removing the file is not enough: the admin must turn the switch on again
        unlink($this->s->root() . '/sitemanager.stop');
        $this->assertError($this->call('sys_ping'), 403, 'emergency_stop');
        $this->s->state()->turnOn(0);
        self::assertSame(200, $this->call('sys_ping')->status);
    }

    public function testEmergencyStopButton(): void
    {
        $this->s->enable();
        $this->s->state()->emergencyStop();
        $this->assertError($this->call('sys_ping'), 403, 'emergency_stop');
    }

    // ------------------------------------------------------------------ request checks

    public function testHttpsRequired(): void
    {
        $this->s->enable();
        $this->assertError($this->call('sys_ping', [], TestServices::context([8], 42, false)), 403, 'https_required');
        // Even from localhost unless the setting allows it
        $this->assertError($this->call('sys_ping', [], TestServices::context([8], 42, false, '127.0.0.1')), 403, 'https_required');

        $s = TestServices::make(['allow_http_localhost' => 1], [$this->fake]);
        $s->enable();
        self::assertSame(200, $s->gateway()->run('sys_ping', [], TestServices::context([8], 42, false, '127.0.0.1'))->status);
        self::assertSame(403, $s->gateway()->run('sys_ping', [], TestServices::context([8], 42, false, '203.0.113.9'))->status);
    }

    public function testIpAllowlist(): void
    {
        $s = TestServices::make(['ip_allowlist' => "10.0.0.0/8\n2001:db8::/32"], [$this->fake]);
        $s->enable();
        self::assertSame(200, $s->gateway()->run('sys_ping', [], TestServices::context([8], 42, true, '10.2.3.4'))->status);
        self::assertSame(200, $s->gateway()->run('sys_ping', [], TestServices::context([8], 42, true, '2001:db8::5'))->status);
        $r = $s->gateway()->run('sys_ping', [], TestServices::context([8], 42, true, '203.0.113.5'));
        self::assertSame('ip_not_allowed', $r->body['error']['code']);
    }

    public function testPermissionsPerUserGroup(): void
    {
        $this->s->enable();
        // Registered users (group 2) have no permission at all: no access to the API
        $this->assertError($this->call('sys_ping', [], TestServices::context([1, 2])), 403, 'group_not_allowed');

        $s = TestServices::make([], [$this->fake]);
        $s->enable(['content' => Features::WRITE], [7]);
        $s->enable(['content' => Features::READ, 'cache' => Features::READ], [6]);
        $run = static fn (string $a, array $groups, array $p = []) => $s->gateway()->run($a, $p, TestServices::context($groups));

        self::assertSame(200, $run('content_get', [1, 7])->status);
        self::assertSame(200, $run('content_set', [1, 7], ['value' => 'x'])->status);

        // Group 6 alone: Read only
        self::assertSame('feature_read_only', $run('content_set', [1, 6], ['value' => 'x'])->body['error']['code']);

        // In both groups: the highest position of the two
        self::assertSame(200, $run('content_set', [1, 6, 7], ['value' => 'x'])->status);
        self::assertSame(200, $run('cache_get', [1, 6, 7])->status);

        // A Super User whose group has no Content permission cannot use it
        self::assertSame('feature_off', $run('content_get', [1, 8])->body['error']['code']);
    }

    public function testTablesTemplatesAndExtensionsCanBeLimited(): void
    {
        $s = TestServices::make([], [$this->fake]);
        $s->enable(['database' => Features::READ, 'extensions' => Features::WRITE], [6], ['database' => ['#__content', '#__Menu'], 'extensions' => ['12']]);
        $s->enable(['database' => Features::WRITE, 'templates' => Features::READ], [7], ['database' => ['#__menu'], 'templates' => ['Cassiopeia']]);
        $g = $s->gateway();

        $editor = TestServices::context([1, 6]);
        self::assertTrue($g->allowsItem($editor, 'database', Features::READ, '#__content'));
        self::assertTrue($g->allowsItem($editor, 'database', Features::READ, '#__MENU'));
        self::assertFalse($g->allowsItem($editor, 'database', Features::READ, '#__users'));
        self::assertFalse($g->allowsItem($editor, 'database', Features::WRITE, '#__content'));
        self::assertTrue($g->allowsItem($editor, 'extensions', Features::WRITE, '12'));
        self::assertFalse($g->allowsItem($editor, 'extensions', Features::READ, '13'));
        self::assertFalse($g->allowsItem($editor, 'templates', Features::READ, 'cassiopeia'));

        try {
            $g->requireItem($editor, 'database', Features::WRITE, '#__content');
            self::fail('Read only table was written');
        } catch (\Aboarken\Component\Sitemanager\Administrator\Service\ApiException $e) {
            self::assertSame('feature_read_only', $e->errorCode);
        }

        try {
            $g->requireItem($editor, 'database', Features::READ, '#__users');
            self::fail('Unlisted table was read');
        } catch (\Aboarken\Component\Sitemanager\Administrator\Service\ApiException $e) {
            self::assertSame('outside_permission', $e->errorCode);
        }

        // In both groups: each table gets the highest position of the groups that list it
        $both = TestServices::context([1, 6, 7]);
        self::assertTrue($g->allowsItem($both, 'database', Features::WRITE, '#__menu'));
        self::assertFalse($g->allowsItem($both, 'database', Features::WRITE, '#__content'));
        self::assertTrue($g->allowsItem($both, 'templates', Features::READ, 'cassiopeia'));
        $g->requireItem($both, 'database', Features::WRITE, '#__menu');

        try {
            $g->requireItem($both, 'database', Features::WRITE, '#__content');
            self::fail('A table that is Read only for every group was written');
        } catch (\Aboarken\Component\Sitemanager\Administrator\Service\ApiException $e) {
            self::assertSame('item_read_only', $e->errorCode);
        }
    }

    public function testPermissionsLimitedToChosenTools(): void
    {
        $item = new class () implements \Aboarken\Component\Sitemanager\Administrator\Service\ActionProviderInterface {
            public function actions(): array
            {
                return [new \Aboarken\Component\Sitemanager\Administrator\Service\ActionDefinition('notes_list', 'users', false, 'GET', 'users/notes', 'Notes', [], [], static fn () => ['notes' => []], item: 'notes')];
            }
        };
        $s = TestServices::make([], [new FakeActions(['redirects']), $item]);
        $s->enable(['redirects' => Features::WRITE, 'users' => Features::READ], [8], ['redirects' => ['redirects_get'], 'users' => ['2']]);
        $ctx = TestServices::context();
        $g   = $s->gateway();

        self::assertSame(200, $g->run('redirects_get', [], $ctx)->status);
        self::assertSame('outside_permission', $g->run('redirects_set', ['value' => 'x'], $ctx)->body['error']['code']);
        self::assertSame('outside_permission', $g->run('notes_list', [], $ctx)->body['error']['code']);

        $listed = array_map(static fn ($d) => $d->name, array_values(array_filter($s->catalog()->all(), static fn ($d) => $g->isListed($d, $ctx))));
        self::assertContains('redirects_get', $listed);
        self::assertNotContains('redirects_set', $listed);
        self::assertNotContains('notes_list', $listed);

        // Ticking "User notes" makes the notes tools usable
        $s->enable(['users' => Features::READ], [8], ['users' => ['2', 'notes']]);
        self::assertSame(200, $s->gateway()->run('notes_list', [], $ctx)->status);
    }

    public function testRateLimit(): void
    {
        $s = TestServices::make(['rate_limit' => 2], [$this->fake]);
        $s->enable();
        self::assertSame(200, $s->gateway()->run('sys_ping', [], TestServices::context())->status);
        self::assertSame(200, $s->gateway()->run('sys_ping', [], TestServices::context())->status);
        $r = $s->gateway()->run('sys_ping', [], TestServices::context());
        self::assertSame(429, $r->status);
        self::assertArrayHasKey('Retry-After', $r->headers);
    }

    // ------------------------------------------------------------------ feature switches

    public static function switches(): array
    {
        return [
            'off: read'           => [Features::OFF, 'content_get', 403, 'feature_off'],
            'off: write'          => [Features::OFF, 'content_set', 403, 'feature_off'],
            'read only: read'     => [Features::READ, 'content_get', 200, null],
            'read only: write'    => [Features::READ, 'content_set', 403, 'feature_read_only'],
            'read and write: read'  => [Features::WRITE, 'content_get', 200, null],
            'read and write: write' => [Features::WRITE, 'content_set', 200, null],
        ];
    }

    #[DataProvider('switches')]
    public function testFeatureSwitch(int $mode, string $action, int $status, ?string $code): void
    {
        $this->s->enable(['content' => $mode]);
        $r = $this->call($action, $action === 'content_set' ? ['value' => 'x'] : []);
        self::assertSame($status, $r->status, json_encode($r->body));

        if ($code !== null) {
            self::assertSame($code, $r->body['error']['code']);
            self::assertSame($code === 'feature_off' ? 'COM_SITEMANAGER_ERR_FEATURE_OFF' : 'COM_SITEMANAGER_ERR_FEATURE_READ_ONLY', $r->body['error']['message']);
            self::assertSame([], $this->fake->calls, 'The handler must not run');
        } else {
            self::assertCount(1, $this->fake->calls);
        }
    }

    public function testEveryFeatureDefaultsMatchTheSpec(): void
    {
        $this->s->enable();
        $providers = new FakeActions(array_keys(Features::DEFINITIONS));
        $s         = TestServices::make([], [$providers]);
        $s->enable();

        foreach (array_keys(Features::DEFINITIONS) as $feature) {
            $read  = $s->gateway()->run($feature . '_get', [], TestServices::context());
            $write = $s->gateway()->run($feature . '_set', ['value' => 'v'], TestServices::context());
            $expectRead = \in_array($feature, ['siteinfo', 'health'], true) ? 200 : 403;
            self::assertSame($expectRead, $read->status, $feature);
            self::assertSame(403, $write->status, $feature);
        }
    }

    public function testUnavailableAction(): void
    {
        $this->s->enable(['pages' => Features::WRITE]);
        $this->assertError($this->call('pages_hidden'), 404, 'unavailable');
    }

    public function testUnknownAction(): void
    {
        $this->s->enable();
        $this->assertError($this->call('nope'), 404, 'unknown_action');
    }

    // ------------------------------------------------------------------ parameters

    public function testParameterValidation(): void
    {
        $this->s->enable(['content' => Features::WRITE]);
        $this->assertError($this->call('content_set', []), 400, 'missing_parameter');
        $this->assertError($this->call('content_set', ['value' => 'x', 'evil' => 1]), 400, 'unknown_parameter');
        $this->assertError($this->call('content_get', ['id' => 'abc']), 400, 'invalid_parameter');
        $this->assertError($this->call('content_set', ['value' => ['array']]), 400, 'invalid_parameter');

        // Strings are coerced for REST query strings; route variables are ignored
        $r = $this->call('content_get', ['id' => '12', 'option' => 'com_sitemanager', 'sm_action' => 'content_get']);
        self::assertSame(12, $r->body['data']['id']);
    }

    // ------------------------------------------------------------------ dry run, confirmation, logging

    public function testDryRun(): void
    {
        $this->s->enable(['content' => Features::WRITE]);
        $r = $this->call('content_set', ['value' => 'x', 'dry_run' => '1']);
        self::assertTrue($r->body['dry_run']);
        self::assertTrue($this->fake->calls[0][2]);
        $entry = $this->s->log()->get($r->body['log_id']);
        self::assertSame('dry_run', $entry->result);
    }

    public function testCriticalWriteNeedsTwoStepConfirmation(): void
    {
        $this->s->enable(['database' => Features::WRITE]);
        $r = $this->call('database_set', ['value' => 'x']);
        self::assertSame(409, $r->status);
        self::assertTrue($r->body['confirmation_required']);
        self::assertNotEmpty($r->body['summary']);
        $code = $r->body['confirm_code'];
        // The summary was made with a dry run only
        self::assertSame([['database_set', ['value' => 'x'], true]], $this->fake->calls);

        // Wrong parameters with the code: refused
        $r2 = $this->call('database_set', ['value' => 'other', 'confirm' => $code]);
        self::assertSame('confirmation_mismatch', $r2->body['error']['code']);

        $r3 = $this->call('database_set', ['value' => 'x', 'confirm' => $code]);
        self::assertSame(200, $r3->status, json_encode($r3->body));
        self::assertSame([false], array_column(\array_slice($this->fake->calls, 1), 2));

        // A dry run of a critical write needs no confirmation
        self::assertSame(200, $this->call('database_set', ['value' => 'x', 'dry_run' => true])->status);

        // Reads of critical features need none either
        self::assertSame(200, $this->call('database_get')->status);
    }

    public function testApprovalCanBeChosenPerGroupAndPermission(): void
    {
        $setApproval = function (int $group, string $permission, string $approval): void {
            $perms                           = $this->s->permissions()->forGroup($group);
            $perms[$permission]['approval']  = $approval;
            $this->s->permissions()->saveGroup($group, $perms);
            $this->s->permissions()->switchGroup($group, true);
        };
        $this->s->enable(['content' => Features::WRITE, 'database' => Features::WRITE], [6, 7]);
        $ctx = static fn (array $groups) => TestServices::context($groups);

        // Built-in rules: an ordinary change goes through, a built-in confirmation stays
        self::assertSame(200, $this->call('content_set', ['value' => 'x'], $ctx([6]))->status);
        self::assertSame(409, $this->call('content_drop', [], $ctx([6]))->status);

        // Every change
        $setApproval(6, 'content', Features::APPROVAL_ALWAYS);
        self::assertSame(409, $this->call('content_set', ['value' => 'x'], $ctx([6]))->status);
        // A read never needs it
        self::assertSame(200, $this->call('content_get', [], $ctx([6]))->status);

        // No approval: the built-in confirmation goes, one that guards something Critical stays
        $setApproval(7, 'content', Features::APPROVAL_NONE);
        self::assertSame(200, $this->call('content_drop', [], $ctx([7]))->status);
        self::assertSame(409, $this->call('content_guarded', [], $ctx([7]))->status);

        // In two groups, the strictest choice wins
        self::assertSame(409, $this->call('content_set', ['value' => 'x'], $ctx([6, 7]))->status);
        self::assertSame(Features::APPROVAL_ALWAYS, $this->s->permissions()->approval([6, 7], 'content'));

        // A group that does not give the permission does not count
        $setApproval(6, 'content', Features::APPROVAL_DEFAULT);
        $perms = $this->s->permissions()->forGroup(6);
        $perms['content'] = ['mode' => Features::OFF, 'scope' => null, 'approval' => Features::APPROVAL_ALWAYS];
        $this->s->permissions()->saveGroup(6, $perms);
        $this->s->permissions()->switchGroup(6, true);
        self::assertSame(Features::APPROVAL_NONE, $this->s->permissions()->approval([6, 7], 'content'));

        // Critical permissions always need approval: "No approval" is not stored for them
        $setApproval(7, 'database', Features::APPROVAL_NONE);
        self::assertSame(Features::APPROVAL_DEFAULT, $this->s->permissions()->approval([7], 'database'));
        self::assertSame(409, $this->call('database_set', ['value' => 'x'], $ctx([7]))->status);

        foreach (['installer', 'coreupdate', 'php', 'wholesite', 'console'] as $locked) {
            self::assertSame(Features::APPROVAL_DEFAULT, Features::clampApproval($locked, Features::APPROVAL_NONE), $locked);
            self::assertSame(Features::APPROVAL_ALWAYS, Features::clampApproval($locked, Features::APPROVAL_ALWAYS), $locked);
        }

        self::assertSame(Features::APPROVAL_DEFAULT, Features::clampApproval('content', 'whatever'));
    }

    public function testApprovalModeThroughGateway(): void
    {
        $s = TestServices::make(['confirm_mode' => 'approval'], [$this->fake]);
        $s->enable(['database' => Features::WRITE]);
        $r = $s->gateway()->run('database_set', ['value' => 'x'], TestServices::context());
        self::assertSame(202, $r->status);
        $code = $r->body['confirm_code'];
        $r2   = $s->gateway()->run('database_set', ['value' => 'x', 'confirm' => $code], TestServices::context());
        self::assertSame(423, $r2->status);
        $s->confirmations()->decide($r->body['approval_id'], true, 1);
        self::assertSame(200, $s->gateway()->run('database_set', ['value' => 'x', 'confirm' => $code], TestServices::context())->status);
    }

    public function testApprovalsShowTheDecisionAndWhetherTheRequestWasApplied(): void
    {
        Clock::freeze(1_800_000_000);
        $s   = TestServices::make(['confirm_mode' => 'approval', 'approval_hours' => 1], [$this->fake]);
        $s->enable(['database' => Features::WRITE]);
        $c   = $s->confirmations();
        $ask = static fn (string $value) => $s->gateway()->run('database_set', ['value' => $value], TestServices::context())->body;
        $use = static fn (string $value, array $body) => $s->gateway()->run('database_set', ['value' => $value, 'confirm' => $body['confirm_code']], TestServices::context());

        $applied  = $ask('a');      // approved, then used: applied
        $failed   = $ask('fail');   // approved, used, but the action fails
        $waiting  = $ask('w');      // approved, not used yet
        $rejected = $ask('r');      // rejected
        $pending  = $ask('p');      // nobody decides

        foreach ([$applied, $failed, $waiting] as $b) {
            $c->decide($b['approval_id'], true, 7);
        }

        $c->decide($rejected['approval_id'], false, 7);

        Clock::freeze(1_800_000_060);
        self::assertSame(200, $use('a', $applied)->status);
        self::assertSame(500, $use('fail', $failed)->status);

        $states = static function () use ($c): array {
            $out = [];

            foreach ($c->recent() as $r) {
                $out[(int) $r->id] = Confirmations::state($r) + ['log_id' => (int) $r->log_id, 'used' => (string) $r->used];
            }

            return $out;
        };

        $now = $states();
        self::assertSame(['decision' => 'approved', 'applied' => 'applied'], array_slice($now[$applied['approval_id']], 0, 2));
        self::assertSame(['decision' => 'approved', 'applied' => 'failed'], array_slice($now[$failed['approval_id']], 0, 2));
        self::assertSame(['decision' => 'approved', 'applied' => 'waiting'], array_slice($now[$waiting['approval_id']], 0, 2));
        self::assertSame(['decision' => 'rejected', 'applied' => 'none'], array_slice($now[$rejected['approval_id']], 0, 2));
        self::assertArrayNotHasKey($pending['approval_id'], $now, 'A request still waiting for a decision is not an earlier request');

        // The used ones point at their log entry and carry the time they were applied
        $log = $s->log()->search([])['items'];
        self::assertSame('ok', $s->log()->get($now[$applied['approval_id']]['log_id'])->result);
        self::assertSame('error', $s->log()->get($now[$failed['approval_id']]['log_id'])->result);
        self::assertSame(Clock::sql(1_800_000_060), $now[$applied['approval_id']]['used']);
        self::assertNotEmpty($log);

        // After the approval time: the unused approval was not applied, and the undecided request expired
        Clock::freeze(1_800_000_000 + 3601);
        $later = $states();
        self::assertSame(['decision' => 'approved', 'applied' => 'not_applied'], array_slice($later[$waiting['approval_id']], 0, 2));
        self::assertSame(['decision' => 'expired', 'applied' => 'none'], array_slice($later[$pending['approval_id']], 0, 2));
        self::assertSame(['decision' => 'approved', 'applied' => 'applied'], array_slice($later[$applied['approval_id']], 0, 2));
        self::assertSame([], $c->pending());
    }

    public function testEveryRequestIsLoggedAlsoRefusedOnes(): void
    {
        $this->call('sys_ping');                       // refused: api off
        $this->s->enable(['content' => Features::READ]);
        $this->call('content_set', ['value' => 'x']);  // refused: read only
        $this->call('content_get');                    // ok
        $this->call('content_get', ['id' => 'x']);     // error: bad parameter

        $items = $this->s->log()->search([])['items'];
        self::assertCount(4, $items);
        $results = array_map(static fn ($i) => $i->result, array_reverse($items));
        self::assertSame(['refused', 'refused', 'ok', 'error'], $results);
        self::assertSame('content_set', array_reverse($items)[1]->action);
        self::assertSame('203.0.113.5', $items[0]->ip);
    }

    public function testRefusalStreak(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->call('sys_ping');
        }

        self::assertSame(10, $this->s->state()->getInt(StateStore::REFUSAL_STREAK));
        $this->s->enable();
        $this->call('sys_ping');
        self::assertSame(0, $this->s->state()->getInt(StateStore::REFUSAL_STREAK));
    }

    public function testAllows(): void
    {
        $this->s->enable(['files' => Features::READ]);
        $ctx = TestServices::context();
        $g   = $this->s->gateway();
        self::assertTrue($g->allows($ctx, 'files', Features::READ));
        self::assertFalse($g->allows($ctx, 'files', Features::WRITE));
        self::assertFalse($g->allows($ctx, 'php', Features::READ));
        self::assertFalse($g->allows($ctx, 'nope', Features::READ));
        self::assertTrue($g->allows($ctx, 'system', Features::WRITE));
        self::assertFalse($g->allows(TestServices::context([2]), 'files', Features::READ));
    }

    public function testAChangeIsLoggedBeforeItStarts(): void
    {
        $this->s->enable(['content' => Features::WRITE]);
        $db   = $this->s->db();
        $seen = null;
        $fake = $this->fake;
        $fake->during = static function (\Aboarken\Component\Sitemanager\Administrator\Service\Context $ctx) use ($db, &$seen): void {
            $seen = $db->setQuery('SELECT result FROM jos_sitemanager_log WHERE id = ' . (int) $ctx->logId)->loadResult();
        };

        $r    = $this->call('content_set', ['value' => 'a']);
        $id   = (int) $r->body['log_id'];
        self::assertSame('started', $seen, 'The entry exists while the change runs');
        self::assertSame('ok', $db->setQuery('SELECT result FROM jos_sitemanager_log WHERE id = ' . $id)->loadResult());
        self::assertSame(1, (int) $db->setQuery('SELECT COUNT(*) FROM jos_sitemanager_log')->loadResult(), 'One entry, completed in place');

        // A change that fails ends the same entry; nothing stays "started"
        $r = $this->call('content_set', ['value' => 'fail']);
        self::assertSame('error', $db->setQuery('SELECT result FROM jos_sitemanager_log WHERE id = ' . (int) $r->body['log_id'])->loadResult());
        self::assertSame(0, (int) $db->setQuery("SELECT COUNT(*) FROM jos_sitemanager_log WHERE result = 'started'")->loadResult());

        // A dry run and a read write their entry at the end, as before
        $fake->during = null;
        $this->call('content_set', ['value' => 'a', 'dry_run' => true]);
        self::assertSame(3, (int) $db->setQuery('SELECT COUNT(*) FROM jos_sitemanager_log')->loadResult());
    }

    public function testNoLogEntryNoChange(): void
    {
        $this->s->enable(['content' => Features::WRITE]);
        $this->s->db()->setQuery('DROP TABLE jos_sitemanager_log')->execute();
        $before = \count($this->fake->calls);
        $r      = $this->call('content_set', ['value' => 'a']);

        self::assertSame(500, $r->status);
        self::assertSame('log_failed', $r->body['error']['code']);
        self::assertCount($before, $this->fake->calls, 'The action never ran');
    }

    public function testEachUserGroupHasItsOwnSwitch(): void
    {
        $s = $this->s;
        $s->enable(['content' => Features::WRITE], [7]);
        $s->enable(['content' => Features::READ, 'cache' => Features::READ], [6]);
        $perms = $s->permissions();
        $run   = fn (string $action, array $groups, array $params = []) => $s->gateway()->run($action, $params, TestServices::context(groups: $groups));

        // A group is off until it is turned on, whatever its permissions say
        $perms->saveGroup(9, ['content' => ['mode' => Features::WRITE, 'scope' => null]] + $perms->forGroup(9));
        self::assertFalse($perms->isGroupOn(9));
        self::assertSame('group_off', $run('content_get', [9])->body['error']['code']);
        self::assertSame(200, $run('content_set', [7], ['value' => 'x'])->status);

        // Off: the group gives nothing, its permissions stay stored, and the answer says why
        $perms->switchGroup(7, false);
        $r = $run('content_set', [7], ['value' => 'x']);
        self::assertSame(403, $r->status);
        self::assertSame('group_off', $r->body['error']['code']);
        self::assertSame(Features::WRITE, $perms->forGroup(7)['content']['mode']);
        self::assertSame('group_not_allowed', $run('content_get', [99])->body['error']['code']);

        // Another group is not touched; a user in both keeps what the group that is on gives
        self::assertSame(200, $run('content_get', [6])->status);
        self::assertSame('feature_read_only', $run('content_set', [6, 7], ['value' => 'x'])->body['error']['code']);

        // On for an hour, then off by itself
        Clock::freeze(1_800_000_000);
        $perms->switchGroup(7, true, 3600);
        self::assertSame(1_800_003_600, $perms->groupUntil(7));
        self::assertSame(200, $run('content_set', [7], ['value' => 'x'])->status);
        Clock::freeze(1_800_003_601);
        self::assertFalse($perms->isGroupOn(7));
        self::assertSame('group_off', $run('content_set', [7], ['value' => 'x'])->body['error']['code']);

        // On without an end
        $perms->switchGroup(7, true);
        self::assertTrue($perms->isGroupOn(7));
        self::assertSame(0, $perms->groupUntil(7));

        // "More permissions than mine" looks at a group as it is set, switched on or not
        $perms->switchGroup(7, false);
        self::assertSame('content', $perms->beyond([7], [6]));
    }

    public function testAPermissionCanBeLimitedToActionsAndTurnItselfOff(): void
    {
        $s     = $this->s;
        $perms = $s->permissions();
        $s->enable([], [7]);
        $set   = static function (array $extra) use ($perms): void {
            $perms->saveGroup(7, ['content' => ['mode' => Features::WRITE, 'scope' => null] + $extra] + $perms->forGroup(7));
            $perms->switchGroup(7, true);
        };
        $run   = fn (string $action, array $groups = [7], ?array $own = null) => (function () use ($s, $action, $groups, $own) {
            $ctx            = TestServices::context(groups: $groups);
            $ctx->ownGroups = $own;

            return $s->gateway()->run($action, $action === 'content_set' ? ['value' => 'x'] : [], $ctx);
        })();

        // Only the actions that are ticked
        $set(['actions' => ['content_get']]);
        self::assertSame(200, $run('content_get')->status);
        $r = $run('content_set');
        self::assertSame(403, $r->status);
        self::assertSame('action_not_allowed', $r->body['error']['code']);
        self::assertSame(['content_get'], $perms->effective([7])['content']['actions']);
        self::assertTrue($perms->allowsAction([7], 'content', 'content_get', Features::READ));
        self::assertFalse($perms->allowsAction([7], 'content', 'content_set', Features::WRITE));

        // Another group of the same user that allows every action gives the action
        $s->enable(['content' => Features::WRITE], [6]);
        self::assertSame(200, $run('content_set', [6, 7])->status);
        $perms->switchGroup(6, false);

        // Nothing ticked: nothing is allowed, and the answer is not "no permission at all"
        $set(['actions' => []]);
        self::assertSame('action_not_allowed', $run('content_get')->body['error']['code']);

        // A time limit: the permission turns itself off, and shows as Off with the time it ended
        Clock::freeze(1_800_000_000);
        $set(['until' => 1_800_003_600]);
        self::assertSame(200, $run('content_set')->status);
        self::assertSame(1_800_003_600, $perms->effective([7])['content']['until']);
        Clock::freeze(1_800_003_601);
        self::assertSame(403, $run('content_set')->status);
        self::assertSame(Features::OFF, $perms->mode([7], 'content'));
        self::assertSame(Features::OFF, $perms->forGroup(7)['content']['mode']);
        self::assertSame(1_800_003_600, $perms->forGroup(7)['content']['expired']);

        // A group that keeps its permissions to its own members: a user in a group under it gets nothing
        $set([]);
        $perms->setOwnOnly(7, true);
        self::assertSame(200, $run('content_set', [7], [7])->status);
        self::assertSame(200, $run('content_set', [7, 9], [7, 9])->status);
        self::assertSame(403, $run('content_set', [7, 9], [9])->status);
        self::assertSame(200, $run('content_set', [7, 9])->status, 'own groups not known: as before');
        self::assertSame([], $perms->asMemberOf([9], fn () => $perms->effective([7, 9])));
        $perms->setOwnOnly(7, false);
        self::assertSame(200, $run('content_set', [7, 9], [9])->status);

        // When it was turned on is kept, and set anew when it is raised
        Clock::freeze(1_800_010_000);
        $perms->saveGroup(7, ['content' => ['mode' => Features::READ, 'scope' => null]] + $perms->forGroup(7));
        $perms->switchGroup(7, true);
        $since = $perms->forGroup(7)['content']['since'];
        Clock::freeze(1_800_020_000);
        $perms->saveGroup(7, $perms->forGroup(7));
        $perms->switchGroup(7, true);
        self::assertSame($since, $perms->forGroup(7)['content']['since']);
        $perms->saveGroup(7, ['content' => ['mode' => Features::WRITE] + $perms->forGroup(7)['content']] + $perms->forGroup(7));
        $perms->switchGroup(7, true);
        self::assertSame(1_800_020_000, $perms->forGroup(7)['content']['since']);
    }

    public function testUnusedPermissionsAreFoundFromTheLog(): void
    {
        $s     = $this->s;
        $perms = $s->permissions();
        $db    = $s->db();
        $usage = new \Aboarken\Component\Sitemanager\Administrator\Service\PermissionUsage($db, $s->catalog(), $s->state(), 90);
        Clock::freeze(1_800_000_000);
        $s->enable(['content' => Features::WRITE, 'cache' => Features::WRITE, 'files' => Features::READ], [7]);

        // The first time: use is counted from now, nothing is suggested
        self::assertSame([], $usage->suggestions($perms->forGroup(7), [7]));

        // Thirty days later: content was only read, cache was changed, files never used
        Clock::freeze(1_800_000_000 + 31 * 86400);
        $db->setQuery('CREATE TABLE IF NOT EXISTS #__user_usergroup_map ("user_id" INTEGER NOT NULL, "group_id" INTEGER NOT NULL)')->execute();
        $db->setQuery('INSERT INTO #__user_usergroup_map (user_id, group_id) VALUES (42, 7)')->execute();
        $when = gmdate('Y-m-d H:i:s', Clock::now() - 86400);

        foreach (['content' => 'content_get', 'cache' => 'cache_set'] as $feature => $action) {
            $db->setQuery("INSERT INTO #__sitemanager_log (created, user_id, transport, feature, action, result) VALUES ('$when', 42, 'rest', '$feature', '$action', 'ok')")->execute();
        }

        $found = $usage->suggestions($perms->forGroup(7), [7]);
        self::assertSame(Features::READ, $found['content']['lower']);
        self::assertSame(Features::OFF, $found['files']['lower']);
        self::assertArrayNotHasKey('cache', $found);

        // A permission turned on since then is left alone, and so is everything when the log is kept too short
        $perms->saveGroup(7, ['files' => ['mode' => Features::OFF]] + $perms->forGroup(7));
        $perms->switchGroup(7, true);
        $perms->saveGroup(7, ['files' => ['mode' => Features::READ, 'scope' => null]] + $perms->forGroup(7));
        $perms->switchGroup(7, true);
        self::assertArrayNotHasKey('files', $usage->suggestions($perms->forGroup(7), [7]));
        $short = new \Aboarken\Component\Sitemanager\Administrator\Service\PermissionUsage($db, $s->catalog(), $s->state(), 14);
        self::assertSame([], $short->suggestions($perms->forGroup(7), [7]));
    }

    public function testLimitsCannotBeEscapedThroughAnotherGroupOrAnotherTool(): void
    {
        $s     = TestServices::make([], [new FakeActions(['content', 'files', 'users'])]);
        $perms = $s->permissions();
        Clock::freeze(1_800_000_000);

        // The assistant's group: Content limited to one read action, Files until a time
        $perms->saveGroup(20, [
            'users'   => ['mode' => Features::WRITE, 'scope' => null],
            'content' => ['mode' => Features::WRITE, 'scope' => null, 'actions' => ['content_get']],
            'files'   => ['mode' => Features::WRITE, 'scope' => null, 'until' => 1_800_003_600],
        ]);
        $perms->switchGroup(20, true);

        // Another group has the same positions without those limits: joining it would give more
        $perms->saveGroup(21, ['content' => ['mode' => Features::WRITE, 'scope' => null]]);
        $perms->saveGroup(22, ['files' => ['mode' => Features::WRITE, 'scope' => null]]);
        $perms->saveGroup(23, ['content' => ['mode' => Features::READ, 'scope' => null, 'actions' => ['content_get']], 'files' => ['mode' => Features::READ, 'scope' => null, 'until' => 1_800_000_600]]);
        $before = $perms->enter([20], 'users', 'users_set');
        self::assertSame('content', $perms->beyond([21], [20]), 'more actions');
        self::assertSame('files', $perms->beyond([22], [20]), 'no time limit');
        self::assertNull($perms->beyond([23], [20]), 'the same actions and a shorter time: not more');
        $perms->leave($before);

        // Asked from a tool of another permission, a permission limited to read actions counts as Read
        $before = $perms->enter([20], 'files', 'files_set');
        self::assertSame(Features::READ, $perms->mode([20], 'content'));
        self::assertSame(Features::WRITE, $perms->mode([20], 'files'));
        $perms->leave($before);

        // With a change action ticked it reaches Write there too; with nothing ticked it is off everywhere
        $perms->saveGroup(20, ['content' => ['mode' => Features::WRITE, 'scope' => null, 'actions' => ['content_get', 'content_set']]] + $perms->forGroup(20));
        $before = $perms->enter([20], 'files', 'files_set');
        self::assertSame(Features::WRITE, $perms->mode([20], 'content'));
        $perms->saveGroup(20, ['content' => ['mode' => Features::WRITE, 'scope' => null, 'actions' => []]] + $perms->forGroup(20));
        self::assertSame(Features::OFF, $perms->mode([20], 'content'));
        $perms->leave($before);

        // The list of groups that keep their permissions to themselves cannot be read: every group does
        $perms->saveGroup(20, ['content' => ['mode' => Features::READ, 'scope' => null]] + $perms->forGroup(20));
        $s->state()->set(Permissions::STATE_OWN_ONLY, '{broken');
        $fresh = new Permissions($s->state());
        self::assertSame(Features::READ, $fresh->asMemberOf([20], fn () => $fresh->mode([20, 30], 'content')));
        self::assertSame(Features::OFF, $fresh->asMemberOf([30], fn () => $fresh->mode([20, 30], 'content')));

        // A group never turns on because it was given permissions, also when nothing asked about switches before
        $blank = TestServices::make();
        $blank->state()->set(Permissions::STATE_KEY, '{}');
        $blank->state()->set(Permissions::STATE_SWITCH, '{}');
        $blank->db()->setQuery("DELETE FROM #__sitemanager_state WHERE name = 'group_switch_default'")->execute();
        $late = new Permissions($blank->state());
        $late->saveGroup(40, ['content' => ['mode' => Features::READ, 'scope' => null]]);
        self::assertFalse((new Permissions($blank->state()))->isGroupOn(40));
    }
}
