<?php /** @var array $c @var string $title @var ?array $image */
$ext = fn($u) => is_external_url($u) ? ' target="_blank" rel="noopener noreferrer"' : '';
?>
<div class="page container">
  <h1 class="page-title"><?= e($title) ?></h1>
  <div class="rich page-body"><?= $c['body'] ?></div>
  <?php if ($image): ?>
    <div class="page-image">
      <?php if ($c['imageLink']): ?>
        <a href="<?= e($c['imageLink']) ?>"<?= $ext($c['imageLink']) ?>><?= img_tag($image, ['sizes' => '320px']) ?></a>
      <?php else: ?>
        <?= img_tag($image, ['sizes' => '320px']) ?>
      <?php endif ?>
    </div>
  <?php endif ?>
  <?php if ($c['buttonLabel'] && $c['buttonUrl']): ?>
    <div class="page-button"><a href="<?= e($c['buttonUrl']) ?>" class="btn btn-grey"<?= $ext($c['buttonUrl']) ?>><?= e($c['buttonLabel']) ?></a></div>
  <?php endif ?>
</div>
