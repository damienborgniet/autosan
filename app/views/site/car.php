<?php
/** @var array $car @var array $s @var string $back */
$title = car_full_title($car);
$equipment = array_values(array_filter(array_map('trim', explode("\n", $car['equipment']))));
$imgs = $car['images'];
$co = $s['company'];
?>
<div class="page container" id="car">
  <a href="/occasions/" class="btn btn-back">‹ <?= e($back) ?></a>

  <section class="car-main">
    <div class="car-left">
      <?php if (!$imgs): ?>
        <div class="image-box empty"></div>
      <?php else: ?>
        <?php
          $n = count($imgs);
          $icon = fn($d) => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $d . '"/></svg>';
          $prevIcon = $icon('M15 5l-7 7 7 7');
          $nextIcon = $icon('M9 5l7 7-7 7');
        ?>
        <div class="gallery" data-gallery>
          <div class="image-box">
            <img src="<?= e(media_url($imgs[0]['id'])) ?>" srcset="<?= e(media_srcset($imgs[0]['id'], $imgs[0]['width'])) ?>" sizes="(max-width: 767px) 100vw, 570px" width="<?= $imgs[0]['width'] ?>" height="<?= $imgs[0]['height'] ?>" alt="<?= e($title) ?> — photo 1 sur <?= $n ?>" fetchpriority="high" data-main>
            <div class="gallery-actions">
              <button type="button" data-share aria-label="Partager ce véhicule"><?= $icon('M12 15V4M8 8l4-4 4 4M6 11H5v9h14v-9h-1') ?></button>
            </div>
            <span class="gallery-badge" aria-hidden="true">autosan.be</span>
            <span class="gallery-toast" role="status" data-toast></span>
          </div>
          <div class="gallery-bar">
            <span class="gallery-count"><?= $icon('M8 4h12v11M4 8h12v12H4zM4 17l4-4 4 4M11 16l2-2 3 3') ?><span><span data-current>01</span> / <?= sprintf('%02d', $n) ?> photo<?= $n > 1 ? 's' : '' ?></span></span>
            <div class="gallery-tools">
              <button type="button" data-zoom aria-pressed="false" aria-label="Zoomer sur la photo"><?= $icon('M10.5 4a6.5 6.5 0 1 0 0 13 6.5 6.5 0 0 0 0-13zM15.5 15.5L21 21M10.500 8v5M8 10.500h5') ?></button>
              <button type="button" data-expand aria-label="Afficher en plein écran"><?= $icon('M14 4h6v6M20 4l-7 7M10 20H4v-6M4 20l7-7') ?></button>
              <?php if ($n > 1): ?>
                <button type="button" data-prev aria-label="Photo précédente"><?= $prevIcon ?></button>
                <button type="button" data-next aria-label="Photo suivante"><?= $nextIcon ?></button>
              <?php endif ?>
            </div>
          </div>
          <?php if ($n > 1): ?>
            <ul class="thumbnails">
              <?php foreach ($imgs as $i => $im): ?>
                <li class="thumbnail<?= $i === 0 ? ' active' : '' ?>"<?= $n > 5 && $i >= 4 ? ' hidden' : '' ?>>
                  <button type="button" aria-label="Afficher la photo <?= $i + 1 ?>" data-src="<?= e(media_url($im['id'])) ?>" data-srcset="<?= e(media_srcset($im['id'], $im['width'])) ?>" data-alt="<?= e($title) ?> — photo <?= $i + 1 ?> sur <?= $n ?>">
                    <img src="<?= e(media_url($im['id'], 'sm')) ?>" alt="" width="250" height="188" loading="lazy" decoding="async">
                  </button>
                </li>
              <?php endforeach ?>
              <?php if ($n > 5): ?>
                <li class="thumbnail-more"><button type="button" data-more><strong>+<?= $n - 4 ?></strong><span>Voir photos</span></button></li>
              <?php endif ?>
            </ul>
          <?php endif ?>
          <dialog class="lightbox" aria-label="Photos en plein écran">
            <img alt="" data-full>
            <button type="button" class="lightbox-close" data-close aria-label="Fermer"><?= $icon('M6 6l12 12M18 6L6 18') ?></button>
            <?php if ($n > 1): ?>
              <button type="button" class="lightbox-prev" data-prev aria-label="Photo précédente"><?= $prevIcon ?></button>
              <button type="button" class="lightbox-next" data-next aria-label="Photo suivante"><?= $nextIcon ?></button>
            <?php endif ?>
            <span class="lightbox-count"><span data-current>01</span> / <?= sprintf('%02d', $n) ?></span>
          </dialog>
        </div>
      <?php endif ?>
    </div>
    <div class="car-right">
      <h1 class="car-heading">
        <strong><?= e(car_title($car)) ?></strong>
        <?php if ($car['version']): ?><span class="car-version"><?= e($car['version']) ?></span><?php endif ?>
      </h1>
      <p class="price"><?= $car['status'] === 'sold' ? '<span class="sold-badge">Vendu</span>' : e(format_price($car['price'])) ?></p>
      <ul class="details-list">
        <?php foreach (car_specs($car) as [$label, $value]): ?>
          <li class="item"><span class="title"><?= e($label) ?> :</span><span class="value"><?= e($value) ?></span></li>
        <?php endforeach ?>
      </ul>
    </div>
  </section>

  <?php if ($car['description'] || $equipment): ?>
    <section class="more-details">
      <?php if ($car['description']): ?>
        <div><h2>Description</h2><div class="rich"><?= $car['description'] ?></div></div>
      <?php endif ?>
      <?php if ($equipment): ?>
        <div><h2>Équipements</h2><ul class="equipment"><?php foreach ($equipment as $eq): ?><li><?= e($eq) ?></li><?php endforeach ?></ul></div>
      <?php endif ?>
    </section>
  <?php endif ?>

  <section class="car-contact">
    <p>
      Intéressé par ce véhicule ? Contactez-nous au <a href="<?= e(tel_href($co['phone'])) ?>" title="Appeler le <?= e($co['phone']) ?>"><?= e($co['phone']) ?></a>
      <?php if ($co['mobile']): ?> ou au <a href="<?= e(tel_href($co['mobile'])) ?>" title="Appeler le <?= e($co['mobile']) ?>"><?= e($co['mobile']) ?></a><?php endif ?><?php if ($co['email']): ?>, ou par e-mail : <a href="mailto:<?= e($co['email']) ?>?subject=<?= rawurlencode($title) ?>"><?= e($co['email']) ?></a><?php endif ?>.
    </p>
  </section>
</div>
