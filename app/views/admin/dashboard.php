<?php /** @var array $stats @var array $recent */ ?>
<header class="adm-head">
  <h1>Tableau de bord</h1>
  <a href="/admin/vehicules/nouveau/" class="adm-btn primary">+ Ajouter un véhicule</a>
</header>
<div class="adm-cards">
  <a href="/admin/vehicules/" class="adm-card"><strong><?= $stats['published'] ?></strong><span>véhicules en ligne</span></a>
  <a href="/admin/vehicules/" class="adm-card"><strong><?= $stats['draft'] ?></strong><span>brouillons</span></a>
  <?php if ($stats['disabled']): ?><a href="/admin/vehicules/" class="adm-card adm-card-disabled"><strong><?= $stats['disabled'] ?></strong><span>désactivée<?= $stats['disabled'] > 1 ? 's' : '' ?> à vérifier</span></a><?php endif ?>
  <a href="/admin/vehicules/" class="adm-card"><strong><?= $stats['sold'] ?></strong><span>vendus</span></a>
  <a href="/admin/demandes/" class="adm-card"><strong><?= $stats['unread'] ?></strong><span>demandes non lues</span></a>
</div>
<section class="adm-panel">
  <h2>Dernières demandes de reprise</h2>
  <?php if (!$recent): ?><p class="adm-muted">Aucune demande pour l'instant.</p><?php else: ?>
    <ul class="adm-simple-list">
      <?php foreach ($recent as $r): $d = json_decode($r['data'], true) ?: []; ?>
        <li class="<?= $r['is_read'] ? '' : 'unread' ?>">
          <a href="/admin/demandes/#d<?= (int)$r['id'] ?>"><?= e(($d['prenom'] ?? '') . ' ' . ($d['nom'] ?? '') . ' — ' . ($d['marque'] ?? '') . ' ' . ($d['modele'] ?? '')) ?></a>
          <span class="adm-muted"><?= e(fr_date($r['created_at'])) ?></span>
        </li>
      <?php endforeach ?>
    </ul>
  <?php endif ?>
</section>
<section class="adm-panel">
  <h2>Raccourcis</h2>
  <div class="adm-shortcuts">
    <a href="/admin/pages/home/">Modifier la page d'accueil</a>
    <a href="/admin/reglages/">Coordonnées & horaires</a>
    <a href="/admin/medias/">Bibliothèque d'images</a>
    <a href="/admin/statistiques/">Statistiques du site</a>
    <?php if (is_admin(current_user() ?? [])): ?><a href="/admin/outils/">Télécharger une sauvegarde</a><?php endif ?>
  </div>
</section>
