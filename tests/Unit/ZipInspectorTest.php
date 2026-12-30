<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\FileTypes;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SvgSanitizer;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\ZipInspector;
use Aboarken\Component\Sitemanager\Administrator\Service\Settings;
use Aboarken\Component\Sitemanager\Tests\Support\Fs;
use PHPUnit\Framework\TestCase;

final class ZipInspectorTest extends TestCase
{
    private string $dir;

    private ZipInspector $inspector;

    protected function setUp(): void
    {
        $this->dir       = Fs::tempDir('zip');
        $this->inspector = new ZipInspector(new FileTypes(explode(',', Settings::DEFAULT_FILE_TYPES), 1048576, 10485760), new SvgSanitizer());
    }

    /**
     * @param  array<string, string>  $files  name => content (name ending in / = folder)
     */
    private function zip(array $files, ?\Closure $tweak = null): string
    {
        $path = $this->dir . '/' . bin2hex(random_bytes(4)) . '.zip';
        $zip  = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE);

        foreach ($files as $name => $content) {
            if (str_ends_with($name, '/')) {
                $zip->addEmptyDir(rtrim($name, '/'));
            } else {
                $zip->addFromString($name, $content);
            }
        }

        if ($tweak) {
            $tweak($zip);
        }

        $zip->close();

