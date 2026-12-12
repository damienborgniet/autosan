<?php
/** @var array $car */
$isNew = $car['id'] === '';
$v = fn($k) => e((string)($car[$k] ?? ''));
[$regMonth, $regYear] = preg_match('#^(\d{2})/(\d{4})$#', $car['first_registration'], $m) ? [$m[1], $m[2]] : ['', ''];
$thisYear = (int)date('Y');
$months = ['01' => 'Janvier', '02' => 'Février', '03' => 'Mars', '04' => 'Avril', '05' => 'Mai', '06' => 'Juin', '07' => 'Juillet', '08' => 'Août', '09' => 'Septembre', '10' => 'Octobre', '11' => 'Novembre', '12' => 'Décembre'];

// Marques : la liste courante + celles déjà présentes dans le stock
$makes = CAR_MAKES_MODELS;
foreach (db_all('SELECT DISTINCT make, model FROM cars') as $r) {
    $makes[$r['make']] ??= [];
    if (!in_array($r['model'], $makes[$r['make']], true)) $makes[$r['make']][] = $r['model'];
}
ksort($makes, SORT_NATURAL | SORT_FLAG_CASE);
$makeKnown = $car['make'] !== '' && isset($makes[$car['make']]);

// Équipements : cases cochées pour les équipements courants, le reste en texte libre
$equipLines = array_values(array_filter(array_map('trim', explode("\n", (string)$car['equipment']))));
$equipLower = array_map('mb_strtolower', $equipLines);
$picked = array_filter(CAR_EQUIPMENT_COMMON, fn($e) => in_array(mb_strtolower($e), $equipLower, true));
$commonLower = array_map('mb_strtolower', CAR_EQUIPMENT_COMMON);
$otherEquip = implode("\n", array_filter($equipLines, fn($e) => !in_array(mb_strtolower($e), $commonLower, true)));

$fuelIcons = ['Essence' => '⛽', 'Diesel' => '🛢️', 'Hybride essence' => '🍃', 'Hybride diesel' => '🍃', 'Plug-in hybride' => '🔌', 'Electrique' => '⚡', 'GPL (LPG)' => '🔥', 'CNG' => '💨', 'Autre' => '•'];
$statusHelp = ['published' => 'Visible dans le stock', 'draft' => 'En préparation, invisible', 'disabled' => 'Désactivée, invisible', 'sold' => 'Fiche visible, retirée du stock'];

/** Groupe de boutons radio « chips » */
$chips = function (string $name, array $values, $current, array $opt = []) {
    $h = '';
    foreach ($values as $val => $label) {
        if (is_int($val)) $val = $label;
        $id = 'cf-' . $name . '-' . substr(md5((string)$val), 0, 6);
        $icon = isset($opt['icons'][$val]) ? '<span class="cf-chip-icon" aria-hidden="true">' . $opt['icons'][$val] . '</span>' : '';
        $h .= '<input type="radio" class="cf-chip-input" name="' . e($name) . '" id="' . $id . '" value="' . e((string)$val) . '"'
            . ((string)$current === (string)$val ? ' checked' : '') . '><label class="cf-chip" for="' . $id . '">' . $icon . e((string)$label) . '</label>';
    }
    return $h;
};
?>
<header class="adm-head">
  <div>
    <a href="/admin/vehicules/" class="adm-back">← Véhicules</a>
    <h1><?= $isNew ? 'Nouveau véhicule' : e(car_full_title($car)) ?></h1>
  </div>
  <?php if (!$isNew && in_array($car['status'], ['published', 'sold'], true)): ?><a href="/occasions/<?= e($car['slug']) ?>/" target="_blank" rel="noopener" class="adm-btn">Voir la fiche ↗</a><?php endif ?>
  <?php if (!$isNew): ?><a href="/admin/vehicules/<?= e($car['id']) ?>/partage/" class="adm-btn">Partager sur Facebook</a><?php endif ?>
</header>

