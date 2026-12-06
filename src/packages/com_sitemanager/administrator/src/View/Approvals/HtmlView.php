<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\View\Approvals;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\View\SitemanagerView;

/**
 * Pending approvals.
 */
class HtmlView extends SitemanagerView
{
    protected string $titleKey = 'APPROVALS';

    public array $pending = [];

    public array $recent = [];

    public string $mode = 'code';

    protected function prepare(): void
    {
        $c             = $this->services->confirmations();
        $this->pending = $c->pending();
        $this->recent  = array_values(array_filter($c->recent(30), static fn ($r) => $r->status !== 'pending'));
        $this->mode    = $this->services->settings()->confirmMode();
    }
}
