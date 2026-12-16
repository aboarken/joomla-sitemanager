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
use Joomla\CMS\Router\Route;

/** @var \Aboarken\Component\Sitemanager\Administrator\View\Logs\HtmlView $this */
$f = $this->filters;
?>
<div class="sitemanager">
	<?php echo AdminSupport::intro(Text::_('COM_SITEMANAGER_LOG_INTRO')); ?>
	<form action="<?php echo Route::_('index.php?option=com_sitemanager&view=logs'); ?>" method="post" name="adminForm" id="adminForm">
		<div class="card mb-3">
			<div class="card-body">
			<?php echo AdminSupport::cardTitle('filter', Text::_('COM_SITEMANAGER_FILTERS')); ?>
			<div class="row g-2 align-items-end">
				<div class="col-md">
					<label class="form-label" for="filter_search"><?php echo Text::_('JSEARCH_FILTER'); ?></label>
					<input type="search" class="form-control" id="filter_search" name="filter[search]" value="<?php echo $this->escape($f['search']); ?>" placeholder="<?php echo $this->escape(Text::_('COM_SITEMANAGER_LOG_SEARCH_HINT')); ?>">
				</div>
				<div class="col-md">
					<label class="form-label" for="filter_feature"><?php echo Text::_('COM_SITEMANAGER_FEATURE'); ?></label>
					<select class="form-select" id="filter_feature" name="filter[feature]">
						<option value=""><?php echo Text::_('JALL'); ?></option>
						<option value="system" <?php echo $f['feature'] === 'system' ? 'selected' : ''; ?>><?php echo Text::_('COM_SITEMANAGER_FEATURE_SYSTEM'); ?></option>
						<?php foreach (Features::keys() as $k) : ?>
							<option value="<?php echo $k; ?>" <?php echo $f['feature'] === $k ? 'selected' : ''; ?>><?php echo Text::_('COM_SITEMANAGER_FEATURE_' . strtoupper($k)); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-md">
					<label class="form-label" for="filter_action"><?php echo Text::_('COM_SITEMANAGER_LOG_ACTION'); ?></label>
					<input type="text" class="form-control" id="filter_action" name="filter[action]" value="<?php echo $this->escape($f['action']); ?>">
				</div>
				<div class="col-6 col-md">
					<label class="form-label" for="filter_result"><?php echo Text::_('COM_SITEMANAGER_LOG_RESULT'); ?></label>
					<select class="form-select" id="filter_result" name="filter[result]">
						<option value=""><?php echo Text::_('JALL'); ?></option>
						<?php foreach (['ok', 'dry_run', 'confirm', 'refused', 'error'] as $r) : ?>
							<option value="<?php echo $r; ?>" <?php echo $f['result'] === $r ? 'selected' : ''; ?>><?php echo Text::_('COM_SITEMANAGER_RESULT_' . strtoupper($r)); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-6 col-md">
					<label class="form-label" for="filter_user"><?php echo Text::_('COM_SITEMANAGER_LOG_USER'); ?></label>
					<select class="form-select" id="filter_user" name="filter[user_id]">
						<option value="0"><?php echo Text::_('JALL'); ?></option>
						<?php foreach ($this->users as $u) : ?>
							<option value="<?php echo (int) $u->user_id; ?>" <?php echo $f['user_id'] === (int) $u->user_id ? 'selected' : ''; ?>><?php echo $this->escape($u->username); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-md-auto sm-date-filter">
					<label class="form-label" for="filter_from"><?php echo Text::_('COM_SITEMANAGER_LOG_FROM'); ?></label>
					<?php echo HTMLHelper::_('calendar', $f['from'], 'filter[from]', 'filter_from', '%d-%m-%Y', ['class' => 'form-control', 'placeholder' => 'dd-mm-yyyy', 'todayBtn' => 'true', 'weekNumbers' => 'false']); ?>
				</div>
				<div class="col-md-auto sm-date-filter">
					<label class="form-label" for="filter_to"><?php echo Text::_('COM_SITEMANAGER_LOG_TO'); ?></label>
					<?php echo HTMLHelper::_('calendar', $f['to'], 'filter[to]', 'filter_to', '%d-%m-%Y', ['class' => 'form-control', 'placeholder' => 'dd-mm-yyyy', 'todayBtn' => 'true', 'weekNumbers' => 'false']); ?>
				</div>
				<div class="col-md-auto d-flex gap-1">
					<button type="submit" class="btn btn-primary" title="<?php echo $this->escape(Text::_('JSEARCH_FILTER_SUBMIT')); ?>"><span class="icon-search" aria-hidden="true"></span><span class="visually-hidden"><?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?></span></button>
					<a class="btn btn-secondary" href="<?php echo Route::_('index.php?option=com_sitemanager&view=logs&filter[search]=&filter[feature]=&filter[action]=&filter[result]=&filter[user_id]=0&filter[from]=&filter[to]='); ?>" title="<?php echo $this->escape(Text::_('JSEARCH_FILTER_CLEAR')); ?>"><span class="icon-times" aria-hidden="true"></span><span class="visually-hidden"><?php echo Text::_('JSEARCH_FILTER_CLEAR'); ?></span></a>
				</div>
			</div>
			</div>
		</div>

		<div class="card mb-3">
			<div class="card-body">
			<?php echo AdminSupport::cardTitle('list', Text::_('COM_SITEMANAGER_TITLE_LOG'), $this->pagination && $this->pagination->total ? '<span class="badge bg-secondary">' . (int) $this->pagination->total . '</span>' : ''); ?>

		<?php if (!$this->items) : ?>
			<?php echo AdminSupport::emptyState('list', Text::_('COM_SITEMANAGER_LOG_EMPTY')); ?>
		<?php else : ?>
			<div class="table-responsive">
				<table class="table table-striped table-sm align-middle">
					<caption class="visually-hidden"><?php echo Text::_('COM_SITEMANAGER_TITLE_LOG'); ?></caption>
					<thead><tr>
						<th scope="col">#</th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_DATE'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_USER'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_IP'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_FEATURE'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_ACTION'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_TARGET'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_RESULT'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_ERROR'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_UNDO'); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ($this->items as $r) : ?>
						<tr>
							<td><?php echo (int) $r->id; ?></td>
							<td class="text-nowrap"><?php echo AdminSupport::date($r->created); ?></td>
							<td><?php echo $this->escape($r->username); ?></td>
							<td><?php echo $this->escape($r->ip); ?> <small class="text-muted"><?php echo $this->escape($r->transport); ?></small></td>
							<td><?php echo $this->escape(AdminSupport::featureLabel((string) $r->feature)); ?></td>
							<td><code><?php echo $this->escape($r->action); ?></code></td>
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
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
	<?php echo AdminSupport::help(Text::_('COM_SITEMANAGER_HELP_LOG'), '<p class="small mb-0">' . Text::_('COM_SITEMANAGER_LOG_NOTE') . '</p>', 'mb-3'); ?>
</div>
