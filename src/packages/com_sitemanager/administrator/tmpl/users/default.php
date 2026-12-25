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

/** @var \Aboarken\Component\Sitemanager\Administrator\View\Users\HtmlView $this */
$title = fn (int $g): string => $this->escape($this->groupTitles[$g] ?? ('#' . $g));
?>
<div class="sitemanager">
	<?php echo AdminSupport::intro(Text::_('COM_SITEMANAGER_USERS_INTRO')); ?>
	<?php if (!$this->canSeeUsers) : ?>
		<div class="alert alert-info"><?php echo Text::_('COM_SITEMANAGER_DASH_WHO_NO_RIGHT'); ?></div>
	<?php else : ?>
	<div class="card mb-3">
		<div class="card-body">
			<?php echo AdminSupport::cardTitle('lock', Text::_('COM_SITEMANAGER_USERS_ALLOWED'), $this->userPluginId ? '<a class="btn btn-sm btn-outline-primary text-nowrap" href="' . Route::_('index.php?option=com_plugins&task=plugin.edit&extension_id=' . $this->userPluginId) . '">' . Text::_('COM_SITEMANAGER_USERS_ALLOWED_EDIT') . '</a>' : ''); ?>
			<?php if (!$this->rules['on']) : ?>
				<p class="mb-0"><?php echo Text::_('COM_SITEMANAGER_USERS_ALLOWED_OFF'); ?></p>
			<?php elseif (!$this->rules['groups']) : ?>
				<div class="alert alert-warning mb-0"><?php echo Text::_('COM_SITEMANAGER_USERS_ALLOWED_ALL'); ?></div>
			<?php else : ?>
				<p class="mb-2">
					<?php foreach ($this->rules['groups'] as $g) : ?>
						<span class="badge bg-secondary"><?php echo $title($g); ?></span>
					<?php endforeach; ?>
				</p>
				<p class="small text-muted mb-0"><?php echo Text::_('COM_SITEMANAGER_USERS_ALLOWED_DESC'); ?></p>
			<?php endif; ?>
			<?php if ($this->rules['on'] && !$this->rules['userPlugin']) : ?>
				<div class="alert alert-warning mt-2 mb-0"><?php echo Text::_('COM_SITEMANAGER_WARN_USER_PLUGIN_OFF'); ?></div>
			<?php endif; ?>
		</div>
	</div>

	<form action="<?php echo Route::_('index.php?option=com_sitemanager&view=users'); ?>" method="post" name="adminForm" id="adminForm">
		<div class="card mb-3">
			<div class="card-body">
				<?php echo AdminSupport::cardTitle('users', Text::_('COM_SITEMANAGER_USERS_ACTIVE'), '<span class="badge bg-secondary">' . (int) $this->pagination->total . '</span>'); ?>
				<div class="input-group mb-3 sm-user-search">
					<label class="visually-hidden" for="sm-user-search"><?php echo Text::_('COM_SITEMANAGER_USERS_SEARCH'); ?></label>
					<input type="search" class="form-control" id="sm-user-search" name="search" value="<?php echo $this->escape($this->search); ?>" placeholder="<?php echo $this->escape(Text::_('COM_SITEMANAGER_USERS_SEARCH')); ?>">
					<button type="submit" class="btn btn-primary"><?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?></button>
					<?php if ($this->search !== '') : ?>
						<a class="btn btn-secondary" href="<?php echo Route::_('index.php?option=com_sitemanager&view=users&search='); ?>"><?php echo Text::_('JSEARCH_FILTER_CLEAR'); ?></a>
					<?php endif; ?>
				</div>
				<?php if (!$this->users) : ?>
					<?php echo AdminSupport::emptyState('users', Text::_($this->search !== '' ? 'COM_SITEMANAGER_USERS_NONE_FOUND' : 'COM_SITEMANAGER_USERS_NONE')); ?>
				<?php else : ?>
				<div class="table-responsive">
					<table class="table align-middle sm-users">
						<caption class="visually-hidden"><?php echo Text::_('COM_SITEMANAGER_USERS_ACTIVE'); ?></caption>
						<thead>
							<tr>
								<?php if ($this->canAdmin) : ?>
									<td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
								<?php endif; ?>
								<th scope="col"><?php echo Text::_('COM_SITEMANAGER_DASH_WHO_USER'); ?></th>
								<th scope="col"><?php echo Text::_('COM_SITEMANAGER_USERS_TOKEN'); ?></th>
								<th scope="col"><?php echo Text::_('COM_SITEMANAGER_USERS_REACH'); ?></th>
								<th scope="col"><?php echo Text::_('COM_SITEMANAGER_USERS_LAST'); ?></th>
								<?php if ($this->canAdmin) : ?>
									<th scope="col"><span class="visually-hidden"><?php echo Text::_('COM_SITEMANAGER_USERS_DISABLE'); ?></span></th>
								<?php endif; ?>
							</tr>
						</thead>
						<tbody>
						<?php foreach ($this->users as $i => $u) : ?>
							<?php
							$missing = array_keys(array_filter($u['connect'], static fn ($fine) => !$fine));
							// Site Manager's own permission is not something Joomla asks for
							$refused = array_diff($missing, ['acl']);
							$has     = $u['read'] + $u['write'] > 0;
							$super   = isset($this->super[$u['id']]);
							$may     = $this->canAdmin && (!$super || $this->isSuperUser);
							?>
							<tr>
								<?php if ($this->canAdmin) : ?>
									<td class="text-center"><?php echo $may ? HTMLHelper::_('grid.id', $i, $u['id'], false, 'cid', 'cb', $u['username']) : ''; ?></td>
								<?php endif; ?>
								<th scope="row" class="fw-normal">
									<a href="<?php echo Route::_('index.php?option=com_sitemanager&view=features&check=' . rawurlencode($u['username'])); ?>#sm-check-user"><?php echo $this->escape($u['name']); ?></a>
									<?php if ($super) : ?>
										<span class="badge bg-danger"><?php echo Text::_('COM_SITEMANAGER_USERS_SUPER'); ?></span>
									<?php endif; ?>
									<div class="small text-muted"><?php echo $this->escape($u['username']); ?> · <?php echo implode(', ', array_map($title, $u['groups'])); ?></div>
								</th>
								<td>
									<?php if (!$refused) : ?>
										<span class="badge bg-success"><?php echo Text::_('COM_SITEMANAGER_USERS_WORKS'); ?></span>
									<?php else : ?>
										<span class="badge bg-secondary"><?php echo Text::_('COM_SITEMANAGER_USERS_REFUSED'); ?></span>
										<div class="small"><?php echo implode('; ', array_map(static fn ($m) => Text::_('COM_SITEMANAGER_DASH_WHO_MISSING_' . strtoupper($m)), $refused)); ?></div>
									<?php endif; ?>
								</td>
								<td>
									<?php if ($refused) : ?>
										<span class="small text-muted"><?php echo Text::_('COM_SITEMANAGER_USERS_REACH_NOTHING'); ?></span>
									<?php elseif (!$has) : ?>
										<span class="small"><?php echo Text::_('COM_SITEMANAGER_USERS_REACH_NO_PERMISSION'); ?></span>
									<?php elseif ($missing) : ?>
										<span class="small"><?php echo Text::_('COM_SITEMANAGER_USERS_REACH_NO_ACL'); ?></span>
									<?php else : ?>
										<?php echo AdminSupport::modeCounts($u['modes'], true); ?>
										<?php if ($u['critical']) : ?>
											<div class="small text-danger mt-1"><span class="icon-exclamation-triangle" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_PERMS_CRITICAL_ON'); ?></div>
										<?php endif; ?>
									<?php endif; ?>
									<?php if ($super && !$refused) : ?>
										<div class="small text-danger mt-1"><span class="icon-exclamation-triangle" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_USERS_REACH_SUPER'); ?></div>
									<?php endif; ?>
								</td>
								<td class="small text-nowrap"><?php echo $u['lastUse'] ? AdminSupport::date($u['lastUse']) : Text::_('COM_SITEMANAGER_DASH_WHO_NEVER'); ?></td>
								<?php if ($this->canAdmin) : ?>
									<td class="text-end">
										<?php if ($may) : ?>
											<button type="button" class="btn btn-sm btn-outline-danger text-nowrap sm-restore" data-id="<?php echo (int) $u['id']; ?>" data-task="users.disableTokens"
												data-confirm="<?php echo $this->escape(Text::sprintf('COM_SITEMANAGER_USERS_DISABLE_ONE_CONFIRM', $u['username'])); ?>"
												aria-label="<?php echo $this->escape(Text::sprintf('COM_SITEMANAGER_USERS_DISABLE_LABEL', $u['username'])); ?>"><?php echo Text::_('COM_SITEMANAGER_USERS_DISABLE'); ?></button>
										<?php else : ?>
											<span class="small text-muted"><?php echo Text::_('COM_SITEMANAGER_USERS_ONLY_SUPER'); ?></span>
										<?php endif; ?>
									</td>
								<?php endif; ?>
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
	<?php echo AdminSupport::help(Text::_('COM_SITEMANAGER_HELP_USERS'), Text::_('COM_SITEMANAGER_USERS_HELP'), 'mb-3'); ?>
	<?php endif; ?>
</div>
