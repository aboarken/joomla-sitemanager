<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\PageBuilder\Adapter\YoothemeAdapter;
use Aboarken\Component\Sitemanager\Tests\Support\Db;
use Aboarken\Component\Sitemanager\Tests\Support\Fs;
use Joomla\Database\DatabaseInterface;
use PHPUnit\Framework\TestCase;

/**
 * YOOtheme Pro builder pages: the layout is JSON in an HTML comment at the start of an article's fulltext.
 */
final class YoothemeAdapterTest extends TestCase
{
    private DatabaseInterface $db;

    private string $root;

    private YoothemeAdapter $adapter;

    private const LAYOUT = '{"type":"layout","children":[{"type":"section","props":{"style":"default"},"children":[{"type":"row","children":[{"type":"column","props":{"width_medium":"1-2"},"children":[{"type":"headline","props":{"content":"Welcome"}},{"type":"text","props":{"content":"<p>Hello</p>"}}]},{"type":"column","children":[{"type":"image","props":{"image":"images/a.jpg"}}]}]}]}],"version":"5.0.53"}';

    protected function setUp(): void
    {
        $this->db = Db::create();

        foreach (
            [
            'CREATE TABLE #__extensions ("extension_id" INTEGER PRIMARY KEY AUTOINCREMENT, "type" TEXT NOT NULL, "element" TEXT NOT NULL,
                "client_id" INTEGER NOT NULL DEFAULT 0, "enabled" INTEGER NOT NULL DEFAULT 1, "manifest_cache" TEXT NOT NULL DEFAULT \'\')',
            'CREATE TABLE #__content ("id" INTEGER PRIMARY KEY AUTOINCREMENT, "title" TEXT NOT NULL, "alias" TEXT NOT NULL DEFAULT \'\',
                "introtext" TEXT NOT NULL DEFAULT \'\', "fulltext" TEXT NOT NULL DEFAULT \'\', "state" INTEGER NOT NULL DEFAULT 1,
                "catid" INTEGER NOT NULL DEFAULT 2, "language" TEXT NOT NULL DEFAULT \'*\', "access" INTEGER NOT NULL DEFAULT 1,
                "created" TEXT NOT NULL DEFAULT \'\', "created_by" INTEGER NOT NULL DEFAULT 0, "modified" TEXT NOT NULL DEFAULT \'\',
                "modified_by" INTEGER NOT NULL DEFAULT 0, "hits" INTEGER NOT NULL DEFAULT 0, "attribs" TEXT NOT NULL DEFAULT \'\')',
            ] as $sql
        ) {
            $this->db->setQuery($sql)->execute();
        }

        $this->root    = SM_TEST_TMP . '/yoo-' . uniqid();
        $this->adapter = new YoothemeAdapter($this->db, $this->root);
    }

    protected function tearDown(): void
    {
        Fs::remove($this->root);
    }

    private function template(int $enabled = 1): void
    {
        $this->db->setQuery("INSERT INTO #__extensions (type, element, client_id, enabled, manifest_cache) VALUES ('template', 'yootheme', 0, $enabled, '{\"version\":\"5.0.53\"}')")->execute();
    }

    private function article(string $title, string $fulltext, int $state = 1): int
    {
        $row = (object) ['title' => $title, 'introtext' => '<h1>' . $title . '</h1>', 'fulltext' => $fulltext, 'state' => $state];
        $this->db->insertObject('#__content', $row, 'id');

        return (int) $row->id;
    }

    private function expectInvalid(callable $fn, string $key): void
    {
        try {
            $fn();
            self::fail('Expected ' . $key);
        } catch (ApiException $e) {
            self::assertStringContainsString($key, $e->getMessage());
        }
    }

    public function testDetectsTheEnabledYoothemeTemplate(): void
    {
        self::assertFalse($this->adapter->detect());
        $this->template(0);
        self::assertFalse($this->adapter->detect());
        $this->db->setQuery("UPDATE #__extensions SET enabled = 1")->execute();
        self::assertTrue($this->adapter->detect());
        self::assertSame('5.0.53', $this->adapter->version());
        self::assertSame(['table' => '#__content', 'key' => 'id'], $this->adapter->storage());
    }

