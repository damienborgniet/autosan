<?php
/** @var array $rows @var string $filter @var string $q @var int $total @var int $unread @var string $driver */
$fmt = function (string $k, string $val): string {
    return match ($k) {
        'email' => '<a href="mailto:' . e($val) . '">' . e($val) . '</a>',
        'telephone' => '<a href="' . e(tel_href($val)) . '">' . e($val) . '</a>',
        'prix' => e(nf((int)$val) . ' €'),
        'km' => e(nf((int)$val) . ' km'),
        'annee' => e(preg_match('/^(\d{4})-(\d{2})/', $val, $m) ? $m[2] . '/' . $m[1] : $val),
        default => e($val),
    };
};
?>
<header class="adm-head">
  <h1>Demandes de reprise</h1>
  <a class="adm-btn" href="/admin/demandes/export/">Exporter en CSV</a>
</header>
<p class="adm-muted adm-sub-meta"><?= (int)$total ?> demande<?= $total > 1 ? 's' : '' ?> enregistrée<?= $total > 1 ? 's' : '' ?> (dont <?= (int)$unread ?> non lue<?= $unread > 1 ? 's' : '' ?>), conservée<?= $total > 1 ? 's' : '' ?> dans la base <?= $driver === 'mysql' ? 'MySQL' : 'SQLite' ?>.</p>
<form method="get" class="adm-panel adm-filters">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher (nom, marque, e-mail, téléphone…)" aria-label="Rechercher">
  <select name="filtre" aria-label="Filtre">
    <option value="toutes"<?= $filter === 'toutes' ? ' selected' : '' ?>>Toutes</option>
    <option value="nonlues"<?= $filter === 'nonlues' ? ' selected' : '' ?>>Non lues</option>
  </select>
  <button class="adm-btn primary">Filtrer</button>
  <?php if ($q !== '' || $filter !== 'toutes'): ?><a class="adm-link" href="/admin/demandes/">Réinitialiser</a><?php endif ?>
</form>
<?php if (!$rows): ?><p class="adm-panel"><?= $total ? 'Aucune demande ne correspond à ce filtre.' : "Aucune demande reçue pour l'instant." ?></p><?php endif ?>
<?php foreach ($rows as $r): $d = json_decode($r['data'], true) ?: []; $id = (int)$r['id']; $mail = $d['mail'] ?? ''; ?>
  <article id="d<?= $id ?>" class="adm-panel adm-sub<?= $r['is_read'] ? '' : ' unread' ?>">
    <header>
      <h2><?= e(($d['prenom'] ?? '') . ' ' . ($d['nom'] ?? '')) ?> <span class="adm-muted">— <?= e(($d['marque'] ?? '') . ' ' . ($d['modele'] ?? '')) ?></span></h2>
      <span>
        <?php if ($mail === 'échec'): ?><span class="adm-tag warn" title="L'e-mail de notification n'a pas pu être envoyé : la demande est conservée ici.">E-mail non envoyé</span>
        <?php elseif ($mail === 'envoyé'): ?><span class="adm-tag ok" title="E-mail de notification envoyé">E-mail envoyé</span><?php endif ?>
        <time class="adm-muted"><?= e(fr_date($r['created_at'])) ?></time>
      </span>
    </header>
    <dl>
      <?php foreach (REPRISE_LABELS as $k => $l): if ($k === 'nom' || $k === 'prenom' || !isset($d[$k]) || (string)$d[$k] === '') continue; ?>
        <div><dt><?= e($l) ?></dt><dd><?= $fmt($k, (string)$d[$k]) ?></dd></div>
      <?php endforeach ?>
      <?php if (!isset($d['prix']) || (string)$d['prix'] === ''): ?><div><dt>Prix souhaité</dt><dd>À estimer par Autosan</dd></div><?php endif ?>
    </dl>
    <div class="adm-sub-actions">
      <form method="post" action="/admin/demandes/<?= $id ?>/<?= $r['is_read'] ? 'nonlu' : 'lu' ?>/"><?= csrf_field() ?><button class="adm-btn small"><?= $r['is_read'] ? 'Marquer non lue' : 'Marquer comme lue' ?></button></form>
      <form method="post" action="/admin/demandes/<?= $id ?>/renvoyer/" data-confirm-submit="Renvoyer cette demande par e-mail au destinataire des formulaires ?"><?= csrf_field() ?><button class="adm-btn small"><?= $mail === 'échec' ? 'Renvoyer par e-mail' : 'Renvoyer l\'e-mail' ?></button></form>
      <form method="post" action="/admin/demandes/<?= $id ?>/supprimer/" data-confirm-submit="Supprimer cette demande ?"><?= csrf_field() ?><button class="adm-link danger">Supprimer</button></form>
    </div>
  </article>
<?php endforeach ?>
