<?php
/** @var array $car @var string $url @var string $text @var ?string $collage @var bool $local @var bool $published */
$fb = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($url);
$dbg = 'https://developers.facebook.com/tools/debug/?q=' . rawurlencode($url);
?>
<header class="adm-head">
  <div>
    <h1>Partager : <?= e(car_full_title($car)) ?></h1>
    <p class="adm-muted"><?= e(format_price($car['price'])) ?> · <?= count($car['images']) ?> photo<?= count($car['images']) > 1 ? 's' : '' ?></p>
  </div>
  <a class="adm-btn" href="/admin/vehicules/<?= e($car['id']) ?>/">← Retour à la fiche</a>
</header>

<?php if (!$published): ?><p class="adm-panel adm-warn">Cette annonce est un brouillon : elle n'est pas visible sur le site, le lien partagé ne fonctionnera pas. Passez-la « En ligne » avant de publier.</p><?php endif ?>
<?php if ($local): ?><p class="adm-panel adm-warn">Le site tourne en local : Facebook ne peut pas lire l'aperçu d'une adresse locale. Le partage ne fonctionnera qu'avec le site en ligne.</p><?php endif ?>

<section class="adm-panel">
  <h2>1. Partager le lien (aperçu automatique)</h2>
  <p class="adm-muted">Facebook affiche une carte avec le visuel ci-dessous, le titre, le prix et la description de l'annonce.</p>
  <?php if ($collage): ?>
    <img class="share-preview" src="<?= e($collage) ?>" alt="Aperçu du visuel de partage" width="600" height="315">
  <?php else: ?>
    <p class="adm-muted">Une seule photo : l'aperçu utilisera cette photo. Ajoutez-en d'autres pour obtenir un visuel en collage.</p>
  <?php endif ?>
  <div class="share-actions">
    <a class="adm-btn primary" href="<?= e($fb) ?>" target="_blank" rel="noopener" data-share-popup>Partager sur Facebook</a>
    <a class="adm-btn" href="<?= e($dbg) ?>" target="_blank" rel="noopener" title="À utiliser si Facebook affiche encore l'ancien aperçu après une modification">Actualiser l'aperçu Facebook</a>
  </div>
</section>

<section class="adm-panel">
  <h2>2. Publication avec carrousel de photos</h2>
  <p class="adm-muted">Dans Facebook, créez une publication, collez le texte et ajoutez les photos : elles s'affichent en carrousel.</p>
  <label class="share-label" for="share-text">Texte de la publication (modifiable)</label>
  <textarea id="share-text" rows="10" class="share-text"><?= e($text) ?></textarea>
  <div class="share-actions">
    <button type="button" class="adm-btn primary" data-copy="#share-text">Copier le texte</button>
    <span class="adm-muted" data-copy-done hidden>Texte copié ✓</span>
  </div>

  <h3>Photos (JPEG)</h3>
  <?php if (!$car['images']): ?><p class="adm-muted">Aucune photo sur cette annonce.</p><?php else: ?>
    <div class="share-photos">
      <?php foreach ($car['images'] as $i => $im): $dl = '/admin/vehicules/' . $car['id'] . '/photo/' . $im['id'] . '.jpg'; ?>
        <a href="<?= e($dl) ?>" download="<?= e($car['slug'] . '-' . ($i + 1) . '.jpg') ?>" class="share-photo" data-photo>
          <img src="<?= e(media_url($im['id'], 'sm')) ?>" alt="" loading="lazy"><span>Photo <?= $i + 1 ?> ↓</span>
        </a>
      <?php endforeach ?>
    </div>
    <div class="share-actions"><button type="button" class="adm-btn" data-download-all>Télécharger toutes les photos</button></div>
  <?php endif ?>
</section>
