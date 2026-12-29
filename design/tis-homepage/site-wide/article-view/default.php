<?php

/**
 * Article view in the style of the new T.I.S. pages (www and admin).
 * Designs the parts around the content: small title, title, dates, hits, share icons, picture, bottom line, hashtags and
 * the Prev / Next buttons. The content itself comes from the article or SP Page Builder and is not changed here.
 * Each part follows the article options in Joomla (Show Title, Show Published Date, Show Modified Date, Show Hits, ...).
 * Colours and sizes: css/tis-article.css
 */

defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Associations;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Content\Site\Helper\RouteHelper;

$app        = Factory::getApplication();
$tmplParams = $app->getTemplate(true)->params;
$item       = $this->item;
$params     = $item->params;
$urls       = json_decode((string) $item->urls);
$attribs    = json_decode((string) $item->attribs);
$user       = $app->getIdentity();
$printing   = !empty($this->print);
$format     = !empty($attribs->helix_ultimate_article_format) ? $attribs->helix_ultimate_article_format : 'standard';
$assocParam = Associations::isEnabled() && $params->get('show_associations');
$now        = Factory::getDate()->toSql();
$isExpired  = !empty($item->publish_down) && $item->publish_down < $now;

// The version follows the file date, so browsers load a changed CSS file at once
$css = 'templates/thamerschools/css/tis-article.css';
$app->getDocument()->getWebAssetManager()->registerAndUseStyle('tis.article', $css, ['version' => (string) @filemtime(JPATH_ROOT . '/' . $css)]);

// Related articles, as set in the template options
$relatedArticles = [];
$helixPath       = JPATH_PLUGINS . '/system/helixultimate/core/helixultimate.php';

if ($tmplParams->get('related_article') && file_exists($helixPath)) {
	require_once $helixPath;
	$relatedArticles = HelixUltimate::getRelatedArticles([
		'catId'    => $item->catid,
		'maximum'  => $tmplParams->get('related_article_limit'),
		'itemTags' => $item->tags->itemTags,
		'item_id'  => $item->id,
	]);
}

// The picture, or the gallery, video or sound chosen in the article's Blog Options
if ($format === 'gallery') {
	$photo = LayoutHelper::render('joomla.content.blog.gallery', ['attribs' => $attribs, 'id' => $item->id]);
} elseif ($format === 'video') {
	$photo = LayoutHelper::render('joomla.content.blog.video', ['attribs' => $attribs]);
} elseif ($format === 'audio') {
	$photo = LayoutHelper::render('joomla.content.blog.audio', ['attribs' => $attribs]);
} else {
	$photo = LayoutHelper::render('joomla.content.full_image', $item);
}

$photo = trim((string) $photo);

// Small title: the category, on stories opened from a list page (News, Blog, ...) or when Show Category is on
$active = $app->getMenu()->getActive();
$inList = $active && ($active->query['option'] ?? '') === 'com_content' && ($active->query['view'] ?? '') === 'category';
$kicker = '';

if (!empty($item->category_title) && ($inList || $params->get('show_category'))) {
	$kicker = $this->escape($item->category_title);

	if ($params->get('show_category') && $params->get('link_category') && !empty($item->catid)) {
		$kicker = '<a href="' . Route::_(RouteHelper::getCategoryRoute($item->catid, $item->category_language ?? '*')) . '">' . $kicker . '</a>';
	}
}

// Dates, author and hits
$date = static fn ($value) => HTMLHelper::_('date', $value, Text::_('DATE_FORMAT_LC3'));
$iso  = static fn ($value) => HTMLHelper::_('date', $value, 'c');
$meta = [];

if ($params->get('show_author') && !empty($item->author)) {
	$meta[] = '<span class="tis-art-author"><i class="far fa-user" aria-hidden="true"></i><span itemprop="author" itemscope itemtype="https://schema.org/Person"><span itemprop="name">'
		. $this->escape($item->created_by_alias ?: $item->author) . '</span></span></span>';
}

if ($params->get('show_create_date')) {
	$meta[] = '<time datetime="' . $iso($item->created) . '" itemprop="dateCreated"><i class="far fa-calendar-plus" aria-hidden="true"></i>'
		. Text::sprintf('COM_CONTENT_CREATED_DATE_ON', $date($item->created)) . '</time>';
}

