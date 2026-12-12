<?php
/** @var array $car */
$isNew = $car['id'] === '';
$month = preg_match('#^(\d{2})/(\d{4})$#', $car['first_registration'], $m) ? "$m[2]-$m[1]" : '';
$makes = ['Alfa Romeo', 'Audi', 'BMW', 'Citroën', 'Dacia', 'Fiat', 'Ford', 'Honda', 'Hyundai', 'Jaguar', 'Jeep', 'Kia', 'Land Rover', 'Lexus', 'Mazda', 'Mercedes-Benz', 'MG', 'Mini', 'Mitsubishi', 'Nissan', 'Opel', 'Peugeot', 'Porsche', 'Renault', 'Seat', 'Skoda', 'Smart', 'Suzuki', 'Tesla', 'Toyota', 'Volkswagen', 'Volvo'];
$v = fn($k) => e($car[$k] ?? '');
?>
<header class="adm-head">
  <div>
    <a href="/admin/vehicules/" class="adm-back">← Véhicules</a>
    <h1><?= $isNew ? 'Nouveau véhicule' : e(car_full_title($car)) ?></h1>
  </div>
  <?php if (!$isNew && in_array($car['status'], ['published', 'sold'], true)): ?><a href="/occasions/<?= e($car['slug']) ?>/" target="_blank" rel="noopener" class="adm-btn">Voir la fiche ↗</a><?php endif ?>
  <?php if (!$isNew): ?><a href="/admin/vehicules/<?= e($car['id']) ?>/partage/" class="adm-btn">Partager sur Facebook</a><?php endif ?>
</header>

