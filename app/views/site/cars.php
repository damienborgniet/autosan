<?php /** @var array $c @var array $cars */ ?>
<div class="page container">
  <section id="cars-list">
    <h1><?= e($c['title'] ?: "Liste des véhicules d'occasion") ?></h1>
    <?php if (!$cars): ?><p class="empty"><?= e($c['emptyText'] ?: 'Aucun véhicule disponible pour le moment.') ?></p><?php endif ?>
    <?php foreach ($cars as $i => $car): $href = '/occasions/' . $car['slug'] . '/'; ?>
      <article class="car">
        <a href="<?= e($href) ?>" class="image-container" tabindex="-1" aria-hidden="true">
          <?= img_tag($car['images'][0] ?? null, ['small' => true, 'alt' => car_full_title($car), 'priority' => $i < 2]) ?>
        </a>
        <div class="right">
          <h2 class="car-title"><a href="<?= e($href) ?>"><?= e(car_full_title($car)) ?></a></h2>
          <p class="car-meta"><?= e(car_summary($car)) ?></p>
          <p class="car-price"><?= e(format_price($car['price'])) ?></p>
          <a href="<?= e($href) ?>" class="btn btn-sm car-btn"><?= e($c['buttonLabel'] ?: 'Voir le véhicule') ?></a>
        </div>
      </article>
    <?php endforeach ?>
  </section>
</div>
