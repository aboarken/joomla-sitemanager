<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Admin\AdminSupport;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Permissions;
use Aboarken\Component\Sitemanager\Administrator\Service\PermissionUsage;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Aboarken\Component\Sitemanager\Administrator\View\Features\HtmlView $this */
$disabled = $this->canAdmin ? '' : ' disabled';
$current  = array_values(array_filter($this->groups, fn ($g) => $g['id'] === $this->group))[0] ?? ['title' => ''];
?>
<div class="sitemanager">
	<?php echo AdminSupport::intro(Text::_('COM_SITEMANAGER_FEATURES_INTRO_SHORT')); ?>

	<?php if ($this->broad) : ?>
		<div class="alert alert-warning" role="alert" id="sm-broad-groups">
			<span class="icon-exclamation-triangle" aria-hidden="true"></span>
			<?php echo Text::sprintf('COM_SITEMANAGER_WARN_BROAD_GROUPS', $this->escape(implode(', ', $this->broad))); ?>
		</div>
	<?php endif; ?>

	<div class="row">
		<div class="col-xl-3 mb-3 sm-groups-col">
			<div class="card">
				<?php echo AdminSupport::cardHeader('users', Text::_('COM_SITEMANAGER_USER_GROUPS')); ?>
				<div class="card-body">
					<?php echo AdminSupport::help(Text::_('COM_SITEMANAGER_HELP_HOW_GROUPS'), '<p class="small mb-0">' . Text::_('COM_SITEMANAGER_USER_GROUPS_DESC') . '</p>', 'mb-3 small'); ?>
				</div>
				<nav class="list-group list-group-flush sm-group-list" aria-label="<?php echo $this->escape(Text::_('COM_SITEMANAGER_USER_GROUPS')); ?>">
					<?php foreach ($this->groups as $g) : ?>
						<a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center<?php echo $g['id'] === $this->group ? ' active' : ''; ?>"
							<?php echo $g['id'] === $this->group ? 'aria-current="true"' : ''; ?>
							href="<?php echo Route::_('index.php?option=com_sitemanager&view=features&group=' . $g['id']); ?>">
							<span style="padding-left: <?php echo $g['level']; ?>rem"><?php echo $this->escape($g['title']); ?></span>
							<?php if (!$g['switched']) : ?>
								<span class="badge bg-secondary" title="<?php echo $this->escape(Text::_('COM_SITEMANAGER_GROUP_SWITCHED_OFF')); ?>"><?php echo Text::_('COM_SITEMANAGER_GROUP_OFF_SHORT'); ?><span class="visually-hidden"> (<?php echo $this->escape(Text::_('COM_SITEMANAGER_GROUP_SWITCHED_OFF')); ?>)</span></span>
							<?php elseif ($g['on'] > 0) : ?>
								<span class="badge <?php echo $g['critical'] ? 'bg-danger' : 'bg-success'; ?>" title="<?php echo $this->escape(Text::plural('COM_SITEMANAGER_GROUP_PERMISSIONS_ON', $g['on'])); ?>" aria-hidden="true"><?php echo $g['on']; ?></span>
								<span class="visually-hidden"><?php echo $this->escape(Text::plural('COM_SITEMANAGER_GROUP_PERMISSIONS_ON', $g['on'])); ?><?php echo $g['critical'] ? ', ' . $this->escape(Text::_('COM_SITEMANAGER_PERMS_CRITICAL_ON')) : ''; ?></span>
							<?php else : ?>
								<span class="badge bg-secondary" title="<?php echo $this->escape(Text::_('COM_SITEMANAGER_GROUP_NO_ACCESS')); ?>" aria-hidden="true">0</span>
								<span class="visually-hidden"><?php echo $this->escape(Text::_('COM_SITEMANAGER_GROUP_NO_ACCESS')); ?></span>
							<?php endif; ?>
						</a>
					<?php endforeach; ?>
				</nav>
			</div>

			<?php if ($this->canSeeUsers) : ?>
			<div class="card mt-3 sm-check-user" id="sm-check-user">
				<?php echo AdminSupport::cardHeader('search', Text::_('COM_SITEMANAGER_CHECK_USER')); ?>
				<div class="card-body">
					<p class="small text-muted"><?php echo Text::_('COM_SITEMANAGER_CHECK_USER_DESC'); ?></p>
					<form action="<?php echo Route::_('index.php?option=com_sitemanager&view=features'); ?>#sm-check-user" method="get" class="mb-3">
						<input type="hidden" name="option" value="com_sitemanager">
						<input type="hidden" name="view" value="features">
						<input type="hidden" name="group" value="<?php echo (int) $this->group; ?>">
						<div class="mb-2">
							<label for="sm-check" class="form-label small"><?php echo Text::_('COM_SITEMANAGER_CHECK_USER_LABEL'); ?></label>
							<input type="text" class="form-control" id="sm-check" name="check" value="<?php echo $this->escape($this->check); ?>" maxlength="150">
						</div>
						<button type="submit" class="btn btn-primary w-100"><span class="icon-search" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_CHECK_USER_BUTTON'); ?></button>
					</form>

					<?php if ($this->check !== '' && $this->checked === null) : ?>
						<div class="alert alert-warning"><?php echo Text::sprintf('COM_SITEMANAGER_CHECK_USER_NOT_FOUND', $this->escape($this->check)); ?></div>
					<?php elseif ($this->checked !== null) : ?>
						<?php $u = $this->checked; ?>
						<h3 class="h6"><?php echo $this->escape($u['name'] . ' (' . $u['username'] . ', #' . $u['id'] . ')'); ?>
							<?php if ($u['blocked']) : ?><span class="badge bg-secondary"><?php echo Text::_('COM_SITEMANAGER_CHECK_USER_BLOCKED'); ?></span><?php endif; ?>
						</h3>
						<p class="small mb-2"><?php echo Text::_('COM_SITEMANAGER_CHECK_USER_GROUPS'); ?>
							<?php foreach ($u['groups'] as $g) : ?>
								<span class="badge <?php echo $g['inherited'] ? 'bg-light text-dark border' : 'bg-info'; ?>" <?php echo $g['inherited'] ? 'title="' . $this->escape(Text::_('COM_SITEMANAGER_CHECK_USER_INHERITED')) . '"' : ''; ?>><?php echo $this->escape($g['title']); ?><?php echo $g['inherited'] ? ' *' : ''; ?></span>
							<?php endforeach; ?>
						</p>
						<p class="small text-muted"><?php echo Text::_('COM_SITEMANAGER_CHECK_USER_INHERITED_NOTE'); ?></p>

						<h4 class="h6 mt-3"><?php echo Text::_('COM_SITEMANAGER_CHECK_USER_CONNECT'); ?></h4>
						<ul class="list-unstyled small mb-3">
							<?php foreach ($u['connect'] as $check => $fine) : ?>
								<li class="<?php echo $fine ? '' : 'text-danger'; ?>">
									<span class="icon-<?php echo $fine ? 'check text-success' : 'times'; ?>" aria-hidden="true"></span>
									<?php echo Text::_('COM_SITEMANAGER_CHECK_USER_CONNECT_' . strtoupper($check) . ($fine ? '_OK' : '_MISSING')); ?>
								</li>
							<?php endforeach; ?>
						</ul>

						<?php if (!$u['access']) : ?>
							<div class="alert alert-secondary mb-0"><?php echo Text::_('COM_SITEMANAGER_CHECK_USER_NOTHING'); ?></div>
						<?php else : ?>
							<ul class="list-group list-group-flush small sm-check-list">
							<?php foreach ($u['access'] as $key => $a) : ?>
								<?php
								$labels = $this->items[$key] ?? [];
								$show   = static function (?array $list) use ($labels): string {
									if ($list === null) {
										return '<strong>' . Text::_('COM_SITEMANAGER_CHECK_USER_ALL') . '</strong>';
									}

									if (!$list) {
										return '<span class="text-muted">—</span>';
									}

									return implode(', ', array_map(static fn ($i) => htmlspecialchars((string) ($labels[$i] ?? $i), ENT_QUOTES, 'UTF-8'), $list));
								};
								$critical = Features::isCritical($key);
								?>
								<li class="list-group-item px-0<?php echo $critical ? ' sm-check-critical' : ''; ?>">
									<div class="d-flex flex-wrap justify-content-between align-items-start column-gap-2">
										<strong class="<?php echo $critical ? 'text-danger' : ''; ?>"><?php echo Text::_('COM_SITEMANAGER_FEATURE_' . strtoupper($key)); ?><?php if ($critical) : ?><span class="visually-hidden"> (<?php echo Text::_('COM_SITEMANAGER_RISK_CRITICAL'); ?>)</span><?php endif; ?></strong>
										<span class="badge bg-<?php echo AdminSupport::modeClass($a['mode']); ?>"><?php echo Text::_('COM_SITEMANAGER_MODE_' . strtoupper(Features::modeName($a['mode']))); ?></span>
									</div>
									<div class="text-muted"><?php echo Text::_('COM_SITEMANAGER_CHECK_USER_FROM'); ?>: <?php echo $this->escape(implode(', ', array_map(fn ($g, $m) => ($this->groupTitles[$g] ?? '#' . $g) . ' (' . Text::_('COM_SITEMANAGER_MODE_' . strtoupper(Features::modeName($m))) . ')', array_keys($a['groups']), $a['groups']))); ?></div>
									<div class="sm-wrap"><?php echo Text::_('COM_SITEMANAGER_CHECK_USER_READ'); ?>: <?php echo $show($a['read']); ?></div>
									<?php if ($a['mode'] >= Features::WRITE) : ?>
										<div class="sm-wrap"><?php echo Text::_('COM_SITEMANAGER_CHECK_USER_WRITE'); ?>: <?php echo $show($a['write']); ?></div>
										<?php if ($a['mode'] >= Features::MODIFY) : ?>
											<div class="sm-wrap"><?php echo Text::_('COM_SITEMANAGER_CHECK_USER_MODIFY'); ?>: <?php echo $show($a['modify'] ?? []); ?></div>
										<?php endif; ?>
										<div><?php echo Text::_('COM_SITEMANAGER_APPROVAL'); ?>: <?php echo Text::_(Features::approvalLocked($key) ? 'COM_SITEMANAGER_APPROVAL_LOCKED' : 'COM_SITEMANAGER_APPROVAL_' . strtoupper($a['approval'] ?? 'default')); ?></div>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
						<?php endif; ?>
					<?php endif; ?>
				</div>
			</div>
			<?php endif; ?>
		</div>

		<div class="col-xl-9 sm-perms-col">
			<form action="<?php echo Route::_('index.php?option=com_sitemanager&view=features&group=' . $this->group); ?>" method="post" name="adminForm" id="adminForm" class="sm-features-form">
			<div class="card mb-3">
				<?php echo AdminSupport::cardHeader('lock', Text::sprintf('COM_SITEMANAGER_PERMISSIONS_OF', $this->escape($current['title']))); ?>
				<div class="card-body">
					<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 sm-perms-head">
						<div class="d-flex flex-wrap align-items-center gap-2 small">
							<?php echo AdminSupport::modeCounts(array_column($this->permissions, 'mode')); ?>
							<?php if (!empty($current['critical'])) : ?>
								<span class="badge bg-danger"><span class="icon-exclamation-triangle" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_PERMS_CRITICAL_ON'); ?></span>
							<?php endif; ?>
						</div>
						<div class="d-flex flex-wrap align-items-center gap-3">
							<div class="form-check form-switch mb-0">
								<input class="form-check-input" type="checkbox" role="switch" id="sm-only-on">
								<label class="form-check-label small" for="sm-only-on"><?php echo Text::_('COM_SITEMANAGER_PERMS_ONLY_ON'); ?></label>
							</div>
							<?php if ($this->canAdmin && !empty($current['on'])) : ?>
								<button type="submit" form="sm-all-off-form" class="btn btn-sm btn-danger"><span class="icon-power-off" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_ALL_OFF'); ?></button>
							<?php endif; ?>
						</div>
					</div>
					<div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-3 border-top sm-group-switch">
						<?php if ($current['switched']) : ?>
							<span class="badge bg-success"><span class="icon-power-off" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_GROUP_SWITCH_ON'); ?></span>
							<span class="small text-muted"><?php echo $current['until'] > 0 ? Text::sprintf('COM_SITEMANAGER_GROUP_SWITCH_UNTIL', AdminSupport::date(gmdate('Y-m-d H:i:s', $current['until']))) : Text::_('COM_SITEMANAGER_GROUP_SWITCH_ON_DESC'); ?></span>
							<?php if ($this->canAdmin) : ?>
								<span class="d-flex flex-wrap align-items-center gap-2 ms-auto">
									<label for="sm-group-duration" class="small"><?php echo Text::_('COM_SITEMANAGER_DASH_EXTEND'); ?></label>
									<select id="sm-group-duration" name="duration" form="sm-group-on-form" class="form-select form-select-sm w-auto">
										<?php foreach ([3600, 14400, 86400, 604800, 0] as $sec) : ?>
											<option value="<?php echo $sec; ?>"><?php echo Text::_('COM_SITEMANAGER_DURATION_' . $sec); ?></option>
										<?php endforeach; ?>
									</select>
									<button type="submit" form="sm-group-on-form" class="btn btn-sm btn-primary"><?php echo Text::_('COM_SITEMANAGER_GROUP_SWITCH_SET'); ?></button>
									<button type="submit" form="sm-group-off-form" class="btn btn-sm btn-outline-danger"><?php echo Text::_('COM_SITEMANAGER_GROUP_SWITCH_TURN_OFF'); ?></button>
								</span>
							<?php endif; ?>
						<?php else : ?>
							<span class="badge bg-secondary"><span class="icon-power-off" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_GROUP_SWITCH_OFF'); ?></span>
							<span class="small text-muted"><?php echo Text::_('COM_SITEMANAGER_GROUP_SWITCH_OFF_DESC'); ?></span>
							<?php if ($this->canAdmin) : ?>
								<span class="d-flex flex-wrap align-items-center gap-2 ms-auto">
									<label for="sm-group-duration" class="small"><?php echo Text::_('COM_SITEMANAGER_DASH_TURN_ON_FOR'); ?></label>
									<select id="sm-group-duration" name="duration" form="sm-group-on-form" class="form-select form-select-sm w-auto">
										<?php foreach ([3600, 14400, 86400, 604800, 0] as $sec) : ?>
											<option value="<?php echo $sec; ?>"><?php echo Text::_('COM_SITEMANAGER_DURATION_' . $sec); ?></option>
										<?php endforeach; ?>
									</select>
									<button type="submit" form="sm-group-on-form" class="btn btn-sm btn-success"><?php echo Text::_('COM_SITEMANAGER_DASH_TURN_ON'); ?></button>
								</span>
							<?php endif; ?>
						<?php endif; ?>
					</div>
					<div class="form-check mt-3 sm-own-only">
						<input type="hidden" name="own_only_shown" value="1">
						<input class="form-check-input" type="checkbox" id="sm-own-only" name="own_only" value="1"<?php echo $this->ownOnly ? ' checked' : ''; ?><?php echo $disabled; ?>>
						<label class="form-check-label small" for="sm-own-only"><?php echo Text::_('COM_SITEMANAGER_OWN_ONLY'); ?></label>
						<div class="small text-muted"><?php echo Text::_('COM_SITEMANAGER_OWN_ONLY_DESC'); ?></div>
					</div>
					<?php echo AdminSupport::help(Text::_('COM_SITEMANAGER_HELP_HOW_PERMISSIONS'), '<p class="small">' . Text::_('COM_SITEMANAGER_FEATURES_INTRO') . '</p><p class="small mb-0">' . Text::_('COM_SITEMANAGER_APPROVAL_HELP') . '</p>', 'mt-3 mb-0 small'); ?>
				</div>
			</div>

			<div class="sm-switchboard">
			<?php foreach ([Features::RISK_LOW, Features::RISK_MEDIUM, Features::RISK_HIGH, Features::RISK_CRITICAL] as $level) : ?>
				<?php $keys = array_values(array_filter(array_keys($this->permissions), static fn ($k) => Features::risk($k) === $level)); ?>
				<?php if (!$keys) {
					continue;
				} ?>
				<section class="card mb-3 sm-perm-section" aria-labelledby="sm-level-<?php echo $level; ?>">
					<div class="card-header flex-wrap align-items-center gap-2">
						<h2 id="sm-level-<?php echo $level; ?>"><span class="badge bg-<?php echo AdminSupport::riskClass($level); ?>"><?php echo Text::_('COM_SITEMANAGER_RISK_' . strtoupper($level)); ?><span class="visually-hidden"> <?php echo Text::_('COM_SITEMANAGER_RISK_LABEL'); ?></span></span></h2>
						<span class="small text-muted fw-normal"><?php echo Text::_('COM_SITEMANAGER_PERMS_LEVEL_' . strtoupper($level)); ?></span>
					</div>
					<div class="sm-perm-list">
					<?php foreach ($keys as $key) : ?>
						<?php
						$f        = $this->permissions[$key];
						$max      = Features::maxMode($key);
						$critical = Features::isCritical($key);
						$name     = 'permissions[' . $key . ']';
						$scoped   = Permissions::isScoped($key);
						$items    = $this->items[$key] ?? [];
						$chosen   = $f['scope'] ?? [];
						?>
						<?php
						$risky   = \in_array(Features::risk($key), [Features::RISK_HIGH, Features::RISK_CRITICAL], true);
						$acts    = $this->actions[$key] ?? [];
						$allowed = $f['actions'] ?? null;
						$suggest = $this->suggestions[$key] ?? null;
						?>
						<div class="sm-perm" data-critical="<?php echo Features::needsPassword($key) ? 1 : 0; ?>" data-risky="<?php echo $risky ? 1 : 0; ?>" data-initial="<?php echo (int) $f['mode']; ?>">
							<div class="sm-perm-name">
								<h3 class="h6 mb-1 sm-feature-name"><?php echo Text::_('COM_SITEMANAGER_FEATURE_' . strtoupper($key)); ?></h3>
								<div class="small text-muted"><?php echo Text::_('COM_SITEMANAGER_FEATURE_' . strtoupper($key) . '_DESC'); ?></div>
								<?php if ($critical) : ?>
									<div class="small text-danger mt-1"><span class="icon-exclamation-triangle" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_CRITICAL_WARNING'); ?></div>
								<?php endif; ?>
								<?php if (!empty($f['expired'])) : ?>
									<div class="small text-muted mt-1 sm-expired"><span class="icon-clock" aria-hidden="true"></span> <?php echo Text::sprintf('COM_SITEMANAGER_PERM_EXPIRED', AdminSupport::date(gmdate('Y-m-d H:i:s', (int) $f['expired']))); ?></div>
								<?php endif; ?>
								<?php if ($suggest !== null) : ?>
									<div class="small mt-1 sm-suggest">
										<span class="icon-info-circle" aria-hidden="true"></span>
										<?php echo $suggest['lower'] === Features::OFF ? Text::sprintf('COM_SITEMANAGER_SUGGEST_UNUSED', PermissionUsage::DAYS) : Text::sprintf('COM_SITEMANAGER_SUGGEST_READ_ONLY', PermissionUsage::DAYS); ?>
										<?php if ($this->canAdmin) : ?>
											<button type="submit" form="sm-tighten-form" name="tighten" value="<?php echo $key . ':' . $suggest['lower']; ?>" class="btn btn-sm btn-outline-primary py-0 ms-1">
												<?php echo Text::_($suggest['lower'] === Features::OFF ? 'COM_SITEMANAGER_SUGGEST_TURN_OFF' : 'COM_SITEMANAGER_SUGGEST_LOWER_READ'); ?>
											</button>
										<?php endif; ?>
									</div>
								<?php endif; ?>
								<?php if ($key === 'pages' && !$this->builders) : ?>
									<div class="small text-warning mt-1"><?php echo Text::_('COM_SITEMANAGER_NO_BUILDER'); ?></div>
								<?php endif; ?>
							</div>
							<div class="sm-perm-mode">
								<fieldset class="btn-group btn-group-sm sm-mode text-nowrap" role="radiogroup">
									<legend class="visually-hidden"><?php echo Text::_('COM_SITEMANAGER_POSITION'); ?>: <?php echo Text::_('COM_SITEMANAGER_FEATURE_' . strtoupper($key)); ?></legend>
									<?php foreach ([Features::OFF, Features::READ, Features::WRITE, Features::MODIFY] as $mode) : ?>
										<?php if ($mode > $max) {
											continue;
										} ?>
										<?php $id = 'sm-' . $key . '-' . $mode; ?>
										<input type="radio" class="btn-check" name="<?php echo $name; ?>[mode]" id="<?php echo $id; ?>" value="<?php echo $mode; ?>"
											<?php echo $f['mode'] === $mode ? 'checked' : ''; ?><?php echo $disabled; ?>>
										<label class="btn text-nowrap btn-outline-<?php echo $mode === Features::OFF ? 'secondary' : ($mode === Features::READ ? 'info' : ($critical || $mode === Features::MODIFY ? 'danger' : 'warning')); ?>" for="<?php echo $id; ?>"<?php echo $mode > Features::OFF ? ' title="' . $this->escape(Text::_('COM_SITEMANAGER_MODE_' . strtoupper(Features::modeName($mode)) . '_DESC')) . '"' : ''; ?>>
											<?php echo Text::_('COM_SITEMANAGER_MODE_' . strtoupper(Features::modeName($mode))); ?>
										</label>
									<?php endforeach; ?>
								</fieldset>
							</div>
							<div class="sm-perm-settings">
								<div class="small text-muted sm-perm-off"><?php echo Text::_('COM_SITEMANAGER_PERMS_NO_ACCESS'); ?></div>
								<div class="sm-perm-on">
									<div class="sm-scope" data-permission="<?php echo $key; ?>">
										<?php if (!$scoped) : ?>
											<div class="small text-muted"><?php echo Text::_('COM_SITEMANAGER_LIMITED_TO'); ?>: <?php echo Text::_('COM_SITEMANAGER_SCOPE_EVERYTHING'); ?></div>
										<?php else : ?>
											<label for="sm-limit-<?php echo $key; ?>" class="form-label small text-muted mb-0"><?php echo Text::_('COM_SITEMANAGER_LIMITED_TO'); ?></label>
											<select class="form-select form-select-sm sm-limit" id="sm-limit-<?php echo $key; ?>" name="<?php echo $name; ?>[limit]"<?php echo $disabled; ?>>
												<option value="all"<?php echo $f['scope'] === null ? ' selected' : ''; ?>><?php echo Text::_('COM_SITEMANAGER_SCOPE_ALL_' . strtoupper(Permissions::SCOPED[$key])); ?></option>
												<option value="some"<?php echo $f['scope'] !== null ? ' selected' : ''; ?>><?php echo Text::_('COM_SITEMANAGER_SCOPE_SOME_' . strtoupper(Permissions::SCOPED[$key])); ?></option>
											</select>
											<div class="sm-scope-items mt-2"<?php echo $f['scope'] === null ? ' hidden' : ''; ?>>
												<?php if ($items) : ?>
													<?php if (\count($items) > 8) : ?>
														<input type="search" class="form-control form-control-sm mb-1 sm-scope-filter" placeholder="<?php echo $this->escape(Text::_('JSEARCH_FILTER')); ?>" aria-label="<?php echo $this->escape(Text::_('JSEARCH_FILTER')); ?>">
													<?php endif; ?>
													<?php if (Permissions::SCOPED[$key] === 'tables') : ?>
														<?php
														// Tables that share the first word of their name, usually one extension's tables
														$families = [];

														foreach (array_keys($items) as $table) {
															$family            = explode('_', substr((string) $table, 3), 2)[0];
															$families[$family] = ($families[$family] ?? 0) + 1;
														}

														ksort($families);
														?>
														<label for="sm-tick-family-<?php echo $key; ?>" class="visually-hidden"><?php echo Text::_('COM_SITEMANAGER_SCOPE_TICK_FAMILY'); ?></label>
														<select class="form-select form-select-sm mb-1 sm-tick-family" id="sm-tick-family-<?php echo $key; ?>"<?php echo $disabled; ?>>
															<option value=""><?php echo Text::_('COM_SITEMANAGER_SCOPE_TICK_FAMILY'); ?></option>
															<?php foreach ($families as $family => $count) : ?>
																<option value="<?php echo $this->escape('#__' . $family); ?>"><?php echo $this->escape('#__' . $family . ($count > 1 ? '… (' . $count . ')' : '')); ?></option>
															<?php endforeach; ?>
														</select>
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
													<div class="small text-muted mt-1"><?php echo Text::_('COM_SITEMANAGER_SCOPE_HINT_' . strtoupper($key)); ?></div>
												<?php else : ?>
													<div class="small text-warning"><?php echo Text::_('COM_SITEMANAGER_SCOPE_NOTHING_' . strtoupper(Permissions::SCOPED[$key])); ?></div>
												<?php endif; ?>
											</div>
										<?php endif; ?>
									</div>
									<?php if ($scoped && $risky) : ?>
										<div class="small text-muted mt-1 sm-all-hint"><?php echo Text::_('COM_SITEMANAGER_SCOPE_ALL_PASSWORD'); ?></div>
									<?php endif; ?>
									<?php if ($acts) : ?>
										<div class="mt-2 sm-acts-box">
											<label for="sm-acts-<?php echo $key; ?>" class="form-label small text-muted mb-0"><?php echo Text::_('COM_SITEMANAGER_ALLOWED_ACTIONS'); ?></label>
											<select class="form-select form-select-sm sm-acts" id="sm-acts-<?php echo $key; ?>" name="<?php echo $name; ?>[acts]"<?php echo $disabled; ?>>
												<option value="all"<?php echo $allowed === null ? ' selected' : ''; ?>><?php echo Text::_('COM_SITEMANAGER_ACTIONS_ALL'); ?></option>
												<option value="some"<?php echo $allowed !== null ? ' selected' : ''; ?>><?php echo Text::_('COM_SITEMANAGER_ACTIONS_SOME'); ?></option>
											</select>
											<div class="sm-acts-items mt-2"<?php echo $allowed === null ? ' hidden' : ''; ?>>
												<div class="border rounded p-2" style="max-height: 14rem; overflow: auto">
													<?php // Grouped by the position an action needs; a group above the chosen position is not offered ?>
													<?php foreach ([Features::READ, Features::WRITE, Features::MODIFY] as $needs) : ?>
														<?php
														$group = array_filter($acts, fn ($actName) => (int) ($this->actionLevels[$key][$actName] ?? Features::READ) === $needs, ARRAY_FILTER_USE_KEY);
														$above = $needs > max(Features::READ, (int) $f['mode']);

														if (!$group) {
															continue;
														}
														?>
														<fieldset class="sm-act-group mb-2" data-level="<?php echo $needs; ?>"<?php echo $above ? ' hidden' : ''; ?>>
															<legend class="small fw-bold mb-1"><?php echo Text::_('COM_SITEMANAGER_ACTIONS_GROUP_' . strtoupper(Features::modeName($needs))); ?></legend>
															<?php foreach ($group as $actName => $label) : ?>
																<?php $aid = 'sm-act-' . $key . '-' . $actName; ?>
																<div class="form-check sm-act" data-level="<?php echo $needs; ?>"<?php echo $above ? ' hidden' : ''; ?>>
																	<input class="form-check-input" type="checkbox" id="<?php echo $aid; ?>" name="<?php echo $name; ?>[actions][]" value="<?php echo $this->escape($actName); ?>"
																		<?php echo \in_array($actName, $allowed ?? [], true) && !$above ? 'checked' : ''; ?><?php echo $disabled ?: ($above ? ' disabled' : ''); ?>>
																	<label class="form-check-label small" for="<?php echo $aid; ?>"><?php echo $this->escape($label); ?></label>
																</div>
															<?php endforeach; ?>
														</fieldset>
													<?php endforeach; ?>
												</div>
												<div class="small text-muted mt-1 sm-acts-above" hidden><?php echo Text::_('COM_SITEMANAGER_ACTIONS_ABOVE'); ?></div>
												<div class="small text-muted mt-1"><?php echo Text::_('COM_SITEMANAGER_ACTIONS_HINT'); ?></div>
											</div>
										</div>
									<?php endif; ?>
									<div class="mt-2 sm-expire-box">
										<?php $until = (int) ($f['until'] ?? 0); ?>
										<label for="sm-expire-<?php echo $key; ?>" class="form-label small text-muted mb-0"><?php echo Text::_('COM_SITEMANAGER_TIME_LIMIT'); ?></label>
										<input type="hidden" name="<?php echo $name; ?>[seen_until]" value="<?php echo $until; ?>">
										<select class="form-select form-select-sm sm-expire" id="sm-expire-<?php echo $key; ?>" name="<?php echo $name; ?>[expire]" data-until="<?php echo $until; ?>"<?php echo $disabled; ?>>
											<?php if ($until > 0) : ?>
												<option value="keep" selected><?php echo Text::sprintf('COM_SITEMANAGER_TIME_LIMIT_UNTIL', AdminSupport::date(gmdate('Y-m-d H:i:s', $until))); ?></option>
											<?php endif; ?>
											<option value="0"<?php echo $until > 0 ? '' : ' selected'; ?>><?php echo Text::_('COM_SITEMANAGER_TIME_LIMIT_NONE'); ?></option>
											<?php foreach ([3600, 14400, 86400, 604800] as $sec) : ?>
												<option value="<?php echo $sec; ?>"><?php echo Text::sprintf('COM_SITEMANAGER_TIME_LIMIT_FOR', Text::_('COM_SITEMANAGER_DURATION_' . $sec)); ?></option>
											<?php endforeach; ?>
										</select>
									</div>
									<?php if ($max >= Features::WRITE) : ?>
										<div class="mt-2 sm-approval-box">
										<?php if (Features::approvalLocked($key)) : ?>
											<div class="small text-muted"><?php echo Text::_('COM_SITEMANAGER_APPROVAL'); ?>: <span class="badge bg-danger"><?php echo Text::_('COM_SITEMANAGER_APPROVAL_LOCKED'); ?></span></div>
										<?php else : ?>
											<?php $approval = $f['approval'] ?? Features::APPROVAL_DEFAULT; ?>
											<label for="sm-approval-<?php echo $key; ?>" class="form-label small text-muted mb-0"><?php echo Text::_('COM_SITEMANAGER_APPROVAL'); ?></label>
											<select class="form-select form-select-sm sm-approval" id="sm-approval-<?php echo $key; ?>" name="<?php echo $name; ?>[approval]"<?php echo $disabled; ?>>
												<?php foreach ([Features::APPROVAL_DEFAULT, Features::APPROVAL_ALWAYS, Features::APPROVAL_NONE] as $opt) : ?>
													<option value="<?php echo $opt; ?>"<?php echo $approval === $opt ? ' selected' : ''; ?>><?php echo Text::_('COM_SITEMANAGER_APPROVAL_' . strtoupper($opt)); ?></option>
												<?php endforeach; ?>
											</select>
										<?php endif; ?>
										</div>
									<?php endif; ?>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
					</div>
				</section>
			<?php endforeach; ?>
			</div>

			<div class="alert alert-danger sm-password-box" id="sm-password-box" role="alert" hidden>
				<h2 class="alert-heading h5"><span class="icon-exclamation-triangle" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_CRITICAL_TITLE'); ?></h2>
				<p><?php echo Text::_('COM_SITEMANAGER_CRITICAL_PASSWORD_DESC'); ?></p>
				<label for="sm-password" class="form-label"><?php echo Text::_('COM_SITEMANAGER_YOUR_PASSWORD'); ?></label>
				<input type="password" class="form-control w-auto" name="password" id="sm-password" autocomplete="current-password">
			</div>

			<input type="hidden" name="group" value="<?php echo (int) $this->group; ?>">
			<input type="hidden" name="task" value="features.save">
			<?php echo HTMLHelper::_('form.token'); ?>
			</form>
			<?php if ($this->canAdmin) : ?>
				<?php // Turning on again while the group is on sets a new time limit, counted from now ?>
				<?php foreach ($current['switched'] ? ['on' => 'groupOn', 'off' => 'groupOff'] : ['on' => 'groupOn'] as $name => $task) : ?>
					<form action="<?php echo Route::_('index.php?option=com_sitemanager&view=features&group=' . $this->group); ?>" method="post" id="sm-group-<?php echo $name; ?>-form">
						<input type="hidden" name="group" value="<?php echo (int) $this->group; ?>">
						<input type="hidden" name="task" value="features.<?php echo $task; ?>">
						<?php echo HTMLHelper::_('form.token'); ?>
					</form>
				<?php endforeach; ?>
			<?php endif; ?>
			<?php if ($this->canAdmin && $this->suggestions) : ?>
				<form action="<?php echo Route::_('index.php?option=com_sitemanager&view=features&group=' . $this->group); ?>" method="post" id="sm-tighten-form">
					<input type="hidden" name="group" value="<?php echo (int) $this->group; ?>">
					<input type="hidden" name="task" value="features.tighten">
					<?php echo HTMLHelper::_('form.token'); ?>
				</form>
			<?php endif; ?>
			<?php if ($this->canAdmin && !empty($current['on'])) : ?>
				<form action="<?php echo Route::_('index.php?option=com_sitemanager&view=features&group=' . $this->group); ?>" method="post" id="sm-all-off-form" data-sm-confirm="<?php echo $this->escape(Text::sprintf('COM_SITEMANAGER_ALL_OFF_CONFIRM', $current['title'])); ?>">
					<input type="hidden" name="group" value="<?php echo (int) $this->group; ?>">
					<input type="hidden" name="task" value="features.allOff">
					<?php echo HTMLHelper::_('form.token'); ?>
				</form>
			<?php endif; ?>
		</div>
	</div>
</div>
