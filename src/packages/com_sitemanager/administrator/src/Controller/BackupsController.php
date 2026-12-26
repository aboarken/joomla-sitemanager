<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Controller;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Admin\AdminSupport;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

/**
 * Backups: download, restore, delete.
 */
class BackupsController extends BaseController
{
    private function guard(string $method = 'post'): void
    {
        if (!Session::checkToken($method)) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        if (!$this->app->getIdentity()->authorise('core.admin', 'com_sitemanager')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    private function back(): void
    {
        $this->setRedirect(Route::_('index.php?option=com_sitemanager&view=backups', false));
    }

    public function download(): void
    {
        $this->guard('get');
        // A backup can hold the whole site, the database included
        AdminSupport::requireSuperUser();
        $backups = AdminSupport::services()->backups();
        $backup  = $backups->get($this->input->getInt('id', 0));
        $path    = $backup ? $backups->absolutePath($backup) : null;

        if ($path === null || !is_file($path)) {
            $this->setMessage(Text::_('COM_SITEMANAGER_MSG_BACKUP_NO_FILE'), 'error');
            $this->back();

            return;
        }

        AdminSupport::log('backup_download', 'backup=' . $backup->id);
        @set_time_limit(0);
        $ext = pathinfo($path, PATHINFO_EXTENSION);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $this->app->setHeader('Content-Type', 'application/octet-stream', true);
        $this->app->setHeader('Content-Disposition', 'attachment; filename="sitemanager-backup-' . (int) $backup->id . '-' . $backup->type . '.' . $ext . '"', true);
        $this->app->setHeader('Content-Length', (string) filesize($path), true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();
        readfile($path);
        $this->app->close();
    }

    public function restore(): void
    {
        $this->guard();
        AdminSupport::requireSuperUser();
        $services = AdminSupport::services();
        $id       = $this->input->post->getInt('id', 0);
        $backup   = $services->backups()->get($id);

        if (!$backup) {
            $this->back();

            return;
        }

        $ctx = AdminSupport::context((string) $backup->feature, 'admin_restore_backup');

        try {
            $services->backups()->restore($id, $ctx);
            $logId = AdminSupport::log('admin_restore_backup', 'backup=' . $id, 'ok', (string) $backup->feature, '', $ctx->backupIds[0] ?? 0);
            $services->backups()->linkToLog($ctx->backupIds, $logId);
            $this->setMessage(Text::plural('COM_SITEMANAGER_MSG_RESTORED', 1));
        } catch (\Throwable $e) {
            AdminSupport::log('admin_restore_backup', 'backup=' . $id, 'error', (string) $backup->feature, $e->getMessage());
            $this->setMessage(Text::sprintf('COM_SITEMANAGER_MSG_RESTORE_FAILED', htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')), 'error');
        }

        $this->back();
    }

    public function delete(): void
    {
        $this->guard();
        $ids = array_filter(array_map('intval', (array) $this->input->post->get('cid', [], 'array')));

        // Only the backups that were there count, and are named in the log
        $ids = array_values(array_filter($ids, static fn (int $id): bool => AdminSupport::services()->backups()->delete($id)));

        if ($ids) {
            AdminSupport::log('backup_delete', 'backups=' . implode(',', $ids));
            $this->setMessage(Text::plural('COM_SITEMANAGER_MSG_BACKUPS_DELETED', \count($ids)));
        }

        $this->back();
    }
}
