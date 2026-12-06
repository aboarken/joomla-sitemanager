<?php

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SqlGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SqlGuardTest extends TestCase
{
    private SqlGuard $guard;

    protected function setUp(): void
    {
        $this->guard = new SqlGuard('joomla', 'jos_', ['jos_content', 'jos_users', 'jos_categories', 'jos_menu'], ['public']);
    }

    public static function allowedReads(): array
    {
        return [
            ['SELECT * FROM #__content'],
            ['SELECT id, title FROM #__content WHERE state = 1 ORDER BY id DESC LIMIT 10'],
            ['select c.id, u.name from #__content c join #__users u on u.id = c.created_by'],
            ['SELECT a.id FROM #__content AS a LEFT JOIN #__categories AS cat ON cat.id = a.catid'],
            ['SELECT COUNT(*) FROM jos_content;'],
            ['SELECT * FROM `#__content` WHERE `title` = \'DROP TABLE x\''],
            ["SELECT * FROM #__content WHERE title = 'a;b' -- comment ; DROP"],
            ['SELECT REPLACE(title, \'a\', \'b\') FROM #__content'],
            ['WITH recent AS (SELECT id FROM #__content) SELECT * FROM recent'],
            ['SELECT * FROM (SELECT id FROM #__content) AS sub'],
            ['SELECT joomla.jos_content.id FROM joomla.jos_content'],
            ['SELECT * FROM public.jos_content'],
            ['SHOW TABLES'],
            ['DESCRIBE #__content'],
            ['EXPLAIN SELECT * FROM #__content'],
            ['SELECT 1'],
            ['SELECT * FROM #__content /* plain comment */ WHERE id = 1'],
        ];
    }

    #[DataProvider('allowedReads')]
    public function testAllowedReads(string $sql): void
    {
        $r = $this->guard->analyse($sql, false);
        self::assertFalse($r['write']);
        self::assertStringNotContainsString('#__', $r['sql']);
    }

    public function testPrefixReplaced(): void
    {
        $r = $this->guard->analyse('SELECT * FROM #__content WHERE note = \'#__keep\'', false);
        self::assertStringContainsString('FROM jos_content', $r['sql']);
    }

    public static function forbidden(): array
    {
        return [
            'drop'            => ['DROP TABLE #__content'],
            'truncate'        => ['TRUNCATE #__content'],
            'alter'           => ['ALTER TABLE #__content ADD x INT'],
            'grant'           => ['GRANT ALL ON *.* TO x'],
            'create user'     => ["CREATE USER 'x'@'%' IDENTIFIED BY 'y'"],
            'create table'    => ['CREATE TABLE x (id int)'],
            'rename'          => ['RENAME TABLE #__content TO x'],
            'replace stmt'    => ['REPLACE INTO #__content (id) VALUES (1)'],
            'set'             => ['SET GLOBAL general_log = 1'],
            'use'             => ['USE otherdb'],
            'multi'           => ['SELECT 1; DROP TABLE #__content'],
            'multi select'    => ['SELECT 1; SELECT 2'],
            'exec comment'    => ['SELECT /*!50000 1*/ FROM #__content'],
            'hint comment'    => ['SELECT /*+ MAX_EXECUTION_TIME(1) */ 1'],
            'into outfile'    => ["SELECT * FROM #__users INTO OUTFILE '/tmp/x'"],
            'into dumpfile'   => ["SELECT 1 INTO DUMPFILE '/tmp/x'"],
            'into var'        => ['SELECT id INTO @x FROM #__content'],
            'load_file'       => ["SELECT LOAD_FILE('/etc/passwd')"],
            'load data'       => ["LOAD DATA INFILE '/etc/passwd' INTO TABLE #__content"],
            'for update'      => ['SELECT * FROM #__content FOR UPDATE'],
            'sleep'           => ['SELECT SLEEP(100)'],
            'benchmark'       => ['SELECT BENCHMARK(1000000, MD5(1))'],
            'pg_sleep'        => ['SELECT pg_sleep(10)'],
            'pg_read_file'    => ["SELECT pg_read_file('/etc/passwd')"],
            'copy'            => ["COPY #__content TO '/tmp/x'"],
            'information_schema' => ['SELECT * FROM information_schema.tables'],
            'info schema quoted' => ['SELECT * FROM `information_schema`.`tables`'],
            'mysql db'        => ['SELECT * FROM mysql.user'],
            'pg_catalog'      => ['SELECT * FROM pg_catalog.pg_user'],
            'other db'        => ['SELECT * FROM otherdb.jos_content'],
            'other db table'  => ['SELECT * FROM otherdb.secrets'],
            'three parts'     => ['SELECT * FROM otherdb.public.jos_content'],
            'unknown table'   => ['SELECT * FROM secrets'],
            'unknown join'    => ['SELECT * FROM #__content c JOIN wp_users u ON 1=1'],
            'with delete'     => ['WITH d AS (DELETE FROM #__content RETURNING *) SELECT * FROM d'],
            'with update'     => ['WITH x AS (SELECT 1) UPDATE #__content SET title = 1'],
            'dollar quoted'   => ['SELECT $$DROP$$'],
            'unbalanced'      => ['SELECT (1'],
            'unclosed string' => ["SELECT 'abc"],
            'unclosed comment' => ['SELECT 1 /* abc'],
            'empty'           => ['   '],
            'call'            => ['CALL proc()'],
            'kill'            => ['KILL 1'],
        ];
    }

    #[DataProvider('forbidden')]
    public function testForbidden(string $sql): void
    {
        try {
            $this->guard->analyse($sql, true);
            self::fail('Accepted: ' . $sql);
        } catch (ApiException $e) {
            self::assertContains($e->status, [403, 422], $sql);
        }
    }

    public function testWritesNeedReadWrite(): void
    {
        try {
            $this->guard->analyse('UPDATE #__content SET hits = 0', false);
            self::fail('Write accepted in read-only mode');
        } catch (ApiException $e) {
            self::assertSame(403, $e->status);
            self::assertSame('feature_read_only', $e->errorCode);
        }
    }

    public function testUpdateParsing(): void
    {
        $r = $this->guard->analyse("UPDATE #__content SET title = 'x', hits = hits + 1 WHERE id IN (1, 2) AND state = 1 LIMIT 5", true);
        self::assertTrue($r['write']);
        self::assertSame('update', $r['type']);
        self::assertSame('jos_content', $r['table']);
        self::assertSame('id IN (1, 2) AND state = 1', $r['where']);
        self::assertSame("title = 'x', hits = hits + 1", $r['set']);
    }

    public function testUpdateWithoutWhere(): void
    {
        $r = $this->guard->analyse('UPDATE #__content SET hits = 0', true);
        self::assertNull($r['where']);
        self::assertSame('hits = 0', $r['set']);
    }

    public function testDeleteParsing(): void
    {
        $r = $this->guard->analyse('DELETE FROM #__content WHERE id = 5 ORDER BY id', true);
        self::assertSame('delete', $r['type']);
        self::assertSame('jos_content', $r['table']);
        self::assertSame('id = 5', $r['where']);
    }

    public function testWhereWithSubqueryKeepsInnerKeywords(): void
    {
        $r = $this->guard->analyse('DELETE FROM #__content WHERE id IN (SELECT id FROM #__content ORDER BY id LIMIT 3)', true);
        self::assertSame('id IN (SELECT id FROM jos_content ORDER BY id LIMIT 3)', $r['where']);
    }

    public function testInsertParsing(): void
    {
        $r = $this->guard->analyse("INSERT INTO #__content (title, hits) VALUES ('a', 1), ('b', 2), ('c(', 3)", true);
        self::assertSame('insert', $r['type']);
        self::assertSame('jos_content', $r['table']);
        self::assertSame(3, $r['values']);
    }

    public function testMultiTableWritesRefused(): void
    {
        foreach ([
            'UPDATE #__content c JOIN #__users u ON u.id = c.created_by SET c.title = u.name',
            'UPDATE #__content, #__users SET #__content.title = 1',
            'DELETE c FROM #__content c',
            'DELETE FROM #__content USING #__content, #__users',
            'DELETE #__content',
            'INSERT #__content VALUES (1)',
        ] as $sql) {
            try {
                $this->guard->analyse($sql, true);
                self::fail('Accepted: ' . $sql);
            } catch (ApiException $e) {
                self::assertSame(422, $e->status, $sql);
            }
        }
    }

    public function testQuotedIdentifierNamedLikeKeywordIsFine(): void
    {
        $r = $this->guard->analyse('SELECT `user`, "drop" FROM #__content', false);
        self::assertSame('select', $r['type']);
    }
}
