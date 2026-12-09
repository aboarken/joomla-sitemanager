<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\View\Features;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\View\SitemanagerView;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Permissions per user group: every Joomla user group is listed; the selected group's permissions are shown with
 * their position (Off / Read only / Read and write) and, where possible, the items they are limited to.
 */
class HtmlView extends SitemanagerView
{
    protected string $titleKey = 'FEATURES';

    /** @var list<array{id: int, title: string, level: int, on: int, critical: bool}> */
    public array $groups = [];

    /** The user group whose permissions are shown */
    public int $group = 0;

    /** @var array<string, array{mode: int, scope: ?list<string>}> */
    public array $permissions = [];

    /**
     * Items a scoped permission can be limited to: permission => [item key => label].
     *
     * @var array<string, array<string, string>>
     */
    public array $items = [];

    public array $builders = [];

    protected function prepare(): void
    {
        $perms = $this->services->permissions();

        foreach (UserGroupsHelper::getInstance()->getAll() as $g) {
            $own = $perms->forGroup((int) $g->id);
            $on  = array_filter($own, static fn ($p) => $p['mode'] > Features::OFF);

            $this->groups[] = [
                'id'       => (int) $g->id,
                'title'    => (string) $g->title,
                'level'    => (int) $g->level,
                'on'       => \count($on),
                'critical' => (bool) array_filter(array_keys($on), [Features::class, 'isCritical']),
            ];
        }

        $ids         = array_column($this->groups, 'id');
        $asked       = Factory::getApplication()->getInput()->getInt('group', 0);
        $this->group = \in_array($asked, $ids, true) ? $asked : (\in_array(8, $ids, true) ? 8 : (int) ($ids[0] ?? 0));

        $this->permissions = $perms->forGroup($this->group);
        $this->items       = $this->scopeItems();
        $this->builders    = array_keys($this->services->pageBuilders()->detected());
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function scopeItems(): array
    {
        $db  = $this->services->db();
        $out = ['files' => [], 'templates' => [], 'extensions' => [], 'database' => []];

        foreach ($this->services->areas()->all(false) as $id => $area) {
            $out['files'][$id] = $area['label'];
        }

        $rows = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['extension_id', 'name', 'type', 'element', 'folder', 'client_id']))
                ->from($db->quoteName('#__extensions'))
                ->order($db->quoteName(['type', 'folder', 'element']))
        )->loadAssocList();

        $lang = Factory::getApplication()->getLanguage();

        foreach ($rows as $r) {
            $client = (int) $r['client_id'] === 1 ? 'administrator' : 'site';
            $name   = Text::_((string) $r['name']);

            // Extension names are language keys of the extension's own .sys.ini file
            if ($name === $r['name'] && preg_match('/^[A-Z0-9_]+$/', (string) $r['name'])) {
                $element = strtolower((string) $r['element']);
                $file    = match ((string) $r['type']) {
                    'plugin'   => 'plg_' . strtolower((string) $r['folder']) . '_' . $element,
                    'template' => 'tpl_' . $element,
                    default    => $element,
                };
                $lang->load($file . '.sys', (int) $r['client_id'] === 1 || $r['type'] !== 'template' && $r['type'] !== 'module' ? JPATH_ADMINISTRATOR : JPATH_SITE);
                $name = Text::_((string) $r['name']);
            }

            if ($r['type'] === 'template') {
                $out['templates'][strtolower((string) $r['element'])] = $name . ' (' . $client . ')';
            }

            $out['extensions'][(string) $r['extension_id']] = $name . ' — ' . $r['type'] . ($r['folder'] !== '' ? ' ' . $r['folder'] : '') . ' (' . $r['element'] . ')';
        }

        $prefix = $db->getPrefix();

        foreach ($db->getTableList() as $t) {
            $t = (string) $t;

            if ($prefix === '' || str_starts_with(strtolower($t), strtolower($prefix))) {
                $key                   = strtolower('#__' . substr($t, \strlen($prefix)));
                $out['database'][$key] = $key;
            }
        }

        return $out;
    }

    protected function toolbar(): void
    {
        if ($this->canAdmin) {
            ToolbarHelper::apply('features.save', 'JSAVE');
        }
    }
}
