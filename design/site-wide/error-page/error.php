<?php

/**
 * Error page for the Thamer Schools template (Helix Ultimate).
 *
 * Shows the error between the site's real header and footer. These are taken from the home page
 * (fetched as a visitor who is not logged in) and kept in the cache folder for 30 minutes. If they
 * cannot be fetched, the page falls back to the plain Helix error layout, so it always shows.
 */

defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Language\Text;

$app = Factory::getApplication();
$template = HelixUltimate\Framework\Platform\Helper::loadTemplateData();
$params = $template->params;
$theme_url = Uri::base(true) . '/templates/' . $this->template;

$code = (int) $this->error->getCode();
if ($code < 400 || $code > 599) {
	$code = 500;
}

$texts = [
	404 => ['Page not found', 'Sorry, the page you are looking for could not be found. It may have been moved, renamed or removed.'],
	403 => ['Access denied', 'You do not have permission to view this page. Please log in, or contact us if you think this is a mistake.'],
	401 => ['Please log in', 'You need to log in to view this page.'],
];
list($heading, $lead) = $texts[$code] ?? ['Something went wrong', 'Sorry, the page could not be shown right now. Please try again in a few minutes.'];
$technical = htmlspecialchars($this->error->getMessage(), ENT_QUOTES, 'UTF-8');
$home = Uri::root();

/* ---------- the site's header and footer, from the home page ---------- */
$shell = '';
$cacheFile = JPATH_CACHE . '/tis_error_shell_' . md5($home) . '.html';
$isShellFetch = !empty($_SERVER['HTTP_X_TIS_ERROR_SHELL']); // the home page itself failed: never fetch again from here

if (is_file($cacheFile) && filemtime($cacheFile) > time() - 1800) {
	$shell = (string) @file_get_contents($cacheFile);
} elseif (!$isShellFetch && ini_get('allow_url_fopen')) {
	$context = stream_context_create([
		'http' => [
			'method' => 'GET',
			'timeout' => 4,
			'follow_location' => 0,
			'ignore_errors' => true,
			'header' => "X-TIS-Error-Shell: 1\r\nUser-Agent: TIS-Error-Page\r\nAccept: text/html\r\n",
		],
	]);
	$html = @file_get_contents($home, false, $context);
	if (is_string($html) && strpos($html, '<header id="sp-header"') !== false && strpos($html, '<footer id="sp-footer"') !== false) {
		$shell = $html;
		@file_put_contents($cacheFile, $shell, LOCK_EX);
	}
}

$top = $bottom = '';
if ($shell !== '') {
	$start = false;
	foreach (['<section id="sp-page-title"', '<section id="sp-main-body"'] as $marker) {
		$pos = strpos($shell, $marker);
		if ($pos !== false && ($start === false || $pos < $start)) {
			$start = $pos;
		}
	}
	$end = false;
	foreach (['<section id="sp-bottom"', '<footer id="sp-footer"'] as $marker) {
		$pos = strpos($shell, $marker);
		if ($pos !== false && ($end === false || $pos < $end)) {
			$end = $pos;
		}
	}
	if ($start !== false && $end !== false && $end > $start) {
		$top = substr($shell, 0, $start);
		$bottom = substr($shell, $end);
	}
}

