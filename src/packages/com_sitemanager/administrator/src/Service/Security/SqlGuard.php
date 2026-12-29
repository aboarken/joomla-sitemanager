<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Security;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;

/**
 * Checks SQL statements for the Database feature.
 *
 * Allowed: one SELECT (also WITH ... SELECT, SHOW, DESCRIBE, EXPLAIN) and, with Write, one INSERT or UPDATE (DELETE needs Modify) or
 * DELETE on a single table of the Joomla database. Never allowed: DROP, TRUNCATE, ALTER, GRANT, CREATE (USER), other
 * databases or schemas, file access, multiple statements, executable comments.
 */
final class SqlGuard
{
    public const FORBIDDEN_WORDS = [
        'DROP', 'TRUNCATE', 'ALTER', 'GRANT', 'REVOKE', 'CREATE', 'RENAME', 'LOAD', 'LOAD_FILE', 'OUTFILE', 'DUMPFILE',
        'HANDLER', 'LOCK', 'UNLOCK', 'CALL', 'EXECUTE', 'EXEC', 'PREPARE', 'DEALLOCATE', 'USE', 'SHUTDOWN', 'KILL', 'FLUSH',
        'RESET', 'PURGE', 'INSTALL', 'UNINSTALL', 'OPTIMIZE', 'REPAIR', 'CHECKSUM', 'IMPORT', 'COPY', 'VACUUM', 'REINDEX',
        'CLUSTER', 'LISTEN', 'NOTIFY', 'SECURITY', 'DEFINER', 'OWNER', 'PRIVILEGES', 'IDENTIFIED', 'PASSWORD',
        'SLEEP', 'BENCHMARK', 'GET_LOCK', 'RELEASE_LOCK', 'PG_SLEEP', 'PG_READ_FILE', 'PG_READ_BINARY_FILE', 'PG_LS_DIR',
        'PG_STAT_FILE', 'LO_IMPORT', 'LO_EXPORT', 'LO_GET', 'LO_PUT', 'DBLINK', 'DBLINK_EXEC', 'SYS_EXEC', 'SYS_EVAL',
        'XP_CMDSHELL', 'PG_TERMINATE_BACKEND', 'PG_CANCEL_BACKEND', 'SET_CONFIG', 'PG_RELOAD_CONF', 'CURRENT_SETTING',
        'DATABASE', 'SCHEMA', 'USER', 'ROLE', 'TABLESPACE', 'SERVER', 'EVENT', 'TRIGGER', 'PROCEDURE', 'FUNCTION',
        'CURRENT_USER', 'SESSION_USER', 'CURRENT_ROLE', 'SYSTEM_USER', 'CURRENT_CATALOG', 'INET_SERVER_ADDR',
        'INET_SERVER_PORT', 'VERSION_COMPILE_OS',
        // Re-encoding a value would carry a secret past the masks of the response
        'ENCODE', 'DECODE', 'TO_HEX', 'HEX', 'UNHEX', 'TO_BASE64', 'FROM_BASE64', 'COMPRESS', 'UNCOMPRESS', 'CONVERT_TO',
        'CONVERT_FROM', 'AES_ENCRYPT', 'AES_DECRYPT', 'ENCRYPT', 'DES_ENCRYPT', 'DES_DECRYPT',
    ];

    /** Databases and schemas that are never readable. */
    public const FORBIDDEN_SCHEMAS = ['INFORMATION_SCHEMA', 'PERFORMANCE_SCHEMA', 'MYSQL', 'SYS', 'PG_CATALOG', 'PG_TOAST', 'PG_TEMP'];

    private const READ_START  = ['SELECT', 'WITH', 'SHOW', 'DESCRIBE', 'DESC', 'EXPLAIN'];
    private const WRITE_START = ['INSERT', 'UPDATE', 'DELETE'];

    /** Words after which a table name follows */
    private const TABLE_INTRO = ['FROM', 'JOIN', 'STRAIGHT_JOIN', 'INTO', 'UPDATE', 'TABLE', 'TABLES'];

    /**
     * Forbidden words that are also common column names. They are accepted where they can only be an identifier:
     * after a "." or directly before ",", ")", "=" or AS. Never before "(" (DATABASE(), USER() stay refused).
     */
    private const IDENTIFIER_WORDS = [
        'USER', 'PASSWORD', 'EVENT', 'ROLE', 'SERVER', 'OWNER', 'SECURITY', 'FUNCTION', 'SCHEMA', 'DATABASE', 'TRIGGER',
        'PROCEDURE', 'TABLESPACE', 'DEFINER', 'PRIVILEGES',
    ];

    /**
     * @param  string        $dbName  Current database name
     * @param  string        $prefix  Joomla table prefix
     * @param  list<string>  $tables  Tables of the Joomla database (full names)
     * @param  list<string>  $schemas Other allowed qualifiers (e.g. "public" on PostgreSQL)
     */
    public function __construct(
        private readonly string $dbName,
        private readonly string $prefix,
        private readonly array $tables,
        private readonly array $schemas = [],
        private readonly bool $mysql = true
    ) {
    }

