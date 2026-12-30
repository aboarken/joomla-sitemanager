<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiAddress;
use PHPUnit\Framework\TestCase;

/**
 * The API address shown on the Connect screen and the Dashboard: without index.php only when it will work.
 */
final class ApiAddressTest extends TestCase
{
    /** The API part of Joomla's own htaccess.txt */
    private const JOOMLA = <<<'HT'
        ## Can be commented out if causes errors, see notes above.
        Options +FollowSymlinks
        Options -Indexes

        ## Mod_rewrite in use.

        RewriteEngine On

        # RewriteBase /

        ## Begin - Joomla! core SEF Section.
        RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
        # -- SEF URLs for the API application
        RewriteCond %{REQUEST_URI} ^/api/
        RewriteCond %{REQUEST_URI} !^/api/index\.php
        RewriteCond %{REQUEST_FILENAME} !-f
        RewriteCond %{REQUEST_FILENAME} !-d
        RewriteRule .* api/index.php [L]
        HT;

    private const SHORT = 'https://example.com/api/v1/sitemanager/';
    private const LONG  = 'https://example.com/api/index.php/v1/sitemanager/';

    public function testShortWhenRewritingIsOnAndTheHtaccessRewritesTheApi(): void
    {
        self::assertSame(self::SHORT, ApiAddress::rest('https://example.com', true, self::JOOMLA));
        self::assertSame(self::SHORT, ApiAddress::rest('https://example.com/', true, self::JOOMLA), 'a trailing slash is ignored');
    }

    public function testLongWhenURLRewritingIsOff(): void
    {
        self::assertSame(self::LONG, ApiAddress::rest('https://example.com', false, self::JOOMLA));
    }

    public function testLongWhenThereIsNoHtaccess(): void
    {
        self::assertSame(self::LONG, ApiAddress::rest('https://example.com', true, null));
    }

    public function testLongWhenTheHtaccessHasNoApiRule(): void
    {
        // A .htaccess from Joomla 3, before the API existed: rewriting is on but /api/ is not handled
        $joomla3 = "RewriteEngine On\nRewriteCond %{REQUEST_URI} !^/index\\.php\nRewriteCond %{REQUEST_FILENAME} !-f\nRewriteRule .* index.php [L]\n";

        self::assertSame(self::LONG, ApiAddress::rest('https://example.com', true, $joomla3));
        self::assertSame(self::LONG, ApiAddress::rest('https://example.com', true, ''));
    }

    public function testCommentedOutRulesDoNotCount(): void
    {
        $off = str_replace(['RewriteCond %{REQUEST_URI} ^/api/', 'RewriteRule .* api/index.php [L]'], ['# RewriteCond %{REQUEST_URI} ^/api/', '#RewriteRule .* api/index.php [L]'], self::JOOMLA);
        self::assertSame(self::LONG, ApiAddress::rest('https://example.com', true, $off));

        $engineOff = str_replace('RewriteEngine On', '# RewriteEngine On', self::JOOMLA);
        self::assertSame(self::LONG, ApiAddress::rest('https://example.com', true, $engineOff));
    }

    public function testASiteInAFolderNeedsTheRuleForItsFolder(): void
    {
        // Joomla's rule matches /api/ at the domain root only: in /joomla it does not catch /joomla/api/
        self::assertSame('https://example.com/joomla/api/index.php/v1/sitemanager/', ApiAddress::rest('https://example.com/joomla', true, self::JOOMLA));

        $adapted = str_replace('^/api/', '^/joomla/api/', self::JOOMLA);
        self::assertSame('https://example.com/joomla/api/v1/sitemanager/', ApiAddress::rest('https://example.com/joomla', true, $adapted));
    }

    public function testWindowsLineEndingsAndIndentedRules(): void
    {
        $crlf = str_replace("\n", "\r\n", "  RewriteEngine on\n\tRewriteCond %{REQUEST_URI} ^/api/\n\tRewriteRule ^ /api/index.php [L]\n");

        self::assertSame(self::SHORT, ApiAddress::rest('https://example.com', true, $crlf));
    }
}
