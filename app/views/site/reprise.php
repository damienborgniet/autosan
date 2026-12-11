<?php
/** @var array $c @var array $state @var bool $sent */
$v = $state['values'] ?? [];
$err = $state['errors'] ?? [];
$val = fn($k, $d = '') => e($v[$k] ?? $d);
$field = function (string $name, string $label, string $input) use ($err) {
    $has = isset($err[$name]);
    return '<div class="field' . ($has ? ' has-error' : '') . '"><label for="f-' . $name . '">' . e($label) . '</label>' . $input
        . ($has ? '<span class="field-error" id="e-' . $name . '">' . e($err[$name]) . '</span>' : '') . '</div>';
};
$a = fn($name) => 'id="f-' . $name . '" name="' . $name . '"' . (isset($err[$name]) ? ' aria-invalid="true" aria-describedby="e-' . $name . '"' : '');
$opts = fn(array $list, string $cur) => implode('', array_map(fn($o) => '<option' . ($o === $cur ? ' selected' : '') . '>' . e($o) . '</option>', $list));
?>
<div class="page container">
  <h1 class="page-title"><?= e($c['title'] ?: 'Reprise de voitures') ?></h1>
  <div class="rich page-body"><?= $c['intro'] ?></div>

  <div id="formulaire">
  <?php if ($sent): ?>
    <div class="form-success" role="status"><?= e($c['successMessage'] ?: 'Merci, votre demande a bien été envoyée. Nous prendrons contact avec vous le plus rapidement possible.') ?></div>
  <?php else: ?>
    <form method="post" action="/reprise-de-voitures/#formulaire" class="reprise-form" novalidate>
      <?php if ($state['message']): ?><div class="form-error" role="alert"><?= e($state['message']) ?></div><?php endif ?>
      <input type="hidden" name="_t" value="<?= time() ?>">
      <div class="hp" aria-hidden="true"><label for="f-website">Ne pas remplir</label><input id="f-website" name="website" tabindex="-1" autocomplete="off"></div>
      <div class="row-2">
        <?= $field('nom', 'Nom', '<input type="text" required autocomplete="family-name" ' . $a('nom') . ' value="' . $val('nom') . '">') ?>
        <?= $field('prenom', 'Prénom', '<input type="text" required autocomplete="given-name" ' . $a('prenom') . ' value="' . $val('prenom') . '">') ?>
      </div>
      <div class="row-2">
        <?= $field('telephone', 'Téléphone', '<input type="tel" required autocomplete="tel" ' . $a('telephone') . ' value="' . $val('telephone') . '">') ?>
        <?= $field('email', 'Email', '<input type="email" required autocomplete="email" ' . $a('email') . ' value="' . $val('email') . '">') ?>
      </div>
      <div class="row-2">
        <?= $field('pays', 'Pays', '<input type="text" autocomplete="country-name" ' . $a('pays') . ' value="' . $val('pays') . '">') ?>
        <?= $field('vousEtes', 'Vous êtes', '<select ' . $a('vousEtes') . '>' . $opts(['Un particulier', 'Un professionnel'], $v['vousEtes'] ?? 'Un particulier') . '</select>') ?>
      </div>
      <div class="row-2">
        <?= $field('marque', 'Marque de la voiture', '<input type="text" required ' . $a('marque') . ' value="' . $val('marque') . '">') ?>
        <?= $field('modele', 'Modèle de la voiture', '<input type="text" required ' . $a('modele') . ' value="' . $val('modele') . '">') ?>
      </div>
      <div class="row-3">
        <?= $field('carburant', 'Type de carburant', '<select ' . $a('carburant') . '>' . $opts(REPRISE_FUELS, $v['carburant'] ?? 'Diesel') . '</select>') ?>
        <?= $field('annee', 'Année de 1ère immatriculation', '<input type="date" ' . $a('annee') . ' value="' . $val('annee') . '">') ?>
        <?= $field('prix', 'Prix souhaité', '<div class="input-suffix"><input type="number" min="0" step="1" inputmode="numeric" ' . $a('prix') . ' value="' . $val('prix') . '"><span>EUR</span></div>') ?>
      </div>
      <?= $field('remarques', 'Remarques', '<textarea rows="6" ' . $a('remarques') . '>' . $val('remarques') . '</textarea>') ?>
      <button type="submit" class="btn btn-submit">Envoyer le formulaire</button>
    </form>
  <?php endif ?>
  </div>
</div>
