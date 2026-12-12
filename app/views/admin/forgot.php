<?php /** @var bool $sent @var string $error */ ?>
<h1 style="font-size:20px;margin:0 0 12px">Mot de passe oublié</h1>
<?php if ($sent): ?>
  <p class="adm-flash ok" role="status">Si un compte existe avec cette adresse, un e-mail contenant un lien de réinitialisation vient d'être envoyé. Le lien est valable 30 minutes.</p>
  <p class="adm-muted">Pensez à regarder dans les courriers indésirables. Rien reçu après quelques minutes ? Vérifiez l'adresse et refaites une demande.</p>
  <p><a href="/admin/login/">← Retour à la connexion</a></p>
<?php else: ?>
  <p class="adm-muted" style="margin-top:0">Indiquez l'adresse e-mail de votre compte : vous recevrez un lien pour choisir un nouveau mot de passe.</p>
  <form method="post" class="adm-form" action="/admin/mot-de-passe-oublie/">
    <?= csrf_field() ?>
    <input type="hidden" name="t" value="<?= time() ?>">
    <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Site web <input name="site" tabindex="-1" autocomplete="off"></label></div>
    <?php if ($error): ?><p class="adm-flash err" role="alert"><?= e($error) ?></p><?php endif ?>
    <label class="adm-field"><span>E-mail</span><input type="email" name="email" autocomplete="username" required autofocus></label>
    <button class="adm-btn primary wide">Envoyer le lien</button>
    <p style="margin:0;text-align:center"><a href="/admin/login/">← Retour à la connexion</a></p>
  </form>
<?php endif ?>
