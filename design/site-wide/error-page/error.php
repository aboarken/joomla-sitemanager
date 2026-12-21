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
	body.tis-error-page #sp-header:not(.header-sticky){position:absolute;top:0;left:0;right:0;z-index:99;background-color:rgba(23,66,111,.15)}
	section#sp-main-body.tis-error{position:relative;overflow:hidden;margin:0;padding:200px 0 130px;min-height:min(78vh,720px);display:flex;align-items:center;text-align:center;color:#fff;background:linear-gradient(135deg,#10304f 0%,#17426f 60%,#1d5287 100%)}
	.tis-error::before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 20% 20%,rgba(255,193,37,.12),transparent 45%),radial-gradient(circle at 85% 80%,rgba(43,104,67,.25),transparent 50%);pointer-events:none}
	.tis-error .container{position:relative;width:100%}
	.tis-error-code{display:block;margin:0 0 6px;font-size:clamp(64px,9vw,100px);font-weight:800;line-height:1;letter-spacing:2px;color:#ffc125}
	.tis-error h1{margin:0 0 14px;font-size:clamp(24px,3vw,32px);font-weight:700;color:#fff}
	.tis-error p{max-width:600px;margin:0 auto 30px;font-size:17px;line-height:1.6;color:rgba(255,255,255,.88)}
	/* buttons: the same as the home page buttons */
	.tis-error-actions{display:flex;flex-wrap:wrap;gap:12px;justify-content:center}
	.tis-error-actions a{display:inline-flex;align-items:center;justify-content:center;gap:10px;padding:11px 22px;border-radius:999px;font-family:Roboto,"Segoe UI",Arial,sans-serif;font-size:15px;font-weight:500;line-height:1.5;text-decoration:none;transition:background-color .25s,color .25s,border-color .25s,transform .25s}
	.tis-error-actions a i{font-size:13px;transition:transform .25s}
	.tis-error-actions a:hover,.tis-error-actions a:focus-visible{transform:translateY(-2px)}
	.tis-error-actions a:hover i,.tis-error-actions a:focus-visible i{transform:translateX(4px)}
	.tis-error-actions .tis-e-primary{background:#2b6843;color:#fff;border:1px solid #2b6843}
	.tis-error-actions .tis-e-primary:hover,.tis-error-actions .tis-e-primary:focus-visible{background:#235638;border-color:#235638;color:#fff}
	.tis-error-actions .tis-e-outline{background:transparent;color:#fff;border:1px solid rgba(255,255,255,.8)}
	.tis-error-actions .tis-e-outline:hover,.tis-error-actions .tis-e-outline:focus-visible{background:#fff;border-color:#fff;color:#17426f}
	.tis-error-tech{margin-top:26px;font-size:13px;color:rgba(255,255,255,.55)}
	@media (max-width:767.98px){section#sp-main-body.tis-error{padding:150px 0 90px;min-height:0}.tis-error p{font-size:16px}}
	html[data-theme="dark"] section#sp-main-body.tis-error{background:linear-gradient(135deg,#0a1420 0%,#0d1a29 60%,#132538 100%)}
</style>
<section id="sp-main-body" class="tis-error" role="main">
	<div class="container">
		<span class="tis-error-code" aria-hidden="true"><?php echo $code; ?></span>
		<h1><?php echo htmlspecialchars($heading, ENT_QUOTES, 'UTF-8'); ?></h1>
		<p><?php echo htmlspecialchars($lead, ENT_QUOTES, 'UTF-8'); ?></p>
		<div class="tis-error-actions">
			<a class="tis-e-primary" href="<?php echo $home; ?>"><?php echo Text::_('JERROR_LAYOUT_HOME_PAGE'); ?> <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
			<a class="tis-e-outline" href="javascript:history.back()">Go Back</a>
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
