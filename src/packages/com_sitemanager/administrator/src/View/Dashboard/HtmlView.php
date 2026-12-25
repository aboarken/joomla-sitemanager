<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\View\Dashboard;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Admin\AdminSupport;
use Aboarken\Component\Sitemanager\Administrator\Service\AccessOverview;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\StateStore;
use Aboarken\Component\Sitemanager\Administrator\View\SitemanagerView;

/**
 * Dashboard: master switch, emergency stop, status.
 */
class HtmlView extends SitemanagerView
{
    protected string $titleKey = 'DASHBOARD';

    public array $data = [];

    protected function prepare(): void
    {
        $s     = $this->services;
        $state = $s->state();

        if ($state->isExpired()) {
            $state->turnOff();
        }

        $builders = [];

        foreach ($s->pageBuilders()->detected() as $a) {
            $builders[] = ['name' => $a->name(), 'version' => $a->version()];
        }

        $overview   = new AccessOverview($s->db(), $s->permissions());
        $this->data = [
            'master'      => $state->isMasterOn(),
            'until'       => $state->getInt(StateStore::MASTER_UNTIL),
            'since'       => $state->getInt(StateStore::MASTER_SINCE),
            'stopped'     => $state->isStopped(),
            'stopFile'    => $state->stopFileExists(),
            'features'    => $this->permissionSummary(),
            'templates'   => $s->areas()->siteTemplates(),
            'builders'    => $builders,
            'log'         => $s->log()->search([], 10)['items'],
            'pending'     => $s->confirmations()->pending(),
            'urls'        => AdminSupport::urls(),
            'plugins'     => AdminSupport::tokenPlugins(),
            'confirmMode' => $s->settings()->confirmMode(),
            'people'      => $this->canSeeUsers ? $overview->users(AdminSupport::groupParents(), [AdminSupport::class, 'canUseApi'], AccessOverview::LIMIT, [AdminSupport::class, 'canLoginApi']) : null,
            // Super Users whose API token works: it opens Joomla's own API, which the master switch does not close
            'superTokens' => $this->canSeeUsers ? $overview->usersWithWorkingToken(AdminSupport::superGroups(), AdminSupport::groupParents()) : [],
            'groupTitles' => $this->groupTitles(),
        ];
    }

    /**
     * For every permission: the highest position any user group has, and which groups have it.
     *
     * @return array<string, array{mode: int, groups: list<string>}>
     */
    private function permissionSummary(): array
    {
        $titles = $this->groupTitles();
        $out = [];

        foreach (Features::keys() as $key) {
            $with      = $this->services->permissions()->groupsWith($key);
            $out[$key] = [
                'mode'   => $with ? max($with) : Features::OFF,
                'groups' => array_values(array_map(static fn ($g) => $titles[$g] ?? ('#' . $g), array_keys($with))),
            ];
        }

        return $out;
    }

    /**
     * @return array<int, string>  group id => title
     */
    private function groupTitles(): array
    {
        $titles = [];

        foreach (\Joomla\CMS\Helper\UserGroupsHelper::getInstance()->getAll() as $g) {
            $titles[(int) $g->id] = (string) $g->title;
        }

        return $titles;
    }
}
