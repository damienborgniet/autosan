<?php /** @var string $driver @var array $mysql @var array $backups */ ?>
<header class="adm-head"><h1>Sauvegarde & base de données</h1></header>

<section class="adm-panel">
  <h2>Sauvegarde</h2>
  <p>Télécharge l'intégralité des contenus (pages, réglages, véhicules, demandes, comptes) dans un fichier SQL. Les images sont dans le dossier <code>media/</code> du site : sauvegardez-le aussi par FTP.</p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="backup"><button class="adm-btn primary">Télécharger une sauvegarde (.sql)</button></form>
</section>

<section class="adm-panel">
  <h2>Sauvegardes automatiques</h2>
  <p>Une sauvegarde de la base est faite automatiquement lors d'une visite, au plus une fois par 24 h. Les <?= AUTOBACKUP_KEEP ?> dernières sont conservées, hors du dossier public du serveur.</p>
  <?php if (!$backups): ?>
    <p class="adm-muted">Aucune sauvegarde pour l'instant : la première sera créée à la prochaine visite du site.</p>
  <?php else: ?>
    <ul class="adm-simple-list">
      <?php foreach ($backups as $b): ?>
        <li>
          <span><?= e(date('d/m/Y à H:i', $b['time'])) ?> <small class="adm-muted">· <?= e(number_format($b['size'] / 1024, 0, ',', ' ')) ?> Ko · <?= e($b['name']) ?></small></span>
          <span class="adm-row-actions"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="download_backup"><input type="hidden" name="file" value="<?= e($b['name']) ?>"><button class="adm-link">Télécharger</button></form></span>
        </li>
      <?php endforeach ?>
    </ul>
    <p class="adm-muted">Pour restaurer (SQLite) : décompressez le fichier <code>.sqlite.gz</code> et remplacez <code>data/autosan.sqlite</code> par FTP.</p>
  <?php endif ?>
</section>

<section class="adm-panel">
  <h2>Base de données</h2>
  <p>Moteur actuel : <strong><?= $driver === 'mysql' ? 'MySQL' : 'SQLite (fichier)' ?></strong></p>
  <?php if ($driver === 'sqlite'): ?>
    <h3>Passer à MySQL</h3>
    <ol>
      <li>Créez une base MySQL vide (espace client OVH → Hébergement → Bases de données).</li>
      <li>Renseignez ses accès dans <code>config.php</code>, rubrique <code>'mysql'</code> (sans changer <code>'driver'</code>).</li>
      <li>Cliquez sur le bouton ci-dessous : toutes les données sont copiées dans MySQL.</li>
      <li>Dans <code>config.php</code>, remplacez <code>'driver' =&gt; 'sqlite'</code> par <code>'driver' =&gt; 'mysql'</code>.</li>
    </ol>
    <p class="adm-muted">Accès MySQL configurés : <?= $mysql['name'] ?? '' ? e(($mysql['user'] ?? '') . '@' . ($mysql['host'] ?? '') . ' / ' . $mysql['name']) : '<em>aucun</em>' ?></p>
    <form method="post" data-confirm-submit="Copier toutes les données vers la base MySQL configurée ?"><?= csrf_field() ?><input type="hidden" name="action" value="mysql">
      <button class="adm-btn"<?= empty($mysql['name']) ? ' disabled' : '' ?>>Copier les données vers MySQL</button>
    </form>
  <?php else: ?>
    <p class="adm-ok">Le site fonctionne sur MySQL.</p>
  <?php endif ?>
</section>