if ($top !== '' && $bottom !== '') {
	$title = htmlspecialchars($code . ' - ' . $heading, ENT_QUOTES, 'UTF-8') . ' | ' . htmlspecialchars($app->get('sitename'), ENT_QUOTES, 'UTF-8');

	// the page's own title; not to be indexed; no home page address or description
	$top = preg_replace('#<title>.*?</title>#s', '<title>' . $title . '</title>', $top, 1);
	$top = preg_replace('#<link[^>]+rel="canonical"[^>]*>\s*#i', '', $top);
	$top = preg_replace('#<link[^>]+hreflang[^>]*>\s*#i', '', $top);
	$top = preg_replace('#<meta[^>]+(name="description"|name="robots"|property="og:[^"]*"|name="twitter:[^"]*")[^>]*>\s*#i', '', $top);
	$top = preg_replace('#</head>#i', '<meta name="robots" content="noindex, follow">' . "\n" . '</head>', $top, 1);

	// body classes: drop the home page's own ones (they style the home page banner), keep the rest
	$top = preg_replace_callback('#<body class="([^"]*)"#', function ($m) {
		$keep = array_filter(preg_split('/\s+/', $m[1]), function ($c) {
			return $c !== '' && !preg_match('/^(itemid-\d+|com_\S+|com-\S+|view-\S+|layout-default|task-\S+|home|homepage)$/', $c);
		});
		return '<body class="' . implode(' ', $keep) . ' tis-error-page"';
	}, $top, 1);

	// the menu item of the home page should not look selected
	$top = str_replace(['current-item active', ' aria-current="page"'], ['', ''], $top);
	?>
<?php echo $top; ?>
<style>
	body.tis-error-page #sp-header,body.tis-error-page #sp-header.header-sticky{background:#17426f!important;background-image:none!important}
	body.tis-error-page #sp-header:not(.header-sticky){position:relative}
	section#sp-main-body.tis-error{position:relative;margin:0;padding:90px 0 100px;min-height:min(62vh,560px);display:flex;align-items:center;text-align:center;background:#fff;color:#4a5a6a}
	.tis-error .container{position:relative;width:100%}
	.tis-error-code{display:block;margin:0 0 4px;font-size:clamp(56px,8vw,88px);font-weight:800;line-height:1;letter-spacing:2px;color:#17426f}
	.tis-error-code::after{content:"";display:block;width:56px;height:4px;margin:14px auto 0;border-radius:2px;background:#ffc125}
	.tis-error h1{margin:18px 0 12px;font-size:clamp(22px,2.6vw,28px);font-weight:700;color:#17426f}
	.tis-error p{max-width:560px;margin:0 auto 26px;font-size:16px;line-height:1.6;color:#4a5a6a}
	.tis-error-actions{display:flex;flex-wrap:wrap;gap:10px;justify-content:center}
	.tis-error-actions a{display:inline-flex;align-items:center;gap:8px;padding:8px 20px;border-radius:999px;font-size:14px;font-weight:600;line-height:1.4;text-decoration:none;transition:background .2s,color .2s,border-color .2s}
	.tis-error-actions .tis-e-primary{background:#17426f;color:#fff;border:2px solid #17426f}
	.tis-error-actions .tis-e-primary:hover,.tis-error-actions .tis-e-primary:focus{background:#10304f;border-color:#10304f;color:#ffc125}
	.tis-error-actions .tis-e-outline{background:#fff;color:#17426f;border:2px solid #17426f}
	.tis-error-actions .tis-e-outline:hover,.tis-error-actions .tis-e-outline:focus{background:#17426f;color:#fff}
	.tis-error-tech{margin-top:22px;font-size:13px;color:#8796a5}
	@media (max-width:767.98px){section#sp-main-body.tis-error{padding:60px 0 70px;min-height:0}.tis-error p{font-size:15px}}
	html[data-theme="dark"] section#sp-main-body.tis-error{background:#0f1c2b;color:#c4ced8}
	html[data-theme="dark"] .tis-error-code,html[data-theme="dark"] .tis-error h1{color:#fff}
	html[data-theme="dark"] .tis-error p{color:#c4ced8}
	html[data-theme="dark"] .tis-error-actions .tis-e-outline{background:transparent;color:#fff;border-color:rgba(255,255,255,.7)}
	html[data-theme="dark"] body.tis-error-page #sp-header{background:#0d1a29!important}
</style>
<section id="sp-main-body" class="tis-error" role="main">
	<div class="container">
		<span class="tis-error-code" aria-hidden="true"><?php echo $code; ?></span>
		<h1><?php echo htmlspecialchars($heading, ENT_QUOTES, 'UTF-8'); ?></h1>
		<p><?php echo htmlspecialchars($lead, ENT_QUOTES, 'UTF-8'); ?></p>
		<div class="tis-error-actions">
			<a class="tis-e-primary" href="<?php echo $home; ?>"><span class="fa fa-home" aria-hidden="true"></span> <?php echo Text::_('JERROR_LAYOUT_HOME_PAGE'); ?></a>
			<a class="tis-e-outline" href="javascript:history.back()"><span class="fa fa-arrow-left" aria-hidden="true"></span> Go Back</a>
		</div>
		<?php if ($code >= 500 && $technical !== '') : ?>
			<div class="tis-error-tech">Error <?php echo $code; ?>: <?php echo $technical; ?></div>
		<?php endif; ?>
	</div>
</section>
<?php echo $bottom; ?>
<?php
	return;
}

/* ---------- fallback: the plain Helix error page ---------- */
?>
<!doctype html>
<html class="error-page" lang="<?php echo $this->language; ?>" dir="<?php echo $this->direction; ?>">

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<title><?php echo $this->title; ?> <?php echo $technical; ?></title>

	<?php if ($favicon = $params->get('favicon')) : ?>
		<link rel="icon" href="<?php echo URI::base(true) . '/' . $favicon; ?>" />
	<?php else : ?>
		<link rel="icon" href="<?php echo $theme_url . '/images/favicon.ico'; ?>" />
	<?php endif; ?>

	<?php if (file_exists(\JPATH_THEMES . '/' . $this->template . '/css/bootstrap.min.css')) : ?>
		<link href="<?php echo $theme_url . '/css/bootstrap.min.css'; ?>" rel="stylesheet">
	<?php else : ?>
		<link href="<?php echo URI::base(true) . '/plugins/system/helixultimate/css/bootstrap.min.css'; ?>" rel="stylesheet">
	<?php endif; ?>

	<?php if (file_exists(\JPATH_THEMES . '/' . $this->template . '/css/custom.css')) : ?>
		<link href="<?php echo $theme_url . '/css/custom.css'; ?>" rel="stylesheet">
	<?php endif; ?>

	<link href="<?php echo $theme_url . '/css/font-awesome.min.css'; ?>" rel="stylesheet">
	<link href="<?php echo $theme_url . '/css/template.css'; ?>" rel="stylesheet">

	<?php
	$preset = $params->get('preset', json_encode(['preset' => 'preset1']));

	if (!empty($preset->preset)) {
		$preset = $preset->preset;
	}
	?>
	<link href="<?php echo $theme_url . '/css/presets/' . $preset . '.css'; ?>" rel="stylesheet">

</head>

<body>
	<div class="container">
		<?php if ($params->get('error_logo')) : ?>
			<a href="<?php echo $this->baseurl; ?>/index.php">
				<img class="error-logo" src="<?php echo Uri::base(true) . '/' . $params->get('error_logo'); ?>" alt="<?php echo htmlspecialchars($this->title); ?>">
			</a>
		<?php endif; ?>

		<h1 class="error-code"><?php echo $this->error->getCode(); ?></h1>
		<h2 class="error-message"><?php echo $technical; ?></h2>

		<a href="<?php echo $this->baseurl; ?>/index.php" class="btn btn-secondary"><span class="fa fa-home" aria-hidden="true"></span> <?php echo Text::_('JERROR_LAYOUT_HOME_PAGE'); ?></a>

		<?php
		$modules = \Joomla\CMS\Helper\ModuleHelper::getModules('404');
		$attribs['style'] = 'sp_xhtml';
		if (!empty($modules) && count($modules)) :
		?>
			<div class="error-modules">
				<?php foreach ($modules as $key => $module) :
					echo \Joomla\CMS\Helper\ModuleHelper::renderModule($module, $attribs);
				endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ($this->debug) : ?>
			<div class="error-debug mt-3">
				<?php echo $this->renderBacktrace(); ?>
			</div>
		<?php endif; ?>
	</div>

	<?php if ($params->get('error_bg')) : ?>
		<style>
			body {
				background-image: url(<?php echo Uri::base(true) . '/' . $params->get('error_bg'); ?>)
			}
		</style>
	<?php endif; ?>
</body>

</html>
