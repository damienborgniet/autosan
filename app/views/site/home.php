<?php
/** @var array $c @var array $cars @var array $media */
$s = get_settings();
$bg = fn($id) => isset($media[$id]) ? ' style="background-image:url(' . e(media_url($id)) . ')"' : '';
$link = fn($u, $fallback) => e($u ?: $fallback);
// Fond du bandeau : le temporaire pendant sa période, sinon l'habituel
$hero = current_banner($c['hero'], date('Y-m-d'));
$url = fn($id) => isset($media[$id]) ? media_url($id) : '';
$animated = require __DIR__ . '/icons.php';
$video = $hero['type'] === 'video' && $hero['video'] && is_file(video_dir() . '/' . $hero['video']) ? $hero['video'] : '';
// Image affichée tant que la vidéo n'est pas chargée : celle choisie, sinon sa première image
$poster = $video ? ($url($hero['poster']) ?: video_poster_url($video) ?: $url($hero['image'])) : $url($hero['image']);
?>
<section class="home-hero"<?= $poster ? ' style="background-image:url(' . e($poster) . ')"' : '' ?>>
  <?php if ($video): ?>
    <video class="home-hero-video" autoplay muted loop playsinline disablepictureinpicture disableremoteplayback preload="auto" aria-hidden="true" tabindex="-1"<?= $poster ? ' poster="' . e($poster) . '"' : '' ?>>
      <source src="<?= e(video_url($video)) ?>" type="video/mp4">
    </video>
  <?php endif ?>
  <div class="home-hero-overlay"></div>
  <div class="home-hero-content">
    <h1><?= e($c['hero']['title']) ?></h1>
    <span class="divider divider-wide"></span>
    <?php if ($c['hero']['subtitle']): ?><p><?= e($c['hero']['subtitle']) ?></p><?php endif ?>
    <?php if ($c['hero']['buttonLabel']): ?><a href="<?= $link($c['hero']['buttonUrl'], '/services-2/') ?>" class="btn"><?= e($c['hero']['buttonLabel']) ?></a><?php endif ?>
  </div>
</section>

<section class="split split-intro">
  <div class="split-media"><?= img_tag($media[$c['intro']['image']] ?? null, ['sizes' => '(max-width: 767px) 100vw, 50vw', 'alt' => $c['intro']['title']]) ?></div>
  <div class="split-text">
    <h2 class="section-title"><?= e($c['intro']['title']) ?></h2>
    <span class="divider"></span>
    <div class="rich"><?= $c['intro']['text'] ?></div>
  </div>
</section>

<section class="expertise">
  <div class="container">
    <h2 class="section-title section-title-lg"><?= e($c['expertise']['title']) ?></h2>
    <span class="divider"></span>
    <div class="expertise-grid">
      <?php foreach ($c['expertise']['items'] as $it): ?>
        <div class="expertise-item">
          <?= $animated[$it['icon']] ?? img_tag($media[$it['icon']] ?? null, ['small' => true, 'alt' => '']) ?>
          <h3><?= e($it['title']) ?></h3>
          <p><?= e($it['text']) ?></p>
        </div>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="split split-history">
  <div class="split-text">
    <h2 class="section-title"><?= e($c['history']['title']) ?></h2>
    <span class="divider"></span>
    <div class="rich"><?= $c['history']['text'] ?></div>
  </div>
  <div class="split-media">
    <div class="fade-carousel" data-interval="4500">
      <?php $k = 0; foreach ($c['history']['images'] as $id): if (!isset($media[$id])) continue; $m = $media[$id]; ?>
        <img src="<?= e(media_url($id)) ?>" srcset="<?= e(media_srcset($id, (int)$m['width'])) ?>" sizes="(max-width: 767px) 100vw, 50vw" width="<?= (int)$m['width'] ?>" height="<?= (int)$m['height'] ?>" alt="<?= e($m['alt']) ?>"<?= $k++ === 0 ? ' class="active"' : ' aria-hidden="true"' ?> loading="lazy" decoding="async">
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="cta-band">
  <div class="container cta-inner">
    <p><?= e($c['cta']['text']) ?></p>
    <?php if ($c['cta']['buttonLabel']): ?><a href="<?= $link($c['cta']['buttonUrl'], '/contactez-nous/') ?>" class="btn btn-outline"><?= e($c['cta']['buttonLabel']) ?></a><?php endif ?>
  </div>
