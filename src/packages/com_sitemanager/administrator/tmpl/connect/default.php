<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Aboarken\Component\Sitemanager\Administrator\View\Connect\HtmlView $this */
$rest = $this->urls['rest'];
$mcp  = $this->urls['mcp'];
$name = 'sitemanager-' . $this->site;
$desktop = json_encode([
    'mcpServers' => [
        $name => [
            'command' => 'npx',
            'args'    => ['-y', 'mcp-remote', $mcp, '--header', 'Authorization:${AUTH_HEADER}'],
            'env'     => ['AUTH_HEADER' => 'Bearer YOUR_TOKEN'],
        ],
    ],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
$native = json_encode([
    'mcpServers' => [
        $name => [
            'type'    => 'http',
            'url'     => $mcp,
            'headers' => ['Authorization' => 'Bearer YOUR_TOKEN'],
        ],
    ],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
?>
<div class="sitemanager sm-connect">
	<?php if (!$this->urls['https']) : ?>
		<div class="alert alert-warning"><?php echo Text::_('COM_SITEMANAGER_WARN_NO_HTTPS'); ?></div>
	<?php endif; ?>

	<ol class="sm-steps">
		<li>
			<h2 class="h5"><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_PLUGINS'); ?></h2>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_PLUGINS_DESC'); ?></p>
			<ul>
				<?php foreach ($this->plugins as $p) : ?>
					<li>
						<?php echo Text::_($p['name']); ?>:
						<?php if ($p['enabled']) : ?>
							<span class="badge bg-success"><?php echo Text::_('JENABLED'); ?></span>
						<?php else : ?>
							<span class="badge bg-danger"><?php echo Text::_('JDISABLED'); ?></span>
						<?php endif; ?>
						<?php if ($p['id']) : ?>
							— <a href="<?php echo Route::_('index.php?option=com_plugins&task=plugin.edit&extension_id=' . $p['id']); ?>"><?php echo Text::_('COM_SITEMANAGER_OPEN_PLUGIN'); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</li>
		<li>
			<h2 class="h5"><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_TOKEN'); ?></h2>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_TOKEN_DESC'); ?></p>
			<a class="btn btn-outline-primary btn-sm" href="<?php echo Route::_('index.php?option=com_users&task=user.edit&id=' . $this->userId); ?>"><?php echo Text::_('COM_SITEMANAGER_CONNECT_OPEN_PROFILE'); ?></a>
		</li>
		<li>
			<h2 class="h5"><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_MASTER'); ?></h2>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_MASTER_DESC'); ?></p>
			<a class="btn btn-outline-primary btn-sm" href="<?php echo Route::_('index.php?option=com_sitemanager&view=features'); ?>"><?php echo Text::_('COM_SITEMANAGER_TITLE_FEATURES'); ?></a>
			<a class="btn btn-outline-primary btn-sm" href="<?php echo Route::_('index.php?option=com_sitemanager&view=dashboard'); ?>"><?php echo Text::_('COM_SITEMANAGER_TITLE_DASHBOARD'); ?></a>
		</li>
		<li>
			<h2 class="h5"><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_REST'); ?></h2>
			<p><?php echo Text::_('COM_SITEMANAGER_REST_URL'); ?>: <code class="user-select-all"><?php echo $this->escape($rest); ?></code></p>
			<pre class="sm-pre user-select-all">curl -H "Authorization: Bearer YOUR_TOKEN" <?php echo $this->escape($rest); ?>site</pre>
		</li>
		<li>
			<h2 class="h5"><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_CLAUDE_CODE'); ?></h2>
			<p><?php echo Text::_('COM_SITEMANAGER_MCP_URL'); ?>: <code class="user-select-all"><?php echo $this->escape($mcp); ?></code></p>
			<pre class="sm-pre user-select-all">claude mcp add --transport http <?php echo $this->escape($name); ?> <?php echo $this->escape($mcp); ?> --header "Authorization: Bearer YOUR_TOKEN"</pre>
		</li>
		<li>
			<h2 class="h5"><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_DESKTOP'); ?></h2>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_DESKTOP_DESC'); ?></p>
			<pre class="sm-pre user-select-all"><?php echo $this->escape($desktop); ?></pre>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_OTHER_DESC'); ?></p>
			<pre class="sm-pre user-select-all"><?php echo $this->escape($native); ?></pre>
		</li>
		<li>
			<h2 class="h5"><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_STOP'); ?></h2>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_STOP_DESC'); ?></p>
		</li>
	</ol>
</div>
