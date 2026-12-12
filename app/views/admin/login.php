<?php /** @var string $error @var string $email @var bool $noUser */ ?>
<?php if ($noUser): ?>
  <p class="adm-flash warn">Aucun compte administrateur n'existe encore. <a href="/admin/installation/">Créer le premier compte</a>.</p>
<?php endif ?>
<form method="post" class="adm-form" action="/admin/login/">
  <?= csrf_field() ?>
  <?php if ($error): ?><p class="adm-flash err" role="alert"><?= e($error) ?></p><?php endif ?>
  <label class="adm-field"><span>E-mail</span><input type="email" name="email" value="<?= e($email) ?>" autocomplete="username" required autofocus></label>
  <label class="adm-field"><span>Mot de passe</span><input type="password" name="password" autocomplete="current-password" required></label>
  <button class="adm-btn primary wide">Se connecter</button>
  <p style="margin:0;text-align:center"><a href="/admin/mot-de-passe-oublie/">Mot de passe oublié ?</a></p>
</form>
