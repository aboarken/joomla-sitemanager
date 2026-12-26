<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Field;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Service\Services;
use Joomla\CMS\Form\Field\CheckboxesField;
use Joomla\CMS\HTML\HTMLHelper;

/**
 * One checkbox per installed site template; the default template is ticked until the settings are saved.
 */
class SitetemplatesField extends CheckboxesField
{
    protected $type = 'Sitetemplates';

    protected function getOptions()
    {
        $options = [];

        foreach (Services::joomla()->areas()->siteTemplates() as $t) {
            $options[] = HTMLHelper::_('select.option', $t['element'], $t['element'] . ($t['default'] ? ' ★' : ''));
        }

        return array_merge(parent::getOptions(), $options);
    }

    protected function getInput()
    {
        // Until the options are saved for the first time the default template is ticked; after that an empty list is
        // a choice (no template at all) and is shown as it is
        $saved = (bool) \Joomla\CMS\Component\ComponentHelper::getParams('com_sitemanager')->get('settings_saved', 0);

        if (!$saved && ($this->value === null || $this->value === '' || $this->value === [])) {
            $this->value = array_column(array_filter(Services::joomla()->areas()->siteTemplates(), static fn ($t) => $t['default']), 'element');
        }

        return parent::getInput();
    }
}
