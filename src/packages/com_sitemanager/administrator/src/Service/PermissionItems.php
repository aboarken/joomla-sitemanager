<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Service\Actions\ConfigActions;
use Aboarken\Component\Sitemanager\Administrator\Service\Actions\SiteInfoActions;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\ConsoleCommands;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\CMS\Language\Text;

/**
 * The items every permission can be limited to, as shown on the Permissions screen: permission => [item => label].
 * The item keys are the ones the actions check (see Permissions::SCOPED).
 */
final class PermissionItems
{
    /** Folders of the site shown for PHP files and Whole-site file access, this many levels deep */
    private const DEPTH = 2;

    /** Folders never offered (Site Manager's own or rebuilt by Joomla) */
    private const SKIP_FOLDERS = ['.git', 'node_modules'];

    public function __construct(private readonly Services $services)
    {
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function all(): array
    {
        $out = [];

        foreach (array_keys(Permissions::SCOPED) as $permission) {
            try {
                $out[$permission] = $this->for($permission);
            } catch (\Throwable) {
                $out[$permission] = [];
            }
        }

        return $out;
    }

    /**
     * @return array<string, string>
     */
    public function for(string $permission): array
    {
        return match (Permissions::kind($permission)) {
            'actions'    => $this->actions($permission),
            'sections'   => $this->labelled(SiteInfoActions::SECTIONS, 'COM_SITEMANAGER_SECTION_'),
            'caches'     => $this->labelled(['site', 'administrator', 'page_builders'], 'COM_SITEMANAGER_CACHE_'),
            'folders'    => array_map(static fn ($a) => (string) $a['label'], $this->services->areas()->all(false)),
            'templates'  => $this->templates(),
            'content'    => $this->content(),
            'menus'      => $this->menus(),
            'positions'  => $this->positions(),
            'builders'   => $this->builders(),
            'extensions' => $this->extensions(),
            'languages'  => $this->languages(),
            'tasks'      => $this->tasks(),
            'groups'     => $this->groups(),
            'settings'   => $this->labelled(array_merge(array_keys(ConfigActions::GROUPS), ['server']), 'COM_SITEMANAGER_CONFIG_GROUP_'),
            'paths'      => $this->paths(),
            'tables'     => $this->tables(),
            'commands'   => $this->commands(),
            default      => [],
        };
    }

    // ------------------------------------------------------------------ kinds

    /**
     * The tools of a permission, e.g. "health_check".
     *
     * @return array<string, string>
     */
    /**
     * The actions (tools) of a permission, for "Allowed actions".
     *
     * @return array<string, string>  tool name => label
     */
    public function actionsOf(string $permission): array
    {
        return $this->actions($permission);
    }

    private function actions(string $permission): array
    {
        $out = [];

        foreach ($this->services->catalog()->byFeature()[$permission] ?? [] as $def) {
            $text = Text::_('COM_SITEMANAGER_TOOL_' . strtoupper($def->name));
            $text = $text === 'COM_SITEMANAGER_TOOL_' . strtoupper($def->name) ? $def->description : $text;
            $out[$def->name] = $def->name . ($def->write ? ' ✎' : '') . ' — ' . self::short($text);
        }

        return $out;
    }

    /**
     * @param  list<string>  $keys
     *
     * @return array<string, string>
     */
    private function labelled(array $keys, string $prefix): array
    {
        $out = [];

        foreach ($keys as $key) {
            $out[$key] = Text::_($prefix . strtoupper($key));
        }

        return $out;
    }

    /**
     * @return array<string, string>
     */
    private function templates(): array
    {
        $out = [];

        foreach ($this->extensionRows("type = 'template'") as $r) {
            $out[strtolower((string) $r['element'])] = $this->extensionName($r) . ' (' . ((int) $r['client_id'] === 1 ? 'administrator' : 'site') . ')';
        }

        return $out;
    }

    /**
     * Tags, custom fields, workflows, then every category (of every component) with its path.
     *
     * @return array<string, string>
     */
    private function content(): array
    {
        $out = [
            'tags'      => Text::_('COM_SITEMANAGER_SCOPE_CONTENT_TAGS'),
            'fields'    => Text::_('COM_SITEMANAGER_SCOPE_CONTENT_FIELDS'),
            'workflows' => Text::_('COM_SITEMANAGER_SCOPE_CONTENT_WORKFLOWS'),
        ];
        $db   = $this->services->db();
        $rows = $db->setQuery(
            $db->createQuery()->select($db->quoteName(['id', 'title', 'extension', 'level']))->from($db->quoteName('#__categories'))
                ->where($db->quoteName('id') . ' > 1')->where($db->quoteName('published') . ' <> -2')
                ->order($db->quoteName(['extension', 'lft']))
        )->loadAssocList();

        foreach ($rows as $r) {
            $out['cat:' . $r['id']] = Text::sprintf(
                'COM_SITEMANAGER_SCOPE_CATEGORY',
                (string) $r['extension'],
                str_repeat('— ', max(0, (int) $r['level'] - 1)) . $r['title']
            );
        }

        return $out;
    }

    /**
     * @return array<string, string>
     */
    private function menus(): array
    {
        $db   = $this->services->db();
        $rows = $db->setQuery(
            $db->createQuery()->select($db->quoteName(['menutype', 'title', 'client_id']))->from($db->quoteName('#__menu_types'))
                ->order($db->quoteName(['client_id', 'title']))
        )->loadAssocList();
        $out = [];

        foreach ($rows as $r) {
            $out[strtolower((string) $r['menutype'])] = $r['title'] . ' (' . $r['menutype'] . ((int) $r['client_id'] === 1 ? ', administrator' : '') . ')';
        }

        return $out;
    }

    /**
     * Positions declared by the installed templates and positions modules use, per client.
     *
     * @return array<string, string>
     */
    private function positions(): array
    {
        $found = [];
        $root  = $this->services->root();

        foreach ($this->extensionRows("type = 'template'") as $r) {
            $client = (int) $r['client_id'] === 1 ? 'administrator' : 'site';
            $xml    = $root . ($client === 'administrator' ? '/administrator' : '') . '/templates/' . $r['element'] . '/templateDetails.xml';

            if (is_file($xml) && ($doc = @simplexml_load_file($xml)) && isset($doc->positions)) {
                foreach ($doc->positions->position as $p) {
                    $found[$client][strtolower(trim((string) $p, " \f\n\r\t\v\0"))] = true;
                }
            }
        }

        $db = $this->services->db();

        foreach ($db->setQuery($db->createQuery()->select('DISTINCT ' . $db->quoteName('client_id') . ', ' . $db->quoteName('position'))->from($db->quoteName('#__modules')))->loadAssocList() as $r) {
            $found[(int) $r['client_id'] === 1 ? 'administrator' : 'site'][strtolower(trim((string) $r['position'], " \f\n\r\t\v\0"))] = true;
        }

        $out = [];

        foreach (['site', 'administrator'] as $client) {
            $names = array_keys($found[$client] ?? []);
            sort($names);

            foreach ($names as $name) {
                $out[$client . ':' . $name] = Text::_('COM_SITEMANAGER_CLIENT_' . strtoupper($client)) . ': '
                    . ($name === '' ? Text::_('COM_SITEMANAGER_SCOPE_NO_POSITION') : $name);
            }
        }

        return $out;
    }

    /**
     * @return array<string, string>
     */
    private function builders(): array
    {
        $out = [];

        foreach ($this->services->pageBuilders()->detected() as $adapter) {
            $out[$adapter->id()] = $adapter->name();
        }

        return $out;
    }

    /**
     * @return array<string, string>
     */
    private function extensions(): array
    {
        $out = [];

        foreach ($this->extensionRows() as $r) {
            $out[(string) $r['extension_id']] = $this->extensionName($r) . ' — ' . $r['type'] . ($r['folder'] !== '' ? ' ' . $r['folder'] : '') . ' (' . $r['element'] . ')';
        }

        return $out;
    }

    /**
     * Installed languages per client: "site:en-gb".
     *
     * @return array<string, string>
     */
    private function languages(): array
    {
        $out = [];

        foreach ($this->extensionRows("type = 'language'") as $r) {
            $client = (int) $r['client_id'] === 1 ? 'administrator' : 'site';
            $out[$client . ':' . strtolower((string) $r['element'])] = $r['element'] . ' — ' . $this->extensionName($r) . ' (' . $client . ')';
        }

        return $out;
    }

    /**
     * @return array<string, string>
     */
    private function tasks(): array
    {
        $db   = $this->services->db();
        $rows = $db->setQuery(
            $db->createQuery()->select($db->quoteName(['id', 'title', 'type']))->from($db->quoteName('#__scheduler_tasks'))
                ->where($db->quoteName('state') . ' <> -2')->order($db->quoteName('title'))
        )->loadAssocList();
        $out = [];

        foreach ($rows as $r) {
            $out[(string) $r['id']] = $r['title'] . ' (' . $r['type'] . ')';
        }

        return $out;
    }

    /**
     * User groups, then access levels and user notes.
     *
     * @return array<string, string>
     */
    private function groups(): array
    {
        $out = [];

        foreach (UserGroupsHelper::getInstance()->getAll() as $g) {
            $out[(string) $g->id] = str_repeat('— ', max(0, (int) $g->level)) . $g->title;
        }

        $out['levels'] = Text::_('COM_SITEMANAGER_SCOPE_USERS_LEVELS');
        $out['notes']  = Text::_('COM_SITEMANAGER_SCOPE_USERS_NOTES');

        return $out;
    }

    /**
     * "/" (the files in the main folder) and the site's folders, DEPTH levels deep. A chosen folder includes
     * everything inside it. The backup folder and links are never offered.
     *
     * @return array<string, string>
     */
    private function paths(): array
    {
        $root   = $this->services->root();
        $out    = ['/' => Text::_('COM_SITEMANAGER_SCOPE_MAIN_FOLDER')];
        $walk   = function (string $rel, int $depth) use (&$walk, &$out, $root): void {
            $abs  = $root . ($rel === '' ? '' : '/' . $rel);
            $list = @scandir($abs) ?: [];

            foreach ($list as $name) {
                if ($name === '.' || $name === '..' || \in_array($name, self::SKIP_FOLDERS, true)) {
                    continue;
                }

                $child = ($rel === '' ? '' : $rel . '/') . $name;
                $path  = $root . '/' . $child;

                if (!is_dir($path) || is_link($path) || $this->services->files()->isBackupPath($path)) {
                    continue;
                }

                $out[$child] = $child . '/';

                if ($depth < self::DEPTH) {
                    $walk($child, $depth + 1);
                }

                if (\count($out) > 2000) {
                    return;
                }
            }
        };
        $walk('', 1);

        return $out;
    }

    /**
     * @return array<string, string>
     */
    private function tables(): array
    {
        $db     = $this->services->db();
        $prefix = $db->getPrefix();
        $out    = [];

        foreach ($db->getTableList() as $t) {
            $t = (string) $t;

            if ($prefix === '' || str_starts_with(strtolower($t), strtolower($prefix))) {
                $key       = strtolower('#__' . substr($t, \strlen($prefix)));
                $out[$key] = $key;
            }
        }

        return $out;
    }

    /**
     * The console commands ticked in the settings (only those can ever run).
     *
     * @return array<string, string>
     */
    private function commands(): array
    {
        $out = [];

        foreach ($this->services->settings()->consoleCommands() as $command) {
            if (ConsoleCommands::exists($command)) {
                $out[strtolower($command)] = $command . (ConsoleCommands::COMMANDS[$command]['write'] ? ' ✎' : '');
            }
        }

        return $out;
    }

    // ------------------------------------------------------------------ helpers

    /**
     * @return list<array<string, mixed>>
     */
    private function extensionRows(string $where = ''): array
    {
        $db    = $this->services->db();
        $query = $db->createQuery()
            ->select($db->quoteName(['extension_id', 'name', 'type', 'element', 'folder', 'client_id']))
            ->from($db->quoteName('#__extensions'))
            ->order($db->quoteName(['type', 'folder', 'element']));

        if ($where !== '') {
            $query->where($where);
        }

        return $db->setQuery($query)->loadAssocList();
    }

    /**
     * Extension names are language keys of the extension's own .sys.ini file.
     *
     * @param  array<string, mixed>  $r
     */
    private function extensionName(array $r): string
    {
        $name = Text::_((string) $r['name']);

        if ($name === $r['name'] && preg_match('/^[A-Z0-9_]+$/', (string) $r['name'])) {
            $element = strtolower((string) $r['element']);
            $file    = match ((string) $r['type']) {
                'plugin'   => 'plg_' . strtolower((string) $r['folder']) . '_' . $element,
                'template' => 'tpl_' . $element,
                default    => $element,
            };

            try {
                Factory::getApplication()->getLanguage()->load($file . '.sys', (int) $r['client_id'] === 1 || ($r['type'] !== 'template' && $r['type'] !== 'module') ? JPATH_ADMINISTRATOR : JPATH_SITE);
                $name = Text::_((string) $r['name']);
            } catch (\Throwable) {
            }
        }

        return $name;
    }

    private static function short(string $text): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? '', " \f\n\r\t\v\0");
        $cut  = strpos($text, '. ');

        return $cut !== false && $cut < 110 ? substr($text, 0, $cut + 1) : (mb_strlen($text) > 110 ? mb_substr($text, 0, 107) . '…' : $text);
    }
}
