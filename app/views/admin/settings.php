<?php /** @var array $s @var array $media */ ?>
<header class="adm-head">
  <div>
    <h1>Coordonnées & réglages</h1>
    <p class="adm-muted">Ces informations sont utilisées sur tout le site (contact, fiches véhicules, pied de page) et pour le référencement local Google.</p>
  </div>
</header>
<form method="post" class="adm-form" data-dirty-watch>
  <?= csrf_field() ?>
  <?= render_fields(settings_fields(), $s, 'content', $media) ?>
  <div class="adm-savebar">
    <span class="adm-dirty" data-dirty hidden>Modifications non enregistrées</span>
    <button class="adm-btn primary">Enregistrer</button>
  </div>
</form>
