<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Security;

\defined('_JEXEC') or die;

/**
 * Facts about the connection, taken from the server variables.
 *
 * Proxy headers (X-Forwarded-*) are sent by the client unless a proxy overwrites them. They are used only when the
 * site says it is behind a load balancer (Global Configuration > Server), and even then with care.
 */
final class RequestInfo
{
    /**
     * @param  array<string, mixed>  $server       $_SERVER
     * @param  bool                  $behindProxy  "Behind Load Balancer" is on
     */
    public static function isHttps(array $server, bool $behindProxy): bool
    {
        $https = strtolower((string) ($server['HTTPS'] ?? ''));

        // SERVER_PORT is not used: on common Apache setups it follows the Host header the client sent
        if ($https !== '' && $https !== 'off' && $https !== '0') {
            return true;
        }

        return $behindProxy && strtolower(trim((string) ($server['HTTP_X_FORWARDED_PROTO'] ?? ''), " \f\n\r\t\v\0")) === 'https';
    }

    /**
     * The client address.
     *
     * Behind a proxy this is the last address in X-Forwarded-For: the one the site's own proxy added. Addresses
     * further left were sent by the client and can be invented.
     *
     * @param  array<string, mixed>  $server
     *
     * @return array{ip: string, forwarded: bool}
     */
    public static function clientIp(array $server, bool $behindProxy): array
    {
        $remote = self::validIp((string) ($server['REMOTE_ADDR'] ?? ''));

        if ($behindProxy) {
            $list = array_filter(array_map('trim', explode(',', (string) ($server['HTTP_X_FORWARDED_FOR'] ?? ''))), static fn ($v) => $v !== '');
            $last = $list ? self::validIp((string) end($list)) : '';

            if ($last !== '') {
                return ['ip' => $last, 'forwarded' => true];
            }
        }

        return ['ip' => $remote, 'forwarded' => false];
    }

    /**
     * A clean IPv4 or IPv6 address, or an empty string.
     */
    public static function validIp(string $ip): string
    {
        $ip = trim($ip, " \f\n\r\t\v\0");

        // "[::1]:1234" and "1.2.3.4:1234"
        if (preg_match('/^\[([0-9a-fA-F:.]+)\](:\d+)?$/', $ip, $m)) {
            $ip = $m[1];
        } elseif (preg_match('/^(\d{1,3}(\.\d{1,3}){3}):\d+$/', $ip, $m)) {
            $ip = $m[1];
        }

        $packed = @inet_pton($ip);

        return $packed === false ? '' : (string) inet_ntop($packed);
    }
}
