<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Router for PHP's built-in web server: sends /api and /administrator to Joomla's entry files.
 * The site folder comes from the environment (SM_ROOT). Used by the integration tests only.
 */

$root = rtrim((string) getenv('SM_ROOT'), '/');
$path = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (is_file($root . $path) && !str_ends_with($path, '.php')) {
    return false;
}

foreach (['/api' => '/api/index.php', '/administrator' => '/administrator/index.php', '' => '/index.php'] as $prefix => $script) {
    if ($prefix === '' || $path === $prefix || str_starts_with($path, $prefix . '/')) {
        $_SERVER['SCRIPT_NAME']     = $script;
        $_SERVER['PHP_SELF']        = $script . (str_starts_with($path, $script) ? substr($path, strlen($script)) : '');
        $_SERVER['SCRIPT_FILENAME'] = $root . $script;
        chdir(dirname($root . $script));

        require $root . $script;

        return true;
    }
}
