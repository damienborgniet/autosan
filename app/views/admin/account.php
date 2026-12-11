<?php /** @var array $users @var array $me @var array $invites @var ?array $newInvite */ ?>
<header class="adm-head"><h1><?= is_admin($me) ? 'Comptes' : 'Mon compte' ?></h1></header>
<?php if ($newInvite): ?>
  <section class="adm-panel adm-invite-new">
    <h2>Lien d'invitation à envoyer</h2>
    <p class="adm-muted" style="margin-top:0">Rôle : <strong><?= e(ROLES[$newInvite['role']] ?? 'Rédacteur') ?></strong><?= $newInvite['email'] ? ' · pour ' . e($newInvite['email']) : '' ?>. Ce lien ne sera plus affiché : copiez-le maintenant.</p>
    <div class="adm-copy">
      <input type="text" readonly value="<?= e($newInvite['url']) ?>" id="invite-url" aria-label="Lien d'invitation">
      <button type="button" class="adm-btn primary" data-copy="#invite-url">Copier</button>
    </div>
  </section>
<?php endif ?>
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
  <?php if (is_admin($me)): ?>
  <section class="adm-panel">
    <h2>Utilisateurs</h2>
    <ul class="adm-simple-list">
      <?php foreach ($users as $u): $self = (int)$u['id'] === $me['id']; ?>
        <li>
          <span><strong><?= e($u['name'] ?: $u['email']) ?></strong><?= $u['name'] ? ' · ' . e($u['email']) : '' ?><?= $self ? ' <em class="adm-muted">(vous)</em>' : '' ?><br>
            <small class="adm-muted"><?= e(ROLES[$u['role']] ?? 'Administrateur') ?> · Dernière connexion : <?= $u['last_login_at'] ? e(fr_date($u['last_login_at'])) : 'jamais' ?></small></span>
          <?php if (!$self): ?>
            <span class="adm-row-actions">
              <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                <input type="hidden" name="role" value="<?= $u['role'] === 'editor' ? 'admin' : 'editor' ?>">
                <button class="adm-link"><?= $u['role'] === 'editor' ? 'Passer administrateur' : 'Passer rédacteur' ?></button></form>
              <form method="post" data-confirm-submit="Supprimer le compte <?= e($u['email']) ?> ?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="adm-link danger">Supprimer</button></form>
            </span>
          <?php endif ?>
        </li>
      <?php endforeach ?>
    </ul>

    <h3>Inviter un utilisateur</h3>
    <p class="adm-muted" style="margin-top:0">La personne reçoit un lien pour créer elle-même son compte et choisir son mot de passe. Lien valable <?= INVITATION_DAYS ?> jours, à usage unique.</p>
    <form method="post" class="adm-form">
      <?= csrf_field() ?><input type="hidden" name="action" value="invite">
      <label class="adm-field"><span>Rôle</span>
        <select name="role">
          <option value="editor">Rédacteur — pages, véhicules, partage, images, demandes, statistiques</option>
          <option value="admin">Administrateur — tout, y compris comptes et sauvegardes</option>
        </select></label>
      <label class="adm-field"><span>Nom (facultatif)</span><input name="name" autocomplete="off"></label>
      <label class="adm-field"><span>E-mail (facultatif, pré-remplit le formulaire)</span><input type="email" name="email" autocomplete="off"></label>
      <button class="adm-btn primary">Créer le lien d'invitation</button>
    </form>

    <?php if ($invites): ?>
      <h3>Invitations en attente</h3>
      <ul class="adm-simple-list">
        <?php foreach ($invites as $i): ?>
          <li><span><?= e($i['name'] ?: ($i['email'] ?: 'Invitation sans nom')) ?> · <?= e(ROLES[$i['role']] ?? '') ?><br><small class="adm-muted">Expire le <?= e(fr_date($i['expires_at'])) ?></small></span>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="revoke"><input type="hidden" name="id" value="<?= (int)$i['id'] ?>"><button class="adm-link danger">Annuler</button></form></li>
        <?php endforeach ?>
      </ul>
    <?php endif ?>

    <details class="adm-details">
      <summary>Créer directement un compte avec un mot de passe provisoire</summary>
      <form method="post" class="adm-form">
        <?= csrf_field() ?><input type="hidden" name="action" value="add">
        <label class="adm-field"><span>Rôle</span><select name="role"><option value="editor">Rédacteur</option><option value="admin">Administrateur</option></select></label>
        <label class="adm-field"><span>Nom</span><input name="name"></label>
        <label class="adm-field"><span>E-mail</span><input type="email" name="email" required autocomplete="off"></label>
        <label class="adm-field"><span>Mot de passe provisoire</span><input type="password" name="password" minlength="12" required autocomplete="new-password"></label>
        <button class="adm-btn">Créer le compte</button>
      </form>
    </details>
  </section>
  <?php endif ?>
</div>