    /**
     * @return array{type: string, write: bool, sql: string, table: ?string, where: ?string, set: ?string, values: int}
     */
    public function analyse(string $sql, bool $writeAllowed): array
    {
        if (str_contains($sql, "\0")) {
            throw $this->reject('COM_SITEMANAGER_ERR_SQL_INVALID');
        }

        [$clean, $tokens] = $this->tokenize($sql);

        if (!$tokens) {
            throw $this->reject('COM_SITEMANAGER_ERR_SQL_EMPTY');
        }

        // One statement only (a trailing semicolon is fine)
        $last = end($tokens);

        if ($last['t'] === 'sym' && $last['v'] === ';') {
            array_pop($tokens);
            $clean = rtrim(rtrim($clean, " \f\n\r\t\v\0"), ';');
        }

        foreach ($tokens as $t) {
            if ($t['t'] === 'sym' && $t['v'] === ';') {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_MULTI');
            }
        }

        $first = $tokens[0]['t'] === 'word' ? $tokens[0]['u'] : '';
        $write = \in_array($first, self::WRITE_START, true);

        if (!$write && !\in_array($first, self::READ_START, true)) {
            throw $this->reject('COM_SITEMANAGER_ERR_SQL_STATEMENT', $first ?: '?');
        }

        if ($write && !$writeAllowed) {
            throw new ApiException(403, 'feature_read_only', Lang::t('COM_SITEMANAGER_ERR_SQL_READONLY'));
        }

        if ($first === 'SHOW') {
            $this->checkShow($tokens);
        }

        if (\in_array($first, ['DESCRIBE', 'DESC', 'EXPLAIN'], true)) {
            $this->checkDescribe($tokens);
        }

        foreach ($tokens as $i => $t) {
            // MySQL system and user variables (@@datadir, @x := ...) show server details and carry state
            if ($this->mysql && $t['t'] === 'sym' && $t['v'] === '@') {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_FORBIDDEN', '@');
            }

            // A name in quotes is a table or a column, never a function: "query_to_xml"(…) and `load_file`(…) would
            // otherwise pass every check on words. Only a table of ours stands before a bracket (INSERT INTO `t` (…)).
            if ($t['t'] === 'ident') {
                if (($tokens[$i + 1]['v'] ?? '') === '(' && !\in_array(strtolower($t['v']), $this->tables, true)) {
                    throw $this->reject('COM_SITEMANAGER_ERR_SQL_FORBIDDEN', $t['v']);
                }

                if (preg_match('/^(PG_|LO_|DBLINK)|_TO_XML|^(TS_STAT|TS_REWRITE)$/', $t['u'])) {
                    throw $this->reject('COM_SITEMANAGER_ERR_SQL_FORBIDDEN', $t['u']);
                }

                continue;
            }

            if ($t['t'] !== 'word') {
                continue;
            }

            // Names written with Unicode escapes (PostgreSQL: U&"…" UESCAPE) are not what they look like
            if ($t['u'] === 'UESCAPE') {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_IDENTIFIER');
            }

            if (\in_array($t['u'], self::FORBIDDEN_WORDS, true) && !$this->isIdentifier($tokens, $i)) {
                // A column called "user" in quotes, or in an identifier position, is not a keyword.
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_FORBIDDEN', $t['u']);
            }

            if (\in_array($t['u'], self::FORBIDDEN_SCHEMAS, true)) {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_OTHER_DB');
            }

            // PostgreSQL: system tables and functions (pg_shadow, pg_settings, pg_read_file ...), large objects,
            // and the functions that run a query given as text (query_to_xml, ts_stat ...)
            if (preg_match('/^(PG_|LO_|DBLINK)|_TO_XML|^(TS_STAT|TS_REWRITE)$/', $t['u'])) {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_FORBIDDEN', $t['u']);
            }

            // Write statements hidden inside a read statement (e.g. WITH x AS (DELETE ...) SELECT)
            if (!$write && $i > 0 && \in_array($t['u'], self::WRITE_START, true)) {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_FORBIDDEN', $t['u']);
            }

            if (!$write && $t['u'] === 'INTO') {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_FORBIDDEN', 'INTO');
            }

            if ($t['u'] === 'FOR' && isset($tokens[$i + 1]) && \in_array($tokens[$i + 1]['u'] ?? '', ['UPDATE', 'SHARE'], true)) {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_FORBIDDEN', 'FOR UPDATE');
            }
        }

        foreach ($tokens as $t) {
            if ($t['t'] === 'ident' && \in_array(strtoupper($t['v']), self::FORBIDDEN_SCHEMAS, true)) {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_OTHER_DB');
            }
        }

        $this->checkTables($tokens);

        $result = ['type' => strtolower($first), 'write' => $write, 'sql' => $clean, 'table' => null, 'where' => null, 'set' => null, 'values' => 0];

        if ($write) {
            $result = array_merge($result, $this->analyseWrite($first, $clean, $tokens));
        }

        return $result;
    }

