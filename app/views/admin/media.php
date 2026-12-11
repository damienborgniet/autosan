<?php /** @var array $items */ ?>
<header class="adm-head">
  <div>
    <h1>Images</h1>
    <p class="adm-muted">Images utilisables dans les pages (les photos des véhicules se gèrent depuis chaque fiche). Les images sont automatiquement optimisées (WebP) et débarrassées de leurs métadonnées.</p>
  </div>
</header>
<div class="adm-dropzone" data-media-dropzone>
  <button type="button" class="adm-btn primary" data-upload-btn>Envoyer des images</button>
  <span class="adm-muted">ou glissez vos fichiers ici</span>
  <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple hidden data-upload-input>
</div>
<p class="adm-flash" data-media-msg hidden style="white-space:pre-line"></p>
<div class="adm-media-list" data-media-list>
  <?php foreach ($items as $m): ?>
    <figure class="adm-media-card" data-id="<?= e($m['id']) ?>">
      <a href="<?= e(media_url($m['id'])) ?>" target="_blank" rel="noopener"><img src="<?= e(media_url($m['id'], 'sm')) ?>" alt="<?= e($m['alt']) ?>" loading="lazy"></a>
      <figcaption>
        <small class="adm-muted" title="<?= e($m['original_name']) ?>"><?= e($m['original_name']) ?> · <?= (int)$m['width'] ?>×<?= (int)$m['height'] ?></small>
        <label class="adm-field compact"><span>Texte alternatif (SEO / accessibilité)</span><input value="<?= e($m['alt']) ?>" data-alt data-initial="<?= e($m['alt']) ?>"></label>
        <button type="button" class="adm-link danger" data-media-delete>Supprimer</button>
      </figcaption>
    </figure>
  <?php endforeach ?>
</div>
