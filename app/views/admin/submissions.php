<?php
/** @var array $rows */
$labels = ['telephone' => 'Téléphone', 'email' => 'Email', 'pays' => 'Pays', 'vousEtes' => 'Vous êtes', 'marque' => 'Marque', 'modele' => 'Modèle',
    'carburant' => 'Carburant', 'annee' => '1ère immatriculation', 'prix' => 'Prix souhaité', 'remarques' => 'Remarques'];
?>
<header class="adm-head"><h1>Demandes de reprise</h1></header>
<?php if (!$rows): ?><p class="adm-panel">Aucune demande reçue pour l'instant.</p><?php endif ?>
<?php foreach ($rows as $r): $d = json_decode($r['data'], true) ?: []; $id = (int)$r['id']; ?>
  <article id="d<?= $id ?>" class="adm-panel adm-sub<?= $r['is_read'] ? '' : ' unread' ?>">
    <header>
      <h2><?= e(($d['prenom'] ?? '') . ' ' . ($d['nom'] ?? '')) ?> <span class="adm-muted">— <?= e(($d['marque'] ?? '') . ' ' . ($d['modele'] ?? '')) ?></span></h2>
      <time class="adm-muted"><?= e(fr_date($r['created_at'])) ?></time>
    </header>
    <dl>
      <?php foreach ($labels as $k => $l): if (empty($d[$k])) continue; $val = (string)$d[$k]; ?>
        <div><dt><?= e($l) ?></dt><dd><?php
          if ($k === 'email') echo '<a href="mailto:' . e($val) . '">' . e($val) . '</a>';
          elseif ($k === 'telephone') echo '<a href="' . e(tel_href($val)) . '">' . e($val) . '</a>';
          elseif ($k === 'prix') echo e(nf((int)$val) . ' €');
          else echo e($val);
        ?></dd></div>
      <?php endforeach ?>
    </dl>
    <div class="adm-sub-actions">
      <form method="post" action="/admin/demandes/<?= $id ?>/<?= $r['is_read'] ? 'nonlu' : 'lu' ?>/"><?= csrf_field() ?><button class="adm-btn small"><?= $r['is_read'] ? 'Marquer non lue' : 'Marquer comme lue' ?></button></form>
      <form method="post" action="/admin/demandes/<?= $id ?>/supprimer/" data-confirm-submit="Supprimer cette demande ?"><?= csrf_field() ?><button class="adm-link danger">Supprimer</button></form>
    </div>
  </article>
<?php endforeach ?>
