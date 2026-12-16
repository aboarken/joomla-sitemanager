<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Admin\AdminSupport;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

/** @var \Aboarken\Component\Sitemanager\Administrator\View\Backups\HtmlView $this */
$backups = $this->services->backups();
$token   = Session::getFormToken();
?>
<div class="sitemanager">
	<?php echo AdminSupport::intro(Text::_('COM_SITEMANAGER_BACKUPS_INTRO')); ?>
	<form action="<?php echo Route::_('index.php?option=com_sitemanager&view=backups'); ?>" method="post" name="adminForm" id="adminForm">
		<div class="row g-3 mb-3">
			<div class="col-lg-8">
				<div class="card h-100">
					<div class="card-body">
						<?php echo AdminSupport::cardTitle('folder', Text::_('COM_SITEMANAGER_DASH_BACKUP_FOLDER')); ?>
						<div><?php echo AdminSupport::backupLocationHtml(); ?></div>
						<?php echo AdminSupport::help(Text::_('COM_SITEMANAGER_HELP_BACKUPS'), '<p class="small mb-0">' . Text::_('COM_SITEMANAGER_BACKUPS_HELP') . '</p>', 'mt-2 small'); ?>
					</div>
				</div>
			</div>
			<div class="col-lg-4">
				<div class="card h-100">
					<div class="card-body">
				<?php echo AdminSupport::cardTitle('filter', Text::_('COM_SITEMANAGER_FILTERS')); ?>
				<label for="sm-type" class="form-label"><?php echo Text::_('COM_SITEMANAGER_BACKUP_TYPE'); ?></label>
				<select id="sm-type" name="type" class="form-select" onchange="this.form.submit()">
					<option value=""><?php echo Text::_('JALL'); ?></option>
					<?php foreach (['file', 'folder', 'rows', 'action', 'full'] as $t) : ?>
						<option value="<?php echo $t; ?>" <?php echo $this->type === $t ? 'selected' : ''; ?>><?php echo Text::_('COM_SITEMANAGER_BACKUP_TYPE_' . strtoupper($t)); ?></option>
					<?php endforeach; ?>
				</select>
					</div>
				</div>
			</div>
		</div>
		<div class="card mb-3">
			<div class="card-body">
		<?php echo AdminSupport::cardTitle('archive', Text::_('COM_SITEMANAGER_TITLE_BACKUPS'), $this->pagination && $this->pagination->total ? '<span class="badge bg-secondary">' . (int) $this->pagination->total . '</span>' : ''); ?>
		<?php if (!$this->items) : ?>
			<?php echo AdminSupport::emptyState('archive', Text::_('COM_SITEMANAGER_BACKUPS_EMPTY')); ?>
		<?php else : ?>
			<div class="table-responsive">
				<table class="table table-striped table-sm align-middle">
					<caption class="visually-hidden"><?php echo Text::_('COM_SITEMANAGER_TITLE_BACKUPS'); ?></caption>
					<thead><tr>
						<td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
						<th scope="col">#</th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_DATE'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_BACKUP_TYPE'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_FEATURE'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_ACTION'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_TARGET'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_BACKUP_SIZE'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_BACKUP_ACTIONS'); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ($this->items as $i => $b) : ?>
						<tr>
							<td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, (int) $b->id); ?></td>
							<td><?php echo (int) $b->id; ?></td>
							<td class="text-nowrap"><?php echo AdminSupport::date($b->created); ?></td>
							<td><span class="badge bg-<?php echo $b->type === 'full' ? 'dark' : 'secondary'; ?>"><?php echo Text::_('COM_SITEMANAGER_BACKUP_TYPE_' . strtoupper($b->type)); ?></span></td>
							<td><?php echo $this->escape(AdminSupport::featureLabel((string) $b->feature)); ?></td>
							<td><code><?php echo $this->escape($b->action); ?></code></td>
							<td class="sm-target"><?php echo $this->escape($b->target); ?></td>
							<td class="text-nowrap"><?php echo $b->size ? HTMLHelper::_('number.bytes', (int) $b->size) : '—'; ?></td>
							<td class="text-nowrap">
								<?php if ($this->canAdmin && $b->file !== '') : ?>
									<a class="btn btn-sm btn-outline-primary" href="<?php echo Route::_('index.php?option=com_sitemanager&task=backups.download&id=' . (int) $b->id . '&' . $token . '=1'); ?>"><span class="icon-download" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_DOWNLOAD'); ?></a>
								<?php endif; ?>
								<?php if ($b->restored) : ?>
									<span class="badge bg-success"><?php echo Text::_('COM_SITEMANAGER_RESTORED'); ?></span>
								<?php elseif ($this->canAdmin && $backups->isRestorable($b)) : ?>
									<button type="button" class="btn btn-sm btn-outline-warning sm-restore" data-task="backups.restore" data-id="<?php echo (int) $b->id; ?>"
										data-confirm="<?php echo $this->escape(Text::_('COM_SITEMANAGER_RESTORE_CONFIRM')); ?>"><?php echo Text::_('COM_SITEMANAGER_RESTORE'); ?></button>
								<?php elseif ($b->type === 'full') : ?>
									<small class="text-muted"><?php echo Text::_('COM_SITEMANAGER_BACKUP_FULL_MANUAL'); ?></small>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php echo $this->pagination->getListFooter(); ?>
		<?php endif; ?>
			</div>
		</div>
		<input type="hidden" name="task" value="">
		<input type="hidden" name="id" value="">
		<input type="hidden" name="boxchecked" value="0">
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
</div>
