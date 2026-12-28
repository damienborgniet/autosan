<?php
/** @var array $c @var array $s */
$co = $s['company'];
$map = str_starts_with($c['mapUrl'], 'https://umap.openstreetmap.fr/') ? $c['mapUrl'] : '';
$heading = $c['heading'] ?: 'Parlons de votre prochain véhicule.';
$intro = $c['intro'] ?: "Une question sur un véhicule, une reprise ou un service ?\nN’hésitez pas à nous contacter, nous vous répondons avec plaisir.";
$photo = $c['image'] ? media_url($c['image']) : '/assets/contact-hero.webp?v=' . (@filemtime(PUBLIC_DIR . '/assets/contact-hero.webp') ?: 1);
$city = trim($co['postalCode'] . ' ' . $co['city']);
$route = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode(implode(', ', array_filter([$co['name'], $co['street'], $city])));
$days = ['Lun.' => 'Lundi', 'Mar.' => 'Mardi', 'Mer.' => 'Mercredi', 'Jeu.' => 'Jeudi', 'Ven.' => 'Vendredi', 'Sam.' => 'Samedi', 'Dim.' => 'Dimanche'];
$icon = fn($d) => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $d . '"/></svg>';
$phoneIcon = $icon('M6 3h3l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v3a3 3 0 0 1-3 3A15 15 0 0 1 3 6a3 3 0 0 1 3-3z');
$mailIcon = $icon('M3 6h18v12H3zM3.5 7l8.500 6 8.500-6');
$pinIcon = $icon('M12 21s7-6.300 7-11.500a7 7 0 1 0-14 0C5 14.700 12 21 12 21zM12 7a2.500 2.500 0 1 0 0 5 2.500 2.500 0 0 0 0-5z');
$routeIcon = $icon('M21 3L3 10.500l7.500 3 3 7.500z');
$clockIcon = $icon('M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 7v5l3.500 2');
?>
<div class="contact-page">
  <header class="contact-hero">
    <div class="container contact-hero-text">
      <p class="contact-kicker"><?= e($c['title'] ?: 'Contactez-nous') ?></p>
      <h1><?= e(rtrim($heading, '.')) ?><?php if (str_ends_with($heading, '.')): ?><span>.</span><?php endif ?></h1>
      <p class="contact-intro"><?= nl2br(e($intro)) ?></p>
    </div>
    <img class="contact-photo" src="<?= e($photo) ?>" alt="" width="817" height="309" fetchpriority="high">
  </header>

  <div class="container">
    <div class="contact-cards">
      <?php if ($co['phone'] || $co['mobile']): ?>
        <section class="contact-card">
          <span class="contact-icon"><?= $phoneIcon ?></span>
          <div>
            <h2>Téléphone</h2>
            <?php foreach (array_filter([$co['phone'], $co['mobile']]) as $tel): ?><p><a href="<?= e(tel_href($tel)) ?>"><?= e($tel) ?></a></p><?php endforeach ?>
          </div>
          <a class="contact-action" href="<?= e(tel_href($co['phone'] ?: $co['mobile'])) ?>"><?= $phoneIcon ?>Appeler le garage</a>
        </section>
      <?php endif ?>
      <?php if ($co['email']): ?>
        <section class="contact-card">
          <span class="contact-icon"><?= $mailIcon ?></span>
          <div><h2>Email</h2><p><a href="mailto:<?= e($co['email']) ?>"><?= e($co['email']) ?></a></p></div>
          <a class="contact-action" href="mailto:<?= e($co['email']) ?>"><?= $mailIcon ?>Envoyer un email</a>
        </section>
      <?php endif ?>
      <section class="contact-card">
        <span class="contact-icon"><?= $pinIcon ?></span>
        <div>
          <h2>Adresse</h2>
          <address>
            <?= e($co['name']) ?><br>
            <?php if ($co['contactPerson']): ?><?= e($co['contactPerson']) ?><br><?php endif ?>
            <?= e($co['street']) ?><br>
            <?= e(($co['countryCode'] ? ($co['countryCode'] === 'BE' ? 'B' : $co['countryCode']) . '-' : '') . $city) ?>
          </address>
        </div>
        <a class="contact-action" href="<?= e($route) ?>" target="_blank" rel="noopener noreferrer"><?= $routeIcon ?>Itinéraire</a>
      </section>
    </div>

    <div class="contact-bottom">
      <?php if ($s['hours']): ?>
        <section class="contact-panel">
          <h2><?= $clockIcon ?>Heures d’ouverture</h2>
          <table class="hours">
            <caption class="sr-only">Heures d'ouverture</caption>
            <tbody>
              <?php foreach ($s['hours'] as $h): $slots = array_values(array_filter(array_map('trim', explode("\n", $h['slots'])))); ?>
                <tr<?= $slots ? '' : ' class="closed"' ?>>
                  <th scope="row"><?= e($days[$h['day']] ?? $h['day']) ?></th>
                  <td><?php if (!$slots): ?>Fermé<?php else: foreach ($slots as $x): ?><span><?= e(str_replace('-', ' – ', $x)) ?></span><?php endforeach; endif ?></td>
                </tr>
              <?php endforeach ?>
            </tbody>
          </table>
        </section>
      <?php endif ?>
      <?php if ($map): ?>
        <div class="contact-panel contact-map"><iframe src="<?= e($map) ?>" title="Plan d'accès — <?= e($co['name']) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div>
      <?php endif ?>
    </div>
    <?php if ($c['extra']): ?><div class="rich"><?= $c['extra'] ?></div><?php endif ?>
  </div>
</div>
