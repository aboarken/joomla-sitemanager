<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

/**
 * Package installation script: checks requirements and enables the package plugins.
 */
return new class () implements InstallerScriptInterface {
    // No property types: the script must still parse on the old PHP versions it is there to refuse
    /** @var string */
    private $minimumPhp = '8.1.0';

    /** @var string */
    private $minimumJoomla = '4.4.13';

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
        return true;
    }

    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type === 'uninstall') {
            return true;
        }

        if (version_compare(PHP_VERSION, $this->minimumPhp, '<')) {
            Factory::getApplication()->enqueueMessage(Text::sprintf('PKG_SITEMANAGER_PHP_TOO_OLD', $this->minimumPhp), 'error');

            return false;
        }

        // Joomla 4.4.0 to 4.4.12 and 5.0.0 to 5.1.3 lack a database method this package uses everywhere
        $tooOld = version_compare(JVERSION, '5.0.0', '>=') && version_compare(JVERSION, '5.1.4', '<') ? '5.1.4' : null;

        if ($tooOld !== null) {
            Factory::getApplication()->enqueueMessage(Text::sprintf('PKG_SITEMANAGER_JOOMLA_TOO_OLD', $tooOld), 'error');

            return false;
        }

        if (version_compare(JVERSION, $this->minimumJoomla, '<')) {
            Factory::getApplication()->enqueueMessage(Text::sprintf('PKG_SITEMANAGER_JOOMLA_TOO_OLD', $this->minimumJoomla), 'error');

            return false;
        }

        return true;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        /** @var DatabaseInterface $db */
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        // The privacy plugin came with 1.7.0: an update that brings it switches it on once (it only answers Joomla's
        // own privacy requests). Switched off by hand later, it stays off.
        try {
            $seen = (int) $db->setQuery(
                $db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__sitemanager_state'))->where($db->quoteName('name') . ' = ' . $db->quote('privacy_plugin'))
            )->loadResult();

            if ($seen === 0) {
                $db->setQuery(
                    $db->createQuery()->update($db->quoteName('#__extensions'))->set($db->quoteName('enabled') . ' = 1')
                        ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))->where($db->quoteName('folder') . ' = ' . $db->quote('privacy'))
                        ->where($db->quoteName('element') . ' = ' . $db->quote('sitemanager'))
                )->execute();
                $db->insertObject('#__sitemanager_state', (object) ['name' => 'privacy_plugin', 'value' => '1', 'modified' => gmdate('Y-m-d H:i:s')]);
            }
        } catch (\Throwable) {
            // The plugin can be enabled by hand in System > Plugins
        }

        if ($type !== 'install' && $type !== 'discover_install') {
            return true;
        }

        // Enable our own plugins. This does not open anything: the master switch stays OFF.
        foreach (['webservices', 'system'] as $folder) {
            $query = $db->createQuery()
                ->update($db->quoteName('#__extensions'))
                ->set($db->quoteName('enabled') . ' = 1')
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('folder') . ' = :folder')
                ->where($db->quoteName('element') . ' = ' . $db->quote('sitemanager'))
                ->bind(':folder', $folder);
            $db->setQuery($query)->execute();
        }

        Factory::getApplication()->enqueueMessage(Text::_('PKG_SITEMANAGER_INSTALLED'), 'message');

        return true;
    }
};
