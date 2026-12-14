<?php /** @var array $c @var array $cars @var array $all @var array $f */
$count = fn(string $k, string $v) => count(array_filter($all, fn($x) => $x[$k] === $v));
$euro = fn(int $p) => nf($p) . ' €';
$n = count($cars);
?>
<div class="page container">
  <section id="cars-list">
    <h1><?= e($c['title'] ?: "Liste des véhicules d'occasion") ?></h1>
    <?php if (!$all): ?>
      <p class="empty"><?= e($c['emptyText'] ?: 'Aucun véhicule disponible pour le moment.') ?></p>
    <?php else: ?>
      <form class="car-filters" method="get" action="/occasions/" role="search" aria-label="Filtrer et trier les véhicules" data-car-filters>
        <div class="car-filter">
          <label for="flt-marque">Marque</label>
          <select id="flt-marque" name="marque">
            <option value="">Toutes</option>
            <?php foreach ($f['makes'] as $m): ?><option value="<?= e($m) ?>"<?= $m === $f['marque'] ? ' selected' : '' ?>><?= e($m) ?> (<?= $count('make', $m) ?>)</option><?php endforeach ?>
          </select>
        </div>
        <div class="car-filter">
          <label for="flt-carburant">Carburant</label>
          <select id="flt-carburant" name="carburant">
            <option value="">Tous</option>
            <?php foreach ($f['fuels'] as $m): ?><option value="<?= e($m) ?>"<?= $m === $f['carburant'] ? ' selected' : '' ?>><?= e($m) ?> (<?= $count('fuel', $m) ?>)</option><?php endforeach ?>
          </select>
        </div>
        <div class="car-filter">
          <label for="flt-prix-min">Prix minimum</label>
          <select id="flt-prix-min" name="prix_min">
            <option value="">Indifférent</option>
            <?php foreach (CAR_PRICE_STEPS as $p): ?><option value="<?= $p ?>"<?= $p === $f['prix_min'] ? ' selected' : '' ?>><?= e($euro($p)) ?></option><?php endforeach ?>
          </select>
        </div>
        <div class="car-filter">
          <label for="flt-prix-max">Prix maximum</label>
          <select id="flt-prix-max" name="prix_max">
            <option value="">Indifférent</option>
            <?php foreach (CAR_PRICE_STEPS as $p): ?><option value="<?= $p ?>"<?= $p === $f['prix_max'] ? ' selected' : '' ?>><?= e($euro($p)) ?></option><?php endforeach ?>
          </select>
        </div>
        <div class="car-filter">
          <label for="flt-tri">Trier par</label>
          <select id="flt-tri" name="tri">
            <?php foreach (CAR_SORTS as $k => $l): ?><option value="<?= e($k) ?>"<?= $k === $f['tri'] ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach ?>
          </select>
        </div>
        <div class="car-filter-actions">
          <button type="submit" class="btn btn-sm car-filter-submit">Filtrer</button>
          <a href="/occasions/" class="car-filter-reset"<?= $f['active'] ? '' : ' hidden' ?>>Réinitialiser</a>
        </div>
      </form>

      <div id="cars-results">
        <p class="cars-count" role="status"><?= $n ?> véhicule<?= $n > 1 ? 's' : '' ?><?= $f['active'] && $n !== count($all) ? ' sur ' . count($all) : '' ?></p>
        <?php if (!$cars): ?>
          <p class="empty">Aucun véhicule ne correspond à ces critères. <a href="/occasions/">Voir tout le stock</a></p>
        <?php endif ?>
        <?php foreach ($cars as $i => $car): $href = '/occasions/' . $car['slug'] . '/'; ?>
          <article class="car">
            <a href="<?= e($href) ?>" class="image-container" tabindex="-1" aria-hidden="true">
              <?= img_tag($car['images'][0] ?? null, ['small' => true, 'alt' => car_full_title($car), 'priority' => $i < 2]) ?>
            </a>
            <div class="right">
              <h2 class="car-title"><a href="<?= e($href) ?>"><?= e(car_full_title($car)) ?></a></h2>
              <p class="car-meta"><?= e(car_summary($car)) ?></p>
              <p class="car-price"><?= $car['status'] === 'sold' ? '<span class="sold-badge">Vendu</span>' : e(format_price($car['price'])) ?></p>
              <a href="<?= e($href) ?>" class="btn btn-sm car-btn"><?= e($c['buttonLabel'] ?: 'Voir le véhicule') ?><span class="sr-only"> : <?= e(car_full_title($car)) ?></span></a>
            </div>
          </article>
        <?php endforeach ?>
      </div>
    <?php endif ?>
  </section>
</div>
