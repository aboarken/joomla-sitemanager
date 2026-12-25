<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\View\Approvals;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Service\Confirmations;
use Aboarken\Component\Sitemanager\Administrator\View\SitemanagerView;
use Joomla\CMS\Language\Text;

/**
 * Pending approvals.
 */
class HtmlView extends SitemanagerView
{
    protected string $titleKey = 'APPROVALS';

    protected string $icon = 'clock';

    public array $pending = [];

    public array $recent = [];

    public string $mode = 'code';

    /** @var array<int, string>  Names of the administrators who decided, by user id */
    public array $deciders = [];

    protected function prepare(): void
    {
        $c             = $this->services->confirmations();
        $this->pending = $c->pending();
        $this->recent  = $c->recent(30);
        $this->mode    = $this->services->settings()->confirmMode();

        foreach ($this->recent as $r) {
            $r->state = Confirmations::state($r);
        }

        $ids = array_values(array_unique(array_filter(array_map(static fn ($r) => (int) $r->decided_by, $this->recent))));

        if ($ids) {
            $db             = $this->services->db();
            $query          = $db->createQuery()
                ->select([$db->quoteName('id'), $db->quoteName('name')])
                ->from($db->quoteName('#__users'))
                ->whereIn($db->quoteName('id'), $ids);
            $this->deciders = array_map('strval', (array) $db->setQuery($query)->loadAssocList('id', 'name'));
        }
    }

    /**
     * Approve all and Reject all sit in the toolbar, next to Options. They submit the hidden form in the template.
     * They are always shown, so the admin can find them; with nothing waiting they only say so.
     */
    protected function toolbar(): void
    {
        if (!$this->canAdmin) {
            return;
        }

        $count   = \count($this->pending);
        $toolbar = $this->pageToolbar();

        foreach (['approve' => ['icon-check', 'btn btn-success'], 'reject' => ['icon-times', 'btn btn-danger']] as $what => [$icon, $class]) {
            $label = 'COM_SITEMANAGER_' . strtoupper($what) . '_ALL';
            $task  = 'approvals.' . $what . 'All';

            if ($count === 0) {
                $button = $toolbar->standardButton($what . '-all', $label, $task);
            } else {
                $button = $toolbar->confirmButton($what . '-all', $label, $task)->message(Text::plural($label . '_CONFIRM', $count));
            }

            $button->form('#sm-approvals-all')->listCheck(false)->icon($icon)->buttonClass($class);
        }
    }
}
