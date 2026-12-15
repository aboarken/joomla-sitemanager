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
 * The addresses of the Site Manager API.
 *
 * They always contain index.php: that form works on every server, with or without URL rewriting, and a firewall in
 * front of the site is less likely to redirect it than the short form (/api/v1/...), which depends on the site's
 * .htaccess. Until 0.9.0 the short form was shown when "Use URL Rewriting" was on and the .htaccess rewrote /api/.
 */
final class ApiAddress
{
    /**
     * The REST base address, ending in a slash (the MCP endpoint is this plus "mcp").
     *
     * @param  string  $root  The site's address, e.g. https://example.com/joomla
     */
    public static function rest(string $root): string
    {
        return rtrim($root, '/') . '/api/index.php/v1/sitemanager/';
    }
}
