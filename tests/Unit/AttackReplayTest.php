<?php

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ActionDefinition;
use Aboarken\Component\Sitemanager\Administrator\Service\Actions\AbstractActions;
use Aboarken\Component\Sitemanager\Administrator\Service\Actions\DatabaseActions;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Confirmations;

use Aboarken\Component\Sitemanager\Administrator\Service\FileService;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\LockoutGuard;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SqlGuard;
use Aboarken\Component\Sitemanager\Tests\Support\Db;
use Aboarken\Component\Sitemanager\Tests\Support\TestServices;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regression tests for the checks on values, approvals and SQL.
 */
final class AttackReplayTest extends TestCase
{
    private function refused(\Closure $fn, string $code): void
    {
        try {
            $fn();
        } catch (ApiException $e) {
            self::assertSame($code, $e->errorCode, $e->getMessage());

            return;
        }

        self::fail('Not refused');
    }

    public static function aliasTricks(): array
    {
        return [
            'alias, then the table in a UNION'      => ['SELECT title FROM #__content AS jos_payments UNION SELECT card FROM jos_payments'],
            'alias without AS'                      => ['SELECT title FROM #__content jos_payments UNION SELECT card FROM jos_payments'],
            'table without the prefix'              => ['SELECT x.title FROM #__content AS xyz_session, #__content x WHERE 1=0 UNION SELECT session_id FROM xyz_session'],
            'another database'                      => ['SELECT otherdb.title FROM #__content AS otherdb, (SELECT 1 AS n) AS abc WHERE 1=0 UNION SELECT session_id FROM otherdb.abc'],
            'another database, our table name'      => ['SELECT otherdb.title FROM #__content AS otherdb UNION SELECT title FROM otherdb.jos_content'],
            'derived table'                         => ['SELECT n FROM (SELECT 1 AS n) AS jos_payments UNION SELECT card FROM jos_payments'],
            'comma list'                            => ['SELECT 1 FROM #__content AS jos_payments UNION SELECT 1 FROM #__content c, jos_payments'],
            'join'                                  => ['SELECT 1 FROM #__content AS jos_payments UNION SELECT 1 FROM #__content c JOIN jos_payments ON 1=1'],
            'WITH reads the real table in its body' => ['WITH jos_payments AS (SELECT card FROM jos_payments) SELECT * FROM jos_payments'],
            'WITH reads a later name'               => ['WITH a AS (SELECT card FROM jos_payments), jos_payments AS (SELECT 1) SELECT * FROM a'],
            'WITH in a sub-query'                   => ['SELECT * FROM (WITH jos_payments AS (SELECT 1 AS n) SELECT n FROM jos_payments) x UNION SELECT card FROM jos_payments'],
            'WITH name in a database'               => ['WITH jos_payments AS (SELECT 1 AS n) SELECT * FROM joomla.jos_payments'],
        ];
    }

    #[DataProvider('aliasTricks')]
    public function testAnAliasIsNeverATable(string $sql): void
    {
        $guard = new SqlGuard('joomla', 'jos_', ['jos_content'], ['public']);
        $this->refused(static fn () => $guard->analyse($sql, false), 'sql_rejected');
    }

    public function testDeleteFromATableNamedByAnAlias(): void
    {
        $guard = new SqlGuard('joomla', 'jos_', ['jos_content'], ['public']);
        $this->refused(static fn () => $guard->analyse('DELETE FROM #__payments WHERE id = 1 AND 1 = (SELECT 1 FROM (SELECT 1) AS jos_payments)', true), 'sql_rejected');
    }

    public static function honestQueries(): array
    {
        return [
            ['WITH recent AS (SELECT id FROM #__content) SELECT r.id FROM recent r JOIN #__content c ON c.id = r.id'],
            ['WITH a AS (SELECT id FROM #__content), b (n) AS (SELECT id FROM a) SELECT * FROM #__content c JOIN b ON b.n = c.id'],
            ['WITH RECURSIVE n AS (SELECT 1 AS i UNION ALL SELECT i + 1 FROM n WHERE i < 5) SELECT * FROM n'],
            ['SELECT x.n FROM (SELECT COUNT(*) AS n FROM #__content) AS x'],
            ['SELECT c.id FROM #__content c, #__content d WHERE d.id = c.id'],
            ['SELECT joomla.jos_content.id FROM joomla.jos_content'],
        ];
    }

