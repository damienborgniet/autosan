<?php
/** @var array $r */
$c = $r['cur']; $p = $r['prev']; $days = $r['days'];
$pct = fn(float $x) => nf($x * 100) . ' %';
// Évolution par rapport à la période précédente de même durée
$delta = function ($now, $before, bool $lowerIsBetter = false) {
    if (!$before) return '';
    $d = ($now - $before) / $before;
    if (abs($d) < 0.005) return '<span class="st-delta">= vs période préc.</span>';
    $good = $lowerIsBetter ? $d < 0 : $d > 0;
    return '<span class="st-delta ' . ($good ? 'up' : 'down') . '">' . ($d > 0 ? '▲ +' : '▼ ') . nf($d * 100) . ' %<span class="sr-only"> par rapport à la période précédente</span></span>';
};
$periods = [7 => '7 jours', 30 => '30 jours', 90 => '3 mois', 365 => '12 mois'];

// Barres : par jour (≤ 90 jours) ou par mois (12 mois)
$bars = [];
$months = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
if ($days > 90) {
    foreach ($r['series'] as $s) {
        $k = substr($s['day'], 0, 7);
        $bars[$k] ??= ['label' => $months[(int)substr($k, 5, 2) - 1] . ' ' . substr($k, 0, 4), 'short' => $months[(int)substr($k, 5, 2) - 1], 'visits' => 0, 'views' => 0];
        $bars[$k]['visits'] += $s['visits']; $bars[$k]['views'] += $s['views'];
    }
    $bars = array_values($bars);
} else {
    foreach ($r['series'] as $s) {
        $t = strtotime($s['day']);
        $bars[] = ['label' => date('j', $t) . ' ' . $months[(int)date('n', $t) - 1] . ' ' . date('Y', $t), 'short' => date('j/n', $t), 'visits' => $s['visits'], 'views' => $s['views']];
    }
}
$max = max(1, ...array_column($bars, 'visits'));
// Graduation « ronde » de l'axe
$step = 10 ** max(0, (int)floor(log10($max)));
foreach ([1, 2, 5, 10] as $m) if ($max / ($step * $m) <= 4) { $step *= $m; break; }
$top = (int)(ceil($max / $step) * $step);
$W = 760; $H = 220; $padL = 34; $padB = 26; $padT = 8;
$n = count($bars); $slot = ($W - $padL) / $n; $bw = max(2, min(28, $slot - 2));
$labelEvery = (int)ceil($n / 12);
$totalSrc = max(1, array_sum(array_column($r['sources'], 'visits')));
$totalDev = max(1, array_sum(array_column($r['devices'], 'visits')));
?>
<header class="adm-head">
  <h1>Statistiques</h1>
  <nav class="st-periods" aria-label="Période">
    <?php foreach ($periods as $d => $l): ?>
      <a href="?periode=<?= $d ?>"<?= $d === $days ? ' aria-current="page"' : '' ?>><?= $l ?></a>
    <?php endforeach ?>
  </nav>
</header>

<?php if (!$c['views']): ?>
  <section class="adm-panel"><p class="adm-muted" style="margin:0">Aucune visite enregistrée sur cette période pour l'instant. Les statistiques se remplissent dès les premières visites (vos propres visites, connecté à l'administration, ne sont pas comptées).</p></section>
<?php else: ?>

<div class="st-kpis">
  <div class="st-kpi"><span>Visites</span><strong><?= nf($c['visits']) ?></strong><?= $delta($c['visits'], $p['visits']) ?></div>
  <div class="st-kpi"><span>Visiteurs uniques<sup><a href="#st-notes" aria-label="Voir la note sur les visiteurs uniques">1</a></sup></span><strong><?= nf($c['visitors']) ?></strong><?= $delta($c['visitors'], $p['visitors']) ?></div>
  <div class="st-kpi"><span>Pages vues</span><strong><?= nf($c['views']) ?></strong><?= $delta($c['views'], $p['views']) ?></div>
  <div class="st-kpi"><span>Durée moyenne d'une visite</span><strong><?= e(fmt_duration($c['avg_visit'])) ?></strong><?= $delta($c['avg_visit'], $p['avg_visit']) ?></div>
  <div class="st-kpi"><span>Pages par visite</span><strong><?= nf($c['pages_per_visit'], 1) ?></strong><?= $delta($c['pages_per_visit'], $p['pages_per_visit']) ?></div>
  <div class="st-kpi"><span>Visites d'une seule page</span><strong><?= $pct($c['bounce']) ?></strong><?= $delta($c['bounce'], $p['bounce'], true) ?></div>
  <div class="st-kpi"><span>Visites par visiteur</span><strong><?= nf($c['visits_per_visitor'], 1) ?></strong><small class="adm-muted">fréquence sur la journée</small></div>
  <div class="st-kpi"><span>Visiteurs qui reviennent<sup><a href="#st-notes" aria-label="Voir la note sur les visiteurs qui reviennent">2</a></sup></span><strong><?= $c['returning'] === null ? '—' : $pct($c['returning']) ?></strong><small class="adm-muted"><?= $c['consented'] ? 'sur ' . nf($c['consented']) . ($c['consented'] > 1 ? ' visites' : ' visite') . ' avec cookies acceptés' : 'aucune visite avec cookies acceptés' ?></small></div>
