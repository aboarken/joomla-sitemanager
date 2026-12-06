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
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;

/**
 * The "Backup folder" setting: shown only, never typed. Backups always go into the folder "sitemanager" next to the
 * site folder (or a protected folder inside administrator/ when that is not possible), so an administrator cannot
 * make Site Manager write anywhere else on the server.
 */
class BackupfolderField extends FormField
{
    protected $type = 'Backupfolder';

    protected function getInput()
    {
        $i = AdminSupport::backupLocation();
        $e = static fn (string $v): string => '<code>' . htmlspecialchars($v, ENT_QUOTES, 'UTF-8') . '</code>';

        $html = '<div>';

        if ($i['dir'] !== '' && $i['dir'] !== $i['preferred']) {
            $html .= '<div class="alert alert-warning">' . Text::sprintf('COM_SITEMANAGER_BACKUP_FALLBACK', $e($i['preferred'])) . '</div>';
        }

        $html .= '<ul class="mb-0">'
            . '<li>' . Text::sprintf('COM_SITEMANAGER_BACKUP_INFO_NOW', $e($i['dir'] !== '' ? $i['dir'] : '–')) . '</li>'
            . '<li>' . Text::sprintf('COM_SITEMANAGER_BACKUP_INFO_SITE', $e($i['root'])) . '</li>'
            . '</ul></div>';

        return $html;
    }
}
