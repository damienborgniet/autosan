<?php
/** @var array $c @var array $s */
$co = $s['company'];
$map = str_starts_with($c['mapUrl'], 'https://umap.openstreetmap.fr/') ? $c['mapUrl'] : '';
?>
<?php if ($map): ?>
  <div class="contact-map"><iframe src="<?= e($map) ?>" title="Plan d'accès — <?= e($co['name']) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div>
<?php endif ?>
<div class="page container contact-page">
  <h1 class="page-title"><?= e($c['title'] ?: 'Contactez-nous') ?></h1>
  <address class="contact-blocks">
    <h2 class="contact-label"><?= e($co['name']) ?></h2>
    <p class="contact-value">
      <?php if ($co['contactPerson']): ?><?= e($co['contactPerson']) ?><br><?php endif ?>
      <?= e($co['street']) ?><br>
      <?= e(($co['countryCode'] ? ($co['countryCode'] === 'BE' ? 'B' : $co['countryCode']) . '-' : '') . $co['postalCode'] . ' ' . $co['city']) ?>
    </p>
    <?php if ($co['email']): ?><h2 class="contact-label">Email</h2><p class="contact-value"><a href="mailto:<?= e($co['email']) ?>"><?= e($co['email']) ?></a></p><?php endif ?>
    <?php if ($co['phone']): ?><h2 class="contact-label">Téléphone</h2><p class="contact-value"><a class="tel" href="<?= e(tel_href($co['phone'])) ?>"><?= e($co['phone']) ?></a></p><?php endif ?>
    <?php if ($co['mobile']): ?><h2 class="contact-label">Mobile</h2><p class="contact-value"><a class="tel" href="<?= e(tel_href($co['mobile'])) ?>"><?= e($co['mobile']) ?></a></p><?php endif ?>
  </address>

  <?php if ($s['hours']): ?>
    <div class="hours-wrap" tabindex="0" role="region" aria-label="Heures d'ouverture (tableau défilant)">
      <table class="hours">
        <caption class="sr-only">Heures d'ouverture</caption>
        <thead><tr><?php foreach ($s['hours'] as $h): ?><th scope="col"><?= e($h['day']) ?></th><?php endforeach ?></tr></thead>
        <tbody><tr>
          <?php foreach ($s['hours'] as $h): $slots = array_values(array_filter(array_map('trim', explode("\n", $h['slots'])))); ?>
            <td<?= $slots ? '' : ' class="closed"' ?>><?= $slots ? implode('<br>', array_map(fn($x) => '<strong>' . e($x) . '</strong>', $slots)) : 'Fermé' ?></td>
          <?php endforeach ?>
        </tr></tbody>
      </table>
    </div>
  <?php endif ?>
  <?php if ($c['extra']): ?><div class="rich"><?= $c['extra'] ?></div><?php endif ?>
</div>
