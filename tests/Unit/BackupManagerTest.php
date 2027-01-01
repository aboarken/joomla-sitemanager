<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\BackupManager;
use Aboarken\Component\Sitemanager\Administrator\Service\Clock;
use Aboarken\Component\Sitemanager\Tests\Support\Db;
use Aboarken\Component\Sitemanager\Tests\Support\Fs;
use Aboarken\Component\Sitemanager\Tests\Support\TestServices;
use Joomla\Database\DatabaseInterface;
use PHPUnit\Framework\TestCase;

final class BackupManagerTest extends TestCase
{
    private string $root;

    private DatabaseInterface $db;

    private BackupManager $bm;

    protected function setUp(): void
    {
        $this->root = Fs::tempDir('bm') . '/site';
        mkdir($this->root . '/images', 0777, true);
        $this->db = Db::create();
        $this->bm = new BackupManager($this->db, $this->root, 'secret');
    }

    protected function tearDown(): void
    {
        Clock::freeze(null);
    }

    public function testStoredOutsideWebRootAndProtected(): void
    {
        $dir = $this->bm->dir();
        self::assertFalse($this->bm->isInsideWebRoot());
        self::assertSame(\dirname($this->root) . '/sitemanager', $dir);
        self::assertFileExists($dir . '/.htaccess');
        self::assertFileExists($dir . '/web.config');
        self::assertStringContainsString('Require all denied', (string) file_get_contents($dir . '/.htaccess'));
    }

    public function testFolderOfEarlierVersionsIsRenamedAndKeepsItsBackups(): void
    {
        $parent = \dirname($this->root);
        $legacy = $parent . '/sitemanager-backups-' . substr(hash('sha256', 'sitemanager-backupssecret'), 0, 12);
        mkdir($legacy . '/2026-01', 0777, true);
        file_put_contents($legacy . '/' . BackupManager::MARKER, "Site Manager backups\n");
        file_put_contents($legacy . '/2026-01/x.bin', 'old');

        $dir = $this->bm->dir();
        self::assertSame($parent . '/sitemanager', $dir);
        self::assertFileExists($dir . '/2026-01/x.bin');
        self::assertDirectoryDoesNotExist($legacy);
    }

    public function testBackupsTypedAsSitemanagerInEarlierVersionsAreMovedUp(): void
    {
        $target = \dirname($this->root) . '/sitemanager';
        $nested = $target . '/sitemanager-backups-' . substr(hash('sha256', 'sitemanager-backupssecret'), 0, 12);
        mkdir($nested . '/2026-11', 0777, true);
        file_put_contents($nested . '/' . BackupManager::MARKER, "Site Manager backups\n");
        file_put_contents($nested . '/2026-11/old.zip', 'old');

        $dir = $this->bm->dir();
        self::assertSame($target, $dir);
        self::assertFileExists($target . '/2026-11/old.zip');
        self::assertDirectoryDoesNotExist($nested);

        // New backups go straight into "sitemanager"
        file_put_contents($this->root . '/images/b.txt', 'x');
        $id = $this->bm->backupFile(TestServices::context(), $this->root . '/images/b.txt', 'images/b.txt');
        self::assertStringStartsWith($target . '/', (string) $this->bm->absolutePath($this->bm->get($id)));
    }

    public function testAnExistingFolderOfAnotherPurposeIsNeverTakenOver(): void
    {
        $other = \dirname($this->root) . '/sitemanager';
        mkdir($other);
        file_put_contents($other . '/notes.txt', 'mine');

        $dir = $this->bm->dir();
        self::assertSame($this->root . '/administrator/sitemanager-backups-' . substr(hash('sha256', 'sitemanager-backupssecret'), 0, 12), $dir);
        self::assertTrue($this->bm->isInsideWebRoot());
        self::assertFileDoesNotExist($other . '/.htaccess');
        self::assertFileExists($dir . '/.htaccess');
    }

    public function testAnEmptyFolderMadeByHandIsUsed(): void
    {
        $made = \dirname($this->root) . '/sitemanager';
        mkdir($made);

        self::assertSame($made, $this->bm->dir());
        self::assertTrue(BackupManager::isBackupFolder($made));
    }

    public function testALinkIsNeverFollowed(): void
    {
        $elsewhere = Fs::tempDir('elsewhere');
        symlink($elsewhere, \dirname($this->root) . '/sitemanager');

        $dir = $this->bm->dir();
        self::assertStringStartsWith($this->root . '/administrator/', $dir);
        self::assertFileDoesNotExist($elsewhere . '/.htaccess');
    }

