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
 * YOOtheme Pro (4 and 5) builder pages in Joomla articles.
 *
 * YOOtheme keeps an article's builder layout as JSON inside an HTML comment at the start of the article's
 * `fulltext`: <!-- {"type":"layout","children":[...]} -->. The layout is a tree of nodes, each
 * {type, props, children}: layout > section > row > column > elements. Only that comment is read and replaced;
 * the rest of the article (introtext, the text after the comment, every other column) is left as it is.
 *
 * Pages are articles, so new pages are made with the Content tools and then opened in the builder once:
 * create is refused here. Deleting a page moves its article to the trash, which Undo reverses.
 */
final class YoothemeAdapter implements PageBuilderAdapterInterface
{
    private const TABLE = '#__content';

    private const TEMPLATE = 'yootheme';

    /** Fields callers may set (besides content); published maps to the article's state */
    private const WRITABLE = ['title', 'published', 'language', 'access'];

    /** How deep the layout tree may go */
    private const MAX_DEPTH = 32;

    /** The layout comment at the start of fulltext (lazy first, so a later comment is never swallowed) */
    private const PATTERN_LAZY   = '/^(\s*<!--\s*)(\{.*?\})(\s*-->)/s';
    private const PATTERN_GREEDY = '/^(\s*<!--\s*)(\{.*\})(\s*-->)/s';

    /** Folders that hold only YOOtheme's generated cache files (YOOtheme Pro 5 and the older location) */
    private const CACHE_DIRS = ['media/yootheme/cache', 'templates/yootheme/cache'];

    public function __construct(private readonly DatabaseInterface $db, private readonly string $root)
    {
    }

    public function id(): string
    {
        return 'yootheme';
    }

    public function name(): string
    {
        return 'YOOtheme Pro';
    }

