<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Bootstrap for the unit tests. No Joomla installation is needed: only the service layer is tested, with an
 * in-memory SQLite database and temporary folders.
 */

declare(strict_types=1);

\define('_JEXEC', 1);

$tmpRoot = sys_get_temp_dir() . '/sm-tests-' . getmypid();
@mkdir($tmpRoot . '/site', 0777, true);

\define('JPATH_ROOT', $tmpRoot . '/site');
\define('JPATH_BASE', JPATH_ROOT);
\define('JPATH_SITE', JPATH_ROOT);
\define('JPATH_ADMINISTRATOR', JPATH_ROOT . '/administrator');
\define('JPATH_API', JPATH_ROOT . '/api');
\define('JPATH_PLUGINS', JPATH_ROOT . '/plugins');
\define('SM_TEST_TMP', $tmpRoot);

require \dirname(__DIR__) . '/vendor/autoload.php';

register_shutdown_function(static function () use ($tmpRoot): void {
    \Aboarken\Component\Sitemanager\Tests\Support\Fs::remove($tmpRoot);
});
