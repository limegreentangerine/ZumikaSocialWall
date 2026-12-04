<?php
defined('C5_EXECUTE') or die('Access Denied.');
use Concrete\Core\View\View;

if ($feedKey === '') {
    return;
}

$title = $title ?? '';
$linkUrl = $linkUrl ?? '';
$linkText = $linkText ?? '';

if (($mode ?? 'embed') !== 'stored') { ?>
<?php if ($title !== '') { ?><h2 class="zsw__title"><?php echo h($title) ?></h2><?php } ?>
<div data-zumika-feed="<?php echo h($feedKey) ?>"<?php echo $layout !== '' ? ' data-zumika-layout="' . h($layout) . '"' : '' ?><?php echo (int) $postLimit > 0 ? ' data-zumika-limit="' . (int) $postLimit . '"' : '' ?>></div>
<?php if ($linkUrl !== '' && $linkText !== '') { ?><p class="zsw__link-more"><a class="btn btn-primary" href="<?php echo h($linkUrl) ?>"><?php echo h($linkText) ?></a></p><?php } ?>
<?php
    return;
}

/** @var \ZumikaSocialWall\Entity\Post[] $posts */
/** @var \Concrete\Core\Search\Pagination\Pagination $pagination */
$networkNames = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'x' => 'X', 'twitter' => 'X', 'linkedin' => 'LinkedIn', 'vimeo' => 'Vimeo', 'rss' => 'RSS'];
?>
<section class="zsw"<?php echo $lazyLoad ? ' data-zsw-more="' . h($loadMoreUrl) . '" data-zsw-more-label="' . h(t('Load more')) . '"' : '' ?>>
    <?php if ($title !== '') { ?>
        <h2 class="zsw__title"><?php echo h($title) ?></h2>
    <?php } ?>

    <div class="zsw__bar">
        <?php if (count($tabs) > 2) { ?>
            <nav class="zsw__tabs" aria-label="<?php echo h(t('Filter by network')) ?>">
                <?php foreach ($tabs as $key => $href) { ?>
                    <a class="zsw__tab" href="<?php echo h($href) ?>" data-zsw-network="<?php echo h($key) ?>"<?php echo $key === $network ? ' aria-current="true"' : '' ?>>
                        <?php echo h($key === '' ? t('All') : ($networkNames[$key] ?? ucfirst($key))) ?>
                    </a>
                <?php } ?>
            </nav>
        <?php } ?>

        <?php // Tags (e.g. "Show posts from: All nations") appear once Zumika sends them; filtering on them is not wired up yet
        if ($tags) { ?>
            <label class="zsw__tags">
                <span><?php echo t('Show posts from') ?></span>
                <select disabled>
                    <option><?php echo t('All') ?></option>
                    <?php foreach ($tags as $tag) { ?>
                        <option><?php echo h($tag) ?></option>
                    <?php } ?>
                </select>
            </label>
        <?php } ?>
    </div>

    <?php if (!$posts) { ?>
        <p class="zsw__empty"><?php echo t('No posts to show yet.') ?></p>
    <?php } ?>

    <div class="zsw__grid" data-zsw-grid>
        <?php foreach ($posts as $post) {
            View::element('post_card', ['post' => $post], 'zumika_social_wall');
        } ?>
    </div>

    <?php if ($lazyLoad) { ?>
        <?php if ($pagination->hasNextPage()) { ?>
            <div class="zsw__more"><button type="button" class="zsw__more-button btn btn-secondary" data-zsw-next="<?php echo $pagination->getNextPage() ?>"><?php echo t('Load more') ?></button></div>
        <?php } ?>
    <?php } elseif ($pagination->haveToPaginate()) { ?>
        <div class="zsw__pagination"><?php echo $pagination->renderDefaultView() ?></div>
    <?php } ?>

    <?php if ($linkUrl !== '' && $linkText !== '') { ?>
        <p class="zsw__link-more"><a class="btn btn-primary" href="<?php echo h($linkUrl) ?>"><?php echo h($linkText) ?></a></p>
    <?php } ?>
</section>
