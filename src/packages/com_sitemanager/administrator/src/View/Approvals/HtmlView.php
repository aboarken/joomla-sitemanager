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
use Joomla\CMS\Language\Text;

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

    /**
     * Approve all and Reject all sit in the toolbar, next to Options. They submit the hidden form in the template.
     */
    protected function toolbar(): void
    {
        $count = \count($this->pending);

        if (!$this->canAdmin || $count < 2) {
            return;
        }

        $toolbar = $this->getDocument()->getToolbar();
        $toolbar->confirmButton('approve-all', 'COM_SITEMANAGER_APPROVE_ALL', 'approvals.approveAll')
            ->message(Text::plural('COM_SITEMANAGER_APPROVE_ALL_CONFIRM', $count))
            ->form('#sm-approvals-all')
            ->listCheck(false)
            ->icon('icon-check')
            ->buttonClass('btn btn-success');
        $toolbar->confirmButton('reject-all', 'COM_SITEMANAGER_REJECT_ALL', 'approvals.rejectAll')
            ->message(Text::plural('COM_SITEMANAGER_REJECT_ALL_CONFIRM', $count))
            ->form('#sm-approvals-all')
            ->listCheck(false)
            ->icon('icon-times')
            ->buttonClass('btn btn-danger');
    }
}
