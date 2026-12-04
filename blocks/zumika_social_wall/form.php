<?php
defined('C5_EXECUTE') or die('Access Denied.');
/** @var \Concrete\Core\Form\Service\Form $form */
$feedKey = $feedKey ?? '';
$layout = $layout ?? '';
$postLimit = $postLimit ?? 0;
$mode = $mode ?? 'embed';
$lazyLoad = $lazyLoad ?? 0;
$title = $title ?? '';
$linkCID = (int) ($linkCID ?? 0);
$linkText = $linkText ?? '';
$options = ['' => t('Choose a feed…')];
foreach ($result['feeds'] as $feed) {
    $options[$feed['key']] = $feed['name'];
}
// Keep a previously chosen feed selectable even if the API is unreachable right now.
if ($feedKey !== '' && !isset($options[$feedKey])) {
    $options[$feedKey] = $feedKey;
}
?>
<?php if ($result['error'] !== '') { ?>
    <div class="alert alert-warning"><?php echo h($result['error']) ?></div>
<?php } ?>

<div class="form-group mb-3">
    <?php echo $form->label('feedKey', t('Feed')) ?>
    <?php echo $form->select('feedKey', $options, $feedKey) ?>
</div>

<div class="form-group mb-3">
    <?php echo $form->label('mode', t('Show posts using')) ?>
    <?php echo $form->select('mode', $modes, $mode) ?>
    <div class="form-text" data-zsw-mode="stored"><?php echo t('Posts come from the “Sync Zumika feeds” task (Dashboard > System & Settings > Automation).') ?></div>
</div>

<div class="form-group mb-3" data-zsw-mode="embed">
    <?php echo $form->label('layout', t('Layout')) ?>
    <?php echo $form->select('layout', $layouts, $layout) ?>
</div>

<div class="form-group mb-3">
    <?php echo $form->label('postLimit', t('Posts per page')) ?>
    <?php echo $form->number('postLimit', $postLimit, ['min' => 0, 'max' => 50]) ?>
    <div class="form-text" data-zsw-mode="embed"><?php echo t('0 uses the number set in Zumika.') ?></div>
    <div class="form-text" data-zsw-mode="stored"><?php echo t('0 shows %d.', \Concrete\Package\ZumikaSocialWall\Block\ZumikaSocialWall\Controller::DEFAULT_PER_PAGE) ?></div>
</div>

<div class="form-check mb-3" data-zsw-mode="stored">
    <?php echo $form->checkbox('lazyLoad', 1, (bool) $lazyLoad) ?>
    <?php echo $form->label('lazyLoad', t('Lazy load (a “Load more” button fetches further posts without reloading the page)'), ['class' => 'form-check-label']) ?>
</div>

<div class="form-group mb-3">
    <?php echo $form->label('title', t('Heading')) ?>
    <?php echo $form->text('title', $title, ['maxlength' => 255]) ?>
</div>

<div class="form-group mb-3">
    <?php echo $form->label('linkCID', t('Button links to')) ?>
    <?php echo app('helper/form/page_selector')->selectPage('linkCID', $linkCID ?: null) ?>
</div>

<div class="form-group mb-3">
    <?php echo $form->label('linkText', t('Button text')) ?>
    <?php echo $form->text('linkText', $linkText, ['maxlength' => 255]) ?>
    <div class="form-text"><?php echo t('The button only shows when both a page and text are set.') ?></div>
</div>

<script>
(() => {
    const mode = document.getElementById('mode');
    const sync = () => document.querySelectorAll('[data-zsw-mode]').forEach((el) => {
        el.hidden = el.dataset.zswMode !== mode.value;
    });
    mode.addEventListener('change', sync);
    sync();
})();
</script>
