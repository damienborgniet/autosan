<?php /** @var string $error */ ?>
<h1 style="font-size:20px;margin:0 0 12px">Vérification en deux étapes</h1>
<p class="adm-muted" style="margin-top:0">Ouvrez votre application d'authentification (Google Authenticator…) et saisissez le code à 6 chiffres affiché pour « Admin AutoSan.be ».</p>
<form method="post" class="adm-form" action="/admin/verification/">
  <?= csrf_field() ?>
  <?php if ($error): ?><p class="adm-flash err" role="alert"><?= e($error) ?></p><?php endif ?>
  <label class="adm-field"><span>Code</span>
    <input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}|[A-Za-z0-9-]{8,9}" maxlength="9" required autofocus class="adm-otp" placeholder="123 456"></label>
  <label class="adm-check"><input type="checkbox" name="trust" value="1" checked><span>Faire confiance à cet appareil pendant <?= TRUSTED_DEVICE_DAYS ?> jours</span></label>
  <button class="adm-btn primary wide">Valider</button>
  <details class="adm-details">
    <summary>Téléphone perdu ou pas d'accès à l'application ?</summary>
    <p class="adm-muted">Saisissez l'un de vos <strong>codes de secours</strong> (format abcd-efgh) dans le champ ci-dessus. Chaque code ne sert qu'une fois. Sans code de secours, demandez à un administrateur de réinitialiser votre double authentification.</p>
  </details>
  <p style="margin:0;text-align:center"><a href="/admin/login/">← Retour à la connexion</a></p>
</form>
