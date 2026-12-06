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
 * Allowed: one SELECT (also WITH ... SELECT, SHOW, DESCRIBE, EXPLAIN) and, with Read and write, one INSERT, UPDATE or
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
    ];

    /** Databases and schemas that are never readable. */
    public const FORBIDDEN_SCHEMAS = ['INFORMATION_SCHEMA', 'PERFORMANCE_SCHEMA', 'MYSQL', 'SYS', 'PG_CATALOG', 'PG_TOAST', 'PG_TEMP'];

    private const READ_START  = ['SELECT', 'WITH', 'SHOW', 'DESCRIBE', 'DESC', 'EXPLAIN'];
    private const WRITE_START = ['INSERT', 'UPDATE', 'DELETE'];

    /** Words after which a table name follows */
    private const TABLE_INTRO = ['FROM', 'JOIN', 'INTO', 'UPDATE', 'TABLE', 'TABLES'];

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
            $clean = rtrim(rtrim($clean), ';');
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

        foreach ($tokens as $i => $t) {
            if ($t['t'] !== 'word') {
                continue;
            }

            if (\in_array($t['u'], self::FORBIDDEN_WORDS, true) && !$this->isIdentifier($tokens, $i)) {
                // A column called "user" in quotes, or in an identifier position, is not a keyword.
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_FORBIDDEN', $t['u']);
            }

            if (\in_array($t['u'], self::FORBIDDEN_SCHEMAS, true)) {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_OTHER_DB');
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
     * Tables after FROM/JOIN/INTO/UPDATE must be tables of the Joomla database; qualified names may only use the current
     * database, a known table or an alias.
     *
     * @param  list<array{t: string, v: string, u: string, o: int, d: int}>  $tokens
     */
    private function checkTables(array $tokens): void
    {
        $tables  = array_map('strtolower', $this->tables);
        $allowed = array_map('strtolower', array_merge([$this->dbName], $this->schemas));
        $aliases = [];
        $n       = \count($tokens);

        // Collect aliases: <table> [AS] alias, and CTE names: WITH name AS (
        for ($i = 0; $i < $n; $i++) {
            $t = $tokens[$i];

            if (($t['t'] === 'ident' || $t['t'] === 'word') && \in_array(strtolower($t['v']), $tables, true)) {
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

            if (($t['t'] === 'ident' || $t['t'] === 'word') && isset($tokens[$i + 1], $tokens[$i + 2]) && $tokens[$i + 1]['u'] === 'AS' && $tokens[$i + 2]['v'] === '(') {
                $aliases[] = strtolower($t['v']);
            }
        }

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

            if ($t['t'] === 'word' && \in_array($t['u'], self::TABLE_INTRO, true) && isset($tokens[$i + 1])) {
                $next = $tokens[$i + 1];

                if ($next['t'] === 'sym') {
                    continue; // sub-query
                }

                if ($t['u'] === 'FROM' && $next['t'] === 'word' && \in_array($next['u'], ['DUAL'], true)) {
                    continue;
                }

                // Qualified: check the last part
                $j = $i + 1;

                while (isset($tokens[$j + 1], $tokens[$j + 2]) && $tokens[$j + 1]['v'] === '.') {
                    $j += 2;
                }

                $name = strtolower($tokens[$j]['v']);

                if ($t['u'] === 'FROM' && \in_array($name, $aliases, true)) {
                    continue; // CTE
                }

                if (!\in_array($name, $tables, true)) {
                    throw $this->reject('COM_SITEMANAGER_ERR_SQL_UNKNOWN_TABLE', $tokens[$j]['v']);
                }
            }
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
            $where = trim(substr($clean, $whereStart, $end - $whereStart));
        }

        if ($type === 'UPDATE') {
            if ($set === null) {
                throw $this->reject('COM_SITEMANAGER_ERR_SQL_INVALID');
            }

            $setEnd = $whereStart !== null ? $whereStart - 5 : $end;
            $set    = trim(substr($clean, (int) $set + 3, $setEnd - (int) $set - 3));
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

            // Strings
            if ($c === "'" || ($c === '"' && false)) {
                $start = $i;
                $i++;

                while ($i < $len) {
                    if ($sql[$i] === '\\') {
                        $i += 2;
                        continue;
                    }

                    if ($sql[$i] === "'") {
                        if (($sql[$i + 1] ?? '') === "'") {
                            $i += 2;
                            continue;
                        }

                        break;
                    }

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

            // Quoted identifiers
            if ($c === '`' || $c === '"' || $c === '[') {
                $close = $c === '[' ? ']' : $c;
                $endPos = strpos($sql, $close, $i + 1);

                if ($endPos === false) {
                    throw $this->reject('COM_SITEMANAGER_ERR_SQL_INVALID');
                }

                $name     = substr($sql, $i + 1, $endPos - $i - 1);
                $name     = str_replace('#__', $this->prefix, $name);
                $quoted   = $c . $name . $close;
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

    private function reject(string $key, mixed ...$args): ApiException
    {
        return new ApiException(422, 'sql_rejected', Lang::t($key, ...$args));
    }
}
