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
// Codex (also used by the ChatGPT desktop app) reads TOML; the name is limited to [a-z0-9-], a valid bare key
$codex = '[mcp_servers.' . $name . "]\n"
    . 'url = ' . json_encode($mcp, JSON_UNESCAPED_SLASHES) . "\n"
    . 'http_headers = { "Authorization" = "Bearer YOUR_TOKEN" }';
$deepseekGuide = 'https://api-docs.deepseek.com/quick_start/agent_integrations/claude_code/';
?>
<div class="sitemanager sm-connect">
	<?php if (!$this->urls['https']) : ?>
		<div class="alert alert-warning"><?php echo Text::_('COM_SITEMANAGER_WARN_NO_HTTPS'); ?></div>
	<?php endif; ?>

	<div class="card border-warning mb-4" id="sm-account">
		<div class="card-body">
			<h2 class="h5"><span class="icon-exclamation-triangle text-warning" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_CONNECT_ACCOUNT'); ?></h2>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_ACCOUNT_WHY'); ?></p>
			<ol class="mb-2">
				<?php for ($i = 1; $i <= 7; $i++) : ?>
					<li class="mb-1"><?php echo Text::_('COM_SITEMANAGER_CONNECT_ACCOUNT_' . $i); ?></li>
				<?php endfor; ?>
			</ol>
			<p class="small text-muted mb-0"><?php echo Text::_('COM_SITEMANAGER_CONNECT_ACCOUNT_SUPER'); ?></p>
		</div>
	</div>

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
			<h2 class="h5"><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_WAYS'); ?></h2>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAYS_INTRO'); ?></p>
			<div class="table-responsive">
				<table class="table table-sm">
					<thead>
						<tr>
							<th scope="col"><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAY'); ?></th>
							<th scope="col"><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAY_FOR'); ?></th>
							<th scope="col"><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAY_NEEDS'); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach (['CLAUDE_CODE', 'DESKTOP', 'CHATGPT', 'GEMINI', 'DEEPSEEK', 'OTHER', 'REST'] as $way) : ?>
							<tr>
								<th scope="row"><a href="#sm-way-<?php echo strtolower($way); ?>"><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAY_' . $way); ?></a></th>
								<td><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAY_' . $way . '_FOR'); ?></td>
								<td><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAY_' . $way . '_NEEDS'); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAYS_SAME'); ?></p>
			<ul>
				<li><?php echo Text::_('COM_SITEMANAGER_MCP_URL'); ?>: <code class="user-select-all"><?php echo $this->escape($mcp); ?></code></li>
				<li><?php echo Text::_('COM_SITEMANAGER_REST_URL'); ?>: <code class="user-select-all"><?php echo $this->escape($rest); ?></code></li>
				<li><?php echo Text::_('COM_SITEMANAGER_CONNECT_HEADER'); ?>: <code class="user-select-all">Authorization: Bearer YOUR_TOKEN</code></li>
			</ul>
			<?php if ($this->urls['long'] !== $rest) : ?>
				<p class="small text-muted"><?php echo Text::sprintf('COM_SITEMANAGER_CONNECT_SHORT_URLS', '<code class="user-select-all">' . $this->escape($this->urls['long']) . '</code>'); ?></p>
			<?php endif; ?>
			<div class="alert alert-info"><?php echo Text::_('COM_SITEMANAGER_CONNECT_TOKEN_NOTE'); ?></div>

			<h3 class="h6 mt-4" id="sm-way-claude_code"><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAY_CLAUDE_CODE'); ?></h3>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_CLAUDE_CODE_DESC'); ?></p>
			<pre class="sm-pre user-select-all">claude mcp add --transport http <?php echo $this->escape($name); ?> <?php echo $this->escape($mcp); ?> --header "Authorization: Bearer YOUR_TOKEN"</pre>
			<p><?php echo Text::sprintf('COM_SITEMANAGER_CONNECT_CLAUDE_CODE_AFTER', $this->escape($name)); ?></p>

			<h3 class="h6 mt-4" id="sm-way-desktop"><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAY_DESKTOP'); ?></h3>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_DESKTOP_DESC'); ?></p>
			<ol>
				<li><?php echo Text::_('COM_SITEMANAGER_CONNECT_DESKTOP_1'); ?></li>
				<li><?php echo Text::_('COM_SITEMANAGER_CONNECT_DESKTOP_2'); ?></li>
				<li><?php echo Text::_('COM_SITEMANAGER_CONNECT_DESKTOP_3'); ?></li>
				<li><?php echo Text::_('COM_SITEMANAGER_CONNECT_DESKTOP_4'); ?></li>
			</ol>
			<pre class="sm-pre user-select-all"><?php echo $this->escape($desktop); ?></pre>

			<h3 class="h6 mt-4" id="sm-way-chatgpt"><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAY_CHATGPT'); ?></h3>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_CHATGPT_DESC'); ?></p>
			<pre class="sm-pre user-select-all"><?php echo $this->escape($codex); ?></pre>
			<p><?php echo Text::sprintf('COM_SITEMANAGER_CONNECT_CHATGPT_AFTER', $this->escape($name)); ?></p>

			<h3 class="h6 mt-4" id="sm-way-gemini"><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAY_GEMINI'); ?></h3>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_GEMINI_DESC'); ?></p>
			<pre class="sm-pre user-select-all">gemini mcp add --transport http --scope user --header "Authorization: Bearer YOUR_TOKEN" <?php echo $this->escape($name); ?> <?php echo $this->escape($mcp); ?></pre>
			<p><?php echo Text::sprintf('COM_SITEMANAGER_CONNECT_GEMINI_AFTER', $this->escape($name)); ?></p>

			<h3 class="h6 mt-4" id="sm-way-deepseek"><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAY_DEEPSEEK'); ?></h3>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_DEEPSEEK_DESC'); ?></p>
			<p><a href="<?php echo $this->escape($deepseekGuide); ?>" target="_blank" rel="noopener noreferrer"><?php echo Text::_('COM_SITEMANAGER_CONNECT_DEEPSEEK_GUIDE'); ?></a></p>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_DEEPSEEK_AFTER'); ?></p>

			<h3 class="h6 mt-4" id="sm-way-other"><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAY_OTHER'); ?></h3>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_OTHER_DESC'); ?></p>
			<pre class="sm-pre user-select-all"><?php echo $this->escape($native); ?></pre>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_OTHER_AFTER'); ?></p>

			<h3 class="h6 mt-4" id="sm-way-rest"><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAY_REST'); ?></h3>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_REST_DESC'); ?></p>
			<pre class="sm-pre user-select-all">curl -H "Authorization: Bearer YOUR_TOKEN" <?php echo $this->escape($rest); ?>site</pre>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_REST_AFTER'); ?></p>
		</li>
		<li>
			<h2 class="h5"><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_CHECK'); ?></h2>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_CHECK_DESC'); ?></p>
			<ul>
				<li><?php echo Text::_('COM_SITEMANAGER_CONNECT_CHECK_401'); ?></li>
				<li><?php echo Text::_('COM_SITEMANAGER_CONNECT_CHECK_403'); ?></li>
				<li><?php echo Text::_('COM_SITEMANAGER_CONNECT_CHECK_NONE'); ?></li>
			</ul>
		</li>
		<li>
			<h2 class="h5"><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_STOP'); ?></h2>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_STOP_DESC'); ?></p>
		</li>
	</ol>
</div>
