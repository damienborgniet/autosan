<?php /** @var bool $valid @var string $error */ ?>
<h1 style="font-size:20px;margin:0 0 12px">Nouveau mot de passe</h1>
<?php if (!$valid): ?>
  <p class="adm-flash warn" role="alert">Ce lien a expiré ou a déjà été utilisé.</p>
  <p><a href="/admin/mot-de-passe-oublie/">Faire une nouvelle demande</a></p>
<?php else: ?>
  <form method="post" class="adm-form" action="/admin/nouveau-mot-de-passe/">
    <?= csrf_field() ?>
    <?php if ($error): ?><p class="adm-flash err" role="alert"><?= e($error) ?></p><?php endif ?>
    <label class="adm-field"><span>Nouveau mot de passe</span><input type="password" name="password" minlength="12" required autocomplete="new-password" autofocus><small>12 caractères minimum, lettres et chiffres.</small></label>
    <label class="adm-field"><span>Confirmer</span><input type="password" name="confirm" minlength="12" required autocomplete="new-password"></label>
    <button class="adm-btn primary wide">Enregistrer le mot de passe</button>
    <p class="adm-muted" style="margin:0">Toutes les sessions ouvertes sur ce compte seront déconnectées.</p>
  </form>
<?php endif ?>
