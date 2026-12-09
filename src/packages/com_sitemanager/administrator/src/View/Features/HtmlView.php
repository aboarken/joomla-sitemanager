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
use Aboarken\Component\Sitemanager\Administrator\Service\PermissionItems;
use Aboarken\Component\Sitemanager\Administrator\View\SitemanagerView;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\UserGroupsHelper;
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
        $this->items       = (new PermissionItems($this->services))->all();
        $this->builders    = array_keys($this->services->pageBuilders()->detected());
    }

    protected function toolbar(): void
    {
        if ($this->canAdmin) {
            ToolbarHelper::apply('features.save', 'JSAVE');
        }
    }
}
