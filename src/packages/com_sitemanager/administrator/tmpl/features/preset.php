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
$label = Text::_('COM_SITEMANAGER_PRESET_' . strtoupper($this->preset));
?>
<div class="sitemanager">
	<div class="card <?php echo $this->presetNeedsPassword ? 'border-danger' : ''; ?>">
		<div class="card-body">
			<h2 class="card-title h4"><?php echo Text::sprintf('COM_SITEMANAGER_PRESET_SUMMARY_TITLE', $label); ?></h2>
			<p><?php echo Text::_('COM_SITEMANAGER_PRESET_' . strtoupper($this->preset) . '_DESC'); ?></p>
			<?php if (!$this->presetChanges) : ?>
				<p class="text-muted"><?php echo Text::_('COM_SITEMANAGER_MSG_NO_CHANGES'); ?></p>
			<?php else : ?>
				<table class="table table-sm w-auto">
					<thead><tr>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_FEATURE'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_RISK'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_PRESET_FROM'); ?></th>
						<th scope="col"><?php echo Text::_('COM_SITEMANAGER_PRESET_TO'); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ($this->presetChanges as $c) : ?>
						<?php $risk = Features::risk($c['key']); ?>
						<tr class="<?php echo $c['critical'] ? 'table-danger' : ''; ?>">
							<td><?php echo Text::_('COM_SITEMANAGER_FEATURE_' . strtoupper($c['key'])); ?></td>
							<td><span class="badge bg-<?php echo AdminSupport::riskClass($risk); ?>"><?php echo Text::_('COM_SITEMANAGER_RISK_' . strtoupper($risk)); ?></span></td>
							<td><?php echo Text::_('COM_SITEMANAGER_MODE_' . strtoupper(Features::modeName($c['from']))); ?></td>
							<td><strong><?php echo Text::_('COM_SITEMANAGER_MODE_' . strtoupper(Features::modeName($c['to']))); ?></strong></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<form action="<?php echo Route::_('index.php?option=com_sitemanager'); ?>" method="post">
				<?php if ($this->presetNeedsPassword) : ?>
					<div class="alert alert-danger">
						<h3 class="alert-heading h5"><span class="icon-exclamation-triangle" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_CRITICAL_TITLE'); ?></h3>
						<p><?php echo Text::_('COM_SITEMANAGER_CRITICAL_PASSWORD_DESC'); ?></p>
						<label for="sm-password" class="form-label"><?php echo Text::_('COM_SITEMANAGER_YOUR_PASSWORD'); ?></label>
						<input type="password" class="form-control w-auto" name="password" id="sm-password" autocomplete="current-password" required>
					</div>
				<?php endif; ?>
				<button type="submit" class="btn <?php echo $this->presetNeedsPassword ? 'btn-danger' : 'btn-primary'; ?>"<?php echo $this->canAdmin && $this->presetChanges ? '' : ' disabled'; ?>><?php echo Text::sprintf('COM_SITEMANAGER_PRESET_APPLY', $label); ?></button>
				<a href="<?php echo Route::_('index.php?option=com_sitemanager&view=features'); ?>" class="btn btn-secondary"><?php echo Text::_('JCANCEL'); ?></a>
				<input type="hidden" name="task" value="features.preset">
				<input type="hidden" name="preset" value="<?php echo $this->escape($this->preset); ?>">
				<input type="hidden" name="confirmed" value="1">
				<?php echo HTMLHelper::_('form.token'); ?>
			</form>
		</div>
	</div>
</div>
