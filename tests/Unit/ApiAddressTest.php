<?php

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiAddress;
use PHPUnit\Framework\TestCase;

/**
 * The API addresses always contain index.php, whatever the site's URL rewriting.
 */
final class ApiAddressTest extends TestCase
{
    public function testTheAddressAlwaysContainsIndexPhp(): void
    {
        self::assertSame('https://example.com/api/index.php/v1/sitemanager/', ApiAddress::rest('https://example.com'));
        self::assertSame('https://example.com/api/index.php/v1/sitemanager/', ApiAddress::rest('https://example.com/'), 'a trailing slash is ignored');
        self::assertSame('https://example.com/joomla/api/index.php/v1/sitemanager/', ApiAddress::rest('https://example.com/joomla'));
    }
}
