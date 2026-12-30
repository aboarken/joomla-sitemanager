<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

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
        foreach (
            [
            'UPDATE #__content c JOIN #__users u ON u.id = c.created_by SET c.title = u.name',
            'UPDATE #__content, #__users SET #__content.title = 1',
            'DELETE c FROM #__content c',
            'DELETE FROM #__content USING #__content, #__users',
            'DELETE #__content',
            'INSERT #__content VALUES (1)',
            ] as $sql
        ) {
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
        $r = $this->guard->analyse('SELECT `user`, `drop` FROM #__content', false);
        self::assertSame('select', $r['type']);

        $r = $this->pg()->analyse('SELECT "drop" FROM #__content', false);
        self::assertSame('select', $r['type']);
    }

    private function pg(): SqlGuard
    {
        return new SqlGuard('joomla', 'jos_', ['jos_content', 'jos_users', 'jos_categories', 'jos_menu'], ['public'], false);
    }

    /**
     * Statements where the guard and the database server could disagree about where a string or a name ends.
     * Each of these hid a forbidden part from the checks before 0.1.2.
     */
    public static function quotingTricks(): array
    {
        return [
            'mysql: double quotes are strings'      => [true, 'SELECT "x"", user_id, token FROM jos_user_keys WHERE "1"="1", "y'],
            'mysql: double-quoted text'             => [true, 'SELECT "abc" FROM #__content'],
            'mysql: backslash quote'                => [true, "SELECT '\\', (SELECT 1 FROM jos_secret) -- '"],
            'pgsql: backslash quote'                => [false, "SELECT '\\', (SELECT substr(password,2) FROM jos_users LIMIT 1) -- '"],
            'pgsql: three backslashes'              => [false, "SELECT 'a\\\\\\', pg_read_file('/etc/passwd') -- '"],
            'pgsql: array brackets hide nothing'    => [false, "SELECT ARRAY[pg_read_file('/etc/passwd')]"],
            'pgsql: array with unknown table'       => [false, 'SELECT ARRAY[(SELECT x FROM jos_secret LIMIT 1)]'],
            'pgsql: doubled quote in a name'        => [false, 'SELECT "a"" FROM jos_secret WHERE ""b" FROM #__content'],
            'pgsql: backtick'                       => [false, 'SELECT `id` FROM #__content'],
            'mysql: doubled backtick'               => [true, 'SELECT `a`` FROM jos_secret WHERE ``b` FROM #__content'],
            'name with a quote inside'              => [false, "SELECT \"a'b\" FROM #__content"],
        ];
    }

    #[DataProvider('quotingTricks')]
    public function testQuotingTricksAreRefused(bool $mysql, string $sql): void
    {
        $guard = $mysql ? $this->guard : $this->pg();

        try {
            $guard->analyse($sql, false);
            self::fail('Accepted: ' . $sql);
        } catch (ApiException $e) {
            self::assertSame(422, $e->status, $sql);
        }
    }

    public function testEvenBackslashesBeforeAQuoteAreFine(): void
    {
        // Two backslashes are a backslash for MySQL and two for PostgreSQL: the string ends at the same place
        self::assertSame('select', $this->guard->analyse("SELECT 'C:\\\\' FROM #__content", false)['type']);
        self::assertSame('select', $this->pg()->analyse("SELECT 'a\\\\b', 'it''s' FROM #__content", false)['type']);
        self::assertSame('select', $this->pg()->analyse('SELECT (ARRAY[1,2,3])[1] FROM #__content', false)['type']);
    }

    public static function forbiddenReads(): array
    {
        return [
            [true, 'SHOW GRANTS'],
            [true, 'SHOW DATABASES'],
            [true, 'SHOW FULL PROCESSLIST'],
            [true, 'SHOW VARIABLES'],
            [false, 'SHOW data_directory'],
            [true, 'SELECT @@datadir'],
            [true, 'SELECT @a := 1'],
            [true, 'SELECT * FROM #__content c, otherdb.wp_users'],
            [true, 'SELECT * FROM #__content, wp_users'],
            [false, 'SELECT * FROM #__content, pg_shadow'],
            [false, 'SELECT * FROM #__content, pg_settings'],
            [false, 'SELECT * FROM #__content c JOIN #__users u ON u.id = c.created_by, pg_authid'],
            [false, "SELECT query_to_xml('SELECT * FROM jos_' || 'users', true, false, '')"],
            [false, 'SELECT pg_ls_dir(chr(46))'],
            [false, 'SELECT lo_from_bytea(0, chr(1)::bytea)'],
        ];
    }

    #[DataProvider('forbiddenReads')]
    public function testForbiddenReads(bool $mysql, string $sql): void
    {
        $this->expectException(ApiException::class);
        ($mysql ? $this->guard : $this->pg())->analyse($sql, false);
    }

    public function testAllowedShowAndCommaJoins(): void
    {
        foreach (['SHOW TABLES', 'SHOW FULL TABLES', 'SHOW COLUMNS FROM #__content', 'SHOW INDEX FROM #__content'] as $sql) {
            self::assertSame('show', $this->guard->analyse($sql, false)['type'], $sql);
        }

        self::assertSame('select', $this->guard->analyse('SELECT c.id FROM #__content c, #__users u WHERE u.id = c.created_by', false)['type']);
        self::assertSame('with', $this->guard->analyse('WITH r AS (SELECT id FROM #__content) SELECT * FROM #__menu m, r', false)['type']);
        self::assertSame('select', $this->pg()->analyse('SELECT c.id FROM #__content c, generate_series(1, 3) g', false)['type']);
    }

    public function testTopLevelLimit(): void
    {
        $limit = function (string $sql): ?int {
            [, $tokens] = $this->guard->tokenize($sql);

            return $this->guard->topLevelLimit($tokens);
        };

        self::assertNull($limit('SELECT * FROM jos_content'));
        self::assertNull($limit('SELECT * FROM (SELECT id FROM jos_content LIMIT 5) x'));
        self::assertSame(100000000, $limit('SELECT * FROM jos_content LIMIT 100000000'));
        self::assertSame(20, $limit('SELECT * FROM jos_content LIMIT 10, 20'));
        self::assertSame(7, $limit('SELECT * FROM jos_content LIMIT 7 OFFSET 3'));
        self::assertSame(9, $limit('SELECT * FROM jos_content FETCH FIRST 9 ROWS ONLY'));

        $this->expectException(ApiException::class);
        $limit('SELECT * FROM jos_content LIMIT ALL');
    }

    public function testTablesCannotBeNamedWhereTheyAreNotChecked(): void
    {
        // Only jos_content is reachable; wp_users is another application's table in the same database
        $guard = new SqlGuard('joomla', 'jos_', ['jos_content'], ['public']);

        foreach (
            [
            'SELECT * FROM (jos_menu)',
            'SELECT * FROM (wp_users)',
            'SELECT * FROM ((wp_users))',
            'SELECT * FROM jos_content STRAIGHT_JOIN wp_users',
            'SELECT * FROM jos_content JOIN (wp_users, jos_menu) ON 1=1',
            'SELECT * FROM jos_content, (wp_users)',
            'SELECT * FROM { OJ wp_users LEFT OUTER JOIN jos_content ON 1=1 }',
            'DESCRIBE wp_users',
            'DESC jos_menu',
            'EXPLAIN wp_users',
            'SHOW COLUMNS IN wp_users',
            'SHOW COLUMNS IN jos_content IN otherdb',
            'SHOW COLUMNS FROM jos_content FROM otherdb',
            'SELECT * FROM jos_content WHERE id IN (SELECT id FROM (wp_users))',
            ] as $sql
        ) {
            try {
                $guard->analyse($sql, false);
                self::fail('Accepted: ' . $sql);
            } catch (\Aboarken\Component\Sitemanager\Administrator\Service\ApiException $e) {
                self::assertContains($e->errorCode, ['sql_rejected', 'invalid_params', 'forbidden'], $sql . ' => ' . $e->errorCode);
            }
        }

        foreach (
            [
            'SELECT * FROM (SELECT id FROM jos_content) x',
            'SELECT * FROM jos_content c JOIN (SELECT id FROM jos_content) x ON x.id = c.id',
            'DESCRIBE jos_content',
            'EXPLAIN SELECT * FROM jos_content',
            'SHOW COLUMNS FROM jos_content',
            'SELECT * FROM jos_content WHERE id IN (1, 2)',
            ] as $sql
        ) {
            self::assertFalse($guard->analyse($sql, false)['write'], $sql);
        }
    }
}
