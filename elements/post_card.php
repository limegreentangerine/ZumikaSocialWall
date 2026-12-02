<?php
defined('C5_EXECUTE') or die('Access Denied.');
/** @var \ZumikaSocialWall\Entity\Post $post */

// Only http(s) links reach href/src, whatever the API sends
$safe = static fn(?string $u): string => $u !== null && preg_match('#^https?://#i', $u) ? $u : '';

$icons = [
    'instagram' => '<path d="M12 7.3a4.7 4.7 0 1 0 0 9.4 4.7 4.7 0 0 0 0-9.4Zm0 7.7a3 3 0 1 1 0-6 3 3 0 0 1 0 6Zm6-7.9a1.1 1.1 0 1 1-2.2 0 1.1 1.1 0 0 1 2.2 0ZM16.4 3H7.6A4.6 4.6 0 0 0 3 7.6v8.8A4.6 4.6 0 0 0 7.6 21h8.8a4.6 4.6 0 0 0 4.6-4.6V7.6A4.6 4.6 0 0 0 16.4 3Zm2.9 13.4a2.9 2.9 0 0 1-2.9 2.9H7.6a2.9 2.9 0 0 1-2.9-2.9V7.6a2.9 2.9 0 0 1 2.9-2.9h8.8a2.9 2.9 0 0 1 2.9 2.9Z"/>',
    'tiktok' => '<path d="M16.6 3h-3v12.2a2.6 2.6 0 1 1-2.6-2.6c.3 0 .5 0 .8.1V9.6a5.7 5.7 0 1 0 4.8 5.6V9a7 7 0 0 0 4 1.3V7.2a4 4 0 0 1-4-4.2Z"/>',
    'facebook' => '<path d="M13.5 21v-7.6h2.6l.4-3h-3V8.5c0-.9.3-1.5 1.5-1.5h1.6V4.3a21 21 0 0 0-2.3-.1c-2.3 0-3.9 1.4-3.9 4v2.2H7.8v3h2.6V21Z"/>',
    'youtube' => '<path d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2 26 26 0 0 0 2 12a26 26 0 0 0 .4 4.8 2.5 2.5 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8A26 26 0 0 0 22 12a26 26 0 0 0-.4-4.8ZM10 15V9l5.2 3Z"/>',
    'rss' => '<path d="M5 3v3a15 15 0 0 1 15 15h3A18 18 0 0 0 5 3Zm0 6v3a9 9 0 0 1 9 9h3A12 12 0 0 0 5 9Zm2 8a2 2 0 1 0 0 4 2 2 0 0 0 0-4Z"/>',
];

$date = app('date');
$age = time() - $post->getPostedAt()->getTimestamp();
// timeSince() returns a plain date after a year, which doesn't read well with "ago"
$when = $age > 365 * 86400 ? $date->timeSince($post->getPostedAt()->getTimestamp()) : t('%s ago', $date->timeSince($post->getPostedAt()->getTimestamp()));
$image = $safe($post->getImage());
$isVideo = in_array($post->getMediaType(), ['video', 'embed'], true);
// RSS cards link out to the article; social posts stay unlinked (1.3.1)
$link = $post->getNetwork() === 'rss' && !$isVideo ? $safe($post->getUrl()) : '';
$handle = $post->getAuthorHandle() !== '' ? '@' . ltrim($post->getAuthorHandle(), '@') : $post->getAuthorName();
?>
<article class="zsw__card">
    <?php if ($link !== '') { ?>
        <a class="zsw__link" href="<?php echo h($link) ?>" target="_blank" rel="noopener">
    <?php } ?>
    <?php if ($image !== '') { ?>
        <span class="zsw__media">
            <?php if ($isVideo) { ?>
                <?php // Cover + our play icon; view.js swaps in the player on click so no network UI shows before playback?>
                <button type="button" class="zsw__play-button" data-zsw-play="<?php echo h($safe($post->getVideo())) ?>" data-zsw-type="<?php echo h($post->getMediaType()) ?>" data-zsw-source="<?php echo h($post->getNetwork()) ?>" data-zsw-url="<?php echo h($safe($post->getUrl())) ?>" aria-label="<?php echo h(t('Play video')) ?>">
                    <img src="<?php echo h($image) ?>" alt="" loading="lazy"<?php echo $post->getImageWidth() && $post->getImageHeight() ? ' width="' . $post->getImageWidth() . '" height="' . $post->getImageHeight() . '"' : '' ?>>
                    <span class="zsw__play" aria-hidden="true"></span>
                </button>
            <?php } else { ?>
                <img src="<?php echo h($image) ?>" alt="" loading="lazy"<?php echo $post->getImageWidth() && $post->getImageHeight() ? ' width="' . $post->getImageWidth() . '" height="' . $post->getImageHeight() . '"' : '' ?>>
            <?php } ?>
        </span>
    <?php } ?>
    <span class="zsw__network zsw__network--<?php echo h($post->getNetwork()) ?>" title="<?php echo h(ucfirst($post->getNetwork())) ?>">
        <?php if (isset($icons[$post->getNetwork()])) { ?>
            <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><?php echo $icons[$post->getNetwork()] ?></svg>
        <?php } else { ?>
            <?php echo h(mb_substr($post->getNetwork(), 0, 1)) ?>
        <?php } ?>
        <span class="zsw__sr"><?php echo h(ucfirst($post->getNetwork())) ?></span>
    </span>
    <span class="zsw__body">
        <span class="zsw__author">
            <?php if ($safe($post->getAuthorAvatar()) !== '') { ?>
                <img class="zsw__avatar" src="<?php echo h($safe($post->getAuthorAvatar())) ?>" alt="" loading="lazy" width="32" height="32">
            <?php } else { ?>
                <span class="zsw__avatar" aria-hidden="true"></span>
            <?php } ?>
            <span class="zsw__handle"><?php echo h($handle) ?></span>
        </span>
        <?php if ($post->getText() !== null) { ?>
            <span class="zsw__text"><?php echo nl2br(h($post->getText())) ?></span>
        <?php } ?>
        <span class="zsw__meta">
            <?php echo h($when) ?><?php if ($post->getLikes() > 0) { ?> · <?php echo h(t2('%d like', '%d likes', $post->getLikes())) ?><?php } ?>
        </span>
    </span>
    <?php if ($link !== '') { ?>
        </a>
    <?php } ?>
</article>
