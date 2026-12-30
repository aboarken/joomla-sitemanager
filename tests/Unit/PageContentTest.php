<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\Actions\PagesActions;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Tests\Support\TestServices;
use PHPUnit\Framework\TestCase;

/**
 * What a page of a page builder may hold when it is written through the API.
 */
final class PageContentTest extends TestCase
{
    private \ReflectionMethod $clean;
    private PagesActions $pages;

    protected function setUp(): void
    {
        $this->pages = new PagesActions(TestServices::make());
        $this->clean = new \ReflectionMethod(PagesActions::class, 'cleanPage');
        // In place of Joomla's text filter: scripts, frames and event handlers out
        PagesActions::$textFilter = static fn (string $t): string => (string) preg_replace(
            ['~<\s*/?\s*(script|iframe|object|embed|style)\b[^>]*>~i', '~\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)~i'],
            '',
            $t
        );
    }

    protected function tearDown(): void
    {
        PagesActions::$textFilter = null;
    }

    private function clean(array $data, array $before = []): array
    {
        return $this->clean->invoke($this->pages, $data, $before);
    }

    private function refused(array $data, string $code): void
    {
        try {
            $this->clean($data);
        } catch (ApiException $e) {
            self::assertSame($code, $e->errorCode, $e->getMessage());

            return;
        }

        self::fail('Not refused');
    }

    public function testScriptIsTakenOutOfEveryText(): void
    {
        $out = $this->clean([
            'title'   => '<script>alert(1)</script>Home',
            'css'     => '</style><script>alert(2)</script>.a{color:red}',
            'content' => [['columns' => [['addons' => [
                ['name' => 'raw_html', 'settings' => ['html' => '<p>ok</p><script>alert(document.cookie)</script><img src=x onerror=alert(3)>']],
                ['name' => 'text', 'settings' => ['text' => 'A & B, 2 < 3']],
            ]]]]],
        ]);

        $text = json_encode($out);
        self::assertStringNotContainsStringIgnoringCase('<script', $text);
        self::assertStringNotContainsStringIgnoringCase('onerror', $text);
        self::assertSame('alert(1)Home', $out['title']);
        self::assertStringContainsString('<p>ok<\/p>', $text);
        self::assertStringContainsString('.a{color:red}', $out['css']);
    }

    public function testAContentGivenAsJsonTextIsCleanedToo(): void
    {
        $out = $this->clean(['content' => '{"type":"layout","children":[{"type":"html","props":{"content":"<script>x</script><b>y</b>"}}]}']);
        self::assertSame('x<b>y</b>', $out['content']['children'][0]['props']['content']);
    }

    public function testSettingsThatHoldScriptAreRefused(): void
    {
        $this->refused(['content' => [['settings' => ['custom_js' => 'alert(1)']]]], 'script_not_allowed');
        $this->refused(['content' => [['props' => ['onclick' => 'alert(1)']]]], 'script_not_allowed');
        $this->refused(['content' => [['settings' => ['url' => " java\tscript:alert(4)"]]]], 'script_not_allowed');
        $this->refused(['content' => [['settings' => ['link' => 'java&#115;cript:alert(4)']]]], 'script_not_allowed');
        $this->refused(['content' => [['settings' => ['src' => 'data:text/html,<script>1</script>']]]], 'script_not_allowed');

        // Not script: similar names and ordinary links
        $out = $this->clean(['content' => [['settings' => ['only_mobile' => '1', 'one' => 'x', 'url' => 'https://example.org/javascript:', 'image' => 'data:image/png;base64,AAAA', 'custom_js' => '']]]]);
        self::assertSame('1', $out['content'][0]['settings']['only_mobile']);
    }

    public function testAHiddenValueKeepsTheStoredOne(): void
    {
        $before = ['content' => [['settings' => ['recaptcha_secret' => 'SEKRET123', 'title' => 'Old']]]];
        $out    = $this->clean(['content' => [['settings' => ['recaptcha_secret' => '********', 'title' => 'New']]]], $before);
        self::assertSame('SEKRET123', $out['content'][0]['settings']['recaptcha_secret']);
        self::assertSame('New', $out['content'][0]['settings']['title']);
    }

    public function testPlainFieldsArePlain(): void
    {
        $this->refused(['language' => "x'y"], 'invalid');
        $this->refused(['catid' => -5], 'invalid');
        $this->refused(['access' => '1.5'], 'invalid');
        self::assertSame('en-GB', $this->clean(['language' => 'en-GB', 'access' => 1, 'catid' => '0'])['language']);
    }

    public function testAUserWhoseTextsAreNotFilteredKeepsScript(): void
    {
        PagesActions::$textFilter = static fn (string $t): string => $t;
        $out = $this->clean(['content' => [['settings' => ['html' => '<script>1</script>', 'custom_js' => 'x()']]]]);
        self::assertSame('<script>1</script>', $out['content'][0]['settings']['html']);
    }
}
