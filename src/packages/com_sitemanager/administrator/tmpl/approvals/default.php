<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Admin\AdminSupport;
use Aboarken\Component\Sitemanager\Administrator\Service\Clock;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Aboarken\Component\Sitemanager\Administrator\View\Approvals\HtmlView $this */
$action = Route::_('index.php?option=com_sitemanager&view=approvals');
?>
<div class="sitemanager">
	<?php echo AdminSupport::intro(Text::_('COM_SITEMANAGER_APPROVALS_INTRO')); ?>
	<?php if ($this->mode !== 'approval') : ?>
		<div class="alert alert-info"><?php echo Text::_('COM_SITEMANAGER_APPROVALS_MODE_CODE'); ?></div>
	<?php endif; ?>

	<div class="card mb-3">
		<?php echo AdminSupport::cardHeader('clock', Text::_('COM_SITEMANAGER_APPROVALS_PENDING'), '<span class="badge bg-' . ($this->pending ? 'warning text-dark' : 'secondary') . '">' . \count($this->pending) . '</span>'); ?>
		<div class="card-body">
	<?php if (!$this->pending) : ?>
		<?php echo AdminSupport::emptyState('check', Text::_('COM_SITEMANAGER_APPROVALS_NONE')); ?>
	<?php endif; ?>
	<?php if ($this->canAdmin) : ?>
		<?php // Submitted by the Approve all and Reject all buttons in the toolbar ?>
		<form action="<?php echo $action; ?>" method="post" id="sm-approvals-all" class="d-none">
			<input type="hidden" name="task" value="">
			<?php foreach ($this->pending as $p) : ?>
				<input type="hidden" name="ids[]" value="<?php echo (int) $p->id; ?>">
			<?php endforeach; ?>
			<?php echo HTMLHelper::_('form.token'); ?>
		</form>
	<?php endif; ?>
	<?php foreach ($this->pending as $p) : ?>
		<?php $req = json_decode((string) $p->request, true) ?: []; ?>
		<div class="border rounded p-3 mb-3 sm-request">
				<h3 class="h6"><code><?php echo $this->escape($p->action); ?></code> <small class="text-muted">#<?php echo (int) $p->id; ?></small></h3>
				<p class="mb-1">
					<?php echo Text::_('COM_SITEMANAGER_LOG_USER'); ?>: <strong><?php echo $this->escape($req['username'] ?? ''); ?></strong> ·
					<?php echo Text::_('COM_SITEMANAGER_LOG_IP'); ?>: <?php echo $this->escape($req['ip'] ?? ''); ?> ·
					<?php echo Text::_('COM_SITEMANAGER_APPROVALS_CREATED'); ?>: <?php echo AdminSupport::date($p->created); ?> ·
					<?php echo Text::_('COM_SITEMANAGER_APPROVALS_EXPIRES'); ?>: <?php echo AdminSupport::date($p->expires); ?>
				</p>
				<details class="mb-2" open>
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
	<?php endforeach; ?>
		</div>
	</div>

	<div class="card mb-3">
		<?php echo AdminSupport::cardHeader('list', Text::_('COM_SITEMANAGER_APPROVALS_RECENT')); ?>
		<div class="card-body">
	<?php if (!$this->recent) : ?>
		<?php echo AdminSupport::emptyState('list', Text::_('COM_SITEMANAGER_APPROVALS_NONE_RECENT')); ?>
	<?php else : ?>
		<?php
		$decisionBadge = ['pending' => 'bg-warning text-dark', 'approved' => 'bg-success', 'rejected' => 'bg-danger', 'revoked' => 'bg-danger', 'expired' => 'bg-secondary'];
		$appliedBadge  = ['applied' => 'bg-success', 'failed' => 'bg-danger', 'waiting' => 'bg-info', 'not_applied' => 'bg-secondary'];
		?>
		<div class="table-responsive">
			<table class="table align-middle">
				<thead><tr>
					<th scope="col">#</th>
					<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_ACTION'); ?></th>
					<th scope="col"><?php echo Text::_('COM_SITEMANAGER_APPROVALS_ASKED_BY'); ?></th>
					<th scope="col"><?php echo Text::_('COM_SITEMANAGER_APPROVALS_CREATED'); ?></th>
					<th scope="col"><?php echo Text::_('COM_SITEMANAGER_APPROVALS_DECISION'); ?></th>
					<th scope="col"><?php echo Text::_('COM_SITEMANAGER_APPROVALS_DECIDED_BY'); ?></th>
					<th scope="col"><?php echo Text::_('COM_SITEMANAGER_APPROVALS_DECIDED'); ?></th>
					<th scope="col"><?php echo Text::_('COM_SITEMANAGER_APPROVALS_APPLIED'); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ($this->recent as $r) : ?>
					<?php
					$req      = json_decode((string) $r->request, true) ?: [];
					$decision = $r->state['decision'];
					$applied  = $r->state['applied'];
					$usedDay  = $r->used ? gmdate('Y-m-d', Clock::fromSql((string) $r->used)) : '';
					?>
					<tr>
						<td><?php echo (int) $r->id; ?></td>
						<td class="text-break"><code><?php echo $this->escape($r->action); ?></code></td>
						<td><?php echo $this->escape($req['username'] ?? ''); ?></td>
						<td class="text-nowrap"><?php echo AdminSupport::date($r->created); ?></td>
						<td><span class="badge <?php echo $decisionBadge[$decision]; ?>"><?php echo Text::_('COM_SITEMANAGER_APPROVAL_STATUS_' . strtoupper($decision)); ?></span></td>
						<td><?php echo (int) $r->decided_by ? $this->escape($this->deciders[(int) $r->decided_by] ?? ('#' . (int) $r->decided_by)) : '—'; ?></td>
						<td class="text-nowrap"><?php echo AdminSupport::date($r->decided) ?: '—'; ?></td>
						<td>
							<?php if ($applied === 'none') : ?>
								—
							<?php else : ?>
								<span class="badge <?php echo $appliedBadge[$applied]; ?>"><?php echo Text::_('COM_SITEMANAGER_APPROVAL_APPLIED_' . strtoupper($applied)); ?></span>
								<?php if ($r->used) : ?>
									<span class="text-nowrap small"><?php echo AdminSupport::date($r->used); ?></span>
								<?php endif; ?>
								<?php if ($applied === 'waiting' && $this->canAdmin) : ?>
									<form action="<?php echo Route::_('index.php?option=com_sitemanager&view=approvals'); ?>" method="post" class="d-block mt-1 sm-revoke" data-sm-confirm="<?php echo $this->escape(Text::sprintf('COM_SITEMANAGER_APPROVAL_REVOKE_CONFIRM', (int) $r->id)); ?>">
										<input type="hidden" name="id" value="<?php echo (int) $r->id; ?>">
										<input type="hidden" name="task" value="approvals.revoke">
										<?php echo HTMLHelper::_('form.token'); ?>
										<button type="submit" class="btn btn-sm btn-outline-danger py-0"><?php echo Text::_('COM_SITEMANAGER_APPROVAL_REVOKE'); ?></button>
									</form>
								<?php endif; ?>
								<?php if ((int) $r->log_id > 0) : ?>
									<br><a class="small" href="<?php echo Route::_('index.php?option=com_sitemanager&view=logs&filter[search]=&filter[feature]=&filter[action]=' . rawurlencode((string) $r->action) . '&filter[result]=&filter[user_id]=0&filter[from]=' . $usedDay . '&filter[to]=' . $usedDay); ?>"><?php echo Text::sprintf('COM_SITEMANAGER_APPROVALS_OPEN_LOG', (int) $r->log_id); ?></a>
								<?php endif; ?>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php echo AdminSupport::help(Text::_('COM_SITEMANAGER_HELP_APPROVALS'), '<p class="small mb-0">' . Text::_('COM_SITEMANAGER_APPROVALS_LEGEND') . '</p>'); ?>
	<?php endif; ?>
		</div>
	</div>
</div>
