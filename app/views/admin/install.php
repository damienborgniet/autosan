<?php /** @var string $error @var array $v @var bool $enabled @var ?array $inv @var string $invToken */ ?>
<?php if ($inv): ?>
  <h1 style="font-size:20px;margin:0 0 12px">Créer votre compte</h1>
  <p class="adm-muted" style="margin-top:0">Vous avez été invité à gérer le site en tant que <strong><?= e(ROLES[$inv['role']] ?? 'Rédacteur') ?></strong>. Choisissez votre mot de passe : vous seul le connaîtrez. Ce lien ne fonctionne qu'une fois.</p>
<?php else: ?>
  <h1 style="font-size:20px;margin:0 0 12px">Création du premier compte</h1>
<?php endif ?>
<?php if (!$enabled): ?>
  <p class="adm-flash warn">Installation web désactivée. Renseignez une valeur longue et aléatoire pour « setup_token » dans config.php, puis rechargez cette page.</p>
<?php else: ?>
<?php if (!$inv): ?><p class="adm-muted" style="margin-top:0">Saisissez le jeton d'installation défini dans config.php (« setup_token »).</p><?php endif ?>
<form method="post" class="adm-form" action="/admin/installation/<?= $inv ? '?invitation=' . e(rawurlencode($invToken)) : '' ?>">
  <?= csrf_field() ?>
  <?php if ($error): ?><p class="adm-flash err" role="alert"><?= e($error) ?></p><?php endif ?>
  <?php if ($inv): ?>
    <input type="hidden" name="invitation" value="<?= e($invToken) ?>">
  <?php else: ?>
    <label class="adm-field"><span>Jeton d'installation</span><input type="password" name="token" required autocomplete="off"></label>
  <?php endif ?>
  <label class="adm-field"><span>Nom</span><input name="name" value="<?= e($v['name']) ?>" autocomplete="name"></label>
  <?php if ($inv && $inv['email'] !== ''): ?>
    <label class="adm-field"><span>E-mail</span><input type="email" name="email" value="<?= e($inv['email']) ?>" readonly aria-readonly="true" class="adm-locked" autocomplete="username"><small>Cette invitation est réservée à cette adresse.</small></label>
  <?php else: ?>
    <label class="adm-field"><span>E-mail</span><input type="email" name="email" value="<?= e($v['email']) ?>" required autocomplete="username"></label>
  <?php endif ?>
  <label class="adm-field"><span>Mot de passe</span><input type="password" name="password" minlength="12" required autocomplete="new-password" data-pw><?= password_rules_html() ?></label>
  <label class="adm-field"><span>Confirmer le mot de passe</span><input type="password" name="confirm" minlength="12" required autocomplete="new-password"></label>
  <button class="adm-btn primary wide">Créer mon compte</button>
</form>
<?php endif ?>
