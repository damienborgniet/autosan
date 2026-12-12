<?php
/** @var string $title @var string $body @var array $user @var int $unread @var array $flashes */
$path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$links = [
    ['/admin/', 'Tableau de bord', true],
    ['/admin/vehicules/', 'Véhicules', false],
    ['/admin/pages/', 'Pages & textes', false],
    ['/admin/medias/', 'Images', false],
    ['/admin/demandes/', 'Demandes de reprise', false],
    ['/admin/statistiques/', 'Statistiques', false],
    ['/admin/reglages/', 'Coordonnées & réglages', false],
];
if (is_admin($user)) {
    $links[] = ['/admin/compte/', 'Comptes', false];
    $links[] = ['/admin/outils/', 'Sauvegarde & base', false];
} else {
    $links[] = ['/admin/compte/', 'Mon compte', false];
}
$asset = fn($f) => '/assets/' . $f . '?v=' . (@filemtime(PUBLIC_DIR . '/assets/' . $f) ?: 1);
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?> · Admin Autosan</title>
<link rel="icon" href="/favicon-32x32.png">
<link rel="stylesheet" href="<?= e($asset('admin.css')) ?>">
</head>
<body class="adm">
<div class="adm-shell">
  <aside class="adm-side" id="adm-side">
    <div class="adm-side-top">
      <a href="/admin/" class="adm-brand">AutoSan <span>CMS</span></a>
      <button type="button" class="adm-burger" aria-expanded="false" aria-controls="adm-nav" aria-label="Menu">☰</button>
    </div>
    <nav class="adm-nav" id="adm-nav">
      <?php foreach ($links as [$href, $label, $exact]): $on = $exact ? $path === $href : str_starts_with($path, $href); ?>
        <a href="<?= e($href) ?>"<?= $on ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?><?php if ($href === '/admin/demandes/' && $unread): ?><span class="adm-badge"><?= $unread ?></span><?php endif ?></a>
      <?php endforeach ?>
      <a href="/" target="_blank" rel="noopener">Voir le site ↗</a>
    </nav>
    <div class="adm-user">
      <span title="<?= e($user['email']) ?>"><?= e($user['name'] ?: $user['email']) ?> <small class="adm-muted">· <?= e(ROLES[$user['role']] ?? '') ?></small></span>
      <form method="post" action="/admin/logout/"><?= csrf_field() ?><button class="adm-link">Se déconnecter</button></form>
    </div>
  </aside>
  <div class="adm-main">
    <?php foreach ($flashes as $f): ?>
      <p class="adm-flash <?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></p>
    <?php endforeach ?>
    <?= $body ?>
  </div>
</div>
<script src="<?= e($asset('admin.js')) ?>" defer></script>
<script src="<?= e($asset('password-rules.js')) ?>" defer></script>
</body>
</html>
