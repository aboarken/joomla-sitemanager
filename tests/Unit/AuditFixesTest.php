<?php

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ActivityLog;
use Aboarken\Component\Sitemanager\Administrator\Service\Actions\AbstractActions;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\BackupManager;
use Aboarken\Component\Sitemanager\Administrator\Service\Confirmations;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Mcp\McpServer;
use Aboarken\Component\Sitemanager\Administrator\Service\RateLimiter;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\LockoutGuard;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\PathGuard;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\ProtectedList;
use Aboarken\Component\Sitemanager\Tests\Support\Db;
use Aboarken\Component\Sitemanager\Tests\Support\FakeActions;
use Aboarken\Component\Sitemanager\Tests\Support\Fs;
use Aboarken\Component\Sitemanager\Tests\Support\TestServices;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regression tests for the findings of the 0.1.2 security audit that have no better home.
 */
final class AuditFixesTest extends TestCase
{
    // ------------------------------------------------------------------ request pipeline

    public function testLocalhostExemptionNeverAppliesToForwardedAddresses(): void
    {
        $s = TestServices::make(['allow_http_localhost' => 1], [new FakeActions()]);
        $s->enable();

        $direct    = new Context(42, 'tester', [8], '127.0.0.1', 'rest', 'h', false, null, false);
        $forwarded = new Context(42, 'tester', [8], '127.0.0.1', 'rest', 'h', false, null, false, true);

        self::assertSame(200, $s->gateway()->run('sys_ping', [], $direct)->status);
        self::assertSame('https_required', $s->gateway()->run('sys_ping', [], $forwarded)->body['error']['code']);
    }

    public function testRateLimitIsPerUserNotPerTokenSpelling(): void
    {
        $s = TestServices::make(['rate_limit' => 2], [new FakeActions()]);
        $s->enable();
        $ctx = static fn (string $hash, int $user = 42) => new Context($user, 'tester', [8], '203.0.113.5', 'rest', $hash);

        self::assertSame(200, $s->gateway()->run('sys_ping', [], $ctx('spelling-1'))->status);
        self::assertSame(200, $s->gateway()->run('sys_ping', [], $ctx('spelling-2'))->status);
        self::assertSame(429, $s->gateway()->run('sys_ping', [], $ctx('spelling-3'))->status);

        // Another user has their own count
        self::assertSame(200, $s->gateway()->run('sys_ping', [], $ctx('spelling-1', 43))->status);
    }

    public function testOneContextServesSeveralCallsWithoutLeaks(): void
    {
        $fake = new FakeActions();
        $s    = TestServices::make([], [$fake]);
        $s->enable(['content' => Features::WRITE]);
        $ctx = TestServices::context();

        $ctx->backupIds = [777];
        $ctx->target    = 'left over';
        $r = $s->gateway()->run('content_set', ['value' => 'x', 'dry_run' => true], $ctx);
        self::assertSame(200, $r->status);
        self::assertTrue($ctx->dryRun);
        self::assertNotContains(777, $ctx->backupIds);

        // The next call on the same context is not a dry run any more
        $s->gateway()->run('content_get', ['id' => 1], $ctx);
        self::assertFalse($ctx->dryRun);
        self::assertSame('content_get', $ctx->action);
    }

    public function testRateLimiterCountsExactly(): void
    {
        $rl = new RateLimiter(Db::create());

        for ($i = 0; $i < 5; $i++) {
            $rl->hit('user:1', 5);
        }

        try {
            $rl->hit('user:1', 5);
            self::fail('Sixth request accepted');
        } catch (ApiException $e) {
            self::assertSame(429, $e->status);
            self::assertGreaterThan(0, $e->details['retry_after']);
        }

        // Still refused, and other users are not affected
        $this->expectException(ApiException::class);
        $rl->hit('user:2', 5);
        $rl->hit('user:1', 5);
    }

    // ------------------------------------------------------------------ MCP batches

    public function testEveryBatchMessageCountsForTheRateLimit(): void
    {
        $s = TestServices::make(['rate_limit' => 3], [new FakeActions()]);
        $s->enable();
        $ctx = TestServices::context();
        $s->gateway()->preflight($ctx); // what the controller does once per HTTP request

        $batch = [];

        for ($i = 1; $i <= 5; $i++) {
            $batch[] = ['jsonrpc' => '2.0', 'id' => $i, 'method' => 'ping'];
        }

        $r = (new McpServer($s))->handle((string) json_encode($batch), $ctx);
        self::assertCount(5, $r['body']);
        self::assertArrayHasKey('result', $r['body'][0]);
        self::assertArrayHasKey('result', $r['body'][2]);
        self::assertSame('rate_limited', $r['body'][3]['error']['data']['code']);
        self::assertSame(4, $r['body'][3]['id']);
        self::assertArrayHasKey('error', $r['body'][4]);
    }

