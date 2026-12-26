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
 * Matches client IP addresses against an allowlist of addresses and CIDR ranges (IPv4 and IPv6).
 */
final class IpMatcher
{
    /**
     * @param  list<string>  $allowlist  Empty list = every address allowed
     */
    public static function allowed(string $ip, array $allowlist): bool
    {
        if ($allowlist === []) {
            return true;
        }

        // An IPv4 address that arrives in its IPv6 spelling (::ffff:203.0.113.5) is compared as IPv4
        $bin = @inet_pton($ip);

        if ($bin !== false && \strlen($bin) === 16 && substr($bin, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
            $ip = (string) inet_ntop(substr($bin, 12));
        }

        foreach ($allowlist as $entry) {
            if (self::matches($ip, trim($entry, " \f\n\r\t\v\0"))) {
                return true;
            }
        }

        return false;
    }

    public static function matches(string $ip, string $entry): bool
    {
        $ipBin = @inet_pton($ip);

        if ($ipBin === false || $entry === '') {
            return false;
        }

        if (!str_contains($entry, '/')) {
            $entryBin = @inet_pton($entry);

            return $entryBin !== false && $entryBin === $ipBin;
        }

        [$net, $bits] = explode('/', $entry, 2);
        $netBin       = @inet_pton($net);

        if ($netBin === false || \strlen($netBin) !== \strlen($ipBin) || !ctype_digit($bits)) {
            return false;
        }

        $bits = (int) $bits;

        if ($bits > \strlen($ipBin) * 8) {
            return false;
        }

        $bytes = intdiv($bits, 8);
        $rest  = $bits % 8;

        if (strncmp($ipBin, $netBin, $bytes) !== 0) {
            return false;
        }

        if ($rest === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $rest)) & 0xFF;

        return (\ord($ipBin[$bytes]) & $mask) === (\ord($netBin[$bytes]) & $mask);
    }
}
