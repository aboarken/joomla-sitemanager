<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Filesystem\Folder;

/**
 * Component installation script. On uninstall the backups folder is removed unless the setting
 * "Keep backups when uninstalling" is on (default).
 */
return new class () implements InstallerScriptInterface {
    public function install(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function update(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function uninstall(InstallerAdapter $adapter): bool
    {
        try {
            $params = ComponentHelper::getParams('com_sitemanager');
            $keep   = (bool) $params->get('keep_backups_on_uninstall', 1);
            $secret = (string) Factory::getApplication()->get('secret');
            $suffix = substr(hash('sha256', 'sitemanager-backups' . $secret), 0, 12);
            $root   = rtrim(str_replace('\\', '/', (string) (realpath(JPATH_ROOT) ?: JPATH_ROOT)), '/');
            $name   = 'sitemanager-backups-' . $suffix;
            $dirs   = [\dirname($root) . '/sitemanager', \dirname($root) . '/' . $name, $root . '/administrator/' . $name];
            // The folder typed in the settings of earlier versions
            $custom = rtrim(str_replace('\\', '/', trim((string) $params->get('backup_path', ''))), '/');

            if ($custom !== '' && !preg_match('#(^|/)\.\.(/|$)#', $custom)) {
                $custom = preg_match('#^(/|[A-Za-z]:/)#', $custom) ? $custom : $root . '/' . ltrim($custom, '/');
                $dirs[] = $custom . '/' . $name;
                $dirs[] = $custom;
            }

            foreach (array_unique($dirs) as $dir) {
                $real = realpath($dir);

                if ($real === false || !is_dir($real)) {
                    continue;
                }

                $real = rtrim(str_replace('\\', '/', $real), '/');

                // Only folders that Site Manager made for its backups: they carry its marker or its own
                // protection file. Never the site folder, a folder above it, or a folder with another purpose.
                $ours = is_file($real . '/.sitemanager-backups')
                    || (is_file($real . '/.htaccess') && str_contains((string) @file_get_contents($real . '/.htaccess', false, null, 0, 200), 'Site Manager backups'));
                $inside = str_starts_with($real . '/', $root . '/');

                if (!$ours || $real === $root || str_starts_with($root . '/', $real . '/')
                    || ($inside && basename($real) !== $name && stripos(basename($real), 'backup') === false)) {
                    continue;
                }

                if ($keep) {
                    Factory::getApplication()->enqueueMessage(Text::sprintf('COM_SITEMANAGER_UNINSTALL_BACKUPS_KEPT', basename($real)), 'notice');
                } else {
                    Folder::delete($real);
                }
            }

            // The emergency stop file belongs to this package
            if (is_file($root . '/sitemanager.stop')) {
                @unlink($root . '/sitemanager.stop');
            }
        } catch (\Throwable) {
        }

        return true;
    }

    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type === 'install') {
            /** @var DatabaseInterface $db */
            $db = Factory::getContainer()->get(DatabaseInterface::class);

            // Master switch OFF after installation
            foreach (['master' => '0', 'master_until' => '0', 'stopped' => '0'] as $name => $value) {
                $exists = (int) $db->setQuery(
                    $db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__sitemanager_state'))
                        ->where($db->quoteName('name') . ' = ' . $db->quote($name))
                )->loadResult();

                if (!$exists) {
                    $row = (object) ['name' => $name, 'value' => $value, 'modified' => gmdate('Y-m-d H:i:s')];
                    $db->insertObject('#__sitemanager_state', $row);
                }
            }
        }

        return true;
    }
};