    /**
     * Tables after FROM/JOIN/INTO/UPDATE must be tables this user may reach; qualified names may only use the current
     * database, a known table or an alias.
     *
     * An alias is chosen by the caller and holds only in its own part of the statement: in another part the same name
     * is the real table. So an alias never counts as a table; it only explains the "x." in front of a column.
     *
     * @param  list<array{t: string, v: string, u: string, o: int, d: int}>  $tokens
     */
    private function checkTables(array $tokens): void
    {
        $tables  = array_map('strtolower', $this->tables);
        $allowed = array_map('strtolower', array_merge([$this->dbName], $this->schemas));
        $aliases = [];
        $ctes    = $this->commonTables($tokens);
        $named   = array_merge($tables, array_keys($ctes));
        $n       = \count($tokens);

        // Collect aliases: <table> [AS] alias, and CTE names: WITH name AS (
        for ($i = 0; $i < $n; $i++) {
            $t = $tokens[$i];

            if (($t['t'] === 'ident' || $t['t'] === 'word') && \in_array(strtolower($t['v']), $named, true)) {
                $j = $i + 1;

                if (isset($tokens[$j]) && $tokens[$j]['u'] === 'AS') {
                    $j++;
                }

                if (isset($tokens[$j]) && ($tokens[$j]['t'] === 'ident' || ($tokens[$j]['t'] === 'word' && !$this->isClauseWord($tokens[$j]['u'])))) {
                    $aliases[] = strtolower($tokens[$j]['v']);
                }
            }

            if ($t['t'] === 'sym' && $t['v'] === ')' && isset($tokens[$i + 1])) {
                // derived table alias: (...) [AS] alias
                $j = $i + 1;

                if ($tokens[$j]['u'] === 'AS') {
                    $j++;
                }

                if (isset($tokens[$j]) && ($tokens[$j]['t'] === 'ident' || ($tokens[$j]['t'] === 'word' && !$this->isClauseWord($tokens[$j]['u'])))) {
                    $aliases[] = strtolower($tokens[$j]['v']);
                }
            }
        }

        $aliases = array_merge($aliases, array_keys($ctes));

        for ($i = 0; $i < $n; $i++) {
            $t = $tokens[$i];

            // Qualified names a.b or a.b.c
            if (isset($tokens[$i + 1]) && $tokens[$i + 1]['v'] === '.' && ($t['t'] === 'ident' || $t['t'] === 'word')) {
                $q          = strtolower($t['v']);
                $threeParts = isset($tokens[$i + 3]) && $tokens[$i + 3]['v'] === '.';

                if ($threeParts && !\in_array($q, $allowed, true)) {
                    throw $this->reject('COM_SITEMANAGER_ERR_SQL_OTHER_DB');
                }

                if (!\in_array($q, $allowed, true) && !\in_array($q, $tables, true) && !\in_array($q, $aliases, true)) {
                    throw $this->reject('COM_SITEMANAGER_ERR_SQL_OTHER_DB');
                }

                // a.table: the table must be ours
                if (\in_array($q, $allowed, true) && isset($tokens[$i + 2]) && !$threeParts) {
                    $name = strtolower($tokens[$i + 2]['v']);

                    if ($tokens[$i + 2]['v'] !== '*' && !\in_array($name, $tables, true)) {
                        throw $this->reject('COM_SITEMANAGER_ERR_SQL_UNKNOWN_TABLE', $tokens[$i + 2]['v']);
                    }
                }
            }

            // Tables listed with commas: FROM a, b (every name after a comma in the FROM list is a table too)
            if ($t['t'] === 'word' && \in_array($t['u'], ['FROM', 'USING'], true)) {
                for ($k = $i + 1; $k < $n; $k++) {
                    $x = $tokens[$k];

                    if (
                        $x['d'] < $t['d'] || ($x['d'] === $t['d'] && $x['t'] === 'word'
                        && \in_array($x['u'], ['WHERE', 'GROUP', 'ORDER', 'LIMIT', 'HAVING', 'UNION', 'INTERSECT', 'EXCEPT', 'WINDOW', 'RETURNING', 'FOR', 'FETCH', 'OFFSET', 'SET', 'VALUES', 'SELECT'], true))
                    ) {
                        break;
                    }

                    if ($x['d'] !== $t['d'] || $x['v'] !== ',' || !isset($tokens[$k + 1])) {
                        continue;
                    }

                    $j = $k + 1;

                    if ($tokens[$j]['t'] === 'word' && $tokens[$j]['u'] === 'LATERAL') {
                        $j++;
                    }

                    if (!isset($tokens[$j])) {
                        continue;
                    }

                    if ($tokens[$j]['v'] === '(') {
                        $this->requireSubQuery($tokens, $j);

                        continue;
                    }

                    if ($tokens[$j]['t'] !== 'word' && $tokens[$j]['t'] !== 'ident') {
                        throw $this->reject('COM_SITEMANAGER_ERR_SQL_INVALID');
                    }

                    $j = $this->tableToken($tokens, $j, $allowed);

                    $name = strtolower($tokens[$j]['v']);

                    // A function used as a table (generate_series(...), unnest(...)) is not a table name
                    if (($tokens[$j + 1]['v'] ?? '') === '(') {
                        continue;
                    }

                    if (!\in_array($name, $tables, true) && !(($tokens[$j - 1]['v'] ?? '') !== '.' && self::isCommonTable($ctes, $name, $j))) {
                        throw $this->reject('COM_SITEMANAGER_ERR_SQL_UNKNOWN_TABLE', $tokens[$j]['v']);
                    }
                }
            }

            if ($t['t'] === 'word' && \in_array($t['u'], self::TABLE_INTRO, true) && isset($tokens[$i + 1])) {
                $next = $tokens[$i + 1];

                if ($next['t'] === 'sym') {
                    // Only a sub-query may follow in brackets: "FROM (table)" and "{ OJ table ... }" name tables
                    // that would not be checked
                    $this->requireSubQuery($tokens, $i + 1);

                    continue;
                }

                if ($t['u'] === 'FROM' && $next['t'] === 'word' && \in_array($next['u'], ['DUAL'], true)) {
                    continue;
                }

                // Qualified: check the last part
                $j    = $this->tableToken($tokens, $i + 1, $allowed);
                $name = strtolower($tokens[$j]['v']);

                if (\in_array($t['u'], ['FROM', 'JOIN', 'STRAIGHT_JOIN'], true) && $j === $i + 1 && self::isCommonTable($ctes, $name, $j)) {
                    continue;
                }

                if (!\in_array($name, $tables, true)) {
                    throw $this->reject('COM_SITEMANAGER_ERR_SQL_UNKNOWN_TABLE', $tokens[$j]['v']);
                }
            }
        }
    }

