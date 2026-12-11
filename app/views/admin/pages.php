<?php /** @var array $pages */ ?>
<header class="adm-head"><h1>Pages & textes</h1></header>
<div class="adm-table-wrap">
  <table class="adm-table">
    <thead><tr><th>Page</th><th>Adresse</th><th>Description SEO</th><th>Modifiée</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($pages as $key => $p): ?>
        <tr>
          <td><a href="/admin/pages/<?= e($key) ?>/"><strong><?= e($p['label']) ?></strong></a></td>
          <td><a href="<?= e($p['path']) ?>" target="_blank" rel="noopener"><?= e($p['path']) ?></a></td>
          <td><?= $p['page']['seoDescription'] ? '<span class="adm-ok">✓ renseignée</span>' : '<span class="adm-warn">manquante</span>' ?></td>
          <td class="adm-muted"><?= e(fr_date($p['page']['updatedAt'], false)) ?></td>
          <td><a class="adm-btn small" href="/admin/pages/<?= e($key) ?>/">Modifier</a></td>
        </tr>
      <?php endforeach ?>
    </tbody>
  </table>
</div>
