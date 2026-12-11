<?php
/** @var string $key @var array $def @var array $page @var array $media */
$s = get_settings();
$siteName = $s['identity']['siteName'] ?: 'Autosan';
?>
<header class="adm-head">
  <div>
    <a href="/admin/pages/" class="adm-back">← Pages</a>
    <h1><?= e($def['label']) ?></h1>
  </div>
  <a href="<?= e($def['path']) ?>" target="_blank" rel="noopener" class="adm-btn">Voir la page ↗</a>
</header>
<form method="post" class="adm-form" data-dirty-watch>
  <?= csrf_field() ?>
  <fieldset class="adm-group adm-seo" data-seo data-sitename="<?= e($siteName) ?>" data-default-title="<?= e($def['label']) ?>">
    <legend>Référencement (SEO)</legend>
    <label class="adm-field"><span>Titre de la page <em data-title-count></em></span>
      <input name="seoTitle" value="<?= e($page['seoTitle']) ?>" placeholder="<?= e($def['label']) ?>" maxlength="120" data-seo-title>
      <small>Le suffixe « - <?= e($siteName) ?> » est ajouté automatiquement.</small>
    </label>
    <label class="adm-field"><span>Meta description <em data-desc-count></em></span>
      <textarea name="seoDescription" rows="3" maxlength="320" data-seo-desc><?= e($page['seoDescription']) ?></textarea>
      <small>Idéalement entre 70 et 160 caractères : c'est le texte affiché sous le titre dans Google.</small>
    </label>
    <div class="adm-serp" aria-label="Aperçu Google">
      <div class="adm-serp-url"><?= e(abs_url($def['path'])) ?></div>
      <div class="adm-serp-title" data-serp-title></div>
      <div class="adm-serp-desc" data-serp-desc></div>
    </div>
    <div class="adm-field"><span>Image de partage (Facebook, WhatsApp…)</span>
      <?= image_field('ogImage', $page['ogImage']) ?>
      <small>Facultatif : à défaut, l'image principale de la page ou l'image par défaut des réglages est utilisée.</small>
    </div>
  </fieldset>
  <?= render_fields($def['fields'], $page['content'], 'content', $media) ?>
  <div class="adm-savebar">
    <span class="adm-dirty" data-dirty hidden>Modifications non enregistrées</span>
    <button class="adm-btn primary">Enregistrer</button>
  </div>
</form>