    public function testListsOnlyArticlesWithALayoutAndSkipsTrash(): void
    {
        $home  = $this->article('Home', '<!-- ' . self::LAYOUT . ' -->');
        $this->article('Plain article', '<p>Just text</p>');
        $tight = $this->article('No spaces', '<!--' . self::LAYOUT . '-->');
        $this->article('Old page', '<!-- ' . self::LAYOUT . ' -->', -2);

        $r = $this->adapter->list([], 20, 0);
        self::assertSame(2, $r['total']);
        self::assertSame([$home, $tight], array_column($r['items'], 'id'));
        self::assertSame(1, $r['items'][0]['published']);
        self::assertArrayNotHasKey('state', $r['items'][0]);

        self::assertSame(1, $this->adapter->list(['published' => '-2'], 20, 0)['total']);
        self::assertSame(1, $this->adapter->list(['search' => 'home'], 20, 0)['total']);
    }

    public function testGetReturnsTheLayoutAndASummary(): void
    {
        $id   = $this->article('Home', '<!-- ' . self::LAYOUT . ' -->');
        $page = $this->adapter->get($id);

        self::assertSame('yootheme-json', $page['format']);
        self::assertSame('fulltext', $page['content_column']);
        self::assertSame('layout', $page['content']->type);
        self::assertSame(
            ['sections' => 1, 'rows' => 1, 'columns' => 2, 'elements' => 3, 'element_types' => ['headline' => 1, 'image' => 1, 'text' => 1]],
            $page['summary']
        );
        self::assertArrayNotHasKey('introtext', $page);
        self::assertArrayNotHasKey('fulltext', $page);

        self::assertNull($this->adapter->get($this->article('Plain', '<p>x</p>')));
        self::assertNull($this->adapter->get(999));
    }

    public function testEmptyPropsStayObjects(): void
    {
        $id   = $this->article('Home', '<!-- {"type":"layout","children":[{"type":"section","props":{}}]} -->');
        $json = YoothemeAdapter::encode($this->adapter->get($id)['content']);

        self::assertStringContainsString('"props":{}', $json);
    }

    public function testEmptyPropsSentAsListsAreWrittenAsObjects(): void
    {
        $sent = json_decode('{"type":"layout","children":[{"type":"section","props":{},"children":[{"type":"row","props":{"a":[]},"children":[]}]}]}', true);
        $json = YoothemeAdapter::encode(YoothemeAdapter::objects($sent));

        self::assertSame('{"type":"layout","children":[{"type":"section","props":{},"children":[{"type":"row","props":{"a":[]},"children":[]}]}]}', $json);
    }

    public function testReplacingTheLayoutKeepsTheRestOfTheText(): void
    {
        $text = "<!-- {\"type\":\"layout\",\"children\":[]} -->\n<p>After</p><!-- other comment -->";
        $new  = json_decode(self::LAYOUT);
        $out  = YoothemeAdapter::replaceLayout($text, $new);

        self::assertStringStartsWith('<!-- {"type":"layout"', $out);
        self::assertStringEndsWith(" -->\n<p>After</p><!-- other comment -->", $out);
        self::assertEquals($new, json_decode(YoothemeAdapter::extract($out)['json']));
        self::assertNull(YoothemeAdapter::replaceLayout('<p>No layout</p>', $new));
        self::assertNull(YoothemeAdapter::replaceLayout('<!-- not json -->', $new));
    }

    public function testTextInTheLayoutCannotCloseTheComment(): void
    {
        $layout = ['type' => 'layout', 'children' => [['type' => 'html', 'props' => ['content' => '<b>x</b> --> & <!--']]]];
        $out    = YoothemeAdapter::replaceLayout('<!-- {"type":"layout"} -->', $layout);

        self::assertSame(1, substr_count($out, '-->'));
        self::assertSame(1, substr_count($out, '<!--'));
        self::assertSame('<b>x</b> --> & <!--', json_decode(YoothemeAdapter::extract($out)['json'], true)['children'][0]['props']['content']);
    }

