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
use Aboarken\Component\Sitemanager\Administrator\Service\PageBuilder\PageBuilderAdapterInterface;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SecretMask;

/**
 * Feature 9 - Pages made with a page builder (SP Page Builder and other adapters).
 * The tools exist only when at least one builder is installed.
 */
final class PagesActions extends AbstractActions
{
    public function actions(): array
    {
        $available = fn (Context $ctx): bool => $this->services->pageBuilders()->detected() !== [];
        $one       = ['pathVars' => ['builder' => '[a-z0-9_]+', 'id' => '\d+'], 'available' => $available];
        $builder   = ['builder' => S::str('Page builder id from pages_builders, e.g. sppagebuilder or yootheme.')];
        $contentDoc = 'content is the layout in the builder\'s own format (SP Page Builder: list of rows, each {settings, columns: [{settings, addons: [{name, settings}]}]}; YOOtheme Pro: one {type: "layout", children: [...]} tree of {type, props, children} nodes, layout > section > row > column > elements; its pages are articles, so create is refused and delete moves the article to the trash; read a page first and keep its structure).';

        return [
            $this->action('pages_builders', 'pages', false, 'GET', 'builders', 'List the page builders installed on this site.', [], [], [$this, 'builders'], ['available' => $available]),
            $this->action('pages_list', 'pages', false, 'GET', 'pages', 'List pages of a page builder.', [
                'builder'   => S::str('Page builder id (optional when only one is installed).'),
                'search'    => S::str('Text in the title.'),
                'published' => S::enum('1 published, 0 unpublished, -2 trashed (default: all but trashed).', ['1', '0', '-2']),
                'language'  => S::str('Language code, or * for all languages.'),
            ] + S::paging(), [], [$this, 'list'], ['available' => $available]),
            $this->action('pages_get', 'pages', false, 'GET', 'page/:builder/:id', 'Read a page with its full layout and a summary of its sections and add-ons.', $builder + ['id' => S::int('Page ID.')], [], [$this, 'get'], $one),
            $this->action('pages_update', 'pages', true, 'PUT', 'page/:builder/:id', 'Change a page (only the fields you send): title, content, published, language, access, css, og_title, og_image, og_description, attribs. ' . $contentDoc, $builder + ['id' => S::int('Page ID.')] + self::dataParam('page'), ['data'], [$this, 'update'], $one + ['deletes' => static fn (array $p): bool => \is_array($p['data'] ?? null) && \in_array((string) ($p['data']['published'] ?? ''), ['-2', '-2.0'], true) || (\is_string($p['data'] ?? null) && preg_match('/"published"\s*:\s*"?-2/', $p['data']) === 1)]),
            $this->action('pages_create', 'pages', true, 'POST', 'page/:builder', 'Create a page: title (required), content, published, language, access... ' . $contentDoc, $builder + self::dataParam('page'), ['data'], [$this, 'create'], ['pathVars' => ['builder' => '[a-z0-9_]+'], 'available' => $available]),
            $this->action('pages_delete', 'pages', true, 'DELETE', 'page/:builder/:id', 'Delete a page (backed up first; Undo puts it back).', $builder + ['id' => S::int('Page ID.')], [], [$this, 'delete'], $one),
        ];
    }

    private function builder(array $p): PageBuilderAdapterInterface
    {
        $detected = $this->services->pageBuilders()->detected();
        $id       = (string) ($p['builder'] ?? '');

        if ($id === '' && \count($detected) === 1) {
            return reset($detected);
        }

        if ($id === '') {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_PAGE_BUILDER_REQUIRED', implode(', ', array_keys($detected)));
        }

        return $detected[$id] ?? throw ApiException::notFound('COM_SITEMANAGER_ERR_PAGE_BUILDER', $id);
    }

    /**
     * @return array<string, mixed>
     */
    private function page(PageBuilderAdapterInterface $b, int $id): array
    {
        return $b->get($id) ?? throw ApiException::notFound('COM_SITEMANAGER_ERR_PAGE_NOT_FOUND', (string) $id);
    }

