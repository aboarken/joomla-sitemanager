<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ActionDefinition;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Aboarken\Component\Sitemanager\Tests\Support\TestServices;
use PHPUnit\Framework\TestCase;

/**
 * Off, Read, Write (add and change) and Modify (Write plus delete): which calls each position allows.
 */
final class PermissionLevelsTest extends TestCase
{
    private TestServices $s;

    /** @var list<string> */
    public array $calls = [];

    protected function setUp(): void
    {
        $this->calls = [];
        $this->s     = TestServices::make([], [new class ($this) {
            public function __construct(private readonly PermissionLevelsTest $test)
            {
            }

            /** @return list<ActionDefinition> */
            public function actions(): array
            {
                $t    = $this->test;
                $done = static function (string $name) use ($t): \Closure {
                    return static function (array $p, Context $ctx) use ($t, $name): array {
                        $t->calls[] = $name;

                        return ['done' => $name, 'level' => $ctx->level];
                    };
                };

                return [
                    new ActionDefinition('content_read', 'content', false, 'GET', 'c', 'Read', ['state' => S::str('state')], [], $done('content_read')),
                    new ActionDefinition('content_add', 'content', true, 'POST', 'c', 'Add', ['data' => S::obj('data')], [], $done('content_add')),
                    new ActionDefinition('content_change', 'content', true, 'PATCH', 'c/1', 'Change', ['data' => S::obj('data')], [], $done('content_change')),
                    new ActionDefinition('content_state', 'content', true, 'PATCH', 'c/state', 'State', ['state' => S::str('state')], [], $done('content_state')),
                    new ActionDefinition('content_remove', 'content', true, 'DELETE', 'c/1', 'Delete', [], [], $done('content_remove')),
                    new ActionDefinition(
                        'content_purge',
                        'content',
                        true,
                        'POST',
                        'c/purge',
                        'Purge',
                        ['what' => S::str('what')],
                        [],
                        $done('content_purge'),
                        deletes: static fn (array $p) => ($p['what'] ?? '') === 'all'
                    ),
                ];
            }
        }]);
    }

    private function call(string $action, array $params = []): array
    {
        $r = $this->s->gateway()->run($action, $params, TestServices::context());

        return [$r->status, $r->body['ok'] ? 'ok' : $r->body['error']['code']];
    }

    public function testEachActionNeedsItsLevel(): void
    {
        $byName = [];

        foreach ($this->s->catalog()->all() as $def) {
            $byName[$def->name] = $def;
        }

        self::assertSame(Features::READ, $byName['content_read']->baseLevel());
        self::assertSame(Features::WRITE, $byName['content_add']->baseLevel());
        self::assertSame(Features::MODIFY, $byName['content_remove']->baseLevel(), 'DELETE requests always delete');
        self::assertSame(Features::WRITE, $byName['content_state']->level(['state' => 'published']));
        self::assertSame(Features::MODIFY, $byName['content_state']->level(['state' => 'trashed']));
        self::assertSame(Features::MODIFY, $byName['content_change']->level(['data' => ['state' => -2]]));
        self::assertSame(Features::MODIFY, $byName['content_change']->level(['data' => ['published' => '-2']]));
        self::assertSame(Features::WRITE, $byName['content_change']->level(['data' => ['published' => 0]]));
        self::assertSame(Features::MODIFY, $byName['content_purge']->level(['what' => 'all']));
        self::assertSame(Features::WRITE, $byName['content_purge']->level(['what' => 'cache']));
        self::assertSame(Features::READ, $byName['content_read']->level(['state' => '-2']), 'A filter on a read is not a trash');
    }