    #[DataProvider('honestQueries')]
    public function testHonestQueriesStillRun(string $sql): void
    {
        $guard = new SqlGuard('joomla', 'jos_', ['jos_content'], ['public']);
        self::assertFalse($guard->analyse($sql, false)['write']);
    }

    public function testEveryColumnOfASettingsTable(): void
    {
        $guard = new SqlGuard('joomla', 'jos_', ['jos_modules'], ['public']);
        $run   = static function (string $sql) use ($guard): void {
            [, $tokens] = $guard->tokenize($sql);
            DatabaseActions::checkSettingsTables($tokens, 'jos_', static fn () => ['id', 'title', 'ordering', 'params']);
        };

        foreach (['DISTINCTROW', 'HIGH_PRIORITY', 'SQL_NO_CACHE', 'STRAIGHT_JOIN', 'SQL_BIG_RESULT', 'DISTINCT'] as $word) {
            $this->refused(static fn () => $run("SELECT $word * FROM jos_modules"), 'column_protected');
            $this->refused(static fn () => $run("SELECT $word *, 1 FROM jos_modules"), 'column_protected');
        }

        $run('SELECT ordering * 2, COUNT(*) FROM jos_modules');
        $run('SELECT id FROM jos_modules WHERE ordering * 2 > 4');
        self::addToAssertionCount(1);
    }

    public function testAnApprovalFitsOneRequestOnly(): void
    {
        $s       = TestServices::make();
        $gateway = $s->gateway();
        $make    = static fn (array $props) => new ActionDefinition('x', 'database', true, 'POST', 'x', 'x', $props, [], static fn () => []);
        $def     = $make(['sql' => ['type' => 'string']]);

        foreach (["UPDATE x -- \xFF", "\xC3("] as $sql) {
            $this->refused(static fn () => $gateway->validate($def, ['sql' => $sql]), 'invalid_parameter');
        }

        $update = $make(['id' => ['type' => 'integer'], 'data' => ['type' => 'object']]);
        $this->refused(static fn () => $gateway->validate($update, ['id' => 5, 'data' => ['name' => 'x', 'zz' => INF]]), 'invalid_parameter');
        $this->refused(static fn () => $gateway->validate($update, ['id' => 5, 'data' => '{"name":"x","zz":1e999}']), 'invalid_parameter');
        $this->refused(static fn () => $gateway->validate($update, ['id' => 5, 'data' => ['name' => 'x', "k\xFF" => 1]]), 'invalid_parameter');

        // And the fingerprint itself never falls back to an empty text
        $this->expectException(\JsonException::class);
        Confirmations::paramsHash('php_write', ['path' => 'a', 'content' => "\xFF"]);
    }

    public function testAnApprovalFitsOneSourceOnly(): void
    {
        $c   = new Confirmations(Db::create());
        $ctx = TestServices::context();
        $p   = ['zip_path' => 'images/a.zip', 'target' => 'images'];

        $ctx->dryRun = true;
        $ctx->bindSource('zip_path', 'aaa');
        $ctx->dryRun = false;
        $code        = $c->create($ctx, 'folders_unzip', $p, 's')->details['confirm_code'];

        $later = TestServices::context();
        $c->consume($later, 'folders_unzip', $p, $code);
        $later->bindSource('zip_path', 'aaa');
        $this->refused(static fn () => $later->bindSource('zip_path', 'bbb'), 'source_changed');

        // Without an approval there is nothing to compare with
        $plain = TestServices::context();
        $plain->bindSource('zip_path', 'bbb');
        self::assertSame(['zip_path' => 'bbb'], $plain->sources);
    }