</section>

<section class="home-stock">
  <div class="container">
    <h2 class="section-title section-title-lg"><?= e($c['stock']['title']) ?></h2>
    <span class="divider"></span>
    <div class="home-stock-grid">
      <?php foreach ($cars as $car): $href = '/occasions/' . $car['slug'] . '/'; ?>
        <article class="home-car">
          <a href="<?= e($href) ?>" class="home-car-img" tabindex="-1" aria-hidden="true"><?= img_tag($car['images'][0] ?? null, ['small' => true, 'alt' => car_full_title($car)]) ?></a>
          <h3><a href="<?= e($href) ?>"><?= e(car_full_title($car)) ?></a></h3>
        </article>
      <?php endforeach ?>
    </div>
    <?php if ($c['stock']['buttonLabel']): ?><a href="<?= $link($c['stock']['buttonUrl'], '/occasions/') ?>" class="btn"><?= e($c['stock']['buttonLabel']) ?></a><?php endif ?>
  </div>
</section>

<?php if ($s['social']['facebook'] || $s['social']['instagram']): ?>
<section class="social-band" aria-label="Réseaux sociaux">
  <?php if ($s['social']['facebook']): ?>
    <a href="<?= e($s['social']['facebook']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><svg viewBox="0 0 320 512" aria-hidden="true"><path fill="currentColor" d="M279.14 288l14.22-92.66h-88.91v-60.13c0-25.35 12.42-50.06 52.24-50.06h40.42V6.26S260.43 0 225.36 0c-73.22 0-121.08 44.38-121.08 124.72v70.62H22.89V288h81.39v224h100.17V288z"/></svg></a>
  <?php endif ?>
  <?php if ($s['social']['instagram']): ?>
    <a href="<?= e($s['social']['instagram']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><svg viewBox="0 0 448 512" aria-hidden="true"><path fill="currentColor" d="M224.1 141c-63.6 0-114.9 51.3-114.9 114.9s51.3 114.9 114.9 114.9S339 319.5 339 255.9 287.7 141 224.1 141zm0 189.6c-41.1 0-74.7-33.5-74.7-74.7s33.5-74.7 74.7-74.7 74.7 33.5 74.7 74.7-33.6 74.7-74.7 74.7zm146.4-194.3c0 14.9-12 26.8-26.8 26.8-14.9 0-26.8-12-26.8-26.8s12-26.8 26.8-26.8 26.8 12 26.8 26.8zm76.1 27.2c-1.7-35.9-9.9-67.7-36.2-93.9-26.2-26.2-58-34.4-93.9-36.2-37-2.1-147.9-2.1-184.9 0-35.8 1.7-67.6 9.9-93.9 36.1s-34.4 58-36.2 93.9c-2.1 37-2.1 147.9 0 184.9 1.7 35.9 9.9 67.7 36.2 93.9s58 34.4 93.9 36.2c37 2.1 147.9 2.1 184.9 0 35.9-1.7 67.7-9.9 93.9-36.2 26.2-26.2 34.4-58 36.2-93.9 2.1-37 2.1-147.8 0-184.8zM398.8 388c-7.8 19.6-22.9 34.7-42.6 42.6-29.5 11.7-99.5 9-132.1 9s-102.7 2.6-132.1-9c-19.6-7.8-34.7-22.9-42.6-42.6-11.7-29.5-9-99.5-9-132.1s-2.6-102.7 9-132.1c7.8-19.6 22.9-34.7 42.6-42.6 29.5-11.7 99.5-9 132.1-9s102.7-2.6 132.1 9c19.6 7.8 34.7 22.9 42.6 42.6 11.7 29.5 9 99.5 9 132.1s2.7 102.7-9 132.1z"/></svg></a>
  <?php endif ?>
</section>
<?php endif ?>

<section class="guarantees-band"<?= $bg($c['guarantees']['image']) ?>>
  <div class="guarantees-overlay"></div>
  <div class="container guarantees-inner">
    <h2><?= e($c['guarantees']['title']) ?></h2>
    <p><?= e($c['guarantees']['text']) ?></p>
    <?php if ($c['guarantees']['buttonLabel']): ?><a href="<?= $link($c['guarantees']['buttonUrl'], '/garanties/') ?>" class="btn"><?= e($c['guarantees']['buttonLabel']) ?></a><?php endif ?>
  </div>
</section>