    /**
     * The token with the table's own name in a table position ("t", "db.t"). In front of it only the current database
     * (or a schema of it) may stand, never an alias: "alias.t" would be table t of a database with that name.
     *
     * @param  list<array{t: string, v: string, u: string, o: int, d: int}>  $tokens
     * @param  list<string>                                                  $allowed
     */
    private function tableToken(array $tokens, int $j, array $allowed): int
    {
        while (isset($tokens[$j + 1], $tokens[$j + 2]) && $tokens[$j + 1]['v'] === '.') {
            if (!\in_array(strtolower($tokens[$j]['v']), $allowed, true)) {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_OTHER_DB');
            }

            $j += 2;
        }

        return $j;
    }

    /**
     * The names of the WITH at the start of the statement, with the tokens of their definitions. A WITH inside a
     * sub-query is left out: its names hold only there.
     *
     * @param  list<array{t: string, v: string, u: string, o: int, d: int}>  $tokens
     *
     * @return array<string, array{from: int, to: int, recursive: bool}>
     */
    private function commonTables(array $tokens): array
    {
        $i = 0;

        while (isset($tokens[$i]) && $tokens[$i]['t'] === 'word' && \in_array($tokens[$i]['u'], ['EXPLAIN', 'ANALYZE'], true)) {
            $i++;
        }

        if (($tokens[$i]['u'] ?? '') !== 'WITH') {
            return [];
        }

        $i++;
        $out       = [];
        $recursive = $tokens[$i]['t'] === 'word' && $tokens[$i]['u'] === 'RECURSIVE';
        $i        += $recursive ? 1 : 0;
        // The index after the bracket that closes the one at $open
        $close = static function (int $open) use ($tokens): ?int {
            for ($k = $open, $depth = 0; isset($tokens[$k]); $k++) {
                $depth += $tokens[$k]['t'] === 'sym' ? match ($tokens[$k]['v']) {
                    '(' => 1,
                    ')' => -1,
                    default => 0,
                } : 0;

                if ($depth === 0) {
                    return $k + 1;
                }
            }

            return null;
        };

        while (isset($tokens[$i]) && \in_array($tokens[$i]['t'], ['ident', 'word'], true)) {
            $name = strtolower($tokens[$i]['v']);

            // A name that could be taken for a real table is no name for a WITH: one of this site's tables, or (in
            // PostgreSQL, where "Name" and name are two things) a quoted name with capitals
            if (
                \in_array($name, $this->tables, true) || ($this->prefix !== '' && str_starts_with($name, strtolower($this->prefix)))
                || ($tokens[$i]['t'] === 'ident' && $tokens[$i]['v'] !== $name)
            ) {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_IDENTIFIER');
            }

            $i++;

            if (($tokens[$i]['v'] ?? '') === '(') {
                $i = $close($i);
            }

            if ($i === null || ($tokens[$i]['u'] ?? '') !== 'AS') {
                break;
            }

            $i++;

            while (\in_array($tokens[$i]['u'] ?? '', ['NOT', 'MATERIALIZED'], true)) {
                $i++;
            }

            if (($tokens[$i]['v'] ?? '') !== '(' || ($end = $close($i)) === null) {
                break;
            }

            // A name given twice: the first one counts, so nothing is read as defined before it is
            $out[$name] ??= ['from' => $i, 'to' => $end, 'recursive' => $recursive];
            $i = $end;

            if (($tokens[$i]['v'] ?? '') !== ',') {
                break;
            }

            $i++;
        }

        return $out;
    }

