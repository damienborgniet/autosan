<?php /** @var array $users @var array $me @var array $invites @var ?array $newInvite @var array $twofa */ ?>
<header class="adm-head"><h1><?= is_admin($me) ? 'Comptes' : 'Mon compte' ?></h1></header>
<?php if ($newInvite): ?>
  <section class="adm-panel adm-invite-new">
    <h2>Lien d'invitation à envoyer</h2>
    <p class="adm-muted" style="margin-top:0">Rôle : <strong><?= e(ROLES[$newInvite['role']] ?? 'Rédacteur') ?></strong><?= $newInvite['email'] ? ' · pour ' . e($newInvite['email']) : '' ?>.
      <?php if (!empty($newInvite['mailed'])): ?><strong>✓ Envoyé par e-mail.</strong> Vous pouvez aussi copier le lien :<?php else: ?>Ce lien ne sera plus affiché : copiez-le maintenant.<?php endif ?></p>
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
      <label class="adm-field"><span>Nouveau mot de passe</span><input type="password" name="next" autocomplete="new-password" minlength="12" required data-pw><?= password_rules_html() ?></label>
      <label class="adm-field"><span>Confirmer</span><input type="password" name="confirm" autocomplete="new-password" minlength="12" required></label>
      <button class="adm-btn primary">Modifier</button>
      <p class="adm-muted" style="margin:0">Toutes vos sessions seront déconnectées.</p>
    </form>

    <h2 id="deux-facteurs" style="margin-top:28px">Double authentification</h2>
    <?php if ($twofa['codes']): ?>
      <div class="adm-flash warn">
        <strong>Vos codes de secours</strong> — notez-les ou imprimez-les maintenant, ils ne seront plus affichés. Chacun permet une connexion si vous n'avez pas votre téléphone.
        <ul class="adm-backup-codes"><?php foreach ($twofa['codes'] as $c): ?><li><code><?= e($c) ?></code></li><?php endforeach ?></ul>
        <button type="button" class="adm-btn small" data-copy-text="<?= e(implode("\n", $twofa['codes'])) ?>">Copier les codes</button>
      </div>
    <?php endif ?>
    <?php if ($twofa['enabled']): ?>
      <p class="adm-2fa-status">🔒 <strong>Activée</strong> avec une application d'authentification · <?= (int)$twofa['backupLeft'] ?> code<?= $twofa['backupLeft'] > 1 ? 's' : '' ?> de secours restant<?= $twofa['backupLeft'] > 1 ? 's' : '' ?></p>
      <?php if ($twofa['devices']): ?>
        <p class="adm-muted" style="margin-bottom:4px">Appareils reconnus (pas de code pendant <?= TRUSTED_DEVICE_DAYS ?> jours) :</p>
        <ul class="adm-simple-list">
          <?php foreach ($twofa['devices'] as $d): ?><li><span><?= e($d['label']) ?><br><small class="adm-muted">Dernière utilisation : <?= e(fr_date($d['last_used_at'])) ?> · expire le <?= e(fr_date($d['expires_at'])) ?></small></span></li><?php endforeach ?>
        </ul>
        <form method="post" style="margin:8px 0 14px"><?= csrf_field() ?><input type="hidden" name="action" value="devices_forget"><button class="adm-link">Oublier tous les appareils</button></form>
      <?php endif ?>
      <form method="post" class="adm-form">
        <?= csrf_field() ?>
        <label class="adm-field"><span>Mot de passe (pour confirmer)</span><input type="password" name="current" autocomplete="current-password" required></label>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
          <button class="adm-btn" name="action" value="2fa_backup">Nouveaux codes de secours</button>
          <button class="adm-btn danger" name="action" value="2fa_disable">Désactiver la 2FA</button>
        </div>
      </form>
    <?php elseif ($twofa['setup']): ?>
      <ol class="adm-2fa-steps">
        <li>Installez <strong>Google Authenticator</strong> (ou Microsoft Authenticator, 1Password…) sur votre téléphone.</li>
        <li>Dans l'application, touchez <strong>+</strong> puis <strong>Scanner un code QR</strong> :
          <div class="adm-qr" data-qr="<?= e($twofa['setup']['uri']) ?>" role="img" aria-label="Code QR à scanner avec l'application"></div>
          <details class="adm-details"><summary>Impossible de scanner ? Saisir la clé à la main</summary>
            <p>Compte : <strong>Admin AutoSan.be</strong> · Clé : <code class="adm-secret"><?= e(trim(chunk_split($twofa['setup']['secret'], 4, ' '))) ?></code> · Basée sur l'heure</p></details>
        </li>
        <li>Saisissez le code à 6 chiffres affiché par l'application :</li>
      </ol>
      <form method="post" class="adm-form">
        <?= csrf_field() ?><input type="hidden" name="action" value="2fa_confirm">
        <label class="adm-field"><span>Code</span><input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required class="adm-otp" placeholder="123 456"></label>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
          <button class="adm-btn primary">Activer</button>
          <button class="adm-btn" name="action" value="2fa_cancel" formnovalidate>Annuler</button>
        </div>
      </form>
      <script src="/assets/vendor/qrcode.js" defer></script>
    <?php else: ?>
      <p class="adm-muted" style="margin-top:0">Recommandée : en plus du mot de passe, un code à 6 chiffres de votre téléphone est demandé à la connexion (une fois par appareil, puis l'appareil est reconnu pendant <?= TRUSTED_DEVICE_DAYS ?> jours).</p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="2fa_start"><button class="adm-btn primary">Activer avec Google Authenticator</button></form>
    <?php endif ?>
  </section>
  <?php if (is_admin($me)): ?>
  <section class="adm-panel">
    <h2>Utilisateurs</h2>
    <ul class="adm-simple-list">
      <?php foreach ($users as $u): $self = (int)$u['id'] === $me['id']; ?>
        <li>
          <span><strong><?= e($u['name'] ?: $u['email']) ?></strong><?= $u['name'] ? ' · ' . e($u['email']) : '' ?><?= $self ? ' <em class="adm-muted">(vous)</em>' : '' ?><br>
            <small class="adm-muted"><?= e(ROLES[$u['role']] ?? 'Administrateur') ?> · <?= $u['has2fa'] ? '<span class="adm-2fa-on">🔒 2FA</span>' : 'sans 2FA' ?><?= $u['suspended_at'] ? ' · <strong style="color:#b3261e">Suspendu</strong> (' . e(fr_date($u['suspended_at'])) . ($u['suspended_reason'] ? ' – ' . e($u['suspended_reason']) : '') . ')' : '' ?> · Dernière connexion : <?= $u['last_login_at'] ? e(fr_date($u['last_login_at'])) : 'jamais' ?></small></span>
          <?php if (!$self): ?>
            <span class="adm-row-actions">
              <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                <input type="hidden" name="role" value="<?= $u['role'] === 'editor' ? 'admin' : 'editor' ?>">
                <button class="adm-link"><?= $u['role'] === 'editor' ? 'Passer administrateur' : 'Passer rédacteur' ?></button></form>
              <?php if (!$u['suspended_at']): ?><form method="post" data-confirm-submit="Envoyer un lien de réinitialisation du mot de passe à <?= e($u['email']) ?> ?"><?= csrf_field() ?><input type="hidden" name="action" value="send_reset"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="adm-link">Envoyer un lien de mot de passe</button></form><?php endif ?>
              <?php if ($u['role'] !== 'admin'): ?>
                <?php if ($u['suspended_at']): ?>
                  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="unsuspend"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="adm-link">Réactiver</button></form>
                <?php else: ?>
                  <form method="post" data-confirm-submit="Suspendre le compte <?= e($u['email']) ?> ? La personne sera déconnectée et ne pourra plus se connecter."><?= csrf_field() ?><input type="hidden" name="action" value="suspend"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="adm-link danger">Suspendre</button></form>
                <?php endif ?>
              <?php endif ?>
              <?php if ($u['has2fa']): ?><form method="post" data-confirm-submit="Réinitialiser la double authentification de <?= e($u['email']) ?> ? (téléphone perdu)"><?= csrf_field() ?><input type="hidden" name="action" value="2fa_reset"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="adm-link">Réinitialiser la 2FA</button></form><?php endif ?>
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
      <label class="adm-check"><input type="checkbox" name="send_mail" value="1" checked><span>Envoyer le lien par e-mail à cette adresse</span></label>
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
