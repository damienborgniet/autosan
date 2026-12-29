<?php
/** @var string $body @var array $meta @var string $ld @var bool $isHome */
$s = get_settings();
$siteName = $s['identity']['siteName'] ?: 'Autosan';
$logo = $s['identity']['logo'] ? get_media($s['identity']['logo']) : null;
$path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$nav = [
    '/' => 'Accueil',
    '/occasions/' => 'Stock occasions',
    '/reprise-de-voitures/' => 'Reprise de voitures',
    '/services-2/' => 'Services',
    '/gardiennage-vehicule-2/' => 'Gardiennage véhicule',
    '/garanties/' => 'Garanties',
    '/contactez-nous/' => 'Contactez-nous',
];
$active = fn($href) => $href === '/' ? $path === '/' : str_starts_with($path, $href);
$asset = fn($f) => '/assets/' . $f . '?v=' . (@filemtime(PUBLIC_DIR . '/assets/' . $f) ?: 1);
// Logo d'origine : bitmap de 220 px, flou sur les écrans denses. Version vectorielle tant qu'il n'est pas remplacé dans l'admin.
$logoSrc = !$logo ? '' : ($logo['id'] === '8915d741-2ce2-4c93-b02b-b86fa81d9d9f' ? $asset('logo-autosan.svg') : media_url($logo['id']));
?><!DOCTYPE html>
<html lang="fr-BE">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($meta['title']) ?></title>
<?php if ($meta['description']): ?><meta name="description" content="<?= e($meta['description']) ?>">
<?php endif ?>
<meta name="robots" content="<?= $meta['noindex'] ? 'noindex, follow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1' ?>">
<?php if ($meta['canonical']): ?><link rel="canonical" href="<?= e($meta['canonical']) ?>">
<?php endif ?>
<meta property="og:locale" content="fr_FR">
<meta property="og:type" content="<?= e($meta['type']) ?>">
<meta property="og:title" content="<?= e($meta['title']) ?>">
<?php if ($meta['description']): ?><meta property="og:description" content="<?= e($meta['description']) ?>">
<?php endif ?>
<?php if ($meta['canonical']): ?><meta property="og:url" content="<?= e($meta['canonical']) ?>">
<?php endif ?>
<meta property="og:site_name" content="<?= e($meta['siteName']) ?>">
<?php if ($meta['image']): ?><meta property="og:image" content="<?= e($meta['image']['url']) ?>">
<meta property="og:image:width" content="<?= (int)$meta['image']['width'] ?>">
<meta property="og:image:height" content="<?= (int)$meta['image']['height'] ?>">
<meta property="og:image:type" content="<?= e($meta['image']['type'] ?? 'image/webp') ?>">
<?php endif ?>
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#13151d">
<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
<link rel="shortcut icon" href="/favicon.ico">
<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
<link rel="mask-icon" href="/safari-pinned-tab.svg" color="#5bbad5">
<link rel="preload" href="/assets/fonts/work-sans-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e($asset('site.css')) ?>">
<?= $ld ?>
</head>
<body<?= http_response_code() === 404 ? ' data-nostats' : '' ?>>
<a class="skip-link" href="#contenu">Aller au contenu</a>
<header class="site-header<?= $isHome ? ' is-home' : '' ?>" id="site-header">
  <div class="header-inner">
    <a href="/" class="site-logo" aria-label="<?= e($siteName) ?> — accueil">
      <?php if ($logo): ?>
        <img src="<?= e($logoSrc) ?>" width="<?= (int)$logo['width'] ?>" height="<?= (int)$logo['height'] ?>" alt="<?= e($siteName) ?>">
      <?php else: ?>
        <span class="site-logo-text"><?= e($siteName) ?></span>
      <?php endif ?>
    </a>
    <button type="button" class="menu-toggle" aria-expanded="false" aria-controls="main-menu" aria-label="Ouvrir le menu"><span></span><span></span><span></span></button>
    <nav id="main-menu" class="main-nav" aria-label="Menu principal">
      <ul>
        <?php foreach ($nav as $href => $label): $on = $active($href) || ($href === '/occasions/' && str_starts_with($path, '/details-occasion')); ?>
          <li><a href="<?= e($href) ?>"<?= $on ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a></li>
        <?php endforeach ?>
      </ul>
    </nav>
  </div>
</header>
<main id="contenu">
<?= $body ?>
</main>
<footer class="site-footer">
  <div class="container">
    Copyright © <?= e(mb_strtoupper($siteName)) ?> <?= date('Y') ?> | Tous droits réservés | <a href="/mentions-legales/">Mentions légales</a><?php if ($s['cookies']['text']): ?> | <button type="button" class="footer-consent" data-consent-open>Gérer les cookies</button><?php endif ?>
  </div>
</footer>
<?php if ($s['cookies']['text']): ?>
<div class="cookie-bar" role="region" aria-label="Consentement aux cookies" hidden>
  <p>
    <span class="cookie-text"><?= e(cookie_text($s['cookies']['text'])) ?></span>
    <span class="cookie-actions">
      <button type="button" class="cookie-btn accept" data-consent="accepted">Accepter</button>
      <button type="button" class="cookie-btn refuse" data-consent="refused">Refuser</button>
      <?php if ($s['cookies']['linkUrl']): ?><a href="<?= e($s['cookies']['linkUrl']) ?>" class="cookie-link">En savoir plus</a><?php endif ?>
    </span>
  </p>
</div>
<?php endif ?>
<script src="<?= e($asset('a11y.js')) ?>" defer></script>
<script src="<?= e($asset('site.js')) ?>" defer></script>
</body>
</html>