    /**
     * Whether a name at this place means the WITH name: after its definition, or inside it when it is recursive.
     * Anywhere before that the database reads the name as a real table.
     *
     * @param  array<string, array{from: int, to: int, recursive: bool}>  $ctes
     */
    private static function isCommonTable(array $ctes, string $name, int $at): bool
    {
        return isset($ctes[$name]) && ($at >= $ctes[$name]['to'] || ($ctes[$name]['recursive'] && $at > $ctes[$name]['from']));
    }

    /**
     * What follows a table keyword in brackets must be a sub-query: ( SELECT ..., ( WITH ..., ( VALUES ...
     *
     * @param  list<array{t: string, v: string, u: string, o: int, d: int}>  $tokens
     */
    private function requireSubQuery(array $tokens, int $i): void
    {
        if ($tokens[$i]['v'] !== '(') {
            throw $this->reject('COM_SITEMANAGER_ERR_SQL_INVALID');
        }

        // "((SELECT …) a, other_table)" is a list of tables in brackets, not a sub-query: directly inside the first
        // bracket nothing may follow a closing bracket but the words that join two queries
        if (($tokens[$i + 1]['v'] ?? '') === '(') {
            $inner = $tokens[$i]['d'] + 1;

            for ($k = $i + 1; isset($tokens[$k]) && $tokens[$k]['d'] >= $inner; $k++) {
                $x = $tokens[$k];

                if ($x['d'] !== $inner || $x['v'] === '(' || $x['v'] === ')') {
                    continue;
                }

                $joins = $x['t'] === 'word' && \in_array($x['u'], ['UNION', 'INTERSECT', 'EXCEPT', 'ALL', 'DISTINCT', 'ORDER', 'BY', 'LIMIT', 'OFFSET', 'ASC', 'DESC'], true);
                $value = \in_array($x['t'], ['num', 'word', 'ident'], true) && \in_array($tokens[$k - 1]['u'] ?? '', ['BY', 'LIMIT', 'OFFSET', 'ASC', 'DESC'], true)
                    || \in_array($x['u'], ['ASC', 'DESC'], true);

                if (!$joins && !$value) {
                    throw $this->reject('COM_SITEMANAGER_ERR_SQL_INVALID');
                }
            }
        }

        while (isset($tokens[$i]) && $tokens[$i]['v'] === '(') {
            $i++;
        }

        if (!isset($tokens[$i]) || $tokens[$i]['t'] !== 'word' || !\in_array($tokens[$i]['u'], ['SELECT', 'WITH', 'VALUES', 'TABLE'], true)) {
            throw $this->reject('COM_SITEMANAGER_ERR_SQL_INVALID');
        }
    }

    /**
     * DESCRIBE, DESC and EXPLAIN either explain a query (its tables are checked like any other) or describe a
     * table, which must be one of ours.
     *
     * @param  list<array{t: string, v: string, u: string, o: int, d: int}>  $tokens
     */
    private function checkDescribe(array $tokens): void
    {
        foreach ($tokens as $t) {
            if ($t['t'] === 'word' && \in_array($t['u'], ['SELECT', 'WITH', 'TABLE'], true)) {
                return;
            }
        }

        $j = 1;

        if (!isset($tokens[$j]) || ($tokens[$j]['t'] !== 'word' && $tokens[$j]['t'] !== 'ident')) {
            throw $this->reject('COM_SITEMANAGER_ERR_SQL_INVALID');
        }

        while (isset($tokens[$j + 1], $tokens[$j + 2]) && $tokens[$j + 1]['v'] === '.') {
            $j += 2;
        }

        if (!\in_array(strtolower($tokens[$j]['v']), array_map('strtolower', $this->tables), true)) {
            throw $this->reject('COM_SITEMANAGER_ERR_SQL_UNKNOWN_TABLE', $tokens[$j]['v']);
        }
    }

    /**
     * @param  list<array{t: string, v: string, u: string, o: int, d: int}>  $tokens
     */
    private function isIdentifier(array $tokens, int $i): bool
    {
        if (!\in_array($tokens[$i]['u'], self::IDENTIFIER_WORDS, true)) {
            return false;
        }

        $prev = $tokens[$i - 1]['v'] ?? '';
        $next = $tokens[$i + 1] ?? null;

        if ($next !== null && $next['v'] === '(') {
            return false;
        }

        // A bare USER is the database account name on PostgreSQL: only "alias.user" is a column there.
        if ($tokens[$i]['u'] === 'USER') {
            return $prev === '.';
        }

        return $prev === '.' || $next === null
            || \in_array($next['v'], [',', ')', '='], true)
            || ($next['t'] === 'word' && \in_array($next['u'], ['AS', 'FROM'], true));
    }

