<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\View\Logs;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Admin\AdminSupport;
use Aboarken\Component\Sitemanager\Administrator\View\SitemanagerView;
use Joomla\CMS\Factory;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Language\Text;

/**
 * Activity log (read only, with CSV export and Restore).
 */
class HtmlView extends SitemanagerView
{
    protected string $titleKey = 'LOG';

    public array $items = [];

    public array $filters = [];

    public array $restorable = [];

    public ?Pagination $pagination = null;

    public array $users = [];

    protected function prepare(): void
    {
        $app   = Factory::getApplication();
        $input = $app->getInput();

        $defaults = ['feature' => '', 'action' => '', 'result' => '', 'user_id' => 0, 'search' => '', 'from' => '', 'to' => ''];
        $filters  = (array) $app->getUserStateFromRequest('com_sitemanager.logs.filter', 'filter', $defaults, 'array');
        $filters  = array_intersect_key(array_merge($defaults, $filters), $defaults);

        // Only plain text values: an array here would break the page for the rest of the session
        foreach ($filters as $name => $value) {
            $filters[$name] = \is_scalar($value) ? mb_substr(trim((string) $value), 0, 200) : '';
        }

        foreach (['from', 'to'] as $d) {
            if ($filters[$d] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $filters[$d])) {
                $filters[$d] = '';
            }
        }

        $filters['user_id'] = (int) $filters['user_id'];
        $app->setUserState('com_sitemanager.logs.filter', $filters);
        $this->filters = $filters;

        $limit = (int) $app->getUserStateFromRequest('com_sitemanager.logs.limit', 'limit', 50, 'uint');
        $limit = $limit > 0 ? min($limit, 500) : 50;
        $start = $input->getUint('limitstart', 0);

        $result           = $this->services->log()->search(array_filter($filters), $limit, $start);
        $this->items      = $result['items'];
        $this->pagination = new Pagination($result['total'], $start, $limit);
        $this->restorable = AdminSupport::restorableLogs(array_map(static fn ($r) => (int) $r->id, $this->items));

        $db          = $this->services->db();
        $this->users = $db->setQuery(
            $db->createQuery()->select('DISTINCT ' . implode(', ', $db->quoteName(['user_id', 'username'])))
                ->from($db->quoteName('#__sitemanager_log'))
                ->where($db->quoteName('user_id') . ' > 0')
                ->order($db->quoteName('username'))
        )->loadObjectList();
    }

    protected function toolbar(): void
    {
        $toolbar = $this->getDocument()->getToolbar();
        $toolbar->linkButton('export', 'COM_SITEMANAGER_LOG_EXPORT')
            ->url('index.php?option=com_sitemanager&task=logs.export&' . Session::getFormToken() . '=1')
            ->icon('icon-download');
    }
}
