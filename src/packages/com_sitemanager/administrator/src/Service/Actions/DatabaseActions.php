<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Actions;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SecretMask;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SqlGuard;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

/**
 * Feature 22 - Database (Critical).
 *
 * Read only: SELECT (also WITH, SHOW, DESCRIBE, EXPLAIN) on the tables of the Joomla database, inside a read-only
 * transaction, with a row limit and a time limit. Write: one INSERT, UPDATE or DELETE on one table, previewed
 * with a dry run (affected-row count) and backed up (the affected rows) before running. Never DROP, TRUNCATE, ALTER,
 * GRANT, CREATE USER or other databases (see SqlGuard).
 */
final class DatabaseActions extends AbstractActions
{
    /** Most rows an UPDATE/DELETE may touch (they are all backed up first) */
    public const MAX_WRITE_ROWS = 50000;

    /** Longest text returned per cell */
    public const MAX_CELL = 10000;

    /** Tables never read: sessions, remember-me keys, multi-factor secrets, user accounts (password hashes; use the Users feature) */
    public const NO_READ = ['session', 'user_keys', 'user_mfa', 'webauthn_credentials', 'users',
        // API token seeds, settings of extensions (keys, passwords), download keys, and this component's own secrets
        'user_profiles', 'extensions', 'update_sites', 'sitemanager_state', 'sitemanager_confirmations',
        // Mail templates can carry their own SMTP password, scheduled tasks the keys of the requests they send:
        // tasks have their own permission, which masks them
        'mail_templates', 'scheduler_tasks',
        // Pending updates carry the download keys of paid extensions (extra_query); the Extension updates tools list them
        'updates'];

    /** Tables never written here (lock-out protection): use the Users and Extension settings features instead */
    public const NO_WRITE = ['session', 'user_keys', 'user_mfa', 'webauthn_credentials', 'users', 'user_usergroup_map', 'usergroups',
        'viewlevels', 'user_profiles', 'extensions', 'assets', 'sitemanager_state', 'sitemanager_log', 'sitemanager_backups',
        'sitemanager_confirmations', 'sitemanager_ratelimit', 'schemas', 'template_styles',
        // A custom field of the type "SQL" runs the query stored in it, on every table: fields are made with the Content tools
        'fields',
        // Rows that name a PHP file to load, a class or a function to call
        'postinstall_messages', 'content_types', 'action_log_config', 'action_logs_extensions',
        // Where updates are downloaded from
        'update_sites', 'update_sites_extensions', 'updates'];