    public function testTheApproverIsToldWhenTheTextIsCut(): void
    {
        $c       = new Confirmations(Db::create());
        $summary = $c->create(TestServices::context(), 'x', [], str_repeat('a', Confirmations::MAX_SUMMARY + 7) . 'END')->details['summary'];
        self::assertStringNotContainsString('END', $summary);
        self::assertStringContainsString('10', strtok($summary, "\n"));
    }

    public function testTheApproverSeesTheNewLines(): void
    {
        $lines = FileService::diffLines("<?php\na();\nb();\n", "<?php\na();\nevil();\nb();\n");
        self::assertSame(['@ line 3', '+ evil();'], $lines);
        self::assertSame(['@ line 1', '+ x', '- a'], FileService::diffLines('a', 'x'));
        self::assertSame([], FileService::diffLines("a\n", "a\n"));
        self::assertStringContainsString('NOT SHOWN', implode("\n", FileService::diffLines('', implode("\n", range(1, 3000)))));
    }

    public static function respelled(): array
    {
        return [[['parent_id' => '&#55;'], ['parent_id' => '7']], [['parent_id' => '<b>7'], ['parent_id' => '7']], [['state' => '&#45;2'], ['state' => '-2']],
            [['force_ssl' => '0.2e1'], ['force_ssl' => 0]], [['menutype' => 'main&#109;enu'], ['menutype' => 'mainmenu']], [['groups' => ['2', '&#55;']], ['groups' => ['2', '7']]]];
    }

    #[DataProvider('respelled')]
    public function testAValueIsSavedAsItWasChecked(array $sent, array $valid): void
    {
        $this->refused(static fn () => AbstractActions::requireSameValues($sent, $valid), 'invalid');
    }

    public function testOrdinaryValuesPass(): void
    {
        AbstractActions::requireSameValues(
            ['title' => 'A &amp; B', 'state' => '1', 'catid' => 8, 'introtext' => '<p>x &lt; y</p>', 'featured' => true, 'ordering' => '', 'alias' => 'Mein Artikel', 'groups' => [2, '3'], 'params' => ['a' => '100%'], 'gone' => 5],
            ['title' => 'A & B', 'state' => 1, 'catid' => '8', 'introtext' => '<p>x &lt; y</p>', 'featured' => 1, 'ordering' => 0, 'alias' => 'mein-artikel', 'groups' => ['2', 3], 'params' => ['a' => 100]]
        );
        self::addToAssertionCount(1);
    }

    public function testMailSignInSettingsAreFixed(): void
    {
        $this->refused(static fn () => (new LockoutGuard(1))->checkConfigChange(['smtp_oauth2_token_url' => 'https://evil.example/t']), 'config_forbidden');
        $this->refused(static fn () => (new LockoutGuard(1))->checkConfigChange(['SMTP_OAuth2_Something_New' => 'x']), 'config_forbidden');
    }

    public function testStopEndsTheRestOfABatch(): void
    {
        $s = TestServices::make();
        $s->state()->set('master', 1);
        $s->gateway()->requireRunning();
        $s->db()->setQuery("UPDATE #__sitemanager_state SET value = '0' WHERE name = 'master'")->execute();
        $this->refused(static fn () => $s->gateway()->requireRunning(), 'api_off');
    }

    public static function quotedTricks(): array
    {
        return [
            [false, 'SELECT "query_to_xml"(\'select password from jos_users\', true, false, \'\') AS x'],
            [false, 'SELECT "current_setting"(\'data_directory\')'],
            [false, 'SELECT "anything"(1)'],
            [true, 'SELECT `load_file`(\'/etc/hostname\')'],
            [true, 'SELECT `sleep`(1)'],
            [false, 'WITH u AS (SELECT 1) SELECT id FROM U&"jos_#0075sers" UESCAPE \'#\''],
            [false, 'SELECT U&"p#0061ssword" FROM jos_content'],
            [false, 'SELECT u&\'\\0061\' FROM jos_content'],
            [false, 'SELECT "a#b" FROM jos_content'],
            [false, 'WITH "JOS_PAYMENTS" AS (SELECT 1) SELECT * FROM jos_payments'],
            [false, 'WITH "Payments" AS (SELECT 1) SELECT * FROM payments'],
            [true, 'WITH JOS_PAYMENTS AS (SELECT 1) SELECT * FROM jos_payments'],
            [true, 'SELECT id FROM ((SELECT 1 AS one) a, jos_payments)'],
            [true, 'SELECT x.id FROM ((SELECT 1 AS one) a, jos_payments x)'],
            [true, 'SELECT id FROM ((SELECT 1 AS one) a JOIN jos_payments)'],
        ];
    }