    public function testFileUpdateUndo(): void
    {
        $file = $this->root . '/images/a.txt';
        file_put_contents($file, 'v1');
        $ctx = TestServices::context();
        $id  = $this->bm->backupFile($ctx, $file, 'images/a.txt');
        file_put_contents($file, 'v2');

        $dry      = clone $ctx;
        $dry->dryRun = true;
        $preview  = $this->bm->restore($id, $dry);
        self::assertSame('write_previous_version', $preview['action']);
        self::assertSame('v2', file_get_contents($file));

        $this->bm->restore($id, $ctx);
        self::assertSame('v1', file_get_contents($file));

        // Restoring twice is refused
        try {
            $this->bm->restore($id, $ctx);
            self::fail('Restored twice');
        } catch (ApiException $e) {
            self::assertSame(409, $e->status);
        }

        // The restore itself made a backup (of v2), which can be undone
        $latest = $this->bm->list(1)['items'][0];
        self::assertGreaterThan($id, (int) $latest->id);
        $this->bm->restore((int) $latest->id, $ctx);
        self::assertSame('v2', file_get_contents($file));
    }

    public function testFileCreateUndoDeletes(): void
    {
        $file = $this->root . '/images/new.txt';
        $ctx  = TestServices::context();
        $id   = $this->bm->backupFile($ctx, $file, 'images/new.txt');
        file_put_contents($file, 'created');
        $this->bm->restore($id, $ctx);
        self::assertFileDoesNotExist($file);
    }

    public function testFileDeleteUndoRecreates(): void
    {
        $file = $this->root . '/images/del.txt';
        file_put_contents($file, 'keep me');
        $ctx = TestServices::context();
        $id  = $this->bm->backupFile($ctx, $file, 'images/del.txt');
        unlink($file);
        $this->bm->restore($id, $ctx);
        self::assertSame('keep me', file_get_contents($file));
    }

    public function testFolderUndo(): void
    {
        $dir = $this->root . '/images/gallery';
        Fs::put($dir . '/a.txt', 'A');
        Fs::put($dir . '/sub/b.txt', 'B');
        $ctx = TestServices::context();
        $id  = $this->bm->backupFolder($ctx, $dir, 'images/gallery');
        BackupManager::deleteTree($dir);
        self::assertDirectoryDoesNotExist($dir);

        $this->bm->restore($id, $ctx);
        self::assertSame('A', file_get_contents($dir . '/a.txt'));
        self::assertSame('B', file_get_contents($dir . '/sub/b.txt'));
    }

    public function testFolderCreateUndoDeletes(): void
    {
        $dir = $this->root . '/images/newfolder';
        $ctx = TestServices::context();
        $id  = $this->bm->backupFolder($ctx, $dir, 'images/newfolder');
        mkdir($dir);
        $this->bm->restore($id, $ctx);
        self::assertDirectoryDoesNotExist($dir);
    }

    public function testRestoreNeverWritesOutsideRootOrOwnFiles(): void
    {
        $ctx = TestServices::context();

        foreach (['../outside.txt', 'configuration.php', 'administrator/components/com_sitemanager/x.txt'] as $rel) {
            $o = (object) [
                'created' => Clock::sql(), 'type' => 'file', 'target' => $rel, 'file' => '', 'meta' => json_encode(['path' => $rel, 'existed' => false]),
            ];
            $this->db->insertObject('#__sitemanager_backups', $o, 'id');
            $id = (int) $o->id;

            try {
                $this->bm->restore($id, $ctx);
                self::fail('Restore accepted ' . $rel);
            } catch (ApiException $e) {
                self::assertContains($e->status, [400, 403]);
            }
        }
    }

    public function testRowsRestoreAndCreatedRowsDeleted(): void
    {
        $this->db->setQuery("INSERT INTO #__demo (id, title, hits) VALUES (1, 'One', 5), (2, 'Two', 7)")->execute();
        $ctx  = TestServices::context();
        $rows = $this->bm->loadRows('#__demo', 'id', [1, 2]);
        self::assertCount(2, $rows);
        $id = $this->bm->backupRows($ctx, '#__demo', 'id', $rows, 'demo 1,2', [3]);

        // The change: edit, delete, create
        $this->db->setQuery("UPDATE #__demo SET title = 'Changed' WHERE id = 1")->execute();
        $this->db->setQuery('DELETE FROM #__demo WHERE id = 2')->execute();
        $this->db->setQuery("INSERT INTO #__demo (id, title) VALUES (3, 'Created')")->execute();

        $this->bm->restore($id, $ctx);
        $now = $this->db->setQuery('SELECT id, title, hits FROM #__demo ORDER BY id')->loadAssocList();
        self::assertSame([['id' => 1, 'title' => 'One', 'hits' => 5], ['id' => 2, 'title' => 'Two', 'hits' => 7]], array_map(
            static fn ($r) => ['id' => (int) $r['id'], 'title' => $r['title'], 'hits' => (int) $r['hits']],
            $now
        ));
    }

