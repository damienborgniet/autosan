<?php /** @var array $users @var array $me */ ?>
<header class="adm-head"><h1>Comptes</h1></header>
<div class="adm-two-cols">
  <section class="adm-panel">
    <h2>Changer mon mot de passe</h2>
    <form method="post" class="adm-form">
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <label class="adm-field"><span>Mot de passe actuel</span><input type="password" name="current" autocomplete="current-password" required></label>
      <label class="adm-field"><span>Nouveau mot de passe</span><input type="password" name="next" autocomplete="new-password" minlength="12" required><small>12 caractères minimum, lettres et chiffres.</small></label>
      <label class="adm-field"><span>Confirmer</span><input type="password" name="confirm" autocomplete="new-password" minlength="12" required></label>
      <button class="adm-btn primary">Modifier</button>
      <p class="adm-muted" style="margin:0">Toutes vos sessions seront déconnectées.</p>
    </form>
  </section>
  <section class="adm-panel">
    <h2>Administrateurs</h2>
    <ul class="adm-simple-list">
      <?php foreach ($users as $u): ?>
        <li>
          <span><strong><?= e($u['name'] ?: $u['email']) ?></strong><?= $u['name'] ? ' · ' . e($u['email']) : '' ?><?= (int)$u['id'] === $me['id'] ? ' <em class="adm-muted">(vous)</em>' : '' ?><br>
            <small class="adm-muted">Dernière connexion : <?= $u['last_login_at'] ? e(fr_date($u['last_login_at'])) : 'jamais' ?></small></span>
          <?php if ((int)$u['id'] !== $me['id']): ?>
            <form method="post" data-confirm-submit="Supprimer le compte <?= e($u['email']) ?> ?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="adm-link danger">Supprimer</button></form>
          <?php endif ?>
        </li>
      <?php endforeach ?>
    </ul>
    <h3>Ajouter un administrateur</h3>
    <form method="post" class="adm-form">
      <?= csrf_field() ?><input type="hidden" name="action" value="add">
      <label class="adm-field"><span>Nom</span><input name="name"></label>
      <label class="adm-field"><span>E-mail</span><input type="email" name="email" required autocomplete="off"></label>
      <label class="adm-field"><span>Mot de passe provisoire</span><input type="password" name="password" minlength="12" required autocomplete="new-password"></label>
      <button class="adm-btn">Créer le compte</button>
    </form>
  </section>
</div>