    /**
     * @return array<string, mixed>
     */
    public function builders(array $p, Context $ctx): array
    {
        $out = [];

        foreach ($this->services->pageBuilders()->detected() as $b) {
            if (!$this->services->gateway()->allowsItem($ctx, 'pages', Features::READ, $b->id())) {
                continue;
            }

            $out[] = ['id' => $b->id(), 'name' => $b->name(), 'version' => $b->version(), 'storage' => $b->storage()];
        }

        return ['items' => $out];
    }

    /**
     * @return array<string, mixed>
     */
    public function list(array $p, Context $ctx): array
    {
        $b      = $this->builder($p);
        $this->services->gateway()->requireItem($ctx, 'pages', Features::READ, $b->id(), $b->name());
        $limit  = max(1, min(100, (int) ($p['limit'] ?? 20)));
        $offset = max(0, (int) ($p['offset'] ?? 0));
        $r      = $b->list(['search' => $p['search'] ?? '', 'published' => $p['published'] ?? '', 'language' => $p['language'] ?? '', 'categories' => $this->readableCategories($ctx, $b)], $limit, $offset);

        return ['builder' => $b->id(), 'items' => $r['items'], 'total' => $r['total'], 'limit' => $limit, 'offset' => $offset];
    }

    /**
     * @return array<string, mixed>
     */
    public function get(array $p, Context $ctx): array
    {
        $b = $this->builder($p);
        $this->services->gateway()->requireItem($ctx, 'pages', Features::READ, $b->id(), $b->name());
        $this->requireArticleCategory($ctx, $b, (int) $p['id'], Features::READ);
        $page = $this->page($b, (int) $p['id']);
        $this->requireAccessLevel($page['access'] ?? null);

        return ['builder' => $b->id()] + self::maskPage($page);
    }

    /**
     * @return array<string, mixed>
     */
    public function update(array $p, Context $ctx): array
    {
        $b    = $this->builder($p);
        $this->services->gateway()->requireItem($ctx, 'pages', Features::WRITE, $b->id(), $b->name());
        $id   = (int) $p['id'];
        $data = self::data($p);

        if (!$data) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_NOTHING_TO_CHANGE');
        }

        $this->requireArticleCategory($ctx, $b, $id, Features::WRITE);
        $before = $this->page($b, $id);
        $this->requireAccessLevel($before['access'] ?? null);
        $data = $this->cleanPage($data, $before);
        $b->validate($data, false);

        $compare = array_intersect_key($before, $data);
        $after   = $data;

        if (isset($after['content']) && \is_string($after['content'])) {
            $after['content'] = json_decode($after['content'], true);
        }

        unset($compare['content']);
        $changes = self::changes($compare, array_diff_key($after, ['content' => 1]));

        if (\array_key_exists('content', $after)) {
            $was = json_decode((string) json_encode($before['content'] ?? []), true);

            if (json_encode($was) !== json_encode($after['content'])) {
                $changes['changes']['content'] = [
                    'from' => ['rows' => \count((array) $was), 'summary' => $before['summary'] ?? null],
                    'to'   => ['rows' => \count((array) $after['content'])],
                ];
            }
        }

        if ($ctx->dryRun) {
            return ['builder' => $b->id(), 'id' => $id, 'changes' => $changes];
        }

        $s = $b->storage();
        $this->backupRecords($ctx, $s['table'], $s['key'], [$id], 'page=' . $b->id() . '/' . $id);
        $b->update($id, $data);
        $cache = $b->clearCache();
        $page  = $this->page($b, $id);

