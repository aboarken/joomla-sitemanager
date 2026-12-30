<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Security;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;

/**
 * Download addresses given by an API client: only public web servers, never this server, its local network or
 * a cloud metadata service.
 */
final class UrlGuard
{
    /** @var callable|null fn(string $host): list<string>  (for tests) */
    public static $resolver = null;

    public static function assertPublic(string $url): void
    {
        self::publicIps($url);
    }

    /**
     * The addresses a URL leads to, all of them public; refused otherwise.
     *
     * @return list<string>
     */
    public static function publicIps(string $url): array
    {
        $parts  = parse_url(trim($url, " \f\n\r\t\v\0"));
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host   = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));

        if (!\is_array($parts) || !\in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user']) || isset($parts['pass'])) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_INSTALLER_URL');
        }

        $ips = @inet_pton($host) !== false ? [$host] : self::resolve($host);

        if (!$ips) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_INSTALLER_URL');
        }

        foreach ($ips as $ip) {
            if (!self::isPublicIp($ip)) {
                throw ApiException::forbidden('url_not_public', 'COM_SITEMANAGER_ERR_URL_NOT_PUBLIC');
            }
        }

        return array_values($ips);
    }

    public static function isPublicIp(string $ip): bool
    {
        // IPv4 carried inside IPv6, in any spelling: mapped (::ffff:10.0.0.1, ::ffff:a00:1), compatible (::10.0.0.1)
        // and NAT64 (64:ff9b::a00:1). The IPv4 address inside is the one that counts.
        $bin = @inet_pton($ip);

        if ($bin !== false && \strlen($bin) === 16) {
            $head = substr($bin, 0, 12);

            if (
                $head === str_repeat("\0", 10) . "\xff\xff" || $head === "\x00\x64\xff\x9b" . str_repeat("\0", 8)
                || ($head === str_repeat("\0", 12) && substr($bin, 12) !== "\0\0\0\0" && substr($bin, 12) !== "\0\0\0\1")
            ) {
                $ip = (string) inet_ntop(substr($bin, 12));
            } elseif (substr($bin, 0, 2) === "\x20\x02") {
                // 6to4 (2002:AABB:CCDD::): the IPv4 address is in the name
                $ip = (string) inet_ntop(substr($bin, 2, 4));
            } elseif (substr($bin, 0, 12) === str_repeat("\0", 8) . "\xff\xff\0\0") {
                // ::ffff:0:a.b.c.d
                $ip = (string) inet_ntop(substr($bin, 12));
            } else {
                // One spelling for the checks below
                $ip = (string) inet_ntop($bin);
            }
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        // Carrier-grade NAT, and the IPv6 forms the filter does not know (link-local, unique local, loopback)
        if (preg_match('/^100\.(6[4-9]|[7-9]\d|1[01]\d|12[0-7])\./', $ip)) {
            return false;
        }

        // Multicast, benchmark and protocol-assignment networks
        if (preg_match('/^(22[4-9]|23\d|198\.1[89]\.|192\.0\.0\.)/', $ip)) {
            return false;
        }

        // IPv6: link-local, site-local, unique local, multicast, loopback, discard (100::/64), Teredo, documentation
        return !preg_match('/^(fe[89a-f][0-9a-f]:|f[cd][0-9a-f]{2}:|ff[0-9a-f]{2}:|::1$|::$|100::|2001:0?:|2001:db8:)/i', $ip);
    }

    /**
     * @return list<string>
     */
    private static function resolve(string $host): array
    {
        if (self::$resolver !== null) {
            return (self::$resolver)($host);
        }

        $ips = @gethostbynamel($host) ?: [];

        if (\function_exists('dns_get_record')) {
            foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $r) {
                if (!empty($r['ipv6'])) {
                    $ips[] = (string) $r['ipv6'];
                }
            }
        }

        return array_values(array_unique($ips));
    }
}
