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
        $parts  = parse_url(trim($url));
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
    }

    public static function isPublicIp(string $ip): bool
    {
        // IPv4 inside IPv6 (::ffff:10.0.0.1)
        if (preg_match('/^::ffff:(\d+\.\d+\.\d+\.\d+)$/i', $ip, $m)) {
            $ip = $m[1];
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        // Carrier-grade NAT, and the IPv6 forms the filter does not know (link-local, unique local, loopback)
        if (preg_match('/^100\.(6[4-9]|[7-9]\d|1[01]\d|12[0-7])\./', $ip)) {
            return false;
        }

        return !preg_match('/^(fe[89ab][0-9a-f]:|f[cd][0-9a-f]{2}:|::1$|::$)/i', $ip);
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