if ($params->get('show_publish_date')) {
	$meta[] = '<time class="is-main" datetime="' . $iso($item->publish_up) . '" itemprop="datePublished" title="' . Text::sprintf('COM_CONTENT_PUBLISHED_DATE_ON', $date($item->publish_up))
		. '"><i class="far fa-calendar" aria-hidden="true"></i>' . $date($item->publish_up) . '</time>';
}

if ($params->get('show_modify_date')) {
	$meta[] = '<time datetime="' . $iso($item->modified) . '" itemprop="dateModified"><i class="far fa-pen-to-square" aria-hidden="true"></i>'
		. Text::sprintf('COM_CONTENT_LAST_UPDATED', $date($item->modified)) . '</time>';
}

if ($params->get('show_hits')) {
	$meta[] = '<span class="tis-art-hits"><meta itemprop="interactionCount" content="UserPageVisits:' . (int) $item->hits . '"><i class="far fa-eye" aria-hidden="true"></i>'
		. Text::sprintf('COM_CONTENT_ARTICLE_HITS', (int) $item->hits) . '</span>';
}

// Share icons: on and off with Social Share in the template options
$share = [];

if ($tmplParams->get('social_share') && !$printing) {
	$address = rawurlencode(Route::_(RouteHelper::getArticleRoute($item->slug, $item->catid, $item->language), false, 0, true));
	$share   = [
		['https://www.facebook.com/sharer/sharer.php?u=' . $address, 'fab fa-facebook-f', 'Facebook'],
		['https://twitter.com/intent/tweet?url=' . $address . '&text=' . rawurlencode($item->title), 'fab fa-x-twitter', 'X'],
		['https://www.linkedin.com/sharing/share-offsite/?url=' . $address, 'fab fa-linkedin-in', 'LinkedIn'],
	];
}

$metaRow = '';