<form method="post" action="/admin/vehicules/enregistrer/" class="adm-form adm-car-form" data-dirty-watch>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= e($car['id']) ?>">

  <fieldset class="adm-group">
    <legend>Publication</legend>
    <div class="adm-row">
      <label class="adm-field"><span>Statut</span>
        <select name="status">
          <option value="published"<?= $car['status'] === 'published' ? ' selected' : '' ?>>En ligne</option>
          <option value="draft"<?= $car['status'] === 'draft' ? ' selected' : '' ?>>Brouillon (non visible)</option>
          <option value="disabled"<?= $car['status'] === 'disabled' ? ' selected' : '' ?>>Désactivée (non visible)</option>
          <option value="sold"<?= $car['status'] === 'sold' ? ' selected' : '' ?>>Vendu (fiche visible, retirée du stock)</option>
        </select>
      </label>
      <label class="adm-check"><input type="checkbox" name="featured" value="1"<?= $car['featured'] ? ' checked' : '' ?>><span>★ À la une (prioritaire sur l'accueil)</span></label>
    </div>
  </fieldset>

  <fieldset class="adm-group">
    <legend>Véhicule</legend>
    <div class="adm-row">
      <label class="adm-field"><span>Marque *</span><input name="make" required value="<?= $v('make') ?>" placeholder="Audi" list="makes"></label>
      <label class="adm-field"><span>Modèle *</span><input name="model" required value="<?= $v('model') ?>" placeholder="A3"></label>
    </div>
    <label class="adm-field"><span>Version / finition</span><input name="version" value="<?= $v('version') ?>" placeholder="Sportback 1.4 TFSI S-Line"></label>
    <div class="adm-row">
      <label class="adm-field"><span>Prix (€)</span><input name="price" inputmode="numeric" value="<?= $v('price') ?>" placeholder="13950"><small>Vide = « Prix sur demande »</small></label>
      <label class="adm-field"><span>Kilométrage (km)</span><input name="mileage" inputmode="numeric" value="<?= $v('mileage') ?>"></label>
      <label class="adm-field"><span>1ère mise en circulation</span><input type="month" name="first_registration" value="<?= e($month) ?>"></label>
    </div>
    <div class="adm-row">
      <label class="adm-field"><span>Carburant</span><select name="fuel"><?= options(['', ...FUELS], $car['fuel']) ?></select></label>
      <label class="adm-field"><span>Transmission</span><select name="transmission"><?= options(['', ...TRANSMISSIONS], $car['transmission']) ?></select></label>
      <label class="adm-field"><span>Type</span><select name="vehicle_type"><?= options(VEHICLE_TYPES, $car['vehicle_type'] ?: 'Occasion') ?></select></label>
    </div>
    <div class="adm-row">
      <label class="adm-field"><span>Puissance (kW)</span><input name="power_kw" inputmode="numeric" value="<?= $v('power_kw') ?>" data-kw><small data-hp>&nbsp;</small></label>
      <label class="adm-field"><span>Consommation mixte (l/100 km)</span><input name="consumption" inputmode="decimal" value="<?= $v('consumption') ?>" placeholder="5,30"></label>
      <label class="adm-field"><span>CO₂ (g/km)</span><input name="co2" inputmode="numeric" value="<?= $v('co2') ?>"></label>
    </div>
    <div class="adm-row">
      <label class="adm-field"><span>Propriétaires précédents</span><input name="previous_owners" inputmode="numeric" value="<?= $v('previous_owners') ?>"></label>
      <label class="adm-field"><span>Carrosserie</span><select name="body_type"><?= options(BODY_TYPES, $car['body_type']) ?></select></label>
      <label class="adm-field"><span>Couleur</span><input name="color" value="<?= $v('color') ?>"></label>
    </div>
    <div class="adm-row">
      <label class="adm-field"><span>Portes</span><input name="doors" inputmode="numeric" value="<?= $v('doors') ?>"></label>
      <label class="adm-field"><span>Places</span><input name="seats" inputmode="numeric" value="<?= $v('seats') ?>"></label>
      <span></span>
    </div>
  </fieldset>

  <fieldset class="adm-group" data-photos>
    <legend>Photos (<span data-photo-count><?= count($car['images']) ?></span>)</legend>
    <p class="adm-muted" style="margin:0">La première photo est la photo principale (liste, accueil, partage). Glissez-déposez pour réordonner.</p>
    <div class="adm-dropzone" data-dropzone>
      <button type="button" class="adm-btn" data-upload-btn>Ajouter des photos</button>
      <span class="adm-muted">ou glissez vos fichiers ici (JPEG, PNG, WebP — 20 Mo max. par photo)</span>
      <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple hidden data-upload-input>
    </div>
    <p class="adm-flash err" data-upload-error hidden style="white-space:pre-line"></p>
    <ol class="adm-photos" data-photo-list>
      <?php foreach ($car['images'] as $i => $im): ?>
        <li draggable="true" data-photo>
          <input type="hidden" name="images[]" value="<?= e($im['id']) ?>">
          <img src="<?= e(media_url($im['id'], 'sm')) ?>" alt="Photo <?= $i + 1 ?>">
          <span class="adm-main-badge">Principale</span>
          <div class="adm-photo-actions">
            <button type="button" data-photo-move="-1" aria-label="Avancer">←</button>
            <button type="button" data-photo-first aria-label="Mettre en premier">★</button>
            <button type="button" data-photo-move="1" aria-label="Reculer">→</button>
            <button type="button" class="danger" data-photo-remove aria-label="Retirer">✕</button>
          </div>
        </li>
      <?php endforeach ?>
    </ol>
  </fieldset>

  <fieldset class="adm-group">
    <legend>Description & équipements</legend>
    <div class="adm-field"><span>Description</span><?= rich_editor('description', $car['description'], 'Description') ?></div>
    <label class="adm-field"><span>Équipements (un par ligne)</span><textarea name="equipment" rows="8" placeholder="GPS&#10;Caméra de recul&#10;Sièges chauffants"><?= $v('equipment') ?></textarea></label>
  </fieldset>

  <fieldset class="adm-group">
    <legend>Adresse de la fiche</legend>
    <label class="adm-field"><span>Adresse (slug)</span>
      <div class="adm-slug"><span>/occasions/</span><input name="slug" value="<?= $v('slug') ?>" placeholder="générée automatiquement"><span>/</span></div>
      <small>Laissez vide pour la générer à partir de la marque, du modèle et de la version.</small>
    </label>
  </fieldset>

  <datalist id="makes"><?php foreach ($makes as $mk): ?><option value="<?= e($mk) ?>"><?php endforeach ?></datalist>

  <div class="adm-savebar">
    <span class="adm-dirty" data-dirty hidden>Modifications non enregistrées</span>
    <button class="adm-btn primary" data-submit><?= $isNew ? 'Créer le véhicule' : 'Enregistrer' ?></button>
  </div>
</form>
