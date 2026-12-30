<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\RequestInfo;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\UrlGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RequestInfoTest extends TestCase
{
    protected function tearDown(): void
    {
        UrlGuard::$resolver = null;
    }

    public function testForwardedProtoIsIgnoredWithoutProxySetting(): void
    {
        $server = ['REMOTE_ADDR' => '203.0.113.9', 'SERVER_PORT' => '80', 'HTTP_X_FORWARDED_PROTO' => 'https'];
        self::assertFalse(RequestInfo::isHttps($server, false));
        self::assertTrue(RequestInfo::isHttps($server, true));
        self::assertTrue(RequestInfo::isHttps(['HTTPS' => 'on'], false));
        // The port alone proves nothing: it can follow the Host header the client sent
        self::assertFalse(RequestInfo::isHttps(['SERVER_PORT' => '443'], false));
        self::assertFalse(RequestInfo::isHttps(['HTTPS' => 'off', 'SERVER_PORT' => '80'], false));
        self::assertFalse(RequestInfo::isHttps(['HTTP_X_FORWARDED_PROTO' => 'http'], true));
    }

    public function testForwardedForIsIgnoredWithoutProxySetting(): void
    {
        $server = ['REMOTE_ADDR' => '203.0.113.9', 'HTTP_X_FORWARDED_FOR' => '127.0.0.1'];
        self::assertSame(['ip' => '203.0.113.9', 'forwarded' => false], RequestInfo::clientIp($server, false));
    }

    public function testBehindProxyTheLastHopCounts(): void
    {
        // The client sent "X-Forwarded-For: 127.0.0.1"; the site's proxy appended the real address
        $server = ['REMOTE_ADDR' => '10.0.0.2', 'HTTP_X_FORWARDED_FOR' => '127.0.0.1, 198.51.100.7'];
        self::assertSame(['ip' => '198.51.100.7', 'forwarded' => true], RequestInfo::clientIp($server, true));

        // No usable header: the connecting address
        self::assertSame(['ip' => '10.0.0.2', 'forwarded' => false], RequestInfo::clientIp(['REMOTE_ADDR' => '10.0.0.2', 'HTTP_X_FORWARDED_FOR' => 'evil"><x'], true));
    }

    public function testValidIp(): void
    {
        self::assertSame('1.2.3.4', RequestInfo::validIp(' 1.2.3.4 '));
        self::assertSame('1.2.3.4', RequestInfo::validIp('1.2.3.4:5555'));
        self::assertSame('::1', RequestInfo::validIp('[::1]:443'));
        self::assertSame('2001:db8::1', RequestInfo::validIp('2001:DB8:0:0:0:0:0:1'));
        self::assertSame('', RequestInfo::validIp("1.2.3.4\nX: y"));
        self::assertSame('', RequestInfo::validIp('<script>'));
    }

    public static function privateAddresses(): array
    {
        return [['127.0.0.1'], ['10.1.2.3'], ['192.168.1.1'], ['172.16.0.1'], ['169.254.169.254'], ['0.0.0.0'], ['100.64.0.1'],
            ['::1'], ['fe80::1'], ['fd00::1'], ['::ffff:10.0.0.1'],
            // The same addresses in other spellings
            ['::ffff:7f00:1'], ['::ffff:a9fe:a9fe'], ['64:ff9b::7f00:1'], ['::127.0.0.1'], ['0:0:0:0:0:0:0:1']];
    }

    #[DataProvider('privateAddresses')]
    public function testPrivateAddressesAreNotPublic(string $ip): void
    {
        self::assertFalse(UrlGuard::isPublicIp($ip), $ip);
    }

    public function testPublicUrl(): void
    {
        UrlGuard::$resolver = static fn (string $host) => $host === 'downloads.example.org' ? ['93.184.216.34'] : ($host === 'inside.example.org' ? ['93.184.216.34', '10.0.0.5'] : []);
        UrlGuard::assertPublic('https://downloads.example.org/pkg.zip');
        UrlGuard::assertPublic('http://8.8.8.8/pkg.zip');
        self::assertTrue(UrlGuard::isPublicIp('2606:4700::1111'));

        foreach (
            ['http://127.0.0.1/x.zip', 'http://169.254.169.254/latest/meta-data/', 'http://[::1]/x.zip', 'https://inside.example.org/x.zip',
            'https://unknown.example.org/x.zip', 'ftp://downloads.example.org/x.zip', 'https://user:pw@downloads.example.org/x.zip', 'file:///etc/passwd'] as $url
        ) {
            try {
                UrlGuard::assertPublic($url);
                self::fail('Accepted: ' . $url);
            } catch (ApiException $e) {
                self::assertContains($e->status, [403, 422], $url);
            }
        }
    }

    public function testOnlyTheUsersOwnTokenCounts(): void
    {
        $seed  = base64_encode('a-random-seed-of-the-user');
        $token = static fn (string $algo, int $user, string $secret = 'site-secret') => base64_encode($algo . ':' . $user . ':' . hash_hmac($algo, 'a-random-seed-of-the-user', $secret));
        $check = static fn (string $t, int $user = 42, ?string $s = null) => \Aboarken\Component\Sitemanager\Administrator\Service\Security\AuthHeader::belongsTo($t, $user, $s ?? $seed, 'site-secret');

        self::assertTrue($check($token('sha256', 42)));
        self::assertTrue($check($token('sha512', 42)));
        self::assertFalse($check($token('sha256', 42), 43), 'the token of another user');
        self::assertFalse($check($token('sha256', 42, 'other-site')), 'the token of another site');
        self::assertFalse($check($token('md5', 42)), 'an algorithm Joomla does not accept');
        self::assertFalse($check($token('sha256', 42), 42, ''), 'no token stored');
        self::assertFalse($check('junk'));
        self::assertFalse($check(''));
    }
}
