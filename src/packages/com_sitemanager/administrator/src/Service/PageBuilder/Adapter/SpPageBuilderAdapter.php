<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\PageBuilder\Adapter;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\PageBuilder\PageBuilderAdapterInterface;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * SP Page Builder 4 and 5. Pages live in #__sppagebuilder; the layout is JSON in the `content` column
 * (older pages may still hold it in `text`). Only columns that exist in the installed version are touched.
 */
final class SpPageBuilderAdapter implements PageBuilderAdapterInterface
{
    private const TABLE = '#__sppagebuilder';

    private const OPTION = 'com_sppagebuilder';

    /** Fields callers may set (besides content) */
    private const WRITABLE = ['title', 'published', 'language', 'access', 'catid', 'css', 'og_title', 'og_image', 'og_description', 'attribs', 'active'];

    /** How deep nested rows may go (the editor itself allows one level) */
    private const MAX_NESTING = 3;

    /** Columns listed in page lists */
    private const LIST_FIELDS = ['id', 'title', 'published', 'language', 'access', 'catid', 'created_on', 'created_by', 'modified', 'modified_by', 'hits', 'version'];

    /** @var array<string, string>|null */
    private ?array $columns = null;

    public function __construct(private readonly DatabaseInterface $db, private readonly string $root)
    {
    }

    public function id(): string
    {
        return 'sppagebuilder';
    }

    public function name(): string
    {
        return 'SP Page Builder';
    }

