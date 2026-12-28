<?php
/** @var array $c @var array $state @var bool $sent @var array $logos */
$v = $state['values'] ?? [];
$err = $state['errors'] ?? [];
$val = fn($k, $d = '') => e($v[$k] ?? $d);
$field = function (string $name, string $label, string $input, string $extra = '') use ($err) {
    $has = isset($err[$name]);
    return '<div class="field' . ($has ? ' has-error' : '') . '"' . $extra . '><label for="f-' . $name . '">' . e($label) . '</label>' . $input
        . ($has ? '<span class="field-error" id="e-' . $name . '">' . e($err[$name]) . '</span>' : '') . '</div>';
};
$a = fn($name) => 'id="f-' . $name . '" name="' . $name . '"' . (isset($err[$name]) ? ' aria-invalid="true" aria-describedby="e-' . $name . '"' : '');

/** Groupe de choix (boutons radio présentés en pastilles). $icons : valeur => SVG interne (facultatif). */
$choice = function (string $name, string $legend, array $options, string $current, array $icons = [], bool $required = false) use ($err) {
    $has = isset($err[$name]);
    $h = '<fieldset class="choice' . ($has ? ' has-error' : '') . '"' . ($has ? ' aria-describedby="e-' . $name . '"' : '') . '><legend>' . e($legend) . '</legend><div class="choice-list">';
    foreach ($options as $i => $o) {
        $icon = isset($icons[$o]) ? '<svg class="ico" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false">' . $icons[$o] . '</svg>' : '';
        $h .= '<label class="chip"><input type="radio" name="' . $name . '" value="' . e($o) . '"' . ($o === $current ? ' checked' : '') . ($required && $i === 0 ? ' required' : '') . '>'
            . '<span>' . $icon . '<b>' . e($o) . '</b></span></label>';
    }
    return $h . '</div>' . ($has ? '<span class="field-error" id="e-' . $name . '">' . e($err[$name]) . '</span>' : '') . '</fieldset>';
};