<form method="post" action="/admin/vehicules/enregistrer/" class="adm-form adm-car-form cf" data-dirty-watch data-car-form
      data-recognize="<?= recognize_enabled() ? '1' : '0' ?>" data-models="<?= e(json_encode($makes, JSON_UNESCAPED_UNICODE)) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= e($car['id']) ?>">

  <!-- 1. Photos -->
  <fieldset class="cf-step" data-photos>
    <legend><span class="cf-step-n" aria-hidden="true">1</span>Photos <span class="cf-count">(<span data-photo-count><?= count($car['images']) ?></span>)</span></legend>
    <div class="adm-dropzone cf-dropzone" data-dropzone>
      <span class="cf-drop-icon" aria-hidden="true">📸</span>
      <strong>Glissez vos photos ici</strong>
      <span class="adm-muted">ou</span>
      <button type="button" class="adm-btn primary" data-upload-btn>Choisir des photos</button>
      <span class="adm-muted cf-small">JPEG, PNG, WebP · 20 Mo max. par photo<?= recognize_enabled() ? ' · la marque et le modèle sont devinés depuis la 1re photo' : '' ?></span>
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
    <p class="adm-muted cf-small" style="margin:0">La première photo est la photo principale (liste, accueil, partage). Glissez-déposez ou utilisez les flèches pour réordonner.</p>
  </fieldset>

  <!-- 2. Marque & modèle -->
  <fieldset class="cf-step">
    <legend><span class="cf-step-n" aria-hidden="true">2</span>Marque &amp; modèle</legend>
    <p class="cf-recognized" data-recognized role="status" hidden></p>

    <fieldset class="cf-sub">
      <legend>Marque *</legend>
      <div class="cf-chips cf-chips-makes" data-make-chips>
        <?= $chips('make_pick', array_keys($makes), $makeKnown ? $car['make'] : ($car['make'] !== '' ? '__other' : '')) ?>
        <input type="radio" class="cf-chip-input" name="make_pick" id="cf-make-other" value="__other"<?= !$makeKnown && $car['make'] !== '' ? ' checked' : '' ?>><label class="cf-chip cf-chip-other" for="cf-make-other">Autre…</label>
      </div>
      <label class="cf-free" data-make-free<?= $makeKnown || $car['make'] === '' ? ' hidden' : '' ?>><span>Marque (saisie libre)</span>
        <input name="make" value="<?= $v('make') ?>" placeholder="ex. Alfa Romeo" autocomplete="off" data-make-input></label>
    </fieldset>

    <fieldset class="cf-sub" data-model-wrap<?= $car['make'] === '' ? ' hidden' : '' ?>>
      <legend>Modèle *</legend>
      <div class="cf-chips" data-model-chips></div>
      <label class="cf-free" data-model-free><span>Modèle (saisie libre)</span>
        <input name="model" value="<?= $v('model') ?>" placeholder="ex. Giulia" autocomplete="off" data-model-input></label>
    </fieldset>

    <label class="adm-field"><span>Version / finition</span><input name="version" value="<?= $v('version') ?>" placeholder="ex. Sportback 1.4 TFSI S-Line"></label>
  </fieldset>

  <!-- 3. Prix & compteur -->
  <fieldset class="cf-step">
    <legend><span class="cf-step-n" aria-hidden="true">3</span>Prix, kilométrage &amp; année</legend>
    <div class="cf-range" data-range data-format="thousands">
      <label for="cf-price">Prix</label>
      <div class="cf-range-row">
        <input type="range" min="0" max="100000" step="250" aria-label="Prix (curseur)" data-range-slider>
        <span class="cf-num"><input id="cf-price" name="price" inputmode="numeric" value="<?= $car['price'] !== null ? e(nf((int)$car['price'])) : '' ?>" placeholder="Sur demande" data-range-input><span>€</span></span>
      </div>
      <small class="adm-muted">Vide = « Prix sur demande ». Au-delà de 100 000 €, tapez le montant.</small>
    </div>
    <div class="cf-range" data-range data-format="thousands">
      <label for="cf-mileage">Kilométrage</label>
      <div class="cf-range-row">
        <input type="range" min="0" max="300000" step="500" aria-label="Kilométrage (curseur)" data-range-slider>
        <span class="cf-num"><input id="cf-mileage" name="mileage" inputmode="numeric" value="<?= $car['mileage'] !== null ? e(nf((int)$car['mileage'])) : '' ?>" data-range-input><span>km</span></span>
      </div>
    </div>
    <div class="cf-range" data-range data-first-reg>
      <label for="cf-year">1<sup>re</sup> mise en circulation</label>
      <div class="cf-range-row">
        <input type="range" min="1950" max="<?= $thisYear ?>" step="1" aria-label="Année (curseur)" data-range-slider>
        <span class="cf-num cf-reg">
          <select aria-label="Mois" data-reg-month><option value="">Mois</option><?php foreach ($months as $k => $l): ?><option value="<?= $k ?>"<?= $k === $regMonth ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select>
          <input id="cf-year" inputmode="numeric" maxlength="4" value="<?= e($regYear) ?>" placeholder="Année" data-range-input data-reg-year>
        </span>
      </div>
      <input type="hidden" name="first_registration" value="<?= $regYear && $regMonth ? e("$regYear-$regMonth") : '' ?>" data-reg-value>
      <small class="adm-muted" data-reg-age>&nbsp;</small>
    </div>
  </fieldset>

  <!-- 4. Caractéristiques -->
  <fieldset class="cf-step">
    <legend><span class="cf-step-n" aria-hidden="true">4</span>Caractéristiques</legend>
    <fieldset class="cf-sub"><legend>Carburant</legend>
      <div class="cf-chips cf-chips-big"><?= $chips('fuel', FUELS, $car['fuel'], ['icons' => $fuelIcons]) ?></div></fieldset>
    <fieldset class="cf-sub"><legend>Boîte de vitesses</legend>
      <div class="cf-chips cf-chips-big"><?= $chips('transmission', TRANSMISSIONS, $car['transmission'], ['icons' => ['Boîte manuelle' => '🕹️', 'Boîte automatique' => '🅰️', 'Semi-automatique' => '⚙️']]) ?></div></fieldset>
    <fieldset class="cf-sub"><legend>Carrosserie</legend>
      <div class="cf-chips"><?= $chips('body_type', array_values(array_filter(BODY_TYPES)), $car['body_type']) ?></div></fieldset>
    <fieldset class="cf-sub"><legend>Type</legend>
      <div class="cf-chips"><?= $chips('vehicle_type', VEHICLE_TYPES, $car['vehicle_type'] ?: 'Occasion') ?></div></fieldset>

    <div class="cf-range" data-range data-power>
      <label for="cf-kw">Puissance</label>
      <div class="cf-range-row">
        <input type="range" min="30" max="450" step="1" aria-label="Puissance en kW (curseur)" data-range-slider>
        <span class="cf-num"><input id="cf-kw" name="power_kw" inputmode="numeric" value="<?= $v('power_kw') ?>" data-range-input data-kw><span>kW</span></span>
      </div>
      <small class="adm-muted" data-hp>&nbsp;</small>
    </div>
    <div class="cf-grid-2">
      <div class="cf-range" data-range data-format="decimal">
        <label for="cf-cons">Consommation mixte</label>
        <div class="cf-range-row">
          <input type="range" min="2" max="15" step="0.1" aria-label="Consommation (curseur)" data-range-slider>
          <span class="cf-num"><input id="cf-cons" name="consumption" inputmode="decimal" value="<?= $v('consumption') ?>" placeholder="5,3" data-range-input><span>l/100</span></span>
        </div>
      </div>
      <div class="cf-range" data-range>
        <label for="cf-co2">CO₂</label>
        <div class="cf-range-row">
          <input type="range" min="0" max="350" step="1" aria-label="CO2 (curseur)" data-range-slider>
          <span class="cf-num"><input id="cf-co2" name="co2" inputmode="numeric" value="<?= $v('co2') ?>" data-range-input><span>g/km</span></span>
        </div>
      </div>
    </div>

    <div class="cf-grid-3">
      <fieldset class="cf-sub"><legend>Portes</legend>
        <div class="cf-chips"><?= $chips('doors', ['' => '—', '2' => '2', '3' => '3', '4' => '4', '5' => '5'], (string)($car['doors'] ?? '')) ?></div></fieldset>
      <fieldset class="cf-sub"><legend>Places</legend>
        <div class="cf-chips"><?= $chips('seats', ['' => '—', '2' => '2', '4' => '4', '5' => '5', '7' => '7', '9' => '9'], (string)($car['seats'] ?? '')) ?></div></fieldset>
      <div class="cf-sub">
        <label for="cf-owners" class="cf-label">Propriétaires précédents</label>
        <div class="cf-stepper" data-stepper>
          <button type="button" data-step="-1" aria-label="Un propriétaire de moins">−</button>
          <input id="cf-owners" name="previous_owners" inputmode="numeric" value="<?= $v('previous_owners') ?>" placeholder="—">
          <button type="button" data-step="1" aria-label="Un propriétaire de plus">+</button>
        </div>
      </div>
    </div>

    <fieldset class="cf-sub"><legend>Couleur</legend>
      <div class="cf-swatches" data-swatches>
        <?php foreach (CAR_COLORS as $name => $hex): $id = 'cf-col-' . md5($name); ?>
          <input type="radio" class="cf-chip-input" name="color_pick" id="<?= $id ?>" value="<?= e($name) ?>"<?= mb_strtolower($car['color']) === mb_strtolower($name) ? ' checked' : '' ?>>
          <label for="<?= $id ?>" class="cf-swatch"><span style="background:<?= $hex ?>" aria-hidden="true"></span><?= e($name) ?></label>
        <?php endforeach ?>
      </div>
      <label class="cf-free"><span>Couleur exacte (modifiable)</span><input name="color" value="<?= $v('color') ?>" placeholder="ex. Gris Daytona métallisé" data-color-input></label>
    </fieldset>
  </fieldset>

  <!-- 5. Équipements & description -->
  <fieldset class="cf-step">
    <legend><span class="cf-step-n" aria-hidden="true">5</span>Équipements &amp; description</legend>
    <div class="cf-checks">
      <?php foreach (CAR_EQUIPMENT_COMMON as $i => $eq): ?>
        <label class="cf-check"><input type="checkbox" name="equipment_pick[]" value="<?= e($eq) ?>"<?= in_array($eq, $picked, true) ? ' checked' : '' ?>><span><?= e($eq) ?></span></label>
      <?php endforeach ?>
    </div>
    <label class="adm-field"><span>Autres équipements (un par ligne)</span><textarea name="equipment" rows="5" placeholder="Pack sport&#10;Volant chauffant"><?= e($otherEquip) ?></textarea></label>
    <div class="adm-field"><span>Description</span><?= rich_editor('description', $car['description'], 'Description') ?></div>
  </fieldset>

  <!-- 6. Publication -->
  <fieldset class="cf-step">
    <legend><span class="cf-step-n" aria-hidden="true">6</span>Publication</legend>
    <div class="cf-status">
      <?php foreach (CAR_STATUSES as $k => $l): ?>
        <input type="radio" class="cf-chip-input" name="status" id="cf-st-<?= $k ?>" value="<?= $k ?>"<?= $car['status'] === $k ? ' checked' : '' ?>>
        <label for="cf-st-<?= $k ?>" class="cf-status-card st-<?= $k ?>"><strong><?= e($l) ?></strong><small><?= e($statusHelp[$k] ?? '') ?></small></label>
      <?php endforeach ?>
    </div>
    <label class="cf-switch"><input type="checkbox" name="featured" value="1"<?= $car['featured'] ? ' checked' : '' ?>><span class="cf-switch-ui" aria-hidden="true"></span><span>★ À la une (prioritaire sur l'accueil)</span></label>
    <details class="adm-details">
      <summary>Adresse de la fiche</summary>
      <label class="adm-field"><span>Adresse (slug)</span>
        <div class="adm-slug"><span>/occasions/</span><input name="slug" value="<?= $v('slug') ?>" placeholder="générée automatiquement"><span>/</span></div>
        <small>Laissez vide pour la générer à partir de la marque, du modèle et de la version.</small>
      </label>
    </details>
  </fieldset>

  <div class="adm-savebar">
    <span class="adm-dirty" data-dirty hidden>Modifications non enregistrées</span>
    <button class="adm-btn primary" data-submit><?= $isNew ? 'Créer le véhicule' : 'Enregistrer' ?></button>
  </div>
</form>