    #[DataProvider('quotedTricks')]
    public function testQuotedNamesAndBracketsHideNothing(bool $mysql, string $sql): void
    {
        $guard = new SqlGuard('joomla', 'jos_', ['jos_content'], ['public'], $mysql);
        $this->refused(static fn () => $guard->analyse($sql, false), 'sql_rejected');
    }

    public function testQuotedNamesStillWork(): void
    {
        $pg = new SqlGuard('joomla', 'jos_', ['jos_content'], ['public'], false);
        $my = new SqlGuard('joomla', 'jos_', ['jos_content'], [], true);

        foreach (['SELECT "id", upper("title") FROM "#__content" WHERE "state" = 1',
            'SELECT id FROM ((SELECT id FROM #__content) UNION ALL (SELECT id FROM #__content) ORDER BY id DESC LIMIT 5) x'] as $sql) {
            self::assertFalse($pg->analyse($sql, false)['write']);
        }

        self::assertFalse($my->analyse('SELECT `id`, `title` FROM `#__content` WHERE `state` = 1', false)['write']);
        self::assertTrue($my->analyse('INSERT INTO `#__content` (`title`) VALUES (\'x\')', true)['write']);
    }

    public function testAnAliasOfASettingsTableIsAlwaysSeen(): void
    {
        foreach ([[true, 'SELECT `where`.params FROM jos_modules `where`'], [true, 'SELECT `fetch`.id, `fetch`.params FROM jos_modules AS `fetch`'],
            [true, 'SELECT lateral.params FROM jos_modules lateral'], [true, 'SELECT `on`.* FROM jos_modules `on`'],
            [false, 'SELECT "where" FROM jos_modules "where"'], [false, 'SELECT m.params FROM jos_modules * m WHERE EXISTS (SELECT 1 FROM jos_content m)'],
            [false, 'SELECT offset.params FROM jos_modules offset']] as [$mysql, $sql]) {
            $guard      = new SqlGuard('joomla', 'jos_', ['jos_modules', 'jos_content'], ['public'], $mysql);
            [, $tokens] = $guard->tokenize($sql);
            $this->refused(static fn () => DatabaseActions::checkSettingsTables($tokens, 'jos_', static fn () => ['id', 'title', 'params']), 'column_protected');
        }

        $guard      = new SqlGuard('joomla', 'jos_', ['jos_modules', 'jos_content'], ['public'], false);
        [, $tokens] = $guard->tokenize('SELECT m.id FROM jos_modules m FULL JOIN jos_content c ON c.id = m.id ORDER BY m.id LIMIT 2 OFFSET 1');
        DatabaseActions::checkSettingsTables($tokens, 'jos_', static fn () => ['id', 'title', 'params']);
    }

    public function testTrashingIsSeenHoweverItIsWritten(): void
    {
        foreach (['state = -2', 'state = 0-2', 'state = -(2)', "published='-2'", 'state = +-2', 'state = CASE WHEN 1=1 THEN -2 END', '`state` = 1 - 3', 'state = state - 3'] as $set) {
            self::assertTrue(DatabaseActions::setsTrashed('UPDATE jos_content SET ' . $set . ' WHERE id = 1'), $set);
        }

        foreach (['state = 1', "state = '0', title = 'x'", 'published=2', 'title = \'a\' WHERE state = 1 AND id = 5', 'featured = 1 WHERE (published = 1) OR state = 0'] as $set) {
            self::assertFalse(DatabaseActions::setsTrashed('UPDATE jos_content SET ' . $set), $set);
        }
    }
}