</div>

<section class="adm-panel">
  <h2>Visites <?= $days > 90 ? 'par mois' : 'par jour' ?></h2>
  <figure class="st-chart">
    <svg viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-labelledby="st-chart-title">
      <title id="st-chart-title">Nombre de visites <?= $days > 90 ? 'par mois' : 'par jour' ?> sur <?= e($periods[$days]) ?> (détail dans le tableau qui suit)</title>
      <?php for ($v = 0; $v <= $top; $v += $step): $y = $padT + ($H - $padB - $padT) * (1 - $v / $top); ?>
        <line x1="<?= $padL ?>" x2="<?= $W ?>" y1="<?= $y ?>" y2="<?= $y ?>" class="st-grid"/>
        <text x="<?= $padL - 6 ?>" y="<?= $y + 4 ?>" class="st-axis" text-anchor="end"><?= $v ?></text>
      <?php endfor ?>
      <?php foreach ($bars as $i => $b): $h = ($H - $padB - $padT) * $b['visits'] / $top; $x = $padL + $i * $slot + ($slot - $bw) / 2; ?>
        <g class="st-bar">
          <rect x="<?= $padL + $i * $slot ?>" y="<?= $padT ?>" width="<?= $slot ?>" height="<?= $H - $padB - $padT ?>" class="st-hit"/>
          <?php if ($h > 0): ?><path d="M<?= $x ?> <?= $H - $padB ?>V<?= $H - $padB - $h + min(4, $h) ?>q0 -<?= min(4, $h) ?> <?= min(4, $bw / 2) ?> -<?= min(4, $h) ?>H<?= $x + $bw - min(4, $bw / 2) ?>q<?= min(4, $bw / 2) ?> 0 <?= min(4, $bw / 2) ?> <?= min(4, $h) ?>V<?= $H - $padB ?>Z"/><?php endif ?>
          <title><?= e($b['label']) ?> : <?= nf($b['visits']) ?> visite<?= $b['visits'] > 1 ? 's' : '' ?>, <?= nf($b['views']) ?> page<?= $b['views'] > 1 ? 's' : '' ?> vue<?= $b['views'] > 1 ? 's' : '' ?></title>
          <?php if ($i % $labelEvery === 0): ?><text x="<?= $x + $bw / 2 ?>" y="<?= $H - 8 ?>" class="st-axis" text-anchor="middle"><?= e($b['short']) ?></text><?php endif ?>
        </g>
      <?php endforeach ?>
      <line x1="<?= $padL ?>" x2="<?= $W ?>" y1="<?= $H - $padB ?>" y2="<?= $H - $padB ?>" class="st-base"/>
    </svg>
  </figure>
  <details class="adm-details">
    <summary>Voir les chiffres sous forme de tableau</summary>
    <div class="st-table-wrap" tabindex="0" role="region" aria-label="Visites par période">
      <table class="st-table"><thead><tr><th scope="col"><?= $days > 90 ? 'Mois' : 'Jour' ?></th><th scope="col" class="num">Visites</th><th scope="col" class="num">Pages vues</th></tr></thead>
        <tbody><?php foreach (array_reverse($bars) as $b): ?><tr><td><?= e($b['label']) ?></td><td class="num"><?= nf($b['visits']) ?></td><td class="num"><?= nf($b['views']) ?></td></tr><?php endforeach ?></tbody></table>
    </div>
  </details>
</section>

<section class="adm-panel">
  <h2>Pages les plus consultées</h2>
  <div class="st-table-wrap" tabindex="0" role="region" aria-label="Pages les plus consultées">
    <table class="st-table">
      <thead><tr><th scope="col">Page</th><th scope="col" class="num">Vues</th><th scope="col" class="num">Visiteurs</th><th scope="col" class="num">Temps moyen sur la page</th></tr></thead>
      <tbody>
        <?php $maxV = max(1, (int)($r['pages'][0]['views'] ?? 1)); foreach ($r['pages'] as $pg): ?>
          <tr>
            <td><a href="<?= e($pg['path']) ?>" target="_blank" rel="noopener"><?= e(stats_page_label($pg['path'])) ?></a>
              <span class="st-meter" aria-hidden="true"><i style="width:<?= round(100 * $pg['views'] / $maxV) ?>%"></i></span></td>
            <td class="num"><?= nf((int)$pg['views']) ?></td>
            <td class="num"><?= nf((int)$pg['visitors']) ?></td>
            <td class="num"><?= $pg['avg_time'] !== null ? e(fmt_duration((int)round((float)$pg['avg_time']))) : '—' ?></td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
