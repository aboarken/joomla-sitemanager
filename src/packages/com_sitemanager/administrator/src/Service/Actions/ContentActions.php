<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Actions;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\Actions\Support\ContentCrudActions;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Gateway;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\MVC\Model\FormModel;

/**
 * Feature 6 - Content: articles, categories, tags, custom fields and field groups, contacts and workflows,
 * all through Joomla's own models.
 */
final class ContentActions extends ContentCrudActions
{
    private const STATE_FILTER = ['published', 'unpublished', 'archived', 'trashed', 'all'];

    public function actions(): array
    {
        return array_merge(
            $this->crud($this->articles()),
            [
                $this->action('content_articles_feature', 'content', true, 'PATCH', 'content/articles/featured', 'Mark articles as featured or not featured.', [
                    'ids'      => S::arr('IDs of the articles.', ['type' => 'integer']),
                    'featured' => S::bool('true = featured, false = not featured.'),
                ], ['ids', 'featured'], [$this, 'feature'], ['idempotent' => true]),
                $this->action('content_articles_transition', 'content', true, 'POST', 'content/articles/:id/transition', 'Run a workflow transition on an article (only when workflows are enabled in the Articles options).', [
                    'id'            => S::int('ID of the article.'),
                    'transition_id' => S::int('ID of the transition (see content_workflow_transitions_list).'),
                ], ['id', 'transition_id'], [$this, 'transition'], [
                    'pathVars'  => ['id' => '(\d+)'],
                    'available' => fn () => $this->workflowsEnabled(),
                    // A transition that moves the article to the trash needs Modify, like every other way to trash
                    'deletes'   => fn (array $p): bool => $this->transitionTrashes((int) ($p['transition_id'] ?? 0)),
                ]),
            ],
            $this->crud($this->categories()),
            $this->crud($this->tags()),
            $this->crud($this->fields()),
            $this->crud($this->fieldGroups()),
            $this->crud($this->contacts()),
            [
                $this->action('content_workflows_list', 'content', false, 'GET', 'content/workflows', 'List the content workflows and their stages.', [
                    'extension' => S::str('Workflow extension (default com_content.article).'),
                ], [], [$this, 'workflows'], ['available' => fn () => $this->workflowsEnabled()]),
                $this->action('content_workflow_transitions_list', 'content', false, 'GET', 'content/workflows/:id/transitions', 'List the transitions of a workflow.', [
                    'id'        => S::int('ID of the workflow.'),
                    'extension' => S::str('Workflow extension (default com_content.article).'),
                ], ['id'], [$this, 'transitions'], [
                    'pathVars'  => ['id' => '(\d+)'],
                    'available' => fn () => $this->workflowsEnabled(),
                ]),
            ]
        );
    }

    // ------------------------------------------------------------------ specs

