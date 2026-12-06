<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\View\Backups;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\View\SitemanagerView;
use Joomla\CMS\Factory;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Backups list.
 */
class HtmlView extends SitemanagerView
{
    protected string $titleKey = 'BACKUPS';

    public array $items = [];

    public ?Pagination $pagination = null;

    public string $type = '';

    public string $location = '';

    public ?bool $inside = null;

    protected function prepare(): void
    {
        $app   = Factory::getApplication();
        $limit = (int) $app->getUserStateFromRequest('com_sitemanager.backups.limit', 'limit', 50, 'uint');
        $limit = $limit > 0 ? min($limit, 500) : 50;
        $start = $app->getInput()->getUint('limitstart', 0);
        $type  = (string) $app->getUserStateFromRequest('com_sitemanager.backups.type', 'type', '', 'cmd');
        $this->type = \in_array($type, ['file', 'folder', 'rows', 'action', 'full'], true) ? $type : '';

        $res              = $this->services->backups()->list($limit, $start, $this->type);
        $this->items      = $res['items'];
        $this->pagination = new Pagination($res['total'], $start, $limit);

        try {
            $dir  = $this->services->backups()->dir();
            $root = rtrim(str_replace('\\', '/', JPATH_ROOT), '/');
            $this->location = str_starts_with($dir, $root . '/') ? substr($dir, \strlen($root) + 1) : '…/' . basename($dir);
            $this->inside   = $this->services->backups()->isInsideWebRoot();
        } catch (\Throwable) {
        }
    }

    protected function toolbar(): void
    {
        if ($this->canAdmin) {
            ToolbarHelper::deleteList('COM_SITEMANAGER_BACKUPS_DELETE_CONFIRM', 'backups.delete');
        }
    }
}
