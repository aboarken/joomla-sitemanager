<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;

/**
 * The address of the Site Manager API as shown to people.
 *
 * Joomla's API always answers at /api/index.php/v1/... The shorter /api/v1/... works only when the web server
 * rewrites it, which Joomla's .htaccess does on Apache. The short form is shown only when all of these hold:
 *  - "Use URL Rewriting" is on in the Global Configuration;
 *  - the site has a .htaccess file;
 *  - that file, in lines that are not comments, turns rewriting on and has Joomla's rule that sends /api/ requests
 *    of this site's folder to api/index.php.
 * Otherwise the long form is shown, which works on every server.
 */
final class ApiAddress
{
    /**
     * The REST base address, ending in a slash (the MCP endpoint is this plus "mcp").
     *
     * @param  string       $root        The site's address without a trailing slash, e.g. https://example.com/joomla
     * @param  bool         $sefRewrite  The Global Configuration setting "Use URL Rewriting"
     * @param  string|null  $htaccess    The content of the site's .htaccess, or null when there is none
     */
    public static function rest(string $root, bool $sefRewrite, ?string $htaccess): string
    {
        $root = rtrim($root, '/');
        $path = rtrim((string) parse_url($root, PHP_URL_PATH), '/');
        $short = $sefRewrite && $htaccess !== null && self::rewritesApi($path, $htaccess);

        return $root . ($short ? '/api/' : '/api/index.php/') . 'v1/sitemanager/';
    }

    /**
     * Whether a .htaccess sends this site's /api/ requests to api/index.php (comment lines are ignored).
     *
     * @param  string  $sitePath  The folder of the site in the address, without a trailing slash ('' at the root)
     */
    public static function rewritesApi(string $sitePath, string $htaccess): bool
    {
        $active = implode("\n", array_filter(
            array_map('trim', preg_split('/\R/', $htaccess) ?: []),
            static fn (string $line) => $line !== '' && $line[0] !== '#'
        ));

        return (bool) preg_match('/^RewriteEngine\s+On\b/mi', $active)
            && (bool) preg_match('#^RewriteCond\s+%\{REQUEST_URI\}\s+\^' . preg_quote($sitePath . '/api/', '#') . '\s#mi', $active . "\n")
            && (bool) preg_match('#^RewriteRule\s+\S+\s+/?api/index\.php\b#mi', $active);
    }
}