    public function testBatchSizeIsCapped(): void
    {
        $s = TestServices::make([], [new FakeActions()]);
        $s->enable();
        $batch = array_fill(0, McpServer::MAX_BATCH + 1, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping']);
        $r     = (new McpServer($s))->handle((string) json_encode($batch), TestServices::context());
        self::assertSame(400, $r['status']);
        self::assertSame(-32600, $r['body']['error']['code']);
    }

    // ------------------------------------------------------------------ confirmations, log

    public function testConfirmationHashKeepsTypes(): void
    {
        $h = static fn (array $p) => Confirmations::paramsHash('a', $p);

        self::assertSame($h(['a' => 1, 'b' => ['x' => true, 'y' => 2]]), $h(['b' => ['y' => 2, 'x' => true], 'a' => 1]));
        self::assertNotSame($h(['data' => ['block' => false]]), $h(['data' => ['block' => null]]));
        self::assertNotSame($h(['data' => ['block' => false]]), $h(['data' => ['block' => '']]));
        self::assertNotSame($h(['data' => ['n' => 0]]), $h(['data' => ['n' => false]]));
        self::assertNotSame($h(['ids' => [1, 2]]), $h(['ids' => [2, 1]]));
    }

    public function testLogAcceptsBrokenText(): void
    {
        $log = new ActivityLog(Db::create());
        $id  = $log->write(['user_id' => 1, 'username' => "bad\xC3\x28name\x00\x07", 'ip' => '1.2.3.4', 'transport' => 'rest', 'feature' => 'files',
            'action' => 'files_write', 'target' => "images/\xFF\xFEpic.png", 'result' => 'ok', 'status' => 200, 'error' => "x\x1By"]);
        self::assertGreaterThan(0, $id);
        $entry = $log->get($id);
        self::assertTrue(mb_check_encoding($entry->username, 'UTF-8'));
        self::assertTrue(mb_check_encoding($entry->target, 'UTF-8'));
        self::assertStringNotContainsString("\x00", $entry->username);
        self::assertStringNotContainsString("\x1B", $entry->error);
    }

    // ------------------------------------------------------------------ paths and own files

    public static function windowsPaths(): array
    {
        return [['CONFIG~1.PHP'], ['ADMINI~1/COMPON~1/x.php'], ['images/a.php:.jpg'], ['images/x.jpg::$DATA'], ['images/a<b.txt'], ['images/a|b.txt'],
            ['images/what?.txt'], ['images/con.txt'], ['images/NUL'], ['images/com1.log'], ['images/lpt9']];
    }

    #[DataProvider('windowsPaths')]
    public function testWindowsOnlySpellingsAreRefused(string $path): void
    {
        $this->expectException(ApiException::class);
        PathGuard::normalise($path);
    }

    public function testOrdinaryNamesStillPass(): void
    {
        foreach (['images/console.txt', 'images/a~b.txt', 'images/company/logo.png', 'images/my file (1).jpg', 'templates/x/html/com_content/article/default.php'] as $p) {
            self::assertSame($p, PathGuard::normalise($p));
        }
    }

    public function testFoldersThatHoldOwnFiles(): void
    {
        foreach (['', 'administrator', 'administrator/components', 'plugins/system', 'media', 'administrator/language', 'administrator/language/en-GB',
            'language/en-GB', 'administrator/manifests', 'administrator/manifests/packages', 'administrator/components/com_sitemanager/src'] as $folder) {
            self::assertTrue(ProtectedList::containsOwnFiles($folder), $folder);
        }

        foreach (['images', 'templates/cassiopeia', 'media/templates', 'administrator/components/com_content', 'plugins/content'] as $folder) {
            self::assertFalse(ProtectedList::containsOwnFiles($folder), $folder);
        }

        self::assertTrue(ProtectedList::isOwnFile('administrator/manifests/packages/sitemanager/script.php'));
    }

    // ------------------------------------------------------------------ backup folder setting

    public function testBackupFolderSettingNeverTakesOverAnExistingFolder(): void
    {
        $base = Fs::tempDir('bf');
        $root = $base . '/site';
        mkdir($root . '/images', 0777, true);
        file_put_contents($root . '/.htaccess', "RewriteEngine On\n");
        $name = 'sitemanager-backups-abc123abc123';

        // The site folder, folders above it and tricks are refused
        foreach (['.', '', $root, $base, '/', '../', 'images/../..'] as $bad) {
            self::assertNull(BackupManager::configuredFolder($bad, $root, 'abc123abc123'), var_export($bad, true));
        }

        // A folder of the site is a place for the backup folder, never the backup folder itself
        self::assertSame($root . '/images/' . $name, BackupManager::configuredFolder('images', $root, 'abc123abc123'));
        self::assertSame($base . '/private/' . $name, BackupManager::configuredFolder($base . '/private', $root, 'abc123abc123'));

        // A folder Site Manager made before is used as it is
        mkdir($base . '/old-backups');
        file_put_contents($base . '/old-backups/.htaccess', "# Site Manager backups: no web access\n");
        self::assertSame($base . '/old-backups', BackupManager::configuredFolder($base . '/old-backups', $root, 'abc123abc123'));

        // End to end: "images" stays reachable
        $bm  = new BackupManager(Db::create(), $root, 'images', 'secret');
        $dir = $bm->dir();
        self::assertStringStartsWith($root . '/images/sitemanager-backups-', $dir);
        self::assertFileDoesNotExist($root . '/images/.htaccess');
        self::assertFileExists($dir . '/.htaccess');
        self::assertFileExists($dir . '/' . BackupManager::MARKER);
        self::assertTrue(BackupManager::isBackupFolder($dir));
        self::assertFalse(BackupManager::isBackupFolder($root));
    }

    // ------------------------------------------------------------------ lists and dates

    public function testOrderingIsAColumnNameFromTheModelsList(): void
    {
        $model = new class () {
            protected $filter_fields = ['id', 'a.id', 'title', 'a.title'];
        };

        self::assertSame('a.title', AbstractActions::safeOrdering($model, ' a.title '));

        foreach (['(select 1/0)', 'a.id, (select password from jos_users limit 1)', 'extractvalue(1,concat(0x7e,version()))', 'a.title desc', 'a.secret', "a.id'"] as $bad) {
            try {
                AbstractActions::safeOrdering($model, $bad);
                self::fail('Accepted: ' . $bad);
            } catch (ApiException $e) {
                self::assertSame(400, $e->status);
            }
        }

        // A model without a list: at least nothing but a column name
        self::assertSame('a.created', AbstractActions::safeOrdering(new \stdClass(), 'a.created'));
        $this->expectException(ApiException::class);
        AbstractActions::safeOrdering(new \stdClass(), 'a.created; drop');
    }

    public function testDatesAreUtc(): void
    {
        $tz = date_default_timezone_get();
        date_default_timezone_set('Europe/Berlin');

        try {
            self::assertSame('2026-12-24 08:00:00', AbstractActions::utcDate('2026-12-24 08:00:00'));
            self::assertSame('2026-12-24 08:00:00', AbstractActions::utcDate('2026-12-24T09:00:00+01:00'));
            self::assertSame('2026-12-24 00:00:00', AbstractActions::utcDate('2026-12-24'));
            self::assertNull(AbstractActions::utcDate(''));
            self::assertNull(AbstractActions::utcDate('0000-00-00 00:00:00'));
            self::assertNull(AbstractActions::utcDate('not a date'));
            self::assertNull(AbstractActions::utcDate(null));
        } finally {
            date_default_timezone_set($tz);
        }
    }

    // ------------------------------------------------------------------ configuration

    public function testMailProgramAndProxySettingsAreNeverChanged(): void
    {
        $guard = new LockoutGuard(42);
        $guard->checkConfigChange(['sitename' => 'x', 'mailer' => 'smtp', 'smtphost' => 'mail.example.org']);

        foreach ([['sendmail' => '/usr/bin/php'], ['mailer' => 'sendmail'], ['behind_loadbalancer' => 1], ['proxy_host' => 'evil.example'],
            ['cache_path' => '/tmp/x'], ['session_filesystem_path' => '/tmp/x']] as $change) {
            try {
                $guard->checkConfigChange($change);
                self::fail('Accepted: ' . json_encode($change));
            } catch (ApiException $e) {
                self::assertSame('config_forbidden', $e->errorCode);
            }
        }
    }

    public function testBackupFolderSettingState(): void
    {
        $base = sys_get_temp_dir() . '/sm-state-' . bin2hex(random_bytes(4));
        $root = $base . '/site';
        mkdir($root . '/administrator', 0777, true);

        self::assertSame('auto', (new BackupManager(Db::create(), $root, '', 'secret'))->settingState());
        self::assertSame('refused', (new BackupManager(Db::create(), $root, $base, 'secret'))->settingState());

        $used = new BackupManager(Db::create(), $root, $base . '/private', 'secret');
        self::assertSame('used', $used->settingState());
        self::assertStringStartsWith(realpath($base . '/private') . '/sitemanager-backups-', $used->dir());

        // A place PHP cannot create: the automatic folder is used and the state says so
        $bad = new BackupManager(Db::create(), $root, '/proc/sitemanager-nope', 'secret');
        self::assertSame('unwritable', $bad->settingState());
        self::assertStringStartsWith(realpath($base) . '/sitemanager-backups-', $bad->dir());
    }
}
