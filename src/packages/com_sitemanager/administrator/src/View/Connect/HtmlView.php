<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\View\Connect;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Admin\AdminSupport;
use Aboarken\Component\Sitemanager\Administrator\View\SitemanagerView;
use Joomla\CMS\Factory;

/**
 * How to connect an AI client.
 */
class HtmlView extends SitemanagerView
{
    protected string $titleKey = 'CONNECT';

    public array $urls = [];

    public array $plugins = [];

    public int $userId = 0;

    public string $site = '';

    protected function prepare(): void
    {
        $this->urls    = AdminSupport::urls();
        $this->plugins = AdminSupport::tokenPlugins();
        $this->userId  = (int) Factory::getApplication()->getIdentity()->id;
        $this->site    = preg_replace('/[^a-z0-9-]+/', '-', strtolower((string) Factory::getApplication()->get('sitename', 'site'))) ?: 'site';
    }
}