    public function testExcludedColumnsNotStored(): void
    {
        $this->db->setQuery("INSERT INTO #__demo (id, title, hits) VALUES (1, 'secret-ish', 5)")->execute();
        $ctx    = TestServices::context();
        $id     = $this->bm->backupRows($ctx, '#__demo', 'id', $this->bm->loadRows('#__demo', 'id', [1]), 't', [], ['title']);
        $backup = $this->bm->get($id);
        self::assertStringNotContainsString('secret-ish', (string) file_get_contents((string) $this->bm->absolutePath($backup)));
    }

    public function testActionBackupUsesRunner(): void
    {
        $ctx   = TestServices::context();
        $calls = [];
        $this->bm->setActionRunner(static function (string $action, array $params) use (&$calls) {
            $calls[] = [$action, $params];

            return ['done' => true];
        });
        $id  = $this->bm->backupAction($ctx, 'article 5', 'content_articles_delete', ['id' => 5]);
        $out = $this->bm->restore($id, $ctx);
        self::assertSame([['content_articles_delete', ['id' => 5]]], $calls);
        self::assertSame('content_articles_delete', $out['ran']);
    }

    public function testLinkToLogAndForLog(): void
    {
        $ctx = TestServices::context();
        $a   = $this->bm->backupFile($ctx, $this->root . '/images/x.txt', 'images/x.txt');
        $b   = $this->bm->backupFile($ctx, $this->root . '/images/y.txt', 'images/y.txt');
        $this->bm->linkToLog([$a, $b], 77);
        $ids = array_map(static fn ($r) => (int) $r->id, $this->bm->forLog(77));
        self::assertSame([$b, $a], $ids, 'Newest first');
        self::assertSame([$a, $b], $ctx->backupIds);
    }

    public function testFullBackupNotRestorableByApi(): void
    {
        $row = (object) ['created' => Clock::sql(), 'type' => 'full', 'target' => 'x', 'file' => '', 'meta' => '{}'];
        $this->db->insertObject('#__sitemanager_backups', $row, 'id');
        self::assertFalse($this->bm->isRestorable($this->bm->get((int) $row->id)));
    }

    public function testRetention(): void
    {
        $ctx = TestServices::context();
        Clock::freeze(1_800_000_000);
        $old = $this->bm->backupFile($ctx, $this->root . '/images/o.txt', 'images/o.txt');
        Clock::freeze(1_800_000_000 + 40 * 86400);

        $ids = [];

        for ($i = 0; $i < 4; $i++) {
            file_put_contents($this->root . "/images/f$i.txt", (string) $i);
            $ids[] = $this->bm->backupFile($ctx, $this->root . "/images/f$i.txt", "images/f$i.txt");
        }

        $path = $this->bm->absolutePath($this->bm->get($ids[0]));
        self::assertFileExists((string) $path);

        // 30 days: the old one goes. 3 copies: the oldest of the four new ones goes too.
        self::assertSame(2, $this->bm->cleanup(30, 3));
        self::assertNull($this->bm->get($old));
        self::assertNull($this->bm->get($ids[0]));
        self::assertFileDoesNotExist((string) $path);
        self::assertSame(3, $this->bm->list(50)['total']);
        // The search of the Backups screen: nothing found for a text no target or action has
        self::assertSame(0, $this->bm->list(50, 0, '', null, 'no-such-target')['total']);
    }

    public function testAChangeNeverGoesOnWithoutAWholeBackup(): void
    {
        $ctx = TestServices::context();

        // Rows that cannot be written down whole (binary data) are refused, not saved half
        try {
            $this->bm->backupRows($ctx, '#__x', 'id', [['id' => 1, 'blob' => "\xFF\xFE\x00binary"]], 'x');
            self::fail('Not refused');
        } catch (ApiException $e) {
            self::assertSame('backup_failed', $e->errorCode);
        }

        self::assertSame([], $ctx->backupIds);

        // A backup that is written is whole, and tied to the request's log entry from the start
        $ctx->logId = 77;
        $id         = $this->bm->backupRows($ctx, '#__x', 'id', [['id' => 1, 'title' => 'ünï']], 'x');
        $row        = $this->bm->get($id);
        self::assertSame(77, (int) $row->log_id);
        self::assertGreaterThan(20, (int) $row->size);

        file_put_contents($this->root . '/images/a.txt', 'hello');
        $id = $this->bm->backupFile($ctx, $this->root . '/images/a.txt', 'images/a.txt');
        self::assertSame(5, (int) $this->bm->get($id)->size);

        mkdir($this->root . '/images/f');
        file_put_contents($this->root . '/images/f/b.txt', 'x');
        $id = $this->bm->backupFolder($ctx, $this->root . '/images/f', 'images/f');
        self::assertGreaterThan(22, (int) $this->bm->get($id)->size);
    }