    public function detect(): bool
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName('enabled'))
            ->from($this->db->quoteName('#__extensions'))
            ->where($this->db->quoteName('type') . ' = ' . $this->db->quote('template'))
            ->where($this->db->quoteName('element') . ' = ' . $this->db->quote(self::TEMPLATE))
            ->where($this->db->quoteName('client_id') . ' = 0');

        return (int) $this->db->setQuery($query)->loadResult() === 1;
    }

    public function version(): string
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName('manifest_cache'))
            ->from($this->db->quoteName('#__extensions'))
            ->where($this->db->quoteName('type') . ' = ' . $this->db->quote('template'))
            ->where($this->db->quoteName('element') . ' = ' . $this->db->quote(self::TEMPLATE))
            ->where($this->db->quoteName('client_id') . ' = 0');
        $manifest = json_decode((string) $this->db->setQuery($query)->loadResult(), true);

        return \is_array($manifest) ? (string) ($manifest['version'] ?? '') : '';
    }

    /**
     * Restrict a query to articles whose fulltext starts with a builder layout comment.
     */
    private function onlyPages(\Joomla\Database\QueryInterface $query): void
    {
        $query->where('(' . $this->db->quoteName('fulltext') . ' LIKE ' . $this->db->quote('<!-- {%')
            . ' OR ' . $this->db->quoteName('fulltext') . ' LIKE ' . $this->db->quote('<!--{%') . ')');
    }

    public function list(array $filters, int $limit, int $offset): array
    {
        $query = $this->db->createQuery()->from($this->db->quoteName(self::TABLE));
        $this->onlyPages($query);

        if (($filters['search'] ?? '') !== '') {
            $search = '%' . mb_strtolower((string) $filters['search']) . '%';
            $query->where('LOWER(' . $this->db->quoteName('title') . ') LIKE :search')->bind(':search', $search);
        }

        if (isset($filters['published']) && $filters['published'] !== '') {
            $state = (int) $filters['published'];
            $query->where($this->db->quoteName('state') . ' = :state')->bind(':state', $state, ParameterType::INTEGER);
        } else {
            $query->where($this->db->quoteName('state') . ' <> -2');
        }

        if (($filters['language'] ?? '') !== '') {
            $language = (string) $filters['language'];
            $query->where($this->db->quoteName('language') . ' = :language')->bind(':language', $language);
        }

        // Only pages in these categories (null: all)
        if (isset($filters['categories'])) {
            $query->where($this->db->quoteName('catid') . ' IN (' . (implode(',', array_map('intval', (array) $filters['categories'])) ?: '0') . ')');
        }

        $count = clone $query;
        $count->select('COUNT(*)');
        $total = (int) $this->db->setQuery($count)->loadResult();

        $fields = ['id', 'title', 'alias', 'state', 'catid', 'language', 'access', 'created', 'created_by', 'modified', 'modified_by', 'hits'];
        $query->select($this->db->quoteName($fields))->order($this->db->quoteName('id') . ' ASC')->setLimit($limit, $offset);
        $items = array_map(fn ($r) => self::cast($r), $this->db->setQuery($query)->loadAssocList());

        return ['items' => $items, 'total' => $total];
    }

    /**
     * @param  array<string, mixed>  $row
     *
     * @return array<string, mixed>
     */
    private static function cast(array $row): array
    {
        if (\array_key_exists('state', $row)) {
            $row = ['published' => (int) $row['state']] + $row;
            unset($row['state']);
        }

        foreach (['id', 'catid', 'access', 'created_by', 'modified_by', 'hits'] as $k) {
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

    /**
     * Find the layout comment at the start of an article's fulltext.
     *
     * @return array{json: string, start: string, end: string, length: int}|null
     */
    public static function extract(string $fulltext): ?array
    {
        foreach ([self::PATTERN_LAZY, self::PATTERN_GREEDY] as $pattern) {
            if (preg_match($pattern, $fulltext, $m) && \is_array(json_decode($m[2], true))) {
                return ['json' => $m[2], 'start' => $m[1], 'end' => $m[3], 'length' => \strlen($m[0])];
            }
        }

        return null;
    }

    /**
     * Callers often send the layout as decoded arrays, where an empty {} has become []. YOOtheme expects node props
     * to be objects, so an empty props list is written back as {}.
     */
    public static function objects(mixed $value, string $key = ''): mixed
    {
        if (!\is_array($value)) {
            return $value;
        }

        if ($value === []) {
            return $key === 'props' ? new \stdClass() : [];
        }

        foreach ($value as $k => $v) {
            $value[$k] = self::objects($v, \is_string($k) ? $k : '');
        }

        return $value;
    }

    /**
     * The layout as YOOtheme stores it. Angle brackets and ampersands are written as \u escapes, so no text in
     * the layout can close the comment early; any JSON reader turns them back into the same characters.
     */
    public static function encode(mixed $layout): string
    {
        return json_encode($layout, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    }

    /**
     * Put a new layout in place of the comment at the start of fulltext, keeping everything after it.
     * Null when the text has no readable layout comment.
     */
    public static function replaceLayout(string $fulltext, mixed $layout): ?string
    {
        $found = self::extract($fulltext);

        if ($found === null) {
            return null;
        }

        return $found['start'] . self::encode($layout) . $found['end'] . substr($fulltext, $found['length']);
    }

    public function get(int $id): ?array
    {
        $row = $this->row($id);

        if ($row === null) {
            return null;
        }

        $found  = self::extract((string) $row['fulltext']);
        $layout = $found ? json_decode($found['json'], true) : null;
        $keep   = ['id', 'title', 'alias', 'state', 'catid', 'language', 'access', 'created', 'created_by', 'modified', 'modified_by', 'hits'];
        $out    = self::cast(array_intersect_key($row, array_flip($keep)));

        // Decode as objects so empty {} props stay objects when the page is sent back
        $out['content']        = $found ? json_decode($found['json']) : new \stdClass();
        $out['content_column'] = 'fulltext';
        $out['format']         = 'yootheme-json';
        $out['summary']        = self::summarise(\is_array($layout) ? $layout : []);

        return $out;
    }

    /**
     * Count sections, rows, columns and elements (by type).
     *
     * @param  array<string, mixed>  $layout
     *
     * @return array<string, mixed>
     */
    public static function summarise(array $layout): array
    {
        $out  = ['sections' => 0, 'rows' => 0, 'columns' => 0, 'elements' => 0, 'element_types' => []];
        $walk = static function (array $nodes, int $depth) use (&$out, &$walk): void {
            if ($depth > self::MAX_DEPTH) {
                return;
            }

            foreach ($nodes as $node) {
                if (!\is_array($node)) {
                    continue;
                }

                $type = (string) ($node['type'] ?? '');

                match ($type) {
                    'section' => $out['sections']++,
                    'row'     => $out['rows']++,
                    'column'  => $out['columns']++,
                    default   => null,
                };

                if (!\in_array($type, ['section', 'row', 'column', 'layout', ''], true)) {
                    $out['elements']++;
                    $out['element_types'][$type] = ($out['element_types'][$type] ?? 0) + 1;
                }

                if (isset($node['children']) && \is_array($node['children'])) {
                    $walk($node['children'], $depth + 1);
                }
            }
        };

        $walk(\is_array($layout['children'] ?? null) ? $layout['children'] : [], 1);
        ksort($out['element_types']);

        return $out;
    }

    /**
     * Articles are made with the Content tools; making one here would skip Joomla's asset and workflow records.
     */
    public function create(array $data): int
    {
        throw ApiException::badRequest('COM_SITEMANAGER_ERR_PAGE_YOOTHEME_CREATE');
    }

    public function update(int $id, array $data): void
    {
        $current = $this->row($id);

        if ($current === null) {
            throw ApiException::notFound('COM_SITEMANAGER_ERR_PAGE_NOT_FOUND', (string) $id);
        }

        $values = new \stdClass();
        $values->id = $id;

        foreach (self::WRITABLE as $field) {
            if (!\array_key_exists($field, $data)) {
                continue;
            }

            match ($field) {
                'published' => $values->state = (int) $data[$field],
                'access'    => $values->access = (int) $data[$field],
                default     => $values->{$field} = trim((string) $data[$field], " \f\n\r\t\v\0"),
            };
        }

        if (\array_key_exists('content', $data)) {
            $layout   = \is_string($data['content']) ? json_decode($data['content'], true) : json_decode((string) json_encode($data['content']), true);
            $fulltext = self::replaceLayout((string) $current['fulltext'], self::objects($layout));

            if ($fulltext === null) {
                throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_YOOTHEME_NO_LAYOUT', (string) $id);
            }

            $values->fulltext = $fulltext;
        }

        $values->modified    = Factory::getDate()->toSql();
        $values->modified_by = (int) (Factory::getApplication()->getIdentity()?->id ?? 0);

        $this->db->updateObject(self::TABLE, $values, 'id');
    }

    /**
     * Move the page's article to the trash (Undo restores it from the backup taken just before).
     */
    public function delete(int $id): void
    {
        $state = -2;
        $query = $this->db->createQuery()
            ->update($this->db->quoteName(self::TABLE))
            ->set($this->db->quoteName('state') . ' = :state')
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':state', $state, ParameterType::INTEGER)
            ->bind(':id', $id, ParameterType::INTEGER);
        $this->onlyPages($query);
        $this->db->setQuery($query)->execute();
    }

    public function clearCache(): array
    {
        $cleared = [];

        foreach (self::CACHE_DIRS as $rel) {
            $dir = $this->root . '/' . $rel;

            if (!is_dir($dir) || is_link($dir)) {
                continue;
            }

            $n = 0;

            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST) as $f) {
                if ($f->isLink()) {
                    continue;
                }

                if ($f->isDir()) {
                    @rmdir($f->getPathname());
                } elseif ($f->getFilename() !== 'index.html' && $f->getFilename() !== '.htaccess') {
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

    public function validate(array $data, bool $create): void
    {
        if ($create) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_PAGE_YOOTHEME_CREATE');
        }

        if (\array_key_exists('title', $data) && trim((string) $data['title'], " \f\n\r\t\v\0") === '') {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_TITLE');
        }

        $allowed = array_merge(self::WRITABLE, ['content']);
        $unknown = array_diff(array_keys($data), $allowed);

        if ($unknown) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_FIELDS', implode(', ', $unknown), implode(', ', $allowed));
        }

        if (isset($data['published']) && !\in_array((int) $data['published'], [0, 1, 2, -2], true)) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_YOOTHEME_STATE');
        }

        if (\array_key_exists('content', $data)) {
            $layout = $data['content'];

            if (\is_string($layout)) {
                $layout = json_decode($layout, true);
            } elseif (\is_object($layout)) {
                $layout = json_decode((string) json_encode($layout), true);
            }

            if (!\is_array($layout) || array_is_list($layout) || ($layout['type'] ?? null) !== 'layout') {
                throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_YOOTHEME_CONTENT');
            }

            self::validateChildren($layout, 'layout', 0);
        }
    }

    /**
     * Every node needs a type; props must be an object; children must be a list of nodes.
     *
     * @param  array<string, mixed>  $node
     */
    private static function validateChildren(array $node, string $path, int $depth): void
    {
        if ($depth > self::MAX_DEPTH) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_YOOTHEME_DEPTH', $path, self::MAX_DEPTH);
        }

        if (\array_key_exists('props', $node) && !(\is_array($node['props']) && ($node['props'] === [] || !array_is_list($node['props'])))) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_YOOTHEME_NODE', $path);
        }

        if (!\array_key_exists('children', $node)) {
            return;
        }

        if (!\is_array($node['children']) || !array_is_list($node['children'])) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_YOOTHEME_NODE', $path);
        }

        foreach ($node['children'] as $i => $child) {
            $at = $path . '.' . $i;

            if (!\is_array($child) || !\is_string($child['type'] ?? null) || trim($child['type'], " \f\n\r\t\v\0") === '' || $child['type'] === 'layout') {
                throw ApiException::invalid('COM_SITEMANAGER_ERR_PAGE_YOOTHEME_NODE', $at);
            }

            self::validateChildren($child, $at, $depth + 1);
        }
    }
}
