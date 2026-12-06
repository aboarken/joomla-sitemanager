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
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * The feature switchboard.
 */
class HtmlView extends SitemanagerView
{
    protected string $titleKey = 'FEATURES';

    public array $features = [];

    public array $groups = [];

    public string $preset = '';

    /** @var list<array{key: string, from: int, to: int, critical: bool}> */
    public array $presetChanges = [];

    public bool $presetNeedsPassword = false;

    public array $builders = [];

    protected function prepare(): void
    {
        $this->features = $this->services->state()->features();

        foreach (UserGroupsHelper::getInstance()->getAll() as $g) {
            $this->groups[] = ['id' => (int) $g->id, 'title' => str_repeat('– ', (int) $g->level) . $g->title];
        }

        $this->builders = array_keys($this->services->pageBuilders()->detected());

        if ($this->getLayout() === 'preset') {
            $this->preset = Factory::getApplication()->getInput()->getCmd('preset', '');

            foreach (Features::preset($this->preset) as $key => $mode) {
                $from = $this->features[$key]['mode'] ?? Features::OFF;

                if ($from !== $mode) {
                    $critical = Features::isCritical($key) && $mode > $from;
                    $this->presetChanges[] = ['key' => $key, 'from' => $from, 'to' => $mode, 'critical' => $critical];
                    $this->presetNeedsPassword = $this->presetNeedsPassword || $critical;
                }
            }
        }
    }

    protected function toolbar(): void
    {
        if ($this->canAdmin && $this->getLayout() !== 'preset') {
            ToolbarHelper::apply('features.save', 'JSAVE');
        }
    }
}
