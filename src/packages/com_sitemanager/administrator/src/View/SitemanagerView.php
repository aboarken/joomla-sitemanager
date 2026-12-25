<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\View;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Service\Services;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Common base of the Site Manager admin views.
 */
abstract class SitemanagerView extends HtmlView
{
    protected Services $services;

    protected bool $canAdmin = false;

    /**
     * Whether the screens may show user accounts (names, usernames, groups): with Site Manager's "Configure ACL &
     * Options" right or Joomla's right to manage users, as the Users component asks.
     */
    protected bool $canSeeUsers = false;

    /** Title language key suffix, e.g. DASHBOARD */
    protected string $titleKey = 'DASHBOARD';

    protected string $icon = 'tachometer-alt';

    /** The filters of a list screen, for Joomla's search tools */
    public ?Form $filterForm = null;

    public array $activeFilters = [];

    public function display($tpl = null)
    {
        $this->services = Services::joomla();
        $identity          = Factory::getApplication()->getIdentity();
        $this->canAdmin    = $identity->authorise('core.admin', 'com_sitemanager');
        $this->canSeeUsers = $this->canAdmin || $identity->authorise('core.manage', 'com_users');
        $this->prepare();

        $wa = $this->getDocument()->getWebAssetManager();
        $wa->getRegistry()->addExtensionRegistryFile('com_sitemanager');
        $wa->useStyle('com_sitemanager.admin')->useScript('com_sitemanager.admin');
        $this->getDocument()->addScriptOptions('com_sitemanager', ['confirmStop' => Text::_('COM_SITEMANAGER_STOP_CONFIRM')]);

        ToolbarHelper::title(Text::_('COM_SITEMANAGER') . ': ' . Text::_('COM_SITEMANAGER_TITLE_' . $this->titleKey), $this->icon);
        $this->toolbar();

        if ($this->canAdmin) {
            ToolbarHelper::preferences('com_sitemanager');
        }

        parent::display($tpl);
    }

    /** Load the data for the template */
    abstract protected function prepare(): void;

    /**
     * The page's toolbar. Joomla 5 and 6 keep it on the document; Joomla 4 has one shared toolbar.
     */
    protected function pageToolbar(): \Joomla\CMS\Toolbar\Toolbar
    {
        $document = method_exists($this, 'getDocument') ? $this->getDocument() : ($this->document ?? null);

        return \is_object($document) && method_exists($document, 'getToolbar')
            ? $document->getToolbar()
            : \Joomla\CMS\Toolbar\Toolbar::getInstance('toolbar');
    }

    protected function toolbar(): void
    {
    }

    /**
     * The filters of a list screen, kept for the session: plain text values only, because an array in one of them
     * would break the page for the rest of the session.
     */
    protected function readFilters(string $screen, array $defaults): array
    {
        $app     = Factory::getApplication();
        $filters = (array) $app->getUserStateFromRequest('com_sitemanager.' . $screen . '.filter', 'filter', $defaults, 'array');
        $filters = array_intersect_key(array_merge($defaults, $filters), $defaults);

        foreach ($filters as $name => $value) {
            $filters[$name] = \is_scalar($value) ? mb_substr(trim((string) $value, " \f\n\r\t\v\0"), 0, 200) : '';
        }

        return $filters;
    }

    /**
     * Load forms/filter_<screen>.xml with the current values, for Joomla's own search bar and filter options.
     */
    protected function loadFilterForm(string $screen, array $filters): void
    {
        $form = Factory::getContainer()->get(FormFactoryInterface::class)->createForm('com_sitemanager.filter_' . $screen, ['control' => '']);
        $form->loadFile(JPATH_ADMINISTRATOR . '/components/com_sitemanager/forms/filter_' . $screen . '.xml');
        $form->bind(['filter' => $filters]);
        $this->filterForm    = $form;
        $this->activeFilters = array_filter($filters);
    }
}
