<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\PathGuard;
use Aboarken\Component\Sitemanager\Tests\Support\Fs;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PathGuardTest extends TestCase
{
    private string $root;

    private string $outside;

    private PathGuard $guard;

    protected function setUp(): void
    {
        $base          = Fs::tempDir('pg');
        $this->root    = $base . '/site';
        $this->outside = $base . '/outside';
        mkdir($this->root . '/images/sub', 0777, true);
        mkdir($this->root . '/templates/cassiopeia/css', 0777, true);
        mkdir($this->outside, 0777, true);
        file_put_contents($this->outside . '/secret.txt', 'secret');
        file_put_contents($this->root . '/images/a.jpg', 'x');

        $this->guard = new PathGuard($this->root, [
            'media'    => ['path' => 'images'],
            'template' => ['path' => 'templates/cassiopeia'],
            'deep'     => ['path' => 'images/sub'],
        ]);
    }

    public static function badPaths(): array
    {
        return [
            'dotdot'            => ['images/../configuration.php'],
            'dotdot start'      => ['../outside/secret.txt'],
            'dotdot backslash'  => ['images\\..\\..\\outside'],
            'null byte'         => ["images/a.jpg\0.png"],
            'absolute unix'     => ['/etc/passwd'],
            'drive'             => ['C:/Windows/win.ini'],
            'drive backslash'   => ['C:\\Windows'],
            'unc'               => ['//server/share/file'],
            'unc backslash'     => ['\\\\server\\share'],
            'stream wrapper'    => ['php://filter/resource=index.php'],
            'file wrapper'      => ['file:///etc/passwd'],
            'phar'              => ['phar://images/a.phar'],
            'trailing dot'      => ['images/a.php.'],
            'trailing space'    => ['images /a.txt'],
            'control char'      => ["images/a\x01b.txt"],
        ];
    }

    #[DataProvider('badPaths')]
    public function testRejectsBadPaths(string $path): void
    {
        try {
            $this->guard->locate($path);
            self::fail('Path should be rejected: ' . $path);
        } catch (ApiException $e) {
            self::assertContains($e->status, [400, 403]);
        }
    }

    public function testNormalise(): void
    {
        self::assertSame('images/sub/a.jpg', PathGuard::normalise('./images//sub/./a.jpg/'));
        self::assertSame('images/a.jpg', PathGuard::normalise('images\\a.jpg'));
        self::assertSame('', PathGuard::normalise('/'));
    }

    public function testOutsideAreas(): void
    {
        $this->expectException(ApiException::class);
        $this->expectExceptionCode(403);
        $this->guard->locate('administrator/index.php');
    }

    public function testPrefixIsNotEnough(): void
    {
        // "images2" must not match the "images" area
        $this->expectException(ApiException::class);
        $this->guard->locate('images2/a.jpg');
    }

    public function testMostSpecificAreaWins(): void
    {
        self::assertSame('deep', $this->guard->locate('images/sub/x.png')['area']);
        self::assertSame('media', $this->guard->locate('images/a.jpg')['area']);
        self::assertSame('template', $this->guard->locate('templates/cassiopeia/css/x.css')['area']);
    }

    public function testOnlyAreasFilter(): void
    {
        $this->expectException(ApiException::class);
        $this->guard->locate('images/a.jpg', ['template']);
    }

    public function testNewFileInsideAreaIsAllowed(): void
    {
        $loc = $this->guard->locate('images/new/folder/file.txt');
        self::assertSame('images/new/folder/file.txt', $loc['rel']);
        self::assertStringEndsWith('/images/new/folder/file.txt', $loc['abs']);
    }

    public function testSymlinkInsideAreaPointingOutsideIsRefused(): void
    {
        symlink($this->outside, $this->root . '/images/evil');

        try {
            $this->guard->locate('images/evil/secret.txt');
            self::fail('Symlink escape not detected');
        } catch (ApiException $e) {
            self::assertSame('symlink', $e->errorCode);
        }

        // Also for files that do not exist yet behind the link
        $this->expectException(ApiException::class);
        $this->guard->locate('images/evil/new.txt');
    }

    public function testSymlinkedFilePointingOutsideIsRefused(): void
    {
        symlink($this->outside . '/secret.txt', $this->root . '/images/secret.txt');
        $this->expectException(ApiException::class);
        $this->guard->locate('images/secret.txt');
    }

    public function testDanglingSymlinkIsRefused(): void
    {
        symlink($this->outside . '/does-not-exist', $this->root . '/images/dangling');
        $this->expectException(ApiException::class);
        $this->guard->locate('images/dangling');
    }

    public function testSymlinkInsideAreaPointingInsideIsAllowed(): void
    {
        symlink($this->root . '/images/sub', $this->root . '/images/alias');
        self::assertSame('images/alias', $this->guard->locate('images/alias')['rel']);
    }

    public function testAreaThatIsASymlinkOutsideRootIsRefused(): void
    {
        symlink($this->outside, $this->root . '/linked');
        $guard = new PathGuard($this->root, ['linked' => ['path' => 'linked']]);
        $this->expectException(ApiException::class);
        $guard->locate('linked/secret.txt');
    }

    public function testRootArea(): void
    {
        $guard = new PathGuard($this->root, ['root' => ['path' => '']]);
        self::assertSame('root', $guard->locate('anything/here.txt')['area']);
        $this->expectException(ApiException::class);
        $guard->locate('../outside/secret.txt');
    }

    public function testRelativeAndMasking(): void
    {
        $abs = $this->guard->locate('images/a.jpg')['abs'];
        self::assertSame('images/a.jpg', $this->guard->relative($abs));
        self::assertSame('Error in [site]/images/a.jpg', PathGuard::maskPaths('Error in ' . $this->guard->root() . '/images/a.jpg', $this->guard->root()));
        self::assertStringNotContainsString('/var/www', PathGuard::maskPaths('failed to open /var/www/html/x.php'));
    }
}