    public function testWriteAddsAndChangesButDoesNotDelete(): void
    {
        $this->s->enable(['content' => Features::WRITE]);

        self::assertSame([200, 'ok'], $this->call('content_read'));
        self::assertSame([200, 'ok'], $this->call('content_add', ['data' => ['title' => 'x']]));
        self::assertSame([200, 'ok'], $this->call('content_change', ['data' => ['title' => 'y']]));
        self::assertSame([200, 'ok'], $this->call('content_state', ['state' => 'unpublished']));
        self::assertSame([403, 'feature_no_delete'], $this->call('content_remove'));
        self::assertSame([403, 'feature_no_delete'], $this->call('content_state', ['state' => 'trashed']));
        self::assertSame([403, 'feature_no_delete'], $this->call('content_change', ['data' => ['state' => -2]]));

        // Joomla reads a state loosely, so every spelling that can end as -2 is the trash
        foreach (['-2.0', '-02', '-2e0', -2.5, ' -2 ', '-2abc', 'x-2', [-2], 'TRASHED'] as $spelling) {
            self::assertTrue(\Aboarken\Component\Sitemanager\Administrator\Service\ActionDefinition::trashes(['data' => ['published' => $spelling]]), var_export($spelling, true));
            self::assertSame([403, 'feature_no_delete'], $this->call('content_change', ['data' => ['state' => $spelling]]), var_export($spelling, true));
        }

        foreach ([1, 0, '2', -1, '12', 'published', true, null, '-20', '-12'] as $other) {
            self::assertFalse(\Aboarken\Component\Sitemanager\Administrator\Service\ActionDefinition::trashes(['state' => $other]), var_export($other, true));
        }
        self::assertSame([403, 'feature_no_delete'], $this->call('content_purge', ['what' => 'all']));
        self::assertSame([403, 'feature_no_delete'], $this->call('content_remove', ['dry_run' => true]), 'Not even a dry run');
        self::assertNotContains('content_remove', $this->calls);
    }

    public function testModifyAlsoDeletes(): void
    {
        $this->s->enable(['content' => Features::MODIFY]);

        self::assertSame([200, 'ok'], $this->call('content_add', ['data' => ['title' => 'x']]));
        self::assertSame([200, 'ok'], $this->call('content_remove'));
        self::assertSame([200, 'ok'], $this->call('content_state', ['state' => 'trashed']));
        self::assertSame([200, 'ok'], $this->call('content_purge', ['what' => 'all']));
    }

    public function testReadAndOff(): void
    {
        $this->s->enable(['content' => Features::READ]);
        self::assertSame([200, 'ok'], $this->call('content_read'));
        self::assertSame([403, 'feature_read_only'], $this->call('content_add', ['data' => []]));
        self::assertSame([403, 'feature_read_only'], $this->call('content_remove'));

        $this->s->enable(['content' => Features::OFF]);
        self::assertSame([403, 'feature_off'], $this->call('content_read'));
    }

    public function testDeleteToolsAreListedOnlyWithModify(): void
    {
        $listed = function (): array {
            $ctx = TestServices::context();

            return array_values(array_filter(
                array_keys($this->s->catalog()->all()),
                fn ($n) => $this->s->gateway()->isListed($this->s->catalog()->get($n), $ctx)
            ));
        };

        $this->s->enable(['content' => Features::WRITE]);
        self::assertNotContains('content_remove', $listed());
        self::assertContains('content_state', $listed(), 'Listed: it can publish and unpublish');

        $this->s->enable(['content' => Features::MODIFY]);
        self::assertContains('content_remove', $listed());
    }

    public function testChecksInsideADeleteAskForModify(): void
    {
        // Two groups: Modify limited to one category, Write on another
        $this->s->enable(['content' => Features::MODIFY], [10], ['content' => ['cat:1']]);
        $this->s->enable(['content' => Features::WRITE], [11], ['content' => ['cat:2']]);

        $ctx = new Context(5, 'ai', [10, 11], '127.0.0.1', 'rest');
        $gw  = $this->s->gateway();

        // Changing: both categories
        self::assertTrue($gw->allowsItem($ctx, 'content', Features::WRITE, 'cat:1'));
        self::assertTrue($gw->allowsItem($ctx, 'content', Features::WRITE, 'cat:2'));

        // While a delete runs, the same Write check asks for Modify: only the first category
        $ctx->level = Features::MODIFY;
        self::assertTrue($gw->allowsItem($ctx, 'content', Features::WRITE, 'cat:1'));
        self::assertFalse($gw->allowsItem($ctx, 'content', Features::WRITE, 'cat:2'));

        try {
            $gw->requireItem($ctx, 'content', Features::WRITE, 'cat:2', 'News');
            self::fail('Deleting in a category with Write only must be refused');
        } catch (\Aboarken\Component\Sitemanager\Administrator\Service\ApiException $e) {
            self::assertSame('item_no_delete', $e->errorCode);
        }
    }
}
