<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Field;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Admin\AdminSupport;
use Joomla\CMS\Form\Field\TextField;
use Joomla\CMS\Language\Text;

/**
 * The "Backup folder" setting: a text box, with the paths of this server shown under it so the admin can see what
 * to type and where the backups are stored now.
 */
class BackupfolderField extends TextField
{
    protected $type = 'Backupfolder';

    protected function getInput()
    {
        $i = AdminSupport::backupLocation();
        $e = static fn (string $v): string => '<code>' . htmlspecialchars($v, ENT_QUOTES, 'UTF-8') . '</code>';

        $this->hint = $i['example'];

        $html = parent::getInput() . '<div class="mt-2">';

        if ($i['state'] === 'refused' || $i['state'] === 'unwritable') {
            $html .= '<div class="alert alert-warning">' . Text::sprintf('COM_SITEMANAGER_BACKUP_SETTING_' . strtoupper($i['state']), $e($i['configured'])) . '</div>';
        }

        $html .= '<ul class="mb-0">'
            . '<li>' . Text::sprintf('COM_SITEMANAGER_BACKUP_INFO_NOW', $e($i['dir'] !== '' ? $i['dir'] : '–')) . '</li>'
            . '<li>' . Text::sprintf('COM_SITEMANAGER_BACKUP_INFO_SITE', $e($i['root'])) . '</li>'
            . '<li>' . Text::sprintf($i['exampleReady'] ? 'COM_SITEMANAGER_BACKUP_INFO_EXAMPLE' : 'COM_SITEMANAGER_BACKUP_INFO_EXAMPLE_MANUAL', $e($i['example'])) . '</li>'
            . '</ul></div>';

        return $html;
    }
}
