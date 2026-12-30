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
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;

/**
 * Fetch a file from an address given by an API client. Every address on the way is checked (also the ones a server
 * redirects to), the connection goes to the address that was checked, the size is limited and the file gets a name
 * chosen here, never one the other server asks for.
 */
final class SafeDownload
{
    public const MAX_REDIRECTS = 3;

    /** @var callable|null fn(string $url, list<string> $ips, resource $out, int $max): array{status: int, location: ?string}  (for tests) */
    public static $transport = null;

    /**
     * @param  array{host?: string, port?: int|string, user?: string, pass?: string}  $proxy  Joomla's proxy settings, when one is used
     *
     * @return string  The path of the downloaded file
     */
    public static function toFile(string $url, string $dir, string $extension, int $maxBytes, array $proxy = []): string
    {
        $path = rtrim($dir, '/\\') . '/sitemanager_' . bin2hex(random_bytes(8)) . '.' . $extension;

        try {
            for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
                $ips = UrlGuard::publicIps($url);
                $out = fopen($path, 'wb');

                if ($out === false) {
                    throw new ApiException(500, 'write_failed', Lang::t('COM_SITEMANAGER_ERR_WRITE_FAILED'));
                }

                try {
                    $answer = self::$transport !== null ? (self::$transport)($url, $ips, $out, $maxBytes) : self::curl($url, $ips, $out, $maxBytes, $proxy);
                } finally {
                    fclose($out);
                }

                if ($answer['status'] >= 200 && $answer['status'] < 300) {
                    return $path;
                }

                if (!\in_array($answer['status'], [301, 302, 303, 307, 308], true) || !$answer['location']) {
                    break;
                }

                $url = self::follow($url, $answer['location']);
            }
        } catch (\Throwable $e) {
            @unlink($path);

            throw $e;
        }

        @unlink($path);

        throw new ApiException(422, 'download_failed', Lang::t('COM_SITEMANAGER_ERR_INSTALLER_DOWNLOAD'));
    }

    /**
     * The address a redirect points to: a full address, or a path on the same server.
     */
    public static function follow(string $from, string $location): string
    {
        $location = trim($location, " \f\n\r\t\v\0");

        if (preg_match('~^https?://~i', $location)) {
            return $location;
        }

        $p = parse_url($from);

        if (!str_starts_with($location, '/') || str_starts_with($location, '//') || !\is_array($p) || empty($p['host'])) {
            throw new ApiException(422, 'download_failed', Lang::t('COM_SITEMANAGER_ERR_INSTALLER_DOWNLOAD'));
        }

        return strtolower((string) ($p['scheme'] ?? 'https')) . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '') . $location;
    }

    /**
     * @param  list<string>  $ips
     * @param  resource      $out
     *
     * @return array{status: int, location: ?string}
     */
    private static function curl(string $url, array $ips, $out, int $maxBytes, array $proxy): array
    {
        if (!\function_exists('curl_init')) {
            throw new ApiException(422, 'download_failed', Lang::t('COM_SITEMANAGER_ERR_INSTALLER_DOWNLOAD'));
        }

        $parts    = (array) parse_url($url);
        $host     = trim((string) ($parts['host'] ?? ''), '[]');
        $port     = (int) ($parts['port'] ?? (strtolower((string) ($parts['scheme'] ?? '')) === 'http' ? 80 : 443));
        $location = null;
        $size     = 0;
        $ch       = curl_init($url);
        $options  = [
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 120,
            CURLOPT_USERAGENT      => 'Joomla Site Manager',
            CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$location): int {
                if (stripos($line, 'Location:') === 0) {
                    $location = trim(substr($line, 9), " \f\n\r\t\v\0");
                }

                return \strlen($line);
            },
            // Stop as soon as the limit is passed: a short count ends the transfer
            CURLOPT_WRITEFUNCTION  => static function ($ch, string $data) use ($out, &$size, $maxBytes): int {
                $size += \strlen($data);

                return $size > $maxBytes ? 0 : (int) fwrite($out, $data);
            },
        ];

        // Connect to the address that was checked, not to whatever the name points to a moment later
        if (@inet_pton($host) === false) {
            $options[CURLOPT_RESOLVE] = [$host . ':' . $port . ':' . implode(',', $ips)];
        }

        if (!empty($proxy['host'])) {
            $options[CURLOPT_PROXY] = $proxy['host'] . (!empty($proxy['port']) ? ':' . $proxy['port'] : '');

            if (!empty($proxy['user'])) {
                $options[CURLOPT_PROXYUSERPWD] = $proxy['user'] . ':' . ($proxy['pass'] ?? '');
            }
        }

        curl_setopt_array($ch, $options);
        $ok     = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        if ($size > $maxBytes) {
            throw new ApiException(413, 'too_large', Lang::t('COM_SITEMANAGER_ERR_INSTALLER_TOO_LARGE', (int) ceil($maxBytes / 1048576)));
        }

        return ['status' => $ok === false ? 0 : $status, 'location' => $location];
    }

    /**
     * The download address in an update file (the XML of an update server) for this Joomla and PHP version: of the
     * updates that fit, the one with the highest version.
     */
    public static function downloadFromUpdateXml(string $xml, string $joomla, string $php): ?string
    {
        $prev = libxml_use_internal_errors(true);
        $sx   = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET);
        libxml_use_internal_errors($prev);

        if (!$sx instanceof \SimpleXMLElement || $sx->getName() !== 'updates') {
            return null;
        }

        $best = null;

        foreach ($sx->update as $u) {
            $platform = (string) ($u->targetplatform['version'] ?? '');
            $url      = trim((string) ($u->downloads->downloadurl[0] ?? ''), " \f\n\r\t\v\0");

            if (
                $url === '' || ($platform !== '' && @preg_match('/^' . str_replace('/', '\/', $platform) . '/', $joomla) !== 1)
                || ((string) $u->php_minimum !== '' && version_compare($php, (string) $u->php_minimum, '<'))
            ) {
                continue;
            }

            if ($best === null || version_compare((string) $u->version, $best[0], '>')) {
                $best = [(string) $u->version, $url];
            }
        }

        return $best[1] ?? null;
    }
}