    public function testValidAndInvalidLayouts(): void
    {
        $this->adapter->validate(['content' => self::LAYOUT, 'title' => 'Home', 'published' => 2], false);
        $this->adapter->validate(['content' => json_decode(self::LAYOUT)], false);
        $this->adapter->validate(['content' => json_decode(self::LAYOUT, true)], false);
        $this->addToAssertionCount(3);

        $bad = [
            'COM_SITEMANAGER_ERR_PAGE_YOOTHEME_CONTENT' => [
                [['type' => 'section']],
                ['type' => 'section', 'children' => []],
                'not json',
            ],
            'COM_SITEMANAGER_ERR_PAGE_YOOTHEME_NODE' => [
                ['type' => 'layout', 'children' => [['props' => []]]],
                ['type' => 'layout', 'children' => [['type' => '']]],
                ['type' => 'layout', 'children' => [['type' => 'layout']]],
                ['type' => 'layout', 'children' => ['x' => ['type' => 'section']]],
                ['type' => 'layout', 'children' => [['type' => 'section', 'props' => ['a', 'b']]]],
                ['type' => 'layout', 'children' => [['type' => 'section', 'children' => 'nope']]],
            ],
        ];

        foreach ($bad as $key => $layouts) {
            foreach ($layouts as $layout) {
                $this->expectInvalid(fn () => $this->adapter->validate(['content' => $layout], false), $key);
            }
        }

        $deep = ['type' => 'text'];

        for ($i = 0; $i < 40; $i++) {
            $deep = ['type' => 'column', 'children' => [$deep]];
        }

        $this->expectInvalid(fn () => $this->adapter->validate(['content' => ['type' => 'layout', 'children' => [$deep]]], false), 'COM_SITEMANAGER_ERR_PAGE_YOOTHEME_DEPTH');
    }

    public function testFieldsStateAndCreateAreChecked(): void
    {
        $this->expectInvalid(fn () => $this->adapter->validate(['introtext' => 'x'], false), 'COM_SITEMANAGER_ERR_PAGE_FIELDS');
        $this->expectInvalid(fn () => $this->adapter->validate(['css' => 'x'], false), 'COM_SITEMANAGER_ERR_PAGE_FIELDS');
        $this->expectInvalid(fn () => $this->adapter->validate(['title' => ' '], false), 'COM_SITEMANAGER_ERR_PAGE_TITLE');
        $this->expectInvalid(fn () => $this->adapter->validate(['published' => 5], false), 'COM_SITEMANAGER_ERR_PAGE_YOOTHEME_STATE');
        $this->expectInvalid(fn () => $this->adapter->validate(['title' => 'New'], true), 'COM_SITEMANAGER_ERR_PAGE_YOOTHEME_CREATE');
        $this->expectInvalid(fn () => $this->adapter->create(['title' => 'New']), 'COM_SITEMANAGER_ERR_PAGE_YOOTHEME_CREATE');
    }

    public function testDeleteMovesOnlyBuilderPagesToTheTrash(): void
    {
        $page  = $this->article('Home', '<!-- ' . self::LAYOUT . ' -->');
        $plain = $this->article('Plain', '<p>x</p>');

        $this->adapter->delete($page);
        $this->adapter->delete($plain);

        $states = $this->db->setQuery('SELECT id, state FROM #__content ORDER BY id')->loadAssocList('id', 'state');
        self::assertSame(-2, (int) $states[$page]);
        self::assertSame(1, (int) $states[$plain]);
    }

    public function testClearCacheEmptiesOnlyYoothemeCacheFolders(): void
    {
        foreach (['media/yootheme/cache/a/b.css', 'media/yootheme/cache/c.json', 'media/yootheme/cache/index.html', 'templates/yootheme/cache/d.css', 'media/yootheme/keep.css'] as $rel) {
            @mkdir(\dirname($this->root . '/' . $rel), 0777, true);
            file_put_contents($this->root . '/' . $rel, 'x');
        }

        $cleared = $this->adapter->clearCache();

        self::assertSame(['media/yootheme/cache (2)', 'templates/yootheme/cache (1)'], $cleared);
        self::assertFileExists($this->root . '/media/yootheme/cache/index.html');
        self::assertFileExists($this->root . '/media/yootheme/keep.css');
        self::assertFileDoesNotExist($this->root . '/media/yootheme/cache/c.json');
        self::assertSame([], $this->adapter->clearCache());
    }
}