        return ['builder' => $b->id(), 'id' => $id, 'changes' => $changes, 'title' => $page['title'] ?? '', 'summary' => $page['summary'] ?? null, 'cache_cleared' => $cache];
    }

    /**
     * @return array<string, mixed>
     */
    public function create(array $p, Context $ctx): array
    {
        $b    = $this->builder($p);
        $this->services->gateway()->requireItem($ctx, 'pages', Features::WRITE, $b->id(), $b->name());
        $data = $this->cleanPage(self::data($p), []);
        $b->validate($data, true);

        if ($ctx->dryRun) {
            return ['builder' => $b->id(), 'would_create' => array_diff_key($data, ['content' => 1]) + ['content_rows' => \is_array($data['content'] ?? null) ? \count($data['content']) : 0]];
        }

        $id = $b->create($data);
        $this->backupCreate($ctx, 'page=' . $b->id() . '/' . $id, 'pages_delete', ['builder' => $b->id(), 'id' => $id]);
        $page = $this->page($b, $id);

        return ['builder' => $b->id(), 'id' => $id, 'title' => $page['title'] ?? '', 'summary' => $page['summary'] ?? null];
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(array $p, Context $ctx): array
    {
        $b    = $this->builder($p);
        $this->services->gateway()->requireItem($ctx, 'pages', Features::WRITE, $b->id(), $b->name());
        $id   = (int) $p['id'];
        $this->requireArticleCategory($ctx, $b, $id, Features::WRITE);
        $page = $this->page($b, $id);
        $this->requireAccessLevel($page['access'] ?? null);
        $out  = ['builder' => $b->id(), 'id' => $id, 'title' => $page['title'] ?? ''];

        if ($ctx->dryRun) {
            return $out + ['would_delete' => true];
        }

        $s = $b->storage();
        $this->backupRecords($ctx, $s['table'], $s['key'], [$id], 'page=' . $b->id() . '/' . $id);
        $b->delete($id);
        $b->clearCache();

        return $out + ['deleted' => true];
    }

    /** For tests: the text filter to use in place of Joomla's (fn(string): string) */
    public static ?\Closure $textFilter = null;

    /** Settings that hold script, by name: custom JavaScript of a page or an element, and event handlers */
    private const SCRIPT_KEYS = '/^(custom_?)?(js|javascript|script|scripts)$|_js$|^js_|^on(click|dblclick|load|error|focus|blur|change|submit|input|mouse[a-z]+|key[a-z]+|touch[a-z]+|pointer[a-z]+|animation[a-z]+|transition[a-z]+)$/i';

    /**
     * A page as it is shown: the keys and passwords in the settings of its elements (a form's mail password, a
     * reCAPTCHA secret) are hidden, as in every other tool.
     *
     * @param  array<string, mixed>  $page
     *
     * @return array<string, mixed>
     */
    private static function maskPage(array $page): array
    {
        if (\array_key_exists('content', $page) && (\is_array($page['content']) || $page['content'] instanceof \stdClass)) {
            $page['content'] = SecretMask::mask($page['content'], true);
        }

        return $page;
    }

    /**
     * What a page may hold when it is written through the API:
     * - a hidden value that comes back unchanged keeps the stored one;
     * - for a user whose texts Joomla filters, every text goes through the same filter as an article (scripts, event
     *   handlers and frames are removed), settings that hold script are refused, and so are links that run script;
     * - the access level must be one the user has, the language a language code.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $before  The stored page, or [] for a new one
     *
     * @return array<string, mixed>
     */
    private function cleanPage(array $data, array $before): array
    {
        if (\is_string($data['content'] ?? null)) {
            $decoded = json_decode($data['content'], true);

            if (\is_array($decoded)) {
                $data['content'] = $decoded;
            }
        }

        if (\is_array($data['content'] ?? null)) {
            $stored          = json_decode((string) json_encode($before['content'] ?? []), true);
            $data['content'] = SecretMask::restore($data['content'], \is_array($stored) ? $stored : []);
        }

        if (\array_key_exists('access', $data)) {
            $this->requireAccessLevel($data['access']);
        }

        if (\array_key_exists('language', $data) && (!\is_string($data['language']) || preg_match('/^(\*|[a-z]{2,3}-[A-Z]{2})\z/', $data['language']) !== 1)) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_VALUE_SPELLING', 'language');
        }

        foreach (['access', 'catid', 'published'] as $field) {
            $value = $data[$field] ?? null;

            if ($value !== null && !\is_int($value) && !(\is_string($value) && preg_match('/^-?[0-9]+\z/', $value) === 1)) {
                throw ApiException::invalid('COM_SITEMANAGER_ERR_VALUE_SPELLING', $field);
            }
        }

        if (isset($data['catid']) && (int) $data['catid'] < 0) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_VALUE_SPELLING', 'catid');
        }

        $filter = $this->pageTextFilter();

        // Joomla's own answer for this user: someone whose texts are not filtered (a Super User) may store script
        if ($filter === null) {
            return $data;
        }

        $run = function (array $data) use ($filter): array {
            if (\is_string($data['title'] ?? null)) {
                $data['title'] = trim(strip_tags($data['title']), " \f\n\r\t\v\0");
            }

            return self::filterTexts($data, $filter);
        };

        return self::$textFilter !== null ? $run($data) : $this->withTextFilters(static fn () => $run($data));
    }

    /**
     * @return \Closure(string): string|null  Null when this user's texts are not filtered
     */
    private function pageTextFilter(): ?\Closure
    {
        $filter = self::$textFilter;

        if ($filter === null) {
            if (!class_exists(\Joomla\CMS\Component\ComponentHelper::class)) {
                return null;
            }

            $filter = static fn (string $text): string => (string) \Joomla\CMS\Component\ComponentHelper::filterText($text);
            $probe  = (string) $this->withTextFilters(static fn () => $filter('<script>1</script>'));
        } else {
            $probe = $filter('<script>1</script>');
        }

        return stripos($probe, '<script') !== false ? null : $filter;
    }

    /**
     * @param  \Closure(string): string  $filter
     */
    private static function filterTexts(mixed $value, \Closure $filter, string $key = '', int $depth = 0): mixed
    {
        if ($depth > 200) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_VALUE_SPELLING', 'content');
        }

        if (\is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = self::filterTexts($v, $filter, \is_string($k) ? $k : $key, $depth + 1);
            }

            return $value;
        }

        if (!\is_string($value) || $value === '') {
            return $value;
        }

        if (preg_match(self::SCRIPT_KEYS, $key) === 1) {
            throw new ApiException(403, 'script_not_allowed', Lang::t('COM_SITEMANAGER_ERR_PAGE_SCRIPT', $key));
        }

        // A link that runs script, however it is spelled
        if (preg_match('/^(javascript|vbscript|livescript)\s*:|^data:text\/html/i', (string) preg_replace('/[\s\x00-\x1f]+/', '', html_entity_decode($value, ENT_QUOTES | ENT_HTML5))) === 1) {
            throw new ApiException(403, 'script_not_allowed', Lang::t('COM_SITEMANAGER_ERR_PAGE_SCRIPT', $key));
        }

        return str_contains($value, '<') ? $filter($value) : $value;
    }

    /**
     * A page is read and changed only by a user who has its viewing access level (a page for Super Users only stays
     * out of reach), and it is given only a level the user has.
     */
    private function requireAccessLevel(mixed $level): void
    {
        if ($level === null || $level === '' || !class_exists(\Joomla\CMS\Factory::class)) {
            return;
        }

        try {
            $user = \Joomla\CMS\Factory::getApplication()->getIdentity();
        } catch (\Throwable) {
            return;
        }

        if ($user && !\in_array((int) $level, array_map('intval', $user->getAuthorisedViewLevels()), true)) {
            throw ApiException::forbidden('outside_permission', 'COM_SITEMANAGER_ERR_PAGE_ACCESS');
        }
    }

    /**
     * The article categories whose pages may be listed, for a builder that keeps its pages in Joomla articles, when
     * Content is limited for this user (subcategories included). Null: no limit.
     *
     * @return list<int>|null
     */
    private function readableCategories(Context $ctx, PageBuilderAdapterInterface $b): ?array
    {
        $perms = $this->services->permissions();

        if ($ctx->internal || ($b->storage()['table'] ?? '') !== '#__content' || $perms->mode($ctx->groups, 'content') === Features::OFF) {
            return null;
        }

        $items = $perms->items($ctx->groups, 'content', Features::READ);

        if ($items === null) {
            return null;
        }

        $ids = [];

        foreach ($items as $item) {
            if (preg_match('/^cat:(\d+)$/', $item, $m)) {
                $ids[] = (int) $m[1];
            }
        }

        if (!$ids) {
            return [];
        }

        $db = $this->services->db();

        return array_values(array_unique(array_map('intval', $db->setQuery(
            'SELECT ' . $db->quoteName('n.id') . ' FROM ' . $db->quoteName('#__categories') . ' AS ' . $db->quoteName('n')
            . ' INNER JOIN ' . $db->quoteName('#__categories') . ' AS ' . $db->quoteName('p')
            . ' ON ' . $db->quoteName('n.lft') . ' >= ' . $db->quoteName('p.lft') . ' AND ' . $db->quoteName('n.rgt') . ' <= ' . $db->quoteName('p.rgt')
            . ' WHERE ' . $db->quoteName('p.id') . ' IN (' . implode(',', $ids) . ')'
        )->loadColumn())));
    }

    /**
     * A builder that keeps its pages in Joomla articles (YOOtheme) works on the Content permission's ground: when
     * Content is limited to chosen categories for this user, the page's article must be in one of them, and an
     * article someone has open in the editor is left alone.
     */
    private function requireArticleCategory(Context $ctx, PageBuilderAdapterInterface $b, int $id, int $mode): void
    {
        if ($ctx->internal) {
            return;
        }

        $db = $this->services->db();

        // SP Page Builder keeps its own pages: only the check-out applies to them
        if (($b->storage()['table'] ?? '') !== '#__content') {
            $s = $b->storage();

            if ($mode >= Features::WRITE && \array_key_exists('checked_out', (array) $db->getTableColumns($s['table']))) {
                $by = (int) $db->setQuery(
                    $db->createQuery()->select($db->quoteName('checked_out'))->from($db->quoteName($s['table']))->where($db->quoteName($s['key']) . ' = ' . $id)
                )->loadResult();

                if ($by > 0 && $by !== $ctx->userId) {
                    throw new ApiException(423, 'checked_out', Lang::t('COM_SITEMANAGER_ERR_CHECKED_OUT', (string) $by));
                }
            }

            return;
        }

        $row = $db->setQuery(
            $db->createQuery()->select($db->quoteName(['catid', 'checked_out']))->from($db->quoteName('#__content'))->where($db->quoteName('id') . ' = ' . $id)
        )->loadAssoc();

        if (!$row) {
            return; // the adapter answers "not found"
        }

        if ($mode >= Features::WRITE && (int) $row['checked_out'] > 0 && (int) $row['checked_out'] !== $ctx->userId) {
            throw new ApiException(423, 'checked_out', Lang::t('COM_SITEMANAGER_ERR_CHECKED_OUT', (string) (int) $row['checked_out']));
        }

        $perms   = $this->services->permissions();
        $content = $perms->mode($ctx->groups, 'content');
        $level   = min($mode, $content);

        if ($content === Features::OFF || $perms->items($ctx->groups, 'content', $level) === null) {
            return;
        }

        // The category or one of its parents must be ticked
        $cat  = (int) $row['catid'];
        $path = $db->setQuery(
            'SELECT ' . $db->quoteName('p.id') . ' FROM ' . $db->quoteName('#__categories') . ' AS ' . $db->quoteName('n')
            . ' INNER JOIN ' . $db->quoteName('#__categories') . ' AS ' . $db->quoteName('p')
            . ' ON ' . $db->quoteName('n.lft') . ' >= ' . $db->quoteName('p.lft') . ' AND ' . $db->quoteName('n.rgt') . ' <= ' . $db->quoteName('p.rgt')
            . ' WHERE ' . $db->quoteName('n.id') . ' = ' . $cat . ' AND ' . $db->quoteName('p.id') . ' > 1'
        )->loadColumn() ?: [$cat];

        foreach (array_unique(array_map('intval', array_merge([$cat], $path))) as $c) {
            if ($this->services->gateway()->allowsItem($ctx, 'content', $level, 'cat:' . $c)) {
                return;
            }
        }

        $this->services->gateway()->requireItem($ctx, 'content', $level, 'cat:' . $cat, 'cat:' . $cat);
    }
}
