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

/** @var \Aboarken\Component\Sitemanager\Administrator\View\Features\HtmlView $this */
$disabled = $this->canAdmin ? '' : ' disabled';
?>
<div class="sitemanager">
	<p class="lead"><?php echo Text::_('COM_SITEMANAGER_FEATURES_INTRO'); ?></p>

	<div class="card mb-3">
		<div class="card-body">
			<h2 class="h5"><?php echo Text::_('COM_SITEMANAGER_PRESETS'); ?></h2>
			<form action="<?php echo Route::_('index.php?option=com_sitemanager'); ?>" method="post" class="d-flex flex-wrap gap-2">
				<?php foreach (['look', 'editor', 'designer', 'full'] as $preset) : ?>
					<button type="submit" name="preset" value="<?php echo $preset; ?>" class="btn <?php echo $preset === 'full' ? 'btn-outline-danger' : 'btn-outline-primary'; ?>"<?php echo $disabled; ?>
						title="<?php echo $this->escape(Text::_('COM_SITEMANAGER_PRESET_' . strtoupper($preset) . '_DESC')); ?>">
						<?php echo Text::_('COM_SITEMANAGER_PRESET_' . strtoupper($preset)); ?>
					</button>
				<?php endforeach; ?>
				<input type="hidden" name="task" value="features.preset">
				<?php echo HTMLHelper::_('form.token'); ?>
			</form>
			<p class="small text-muted mt-2 mb-0"><?php echo Text::_('COM_SITEMANAGER_PRESETS_DESC'); ?></p>
		</div>
	</div>

	<form action="<?php echo Route::_('index.php?option=com_sitemanager&view=features'); ?>" method="post" name="adminForm" id="adminForm" class="sm-features-form">
		<div class="table-responsive">
			<table class="table align-middle sm-switchboard">
				<caption class="visually-hidden"><?php echo Text::_('COM_SITEMANAGER_TITLE_FEATURES'); ?></caption>
				<thead>
					<tr>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_FEATURE'); ?></th>
						<th scope="col" class="w-10"><?php echo Text::_('COM_SITEMANAGER_RISK'); ?></th>
						<th scope="col" class="w-25"><?php echo Text::_('COM_SITEMANAGER_POSITION'); ?></th>
						<th scope="col" class="w-20"><?php echo Text::_('COM_SITEMANAGER_GROUPS'); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ($this->features as $key => $f) : ?>
					<?php
					$risk     = Features::risk($key);
					$max      = Features::maxMode($key);
					$critical = Features::isCritical($key);
					$name     = 'features[' . $key . ']';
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
							<fieldset class="btn-group btn-group-sm sm-mode" role="radiogroup">
								<legend class="visually-hidden"><?php echo Text::_('COM_SITEMANAGER_POSITION'); ?></legend>
								<?php foreach ([Features::OFF, Features::READ, Features::WRITE] as $mode) : ?>
									<?php if ($mode > $max) {
										continue;
									} ?>
									<?php $id = 'sm-' . $key . '-' . $mode; ?>
									<input type="radio" class="btn-check" name="<?php echo $name; ?>[mode]" id="<?php echo $id; ?>" value="<?php echo $mode; ?>"
										<?php echo $f['mode'] === $mode ? 'checked' : ''; ?><?php echo $disabled; ?>>
									<label class="btn btn-outline-<?php echo $mode === Features::OFF ? 'secondary' : ($mode === Features::READ ? 'info' : ($critical ? 'danger' : 'warning')); ?>" for="<?php echo $id; ?>">
										<?php echo Text::_('COM_SITEMANAGER_MODE_' . strtoupper(Features::modeName($mode))); ?>
									</label>
								<?php endforeach; ?>
							</fieldset>
						</td>
						<td>
							<label for="sm-groups-<?php echo $key; ?>" class="visually-hidden"><?php echo Text::_('COM_SITEMANAGER_GROUPS'); ?></label>
							<select multiple class="form-select form-select-sm sm-groups" size="3" id="sm-groups-<?php echo $key; ?>" name="<?php echo $name; ?>[groups][]"<?php echo $disabled; ?>>
								<?php foreach ($this->groups as $g) : ?>
									<option value="<?php echo $g['id']; ?>" <?php echo \in_array($g['id'], $f['groups'], true) ? 'selected' : ''; ?>><?php echo $this->escape($g['title']); ?></option>
								<?php endforeach; ?>
							</select>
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
		<input type="hidden" name="task" value="features.save">
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
</div>