    public function detect(): bool
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName('enabled'))
            ->from($this->db->quoteName('#__extensions'))
            ->where($this->db->quoteName('type') . ' = ' . $this->db->quote('component'))
            ->where($this->db->quoteName('element') . ' = ' . $this->db->quote(self::OPTION));

        if ((int) $this->db->setQuery($query)->loadResult() !== 1) {
            return false;
        }

        $table = str_replace('#__', $this->db->getPrefix(), self::TABLE);

        return \in_array($table, $this->db->getTableList(), true);
    }

    public function version(): string
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName('manifest_cache'))
            ->from($this->db->quoteName('#__extensions'))
            ->where($this->db->quoteName('type') . ' = ' . $this->db->quote('component'))
            ->where($this->db->quoteName('element') . ' = ' . $this->db->quote(self::OPTION));
        $manifest = json_decode((string) $this->db->setQuery($query)->loadResult(), true);

        return \is_array($manifest) ? (string) ($manifest['version'] ?? '') : '';
    }

    /**
     * @return array<string, string>
     */
    private function columns(): array
    {
        return $this->columns ??= $this->db->getTableColumns(self::TABLE);
    }

    private function has(string $column): bool
    {
        return isset($this->columns()[$column]);
    }

    /**
     * Restrict a query to real pages (SPPB also stores layouts of other extensions in the same table).
     */
    private function onlyPages(\Joomla\Database\QueryInterface $query): void
    {
        if ($this->has('extension')) {
            $query->where($this->db->quoteName('extension') . ' = ' . $this->db->quote(self::OPTION));
        }

        if ($this->has('extension_view')) {
            $query->where($this->db->quoteName('extension_view') . ' = ' . $this->db->quote('page'));
        }
    }

    public function list(array $filters, int $limit, int $offset): array
    {
        $fields = array_values(array_filter(self::LIST_FIELDS, fn ($c) => $this->has($c)));
        $query  = $this->db->createQuery()->from($this->db->quoteName(self::TABLE));
        $this->onlyPages($query);

        if (($filters['search'] ?? '') !== '') {
            $search = '%' . mb_strtolower((string) $filters['search']) . '%';
            $query->where('LOWER(' . $this->db->quoteName('title') . ') LIKE :search')->bind(':search', $search);
        }

        if (isset($filters['published']) && $filters['published'] !== '' && $this->has('published')) {
            $published = (int) $filters['published'];
            $query->where($this->db->quoteName('published') . ' = :published')->bind(':published', $published, ParameterType::INTEGER);
        } elseif ($this->has('published')) {
            $query->where($this->db->quoteName('published') . ' <> -2');
        }

        if (($filters['language'] ?? '') !== '' && $this->has('language')) {
            $language = (string) $filters['language'];
            $query->where($this->db->quoteName('language') . ' = :language')->bind(':language', $language);
        }

        $count = clone $query;
        $count->select('COUNT(*)');
        $total = (int) $this->db->setQuery($count)->loadResult();

        $query->select($this->db->quoteName($fields))->order($this->db->quoteName('id') . ' ASC')->setLimit($limit, $offset);
        $items = array_map(fn ($r) => $this->cast($r), $this->db->setQuery($query)->loadAssocList());

        return ['items' => $items, 'total' => $total];
    }

    /**
     * @param  array<string, mixed>  $row
     *
     * @return array<string, mixed>
     */
    private function cast(array $row): array
    {
        foreach (['id', 'published', 'access', 'catid', 'created_by', 'modified_by', 'hits', 'active'] as $k) {
            if (isset($row[$k])) {
                $row[$k] = (int) $row[$k];
            }
        }

        return $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function row(int $id): ?array
    {
        $query = $this->db->createQuery()
            ->select('*')
            ->from($this->db->quoteName(self::TABLE))
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $this->onlyPages($query);
        $row = $this->db->setQuery($query)->loadAssoc();

        return $row ?: null;
    }

    public function get(int $id): ?array
    {
        $row = $this->row($id);

        if ($row === null) {
            return null;
        }

        $raw    = $this->contentColumn($row);
        $out    = $this->cast($row);
        $layout = json_decode((string) ($row[$raw] ?? ''), true);

        unset($out['text'], $out['content'], $out['asset_id'], $out['checked_out'], $out['checked_out_time']);

        // Decode as objects so empty {} settings stay objects when the page is sent back
        $out['content']        = \is_array($layout) ? json_decode((string) $row[$raw]) : [];
        $out['content_column'] = $raw;
        $out['format']         = 'sppagebuilder-json';
        $out['summary']        = self::summarise(\is_array($layout) ? $layout : []);

        if (isset($out['attribs']) && \is_string($out['attribs'])) {
            $out['attribs'] = json_decode($out['attribs']) ?? $out['attribs'];
        }

        return $out;
    }

    /**
     * Which column holds the layout: `content` (SPPB 4+), or `text` when content is empty on old pages.
     *
     * @param  array<string, mixed>  $row
     */
    private function contentColumn(array $row): string
    {
        if (!$this->has('content')) {
            return 'text';
        }

        $content = trim((string) ($row['content'] ?? ''), " \f\n\r\t\v\0");

        if (($content === '' || $content === '[]' || $content === 'null') && $this->has('text')) {
            $text = trim((string) ($row['text'] ?? ''), " \f\n\r\t\v\0");

            if ($text !== '' && $text !== '[]') {
                return 'text';
            }
        }

        return 'content';
    }

    /**
     * Count sections, columns and add-ons (by type).
     *
     * @param  array<int, mixed>  $rows
     *
     * @return array<string, mixed>
     */
    private static function summarise(array $rows): array
    {
        $out = ['sections' => 0, 'columns' => 0, 'addons' => 0, 'addon_types' => []];

        $walkAddons = static function (array $addons) use (&$out, &$walkAddons): void {
            foreach ($addons as $addon) {
                if (!\is_array($addon)) {
                    continue;
                }

                $out['addons']++;
                $name                        = (string) ($addon['name'] ?? '?');
                $out['addon_types'][$name] = ($out['addon_types'][$name] ?? 0) + 1;

                // Inner rows (div add-on / nested rows)
                foreach ((array) ($addon['columns'] ?? []) as $col) {
                    $walkAddons((array) ($col['addons'] ?? []));
                }
            }
        };

        foreach ($rows as $row) {
            if (!\is_array($row)) {
                continue;
            }

            $out['sections']++;

            foreach ((array) ($row['columns'] ?? []) as $col) {
                $out['columns']++;
                $walkAddons((array) ($col['addons'] ?? []));
            }
        }

        return $out;
    }

    public function validate(array $data, bool $create): void
    {
        if ($create && trim((string) ($data['title'] ?? ''), " \f\n\r\t\v\0") === '') {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_TITLE');
        }

        if (\array_key_exists('title', $data) && trim((string) $data['title'], " \f\n\r\t\v\0") === '') {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_TITLE');
        }

        $unknown = array_diff(array_keys($data), array_merge(self::WRITABLE, ['content']));

        if ($unknown) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_FIELDS', implode(', ', $unknown), implode(', ', array_merge(self::WRITABLE, ['content'])));
        }

        if (\array_key_exists('content', $data)) {
            $layout = $data['content'];

            if (\is_string($layout)) {
                $layout = json_decode($layout, true);
            }

            if (!\is_array($layout) || !array_is_list($layout)) {
                throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_CONTENT');
            }

            foreach ($layout as $i => $row) {
                if (!\is_array($row) || !isset($row['columns']) || !\is_array($row['columns'])) {
                    throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_ROW', (string) $i);
                }

                self::validateColumns($row['columns'], (string) $i, 0);
            }
        }

        if (isset($data['published']) && !\in_array((int) $data['published'], [0, 1, -2], true)) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_PUBLISHED');
        }
    }

    /**
     * Check the columns of a row, and of the nested rows inside them.
     *
     * A column holds add-ons, which need a name, and may also hold nested rows: the editor stores those in the
     * column's add-on list as {"type": "inner_row", "columns": [...]} without a name. Their columns are checked
     * the same way. Error positions are dotted paths, e.g. 0.1.2.0.3 for add-on 3 of column 0 of the nested row
     * that is item 2 of column 1 of row 0.
     *
     * @param  array<mixed>  $columns
     */
    private static function validateColumns(array $columns, string $path, int $depth): void
    {
        foreach ($columns as $j => $col) {
            if (!\is_array($col) || (isset($col['addons']) && !\is_array($col['addons']))) {
                throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_COLUMN', $path . '.' . $j);
            }

            foreach ((array) ($col['addons'] ?? []) as $k => $addon) {
                $at = $path . '.' . $j . '.' . $k;

                if (self::isNestedRow($addon)) {
                    if ($depth >= self::MAX_NESTING) {
                        throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_NESTING', $at, self::MAX_NESTING);
                    }

                    if (!\is_array($addon['columns'] ?? null)) {
                        throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_ROW', $at);
                    }

                    self::validateColumns($addon['columns'], $at, $depth + 1);

                    continue;
                }

                if (!\is_array($addon) || !isset($addon['name']) || !\is_string($addon['name'])) {
                    throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_ADDON', $at);
                }
            }
        }
    }

    /**
     * A nested row inside a column: marked "type": "inner_row" by the editor (older data may only have
     * columns and no name).
     */
    private static function isNestedRow(mixed $item): bool
    {
        if (!\is_array($item)) {
            return false;
        }

        if (($item['type'] ?? null) === 'inner_row') {
            return true;
        }

        return !isset($item['name']) && \array_key_exists('columns', $item);
    }

    /**
     * Turn caller data into column values.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>|null  $current
     *
     * @return array<string, mixed>
     */
    private function values(array $data, ?array $current): array
    {
        $values = [];

        foreach (self::WRITABLE as $field) {
            if (!\array_key_exists($field, $data) || !$this->has($field)) {
                continue;
            }

            $v = $data[$field];

            if (\is_array($v) || \is_object($v)) {
                $v = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            $values[$field] = \in_array($field, ['published', 'access', 'catid', 'active'], true) ? (int) $v : (string) $v;
        }

        if (\array_key_exists('content', $data)) {
            $layout = \is_string($data['content']) ? json_decode($data['content'], true) : $data['content'];
            self::ensureIds($layout);
            $json   = json_encode(self::objects($layout), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $column = $current !== null ? $this->contentColumn($current) : ($this->has('content') ? 'content' : 'text');
            $values[$column] = $json;

            // Keep the legacy column in step so SPPB never shows an older layout
            if ($column === 'content' && $this->has('text') && $current !== null && trim((string) ($current['text'] ?? ''), " \f\n\r\t\v\0") !== '' && trim((string) $current['text'], " \f\n\r\t\v\0") !== '[]') {
                $values['text'] = $json;
            }

            if ($current === null && $column === 'content' && $this->has('text')) {
                $values['text'] = '[]';
            }
        }

        $now    = Factory::getDate()->toSql();
        $userId = (int) (Factory::getApplication()->getIdentity()?->id ?? 0);

        if ($this->has('modified')) {
            $values['modified'] = $now;
        }

        if ($this->has('modified_by')) {
            $values['modified_by'] = $userId;
        }

        if ($current === null) {
            $defaults = [
                'extension' => self::OPTION, 'extension_view' => 'page', 'view_id' => 0, 'active' => 1, 'published' => 1,
                'catid' => 0, 'access' => 1, 'language' => '*', 'created_on' => $now, 'created_by' => $userId, 'hits' => 0,
                'ordering' => 0, 'css' => '', 'og_title' => '', 'og_image' => '', 'og_description' => '', 'attribs' => '{}',
                'checked_out' => 0, 'version' => $this->version(), 'content' => '[]', 'text' => '[]',
            ];

            foreach ($defaults as $col => $value) {
                if ($this->has($col) && !\array_key_exists($col, $values)) {
                    $values[$col] = $value;
                }
            }
        }

        return $values;
    }

    /**
     * SPPB needs an id on every row, column and add-on: add missing ones.
     */
    private static function ensureIds(mixed &$rows): void
    {
        if (!\is_array($rows)) {
            return;
        }

        $id = static fn () => (string) (int) (microtime(true) * 1000) . random_int(100, 999);

        foreach ($rows as &$row) {
            $row['id'] ??= $id();

            foreach ($row['columns'] as &$col) {
                if (!\is_array($col)) {
                    throw ApiException::invalid('COM_SITEMANAGER_ERR_VALUE_SPELLING', 'columns');
                }

                $col['id'] ??= $id();

                foreach ($col['addons'] ?? [] as $k => $addon) {
                    $col['addons'][$k]['id'] ??= $id();

                    if (isset($addon['columns']) && \is_array($addon['columns'])) {
                        $inner = [['columns' => $addon['columns']]];
                        self::ensureIds($inner);
                        $col['addons'][$k]['columns'] = $inner[0]['columns'];
                    }
                }
            }
            unset($col);
        }
        unset($row);
    }

    public function create(array $data): int
    {
        $values = $this->values($data, null);
        $object = (object) $values;
        $this->db->insertObject(self::TABLE, $object, 'id');

        return (int) $object->id;
    }

    public function update(int $id, array $data): void
    {
        $current = $this->row($id);

        if ($current === null) {
            throw ApiException::notFound('COM_SITEMANAGER_ERR_PAGE_NOT_FOUND', (string) $id);
        }

        $values       = $this->values($data, $current);
        $object       = (object) $values;
        $object->id   = $id;
        $this->db->updateObject(self::TABLE, $object, 'id');
    }

    public function delete(int $id): void
    {
        $query = $this->db->createQuery()
            ->delete($this->db->quoteName(self::TABLE))
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $this->onlyPages($query);
        $this->db->setQuery($query)->execute();
    }

    public function clearCache(): array
    {
        $cleared = [];

        // Generated CSS of pages and add-ons, and SPPB's own cache folders
        foreach (['media/com_sppagebuilder/css', 'media/com_sppagebuilder/assets/css/pages', 'cache/com_sppagebuilder', 'administrator/cache/com_sppagebuilder'] as $rel) {
            $dir = $this->root . '/' . $rel;

            if (!is_dir($dir)) {
                continue;
            }

            $n = 0;

            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST) as $f) {
                if ($f->isDir()) {
                    @rmdir($f->getPathname());
                } elseif (str_contains($rel, 'cache/') || preg_match('/^(page|addon|sppb)[-_].*\.css$/i', $f->getFilename())) {
                    $n += @unlink($f->getPathname()) ? 1 : 0;
                }
            }

            if ($n) {
                $cleared[] = $rel . ' (' . $n . ')';
            }
        }

        return $cleared;
    }

    public function storage(): array
    {
        return ['table' => self::TABLE, 'key' => 'id'];
    }

    /**
     * JSON bodies arrive as PHP arrays, where an empty {} became []. SP Page Builder expects objects for
     * settings-like keys: turn those back into objects.
     */
    private static function objects(mixed $value, string $key = ''): mixed
    {
        if (!\is_array($value)) {
            return $value;
        }

        if ($value === []) {
            return \in_array($key, ['settings', 'attribs', 'visibility_settings', 'options', 'style'], true) || str_ends_with($key, '_settings') ? new \stdClass() : [];
        }

        foreach ($value as $k => $v) {
            $value[$k] = self::objects($v, \is_string($k) ? $k : '');
        }

        return $value;
    }
}