    private function isClauseWord(string $u): bool
    {
        return \in_array($u, ['WHERE', 'SET', 'JOIN', 'LEFT', 'RIGHT', 'INNER', 'OUTER', 'CROSS', 'ON', 'USING', 'GROUP', 'ORDER',
            'LIMIT', 'OFFSET', 'HAVING', 'UNION', 'VALUES', 'SELECT', 'FROM', 'NATURAL', 'STRAIGHT_JOIN', 'WINDOW', 'RETURNING', 'AS', 'FULL'], true);
    }

    /**
     * @param  list<array{t: string, v: string, u: string, o: int, d: int}>  $tokens
     *
     * @return array{table: string, where: ?string, set: ?string, values: int}
     */
    private function analyseWrite(string $type, string $clean, array $tokens): array
    {
        $words = array_map(static fn ($t) => $t['u'], $tokens);

        foreach (['JOIN', 'USING'] as $w) {
            if (\in_array($w, $words, true)) {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_SINGLE_TABLE');
            }
        }

        $tableIndex = match ($type) {
            'UPDATE' => 1,
            'DELETE' => ($tokens[1]['u'] ?? '') === 'FROM' ? 2 : -1,
            'INSERT' => ($tokens[1]['u'] ?? '') === 'INTO' ? 2 : -1,
            default  => -1,
        };

        if ($tableIndex < 0 || !isset($tokens[$tableIndex])) {
            throw $this->reject('COM_SITEMANAGER_ERR_SQL_SINGLE_TABLE');
        }

        // skip db qualifier
        while (isset($tokens[$tableIndex + 1], $tokens[$tableIndex + 2]) && $tokens[$tableIndex + 1]['v'] === '.') {
            $tableIndex += 2;
        }

        $table = $tokens[$tableIndex]['v'];

        // No aliases and no second table: UPDATE t SET / DELETE FROM t WHERE / INSERT INTO t (…) only
        $next = $tokens[$tableIndex + 1] ?? null;
        $allowedNext = match ($type) {
            'UPDATE' => ['SET'],
            'DELETE' => ['WHERE', ''],
            default  => ['(', 'VALUES', 'SELECT', 'SET', ''],
        };

        if (!\in_array($next === null ? '' : ($next['t'] === 'word' ? $next['u'] : $next['v']), $allowedNext, true)) {
            throw $this->reject('COM_SITEMANAGER_ERR_SQL_SINGLE_TABLE');
        }

        if ($type === 'UPDATE') {
            foreach ($tokens as $i => $t) {
                if ($i > $tableIndex && $t['d'] === 0 && $t['t'] === 'word' && $t['u'] === 'FROM') {
                    throw $this->reject('COM_SITEMANAGER_ERR_SQL_SINGLE_TABLE');
                }
            }
        }

        // Only one table: a comma at depth 0 before SET/WHERE means a multi-table statement
        $where = null;
        $set   = null;
        $whereStart = null;
        $end   = \strlen($clean);

        foreach ($tokens as $i => $t) {
            if ($t['d'] !== 0 || $i <= $tableIndex) {
                continue;
            }

            if ($type !== 'INSERT' && $t['v'] === ',' && $whereStart === null && ($type === 'DELETE' || !\in_array('SET', \array_slice($words, 0, $i), true))) {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_SINGLE_TABLE');
            }

            if ($t['u'] === 'SET' && $set === null && $type === 'UPDATE') {
                $set = (string) $t['o'];
            }

            if ($t['u'] === 'WHERE' && $whereStart === null && $type !== 'INSERT') {
                $whereStart = $t['o'] + 5;
            }

            if ($whereStart !== null && \in_array($t['u'], ['ORDER', 'LIMIT', 'RETURNING'], true) && $t['o'] > $whereStart) {
                $end = $t['o'];
                break;
            }
        }

        if ($whereStart !== null) {
            $where = trim(substr($clean, $whereStart, $end - $whereStart), " \f\n\r\t\v\0");
        }

        if ($type === 'UPDATE') {
            if ($set === null) {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_INVALID');
            }

            $setEnd = $whereStart !== null ? $whereStart - 5 : $end;
            $set    = trim(substr($clean, (int) $set + 3, $setEnd - (int) $set - 3), " \f\n\r\t\v\0");
        } else {
            $set = null;
        }

        $values = 0;

        if ($type === 'INSERT') {
            $inValues = false;

            foreach ($tokens as $t) {
                if ($t['d'] === 0 && \in_array($t['u'], ['VALUES', 'VALUE'], true)) {
                    $inValues = true;
                    continue;
                }

                if ($inValues && $t['d'] === 0 && $t['v'] === '(') {
                    $values++;
                }

                if ($inValues && $t['d'] === 0 && $t['t'] === 'word' && !\in_array($t['u'], ['VALUES', 'VALUE'], true)) {
                    break;
                }
            }
        }

        return ['table' => $table, 'where' => $where, 'set' => $set, 'values' => $values];
    }