// Icônes des carburants (tracés simples, couleur héritée du texte)
$fuelIcons = [
    'Diesel' => '<path d="M5 20V5a1 1 0 0 1 1-1h7a1 1 0 0 1 1 1v15M4 20h11M7 8h5M14 9h2.5a1.5 1.5 0 0 1 1.5 1.5V16a1.5 1.5 0 0 0 3 0V8l-3-3"/>',
    'Essence' => '<path d="M12 3s6 6.2 6 10.5a6 6 0 0 1-12 0C6 9.2 12 3 12 3z"/>',
    'GPL (LPG)' => '<path d="M12 3c1 3.5 5 5.5 5 10a5 5 0 0 1-10 0c0-2 1-3.4 2-4.5.3 1.2 1 2 2 2.2-.6-2.6-.5-5.2 1-7.7z"/>',
    'CNG' => '<rect x="7.5" y="6" width="9" height="15" rx="4.5"/><path d="M10 6V3.5h4V6M7.5 12h9"/>',
    'Electrique' => '<path d="M13 2 5 13.5h6L10 22l8-11.5h-6z"/>',
    'Hybride essence' => '<path d="M5 19C5 10 10 5 19 5c0 9-5 14-13 14M5 19c3-5 6-8 9-10"/>',
    'Plug-in hybride' => '<path d="M9 3v5M15 3v5M7 8h10v3a5 5 0 0 1-10 0zM12 16v5"/>',
];
$curFuel = $v['carburant'] ?? 'Diesel';
$curYear = (int)date('Y');
?>
<div class="page container">
  <h1 class="page-title"><?= e($c['title'] ?: 'Reprise de voitures') ?></h1>
  <div class="rich page-body"><?= $c['intro'] ?></div>

  <div id="formulaire">
  <?php if ($sent): ?>
    <div class="form-success" role="status"><?= e($c['successMessage'] ?: 'Merci, votre demande a bien été envoyée. Nous prendrons contact avec vous le plus rapidement possible.') ?></div>
  <?php else: ?>
    <form method="post" action="/reprise-de-voitures/#formulaire" class="reprise-form" novalidate data-logos="<?= e(json_encode((object)$logos)) ?>" data-year="<?= $curYear ?>" data-month="<?= (int)date('n') ?>">
      <?php if ($state['message']): ?><div class="form-error" role="alert"><?= e($state['message']) ?></div><?php endif ?>
      <input type="hidden" name="_t" value="<?= time() ?>">
      <div class="hp" aria-hidden="true"><label for="f-website">Ne pas remplir</label><input id="f-website" name="website" tabindex="-1" autocomplete="off"></div>

      <section class="form-section">
        <h2><span>1</span> Vos coordonnées</h2>
        <?= $choice('vousEtes', 'Vous êtes', REPRISE_CHOICES['vousEtes'], $v['vousEtes'] ?? 'Un particulier') ?>
        <div class="row-2">
          <?= $field('nom', 'Nom', '<input type="text" required autocomplete="family-name" ' . $a('nom') . ' value="' . $val('nom') . '">') ?>
          <?= $field('prenom', 'Prénom', '<input type="text" required autocomplete="given-name" ' . $a('prenom') . ' value="' . $val('prenom') . '">') ?>
        </div>
        <div class="row-2">
          <?php
          $selPrefix = $v['telPrefix'] ?? '+32';
          $prefixSel = '<select id="f-telPrefix" name="telPrefix" aria-label="Indicatif">';
          foreach (REPRISE_COUNTRIES as $n => $d) $prefixSel .= '<option value="' . e($d) . '"' . ($d === $selPrefix ? ' selected' : '') . '>' . e($n . ' ' . $d) . '</option>';
          $prefixSel .= '</select>';
          echo $field('telephone', 'Téléphone', '<div class="phone-row">' . $prefixSel . '<input type="tel" required inputmode="tel" autocomplete="tel-national" placeholder="470 12 34 56" ' . $a('telephone') . ' value="' . $val('telephone') . '"></div>');
          echo $field('email', 'Email', '<input type="email" required autocomplete="email" inputmode="email" ' . $a('email') . ' value="' . $val('email') . '">');
          ?>
        </div>
        <div class="row-2">
          <?php
          $selCountry = $v['pays'] ?? 'Belgique';
          $countrySel = '<select ' . $a('pays') . ' autocomplete="country-name">';
          foreach (array_keys(REPRISE_COUNTRIES) as $n) $countrySel .= '<option' . ($n === $selCountry ? ' selected' : '') . '>' . e($n) . '</option>';
          echo $field('pays', 'Pays', $countrySel . '</select>');
          $momentSel = '<select ' . $a('contactMoment') . '>';
          foreach (REPRISE_CHOICES['contactMoment'] as $o) $momentSel .= '<option' . ($o === ($v['contactMoment'] ?? 'Peu importe') ? ' selected' : '') . '>' . e($o) . '</option>';
          echo $field('contactMoment', 'Meilleur moment pour vous joindre', $momentSel . '</select>');
          ?>
        </div>
      </section>

      <section class="form-section">
        <h2><span>2</span> Votre véhicule</h2>
        <div class="row-2">
          <?= $field('marque', 'Marque de la voiture', '<input type="text" required data-picker="brand" autocomplete="off" ' . $a('marque') . ' value="' . $val('marque') . '">') ?>
          <?= $field('modele', 'Modèle de la voiture', '<input type="text" required data-picker="model" autocomplete="off" ' . $a('modele') . ' value="' . $val('modele') . '">') ?>
        </div>
        <?= $choice('carburant', 'Type de carburant', REPRISE_FUELS, $curFuel, $fuelIcons, true) ?>
        <div class="row-2">
          <?= $choice('boite', 'Boîte de vitesses', REPRISE_CHOICES['boite'], $v['boite'] ?? '') ?>
          <?= $field('annee', '1ère immatriculation', '<input type="month" min="1950-01" max="' . date('Y-m') . '" data-picker="month" ' . $a('annee') . ' value="' . $val('annee') . '">') ?>
        </div>
        <div class="row-2">
          <?= $field('km', 'Kilométrage', '<div class="input-suffix"><input type="number" min="0" max="2000000" step="1000" inputmode="numeric" data-slider="km" ' . $a('km') . ' value="' . $val('km') . '"><span>km</span></div>') ?>
          <?= $field('prix', 'Prix souhaité', '<div class="input-suffix"><input type="number" min="0" max="10000000" step="500" inputmode="numeric" data-slider="prix" ' . $a('prix') . ' value="' . $val('prix') . '"><span>EUR</span></div><small class="hint">Laissez vide si vous souhaitez une estimation de notre part.</small>') ?>
        </div>
      </section>

      <section class="form-section">
        <h2><span>3</span> État et projet</h2>
        <div class="row-2">
          <?= $choice('etat', 'État général', REPRISE_CHOICES['etat'], $v['etat'] ?? '') ?>
          <?= $choice('entretien', "Carnet d'entretien", REPRISE_CHOICES['entretien'], $v['entretien'] ?? '') ?>
        </div>
        <div class="row-2">
          <?= $choice('ct', 'Contrôle technique valide', REPRISE_CHOICES['ct'], $v['ct'] ?? '') ?>
          <?= $choice('intention', 'Votre projet', REPRISE_CHOICES['intention'], $v['intention'] ?? '') ?>
        </div>
        <?= $field('remarques', 'Remarques (options, défauts, historique…)', '<textarea rows="5" ' . $a('remarques') . '>' . $val('remarques') . '</textarea>') ?>
      </section>

      <div class="field consent<?= isset($err['consent']) ? ' has-error' : '' ?>">
        <label class="check"><input type="checkbox" name="consent" value="1" required<?= ($v['consent'] ?? '') === '1' ? ' checked' : '' ?>>
          <span>J'accepte que mes données soient utilisées pour traiter ma demande (voir <a href="/mes-droits-rgpd/" target="_blank" rel="noopener">mes droits RGPD</a>).</span></label>
        <?php if (isset($err['consent'])): ?><span class="field-error"><?= e($err['consent']) ?></span><?php endif ?>
      </div>
      <button type="submit" class="btn btn-submit">Envoyer le formulaire</button>
    </form>
    <script src="/assets/reprise-data.js?v=<?= (int)@filemtime(PUBLIC_DIR . '/assets/reprise-data.js') ?>" defer></script>
    <script src="/assets/reprise.js?v=<?= (int)@filemtime(PUBLIC_DIR . '/assets/reprise.js') ?>" defer></script>
  <?php endif ?>
  </div>
</div>
