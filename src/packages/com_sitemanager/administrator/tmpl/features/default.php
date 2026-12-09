<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Admin\AdminSupport;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Permissions;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Aboarken\Component\Sitemanager\Administrator\View\Features\HtmlView $this */
$disabled = $this->canAdmin ? '' : ' disabled';
$current  = array_values(array_filter($this->groups, fn ($g) => $g['id'] === $this->group))[0] ?? ['title' => ''];
?>
<div class="sitemanager">
	<p class="lead"><?php echo Text::_('COM_SITEMANAGER_FEATURES_INTRO'); ?></p>

	<div class="row">
		<div class="col-lg-3 mb-3">
			<div class="card">
				<div class="card-body">
					<h2 class="h5"><?php echo Text::_('COM_SITEMANAGER_USER_GROUPS'); ?></h2>
					<p class="small text-muted"><?php echo Text::_('COM_SITEMANAGER_USER_GROUPS_DESC'); ?></p>
					<nav class="list-group sm-group-list" aria-label="<?php echo $this->escape(Text::_('COM_SITEMANAGER_USER_GROUPS')); ?>">
						<?php foreach ($this->groups as $g) : ?>
							<a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center<?php echo $g['id'] === $this->group ? ' active' : ''; ?>"
								<?php echo $g['id'] === $this->group ? 'aria-current="true"' : ''; ?>
								href="<?php echo Route::_('index.php?option=com_sitemanager&view=features&group=' . $g['id']); ?>">
								<span style="padding-left: <?php echo $g['level']; ?>rem"><?php echo $this->escape($g['title']); ?></span>
								<?php if ($g['on'] > 0) : ?>
									<span class="badge <?php echo $g['critical'] ? 'bg-danger' : 'bg-success'; ?>" title="<?php echo $this->escape(Text::plural('COM_SITEMANAGER_GROUP_PERMISSIONS_ON', $g['on'])); ?>"><?php echo $g['on']; ?></span>
								<?php else : ?>
									<span class="badge bg-secondary" title="<?php echo $this->escape(Text::_('COM_SITEMANAGER_GROUP_NO_ACCESS')); ?>">0</span>
								<?php endif; ?>
							</a>
						<?php endforeach; ?>
					</nav>
				</div>
			</div>
		</div>

		<div class="col-lg-9">
			<h2 class="h4"><?php echo Text::sprintf('COM_SITEMANAGER_PERMISSIONS_OF', $this->escape($current['title'])); ?></h2>

			<form action="<?php echo Route::_('index.php?option=com_sitemanager&view=features&group=' . $this->group); ?>" method="post" name="adminForm" id="adminForm" class="sm-features-form">
				<div class="table-responsive">
					<table class="table align-middle sm-switchboard">
						<caption class="visually-hidden"><?php echo Text::sprintf('COM_SITEMANAGER_PERMISSIONS_OF', $this->escape($current['title'])); ?></caption>
						<thead>
							<tr>
								<th scope="col"><?php echo Text::_('COM_SITEMANAGER_FEATURE'); ?></th>
								<th scope="col"><?php echo Text::_('COM_SITEMANAGER_RISK'); ?></th>
								<th scope="col"><?php echo Text::_('COM_SITEMANAGER_POSITION'); ?></th>
								<th scope="col" class="w-30"><?php echo Text::_('COM_SITEMANAGER_LIMITED_TO'); ?></th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ($this->permissions as $key => $f) : ?>
							<?php
							$risk     = Features::risk($key);
							$max      = Features::maxMode($key);
							$critical = Features::isCritical($key);
							$name     = 'permissions[' . $key . ']';
							$scoped   = Permissions::isScoped($key);
							$items    = $this->items[$key] ?? [];
							$chosen   = $f['scope'] ?? [];
							?>
							<tr class="sm-risk-<?php echo $risk; ?>" data-critical="<?php echo $critical ? 1 : 0; ?>" data-initial="<?php echo (int) $f['mode']; ?>">
								<th scope="row">
									<span class="sm-feature-name"><?php echo Text::_('COM_SITEMANAGER_FEATURE_' . strtoupper($key)); ?></span>
									<div class="small fw-normal text-muted"><?php echo Text::_('COM_SITEMANAGER_FEATURE_' . strtoupper($key) . '_DESC'); ?></div>
									<?php if ($critical) : ?>
										<div class="small fw-normal text-danger"><span class="icon-exclamation-triangle" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_CRITICAL_WARNING'); ?></div>
									<?php endif; ?>
									<?php if ($key === 'pages' && !$this->builders) : ?>
										<div class="small fw-normal text-warning"><?php echo Text::_('COM_SITEMANAGER_NO_BUILDER'); ?></div>
									<?php endif; ?>
								</th>
								<td><span class="badge bg-<?php echo AdminSupport::riskClass($risk); ?>"><?php echo Text::_('COM_SITEMANAGER_RISK_' . strtoupper($risk)); ?></span></td>
								<td>
									<fieldset class="btn-group btn-group-sm sm-mode text-nowrap" role="radiogroup">
										<legend class="visually-hidden"><?php echo Text::_('COM_SITEMANAGER_POSITION'); ?></legend>
										<?php foreach ([Features::OFF, Features::READ, Features::WRITE] as $mode) : ?>
											<?php if ($mode > $max) {
												continue;
											} ?>
											<?php $id = 'sm-' . $key . '-' . $mode; ?>
											<input type="radio" class="btn-check" name="<?php echo $name; ?>[mode]" id="<?php echo $id; ?>" value="<?php echo $mode; ?>"
												<?php echo $f['mode'] === $mode ? 'checked' : ''; ?><?php echo $disabled; ?>>
											<label class="btn text-nowrap btn-outline-<?php echo $mode === Features::OFF ? 'secondary' : ($mode === Features::READ ? 'info' : ($critical ? 'danger' : 'warning')); ?>" for="<?php echo $id; ?>">
												<?php echo Text::_('COM_SITEMANAGER_MODE_' . strtoupper(Features::modeName($mode))); ?>
											</label>
										<?php endforeach; ?>
									</fieldset>
								</td>
								<td class="sm-scope" data-permission="<?php echo $key; ?>">
									<?php if (!$scoped) : ?>
										<span class="text-muted small"><?php echo Text::_('COM_SITEMANAGER_SCOPE_EVERYTHING'); ?></span>
									<?php else : ?>
										<label for="sm-limit-<?php echo $key; ?>" class="visually-hidden"><?php echo Text::_('COM_SITEMANAGER_LIMITED_TO'); ?></label>
										<select class="form-select form-select-sm sm-limit" id="sm-limit-<?php echo $key; ?>" name="<?php echo $name; ?>[limit]"<?php echo $disabled; ?>>
											<option value="all"<?php echo $f['scope'] === null ? ' selected' : ''; ?>><?php echo Text::_('COM_SITEMANAGER_SCOPE_ALL_' . strtoupper(Permissions::SCOPED[$key])); ?></option>
											<option value="some"<?php echo $f['scope'] !== null ? ' selected' : ''; ?>><?php echo Text::_('COM_SITEMANAGER_SCOPE_SOME_' . strtoupper(Permissions::SCOPED[$key])); ?></option>
										</select>
										<div class="sm-scope-items mt-2"<?php echo $f['scope'] === null ? ' hidden' : ''; ?>>
											<?php if ($items) : ?>
												<?php if (\count($items) > 8) : ?>
													<input type="search" class="form-control form-control-sm mb-1 sm-scope-filter" placeholder="<?php echo $this->escape(Text::_('JSEARCH_FILTER')); ?>" aria-label="<?php echo $this->escape(Text::_('JSEARCH_FILTER')); ?>">
												<?php endif; ?>
												<div class="border rounded p-2 sm-scope-list" style="max-height: 14rem; overflow: auto">
													<?php foreach ($items as $itemKey => $label) : ?>
														<?php $cid = 'sm-item-' . $key . '-' . md5((string) $itemKey); ?>
														<div class="form-check">
															<input class="form-check-input" type="checkbox" id="<?php echo $cid; ?>" name="<?php echo $name; ?>[items][]" value="<?php echo $this->escape((string) $itemKey); ?>"
																<?php echo \in_array((string) $itemKey, $chosen, true) ? 'checked' : ''; ?><?php echo $disabled; ?>>
															<label class="form-check-label small" for="<?php echo $cid; ?>"><?php echo $this->escape($label); ?></label>
														</div>
													<?php endforeach; ?>
												</div>
												<div class="small text-muted mt-1"><?php echo Text::_('COM_SITEMANAGER_SCOPE_HINT_' . strtoupper(Permissions::SCOPED[$key])); ?></div>
											<?php else : ?>
												<div class="small text-warning"><?php echo Text::_('COM_SITEMANAGER_SCOPE_NOTHING_' . strtoupper(Permissions::SCOPED[$key])); ?></div>
											<?php endif; ?>
										</div>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<div class="alert alert-danger sm-password-box" id="sm-password-box" hidden>
					<h2 class="alert-heading h5"><span class="icon-exclamation-triangle" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_CRITICAL_TITLE'); ?></h2>
					<p><?php echo Text::_('COM_SITEMANAGER_CRITICAL_PASSWORD_DESC'); ?></p>
					<label for="sm-password" class="form-label"><?php echo Text::_('COM_SITEMANAGER_YOUR_PASSWORD'); ?></label>
					<input type="password" class="form-control w-auto" name="password" id="sm-password" autocomplete="current-password">
				</div>

				<?php if ($this->canAdmin) : ?>
					<button type="submit" class="btn btn-success"><span class="icon-save" aria-hidden="true"></span> <?php echo Text::_('JSAVE'); ?></button>
				<?php endif; ?>
				<input type="hidden" name="group" value="<?php echo (int) $this->group; ?>">
				<input type="hidden" name="task" value="features.save">
				<?php echo HTMLHelper::_('form.token'); ?>
			</form>
		</div>
	</div>
</div>
