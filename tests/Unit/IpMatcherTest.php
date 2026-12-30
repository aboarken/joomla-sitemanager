<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\Security\IpMatcher;
use PHPUnit\Framework\TestCase;

final class IpMatcherTest extends TestCase
{
    public function testEmptyListAllowsAll(): void
    {
        self::assertTrue(IpMatcher::allowed('198.51.100.7', []));
    }

    public function testIpv4(): void
    {
        self::assertTrue(IpMatcher::allowed('192.168.1.10', ['192.168.1.10']));
        self::assertFalse(IpMatcher::allowed('192.168.1.11', ['192.168.1.10']));
        self::assertTrue(IpMatcher::allowed('10.1.2.3', ['10.0.0.0/8']));
        self::assertFalse(IpMatcher::allowed('11.1.2.3', ['10.0.0.0/8']));
        self::assertTrue(IpMatcher::allowed('192.168.1.130', ['192.168.1.128/25']));
        self::assertFalse(IpMatcher::allowed('192.168.1.127', ['192.168.1.128/25']));
        self::assertTrue(IpMatcher::allowed('1.2.3.4', ['0.0.0.0/0']));
    }

    public function testIpv4InItsIpv6Spelling(): void
    {
        self::assertTrue(IpMatcher::allowed('::ffff:203.0.113.5', ['203.0.113.0/24']));
        self::assertTrue(IpMatcher::allowed('::ffff:cb00:7105', ['203.0.113.5']));
        self::assertFalse(IpMatcher::allowed('::ffff:198.51.100.1', ['203.0.113.0/24']));
    }

    public function testIpv6(): void
    {
        self::assertTrue(IpMatcher::allowed('2001:db8::1', ['2001:db8::/32']));
        self::assertFalse(IpMatcher::allowed('2001:db9::1', ['2001:db8::/32']));
        self::assertTrue(IpMatcher::allowed('::1', ['::1']));
        // Mixed families never match
        self::assertFalse(IpMatcher::allowed('127.0.0.1', ['::1']));
    }

    public function testGarbage(): void
    {
        self::assertFalse(IpMatcher::allowed('not-an-ip', ['10.0.0.0/8']));
        self::assertFalse(IpMatcher::matches('10.0.0.1', '10.0.0.0/33'));
        self::assertFalse(IpMatcher::matches('10.0.0.1', '10.0.0.0/x'));
        self::assertFalse(IpMatcher::matches('10.0.0.1', ''));
    }
}