    /**
     * An UPDATE that may set "state" or "published" to trashed (-2). Only a plain number that is not negative, alone,
     * is taken as harmless: "0-2", "-(2)" and a CASE can all come out as -2.
     */
    public static function setsTrashed(string $sql): bool
    {
        if (!preg_match_all('/\b(?:state|published)[`"]?\s*=\s*(.{0,40})/is', $sql, $all)) {
            return false;
        }

        foreach ($all[1] as $value) {
            if (!preg_match('/^(\'\+?[0-9]+\'|\+?[0-9]+)\s*(,|\)|;|$|(WHERE|AND|OR|ORDER|LIMIT|RETURNING)\b)/i', $value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tables whose "params" column holds the settings of modules, menu items and template styles, with the keys
     * and passwords in them. Through the database permission the rest of these tables is readable, the settings
     * are not: no "params", no "*", no row as a whole. The Modules, Menus and Templates tools show the settings,
     * with the secrets masked.
     */
    public const SETTINGS_TABLES = ['modules', 'menu', 'template_styles'];

    /** Columns never read (password hashes, MFA secrets) */
    public const NO_COLUMNS = ['PASSWORD', 'OTPKEY', 'OTEP'];

    public function actions(): array
    {
        return [
            $this->action('db_tables', 'database', false, 'GET', 'db/tables', 'List the tables of the Joomla database (with the table prefix) and their approximate row counts. Use #__ as the prefix in queries.', [], [], [$this, 'tables']),
            $this->action('db_describe', 'database', false, 'GET', 'db/table/:table', 'Show the columns, types and primary key of a Joomla table (name with #__ or the real prefix).', [
                'table' => S::str('Table name, e.g. #__content.'),
            ], ['table'], [$this, 'describe'], ['pathVars' => ['table' => '([A-Za-z0-9_#]+)'], 'target' => 'table']),
            $this->action('db_query', 'database', false, 'POST', 'db/query', 'Run one read-only SQL statement (SELECT, WITH ... SELECT, SHOW, DESCRIBE, EXPLAIN) on the Joomla database. Write #__ for the table prefix. Results are limited in rows and time.', [
                'sql'   => S::str('The SQL statement, e.g. SELECT id, title FROM #__content WHERE state = 1'),
                'limit' => S::int('Maximum rows (default and maximum: the row limit in the settings).'),
            ], ['sql'], [$this, 'query'], ['target' => 'sql']),
            $this->action('db_execute', 'database', true, 'POST', 'db/execute', 'Run one INSERT, UPDATE or DELETE on one table of the Joomla database. Use dry_run first to see how many rows change. The affected rows are backed up before running (Undo puts them back). Always needs two-step confirmation.', [
                'sql' => S::str('The SQL statement, e.g. UPDATE #__content SET featured = 0 WHERE id = 12'),
            ], ['sql'], [$this, 'execute'], ['target' => 'sql', 'destructive' => true]),
        ];
    }

    private function db(): DatabaseInterface
    {
        return $this->services->db();
    }

    private function isPostgres(): bool
    {
        return $this->db()->getServerType() === 'postgresql';
    }

    /**
     * Tables of the Joomla database (those with the site prefix).
     *
     * @return list<string>
     */
    private function joomlaTables(): array
    {
        $prefix = strtolower($this->db()->getPrefix());

        return array_values(array_filter($this->db()->getTableList(), static fn ($t) => $prefix === '' || str_starts_with(strtolower((string) $t), $prefix)));
    }

    /**
     * Joomla tables the user's Database permission reaches at a position. The tables a statement names must all be
     * among them: the SQL check refuses any other table.
     *
     * @return list<string>
     */
    private function reachableTables(Context $ctx, int $mode): array
    {
        $prefix  = $this->db()->getPrefix();
        $gateway = $this->services->gateway();

        return array_values(array_filter($this->joomlaTables(), static fn ($t) => $gateway->allowsItem($ctx, 'database', $mode, '#__' . substr((string) $t, \strlen($prefix)))));
    }

    private function guard(Context $ctx, int $mode): SqlGuard
    {
        $schemas = [];

        if ($this->isPostgres()) {
            $schemas[] = 'public';

            try {
                $schemas[] = (string) $this->db()->setQuery('SELECT current_schema()')->loadResult();
            } catch (\Throwable) {
            }
        }

        return new SqlGuard((string) Factory::getApplication()->get('db'), $this->db()->getPrefix(), $this->reachableTables($ctx, $mode), array_values(array_unique(array_filter($schemas))), !str_contains(strtolower($this->db()->getServerType()), 'postgres'));
    }

    /**
     * Resolve a table name given by the client (with #__ or the real prefix) to a Joomla table.
     */
    private function table(string $name): string
    {
        $real   = str_replace('#__', $this->db()->getPrefix(), trim($name, " `\"[]"));
        $tables = $this->joomlaTables();

        foreach ($tables as $t) {
            if (strcasecmp($t, $real) === 0) {
                return $t;
            }
        }

        throw new ApiException(404, 'unknown_table', Lang::t('COM_SITEMANAGER_ERR_SQL_UNKNOWN_TABLE', $name));
    }

    /**
     * Primary key column of a table, or null when it has none (or more than one column).
     */
    private function primaryKey(string $table): ?string
    {
        $db = $this->db();

        if ($this->isPostgres()) {
            $cols = $db->setQuery(
                'SELECT a.attname FROM pg_index i JOIN pg_attribute a ON a.attrelid = i.indrelid AND a.attnum = ANY(i.indkey)'
                . ' WHERE i.indrelid = to_regclass(' . $db->quote($db->quoteName($table)) . ') AND i.indisprimary'
            )->loadColumn();
        } else {
            $cols = [];

            foreach ($db->getTableKeys($table) as $k) {
                if (($k->Key_name ?? '') === 'PRIMARY') {
                    $cols[] = (string) $k->Column_name;
                }
            }
        }

        return \count($cols) === 1 ? (string) $cols[0] : null;
    }

    // ------------------------------------------------------------------ tools

    /**
     * @return array<string, mixed>
     */
    public function tables(array $p, Context $ctx): array
    {
        $db     = $this->db();
        $counts = [];

        try {
            if ($this->isPostgres()) {
                foreach ($db->setQuery("SELECT relname, reltuples::bigint AS n FROM pg_class WHERE relkind = 'r'")->loadObjectList() as $r) {
                    $counts[strtolower((string) $r->relname)] = max(0, (int) $r->n);
                }
            } else {
                foreach ($db->setQuery('SHOW TABLE STATUS')->loadObjectList() as $r) {
                    $counts[strtolower((string) $r->Name)] = (int) $r->Rows;
                }
            }
        } catch (\Throwable) {
        }

        $prefix = $db->getPrefix();
        $items  = [];

        foreach ($this->reachableTables($ctx, Features::READ) as $t) {
            $items[] = [
                'table'        => '#__' . substr($t, \strlen($prefix)),
                'name'         => $t,
                'rows_approx'  => $counts[strtolower($t)] ?? null,
            ];
        }

        return ['prefix' => $prefix, 'database_type' => $db->getServerType(), 'tables' => $items, 'total' => \count($items)];
    }

    /**
     * @return array<string, mixed>
     */
    public function describe(array $p, Context $ctx): array
    {
        $table   = $this->table((string) $p['table']);
        $this->services->gateway()->requireItem($ctx, 'database', Features::READ, '#__' . substr($table, \strlen($this->db()->getPrefix())));
        $columns = [];

        foreach ($this->db()->getTableColumns($table, false) as $name => $c) {
            $c = (array) $c;
            $columns[] = [
                'name'     => (string) $name,
                'type'     => (string) ($c['Type'] ?? $c['type'] ?? ''),
                'nullable' => strtoupper((string) ($c['Null'] ?? $c['null'] ?? '')) === 'YES',
                'default'  => $c['Default'] ?? $c['default'] ?? null,
                'comment'  => (string) ($c['Comment'] ?? $c['comments'] ?? ''),
            ];
        }

        return ['table' => '#__' . substr($table, \strlen($this->db()->getPrefix())), 'name' => $table, 'primary_key' => $this->primaryKey($table), 'columns' => $columns];
    }

    /**
     * @return array<string, mixed>
     */
    public function query(array $p, Context $ctx): array
    {
        $settings = $this->services->settings();
        $max      = $settings->dbRowLimit();
        $limit    = max(1, min($max, (int) ($p['limit'] ?? $max)));
        $guard    = $this->guard($ctx, Features::READ);
        $info     = $guard->analyse((string) $p['sql'], false);
        $sql      = rtrim(trim($info['sql'], " \f\n\r\t\v\0"), ';');
        $this->checkSensitive($guard, $sql, false);

        // Add a LIMIT to SELECT statements that have none at the top level
        if (\in_array($info['type'], ['select', 'with'], true)) {
            [, $tokens] = $guard->tokenize($sql);
            $own        = $guard->topLevelLimit($tokens);

            // The row limit is enforced by the database, not after everything was loaded
            if ($own === null) {
                $sql .= ' LIMIT ' . ($limit + 1);
            } elseif ($own > $limit + 1) {
                throw new ApiException(422, 'sql_rejected', Lang::t('COM_SITEMANAGER_ERR_SQL_LIMIT_MAX', $limit));
            }
        }

        $start = microtime(true);
        $rows  = $this->inReadOnlyTransaction(fn () => $this->db()->setQuery($sql)->loadAssocList(), $settings->dbTimeLimit());

        $truncated = \count($rows) > $limit;
        $rows      = \array_slice($rows, 0, $limit);

        return [
            'type'        => $info['type'],
            'columns'     => $rows ? array_keys($rows[0]) : [],
            'rows'        => array_map([self::class, 'cleanRow'], $rows),
            'row_count'   => \count($rows),
            'truncated'   => $truncated,
            'row_limit'   => $limit,
            'duration_ms' => (int) round((microtime(true) - $start) * 1000),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function execute(array $p, Context $ctx): array
    {
        $db    = $this->db();
        $guard = $this->guard($ctx, Features::WRITE);
        $info  = $guard->analyse((string) $p['sql'], true);

        // DELETE needs Modify, on the permission and on the table when the permission is limited to some tables.
        // So does an UPDATE that sets a state to trashed (state or published = -2), like every other way to trash.
        $trashes = $info['type'] === 'update'
            && self::setsTrashed((string) $info['sql']);

        if (($info['type'] === 'delete' || $trashes) && $ctx->level < Features::MODIFY) {
            $ctx->level = Features::MODIFY;
            $this->services->gateway()->requireFeature($ctx, 'database', Features::WRITE);
            $guard = $this->guard($ctx, Features::MODIFY);
            $info  = $guard->analyse((string) $p['sql'], true);
        }

        $sql   = rtrim(trim($info['sql'], " \f\n\r\t\v\0"), ';');
        $this->checkSensitive($guard, $sql, true);
        $type  = $info['type'];

        if (!\in_array($type, ['insert', 'update', 'delete'], true)) {
            throw new ApiException(400, 'not_a_write', Lang::t('COM_SITEMANAGER_ERR_DB_USE_QUERY'));
        }

        $this->checkSingleTable($guard, $sql, $type);
        $table = $this->table((string) $info['table']);
        $key   = $this->primaryKey($table);
        $where = $info['where'];
        $count = 0;
        $sample = [];

        if ($type === 'insert') {
            $count = (int) $info['values'];

            // INSERT ... SELECT (or SET) can write any number of rows and cannot be previewed: only VALUES lists
            if ($count < 1) {
                throw new ApiException(422, 'sql_rejected', Lang::t('COM_SITEMANAGER_ERR_SQL_INSERT_VALUES'));
            }
        } else {
            $countSql = 'SELECT COUNT(*) FROM ' . $db->quoteName($table) . ($where !== null && $where !== '' ? ' WHERE ' . $where : '');
            $count    = (int) $this->inReadOnlyTransaction(fn () => $db->setQuery($countSql)->loadResult(), $this->services->settings()->dbTimeLimit());
            $sampleSql = 'SELECT * FROM ' . $db->quoteName($table) . ($where !== null && $where !== '' ? ' WHERE ' . $where : '') . ' LIMIT 20';
            $sample   = array_map([self::class, 'cleanRow'], $this->inReadOnlyTransaction(fn () => $db->setQuery($sampleSql)->loadAssocList(), $this->services->settings()->dbTimeLimit()));
        }

        $result = [
            'type'          => $type,
            'table'         => '#__' . substr($table, \strlen($db->getPrefix())),
            'where'         => $where,
            // The whole statement: whoever approves it must see what is written, not only where
            'sql'           => $sql,
            'affected_rows' => $count,
            'all_rows'      => $type !== 'insert' && ($where === null || $where === ''),
            'sample'        => $sample,
            'backup'        => $type === 'insert' ? ($key ? 'new rows are recorded so Undo can delete them' : 'not possible (no single-column primary key)') : 'affected rows are backed up before running',
        ];

        if ($ctx->dryRun) {
            return $result;
        }

        if ($type !== 'insert') {
            if ($key === null) {
                throw new ApiException(422, 'no_primary_key', Lang::t('COM_SITEMANAGER_ERR_DB_NO_KEY'));
            }

            if ($count > self::MAX_WRITE_ROWS) {
                throw new ApiException(413, 'too_many_rows', Lang::t('COM_SITEMANAGER_ERR_DB_TOO_MANY_ROWS', self::MAX_WRITE_ROWS));
            }

            // Back up exactly the rows the statement can touch
            $backupSql = 'SELECT * FROM ' . $db->quoteName($table) . ($where !== null && $where !== '' ? ' WHERE ' . $where : '');
            $rows      = $db->setQuery($backupSql)->loadAssocList();
            $this->services->backups()->backupRows($ctx, $table, $key, $rows, $type . ' ' . $table);
        }

        $maxBefore = null;

        if ($type === 'insert' && $key !== null) {
            $maxBefore = $db->setQuery('SELECT MAX(' . $db->quoteName($key) . ') FROM ' . $db->quoteName($table))->loadResult();
        }

        $affected = $this->inWriteTransaction(function () use ($db, $sql) {
            $db->setQuery($sql)->execute();

            return (int) $db->getAffectedRows();
        }, $this->services->settings()->dbTimeLimit());

        $result['affected_rows'] = $affected;
        unset($result['sample']);

        // INSERT: record the new rows (integer keys above the previous maximum) so Undo can delete them
        if ($type === 'insert' && $key !== null && ($maxBefore === null || is_numeric($maxBefore))) {
            $q = $db->createQuery()->select($db->quoteName($key))->from($db->quoteName($table));

            if ($maxBefore !== null) {
                $q->where($db->quoteName($key) . ' > ' . (int) $maxBefore);
            }

            $ids = array_map('intval', $db->setQuery($q, 0, 10000)->loadColumn());

            if ($ids && \count($ids) <= max($affected, 1) * 2) {
                $this->services->backups()->backupRows($ctx, $table, $key, [], 'insert ' . $table, $ids);
                $result['new_ids'] = $ids;
            }
        }

        return $result;
    }

    // ------------------------------------------------------------------ helpers

    /**
     * UPDATE and DELETE must name one table without an alias and read no other table at the top level
     * (no UPDATE ... FROM, DELETE ... USING): the backup re-runs the WHERE clause on that table alone.
     */
    private function checkSingleTable(SqlGuard $guard, string $sql, string $type): void
    {
        if ($type === 'insert') {
            return;
        }

        [, $tokens] = $guard->tokenize($sql);
        $i = $type === 'update' ? 1 : 2;

        while (isset($tokens[$i + 2]) && $tokens[$i + 1]['v'] === '.') {
            $i += 2;
        }

        $next = $tokens[$i + 1]['u'] ?? '';
        $ok   = $type === 'update' ? ['SET'] : ['WHERE', 'RETURNING', ''];

        if (!\in_array($next, $ok, true)) {
            throw new ApiException(422, 'sql_rejected', Lang::t('COM_SITEMANAGER_ERR_SQL_SINGLE_TABLE'));
        }

        foreach (\array_slice($tokens, $i + 1) as $t) {
            if ($t['d'] === 0 && \in_array($t['u'], ['FROM', 'USING', 'JOIN'], true)) {
                throw new ApiException(422, 'sql_rejected', Lang::t('COM_SITEMANAGER_ERR_SQL_SINGLE_TABLE'));
            }
        }
    }

    /**
     * A statement that names a table with settings (SETTINGS_TABLES) must list plain columns of it: not the settings
     * column, not "*", not the table or its alias as a whole row, and not the table under new column names.
     * Otherwise the settings could be returned under another name, cut in pieces or wrapped in a function, past the
     * masks of the response.
     *
     * @param  list<array{t: string, v: string, u: string, o: int, d: int}>  $tokens
     * @param  (callable(string): ?list<string>)|null  $columnsOf  The columns of a settings table by its bare name
     *                                                             ("modules"); when given, "alias.name" must be one
     *                                                             of them (PostgreSQL also reads "alias.function")
     */
    public static function checkSettingsTables(array $tokens, string $prefix, ?callable $columnsOf = null): void
    {
        $count = \count($tokens);
        $rows  = [];   // Names that stand for a whole row of a settings table (the table name, its aliases) => table
        $found = null;
        $after = ['WHERE', 'JOIN', 'ON', 'USING', 'LEFT', 'RIGHT', 'INNER', 'OUTER', 'FULL', 'CROSS', 'NATURAL', 'ORDER', 'GROUP', 'HAVING', 'LIMIT',
            'OFFSET', 'UNION', 'INTERSECT', 'EXCEPT', 'SET', 'VALUES', 'SELECT', 'RETURNING', 'FOR', 'WINDOW', 'FETCH', 'AS', 'STRAIGHT_JOIN', 'LATERAL'];

        // Words that can follow a table and can never be its alias, in MySQL, MariaDB and PostgreSQL alike
        $reserved = array_diff($after, ['OUTER', 'FULL', 'OFFSET', 'FETCH', 'WINDOW', 'LATERAL', 'RETURNING', 'NATURAL', 'CROSS']);

        foreach ($tokens as $i => $t) {
            if ($t['t'] !== 'word' && $t['t'] !== 'ident') {
                continue;
            }

            $name = strtolower($t['v']);
            $bare = $prefix !== '' && str_starts_with($name, $prefix) ? substr($name, \strlen($prefix)) : ($prefix === '' ? $name : null);

            if ($bare === null || !\in_array($bare, self::SETTINGS_TABLES, true)) {
                continue;
            }

            $found       = $t['v'];
            $rows[$name] = $bare;

            // FROM table [AS] alias
            $j = $i + 1;

            if ($j < $count && $tokens[$j]['u'] === 'AS') {
                $j++;
            }

            // "FROM modules * m" (PostgreSQL's old way to say "and its child tables") would read as a multiplication
            if ($j < $count && $tokens[$j]['v'] === '*') {
                throw new ApiException(403, 'column_protected', Lang::t('COM_SITEMANAGER_ERR_DB_SETTINGS', $found));
            }

            // A name in quotes is an alias whatever it says ("where"); so is a word that is not reserved everywhere
            if ($j < $count && ($tokens[$j]['t'] === 'ident' || ($tokens[$j]['t'] === 'word' && !\in_array($tokens[$j]['u'], $reserved, true)))) {
                $rows[strtolower($tokens[$j]['v'])] = $bare;
                $j++;
            }

            // FROM table AS x(c1, c2, ...) gives every column a new name, the settings column included
            if ($j < $count && $tokens[$j]['v'] === '(' && $j > $i + 1) {
                throw new ApiException(403, 'column_protected', Lang::t('COM_SITEMANAGER_ERR_DB_SETTINGS', $found));
            }
        }

        if ($found === null) {
            return;
        }

        $refuse = static fn () => new ApiException(403, 'column_protected', Lang::t('COM_SITEMANAGER_ERR_DB_SETTINGS', $found));

        foreach ($tokens as $i => $t) {
            $prev  = $tokens[$i - 1] ?? null;
            $next  = $tokens[$i + 1] ?? null;
            // "x." in front of this token, and whether x stands for a settings table
            $owner = $prev !== null && $prev['v'] === '.' && isset($tokens[$i - 2]) ? strtolower($tokens[$i - 2]['v']) : null;

            if ($t['t'] === 'sym' && $t['v'] === '*') {
                // count(*) is not "every column", and multiplication has a value before it
                $counting   = $prev !== null && $prev['v'] === '(' && $next !== null && $next['v'] === ')';
                // ("SELECT DISTINCTROW * FROM" has a word before it, but nothing to multiply with after it)
                $valueNext  = $next !== null && $next['v'] !== ',' && $next['v'] !== ')' && $next['v'] !== ';'
                    && !($next['t'] === 'word' && \in_array($next['u'], array_merge($after, ['FROM', 'INTO', 'LOCK', 'PROCEDURE']), true));
                $arithmetic = $valueNext && $prev !== null && (\in_array($prev['t'], ['num', 'str'], true) || $prev['v'] === ')'
                    || (\in_array($prev['t'], ['word', 'ident'], true) && !\in_array($prev['u'], ['SELECT', 'DISTINCT', 'ALL', 'RETURNING'], true)));
                // "c.*" of another table of the statement carries no settings of these tables
                $other      = $owner !== null && !isset($rows[$owner]);

                if (!$counting && !$arithmetic && !$other) {
                    throw $refuse();
                }

                continue;
            }

            if ($t['t'] !== 'word' && $t['t'] !== 'ident') {
                continue;
            }

            if ($t['u'] === 'TABLE') {
                throw $refuse();
            }

            // The settings column: only as "c.params" of another table of the statement
            if ($t['u'] === 'PARAMS' && ($owner === null || isset($rows[$owner]))) {
                throw $refuse();
            }

            // "m.name" must be a column of the table: PostgreSQL also reads it as name(m), a function on the whole row
            if ($owner !== null && isset($rows[$owner]) && $columnsOf !== null) {
                $columns = $columnsOf($rows[$owner]);

                if ($columns !== null && !\in_array(strtolower($t['v']), array_map('strtolower', $columns), true)) {
                    throw $refuse();
                }
            }

            // The table or its alias as a value (row_to_json(m), m::text): a row carries its settings.
            // After FROM, JOIN, UPDATE or INTO it names the table; with a dot after it, a column.
            if (isset($rows[strtolower($t['v'])]) && $owner === null) {
                $qualifies = $next !== null && $next['v'] === '.';
                $declared  = $prev !== null && (\in_array($prev['u'], ['FROM', 'JOIN', 'UPDATE', 'INTO', 'AS', 'ONLY', 'STRAIGHT_JOIN'], true)
                    || isset($rows[strtolower($prev['v'])]));

                if (!$qualifies && !$declared) {
                    // A comma-separated FROM list: "FROM a, modules m"
                    $inFrom = false;

                    for ($k = $i - 1; $k >= 0; $k--) {
                        if (\in_array($tokens[$k]['u'], ['FROM', 'JOIN'], true)) {
                            $inFrom = true;
                            break;
                        }

                        if (\in_array($tokens[$k]['u'], ['SELECT', 'WHERE', 'ON', 'SET', 'ORDER', 'GROUP', 'HAVING', 'RETURNING', '('], true)) {
                            break;
                        }
                    }

                    if (!$inFrom) {
                        throw $refuse();
                    }
                }
            }
        }
    }

    /**
     * Refuse statements that touch secret tables or columns, or (for writes) tables that could lock the admin out.
     */
    private function checkSensitive(SqlGuard $guard, string $sql, bool $write): void
    {
        [, $tokens] = $guard->tokenize($sql);
        $prefix     = strtolower($this->db()->getPrefix());
        // A write can read as well (UPDATE ... SET x = (SELECT ...), RETURNING): what is never read stays unread
        $blocked    = $write ? array_values(array_unique(array_merge(self::NO_WRITE, self::NO_READ))) : self::NO_READ;

        self::checkSettingsTables($tokens, $prefix, function (string $table): ?array {
            try {
                return array_keys($this->db()->getTableColumns($this->db()->getPrefix() . $table, false));
            } catch (\Throwable) {
                return null;
            }
        });

        foreach ($tokens as $t) {
            if ($t['t'] !== 'word' && $t['t'] !== 'ident') {
                continue;
            }

            $name = strtolower($t['v']);

            // With an empty table prefix the table names are the bare names
            $bare = $prefix !== '' && str_starts_with($name, $prefix) ? substr($name, \strlen($prefix)) : ($prefix === '' ? $name : null);

            if ($bare !== null && \in_array($bare, $blocked, true)) {
                throw new ApiException(403, 'table_protected', Lang::t($write ? 'COM_SITEMANAGER_ERR_DB_TABLE_NO_WRITE' : 'COM_SITEMANAGER_ERR_DB_TABLE_NO_READ', $t['v']));
            }

            if (\in_array(strtoupper($t['v']), self::NO_COLUMNS, true)) {
                throw new ApiException(403, 'column_protected', Lang::t('COM_SITEMANAGER_ERR_DB_COLUMN', $t['v']));
            }
        }
    }

    /**
     * Run reads in a read-only transaction with a time limit.
     */
    private function inReadOnlyTransaction(\Closure $fn, int $seconds): mixed
    {
        $db = $this->db();

        if ($this->isPostgres()) {
            $db->setQuery('BEGIN')->execute();

            try {
                $db->setQuery('SET TRANSACTION READ ONLY')->execute();
                $db->setQuery('SET LOCAL statement_timeout = ' . ($seconds * 1000))->execute();
                $result = $fn();
                $db->setQuery('COMMIT')->execute();

                return $result;
            } catch (\Throwable $e) {
                try {
                    $db->setQuery('ROLLBACK')->execute();
                } catch (\Throwable) {
                }

                throw $this->dbError($e);
            }
        }

        $mariadb = stripos($db->getVersion(), 'mariadb') !== false;

        try {
            $db->setQuery($mariadb ? 'SET SESSION max_statement_time = ' . $seconds : 'SET SESSION MAX_EXECUTION_TIME = ' . ($seconds * 1000))->execute();
        } catch (\Throwable) {
        }

        $this->transactionCommand('START TRANSACTION READ ONLY');

        try {
            $result = $fn();
            $this->transactionCommand('COMMIT');

            return $result;
        } catch (\Throwable $e) {
            try {
                $this->transactionCommand('ROLLBACK');
            } catch (\Throwable) {
            }

            throw $this->dbError($e);
        } finally {
            try {
                $db->setQuery($mariadb ? 'SET SESSION max_statement_time = 0' : 'SET SESSION MAX_EXECUTION_TIME = 0')->execute();
            } catch (\Throwable) {
            }
        }
    }

    /**
     * Run a write in a transaction with a time limit (rolled back on errors).
     */
    private function inWriteTransaction(\Closure $fn, int $seconds): mixed
    {
        $db = $this->db();

        if ($this->isPostgres()) {
            $db->setQuery('BEGIN')->execute();

            try {
                $db->setQuery('SET LOCAL statement_timeout = ' . ($seconds * 1000))->execute();
                $result = $fn();
                $db->setQuery('COMMIT')->execute();

                return $result;
            } catch (\Throwable $e) {
                try {
                    $db->setQuery('ROLLBACK')->execute();
                } catch (\Throwable) {
                }

                throw $this->dbError($e);
            }
        }

        $mariadb = stripos($db->getVersion(), 'mariadb') !== false;

        if ($mariadb) {
            try {
                $db->setQuery('SET SESSION max_statement_time = ' . $seconds)->execute();
            } catch (\Throwable) {
            }
        }

        $this->transactionCommand('START TRANSACTION');

        try {
            $result = $fn();
            $this->transactionCommand('COMMIT');

            return $result;
        } catch (\Throwable $e) {
            try {
                $this->transactionCommand('ROLLBACK');
            } catch (\Throwable) {
            }

            throw $this->dbError($e);
        } finally {
            if ($mariadb) {
                try {
                    $db->setQuery('SET SESSION max_statement_time = 0')->execute();
                } catch (\Throwable) {
                }
            }
        }
    }

    private function dbError(\Throwable $e): ApiException
    {
        if ($e instanceof ApiException) {
            return $e;
        }

        $msg = $e->getMessage();

        // Never echo credentials or the server's paths
        $msg = (string) preg_replace('/(password|passwd|pwd)\s*[=:]\s*\S+/i', '$1=[secret]', $msg);
        $msg = \Aboarken\Component\Sitemanager\Administrator\Service\Security\PathGuard::maskPaths($msg, JPATH_ROOT, \dirname(JPATH_ROOT));
        $timeout = stripos($msg, 'statement timeout') !== false || stripos($msg, 'max_statement_time') !== false || stripos($msg, 'maximum statement execution time') !== false;

        return new ApiException($timeout ? 408 : 422, $timeout ? 'sql_timeout' : 'sql_error', Lang::t($timeout ? 'COM_SITEMANAGER_ERR_DB_TIMEOUT' : 'COM_SITEMANAGER_ERR_DB_ERROR', mb_substr($msg, 0, 500)));
    }

    /**
     * Sends START TRANSACTION, COMMIT or ROLLBACK to a MySQL or MariaDB server without preparing it.
     *
     * Joomla's drivers prepare every statement, and MySQL refuses to prepare START TRANSACTION ("This command is not
     * supported in the prepared statement protocol yet"). MariaDB accepts it, so the fault only shows on MySQL.
     */
    private function transactionCommand(string $sql): void
    {
        $db = $this->db();
        $db->connect();
        $connection = $db->getConnection();

        if ($connection instanceof \mysqli) {
            if ($connection->query($sql) === false) {
                throw new \RuntimeException($connection->error, $connection->errno);
            }

            return;
        }

        if ($connection instanceof \PDO) {
            $connection->exec($sql);

            return;
        }

        $db->setQuery($sql)->execute();
    }

    /**
     * Make a result row safe for JSON: binary values as base64, long values shortened.
     *
     * @param  array<string, mixed>  $row
     *
     * @return array<string, mixed>
     */
    public static function cleanRow(array $row): array
    {
        foreach ($row as $k => $v) {
            if (\is_resource($v)) {
                $v = stream_get_contents($v);
            }

            // Settings stored as JSON, whatever the column is called in the result (an alias hides the name "params"):
            // the values of secret-looking keys are masked before anything is shortened
            if (\is_string($v) && $v !== '' && ($v[0] === '{' || $v[0] === '[') && \strlen($v) <= 1048576) {
                $decoded = json_decode($v, true);

                if (\is_array($decoded)) {
                    $masked = SecretMask::mask($decoded, true);

                    if ($masked !== $decoded) {
                        $v = (string) json_encode($masked, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                    }
                }
            }

            if (\is_string($v)) {
                if (!mb_check_encoding($v, 'UTF-8')) {
                    $v = ['base64' => base64_encode(substr($v, 0, self::MAX_CELL))];
                } elseif (mb_strlen($v) > self::MAX_CELL) {
                    $v = mb_substr($v, 0, self::MAX_CELL) . '… [' . mb_strlen($v) . ' characters]';
                }
            }

            // Password hashes are never shown, whatever the query
            if (\is_string($k) && \in_array(strtolower($k), ['password', 'otpkey', 'otep'], true) && $v !== null && $v !== '') {
                $v = 'set';
            }

            if (\is_string($v) && preg_match('/\\$(2[abxy]|argon2(i|d|id)|[156])\\$/', $v)) {
                $v = '[hash]';
            }

            $row[$k] = $v;
        }

        return $row;
    }
}
