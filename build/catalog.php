<?php

/**
 * Developer tool: dumps every Site Manager action (REST endpoint + MCP tool) as JSON, for the documentation.
 *
 * Usage: php build/catalog.php /path/to/joomla > catalog.json   (Site Manager must be installed there)
 *
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

$root = rtrim($argv[1] ?? '', '/');

if ($root === '' || !is_file($root . '/configuration.php')) {
    fwrite(STDERR, "Usage: php build/catalog.php /path/to/joomla\n");
    exit(1);
}

\define('_JEXEC', 1);
\define('JPATH_BASE', $root);
require_once $root . '/includes/defines.php';
require_once JPATH_BASE . '/includes/framework.php';

$container = \Joomla\CMS\Factory::getContainer();
$container->alias('session', 'session.cli')
    ->alias('JSession', 'session.cli')
    ->alias(\Joomla\CMS\Session\Session::class, 'session.cli')
    ->alias(\Joomla\Session\Session::class, 'session.cli')
    ->alias(\Joomla\Session\SessionInterface::class, 'session.cli');
$app = $container->get(\Joomla\Console\Application::class);
\Joomla\CMS\Factory::$application = $app;

// Extension namespaces (normally registered by the application)
require_once JPATH_LIBRARIES . '/namespacemap.php';
(new \JNamespacePsr4Map())->load();

$out = [];

foreach (\Aboarken\Component\Sitemanager\Administrator\Service\Services::joomla()->catalog()->all() as $def) {
    $out[] = [
        'name'        => $def->name,
        'feature'     => $def->feature,
        'write'       => $def->write,
        'method'      => $def->method,
        'path'        => $def->path,
        'description' => $def->description,
        'params'      => $def->params,
        'required'    => $def->required,
        'destructive' => $def->destructive,
        'confirm'     => \is_bool($def->confirm) ? $def->confirm : 'depends',
        // The position the tool needs: read, write, modify (it deletes), or "write_or_modify" when that depends on
        // the parameters (a state change to "trashed", an SQL DELETE)
        'position'    => !$def->write ? 'read' : ($def->method === 'DELETE' || $def->deletes === true ? 'modify' : ($def->deletes instanceof \Closure || isset($def->params['state']) || $def->name === 'db_execute' ? 'write_or_modify' : 'write')),
    ];
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
