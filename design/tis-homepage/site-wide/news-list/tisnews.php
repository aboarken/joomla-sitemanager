<?php

/**
 * News, Blog and Achievements lists in the style of the new website pages.
 * Loaded by blog.php for these three categories only; the other blog pages keep the standard list.
 */

defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Component\Content\Site\Helper\RouteHelper;

$app = Factory::getApplication();
$esc = static fn ($text) => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');

// The version follows the file date, so browsers load a changed CSS file at once
$css = 'templates/thamerschools/css/tis-news.css';
$app->getDocument()->getWebAssetManager()->registerAndUseStyle('tis.news', $css, ['version' => (string) @filemtime(JPATH_ROOT . '/' . $css)]);

// Later pages show older stories, so the first heading changes there
$firstPage = empty($this->pagination->limitstart);

// The words of each page: small title and title of the sections, and the button of the leading stories
$words = [
	96  => ['Latest News', 'Leading Stories', 'News', 'Earlier News', 'From Our Schools', 'More News', 'News Archive', 'Earlier Stories', 'Read the Full Story'],
	118 => ['Latest Posts', 'Leading Posts', 'Blog', 'Previous Posts', 'From Our Blog', 'More Posts', 'Blog Archive', 'Earlier Posts', 'Read the Full Post'],
	93  => ['Latest Achievements', 'Leading Achievements', 'Achievements', 'Previous Achievements', 'From Our Schools', 'More Achievements', 'Achievements Archive', 'Earlier Achievements', 'Read the Full Story'],
];
$words = $words[(int) $this->category->id] ?? $words[96];

$link = static function ($item) {
	$url = RouteHelper::getArticleRoute($item->slug, $item->catid, $item->language);

	if ($item->params->get('access-view')) {
		return Route::_($url);
	}

	return Route::_('index.php?option=com_users&view=login&return=' . base64_encode($url));
};

$card = static function ($item, $lead = false) use ($esc, $link, $words) {
	$images = json_decode((string) $item->images);
	$image  = !empty($images->image_intro) ? HTMLHelper::_('cleanImageURL', $images->image_intro) : null;
	$alt    = $images->image_intro_alt ?? '';
	$intro  = (string) $item->introtext;

	// Old stories have no intro image: use the first photo of their text
	if (!$image && preg_match('/<img\b[^>]*>/i', $intro, $img) && preg_match('/\ssrc="([^"]+)"/i', $img[0], $src)) {
		$image = (object) ['url' => html_entity_decode($src[1], ENT_QUOTES, 'UTF-8'), 'attributes' => []];
		$alt   = preg_match('/\salt="([^"]*)"/i', $img[0], $text) ? html_entity_decode($text[1], ENT_QUOTES, 'UTF-8') : '';
		$intro = str_replace($img[0], '', $intro);
	}

	// Long introductions are shortened to whole words
	$plain = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $intro)), ENT_QUOTES, 'UTF-8')));

	if (mb_strlen($plain) > 320) {
		$intro = '<p>' . $esc(preg_replace('/\s+\S*$/u', '', mb_substr($plain, 0, 280))) . '&hellip;</p>';
	}

	$date   = $item->publish_up ?: $item->created;
	$tag    = $lead ? 'h2' : 'h3';
	?>
	<article class="<?php echo $lead ? 'tis-news-lead' : 'tis-news-card'; ?><?php echo (int) $item->state === 1 ? '' : ' system-unpublished'; ?>" itemprop="blogPost" itemscope itemtype="https://schema.org/BlogPosting">
		<div class="tis-news-ph">
			<?php if ($image) : ?>
				<img src="<?php echo $esc($image->url); ?>" alt="<?php echo $esc($alt); ?>" itemprop="thumbnailUrl"<?php if (!empty($image->attributes['width']) && !empty($image->attributes['height'])) : ?> width="<?php echo (int) $image->attributes['width']; ?>" height="<?php echo (int) $image->attributes['height']; ?>"<?php endif; ?><?php echo $lead ? '' : ' loading="lazy"'; ?>>
			<?php endif; ?>
		</div>
		<div class="tis-news-tx">
			<time class="tis-news-date" datetime="<?php echo HTMLHelper::_('date', $date, 'c'); ?>" itemprop="datePublished"><?php echo HTMLHelper::_('date', $date, 'j F Y'); ?></time>
			<<?php echo $tag; ?> itemprop="headline"><a href="<?php echo $link($item); ?>" itemprop="url"><?php echo $esc($item->title); ?></a></<?php echo $tag; ?>>
			<?php echo $item->event->afterDisplayTitle ?? ''; ?>
			<?php echo $item->event->beforeDisplayContent ?? ''; ?>
			<?php if ($lead) : ?>
				<div class="tis-news-in"><?php echo $intro; ?></div>
				<span class="tis-news-btn" aria-hidden="true"><?php echo $words[8]; ?> <i class="fas fa-arrow-right"></i></span>
			<?php endif; ?>
			<?php echo $item->event->afterDisplayContent ?? ''; ?>
		</div>
	</article>
	<?php
};
?>
<div class="tis-news<?php echo $this->pageclass_sfx; ?>">
	<h1 class="visually-hidden"><?php echo $esc($this->category->title . ' - ' . $app->get('sitename')); ?></h1>

	<?php if (empty($this->lead_items) && empty($this->intro_items) && empty($this->link_items)) : ?>
		<p><?php echo Text::_('COM_CONTENT_NO_ARTICLES'); ?></p>
	<?php endif; ?>

	<?php if (!empty($this->lead_items)) : ?>
		<section class="tis-news-top">
			<p class="tis-news-kick"><?php echo $words[$firstPage ? 0 : 2]; ?></p>
			<h2 class="tis-news-h"><?php echo $words[$firstPage ? 1 : 3]; ?></h2>
			<div class="tis-news-leads">
				<?php foreach ($this->lead_items as $item) : ?>
					<?php $card($item, true); ?>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if (!empty($this->intro_items)) : ?>
		<section class="tis-news-band">
			<p class="tis-news-kick"><?php echo $words[4]; ?></p>
			<h2 class="tis-news-h"><?php echo $words[5]; ?></h2>
			<div class="tis-news-grid">
				<?php foreach ($this->intro_items as $item) : ?>
					<?php $card($item); ?>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if (!empty($this->link_items)) : ?>
		<section class="tis-news-early">
			<p class="tis-news-kick"><?php echo $words[6]; ?></p>
			<h2 class="tis-news-h"><?php echo $words[7]; ?></h2>
			<ul class="tis-news-list">
				<?php foreach ($this->link_items as $item) : ?>
					<li><a href="<?php echo $link($item); ?>"><span><?php echo $esc($item->title); ?></span><i class="fas fa-arrow-right" aria-hidden="true"></i></a></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<?php if ($this->params->def('show_pagination', 1) && $this->pagination->pagesTotal > 1) : ?>
		<div class="tis-news-pages"><?php echo $this->pagination->getPagesLinks(); ?></div>
	<?php endif; ?>
</div>
