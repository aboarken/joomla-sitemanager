<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Aboarken\Component\Sitemanager\Administrator\View\Connect\HtmlView $this */
$rest = $this->urls['rest'];
// Right after the account was set up its token is filled in everywhere; otherwise the placeholder
$token = $this->newToken['token'] ?? 'YOUR_TOKEN';
$mcp  = $this->urls['mcp'];
$name = 'sitemanager-' . $this->site;
$desktop = json_encode([
    'mcpServers' => [
        $name => [
            'command' => 'npx',
            'args'    => ['-y', 'mcp-remote', $mcp, '--header', 'Authorization:${AUTH_HEADER}'],
            'env'     => ['AUTH_HEADER' => 'Bearer ' . $token],
        ],
    ],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
$native = json_encode([
    'mcpServers' => [
        $name => [
            'type'    => 'http',
            'url'     => $mcp,
            'headers' => ['Authorization' => 'Bearer ' . $token],
        ],
    ],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
// Codex (also used by the ChatGPT desktop app) reads TOML; the name is limited to [a-z0-9-], a valid bare key
$codex = '[mcp_servers.' . $name . "]\n"
    . 'url = ' . json_encode($mcp, JSON_UNESCAPED_SLASHES) . "\n"
    . 'http_headers = { "Authorization" = "Bearer ' . $token . '" }';
$deepseekGuide = 'https://api-docs.deepseek.com/quick_start/agent_integrations/claude_code/';
$a     = $this->assistant;
$ready = $a && $a['group'] && $a['user'] && $a['login'] && $a['plugin'] && $a['api'] && $a['token'] && $a['plugins_on'];
$ways  = ['CLAUDE_CODE', 'DESKTOP', 'CHATGPT', 'GEMINI', 'DEEPSEEK', 'OTHER', 'REST'];

$wa = Factory::getApplication()->getDocument()->getWebAssetManager();
$wa->useScript('bootstrap.tab');
$wa->addInlineScript(<<<'JS'
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-sm-copy]');
    if (!btn) { return; }
    const el = document.getElementById(btn.dataset.smCopy);
    const text = el.value !== undefined ? el.value : el.textContent;
    const done = () => { const old = btn.innerHTML; btn.innerHTML = btn.dataset.smCopied; setTimeout(() => { btn.innerHTML = old; }, 1500); };
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(done);
    } else {
        const range = document.createRange(); range.selectNodeContents(el);
        const sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(range);
        if (el.select) { el.select(); }
        document.execCommand('copy'); done();
    }
});
JS);

