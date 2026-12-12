<?php /** @var string $title @var string $body @var array $flashes */
$asset = fn($f) => '/assets/' . $f . '?v=' . (@filemtime(PUBLIC_DIR . '/assets/' . $f) ?: 1);
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · Admin Autosan</title>
<link rel="icon" href="/favicon-32x32.png">
<link rel="stylesheet" href="<?= e($asset('admin.css')) ?>">
</head>
<body class="adm">
<div class="adm-login">
  <div class="adm-login-box">
    <div class="adm-login-brand">AutoSan <span>Administration</span></div>
    <?php foreach ($flashes as $f): ?><p class="adm-flash <?= e($f['type']) ?>"><?= e($f['msg']) ?></p><?php endforeach ?>
    <?= $body ?>
  </div>
</div>
<script src="<?= e($asset('password-rules.js')) ?>" defer></script>
</body>
</html>