    public function testAFailedRestoreLeavesTheBackupUsable(): void
    {
        $file = $this->root . '/images/a.txt';
        file_put_contents($file, 'v1');
        $ctx = TestServices::context();
        $id  = $this->bm->backupFile($ctx, $file, 'images/a.txt');
        file_put_contents($file, 'v2');

        // The guard refuses this once: nothing is restored, and the backup is not marked as used
        $refuse = true;
        $this->bm->setRestoreGuard(static function () use (&$refuse): void {
            if ($refuse) {
                throw new ApiException(403, 'forbidden', 'no');
            }
        });

        try {
            $this->bm->restore($id, $ctx);
            self::fail('Not refused');
        } catch (ApiException $e) {
            self::assertSame('forbidden', $e->errorCode);
        }

        self::assertNull($this->bm->get($id)->restored);
        $refuse = false;
        $this->bm->restore($id, $ctx);
        self::assertSame('v1', file_get_contents($file));
        self::assertNotNull($this->bm->get($id)->restored);
    }

    public function testAFolderIsPutBackWhole(): void
    {
        mkdir($this->root . '/images/f');
        file_put_contents($this->root . '/images/f/a.txt', 'old');
        $ctx = TestServices::context();
        $id  = $this->bm->backupFolder($ctx, $this->root . '/images/f', 'images/f');
        file_put_contents($this->root . '/images/f/a.txt', 'new');
        file_put_contents($this->root . '/images/f/b.txt', 'added');

        $this->bm->restore($id, $ctx);
        self::assertSame('old', file_get_contents($this->root . '/images/f/a.txt'));
        self::assertFileDoesNotExist($this->root . '/images/f/b.txt');
        self::assertSame([], glob($this->root . '/images/f.sm-*') ?: [], 'No working folder is left behind');
    }

    public function testTheTotalSizeAndFilesWithoutARecord(): void
    {
        $ctx = TestServices::context();
        $ids = [];

        foreach (['a', 'b', 'c'] as $name) {
            file_put_contents($this->root . '/images/' . $name . '.txt', str_repeat($name, 1000));
            $ids[] = $this->bm->backupFile($ctx, $this->root . '/images/' . $name . '.txt', 'images/' . $name . '.txt');
        }

        // Room for two: the oldest goes, with its file
        $oldest = $this->bm->absolutePath($this->bm->get($ids[0]));
        self::assertSame(1, $this->bm->cleanup(0, 0, 2500));
        self::assertNull($this->bm->get($ids[0]));
        self::assertFileDoesNotExist((string) $oldest);
        self::assertNotNull($this->bm->get($ids[2]));

        // A budget smaller than the newest backup still keeps that one
        self::assertSame(1, $this->bm->cleanup(0, 0, 10));
        self::assertNotNull($this->bm->get($ids[2]));

        // Files that no record points to: removed when older than two days, and only if they carry our kind of name
        $dir    = \dirname((string) $this->bm->absolutePath($this->bm->get($ids[2])));
        $tag     = $this->bm->siteTag();
        $orphan  = $dir . '/20200101-000000-aabbccddeeff-' . $tag . '.json';
        $fresh   = $dir . '/20200101-000000-112233445566-' . $tag . '.json';
        $other   = $dir . '/notes.txt';
        // Another site next to this one uses the same folder: its files carry its tag, or none (older versions)
        $theirs  = $dir . '/20200101-000000-aabbccddeeff-0a1b2c3d.json';
        $untagged = $dir . '/20200101-000000-aabbccddeeff.json';

        foreach ([$orphan, $fresh, $other, $theirs, $untagged] as $f) {
            file_put_contents($f, 'x');
        }

        foreach ([$orphan, $other, $theirs, $untagged] as $f) {
            touch($f, time() - 3 * 86400);
        }

        self::assertStringContainsString('-' . $tag . '.', basename((string) $this->bm->absolutePath($this->bm->get($ids[2]))));
        self::assertSame(1, $this->bm->sweepOrphans());
        self::assertFileDoesNotExist($orphan);
        self::assertFileExists($fresh);
        self::assertFileExists($other);
        self::assertFileExists($theirs);
        self::assertFileExists($untagged);

        // The size limit also works next to the age limit (it used to be dropped when both were set)
        file_put_contents($this->root . '/images/d.txt', str_repeat('d', 1000));
        $extra = $this->bm->backupFile($ctx, $this->root . '/images/d.txt', 'images/d.txt');
        self::assertSame(1, $this->bm->cleanup(30, 0, 1500));
        self::assertNull($this->bm->get($ids[2]));
        self::assertNotNull($this->bm->get($extra));
        $ids[2] = $extra;
        self::assertFileExists((string) $this->bm->absolutePath($this->bm->get($ids[2])));
    }
}
