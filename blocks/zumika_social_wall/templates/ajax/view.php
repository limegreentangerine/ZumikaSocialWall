<?php
defined('C5_EXECUTE') or die('Access Denied.');
use Concrete\Core\View\View;

if ($feedKey === '') {
    return;
}

if (($mode ?? 'embed') !== 'stored') { ?>
<div data-zumika-feed="<?php echo h($feedKey) ?>"<?php echo $layout !== '' ? ' data-zumika-layout="' . h($layout) . '"' : '' ?><?php echo (int) $postLimit > 0 ? ' data-zumika-limit="' . (int) $postLimit . '"' : '' ?>></div>
<?php
    return;
}

/** @var \ZumikaSocialWall\Entity\Post[] $posts */
/** @var \Concrete\Core\Search\Pagination\Pagination $pagination */
$networkNames = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'x' => 'X', 'twitter' => 'X', 'linkedin' => 'LinkedIn', 'vimeo' => 'Vimeo', 'rss' => 'RSS'];
?>
<section class="zsw" data-zsw-more="<?php echo h($loadMoreUrl) ?>" data-zsw-more-label="<?php echo h(t('Load more')) ?>" data-zsw-empty="<?php echo h(t('No posts to show yet.')) ?>">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <div class="zsw__bar">
                    <nav class="zsw__tabs" aria-label="<?php echo h(t('Filter by network')) ?>">
                        <?php foreach ($tabs as $key => $href) { ?>
                            <a class="zsw__tab" href="<?php echo h($href) ?>" data-zsw-network="<?php echo h($key) ?>"<?php echo $key === $network ? ' aria-current="true"' : '' ?>>
                                <?php echo h($key === '' ? t('All') : ($networkNames[$key] ?? ucfirst($key))) ?>
                            </a>
                        <?php } ?>
                    </nav>
            
                    <?php // Tags (e.g. "Show posts from: All nations") appear once Zumika sends them
                    if ($tags) { ?>
                        <label class="zsw__tags">
                            <span><?php echo t('Show posts from') ?></span>
                            <select data-zsw-tag>
                                <option value=""><?php echo t('All') ?></option>
                                <?php foreach ($tags as $t) { ?>
                                    <option value="<?php echo h($t) ?>"<?php echo $t === ($tag ?? '') ? ' selected' : '' ?>><?php echo h($t) ?></option>
                                <?php } ?>
                            </select>
                        </label>
                    <?php } ?>
                </div>
            
                <div class="zsw__grid" data-zsw-grid>
                    <?php if (!$posts) { ?>
                        <p class="zsw__empty"><?php echo t('No posts to show yet.') ?></p>
                    <?php } ?>
                    <?php foreach ($posts as $post) {
                        View::element('post_card', ['post' => $post], 'zumika_social_wall');
                    } ?>
                </div>
            
                <?php if ($lazyLoad) { ?>
                    <?php if ($pagination->hasNextPage()) { ?>
                        <div class="zsw__more"><button type="button" class="zsw__more-button" data-zsw-next="<?php echo $pagination->getNextPage() ?>"><?php echo t('Load more') ?></button></div>
                    <?php } ?>
                <?php } elseif ($pagination->haveToPaginate()) { ?>
                    <div class="zsw__pagination"><?php echo $pagination->renderDefaultView() ?></div>
                <?php } ?>
            </div>
        </div>
    </div>
</section>
