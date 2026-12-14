<?php
/** @var array $cars */
$labels = CAR_STATUSES;
$count = fn($st) => count(array_filter($cars, fn($c) => $c['status'] === $st));
?>
<header class="adm-head">
  <h1>Véhicules</h1>
  <span class="adm-head-actions">
    <a href="/admin/vehicules/autoscout/" class="adm-btn">↓ Importer depuis AutoScout24</a>
    <a href="/admin/vehicules/nouveau/" class="adm-btn primary">+ Ajouter un véhicule</a>
  </span>
</header>
<p class="adm-muted">L'ordre ci-dessous est celui de la page « Stock occasions ». Les 3 premiers (ou ceux marqués « À la une ») apparaissent sur l'accueil.</p>
<div class="adm-filters" role="group" aria-label="Filtrer" data-car-filters>
  <button type="button" class="on" data-filter="all">Tous (<?= count($cars) ?>)</button>
  <?php foreach ($labels as $k => $l): ?><button type="button" data-filter="<?= $k ?>"><?= $l ?> (<?= $count($k) ?>)</button><?php endforeach ?>
  <span class="adm-muted" data-saving hidden>Enregistrement…</span>
</div>
<?php if (!$cars): ?><p class="adm-panel">Aucun véhicule. <a href="/admin/vehicules/nouveau/">Ajouter le premier</a>.</p><?php endif ?>
<ul class="adm-cars" data-cars>
  <?php foreach ($cars as $c): $thumb = $c['images'][0]['id'] ?? ''; $n = count($c['images']); ?>
    <li class="adm-car status-<?= e($c['status']) ?>" data-id="<?= e($c['id']) ?>" data-status="<?= e($c['status']) ?>">
      <div class="adm-car-order">
        <button type="button" data-car-move="-1" aria-label="Monter">▲</button>
        <button type="button" data-car-move="1" aria-label="Descendre">▼</button>
      </div>
      <a href="/admin/vehicules/<?= e($c['id']) ?>/" class="adm-car-thumb"><?= $thumb ? '<img src="' . e(media_url($thumb, 'sm')) . '" alt="">' : '<span>Pas de photo</span>' ?></a>
      <div class="adm-car-info">
        <?php if ($c['status'] === 'disabled'): ?><span class="adm-badge-disabled">Désactivée · à vérifier avant mise en ligne</span><?php endif ?>
        <a href="/admin/vehicules/<?= e($c['id']) ?>/" class="adm-car-title"><?= e(car_full_title($c)) ?></a>
        <div class="adm-muted">
          <?= e(format_price($c['price'])) ?> · <?= e($c['first_registration'] ?: '—') ?> · <?= $c['mileage'] !== null ? e(nf($c['mileage']) . ' km') : '—' ?> · <?= $n ?> photo<?= $n > 1 ? 's' : '' ?>
          <?php if ($c['featured']): ?> · <strong class="adm-star">★ À la une</strong><?php endif ?>
        </div>
      </div>
      <div class="adm-car-actions">
        <select class="adm-status <?= e($c['status']) ?>" data-car-status aria-label="Statut">
          <?php foreach ($labels as $k => $l): ?><option value="<?= $k ?>"<?= $c['status'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?>
        </select>
        <a href="/admin/vehicules/<?= e($c['id']) ?>/" class="adm-btn small">Modifier</a>
        <a href="/admin/vehicules/<?= e($c['id']) ?>/partage/" class="adm-link" title="Préparer une publication Facebook">Partager</a>
        <a href="/occasions/<?= e($c['slug']) ?>/" target="_blank" rel="noopener" class="adm-link"<?= in_array($c['status'], ['draft', 'disabled', 'invisible'], true) ? ' hidden' : '' ?> data-car-view>Voir ↗</a>
        <span data-confirm-wrap>
          <button type="button" class="adm-link danger" data-confirm>Supprimer</button>
          <span class="adm-confirm" hidden>Supprimer définitivement ?
            <button type="button" class="adm-link danger" data-car-delete>Oui</button>
            <button type="button" class="adm-link" data-confirm-cancel>Non</button>
          </span>
        </span>
      </div>
    </li>
  <?php endforeach ?>
</ul>
