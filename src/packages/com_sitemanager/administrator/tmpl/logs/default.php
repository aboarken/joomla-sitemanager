<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Admin\AdminSupport;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

/** @var \Aboarken\Component\Sitemanager\Administrator\View\Logs\HtmlView $this */
?>
<div class="sitemanager">
	<?php echo AdminSupport::intro(Text::_('COM_SITEMANAGER_LOG_INTRO')); ?>
	<form action="<?php echo Route::_('index.php?option=com_sitemanager&view=logs'); ?>" method="post" name="adminForm" id="adminForm">
		<div id="j-main-container" class="j-main-container">
			<?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
		<?php if (!$this->items) : ?>
			<?php echo AdminSupport::noItems(Text::_($this->activeFilters ? 'JGLOBAL_NO_MATCHING_RESULTS' : 'COM_SITEMANAGER_LOG_EMPTY')); ?>
		<?php else : ?>
			<div class="table-responsive">
				<table class="table align-middle">
					<caption class="visually-hidden"><?php echo Text::_('COM_SITEMANAGER_TITLE_LOG'); ?></caption>
					<thead><tr>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_DATE'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_USER'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_ACTION'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_TARGET'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_RESULT'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_ERROR'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_UNDO'); ?></th>
						<th scope="col"><?php echo Text::_('JGRID_HEADING_ID'); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ($this->items as $r) : ?>
						<tr>
							<td class="text-nowrap"><?php echo AdminSupport::date($r->created); ?></td>
							<td><?php echo $this->escape($r->username); ?><div class="small text-muted text-nowrap"><?php echo $this->escape($r->ip . ' ' . $r->transport); ?></div></td>
							<td><code><?php echo str_replace('_', '_<wbr>', $this->escape($r->action)); ?></code><div class="small text-muted"><?php echo $this->escape(AdminSupport::featureLabel((string) $r->feature)); ?></div></td>
							<td class="sm-target"><span class="sm-target-clip" title="<?php echo $this->escape($r->target); ?>"><?php echo $this->escape($r->target); ?></span></td>
							<td><span class="badge sm-result-<?php echo $this->escape($r->result); ?>"><?php echo Text::_('COM_SITEMANAGER_RESULT_' . strtoupper($r->result)); ?></span> <small class="text-muted"><?php echo (int) $r->status; ?></small></td>
							<?php
							// Messages are stored as the language file gives them (with &quot; and the like): shown as text, escaped once
							$error = preg_match('/^[A-Z][A-Z0-9_]+$/', (string) $r->error) ? Text::_($r->error) : (string) $r->error;
							$error = html_entity_decode(strip_tags($error), ENT_QUOTES | ENT_HTML5, 'UTF-8');
							?>
							<td class="small sm-target"><span class="sm-target-clip" title="<?php echo $this->escape($error); ?>"><?php echo $this->escape($error); ?></span></td>
							<td>
								<?php if ($r->restored) : ?>
									<span class="badge bg-success" title="<?php echo $this->escape(AdminSupport::date($r->restored)); ?>"><?php echo Text::_('COM_SITEMANAGER_RESTORED'); ?></span>
								<?php elseif (!empty($this->restorable[(int) $r->id]) && $this->canAdmin) : ?>
									<button type="button" class="btn btn-sm btn-outline-warning sm-restore" data-id="<?php echo (int) $r->id; ?>"
										data-confirm="<?php echo $this->escape(Text::_('COM_SITEMANAGER_RESTORE_CONFIRM')); ?>"><?php echo Text::_('COM_SITEMANAGER_RESTORE'); ?></button>
								<?php endif; ?>
							</td>
							<td><?php echo (int) $r->id; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php echo $this->pagination->getListFooter(); ?>
		<?php endif; ?>
		</div>
		<input type="hidden" name="task" value="">
		<input type="hidden" name="id" value="">
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
	<?php echo AdminSupport::help(Text::_('COM_SITEMANAGER_HELP_LOG'), '<p class="small mb-0">' . Text::_('COM_SITEMANAGER_LOG_NOTE') . '</p>', 'mb-3'); ?>
</div>
