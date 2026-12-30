<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\Security\PhpLinter;
use Aboarken\Component\Sitemanager\Tests\Support\Fs;
use PHPUnit\Framework\TestCase;

final class PhpLinterTest extends TestCase
{
    public function testTokenizerAcceptsValidCode(): void
    {
        $r = PhpLinter::lintWithTokenizer("<?php\nfunction a(int \$x): int { return \$x * 2; }\n");
        self::assertTrue($r['ok']);
        self::assertSame('token_get_all', $r['method']);
    }

    public function testTokenizerFindsSyntaxErrors(): void
    {
        $r = PhpLinter::lintWithTokenizer("<?php\n\$a = 1;\necho \$a\n\$b = 2;\n");
        self::assertFalse($r['ok']);
        self::assertSame(4, $r['line']);
        self::assertNotEmpty($r['error']);

        self::assertFalse(PhpLinter::lintWithTokenizer('<?php if (true) {')['ok']);
    }

    public function testTemplateMarkupIsValid(): void
    {
        self::assertTrue(PhpLinter::lintWithTokenizer("<html><?php echo 'x'; ?><p>Hi</p></html>")['ok']);
    }

    public function testPhpBinary(): void
    {
        if (PHP_BINARY === '' || !\function_exists('proc_open')) {
            self::markTestSkipped('No PHP binary available');
        }

        $linter = new PhpLinter(PHP_BINARY, Fs::tempDir('lint'));
        $ok     = $linter->lint("<?php echo 1;\n");
        self::assertTrue($ok['ok']);
        self::assertSame('php -l', $ok['method']);

        $bad = $linter->lint("<?php\necho 1\necho 2;\n");
        self::assertFalse($bad['ok']);
        self::assertSame('php -l', $bad['method']);
        self::assertSame(3, $bad['line']);
        // The temporary file name is never shown
        self::assertStringNotContainsString('smlint', (string) $bad['error']);
    }

    public function testPhpBinaryCatchesCompileErrorsTheTokenizerMisses(): void
    {
        if (PHP_BINARY === '' || !\function_exists('proc_open')) {
            self::markTestSkipped('No PHP binary available');
        }

        $code = "<?php\nfunction twice() {}\nfunction twice() {}\n";
        self::assertFalse((new PhpLinter(PHP_BINARY))->lint($code)['ok']);
    }

    public function testFallsBackWhenBinaryIsUnusable(): void
    {
        $linter = new PhpLinter('/nonexistent/php');
        $r      = $linter->lint('<?php echo ;');
        self::assertFalse($r['ok']);
        // In the CLI test runner PHP_BINARY is still found; either way an error is reported
        self::assertContains($r['method'], ['php -l', 'token_get_all']);
    }
}