    /**
     * @return array<string, mixed>
     */
    private function articles(): array
    {
        return [
            'tool' => 'content_articles', 'path' => 'content/articles', 'label' => 'article', 'feature' => 'content',
            'limit' => fn (array $r) => [$this->categoryOf($r['catid'] ?? 0)],
            'component' => 'com_content', 'list' => 'Articles', 'item' => 'Article',
            'table' => '#__content', 'key' => 'id', 'stateField' => 'state', 'deleteNeedsTrash' => true,
            'filters' => [
                'search'      => [S::str('Text in the title or alias; "id:12", "author:name" or "content:text" work as in the admin.'), 'search'],
                'published'   => [S::enum('State (default: published and unpublished).', self::STATE_FILTER), 'published'],
                'category_id' => [S::int('Only this category.'), 'category_id'],
                'featured'    => [S::bool('Only featured (true) or not featured (false).'), 'featured'],
                'access'      => [S::int('Only this access level.'), 'access'],
                'language'    => [S::str('Language tag, e.g. en-GB, or * for all.'), 'language'],
                'author_id'   => [S::int('Only this author (user ID).'), 'author_id'],
                'tag'         => [S::int('Only articles with this tag ID.'), 'tag'],
            ],
            'map' => static fn (array $r) => self::only($r, ['id', 'title', 'alias', 'state', 'catid', 'category_title', 'access', 'access_level',
                'language', 'featured', 'created', 'created_by', 'author_name', 'modified', 'publish_up', 'publish_down', 'hits', 'checked_out', 'stage_title']),
            'clean'   => fn (array $item) => $this->cleanTagged($item),
            'prepare' => fn (array $data, ?array $before, array $p, array $changes) => $this->prepareArticle($data, $before, $changes),
            'beforeChange' => function (Context $ctx, int $id, string $op, array $p, ?array $before): void {
                $this->backupTags($ctx, 'content_articles', $id, $op, $p, $before);

                if ($op === 'delete' && !$ctx->dryRun) {
                    $this->backupWorkflowAssociation($ctx, $id, 'com_content.article');

                    // Featured articles: the frontpage row goes with the article
                    if ($rows = $this->services->backups()->loadRows('#__content_frontpage', 'content_id', [$id])) {
                        $this->services->backups()->backupRows($ctx, '#__content_frontpage', 'content_id', $rows, 'article ' . $id . ' featured');
                    }
                }
            },
            'hide' => ['articletext'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function categories(): array
    {
        $ext = ['extension' => S::str('Component the categories belong to (default com_content), e.g. com_contact, com_banners.')];

        return [
            'tool' => 'content_categories', 'path' => 'content/categories', 'label' => 'category', 'feature' => 'content',
            'limit' => fn (array $r) => [$this->categoryOf($r['id'] ?? 0)],
            'limitNew' => fn (array $d, array $p) => [$this->categoryOf($d['parent_id'] ?? 1)],
            'component' => 'com_categories', 'list' => 'Categories', 'item' => 'Category',
            'table' => '#__categories', 'key' => 'id', 'stateField' => 'published', 'deleteNeedsTrash' => true, 'rebuild' => true,
            'params' => $ext,
            'filters' => [
                'search'    => [S::str('Text in the title or alias.'), 'search'],
                'published' => [S::enum('State.', self::STATE_FILTER), 'published'],
                'level'     => [S::int('Maximum depth.'), 'level'],
                'access'    => [S::int('Only this access level.'), 'access'],
                'language'  => [S::str('Language tag.'), 'language'],
            ],
            'listStates' => fn (array $p) => ['filter.extension' => self::extension($p, 'com_content')],
            'itemStates' => static function (FormModel $m, array $p): void {
                $ext   = self::extension($p, 'com_content');
                $parts = explode('.', $ext);
                $m->setState('category.extension', $ext);
                $m->setState('category.component', $parts[0]);
                $m->setState('category.section', $parts[1] ?? null);
                // CategoryModel::publish() reads the extension from the request for its change-state event
                \Joomla\CMS\Factory::getApplication()->getInput()->set('extension', $ext);
            },
            'defaults' => fn (array $p) => ['extension' => self::extension($p, 'com_content'), 'parent_id' => 1, 'published' => 1, 'language' => '*'],
            'forced'   => ['extension'],
            'scope'    => fn (array $p) => ['extension', self::extension($p, 'com_content')],
            'map' => static fn (array $r) => self::only($r, ['id', 'title', 'alias', 'path', 'level', 'parent_id', 'published', 'access', 'access_level', 'language', 'extension', 'created_time', 'checked_out']),
            'clean'   => fn (array $item) => $this->cleanTagged($item),
            'beforeChange' => fn (Context $ctx, int $id, string $op, array $p, ?array $before) => $this->backupTags($ctx, 'content_categories', $id, $op, $p, $before, ['extension' => self::extension($p, 'com_content')]),
            'prepare' => fn (array $data, ?array $before, array $p, array $changes) => $this->keepTags($data, $before, $changes),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function tags(): array
    {
        return [
            'tool' => 'content_tags', 'path' => 'content/tags', 'label' => 'tag', 'feature' => 'content',
            'limit' => static fn () => ['tags'],
            'component' => 'com_tags', 'list' => 'Tags', 'item' => 'Tag',
            'table' => '#__tags', 'key' => 'id', 'stateField' => 'published', 'deleteNeedsTrash' => true, 'rebuild' => true,
            'filters' => [
                'search'    => [S::str('Text in the title or alias.'), 'search'],
                'published' => [S::enum('State.', self::STATE_FILTER), 'published'],
                'level'     => [S::int('Maximum depth.'), 'level'],
                'language'  => [S::str('Language tag.'), 'language'],
            ],
            'itemStates' => static fn (FormModel $m) => $m->setState('tag.parent_id', 1),
            'defaults'   => fn () => ['parent_id' => 1, 'published' => 1, 'language' => '*'],
            'map' => static fn (array $r) => self::only($r, ['id', 'title', 'alias', 'path', 'level', 'parent_id', 'published', 'access', 'language', 'created_time', 'countTaggedItems']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function fields(): array
    {
        $ctxParam = ['context' => S::str('Where the fields are used (default com_content.article), e.g. com_content.categories, com_users.user, com_contact.contact.')];

        return [
            'tool' => 'content_fields', 'path' => 'content/fields', 'label' => 'custom field', 'feature' => 'content',
            'limit' => static fn () => ['fields'],
            'component' => 'com_fields', 'list' => 'Fields', 'item' => 'Field',
            'table' => '#__fields', 'key' => 'id', 'stateField' => 'state', 'deleteNeedsTrash' => true,
            'params' => $ctxParam,
            'filters' => [
                'search'   => [S::str('Text in the title, name or label.'), 'search'],
                'state'    => [S::enum('State.', self::STATE_FILTER), 'state'],
                'group_id' => [S::int('Only this field group.'), 'group_id'],
                'language' => [S::str('Language tag.'), 'language'],
            ],
            'listStates' => fn (array $p) => ['filter.context' => self::context($p)],
            'itemStates' => static function (FormModel $m, array $p): void {
                $c     = self::context($p);
                $parts = explode('.', $c);
                $m->setState('field.context', $c);
                $m->setState('field.component', $parts[0]);
                $m->setState('field.section', $parts[1] ?? null);
            },
            'defaults' => fn (array $p) => ['context' => self::context($p), 'state' => 1, 'language' => '*'],
            'forced'   => ['context'],
            'scope'    => fn (array $p) => ['context', self::context($p)],
            // An "sql" field runs its own database query on the site: that belongs to the Database feature, not here
            'prepare'  => static function (array $data, ?array $before, array $p, array $changes): array {
                if (
                    strtolower((string) ($data['type'] ?? '')) === 'sql'
                    && ($before === null || strtolower((string) ($before['type'] ?? '')) !== 'sql' || array_intersect_key($changes, ['type' => 1, 'fieldparams' => 1]))
                ) {
                    throw ApiException::forbidden('sql_field', 'COM_SITEMANAGER_ERR_SQL_FIELD');
                }

                return $data;
            },
            'map' => static fn (array $r) => self::only($r, ['id', 'title', 'name', 'label', 'type', 'context', 'group_id', 'group_title', 'state', 'access', 'language', 'required', 'ordering']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function fieldGroups(): array
    {
        return [
            'tool' => 'content_field_groups', 'path' => 'content/fieldgroups', 'label' => 'field group', 'feature' => 'content',
            'limit' => static fn () => ['fields'],
            'component' => 'com_fields', 'list' => 'Groups', 'item' => 'Group',
            'table' => '#__fields_groups', 'key' => 'id', 'stateField' => 'state', 'deleteNeedsTrash' => true,
            'params' => ['context' => S::str('Where the field groups are used (default com_content.article).')],
            'filters' => [
                'search'   => [S::str('Text in the title.'), 'search'],
                'state'    => [S::enum('State.', self::STATE_FILTER), 'state'],
                'language' => [S::str('Language tag.'), 'language'],
            ],
            'listStates' => fn (array $p) => ['filter.context' => self::context($p)],
            'itemStates' => static fn (FormModel $m, array $p) => $m->setState('filter.context', self::context($p)),
            'defaults' => fn (array $p) => ['context' => self::context($p), 'state' => 1, 'language' => '*'],
            'forced'   => ['context'],
            'scope'    => fn (array $p) => ['context', self::context($p)],
            'map' => static fn (array $r) => self::only($r, ['id', 'title', 'context', 'state', 'access', 'language', 'ordering']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function contacts(): array
    {
        return [
            'tool' => 'content_contacts', 'path' => 'content/contacts', 'label' => 'contact', 'feature' => 'content',
            'limit' => fn (array $r) => [$this->categoryOf($r['catid'] ?? 0)],
            'component' => 'com_contact', 'list' => 'Contacts', 'item' => 'Contact',
            'table' => '#__contact_details', 'key' => 'id', 'stateField' => 'published', 'deleteNeedsTrash' => true,
            'filters' => [
                'search'      => [S::str('Text in the name or alias.'), 'search'],
                'published'   => [S::enum('State.', self::STATE_FILTER), 'published'],
                'category_id' => [S::int('Only this category.'), 'category_id'],
                'featured'    => [S::bool('Only featured or not featured.'), 'featured'],
                'language'    => [S::str('Language tag.'), 'language'],
            ],
            'defaults' => fn () => ['published' => 1, 'language' => '*'],
            'map' => static fn (array $r) => self::only($r, ['id', 'name', 'alias', 'catid', 'category_title', 'published', 'featured', 'access', 'language', 'user_id', 'linked_user', 'email_to', 'created']),
            'clean'   => fn (array $item) => $this->cleanTagged($item),
            'beforeChange' => fn (Context $ctx, int $id, string $op, array $p, ?array $before) => $this->backupTags($ctx, 'content_contacts', $id, $op, $p, $before),
            'prepare' => fn (array $data, ?array $before, array $p, array $changes) => $this->keepTags($data, $before, $changes),
        ];
    }

    // ------------------------------------------------------------------ special actions

    /**
     * @return array<string, mixed>
     */
    public function feature(array $p, Context $ctx): array
    {
        $ids      = $this->ids($p);
        $featured = (bool) $p['featured'];

        foreach ($ids as $id) {
            $this->requireAcl('core.edit.state', 'com_content.article.' . $id);
        }

        $this->requireArticles($ctx, $ids);

        if ($ctx->dryRun) {
            return ['ids' => $ids, 'featured' => $featured, 'would_change' => \count($ids)];
        }

        $this->backupRecords($ctx, '#__content', 'id', $ids, 'article featured');

        // The featured row holds the order and the featured dates: it goes when an article is un-featured
        if ($rows = $this->services->backups()->loadRows('#__content_frontpage', 'content_id', $ids)) {
            $this->services->backups()->backupRows($ctx, '#__content_frontpage', 'content_id', $rows, 'articles featured rows');
        }

        /** @var \Joomla\Component\Content\Administrator\Model\ArticleModel $model */
        $model = $this->model('com_content', 'Article');

        if (!$model->featured($ids, $featured ? 1 : 0)) {
            throw new ApiException(422, 'feature_failed', $this->modelError($model));
        }

        return ['ids' => $ids, 'featured' => $featured, 'changed' => true];
    }

    /**
     * @return array<string, mixed>
     */
    public function transition(array $p, Context $ctx): array
    {
        $id         = (int) $p['id'];
        $transition = (int) $p['transition_id'];

        /** @var \Joomla\Component\Content\Administrator\Model\ArticleModel $model */
        $model  = $this->model('com_content', 'Article');
        $before = $this->getItem($model, $id);
        $this->requireArticles($ctx, [$id]);
        $this->requireLimit(['feature' => 'content', 'limit' => static fn () => ['workflows']], $ctx, Features::WRITE, []);
        $this->assertNotCheckedOut($before, $ctx);

        if ($ctx->dryRun) {
            return ['id' => $id, 'title' => $before['title'] ?? '', 'transition_id' => $transition, 'would_run' => true];
        }

        $this->backupRecords($ctx, '#__content', 'id', [$id], 'article ' . $id);
        $this->backupWorkflowAssociation($ctx, $id, 'com_content.article');

        if (!$model->executeTransition([$id], $transition)) {
            throw new ApiException(422, 'transition_failed', $this->modelError($model));
        }

        $after = $this->getItem($this->model('com_content', 'Article'), $id);

        return ['id' => $id, 'transition_id' => $transition, 'state' => $after['state'] ?? null, 'done' => true];
    }

    /** Whether a workflow transition sets the publishing state to trashed (its option "publishing" is -2) */
    private function transitionTrashes(int $transition): bool
    {
        if ($transition <= 0) {
            return false;
        }

        try {
            $db      = $this->services->db();
            $options = json_decode((string) $db->setQuery(
                $db->createQuery()->select($db->quoteName('options'))->from($db->quoteName('#__workflow_transitions'))
                    ->where($db->quoteName('id') . ' = ' . $transition)
            )->loadResult(), true);
        } catch (\Throwable) {
            return false;
        }

        return \is_array($options) && isset($options['publishing']) && (int) $options['publishing'] === -2;
    }

    /**
     * @return array<string, mixed>
     */
    public function workflows(array $p, Context $ctx): array
    {
        $this->requireLimit(['feature' => 'content', 'limit' => static fn () => ['workflows']], $ctx, Features::READ, []);

        $ext = self::workflowExtension($p);
        /** @var \Joomla\CMS\MVC\Model\ListModel $model */
        $model = $this->model('com_workflow', 'Workflows');
        $parts = explode('.', $ext);
        $list  = $this->listFromModel($model, [
            'filter.extension' => $ext, 'filter.component' => $parts[0], 'filter.section' => $parts[1] ?? null,
        ], ['limit' => 100], static fn (array $r) => self::translated(self::only($r, ['id', 'title', 'description', 'published', 'default', 'core', 'count_states', 'count_transitions'])));

        foreach ($list['items'] as &$wf) {
            /** @var \Joomla\CMS\MVC\Model\ListModel $stages */
            $stages = $this->model('com_workflow', 'Stages');
            $wf['stages'] = $this->listFromModel(
                $stages,
                ['filter.workflow_id' => (int) $wf['id'], 'filter.extension' => $ext],
                ['limit' => 200],
                static fn (array $r) => self::translated(self::only($r, ['id', 'title', 'description', 'published', 'default', 'ordering']))
            )['items'];
        }

        unset($wf);

        return $list;
    }

    /**
     * @return array<string, mixed>
     */
    public function transitions(array $p, Context $ctx): array
    {
        $this->requireLimit(['feature' => 'content', 'limit' => static fn () => ['workflows']], $ctx, Features::READ, []);

        $ext = self::workflowExtension($p);
        /** @var \Joomla\CMS\MVC\Model\ListModel $model */
        $model = $this->model('com_workflow', 'Transitions');

        return $this->listFromModel(
            $model,
            ['filter.workflow_id' => (int) $p['id'], 'filter.extension' => $ext],
            ['limit' => 500],
            static fn (array $r) => self::translated(self::only($r, ['id', 'title', 'description', 'published', 'from_stage_id', 'from_stage', 'to_stage_id', 'to_stage', 'ordering']))
        );
    }

    // ------------------------------------------------------------------ helpers

    /**
     * Articles changed by the featured and transition actions must be in categories the user may change.
     *
     * @param  list<int>  $ids
     */
    private function requireArticles(Context $ctx, array $ids): void
    {
        $limited = $this->services->permissions()->items($ctx->groups, 'content', Gateway::need($ctx, Features::WRITE)) !== null;
        $db      = $this->services->db();
        $rows    = $db->setQuery(
            $db->createQuery()->select($db->quoteName(['id', 'catid', 'title', 'access']))->from($db->quoteName('#__content'))
                ->whereIn($db->quoteName('id'), array_map('intval', $ids))
        )->loadAssocList();

        foreach ($rows as $row) {
            // An article behind a viewing level the account lacks is not reached by its id either
            $this->requireAccessLevel($row['access'] ?? null, $ctx);

            if ($limited) {
                $this->requireLimit(['feature' => 'content', 'limit' => fn (array $r) => [$this->categoryPath((int) $r['catid'])]], $ctx, Features::WRITE, $row);
            }
        }
    }

    private function workflowsEnabled(): bool
    {
        return (bool) ComponentHelper::getParams('com_content')->get('workflow_enabled', 0);
    }

    private static function extension(array $p, string $default): string
    {
        $ext = (string) ($p['extension'] ?? $default);

        if ($ext === '') {
            $ext = $default;
        }

        if (!preg_match('/^com_[a-z0-9_]+(\.[a-z0-9_]+)?$/', $ext)) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_PARAM_TYPE', 'extension', 'com_name');
        }

        return $ext;
    }

    private static function context(array $p): string
    {
        $c = (string) ($p['context'] ?? 'com_content.article');

        if ($c === '') {
            $c = 'com_content.article';
        }

        if (!preg_match('/^com_[a-z0-9_]+\.[a-z0-9_]+$/', $c)) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_PARAM_TYPE', 'context', 'com_name.section');
        }

        return $c;
    }

    private static function workflowExtension(array $p): string
    {
        $ext = (string) ($p['extension'] ?? 'com_content.article');

        return preg_match('/^com_[a-z0-9_]+\.[a-z0-9_]+$/', $ext) ? $ext : 'com_content.article';
    }

    /**
     * Tags come back from getItem() as a helper object: return a plain list of IDs.
     *
     * @param  array<string, mixed>  $item
     *
     * @return array<string, mixed>
     */
    private function cleanTagged(array $item): array
    {
        if (\array_key_exists('tags', $item)) {
            $item['tags'] = self::intList($item['tags']);
        }

        unset($item['typeAlias'], $item['tagsHelper']);

        return $item;
    }

    /**
     * Keep the stored tags on updates unless the client sends tags (Joomla would otherwise remove them).
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>  $changes
     *
     * @return array<string, mixed>
     */
    private function keepTags(array $data, ?array $before, array $changes): array
    {
        if (\array_key_exists('tags', $changes)) {
            $data['tags'] = self::intList($changes['tags']);
        } elseif ($before !== null && \array_key_exists('tags', $before)) {
            $data['tags'] = self::intList($before['tags']);
        } elseif (isset($data['tags'])) {
            $data['tags'] = self::intList($data['tags']);
        }

        return $data;
    }

    /**
     * Articles: the admin form edits "articletext" (intro + read more + full text). Accept introtext/fulltext too.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>  $changes
     *
     * @return array<string, mixed>
     */
    private function prepareArticle(array $data, ?array $before, array $changes): array
    {
        // A workflow transition has its own tool, with its own checks (a transition can trash)
        unset($data['transition'], $changes['transition']);

        $data = $this->keepTags($data, $before, $before === null ? $data : $changes);
        $src  = $before === null ? $data : $changes;

        if (!\array_key_exists('articletext', $src) && (\array_key_exists('introtext', $src) || \array_key_exists('fulltext', $src))) {
            $intro = (string) ($data['introtext'] ?? '');
            $full  = trim((string) ($data['fulltext'] ?? ''), " \f\n\r\t\v\0");
            $data['articletext'] = $full !== '' ? $intro . '<hr id="system-readmore">' . $full : $intro;
        } elseif (\array_key_exists('articletext', $src)) {
            // Also fill introtext/fulltext, split at the read-more line like the admin form does
            $parts             = preg_split('#<hr\s+id=(["\'])system-readmore\1\s*/?>#i', (string) $src['articletext'], 2);
            $data['introtext'] = $parts[0];
            $data['fulltext']  = $parts[1] ?? '';
        }

        if ($before === null && !isset($data['state'])) {
            $data['state'] = 1;
        }

        if ($before === null && !isset($data['language'])) {
            $data['language'] = '*';
        }

        if ($before === null && empty($data['catid'])) {
            throw new ApiException(422, 'validation_failed', Lang::t('COM_SITEMANAGER_ERR_PARAM_REQUIRED', 'data.catid'));
        }

        return $data;
    }

    /**
     * Joomla lists articles through their workflow association, so it is backed up with the article.
     */
    /**
     * Joomla keeps tags in a separate map table. When tags change, Undo sets the previous tags again through the
     * same update action (restored after the record row itself).
     *
     * @param  array<string, mixed>|null  $before
     */
    private function backupTags(Context $ctx, string $tool, int $id, string $op, array $p, ?array $before, array $extra = []): void
    {
        if ($ctx->dryRun || $before === null) {
            return;
        }

        $tags = self::intList($before['tags'] ?? []);

        // Update: only when tags change. Delete: Joomla removes the tag map, so put the tags back after the row.
        if ($op === 'update' ? !(\is_array($p['data'] ?? null) && \array_key_exists('tags', $p['data'])) : ($op !== 'delete' || !$tags)) {
            return;
        }

        $this->services->backups()->backupAction($ctx, $tool . ' ' . $id . ' tags', $tool . '_update', $extra + ['id' => $id, 'data' => ['tags' => $tags]]);
    }

    /**
     * Workflow, stage and transition titles are language keys for the core workflow.
     *
     * @param  array<string, mixed>  $row
     *
     * @return array<string, mixed>
     */
    private static function translated(array $row): array
    {
        foreach (['title', 'from_stage', 'to_stage', 'description'] as $k) {
            if (isset($row[$k]) && \is_string($row[$k]) && $row[$k] !== '') {
                $row[$k] = Text::_($row[$k]);
            }
        }

        return $row;
    }

    private function backupWorkflowAssociation(Context $ctx, int $id, string $extension): void
    {
        if ($ctx->dryRun) {
            return;
        }

        $db   = $this->services->db();
        $rows = $db->setQuery(
            $db->createQuery()->select('*')->from($db->quoteName('#__workflow_associations'))
                ->where($db->quoteName('item_id') . ' = ' . $id)
                ->where($db->quoteName('extension') . ' = ' . $db->quote($extension))
        )->loadAssocList();

        if ($rows) {
            $this->services->backups()->backupRows($ctx, '#__workflow_associations', 'item_id', $rows, 'article ' . $id . ' workflow');
        }
    }
}
