<?php /** @var string $error @var array $v @var bool $enabled */ ?>
<h1 style="font-size:20px;margin:0 0 12px">Création du premier compte</h1>
<?php if (!$enabled): ?>
  <p class="adm-flash warn">Installation web désactivée. Renseignez une valeur longue et aléatoire pour « setup_token » dans config.php, puis rechargez cette page.</p>
<?php else: ?>
<p class="adm-muted" style="margin-top:0">Saisissez le jeton d'installation défini dans config.php (« setup_token »).</p>
<form method="post" class="adm-form" action="/admin/installation/">
  <?= csrf_field() ?>
  <?php if ($error): ?><p class="adm-flash err" role="alert"><?= e($error) ?></p><?php endif ?>
  <label class="adm-field"><span>Jeton d'installation</span><input type="password" name="token" required autocomplete="off"></label>
  <label class="adm-field"><span>Nom</span><input name="name" value="<?= e($v['name']) ?>"></label>
  <label class="adm-field"><span>E-mail</span><input type="email" name="email" value="<?= e($v['email']) ?>" required autocomplete="username"></label>
  <label class="adm-field"><span>Mot de passe</span><input type="password" name="password" minlength="12" required autocomplete="new-password"><small>12 caractères minimum, lettres et chiffres.</small></label>
  <label class="adm-field"><span>Confirmer le mot de passe</span><input type="password" name="confirm" minlength="12" required autocomplete="new-password"></label>
  <button class="adm-btn primary wide">Créer le compte</button>
</form>
<?php endif ?>
