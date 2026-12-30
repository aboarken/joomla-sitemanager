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
use Aboarken\Component\Sitemanager\Administrator\Service\Settings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FileTypesTest extends TestCase
{
    private FileTypes $types;

    protected function setUp(): void
    {
        $allowed     = explode(',', Settings::DEFAULT_FILE_TYPES);
        $this->types = new FileTypes($allowed, 1000, 5000);
    }

    private function refused(callable $fn, int $status = 415): ApiException
    {
        try {
            $fn();
        } catch (ApiException $e) {
            self::assertSame($status, $e->status, $e->getMessage());

            return $e;
        }

        self::fail('Expected refusal');
    }

    public static function programs(): array
    {
        return [['run.exe'], ['x.sh'], ['a.BAT'], ['b.cgi'], ['c.pl'], ['d.py'], ['e.jsp'], ['f.aspx'], ['shell.sh.jpg'], ['x.exe.png'], ['g.ps1']];
    }

    #[DataProvider('programs')]
    public function testProgramsAreNeverAllowed(string $name): void
    {
        // Not even with the PHP files feature
        $e = $this->refused(fn () => $this->types->assertAllowedName($name, true));
        self::assertSame('type_never', $e->errorCode);
    }

    public static function phpTypes(): array
    {
        return [['index.php'], ['a.phtml'], ['a.phar'], ['a.php5'], ['a.PHP7'], ['a.pht'], ['a.inc'], ['php.ini.txt'], ['config.ini'], ['shell.php.jpg'], ['x.phtml.png']];
    }

    #[DataProvider('phpTypes')]
    public function testPhpTypesNeedThePhpFeature(string $name): void
    {
        if ($name === 'php.ini.txt') {
            // "ini" as a hidden middle part is treated as PHP-type too
            $e = $this->refused(fn () => $this->types->assertAllowedName($name, false));
            self::assertSame('type_php', $e->errorCode);

            return;
        }

        $e = $this->refused(fn () => $this->types->assertAllowedName($name, false));
        self::assertSame('type_php', $e->errorCode);
        $this->types->assertAllowedName($name, true);
        self::assertTrue(true);
    }

    public function testAllowedAndNotAllowedTypes(): void
    {
        foreach (['a.css', 'b.JPG', 'c.svg', 'd.woff2', 'e.zip', 'images/x/f.json'] as $ok) {
            $this->types->assertAllowedName($ok, false);
        }

        $e = $this->refused(fn () => $this->types->assertAllowedName('a.docx', false));
        self::assertSame('type_not_allowed', $e->errorCode);
        $this->refused(fn () => $this->types->assertAllowedName('noextension', false));
        $this->refused(fn () => $this->types->assertAllowedName('..', false), 400);
    }

    public function testNeverWritableNames(): void
    {
        foreach (['configuration.php', '.htaccess', 'WEB.CONFIG', 'x/.user.ini', 'sitemanager.stop'] as $name) {
            self::assertTrue(FileTypes::isNeverWritable($name), $name);
        }

        self::assertFalse(FileTypes::isNeverWritable('templates/x/index.php'));
    }

    public function testMimeMismatch(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
        $this->types->assertContent('a.png', $png);

        $e = $this->refused(fn () => $this->types->assertContent('a.jpg', $png));
        self::assertSame('mime_mismatch', $e->errorCode);

        $this->refused(fn () => $this->types->assertContent('a.png', 'just some text'));
        $this->refused(fn () => $this->types->assertContent('a.pdf', 'not a pdf'));
    }

    public function testPhpHiddenInImageOrText(): void
    {
        $gifWithPhp = "GIF89a\x01\x00\x01\x00\x00\x00\x00;<?php system(\$_GET['c']); ?>";
        $this->refused(fn () => $this->types->assertContent('a.gif', $gifWithPhp));
        $this->refused(fn () => $this->types->assertContent('a.txt', "<?php\necho 'x';\n"));
    }

    public function testExecutablesRefused(): void
    {
        $this->refused(fn () => $this->types->assertContent('a.txt', "#!/bin/sh\nrm -rf /\n"));
        $this->refused(fn () => $this->types->assertContent('a.woff', "MZ\x90\x00binary"));
        $this->refused(fn () => $this->types->assertContent('a.ttf', "\x7FELF\x02\x01\x01"));
    }

    public function testTextIsAccepted(): void
    {
        $this->types->assertContent('a.css', 'body { color: red; }');
        $this->types->assertContent('a.json', '{"a":1}');
        $this->types->assertContent('a.md', "# Title\n\nText");
        $this->types->assertContent('a.txt', '');
        $this->refused(fn () => $this->types->assertContent('a.css', "\x00\x01\x02\x03\xff\xfe binary"));
        self::assertTrue(true);
    }

    public function testSizeLimits(): void
    {
        $this->types->assertSize('a.css', 1000);
        $e = $this->refused(fn () => $this->types->assertSize('a.css', 1001), 413);
        self::assertSame('too_large', $e->errorCode);
        // Videos and zips use the large limit
        $this->types->assertSize('a.mp4', 4000);
        $this->types->assertSize('a.zip', 5000);
        $this->refused(fn () => $this->types->assertSize('a.zip', 5001), 413);
    }

    public function testServerLimitCapsSettings(): void
    {
        $types = new FileTypes(['css'], PHP_INT_MAX, PHP_INT_MAX);
        self::assertSame(FileTypes::serverLimit(), $types->maxBytes('a.css'));
        self::assertSame(2097152, FileTypes::iniBytes('2M'));
        self::assertSame(1024, FileTypes::iniBytes('1k'));
        self::assertSame(1073741824, FileTypes::iniBytes('1G'));
        self::assertSame(0, FileTypes::iniBytes('-1'));
    }

    public function testHelpers(): void
    {
        self::assertSame('jpg', FileTypes::extension('a/B.JPG'));
        self::assertSame('', FileTypes::extension('Makefile'));
        self::assertTrue(FileTypes::isPhpType('x.PHP'));
        self::assertTrue(FileTypes::isText('a.scss'));
        self::assertFalse(FileTypes::isText('a.png'));
    }

    /**
     * finfo reports a one-character text file as application/octet-stream; it must still be accepted.
     */
    public function testOneCharacterTextFileIsAccepted(): void
    {
        $this->types->assertContent('a.txt', 'A');
        $this->types->assertContent('a.css', ';');
        self::assertTrue(true);
    }
}