if ($meta || $share) {
	$metaRow = '<div class="tis-art-meta">' . implode('', $meta);

	if ($share) {
		$metaRow .= '<div class="tis-art-share"><span>' . Text::_('HELIX_ULTIMATE_SHARE') . '</span>';

		foreach ($share as [$to, $icon, $name]) {
			$metaRow .= '<a href="' . htmlspecialchars($to, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener noreferrer" aria-label="' . Text::_('HELIX_ULTIMATE_SHARE') . ': ' . $name
				. '"><i class="' . $icon . '" aria-hidden="true"></i></a>';
		}

		$metaRow .= '</div>';
	}

	$metaRow .= '</div>';
}

// Pages without their own title (policies: the title is in the banner) show the dates, hits and share icons at the end
$showTitle = (bool) $params->get('show_title');
$metaOnTop = $showTitle || $photo !== '';
$tags      = $params->get('show_tags', 1) && !empty($item->tags->itemTags) ? LayoutHelper::render('joomla.content.tags', $item->tags->itemTags) : '';
$titleTag  = $this->params->get('show_page_heading') ? 'h2' : 'h1';
$pageNav   = !empty($item->pagination) ? $item->pagination : '';
$navAfter  = !empty($item->paginationposition);
$navOutside = !empty($item->paginationrelative);
$linksPos  = isset($urls->urls_position) && $urls->urls_position !== '' ? (string) $urls->urls_position : (string) $params->get('urls_position', '0');
?>
<article class="article-details tis-art <?php echo $this->pageclass_sfx; ?>" itemscope itemtype="https://schema.org/Article">
	<meta itemprop="inLanguage" content="<?php echo $item->language === '*' ? $app->get('language') : $item->language; ?>">
	<?php if ($this->params->get('show_page_heading')) : ?>
		<div class="page-header">
			<h1><?php echo $this->escape($this->params->get('page_heading')); ?></h1>
		</div>
	<?php endif; ?>
	<?php echo $pageNav && !$navAfter && $navOutside ? $pageNav : ''; ?>

	<div class="ensure-blog-details">
		<?php if ($metaOnTop) : ?>
			<header class="tis-art-top">
				<?php if ($kicker !== '') : ?>
					<p class="tis-art-kick"><?php echo $kicker; ?></p>
				<?php endif; ?>
				<?php if ($showTitle) : ?>
					<<?php echo $titleTag; ?> class="tis-art-title" itemprop="headline"><?php echo $this->escape($item->title); ?></<?php echo $titleTag; ?>>
				<?php endif; ?>
				<?php if ((int) $item->state === 0) : ?>
					<span class="badge bg-warning text-dark"><?php echo Text::_('JUNPUBLISHED'); ?></span>
				<?php endif; ?>
				<?php if ($item->publish_up > $now) : ?>
					<span class="badge bg-warning text-dark"><?php echo Text::_('JNOTPUBLISHEDYET'); ?></span>
				<?php endif; ?>
				<?php if ($isExpired) : ?>
					<span class="badge bg-warning text-dark"><?php echo Text::_('JEXPIRED'); ?></span>
				<?php endif; ?>
				<?php echo $metaRow; ?>
			</header>
			<?php if ($photo !== '') : ?>
				<div class="tis-art-photo<?php echo $format === 'standard' ? '' : ' is-media'; ?>"><?php echo $photo; ?></div>
			<?php endif; ?>
		<?php endif; ?>

		<?php echo $item->event->afterDisplayTitle; ?>
		<?php if ($params->get('access-edit') && !$printing) : ?>
			<div class="article-can-edit tis-art-edit"><?php echo HTMLHelper::_('icon.edit', $item, $params); ?></div>
		<?php endif; ?>
		<?php echo $item->event->beforeDisplayContent; ?>
		<?php echo $linksPos === '0' ? $this->loadTemplate('links') : ''; ?>

		<?php if ($params->get('access-view')) : ?>
			<?php echo $pageNav && !$navAfter && !$navOutside ? $pageNav : ''; ?>
			<?php echo $item->toc ?? ''; ?>
			<?php if ($params->get('show_vote') && !$printing) : ?>
				<?php HTMLHelper::_('jquery.token'); ?>
				<?php echo LayoutHelper::render('joomla.content.rating', ['item' => $item, 'params' => $params]); ?>
			<?php endif; ?>

			<div class="tis-art-body" itemprop="articleBody">
				<?php echo $item->text; ?>
			</div>

			<?php echo $linksPos === '1' ? $this->loadTemplate('links') : ''; ?>
		<?php elseif ($params->get('show_noauth') && $user->guest) : ?>
			<div class="tis-art-body">
				<?php echo HTMLHelper::_('content.prepare', $item->introtext); ?>
				<?php if ($params->get('show_readmore') && $item->fulltext != null) : ?>
					<?php $link = new Uri(Route::_('index.php?option=com_users&view=login' . ($active ? '&Itemid=' . (int) $active->id : ''), false)); ?>
					<?php $link->setVar('return', base64_encode(RouteHelper::getArticleRoute($item->slug, $item->catid, $item->language))); ?>
					<p class="readmore">
						<a href="<?php echo $link; ?>" class="register"><?php echo !empty($attribs->alternative_readmore) ? $this->escape($attribs->alternative_readmore) : Text::_('COM_CONTENT_REGISTER_TO_READ_MORE'); ?></a>
					</p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php echo $item->event->afterDisplayContent; ?>

		<?php if ($tags !== '' || (!$metaOnTop && $metaRow !== '')) : ?>
			<footer class="tis-art-end">
				<?php echo $metaOnTop ? '' : $metaRow; ?>
				<?php echo $tags; ?>
			</footer>
		<?php endif; ?>

		<?php if ($assocParam) : ?>
			<?php echo LayoutHelper::render('joomla.content.info_block.associations', ['item' => $item, 'params' => $params, 'articleView' => 'details']); ?>
		<?php endif; ?>
		<?php echo LayoutHelper::render('joomla.content.blog.author_info', $item); ?>
		<?php echo $navAfter ? $pageNav : ''; ?>
		<?php if (!$printing) : ?>
			<?php echo LayoutHelper::render('joomla.content.blog.comments.comments', $item); ?>
		<?php endif; ?>
	</div>
</article>

<?php if (count($relatedArticles) > 0) : ?>
	<?php echo LayoutHelper::render('joomla.content.related_articles', ['articles' => $relatedArticles, 'item' => $item]); ?>
<?php endif; ?>
