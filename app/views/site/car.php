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
        <div class="gallery" data-gallery>
          <div class="image-box">
            <img src="<?= e(media_url($imgs[0]['id'])) ?>" srcset="<?= e(media_srcset($imgs[0]['id'], $imgs[0]['width'])) ?>" sizes="(max-width: 767px) 100vw, 540px" width="<?= $imgs[0]['width'] ?>" height="<?= $imgs[0]['height'] ?>" alt="<?= e($title) ?> — photo 1 sur <?= count($imgs) ?>" fetchpriority="high" data-main>
            <?php if (count($imgs) > 1): ?>
              <button type="button" class="previous" aria-label="Photo précédente"></button>
              <button type="button" class="next" aria-label="Photo suivante"></button>
            <?php endif ?>
          </div>
          <?php if (count($imgs) > 1): ?>
            <div class="thumbnails-wrapper">
              <ul class="thumbnails">
                <?php foreach ($imgs as $i => $im): ?>
                  <li class="thumbnail<?= $i === 0 ? ' active' : '' ?>">
                    <button type="button" aria-label="Afficher la photo <?= $i + 1 ?>" data-src="<?= e(media_url($im['id'])) ?>" data-srcset="<?= e(media_srcset($im['id'], $im['width'])) ?>" data-alt="<?= e($title) ?> — photo <?= $i + 1 ?> sur <?= count($imgs) ?>">
                      <img src="<?= e(media_url($im['id'], 'sm')) ?>" alt="" width="250" height="188" loading="lazy" decoding="async">
                    </button>
                  </li>
                <?php endforeach ?>
              </ul>
            </div>
          <?php endif ?>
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
      Intéressé par ce véhicule ? Contactez-nous au <a href="<?= e(tel_href($co['phone'])) ?>"><?= e($co['phone']) ?></a>
      <?php if ($co['mobile']): ?> ou au <a href="<?= e(tel_href($co['mobile'])) ?>"><?= e($co['mobile']) ?></a><?php endif ?><?php if ($co['email']): ?>, ou par e-mail : <a href="mailto:<?= e($co['email']) ?>?subject=<?= rawurlencode($title) ?>"><?= e($co['email']) ?></a><?php endif ?>.
    </p>
  </section>
</div>
