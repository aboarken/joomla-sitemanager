<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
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
        $this->closeAssistantAccount();

        try {
            $params = ComponentHelper::getParams('com_sitemanager');
            $keep   = (bool) $params->get('keep_backups_on_uninstall', 1);
            $secret = (string) Factory::getApplication()->get('secret');
            $suffix = substr(hash('sha256', 'sitemanager-backups' . $secret), 0, 12);
            $root   = rtrim(str_replace('\\', '/', (string) (realpath(JPATH_ROOT) ?: JPATH_ROOT)), '/');
            $name   = 'sitemanager-backups-' . $suffix;
            $dirs   = [\dirname($root) . '/sitemanager', \dirname($root) . '/' . $name, $root . '/administrator/' . $name];
            // The folder typed in the settings of earlier versions
            $custom = rtrim(str_replace('\\', '/', trim((string) $params->get('backup_path', ''), " \f\n\r\t\v\0")), '/');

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

                if (
                    !$ours || $real === $root || str_starts_with($root . '/', $real . '/')
                    || ($inside && basename($real) !== $name && stripos(basename($real), 'backup') === false)
                ) {
                    continue;
                }

                if ($keep) {
                    // Say where it is, how large, and what it holds: full-site backups carry the whole database
                    $bytes = 0;

                    try {
                        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($real, \FilesystemIterator::SKIP_DOTS)) as $file) {
                            $bytes += $file->isFile() ? $file->getSize() : 0;
                        }
                    } catch (\Throwable) {
                        // The size stays unknown
                    }

                    Factory::getApplication()->enqueueMessage(Text::sprintf('COM_SITEMANAGER_UNINSTALL_BACKUPS_KEPT', $real, number_format($bytes / 1048576, 1)), 'warning');
                } else {
                    // Another site next to this one can use the same folder: only this site's files are deleted
                    // (the ones in its list of backups, and the ones that carry its tag). The folder goes when
                    // nothing else is left in it.
                    $tag   = substr(hash('sha256', 'sitemanager-site' . $secret . $root), 0, 8);
                    $files = [];

                    try {
                        $db    = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
                        $files = (array) $db->setQuery('SELECT ' . $db->quoteName('file') . ' FROM ' . $db->quoteName('#__sitemanager_backups'))->loadColumn();
                    } catch (\Throwable) {
                        // The table is gone already: the tagged files are still found
                    }

                    foreach ($files as $file) {
                        $path = $real . '/' . ltrim(str_replace('\\', '/', (string) $file), '/');

                        if (!preg_match('#(^|/)\.\.(/|$)#', (string) $file) && is_file($path) && !is_link($path)) {
                            @unlink($path);
                        }
                    }

                    $left = 0;

                    foreach (glob($real . '/[0-9][0-9][0-9][0-9]-[0-9][0-9]', GLOB_ONLYDIR) ?: [] as $month) {
                        foreach (array_diff((array) @scandir($month), ['.', '..']) as $entry) {
                            $path = $month . '/' . $entry;

                            if (preg_match('/-' . $tag . '\.(bak|zip|json|jsonl)\z/', (string) $entry) === 1 && is_file($path) && !is_link($path)) {
                                @unlink($path);
                            } elseif (!\in_array($entry, ['.htaccess', 'index.html', 'web.config'], true)) {
                                $left++;
                            }
                        }
                    }

                    $other = array_diff((array) @scandir($real), ['.', '..', '.htaccess', 'index.html', 'web.config', '.sitemanager-backups']);
                    $other = array_filter($other, static fn ($entry): bool => preg_match('/^\d{4}-\d{2}\z/', (string) $entry) !== 1);

                    if ($left === 0 && !$other) {
                        Folder::delete($real);
                    } else {
                        Factory::getApplication()->enqueueMessage(Text::sprintf('COM_SITEMANAGER_UNINSTALL_BACKUPS_SHARED', $real), 'warning');
                    }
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

    /**
     * The account that "Set up the AI assistant account" made keeps a working API token after the uninstall, and on
     * Joomla versions that do not check a per-component permission on their web services, that token would then
     * reach Joomla's own API: nothing of Site Manager is left to stop it. So the account is blocked, its token is
     * removed and its group loses the web services login. The user and the group themselves are kept: an
     * installation that follows takes them over again.
     */
    private function closeAssistantAccount(): void
    {
        try {
            /** @var DatabaseInterface $db */
            $db    = Factory::getContainer()->get(DatabaseInterface::class);
            $state = $db->setQuery(
                $db->createQuery()->select($db->quoteName(['name', 'value']))->from($db->quoteName('#__sitemanager_state'))
                    ->where($db->quoteName('name') . ' IN (' . $db->quote('assistant_user') . ', ' . $db->quote('assistant_group') . ')')
            )->loadAssocList('name', 'value');
            $user  = (int) ($state['assistant_user'] ?? 0);
            $group = (int) ($state['assistant_group'] ?? 0);

            if ($user > 0) {
                $name = (string) $db->setQuery(
                    $db->createQuery()->select($db->quoteName('username'))->from($db->quoteName('#__users'))
                        ->where($db->quoteName('id') . ' = ' . $user)
                )->loadResult();

                if ($name !== '') {
                    $db->setQuery(
                        $db->createQuery()->update($db->quoteName('#__users'))->set($db->quoteName('block') . ' = 1')
                            ->where($db->quoteName('id') . ' = ' . $user)
                    )->execute();
                    $db->setQuery(
                        $db->createQuery()->delete($db->quoteName('#__user_profiles'))
                            ->where($db->quoteName('user_id') . ' = ' . $user)
                            ->where($db->quoteName('profile_key') . ' LIKE ' . $db->quote('joomlatoken.%'))
                    )->execute();
                    Factory::getApplication()->enqueueMessage(Text::sprintf('COM_SITEMANAGER_UNINSTALL_ASSISTANT_CLOSED', $name), 'notice');
                }
            }

            if ($group > 0) {
                $rules = json_decode((string) $db->setQuery(
                    $db->createQuery()->select($db->quoteName('rules'))->from($db->quoteName('#__assets'))
                        ->where($db->quoteName('id') . ' = 1')
                )->loadResult(), true);

                if (\is_array($rules) && isset($rules['core.login.api'][(string) $group])) {
                    unset($rules['core.login.api'][(string) $group]);
                    $json = json_encode($rules);
                    $db->setQuery(
                        $db->createQuery()->update($db->quoteName('#__assets'))->set($db->quoteName('rules') . ' = :rules')
                            ->where($db->quoteName('id') . ' = 1')->bind(':rules', $json)
                    )->execute();
                }
            }
        } catch (\Throwable) {
            // No account was set up, or the tables are already gone
        }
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

        $this->moveAssistantGroup();

        return true;
    }

    /**
     * Versions before 1.4.0 put the user group "AI Assistant" under Manager. It belongs directly under Public: what
     * the assistant may do comes from Site Manager, not from Joomla's groups. An update never fails because of this;
     * the Connect screen shows it when the group could not be moved.
     */
    private function moveAssistantGroup(): void
    {
        try {
            $app = Factory::getApplication();
            \JLoader::registerNamespace('Aboarken\\Component\\Sitemanager\\Administrator', JPATH_ADMINISTRATOR . '/components/com_sitemanager/src', false, false);

            $class = 'Aboarken\\Component\\Sitemanager\\Administrator\\Admin\\AssistantAccount';

            // Site Manager's own screens may have loaded the earlier version's class in this request
            if (!class_exists($class) || !method_exists($class, 'migrate')) {
                return;
            }

            $db    = Factory::getContainer()->get(DatabaseInterface::class);
            $state = new \Aboarken\Component\Sitemanager\Administrator\Service\StateStore($db, JPATH_ROOT . '/sitemanager.stop');
            $done  = (new $class($db, $state))->migrate();

            if ($done['group'] === null) {
                return;
            }

            $user = $app->getIdentity();
            $row  = (object) [
                'created' => gmdate('Y-m-d H:i:s'), 'user_id' => (int) ($user->id ?? 0), 'username' => (string) ($user->username ?? ''),
                'transport' => 'admin', 'feature' => 'system', 'action' => $done['moved'] ? 'assistant_group_moved' : 'assistant_access_restored',
                'target' => 'group #' . $done['group'] . ($done['moved'] ? ', from Manager to Public (update)' : '')
                    . ($done['kept'] ? ', set on the group: ' . implode(', ', $done['kept']) : ''), 'result' => 'ok', 'status' => 200,
            ];
            $db->insertObject('#__sitemanager_log', $row);

            Factory::getLanguage()->load('com_sitemanager.sys', JPATH_ADMINISTRATOR . '/components/com_sitemanager', null, true);
            $app->enqueueMessage(Text::_($done['moved'] ? 'COM_SITEMANAGER_UPDATE_ASSISTANT_MOVED' : 'COM_SITEMANAGER_UPDATE_ASSISTANT_RESTORED'), 'message');
        } catch (\Throwable) {
            // Not moved: the assistant works as before, and Connect offers "Complete the setup"
        }
    }
};