        return $path;
    }

    private function rejected(string $zip, bool $php = false, int $max = 104857600): ApiException
    {
        try {
            $this->inspector->inspect($zip, $php, $max);
        } catch (ApiException $e) {
            return $e;
        }

        self::fail('Zip accepted');
    }

    public function testGoodZip(): void
    {
        $zip     = $this->zip(['css/' => '', 'css/a.css' => 'body{}', 'readme.txt' => 'hello', 'img/a.svg' => '<svg xmlns="http://www.w3.org/2000/svg"><rect/></svg>']);
        $entries = $this->inspector->inspect($zip, false, 1000000);
        $names   = array_column($entries, 'name');
        self::assertContains('css/a.css', $names);
        self::assertContains('readme.txt', $names);
    }

    public function testTraversalNames(): void
    {
        foreach (['../evil.txt', 'a/../../evil.txt', '/abs.txt', 'C:/win.txt'] as $bad) {
            $e = $this->rejected($this->zip([$bad => 'x']));
            self::assertSame('zip_rejected', $e->errorCode, $bad);
        }
    }

    public function testSymlinkEntry(): void
    {
        $zip = $this->zip(['link.txt' => '/etc/passwd'], static function (\ZipArchive $z): void {
            $z->setExternalAttributesName('link.txt', \ZipArchive::OPSYS_UNIX, (0120777 << 16));
        });
        self::assertSame('zip_rejected', $this->rejected($zip)->errorCode);
    }

    public function testPhpInsideNeedsPhpFeature(): void
    {
        $zip = $this->zip(['ok.css' => 'a{}', 'shell.php' => '<?php echo 1;']);
        $e   = $this->rejected($zip);
        self::assertSame(415, $e->status);
        self::assertSame('shell.php', $e->details['entry']);
        // With the PHP files feature the zip is fine
        self::assertCount(2, $this->inspector->inspect($zip, true, 1000000));
    }

    public function testProgramsNeverInside(): void
    {
        $e = $this->rejected($this->zip(['run.sh' => "#!/bin/sh\n"]), true);
        self::assertSame(415, $e->status);
    }

    public function testBadMimeInside(): void
    {
        $e = $this->rejected($this->zip(['fake.png' => 'this is not a png']));
        self::assertSame(415, $e->status);
        $e = $this->rejected($this->zip(['img.gif' => "GIF89a<?php system('id'); ?>"]));
        self::assertSame(415, $e->status);
    }

    public function testDangerousSvgInsideIsCleanedNotRejected(): void
    {
        $zip     = $this->zip(['a.svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>']);
        $entries = $this->inspector->inspect($zip, false, 1000000);
        $target  = $this->dir . '/out-svg';
        mkdir($target);
        $this->inspector->extract($zip, $target, $entries, true);
        self::assertStringNotContainsString('script', (string) file_get_contents($target . '/a.svg'));
    }

    public function testSvgWithDoctypeRejected(): void
    {
        $this->rejected($this->zip(['a.svg' => '<!DOCTYPE svg><svg xmlns="http://www.w3.org/2000/svg"/>']));
        self::assertTrue(true);
    }

    public function testNeverWritableInside(): void
    {
        $this->rejected($this->zip(['sub/.htaccess' => 'Deny from all']), true);
        $this->rejected($this->zip(['configuration.php' => '<?php class JConfig {}']), true);
        self::assertTrue(true);
    }

    public function testDuplicateNames(): void
    {
        $e = $this->rejected($this->zip(['a.txt' => '1', 'A.TXT' => '2']));
        self::assertSame('zip_rejected', $e->errorCode);
    }

    public function testTotalSizeLimit(): void
    {
        $e = $this->rejected($this->zip(['a.txt' => str_repeat('a', 600), 'b.txt' => str_repeat('b', 600)]), false, 1000);
        self::assertSame(413, $e->status);
    }

    public function testSingleFileSizeLimit(): void
    {
        $inspector = new ZipInspector(new FileTypes(['txt'], 100, 1000));
        $zip       = $this->zip(['a.txt' => str_repeat('a', 101)]);
        $this->expectException(ApiException::class);
        $inspector->inspect($zip, false, 100000);
    }

    public function testNotAZip(): void
    {
        file_put_contents($this->dir . '/x.zip', 'not a zip');
        self::assertSame('zip_invalid', $this->rejected($this->dir . '/x.zip')->errorCode);
    }

    public function testExtractWritesOnlyCheckedNames(): void
    {
        $zip     = $this->zip(['dir/' => '', 'dir/a.txt' => 'AA', 'b.css' => 'b{}']);
        $entries = $this->inspector->inspect($zip, false, 1000000);
        $target  = $this->dir . '/out';
        mkdir($target);

        // Only the first entry list is used: a name that was not inspected is never written
        $subset  = array_values(array_filter($entries, static fn ($e) => $e['name'] !== 'b.css'));
        $written = $this->inspector->extract($zip, $target, $subset, true);
        self::assertSame(['dir/a.txt'], $written);
        self::assertFileExists($target . '/dir/a.txt');
        self::assertFileDoesNotExist($target . '/b.css');
    }

    public function testExtractDoesNotOverwriteUnlessAsked(): void
    {
        $zip     = $this->zip(['a.txt' => 'new']);
        $entries = $this->inspector->inspect($zip, false, 1000000);
        $target  = $this->dir . '/out2';
        mkdir($target);
        file_put_contents($target . '/a.txt', 'old');
        self::assertSame([], $this->inspector->extract($zip, $target, $entries, false));
        self::assertSame('old', file_get_contents($target . '/a.txt'));
        $this->inspector->extract($zip, $target, $entries, true);
        self::assertSame('new', file_get_contents($target . '/a.txt'));
    }

    public function testExtractRefusesSymlinkAtDestination(): void
    {
        $zip     = $this->zip(['a.txt' => 'new']);
        $entries = $this->inspector->inspect($zip, false, 1000000);
        $target  = $this->dir . '/out3';
        mkdir($target);
        file_put_contents($this->dir . '/victim.txt', 'victim');
        symlink($this->dir . '/victim.txt', $target . '/a.txt');

        try {
            $this->inspector->extract($zip, $target, $entries, true);
            self::fail('Wrote through a symlink');
        } catch (ApiException $e) {
            self::assertSame('symlink', $e->errorCode);
        }

        self::assertSame('victim', file_get_contents($this->dir . '/victim.txt'));
    }
}
