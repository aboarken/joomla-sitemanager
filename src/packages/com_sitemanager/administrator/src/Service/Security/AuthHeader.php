<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Security;

\defined('_JEXEC') or die;

use Joomla\Input\Input;

/**
 * Reads the API token from the request, the same way Joomla's token plugin does.
 *
 * Apache with mod_php does not put the Authorization header in $_SERVER unless the site's .htaccess passes it on,
 * so the request headers are read directly as well.
 */
final class AuthHeader
{
    public static function token(Input $server): string
    {
        $auth = self::authorization($server);

        if (preg_match('/^Bearer\s+(\S+)$/i', $auth, $m)) {
            return $m[1];
        }

        return trim((string) $server->get('HTTP_X_JOOMLA_TOKEN', '', 'string'), " \f\n\r\t\v\0") ?: self::header('x-joomla-token');
    }

    /**
     * Whether a token is the API token of this user, checked as Joomla's token plugin does.
     *
     * Joomla tries every "API Authentication" plugin. With "Basic Auth" enabled it would also accept a username and
     * password, next to a token that means nothing: this tells the two apart.
     *
     * @param  string  $seed    The user's stored token seed (joomlatoken.token)
     * @param  string  $secret  The site's secret
     */
    public static function belongsTo(string $token, int $userId, string $seed, string $secret): bool
    {
        $parts = explode(':', (string) base64_decode($token), 3);
        $seed  = (string) base64_decode($seed);

        if (\count($parts) !== 3 || !\in_array($parts[0], ['sha256', 'sha512'], true) || (int) $parts[1] !== $userId || $userId < 1 || $seed === '' || $secret === '') {
            return false;
        }

        return hash_equals(hash_hmac($parts[0], $seed, $secret), $parts[2]);
    }

    public static function present(Input $server): bool
    {
        return self::token($server) !== '' || self::authorization($server) !== '';
    }

    private static function authorization(Input $server): string
    {
        foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $key) {
            $value = trim((string) $server->get($key, '', 'string'), " \f\n\r\t\v\0");

            if ($value !== '') {
                return $value;
            }
        }

        return self::header('authorization');
    }

    private static function header(string $name): string
    {
        if (!\function_exists('apache_request_headers')) {
            return '';
        }

        $headers = apache_request_headers();

        if (!\is_array($headers)) {
            return '';
        }

        $headers = array_change_key_case($headers, CASE_LOWER);

        return trim((string) ($headers[$name] ?? ''), " \f\n\r\t\v\0");
    }
}