    /**
     * Strip comments, replace the #__ prefix, and split into tokens with their nesting depth.
     *
     * @return array{0: string, 1: list<array{t: string, v: string, u: string, o: int, d: int}>}
     */
    public function tokenize(string $sql): array
    {
        $len    = \strlen($sql);
        $out    = '';
        $tokens = [];
        $depth  = 0;
        $i      = 0;

        while ($i < $len) {
            $c  = $sql[$i];
            $c2 = substr($sql, $i, 2);

            // Comments
            if ($c2 === '/*') {
                if (($sql[$i + 2] ?? '') === '!' || ($sql[$i + 2] ?? '') === '+') {
                    throw $this->reject('COM_SITEMANAGER_ERR_SQL_COMMENT');
                }

                $endPos = strpos($sql, '*/', $i + 2);

                if ($endPos === false) {
                    throw $this->reject('COM_SITEMANAGER_ERR_SQL_INVALID');
                }

                $i = $endPos + 2;
                $out .= ' ';
                continue;
            }

            // "#" starts a comment on MySQL only; on PostgreSQL it is the XOR operator.
            if ($c2 === '--' || $this->mysql && $c === '#' && substr($sql, $i, 3) !== '#__') {
                $endPos = strpos($sql, "\n", $i);
                $i      = $endPos === false ? $len : $endPos + 1;
                $out .= ' ';
                continue;
            }

            // Text in double quotes is a string on MySQL and a name on PostgreSQL (and on MySQL in ANSI mode).
            // A guard that guesses wrong can be made to overlook part of the statement, so on MySQL it is refused.
            if ($c === '"' && $this->mysql) {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_DOUBLE_QUOTES');
            }

            // Strings
            if ($c === "'") {
                $start = $i;
                $i++;
                $slashes = 0;

                while ($i < $len) {
                    if ($sql[$i] === '\\') {
                        $slashes++;
                        $i++;
                        continue;
                    }

                    if ($sql[$i] === "'") {
                        // MySQL reads \' as a quote inside the string, PostgreSQL as the end of the string
                        // (and both can be configured the other way). Where the string ends must never be
                        // a matter of opinion: a quote after an odd number of backslashes is refused.
                        if ($slashes % 2 === 1) {
                            throw $this->reject('COM_SITEMANAGER_ERR_SQL_BACKSLASH_QUOTE');
                        }

                        if (($sql[$i + 1] ?? '') === "'") {
                            $slashes = 0;
                            $i += 2;
                            continue;
                        }

                        break;
                    }

                    $slashes = 0;
                    $i++;
                }

                if ($i >= $len) {
                    throw $this->reject('COM_SITEMANAGER_ERR_SQL_INVALID');
                }

                $i++;
                $str      = substr($sql, $start, $i - $start);
                $tokens[] = ['t' => 'str', 'v' => $str, 'u' => '', 'o' => \strlen($out), 'd' => $depth];
                $out .= $str;
                continue;
            }

            // PostgreSQL dollar-quoted strings are not accepted (they hide code)
            if ($c === '$' && preg_match('/^\$[A-Za-z_]*\$/', substr($sql, $i, 40))) {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_INVALID');
            }

            // U&"n#0061me" and U&'…' (PostgreSQL) write characters as codes: a name must be readable as it stands
            if (preg_match('/\G[uU]&\s*["\']/A', $sql, $m, 0, $i)) {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_IDENTIFIER');
            }

            // Quoted identifiers: `name` (MySQL) and "name" (PostgreSQL). Only plain names: no quote characters,
            // no doubled quotes, nothing that could carry SQL. "[" is not a quote here (PostgreSQL arrays).
            if ($c === '`' || $c === '"') {
                $endPos = strpos($sql, $c, $i + 1);

                if ($endPos === false) {
                    throw $this->reject('COM_SITEMANAGER_ERR_SQL_INVALID');
                }

                $name = substr($sql, $i + 1, $endPos - $i - 1);

                if (($sql[$endPos + 1] ?? '') === $c || !preg_match('/^(#__)?[A-Za-z0-9_$][A-Za-z0-9_$ .-]*$/', $name) || ($c === '`' && !$this->mysql)) {
                    throw $this->reject('COM_SITEMANAGER_ERR_SQL_IDENTIFIER');
                }

                $name     = str_replace('#__', $this->prefix, $name);
                $quoted   = $c . $name . $c;
                $tokens[] = ['t' => 'ident', 'v' => $name, 'u' => strtoupper($name), 'o' => \strlen($out), 'd' => $depth];
                $out .= $quoted;
                $i = $endPos + 1;
                continue;
            }

            if (ctype_space($c)) {
                $out .= $c;
                $i++;
                continue;
            }

            // Words (also #__ prefixed names)
            if (preg_match('/\G(#__)?[A-Za-z_][A-Za-z0-9_$]*/A', $sql, $m, 0, $i) || preg_match('/\G#__[A-Za-z0-9_$]*/A', $sql, $m, 0, $i)) {
                $word     = str_replace('#__', $this->prefix, $m[0]);
                $tokens[] = ['t' => 'word', 'v' => $word, 'u' => strtoupper($word), 'o' => \strlen($out), 'd' => $depth];
                $out .= $word;
                $i += \strlen($m[0]);
                continue;
            }

            if (preg_match('/\G[0-9]+(\.[0-9]+)?([eE][-+]?[0-9]+)?/A', $sql, $m, 0, $i) || preg_match('/\G0x[0-9a-fA-F]+/A', $sql, $m, 0, $i)) {
                $tokens[] = ['t' => 'num', 'v' => $m[0], 'u' => '', 'o' => \strlen($out), 'd' => $depth];
                $out .= $m[0];
                $i += \strlen($m[0]);
                continue;
            }

            if ($c === '(') {
                $tokens[] = ['t' => 'sym', 'v' => '(', 'u' => '(', 'o' => \strlen($out), 'd' => $depth];
                $depth++;
                $out .= $c;
                $i++;
                continue;
            }

            if ($c === ')') {
                $depth--;

                if ($depth < 0) {
                    throw $this->reject('COM_SITEMANAGER_ERR_SQL_INVALID');
                }

                $tokens[] = ['t' => 'sym', 'v' => ')', 'u' => ')', 'o' => \strlen($out), 'd' => $depth];
                $out .= $c;
                $i++;
                continue;
            }

            $tokens[] = ['t' => 'sym', 'v' => $c, 'u' => $c, 'o' => \strlen($out), 'd' => $depth];
            $out .= $c;
            $i++;
        }

        if ($depth !== 0) {
            throw $this->reject('COM_SITEMANAGER_ERR_SQL_INVALID');
        }

        return [$out, $tokens];
    }