/** A code block with a Copy button */
$code = function (string $id, string $text, bool $pre = true): string {
    $copy = '<button type="button" class="btn btn-sm btn-outline-secondary sm-copy" data-sm-copy="' . $id . '" data-sm-copied="'
        . $this->escape('<span class="icon-check" aria-hidden="true"></span> ' . Text::_('COM_SITEMANAGER_CONNECT_COPIED')) . '">'
        . '<span class="icon-copy" aria-hidden="true"></span> ' . Text::_('COM_SITEMANAGER_CONNECT_COPY') . '</button>';

    return $pre
        ? '<div class="sm-code">' . $copy . '<pre class="sm-pre mb-0" id="' . $id . '">' . $this->escape($text) . '</pre></div>'
        : '<div class="input-group input-group-sm"><input type="text" class="form-control font-monospace" id="' . $id . '" value="' . $this->escape($text) . '" readonly>' . str_replace('btn-sm ', '', $copy) . '</div>';
};
$check = static fn (bool $fine, string $label): string => '<li class="' . ($fine ? '' : 'text-muted') . '"><span class="icon-' . ($fine ? 'check text-success' : 'times text-danger') . '" aria-hidden="true"></span> ' . $label . '</li>';
?>
<div class="sitemanager sm-connect">
	<p class="lead"><?php echo Text::_('COM_SITEMANAGER_CONNECT_INTRO'); ?></p>

	<?php if (!$this->urls['https']) : ?>
		<div class="alert alert-warning"><?php echo Text::_('COM_SITEMANAGER_WARN_NO_HTTPS'); ?></div>
	<?php endif; ?>

	<div class="row g-3 mb-4">
		<?php // ------------------------------------------------------------ what an app needs ?>
		<div class="col-lg-8">
			<div class="card h-100">
				<div class="card-body">
					<h2 class="h5"><span class="icon-link" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_CONNECT_DETAILS'); ?></h2>
					<p class="small text-muted"><?php echo Text::_('COM_SITEMANAGER_CONNECT_DETAILS_DESC'); ?></p>
					<div class="mb-2">
						<label class="form-label small fw-bold" for="sm-mcp-url"><?php echo Text::_('COM_SITEMANAGER_MCP_URL'); ?></label>
						<?php echo $code('sm-mcp-url', $mcp, false); ?>
					</div>
					<div class="mb-2">
						<label class="form-label small fw-bold" for="sm-rest-url"><?php echo Text::_('COM_SITEMANAGER_REST_URL'); ?></label>
						<?php echo $code('sm-rest-url', $rest, false); ?>
					</div>
					<div class="mb-2">
						<label class="form-label small fw-bold" for="sm-header"><?php echo Text::_('COM_SITEMANAGER_CONNECT_HEADER'); ?></label>
						<?php echo $code('sm-header', 'Authorization: Bearer ' . $token, false); ?>
					</div>
					<?php if ($this->urls['long'] !== $rest) : ?>
						<p class="small text-muted mb-0"><?php echo Text::sprintf('COM_SITEMANAGER_CONNECT_SHORT_URLS', '<code class="user-select-all">' . $this->escape($this->urls['long']) . '</code>'); ?></p>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<?php // ------------------------------------------------------------ is everything in place? ?>
		<div class="col-lg-4">
			<div class="card h-100">
				<div class="card-body">
					<h2 class="h5"><span class="icon-check-square" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_CONNECT_READY'); ?></h2>
					<ul class="list-unstyled sm-ready mb-3">
						<?php echo $check($ready, Text::_('COM_SITEMANAGER_CONNECT_READY_ACCOUNT')); ?>
						<?php echo $check($this->groupHasPermissions, Text::_('COM_SITEMANAGER_CONNECT_READY_PERMISSIONS')); ?>
						<?php echo $check($this->master, Text::_($this->master ? 'COM_SITEMANAGER_CONNECT_READY_MASTER_ON' : 'COM_SITEMANAGER_CONNECT_READY_MASTER_OFF')); ?>
						<?php echo $check((bool) $this->urls['https'], Text::_('COM_SITEMANAGER_CONNECT_READY_HTTPS')); ?>
					</ul>
					<div class="d-flex flex-wrap gap-2">
						<a class="btn btn-sm btn-outline-primary" href="#sm-account"><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP1_SHORT'); ?></a>
						<a class="btn btn-sm btn-outline-primary" href="<?php echo Route::_('index.php?option=com_sitemanager&view=features' . ($a['group'] ?? 0 ? '&group=' . (int) $a['group'] : '')); ?>"><?php echo Text::_('COM_SITEMANAGER_TITLE_FEATURES'); ?></a>
						<a class="btn btn-sm btn-outline-primary" href="<?php echo Route::_('index.php?option=com_sitemanager&view=dashboard'); ?>"><?php echo Text::_('COM_SITEMANAGER_DASH_MASTER'); ?></a>
					</div>
				</div>
			</div>
		</div>
	</div>

	<?php // ================================================================ 1. the account ?>
	<section class="card mb-4 sm-step" id="sm-account">
		<div class="card-body">
			<h2 class="h4"><span class="sm-step-no">1</span> <?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP1'); ?></h2>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP1_DESC'); ?></p>

			<?php if ($this->newToken) : ?>
				<div class="alert alert-success" role="alert" id="sm-new-token">
					<h3 class="h6"><?php echo Text::_('COM_SITEMANAGER_ASSISTANT_TOKEN_TITLE'); ?></h3>
					<p class="mb-2"><?php echo Text::_('COM_SITEMANAGER_ASSISTANT_TOKEN_DESC'); ?></p>
					<label class="form-label small" for="sm-new-token-value"><?php echo Text::_('COM_SITEMANAGER_ASSISTANT_TOKEN_LABEL'); ?></label>
					<?php echo $code('sm-new-token-value', $this->newToken['token'], false); ?>
					<p class="small mt-2 mb-0"><?php echo Text::_('COM_SITEMANAGER_ASSISTANT_TOKEN_ONCE'); ?></p>
				</div>
			<?php endif; ?>

			<?php if ($this->canAdmin && $a) : ?>
				<div class="row g-3">
					<div class="col-md-6">
						<ul class="list-unstyled small mb-0 sm-assistant-checks">
							<?php foreach ([
								'group'  => (bool) $a['group'],
								'user'   => (bool) $a['user'],
								'login'  => $a['login'],
								'plugin' => $a['plugin'] && $a['plugins_on'],
								'api'    => $a['api'],
								'token'  => $a['token'],
							] as $key => $fine) : ?>
								<?php echo $check($fine, Text::_('COM_SITEMANAGER_ASSISTANT_CHECK_' . strtoupper($key))); ?>
							<?php endforeach; ?>
						</ul>
					</div>
					<div class="col-md-6">
						<div class="border rounded p-3 sm-assistant-setup">
							<?php if (!$a['parent']) : ?>
								<div class="alert alert-warning mb-0"><?php echo Text::_('COM_SITEMANAGER_ASSISTANT_ERR_NO_MANAGER'); ?></div>
							<?php else : ?>
								<form action="<?php echo Route::_('index.php?option=com_sitemanager'); ?>" method="post">
									<label class="form-label small" for="sm-assistant-password"><?php echo Text::_('COM_SITEMANAGER_ASSISTANT_PASSWORD_LABEL'); ?></label>
									<div class="input-group mb-2">
										<input type="password" class="form-control" id="sm-assistant-password" name="password" autocomplete="current-password" required>
										<button type="submit" class="btn <?php echo $ready ? 'btn-outline-primary' : 'btn-primary'; ?>">
											<span class="icon-<?php echo $ready ? 'refresh' : 'user-plus'; ?>" aria-hidden="true"></span>
											<?php echo Text::_($ready ? 'COM_SITEMANAGER_ASSISTANT_BUTTON_TOKEN' : 'COM_SITEMANAGER_ASSISTANT_BUTTON'); ?>
										</button>
									</div>
									<input type="hidden" name="task" value="connect.setupAssistant">
									<?php echo HTMLHelper::_('form.token'); ?>
								</form>
								<p class="small text-muted mb-0"><?php echo Text::_($ready ? 'COM_SITEMANAGER_ASSISTANT_NOTE_TOKEN' : 'COM_SITEMANAGER_ASSISTANT_NOTE'); ?></p>
							<?php endif; ?>
						</div>
					</div>
				</div>
			<?php endif; ?>

			<details class="mt-3">
				<summary><?php echo Text::_('COM_SITEMANAGER_CONNECT_WHY_TOGGLE'); ?></summary>
				<p class="mt-2 mb-0"><?php echo Text::_('COM_SITEMANAGER_CONNECT_ACCOUNT_WHY'); ?></p>
			</details>
			<details class="mt-2">
				<summary><?php echo Text::_('COM_SITEMANAGER_CONNECT_BY_HAND_TOGGLE'); ?></summary>
				<ol class="mt-2 mb-2">
					<?php for ($i = 1; $i <= 7; $i++) : ?>
						<li class="mb-1"><?php echo Text::_('COM_SITEMANAGER_CONNECT_ACCOUNT_' . $i); ?></li>
					<?php endfor; ?>
				</ol>
				<p class="small mb-1"><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_PLUGINS_DESC'); ?></p>
				<ul class="small">
					<?php foreach ($this->plugins as $p) : ?>
						<li>
							<?php echo Text::_($p['name']); ?>:
							<span class="badge bg-<?php echo $p['enabled'] ? 'success' : 'danger'; ?>"><?php echo Text::_($p['enabled'] ? 'JENABLED' : 'JDISABLED'); ?></span>
							<?php if ($p['id']) : ?>
								— <a href="<?php echo Route::_('index.php?option=com_plugins&task=plugin.edit&extension_id=' . $p['id']); ?>"><?php echo Text::_('COM_SITEMANAGER_OPEN_PLUGIN'); ?></a>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
				<p class="small text-muted mb-0"><?php echo Text::_('COM_SITEMANAGER_CONNECT_ACCOUNT_SUPER'); ?></p>
			</details>
		</div>
	</section>

	<?php // ================================================================ 2. permissions and master switch ?>
	<section class="card mb-4 sm-step" id="sm-permissions">
		<div class="card-body">
			<h2 class="h4"><span class="sm-step-no">2</span> <?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP2'); ?></h2>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP2_DESC'); ?></p>
			<div class="d-flex flex-wrap gap-2 align-items-center">
				<a class="btn btn-primary" href="<?php echo Route::_('index.php?option=com_sitemanager&view=features' . ($a['group'] ?? 0 ? '&group=' . (int) $a['group'] : '')); ?>">
					<span class="icon-lock" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP2_PERMISSIONS'); ?>
				</a>
				<a class="btn btn-outline-primary" href="<?php echo Route::_('index.php?option=com_sitemanager&view=dashboard'); ?>">
					<span class="icon-power-off" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP2_MASTER'); ?>
				</a>
				<span class="badge bg-<?php echo $this->master ? 'warning text-dark' : 'secondary'; ?>"><?php echo Text::_($this->master ? 'COM_SITEMANAGER_DASH_MASTER_IS_ON' : 'COM_SITEMANAGER_DASH_MASTER_IS_OFF'); ?></span>
			</div>
		</div>
	</section>

	<?php // ================================================================ 3. the app ?>
	<section class="card mb-4 sm-step" id="sm-ways">
		<div class="card-body">
			<h2 class="h4"><span class="sm-step-no">3</span> <?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP3'); ?></h2>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAYS_INTRO'); ?></p>
			<?php if (!$this->newToken) : ?>
				<div class="alert alert-info py-2 small"><?php echo Text::_('COM_SITEMANAGER_CONNECT_TOKEN_NOTE'); ?></div>
			<?php else : ?>
				<div class="alert alert-success py-2 small"><?php echo Text::_('COM_SITEMANAGER_CONNECT_TOKEN_FILLED'); ?></div>
			<?php endif; ?>

			<ul class="nav nav-pills flex-wrap gap-1 mb-3 sm-way-tabs" role="tablist">
				<?php foreach ($ways as $i => $way) : ?>
					<li class="nav-item" role="presentation">
						<button class="nav-link<?php echo $i === 0 ? ' active' : ''; ?>" id="sm-tab-<?php echo strtolower($way); ?>" data-bs-toggle="tab" data-bs-target="#sm-way-<?php echo strtolower($way); ?>"
							type="button" role="tab" aria-controls="sm-way-<?php echo strtolower($way); ?>" aria-selected="<?php echo $i === 0 ? 'true' : 'false'; ?>">
							<?php echo Text::_('COM_SITEMANAGER_CONNECT_WAY_' . $way); ?>
						</button>
					</li>
				<?php endforeach; ?>
			</ul>

			<div class="tab-content">
				<?php foreach ($ways as $i => $way) : ?>
					<?php $id = strtolower($way); ?>
					<div class="tab-pane fade<?php echo $i === 0 ? ' show active' : ''; ?>" id="sm-way-<?php echo $id; ?>" role="tabpanel" aria-labelledby="sm-tab-<?php echo $id; ?>" tabindex="0">
						<dl class="row small mb-3 sm-way-facts">
							<dt class="col-sm-3"><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAY_FOR'); ?></dt>
							<dd class="col-sm-9"><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAY_' . $way . '_FOR'); ?></dd>
							<dt class="col-sm-3"><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAY_NEEDS'); ?></dt>
							<dd class="col-sm-9 mb-0"><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAY_' . $way . '_NEEDS'); ?></dd>
						</dl>

						<?php if ($way === 'CLAUDE_CODE') : ?>
							<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_CLAUDE_CODE_DESC'); ?></p>
							<?php echo $code('sm-code-claude', 'claude mcp add --transport http ' . $name . ' ' . $mcp . ' --header "Authorization: Bearer ' . $token . '"'); ?>
							<p class="mt-2"><?php echo Text::sprintf('COM_SITEMANAGER_CONNECT_CLAUDE_CODE_AFTER', $this->escape($name)); ?></p>
						<?php elseif ($way === 'DESKTOP') : ?>
							<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_DESKTOP_DESC'); ?></p>
							<ol>
								<?php for ($n = 1; $n <= 4; $n++) : ?>
									<li><?php echo Text::_('COM_SITEMANAGER_CONNECT_DESKTOP_' . $n); ?></li>
								<?php endfor; ?>
							</ol>
							<?php echo $code('sm-code-desktop', (string) $desktop); ?>
						<?php elseif ($way === 'CHATGPT') : ?>
							<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_CHATGPT_DESC'); ?></p>
							<?php echo $code('sm-code-codex', $codex); ?>
							<p class="mt-2"><?php echo Text::sprintf('COM_SITEMANAGER_CONNECT_CHATGPT_AFTER', $this->escape($name)); ?></p>
						<?php elseif ($way === 'GEMINI') : ?>
							<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_GEMINI_DESC'); ?></p>
							<?php echo $code('sm-code-gemini', 'gemini mcp add --transport http --scope user --header "Authorization: Bearer ' . $token . '" ' . $name . ' ' . $mcp); ?>
							<p class="mt-2"><?php echo Text::sprintf('COM_SITEMANAGER_CONNECT_GEMINI_AFTER', $this->escape($name)); ?></p>
						<?php elseif ($way === 'DEEPSEEK') : ?>
							<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_DEEPSEEK_DESC'); ?></p>
							<p><a href="<?php echo $this->escape($deepseekGuide); ?>" target="_blank" rel="noopener noreferrer"><?php echo Text::_('COM_SITEMANAGER_CONNECT_DEEPSEEK_GUIDE'); ?></a></p>
							<p class="mb-0"><?php echo Text::_('COM_SITEMANAGER_CONNECT_DEEPSEEK_AFTER'); ?></p>
						<?php elseif ($way === 'OTHER') : ?>
							<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_OTHER_DESC'); ?></p>
							<?php echo $code('sm-code-other', (string) $native); ?>
							<p class="mt-2 mb-0"><?php echo Text::_('COM_SITEMANAGER_CONNECT_OTHER_AFTER'); ?></p>
						<?php else : ?>
							<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_REST_DESC'); ?></p>
							<?php echo $code('sm-code-rest', 'curl -H "Authorization: Bearer ' . $token . '" ' . $rest . 'site'); ?>
							<p class="mt-2 mb-0"><?php echo Text::_('COM_SITEMANAGER_CONNECT_REST_AFTER'); ?></p>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="small text-muted mt-3 mb-0"><?php echo Text::_('COM_SITEMANAGER_CONNECT_WAYS_SAME_SHORT'); ?></p>
		</div>
	</section>

	<?php // ================================================================ 4. check ?>
	<section class="card mb-4 sm-step" id="sm-check">
		<div class="card-body">
			<h2 class="h4"><span class="sm-step-no">4</span> <?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_CHECK'); ?></h2>
			<p><?php echo Text::_('COM_SITEMANAGER_CONNECT_CHECK_DESC'); ?></p>
			<details>
				<summary><?php echo Text::_('COM_SITEMANAGER_CONNECT_TROUBLE_TOGGLE'); ?></summary>
				<ul class="mt-2 mb-0">
					<li><?php echo Text::_('COM_SITEMANAGER_CONNECT_CHECK_401'); ?></li>
					<li><?php echo Text::_('COM_SITEMANAGER_CONNECT_CHECK_403'); ?></li>
					<li><?php echo Text::_('COM_SITEMANAGER_CONNECT_CHECK_NONE'); ?></li>
				</ul>
			</details>
		</div>
	</section>

	<div class="alert alert-secondary small" id="sm-stop">
		<strong><span class="icon-power-off" aria-hidden="true"></span> <?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_STOP'); ?>:</strong>
		<?php echo Text::_('COM_SITEMANAGER_CONNECT_STEP_STOP_DESC'); ?>
	</div>
</div>