</section>

<div class="adm-two-cols">
  <section class="adm-panel">
    <h2>D'où viennent les visiteurs</h2>
    <ul class="st-list">
      <?php foreach ($r['sources'] as $s): ?>
        <li><span><?= $s['src'] === '' ? 'Accès direct, favoris ou application' : e($s['src']) ?></span><b><?= nf((int)$s['visits']) ?> <small class="adm-muted">(<?= nf(100 * $s['visits'] / $totalSrc) ?> %)</small></b>
          <span class="st-meter" aria-hidden="true"><i style="width:<?= round(100 * $s['visits'] / $totalSrc) ?>%"></i></span></li>
      <?php endforeach ?>
    </ul>
  </section>
  <section class="adm-panel">
    <h2>Appareils</h2>
    <ul class="st-list">
      <?php foreach ($r['devices'] as $d): ?>
        <li><span><?= e(ucfirst($d['device'])) ?></span><b><?= nf((int)$d['visits']) ?> <small class="adm-muted">(<?= nf(100 * $d['visits'] / $totalDev) ?> %)</small></b>
          <span class="st-meter" aria-hidden="true"><i style="width:<?= round(100 * $d['visits'] / $totalDev) ?>%"></i></span></li>
      <?php endforeach ?>
    </ul>
  </section>
</div>
<?php
$names = geo_json('names') + ['countries' => [], 'regions' => []];
$zoneList = function (array $visits, array $labels) {
    $total = max(1, array_sum($visits));
    echo '<ul class="st-list">';
    foreach (array_slice($visits, 0, 8, true) as $code => $n) {
        echo '<li><span>' . e($labels[$code] ?? $code) . '</span><b>' . nf((int)$n) . ' <small class="adm-muted">(' . nf(100 * $n / $total) . ' %)</small></b>'
            . '<span class="st-meter" aria-hidden="true"><i style="width:' . round(100 * $n / $total) . '%"></i></span></li>';
    }
    echo '</ul>';
    if (!$visits) echo '<p class="adm-muted">Pas encore de visite localisée sur cette période.</p>';
};
?>
<section class="adm-panel">
  <h2>Visiteurs dans le monde</h2>
  <div class="st-geo">
    <?= geo_map('world', $r['countries'], $names['countries'], 'Carte du monde des visites par pays (chiffres dans la liste)') ?>
    <?php $zoneList($r['countries'], $names['countries']) ?>
  </div>
</section>

<section class="adm-panel">
  <h2>Belgique et pays voisins</h2>
  <div class="st-geo">
    <?= geo_map('near', $r['regions'], $names['regions'], 'Carte de la Belgique et des pays voisins, visites par province ou région (chiffres dans la liste)') ?>
    <?php $zoneList($r['regions'], $names['regions']) ?>
  </div>
  <p class="adm-muted">Seuls les visiteurs qui ont cliqué « Accepter » sont localisés. Position approximative, déduite de l'adresse IP (moins précise sur mobile ou avec un VPN). Données de géolocalisation : <a href="https://db-ip.com" target="_blank" rel="noopener">IP Geolocation by DB-IP</a>.</p>
</section>
<?php endif ?>

<section class="adm-panel st-notes" id="st-notes">
  <h2>Comment ces chiffres sont mesurés</h2>
  <ol>
    <li><strong>Visiteurs uniques</strong> : comptés par jour. Pour protéger la vie privée, un même visiteur n'est pas reconnu d'un jour à l'autre ; sur une période, une personne venue trois jours différents compte donc trois fois.</li>
    <li><strong>Visiteurs qui reviennent</strong> : mesuré uniquement chez les visiteurs qui ont cliqué « Accepter » dans le bandeau cookies (le navigateur retient alors la date de leur dernière visite). Les autres ne sont pas comptés dans ce pourcentage.</li>
  </ol>
  <p class="adm-muted">Mesure sans cookie et sans service extérieur : aucune adresse IP n'est enregistrée dans les statistiques (seuls le pays et la province ou région en sont déduits), les données restent sur votre hébergement et sont effacées au bout de 13 mois. Les visiteurs dont le navigateur demande à ne pas être suivi (« Do Not Track » ou « Global Privacy Control ») et vos propres visites quand vous êtes connecté ne sont pas comptés. Une visite se termine après 30 minutes d'inactivité.</p>
</section>