    /**
     * SHOW is for looking at the Joomla tables only: not at accounts, other databases, or what other sessions run.
     *
     * @param  list<array<string, mixed>>  $tokens
     */
    private function checkShow(array $tokens): void
    {
        $words = [];

        foreach (\array_slice($tokens, 1, 3) as $t) {
            $words[] = $t['t'] === 'word' ? $t['u'] : '';
        }

        $w = array_values(array_filter($words, static fn ($v) => !\in_array($v, ['FULL', 'EXTENDED'], true)));
        $a = $w[0] ?? '';
        $b = $w[1] ?? '';
        $ok = \in_array($a, ['TABLES', 'COLUMNS', 'FIELDS', 'INDEX', 'INDEXES', 'KEYS'], true)
            || ($a === 'TABLE' && $b === 'STATUS');

        if (!$ok) {
            throw $this->reject('COM_SITEMANAGER_ERR_SQL_FORBIDDEN', trim('SHOW ' . $a, " \f\n\r\t\v\0"));
        }

        // "SHOW COLUMNS IN table IN database": IN names a table or database like FROM does, unchecked
        foreach ($tokens as $i => $t) {
            if ($t['t'] === 'word' && $t['u'] === 'IN' && ($tokens[$i + 1]['v'] ?? '') !== '(') {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_FORBIDDEN', 'SHOW … IN');
            }
        }
    }

    /**
     * The row count of a top-level LIMIT (or FETCH FIRST n), null when there is none.
     * Anything but plain numbers is refused: the limit is what keeps a result small.
     *
     * @param  list<array<string, mixed>>  $tokens
     */
    public function topLevelLimit(array $tokens): ?int
    {
        foreach ($tokens as $i => $t) {
            if ($t['d'] !== 0 || $t['t'] !== 'word') {
                continue;
            }

            $n1 = $tokens[$i + 1] ?? null;
            $n2 = $tokens[$i + 2] ?? null;
            $n3 = $tokens[$i + 3] ?? null;

            if ($t['u'] === 'LIMIT') {
                if (($n1['t'] ?? '') !== 'num' || !ctype_digit((string) $n1['v'])) {
                    throw $this->reject('COM_SITEMANAGER_ERR_SQL_LIMIT');
                }

                // MySQL: LIMIT offset, count
                if (($n2['v'] ?? '') === ',') {
                    if (($n3['t'] ?? '') !== 'num' || !ctype_digit((string) $n3['v'])) {
                        throw $this->reject('COM_SITEMANAGER_ERR_SQL_LIMIT');
                    }

                    return (int) $n3['v'];
                }

                return (int) $n1['v'];
            }

            if ($t['u'] === 'FETCH') {
                if (!\in_array($n1['u'] ?? '', ['FIRST', 'NEXT'], true) || ($n2['t'] ?? '') !== 'num' || !ctype_digit((string) $n2['v'])) {
                    throw $this->reject('COM_SITEMANAGER_ERR_SQL_LIMIT');
                }

                return (int) $n2['v'];
            }
        }

        return null;
    }

    private function reject(string $key, mixed ...$args): ApiException
    {
        return new ApiException(422, 'sql_rejected', Lang::t($key, ...$args));
    }
}
