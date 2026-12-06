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

/** @var \Aboarken\Component\Sitemanager\Administrator\View\Approvals\HtmlView $this */
$action = Route::_('index.php?option=com_sitemanager&view=approvals');
?>
<div class="sitemanager">
	<?php if ($this->mode !== 'approval') : ?>
		<div class="alert alert-info"><?php echo Text::_('COM_SITEMANAGER_APPROVALS_MODE_CODE'); ?></div>
	<?php endif; ?>

	<h2 class="h4"><?php echo Text::_('COM_SITEMANAGER_APPROVALS_PENDING'); ?></h2>
	<?php if (!$this->pending) : ?>
		<p class="text-muted"><?php echo Text::_('COM_SITEMANAGER_APPROVALS_NONE'); ?></p>
	<?php endif; ?>
	<?php if ($this->canAdmin && \count($this->pending) > 1) : ?>
		<form action="<?php echo $action; ?>" method="post" class="mb-3">
			<button type="submit" name="task" value="approvals.approveAll" class="btn btn-success" data-sm-confirm="<?php echo $this->escape(Text::plural('COM_SITEMANAGER_APPROVE_ALL_CONFIRM', \count($this->pending))); ?>"><?php echo Text::_('COM_SITEMANAGER_APPROVE_ALL'); ?></button>
			<button type="submit" name="task" value="approvals.rejectAll" class="btn btn-danger" data-sm-confirm="<?php echo $this->escape(Text::plural('COM_SITEMANAGER_REJECT_ALL_CONFIRM', \count($this->pending))); ?>"><?php echo Text::_('COM_SITEMANAGER_REJECT_ALL'); ?></button>
			<?php foreach ($this->pending as $p) : ?>
				<input type="hidden" name="ids[]" value="<?php echo (int) $p->id; ?>">
			<?php endforeach; ?>
			<?php echo HTMLHelper::_('form.token'); ?>
		</form>
	<?php endif; ?>
	<?php foreach ($this->pending as $p) : ?>
		<?php $req = json_decode((string) $p->request, true) ?: []; ?>
		<div class="card mb-3 border-warning">
			<div class="card-body">
				<h3 class="card-title h5"><code><?php echo $this->escape($p->action); ?></code> <small class="text-muted">#<?php echo (int) $p->id; ?></small></h3>
				<p class="mb-1">
					<?php echo Text::_('COM_SITEMANAGER_LOG_USER'); ?>: <strong><?php echo $this->escape($req['username'] ?? ''); ?></strong> ·
					<?php echo Text::_('COM_SITEMANAGER_LOG_IP'); ?>: <?php echo $this->escape($req['ip'] ?? ''); ?> ·
					<?php echo Text::_('COM_SITEMANAGER_APPROVALS_CREATED'); ?>: <?php echo AdminSupport::date($p->created); ?> ·
					<?php echo Text::_('COM_SITEMANAGER_APPROVALS_EXPIRES'); ?>: <?php echo AdminSupport::date($p->expires); ?>
				</p>
				<details class="mb-2">
					<summary><?php echo Text::_('COM_SITEMANAGER_APPROVALS_SUMMARY'); ?></summary>
					<pre class="sm-pre"><?php echo $this->escape($p->summary); ?></pre>
				</details>
				<?php if ($this->canAdmin) : ?>
					<form action="<?php echo $action; ?>" method="post" class="d-inline">
						<button type="submit" name="task" value="approvals.approve" class="btn btn-success"><?php echo Text::_('COM_SITEMANAGER_APPROVE'); ?></button>
						<button type="submit" name="task" value="approvals.reject" class="btn btn-danger"><?php echo Text::_('COM_SITEMANAGER_REJECT'); ?></button>
						<input type="hidden" name="id" value="<?php echo (int) $p->id; ?>">
						<?php echo HTMLHelper::_('form.token'); ?>
					</form>
				<?php endif; ?>
			</div>
		</div>
	<?php endforeach; ?>

	<h2 class="h4 mt-4"><?php echo Text::_('COM_SITEMANAGER_APPROVALS_RECENT'); ?></h2>
	<?php if (!$this->recent) : ?>
		<p class="text-muted"><?php echo Text::_('COM_SITEMANAGER_APPROVALS_NONE_RECENT'); ?></p>
	<?php else : ?>
		<table class="table table-sm">
			<thead><tr>
				<th scope="col">#</th>
				<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_ACTION'); ?></th>
				<th scope="col"><?php echo Text::_('COM_SITEMANAGER_APPROVALS_CREATED'); ?></th>
				<th scope="col"><?php echo Text::_('COM_SITEMANAGER_APPROVALS_STATUS'); ?></th>
				<th scope="col"><?php echo Text::_('COM_SITEMANAGER_APPROVALS_DECIDED'); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ($this->recent as $r) : ?>
				<tr>
					<td><?php echo (int) $r->id; ?></td>
					<td><code><?php echo $this->escape($r->action); ?></code></td>
					<td><?php echo AdminSupport::date($r->created); ?></td>
					<td><?php echo Text::_('COM_SITEMANAGER_APPROVAL_STATUS_' . strtoupper($r->status)); ?></td>
					<td><?php echo AdminSupport::date($r->decided); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
