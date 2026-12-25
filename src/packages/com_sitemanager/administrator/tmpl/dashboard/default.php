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
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;

/** @var \Aboarken\Component\Sitemanager\Administrator\View\Dashboard\HtmlView $this */
$d      = $this->data;
$action = Route::_('index.php?option=com_sitemanager');
$token  = HTMLHelper::_('form.token');
?>
<div class="sitemanager">
	<?php echo AdminSupport::intro(Text::_('COM_SITEMANAGER_DASH_INTRO')); ?>

	<?php
	$stats = [
		['power-off', $d['master'] ? Text::_('COM_SITEMANAGER_DASH_MASTER_IS_ON') : Text::_('COM_SITEMANAGER_DASH_MASTER_IS_OFF'), Text::_('COM_SITEMANAGER_DASH_MASTER'), '#sm-master', $d['master'] ? 'text-success' : ''],
		['users', $d['people'] !== null ? (string) $d['people']['total'] : '—', Text::_('COM_SITEMANAGER_DASH_WHO'), '#sm-who', ''],
		['clock', (string) \count($d['pending']), Text::_('COM_SITEMANAGER_DASH_PENDING'), Route::_('index.php?option=com_sitemanager&view=approvals'), $d['pending'] ? 'text-warning' : ''],
		['list', $d['log'] ? AdminSupport::date($d['log'][0]->created) : '—', Text::_('COM_SITEMANAGER_DASH_LAST_ACTION'), Route::_('index.php?option=com_sitemanager&view=logs'), ''],
	];
	?>
	<div class="card mb-3 sm-stats">
		<?php echo AdminSupport::cardHeader('tachometer-alt', Text::_('COM_SITEMANAGER')); ?>
		<nav class="quick-icons px-3 pb-3" aria-label="<?php echo $this->escape(Text::_('COM_SITEMANAGER')); ?>">
			<ul class="nav flex-wrap">
				<?php foreach ($stats as [$icon, $value, $label, $link, $class]) : ?>
					<?php echo AdminSupport::quickIcon($icon, $value, $label, $link, $class); ?>
				<?php endforeach; ?>
			</ul>
		</nav>
	</div>
	<?php if ($d['stopped']) : ?>
		<div class="alert alert-danger" role="alert">
			<h2 class="alert-heading h4"><span class="icon-exclamation-triangle" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_DASH_STOPPED'); ?></h2>
			<p><?php echo Text::_('COM_SITEMANAGER_DASH_STOPPED_DESC'); ?></p>
			<?php if ($d['stopFile']) : ?>
				<p class="mb-2"><strong><?php echo Text::_('COM_SITEMANAGER_DASH_STOP_FILE_PRESENT'); ?></strong></p>
			<?php endif; ?>
			<?php if ($this->canAdmin) : ?>
				<form action="<?php echo $action; ?>" method="post" class="d-inline">
					<button type="submit" class="btn btn-outline-danger"><?php echo Text::_('COM_SITEMANAGER_DASH_CLEAR_STOP'); ?></button>
					<input type="hidden" name="task" value="dashboard.clearStop"><?php echo $token; ?>
				</form>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if (!PluginHelper::isEnabled('system', 'sitemanager')) : ?>
		<div class="alert alert-danger"><?php echo Text::_('COM_SITEMANAGER_WARN_SYSTEM_PLUGIN_OFF'); ?>
			<a href="<?php echo Route::_('index.php?option=com_plugins&view=plugins&filter[folder]=system&filter[search]=sitemanager'); ?>"><?php echo Text::_('COM_SITEMANAGER_OPEN_PLUGINS'); ?></a>
		</div>
	<?php endif; ?>

	<?php foreach ($d['plugins'] as $p) : ?>
		<?php if (!$p['enabled']) : ?>
			<div class="alert alert-warning"><?php echo $p['folder'] === 'user' ? Text::_('COM_SITEMANAGER_WARN_USER_PLUGIN_OFF') : Text::sprintf('COM_SITEMANAGER_WARN_PLUGIN_OFF', Text::_($p['name'])); ?>
				<a href="<?php echo Route::_('index.php?option=com_plugins&view=plugins&filter[folder]=' . $p['folder'] . '&filter[search]=' . $p['element']); ?>"><?php echo Text::_('COM_SITEMANAGER_OPEN_PLUGINS'); ?></a>
			</div>
		<?php endif; ?>
	<?php endforeach; ?>
	<?php if (!$d['urls']['https']) : ?>
		<div class="alert alert-warning"><?php echo Text::_('COM_SITEMANAGER_WARN_NO_HTTPS'); ?></div>
	<?php endif; ?>
	<?php if ($d['superTokens']) : ?>
		<div class="alert alert-warning" role="alert" id="sm-super-token">
			<span class="icon-exclamation-triangle" aria-hidden="true"></span>
			<?php echo Text::plural('COM_SITEMANAGER_WARN_SUPER_TOKEN', count($d['superTokens']), $this->escape(implode(', ', $d['superTokens']))); ?>
			<a class="alert-link" href="<?php echo Route::_('index.php?option=com_sitemanager&view=connect'); ?>#sm-account"><?php echo Text::_('COM_SITEMANAGER_WARN_SUPER_TOKEN_LINK'); ?></a>
			· <a class="alert-link" href="<?php echo Route::_('index.php?option=com_sitemanager&view=users'); ?>"><?php echo Text::_('COM_SITEMANAGER_DASH_WHO_MANAGE'); ?></a>
		</div>
	<?php endif; ?>

	<div class="row g-3">
		<div class="col-lg-7">
			<div id="sm-master" class="card h-100 sm-master">
				<?php echo AdminSupport::cardHeader('power-off', Text::_('COM_SITEMANAGER_DASH_MASTER')); ?>
				<div class="card-body">
					<?php if ($d['master']) : ?>
						<p><span class="badge bg-success"><?php echo Text::_('COM_SITEMANAGER_DASH_MASTER_IS_ON'); ?></span>
							<?php if ($d['until'] > 0) : ?>
								<?php echo Text::sprintf('COM_SITEMANAGER_DASH_UNTIL', AdminSupport::date(gmdate('Y-m-d H:i:s', $d['until']))); ?>
							<?php else : ?>
								<?php echo Text::_('COM_SITEMANAGER_DASH_UNTIL_OFF'); ?>
							<?php endif; ?>
						</p>
						<div class="alert alert-warning py-2"><?php echo Text::_('COM_SITEMANAGER_WARN_MASTER_ON'); ?></div>
						<?php if ($this->canAdmin) : ?>
							<form action="<?php echo $action; ?>" method="post" class="d-inline">
								<button type="submit" class="btn btn-secondary"><?php echo Text::_('COM_SITEMANAGER_DASH_TURN_OFF'); ?></button>
								<input type="hidden" name="task" value="dashboard.masterOff"><?php echo $token; ?>
							</form>
						<?php endif; ?>
					<?php else : ?>
						<p><span class="badge bg-secondary"><?php echo Text::_('COM_SITEMANAGER_DASH_MASTER_IS_OFF'); ?></span></p>
						<p><?php echo Text::_('COM_SITEMANAGER_DASH_MASTER_OFF_DESC'); ?></p>
					<?php endif; ?>
					<p class="small text-muted mt-2 mb-0"><?php echo Text::_('COM_SITEMANAGER_DASH_MASTER_SCOPE'); ?></p>
					<?php if ($this->canAdmin && !$d['stopped']) : ?>
						<form action="<?php echo $action; ?>" method="post" class="row g-2 align-items-end mt-2">
							<div class="col-auto">
								<label for="sm-duration" class="form-label"><?php echo Text::_($d['master'] ? 'COM_SITEMANAGER_DASH_EXTEND' : 'COM_SITEMANAGER_DASH_TURN_ON_FOR'); ?></label>
								<select id="sm-duration" name="duration" class="form-select">
									<?php foreach ([3600, 14400, 86400, 604800, 0] as $sec) : ?>
										<option value="<?php echo $sec; ?>"><?php echo Text::_('COM_SITEMANAGER_DURATION_' . $sec); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-auto">
								<button type="submit" class="btn btn-primary"><?php echo Text::_('COM_SITEMANAGER_DASH_TURN_ON'); ?></button>
							</div>
							<input type="hidden" name="task" value="dashboard.masterOn"><?php echo $token; ?>
						</form>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<div class="col-lg-5">
			<div class="card h-100">
				<?php echo AdminSupport::cardHeader('exclamation-triangle', Text::_('COM_SITEMANAGER_DASH_EMERGENCY')); ?>
				<div class="card-body">
					<div class="text-center">
					<p><?php echo Text::_('COM_SITEMANAGER_DASH_EMERGENCY_DESC'); ?></p>
					<form action="<?php echo $action; ?>" method="post" class="sm-stop-form">
						<button type="submit" class="btn btn-danger btn-lg">
							<span class="icon-power-off" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_STOP_NOW'); ?>
						</button>
						<input type="hidden" name="task" value="dashboard.stop"><?php echo $token; ?>
					</form>
					<p class="small text-muted mt-2 mb-0"><?php echo Text::_('COM_SITEMANAGER_DASH_STOP_FILE_HINT'); ?></p>
					</div>
				</div>
			</div>
		</div>
	</div>

	<div class="row g-3 mt-1">
		<div class="col-lg-7">
			<div class="card">
				<?php echo AdminSupport::cardHeader('lock', Text::_('COM_SITEMANAGER_DASH_FEATURES'), '<a class="btn btn-sm btn-outline-primary text-nowrap" href="' . Route::_('index.php?option=com_sitemanager&view=features') . '">' . Text::_('COM_SITEMANAGER_DASH_EDIT_FEATURES') . '</a>'); ?>
				<div class="card-body">
					<?php $people = $d['people']; ?>
					<?php if ($people === null) : ?>
						<h3 class="h6" id="sm-who"><?php echo Text::_('COM_SITEMANAGER_DASH_WHO'); ?></h3>
						<p class="small text-muted"><?php echo Text::_('COM_SITEMANAGER_DASH_WHO_NO_RIGHT'); ?></p>
					<?php else : ?>
					<h3 class="h6" id="sm-who"><?php echo Text::_('COM_SITEMANAGER_DASH_WHO'); ?>
						<span class="badge bg-secondary"><?php echo (int) $people['total']; ?></span>
						<a class="small fw-normal ms-1" href="<?php echo Route::_('index.php?option=com_sitemanager&view=users'); ?>"><?php echo Text::_('COM_SITEMANAGER_DASH_WHO_MANAGE'); ?></a>
					</h3>
					<?php $table = function (array $list) use ($d): void { ?>
						<div class="table-responsive">
							<table class="table table-sm align-middle sm-who">
								<thead>
									<tr>
										<th scope="col"><?php echo Text::_('COM_SITEMANAGER_DASH_WHO_USER'); ?></th>
										<th scope="col"><?php echo Text::_('COM_SITEMANAGER_DASH_WHO_ACCESS'); ?></th>
										<th scope="col"><?php echo Text::_('COM_SITEMANAGER_DASH_WHO_CONNECT'); ?></th>
									</tr>
								</thead>
								<tbody>
								<?php foreach ($list as $u) : ?>
									<?php $missing = array_keys(array_filter($u['connect'], static fn ($fine) => !$fine)); ?>
									<tr>
										<td>
											<a href="<?php echo Route::_('index.php?option=com_sitemanager&view=features&check=' . rawurlencode($u['username'])); ?>#sm-check-user"><?php echo $this->escape($u['name']); ?></a>
											<div class="small text-muted"><?php echo $this->escape($u['username']); ?>
												· <?php echo $this->escape(implode(', ', array_map(static fn ($g) => $d['groupTitles'][$g] ?? ('#' . $g), $u['via']))); ?></div>
										</td>
										<td>
											<?php echo AdminSupport::modeCounts($u['modes'], true); ?>
											<?php if ($u['critical']) : ?>
												<div class="small text-danger mt-1"><span class="icon-exclamation-triangle" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_PERMS_CRITICAL_ON'); ?></div>
											<?php endif; ?>
										</td>
										<td>
											<?php if (!$missing) : ?>
												<span class="badge bg-success"><?php echo Text::_('COM_SITEMANAGER_DASH_WHO_READY'); ?></span>
											<?php else : ?>
												<span class="badge bg-secondary"><?php echo Text::_('COM_SITEMANAGER_DASH_WHO_NOT_READY'); ?></span>
												<div class="small"><?php echo implode('; ', array_map(static fn ($m) => Text::_('COM_SITEMANAGER_DASH_WHO_MISSING_' . strtoupper($m)), $missing)); ?></div>
											<?php endif; ?>
											<div class="small text-muted"><?php echo $u['lastUse'] ? Text::sprintf('COM_SITEMANAGER_DASH_WHO_LAST', AdminSupport::date($u['lastUse'])) : Text::_('COM_SITEMANAGER_DASH_WHO_NEVER'); ?></div>
										</td>
									</tr>
								<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php }; ?>
					<?php if (!$people['users']) : ?>
						<p class="small text-muted"><?php echo Text::_($people['waiting'] ? 'COM_SITEMANAGER_DASH_WHO_NOBODY' : 'COM_SITEMANAGER_DASH_WHO_NONE'); ?></p>
					<?php else : ?>
						<p class="small text-muted mb-2"><?php echo Text::_('COM_SITEMANAGER_DASH_WHO_DESC'); ?></p>
						<?php $table($people['users']); ?>
						<?php if ($people['total'] > count($people['users'])) : ?>
							<p class="small"><?php echo Text::sprintf('COM_SITEMANAGER_DASH_WHO_MORE', $people['total'] - count($people['users'])); ?></p>
						<?php endif; ?>
					<?php endif; ?>
					<?php if ($people['waiting']) : ?>
						<details class="mb-2" id="sm-who-waiting">
							<summary><?php echo Text::plural('COM_SITEMANAGER_DASH_WHO_N_WAITING', $people['waitingTotal']); ?></summary>
							<p class="small text-muted mt-2 mb-2"><?php echo Text::_('COM_SITEMANAGER_DASH_WHO_WAITING_DESC'); ?></p>
							<?php $table($people['waiting']); ?>
							<?php if ($people['waitingTotal'] > count($people['waiting'])) : ?>
								<p class="small"><?php echo Text::sprintf('COM_SITEMANAGER_DASH_WHO_MORE', $people['waitingTotal'] - count($people['waiting'])); ?></p>
							<?php endif; ?>
						</details>
					<?php endif; ?>
					<?php if ($people['blocked']) : ?>
						<p class="small text-muted"><?php echo Text::plural('COM_SITEMANAGER_DASH_WHO_N_BLOCKED', $people['blocked']); ?></p>
					<?php endif; ?>
					<?php endif; ?>
					<h3 class="h6 mt-3 mb-0"><?php echo Text::_('COM_SITEMANAGER_DASH_WHO_PER_PERMISSION'); ?></h3>
				</div>
				<div class="table-responsive">
					<table class="table table-sm align-middle mb-0 sm-per-permission">
						<caption class="visually-hidden"><?php echo Text::_('COM_SITEMANAGER_DASH_WHO_PER_PERMISSION'); ?></caption>
						<thead>
							<tr>
								<th scope="col"><?php echo Text::_('COM_SITEMANAGER_FEATURE'); ?></th>
								<th scope="col"><?php echo Text::_('COM_SITEMANAGER_DASH_RISK'); ?></th>
								<th scope="col" class="text-end"><?php echo Text::_('COM_SITEMANAGER_POSITION'); ?></th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ($d['features'] as $key => $f) : ?>
							<?php $risk = Features::risk($key); ?>
							<tr>
								<th scope="row" class="fw-normal"><?php echo Text::_('COM_SITEMANAGER_FEATURE_' . strtoupper($key)); ?>
									<?php if ($f['groups']) : ?>
										<div class="small text-muted"><?php echo $this->escape(implode(', ', $f['groups'])); ?></div>
									<?php endif; ?>
								</th>
								<td><span class="badge bg-<?php echo AdminSupport::riskClass($risk); ?>"><?php echo Text::_('COM_SITEMANAGER_RISK_' . strtoupper($risk)); ?></span></td>
								<td class="text-end"><span class="badge bg-<?php echo AdminSupport::modeClass($f['mode']); ?>"><?php echo Text::_('COM_SITEMANAGER_MODE_' . strtoupper(Features::modeName($f['mode']))); ?></span></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
			<div class="card mt-3">
				<?php echo AdminSupport::cardHeader('clock', Text::_('COM_SITEMANAGER_DASH_PENDING'), '<span class="badge bg-' . ($d['pending'] ? 'warning text-dark' : 'secondary') . '">' . \count($d['pending']) . '</span>'); ?>
				<div class="card-body">
					<?php if ($d['confirmMode'] !== 'approval') : ?>
						<p class="text-muted small"><?php echo Text::_('COM_SITEMANAGER_APPROVALS_MODE_CODE'); ?></p>
					<?php endif; ?>
					<?php if ($d['pending']) : ?>
						<ul>
							<?php foreach (\array_slice($d['pending'], 0, 5) as $p) : ?>
								<li><code><?php echo $this->escape($p->action); ?></code> — <?php echo AdminSupport::date($p->created); ?></li>
							<?php endforeach; ?>
						</ul>
						<a class="btn btn-sm btn-warning" href="<?php echo Route::_('index.php?option=com_sitemanager&view=approvals'); ?>"><?php echo Text::_('COM_SITEMANAGER_DASH_REVIEW_APPROVALS'); ?></a>
					<?php else : ?>
						<?php echo AdminSupport::emptyState('check', Text::_('COM_SITEMANAGER_APPROVALS_NONE')); ?>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<div class="col-lg-5">
			<div class="card mb-3">
				<?php echo AdminSupport::cardHeader('link', Text::_('COM_SITEMANAGER_DASH_CONNECTION'), '<a class="btn btn-sm btn-outline-primary text-nowrap" href="' . Route::_('index.php?option=com_sitemanager&view=connect') . '">' . Text::_('COM_SITEMANAGER_DASH_HOW_TO_CONNECT') . '</a>'); ?>
				<div class="card-body">
					<div class="mb-2"><?php echo AdminSupport::copyField('sm-dash-mcp', $d['urls']['mcp'], Text::_('COM_SITEMANAGER_MCP_URL')); ?></div>
					<div class="mb-2"><?php echo AdminSupport::copyField('sm-dash-rest', $d['urls']['rest'], Text::_('COM_SITEMANAGER_REST_URL')); ?></div>
					<div class="small fw-bold mt-3"><?php echo Text::_('COM_SITEMANAGER_DASH_BACKUP_FOLDER'); ?></div>
					<div class="small"><?php echo AdminSupport::backupLocationHtml(); ?></div>
				</div>
			</div>
			<div class="card">
				<?php echo AdminSupport::cardHeader('search', Text::_('COM_SITEMANAGER_DASH_DETECTED')); ?>
				<div class="card-body">
					<h3 class="h6"><?php echo Text::_('COM_SITEMANAGER_DASH_TEMPLATES'); ?></h3>
					<ul>
						<?php foreach ($d['templates'] as $t) : ?>
							<li><?php echo $this->escape($t['element']); ?><?php if ($t['default']) : ?> <span class="badge bg-info"><?php echo Text::_('COM_SITEMANAGER_DEFAULT'); ?></span><?php endif; ?></li>
						<?php endforeach; ?>
					</ul>
					<h3 class="h6"><?php echo Text::_('COM_SITEMANAGER_DASH_BUILDERS'); ?></h3>
					<?php if ($d['builders']) : ?>
						<ul>
							<?php foreach ($d['builders'] as $b) : ?>
								<li><?php echo $this->escape($b['name'] . ' ' . $b['version']); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<p class="text-muted"><?php echo Text::_('COM_SITEMANAGER_NO_BUILDER'); ?></p>
					<?php endif; ?>
				</div>
			</div>
			<div class="card mt-3">
				<?php echo AdminSupport::cardHeader('list', Text::_('COM_SITEMANAGER_DASH_LAST_ACTIONS'), '<a class="btn btn-sm btn-outline-primary text-nowrap" href="' . Route::_('index.php?option=com_sitemanager&view=logs') . '">' . Text::_('COM_SITEMANAGER_DASH_FULL_LOG') . '</a>'); ?>
					<?php if (!$d['log']) : ?>
						<div class="card-body"><?php echo AdminSupport::emptyState('list', Text::_('COM_SITEMANAGER_LOG_EMPTY')); ?></div>
					<?php else : ?>
						<div class="table-responsive">
							<?php // A narrow column: the user goes under the date, and long action names and targets wrap ?>
							<table class="table align-middle mb-0 sm-last-actions">
								<thead><tr>
									<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_DATE'); ?> / <?php echo Text::_('COM_SITEMANAGER_LOG_USER'); ?></th>
									<th scope="col"><?php echo Text::_('COM_SITEMANAGER_LOG_ACTION'); ?></th>
									<th scope="col" class="text-end"><?php echo Text::_('COM_SITEMANAGER_LOG_RESULT'); ?></th>
								</tr></thead>
								<tbody>
								<?php foreach ($d['log'] as $r) : ?>
									<tr>
										<td><?php echo AdminSupport::date($r->created); ?><div class="small text-muted"><?php echo $this->escape($r->username); ?></div></td>
										<td class="sm-wrap"><code><?php echo str_replace('_', '_<wbr>', $this->escape($r->action)); ?></code><?php if ((string) $r->target !== '') : ?><div class="small text-muted"><?php echo $this->escape(mb_substr($r->target, 0, 60)); ?></div><?php endif; ?></td>
										<td class="text-end"><span class="badge sm-result-<?php echo $this->escape($r->result); ?>"><?php echo Text::_('COM_SITEMANAGER_RESULT_' . strtoupper((string) $r->result)); ?></span></td>
									</tr>
								<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php endif; ?>
			</div>
		</div>
	</div>
</div>
