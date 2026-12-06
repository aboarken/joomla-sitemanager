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

        $backupDir    = '';
        $backupInside = null;

        try {
            $backupDir    = $s->backups()->dir();
            $backupInside = $s->backups()->isInsideWebRoot();
            $root         = rtrim(str_replace('\\', '/', JPATH_ROOT), '/');
            $backupDir    = str_starts_with($backupDir, $root . '/') ? substr($backupDir, \strlen($root) + 1) : '…/' . basename($backupDir);
        } catch (\Throwable) {
        }

        $builders = [];

        foreach ($s->pageBuilders()->detected() as $a) {
            $builders[] = ['name' => $a->name(), 'version' => $a->version()];
        }

        $this->data = [
            'master'      => $state->isMasterOn(),
            'until'       => $state->getInt(StateStore::MASTER_UNTIL),
            'since'       => $state->getInt(StateStore::MASTER_SINCE),
            'stopped'     => $state->isStopped(),
            'stopFile'    => $state->stopFileExists(),
            'features'    => $state->features(),
            'templates'   => $s->areas()->siteTemplates(),
            'builders'    => $builders,
            'log'         => $s->log()->search([], 10)['items'],
            'pending'     => $s->confirmations()->pending(),
            'urls'        => AdminSupport::urls(),
            'backupDir'   => $backupDir,
            'backupInside' => $backupInside,
            'plugins'     => AdminSupport::tokenPlugins(),
            'confirmMode' => $s->settings()->confirmMode(),
        ];
    }
}
