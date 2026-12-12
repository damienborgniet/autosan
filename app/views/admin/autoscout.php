<?php /** @var array $new @var array $gone @var int $total @var string $error @var string $dealerUrl */ ?>
<header class="adm-head">
  <h1>Importer depuis AutoScout24</h1>
  <a href="/admin/vehicules/" class="adm-btn">← Retour aux véhicules</a>
</header>
<p class="adm-muted">Annonces lues sur <a href="<?= e($dealerUrl) ?>" target="_blank" rel="noopener">la page AutoScout24 du garage ↗</a>. Les véhicules importés arrivent avec le statut <strong>Désactivée</strong> : ils ne sont pas visibles sur le site tant que vous ne les passez pas « En ligne ».</p>

<?php if ($error): ?>
  <div class="adm-flash err" role="alert"><?= e($error) ?></div>
<?php else: ?>
  <section class="adm-panel">
    <?php if (!$new): ?>
      <h2>Tout est à jour</h2>
      <p style="margin:0">Les <?= (int)$total ?> annonces AutoScout24 du garage sont déjà sur le site.</p>
    <?php else: ?>
      <h2><?= count($new) ?> annonce<?= count($new) > 1 ? 's' : '' ?> AutoScout24 pas encore sur le site</h2>
      <form data-as24-import>
        <ul class="adm-simple-list as24-list">
          <?php foreach ($new as $l): ?>
            <li data-as24-row="<?= e($l['id']) ?>">
              <label class="as24-check">
                <input type="checkbox" name="ids[]" value="<?= e($l['id']) ?>" checked>
                <span><strong><?= e($l['title'] ?: 'Annonce ' . substr($l['id'], 0, 8)) ?></strong><?= $l['price'] ? ' · ' . e(format_price($l['price'])) : '' ?></span>
              </label>
              <span class="as24-state" data-as24-state aria-live="polite"></span>
              <a href="<?= e($l['url']) ?>" target="_blank" rel="noopener" class="adm-link">Voir sur AutoScout24 ↗</a>
            </li>
          <?php endforeach ?>
        </ul>
        <p class="as24-actions">
          <button type="submit" class="adm-btn primary" data-as24-go>Importer la sélection</button>
          <span class="adm-muted" data-as24-progress role="status"></span>
        </p>
      </form>
      <p class="adm-muted" style="margin-bottom:0">Pour chaque annonce : infos du véhicule, prix, description, équipements et photos (jusqu'à <?= AUTOSCOUT_MAX_PHOTOS ?>). Comptez quelques secondes par véhicule.</p>
    <?php endif ?>
  </section>

  <?php if ($gone): ?>
    <section class="adm-panel">
      <h2>En ligne sur le site mais plus sur AutoScout24</h2>
      <p class="adm-muted" style="margin-top:0">Peut-être vendus ? Rien n'est modifié automatiquement : vérifiez et changez le statut si besoin.</p>
      <ul class="adm-simple-list">
        <?php foreach ($gone as $c): ?>
          <li><span><?= e(trim($c['make'] . ' ' . $c['model'] . ' ' . $c['version'])) ?></span><a href="/admin/vehicules/<?= e($c['id']) ?>/" class="adm-link">Ouvrir</a></li>
        <?php endforeach ?>
      </ul>
    </section>
  <?php endif ?>
<?php endif ?>
