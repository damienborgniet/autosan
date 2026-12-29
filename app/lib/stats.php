<?php
declare(strict_types=1);

/**
 * Statistiques de fréquentation, sans cookie et sans outil tiers.
 *
 * Choix de conformité (RGPD + directive ePrivacy, lecture belge de l'APD) :
 * - Mesure de base SANS cookie ni stockage sur l'appareil du visiteur : rien n'est lu ni écrit
 *   dans son navigateur, donc pas de consentement à demander pour ces chiffres.
 * - L'adresse IP n'est jamais enregistrée. Un identifiant de visiteur est calculé par
 *   empreinte (IP + navigateur + sel aléatoire du jour). Le sel change chaque jour et est
 *   effacé après 48 h : on ne peut ni retrouver l'IP ni relier deux journées entre elles.
 * - « Visiteurs qui reviennent » et « fréquence » : uniquement pour les visiteurs qui ont
 *   cliqué « Accepter » dans le bandeau cookies (le navigateur garde alors la date de sa
 *   dernière visite et n'envoie qu'un oui/non, jamais d'identifiant).
 * - Localisation : seuls le pays et, pour la Belgique et ses voisins, la province ou région sont gardés,
 *   et uniquement pour les visiteurs qui ont cliqué « Accepter ».
 * - Pas de transmission à des tiers ; données brutes supprimées après STATS_RETENTION_DAYS.
 * - Les signaux « Do Not Track » et « Global Privacy Control » sont respectés (aucune mesure).
 */

const STATS_RETENTION_DAYS = 395; // ≈ 13 mois
const STATS_VISIT_GAP = 1800;     // 30 min d'inactivité = nouvelle visite
const STATS_MAX_DURATION = 1800;  // temps sur une page plafonné à 30 min

/** L'ancienne phrase « En poursuivant votre navigation… vous acceptez » n'est pas un consentement valable : elle est remplacée. */
function cookie_text(string $text): string
{
    if (!str_starts_with($text, 'En poursuivant votre navigation')) return $text; // texte personnalisé dans l'admin
    return 'Avec votre accord, nous mesurons si vous revenez sur ce site et depuis quel pays ou quelle province vous le visitez (déduit de votre adresse IP, qui n’est pas conservée dans les statistiques). Vous pouvez refuser sans aucune conséquence, et changer d’avis à tout moment en bas de page.';
}

function stats_is_bot(string $ua): bool
{
    return $ua === '' || (bool)preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse|pagespeed|facebookexternalhit|whatsapp|python|curl|wget|monitor|uptime/i', $ua);
}

function stats_device(string $ua): string
{
    if (preg_match('/ipad|tablet|(android(?!.*mobile))/i', $ua)) return 'tablette';
    if (preg_match('/mobi|iphone|android/i', $ua)) return 'mobile';
    return 'ordinateur';
}

/** Sel aléatoire du jour (créé à la demande), puis nettoyage des sels de plus de 48 h. */
function stats_salt(string $day): string
{
    $s = db_val('SELECT salt FROM stats_salt WHERE day = ?', [$day]);
    if ($s) return (string)$s;
    $s = bin2hex(random_bytes(32));
    try {
        db_exec('INSERT INTO stats_salt (day, salt) VALUES (?, ?)', [$day, $s]);
    } catch (PDOException $e) {
        return (string)db_val('SELECT salt FROM stats_salt WHERE day = ?', [$day]); // créé en parallèle
    }
    // Premier passage du jour : ménage (anciens sels, données brutes trop anciennes)
    db_exec('DELETE FROM stats_salt WHERE day < ?', [gmdate('Y-m-d', time() - 2 * 86400)]);
    db_exec('DELETE FROM stats_hits WHERE day < ?', [gmdate('Y-m-d', time() - STATS_RETENTION_DAYS * 86400)]);
    return $s;
}

function stats_clean_path(string $p): string
{
    $p = (string)parse_url($p, PHP_URL_PATH); // sans paramètres d'URL (pas d'e-mails ou jetons dans les stats)
    if ($p === '' || $p[0] !== '/') $p = '/';
    return mb_substr($p, 0, 255);
}

function stats_referrer_host(string $ref): string
{
    $h = strtolower((string)parse_url($ref, PHP_URL_HOST));
    $own = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
    $h = preg_replace('/^(www\.|m\.|l\.|lm\.)/', '', $h);
    if ($h === '' || $h === preg_replace('/^www\./', '', $own)) return '';
    return mb_substr($h, 0, 120);
}

/** Signature d'un identifiant de page vue (pour la mise à jour de la durée). */
function stats_sign(int $id, string $day): string
{
    return $id . '.' . substr(hash_hmac('sha256', (string)$id, stats_salt($day)), 0, 16);
}

/** POST /stats/vue/ — une page vient d'être affichée. */
function stats_collect(): never
{
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    $in = json_decode((string)file_get_contents('php://input', false, null, 0, 4096), true);
    $dnt = ($_SERVER['HTTP_DNT'] ?? '') === '1' || ($_SERVER['HTTP_SEC_GPC'] ?? '') === '1';
    if (!is_array($in) || $dnt || stats_is_bot($ua) || stats_is_admin()) json_response(['ok' => false]);
    // Anti-saturation de la base : 300 pages vues par heure et par adresse IP au maximum
    // Clé hachée avec le sel du jour : l'adresse IP elle-même n'est pas écrite dans la base
    $rl = 'stats:' . hash_hmac('sha256', client_ip(), stats_salt(gmdate('Y-m-d')));
    if (rate_limited($rl, 300, 3600)) json_response(['ok' => false]);
    record_attempt($rl);

    $day = gmdate('Y-m-d');
    $salt = stats_salt($day);
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    $visitor = substr(hash('sha256', $salt . '|' . client_ip() . '|' . $ua . '|' . $host), 0, 16);

    // Même visiteur actif depuis moins de 30 min aujourd'hui : même visite
    $last = db_one('SELECT visit, created_at FROM stats_hits WHERE visitor = ? AND day = ? ORDER BY id DESC LIMIT 1', [$visitor, $day]);
    $visit = ($last && strtotime($last['created_at'] . ' UTC') > time() - STATS_VISIT_GAP)
        ? $last['visit'] : bin2hex(random_bytes(8));

    $ret = $in['ret'] ?? null; // null = pas de consentement : on ne sait pas
    // Seulement avec l'accord du visiteur. « BE-VAN » ou « US » : l'adresse elle-même n'est pas gardée
    $zone = ($in['geo'] ?? 0) === 1 ? geo_zone(client_ip()) : '';
    db_exec('INSERT INTO stats_hits (day, created_at, visitor, visit, path, referrer, device, returning_visitor, duration, country, region) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)', [
        $day, now(), $visitor, $visit, stats_clean_path((string)($in['p'] ?? '/')),
        stats_referrer_host((string)($in['r'] ?? '')), stats_device($ua),
        $ret === null ? null : ((int)$ret ? 1 : 0),
        substr($zone, 0, 2), strlen($zone) > 2 ? $zone : '',
    ]);
    $id = (int)db()->lastInsertId();
    json_response(['ok' => true, 'h' => stats_sign($id, $day)]);
}

/** POST /stats/duree/ — temps passé sur la page (envoyé quand on la quitte ou la masque). */
function stats_duration(): never
{
    $in = json_decode((string)file_get_contents('php://input', false, null, 0, 4096), true);
    if (!is_array($in) || !preg_match('/^(\d+)\.([a-f0-9]{16})$/', (string)($in['h'] ?? ''), $m)) json_response(['ok' => false]);
    $row = db_one('SELECT id, day FROM stats_hits WHERE id = ?', [(int)$m[1]]);
    if (!$row || $row['day'] < gmdate('Y-m-d', time() - 86400) || !hash_equals(stats_sign((int)$row['id'], $row['day']), $m[0])) json_response(['ok' => false]);
    $sec = max(0, min(STATS_MAX_DURATION, (int)round(((int)($in['t'] ?? 0)) / 1000)));
    db_exec('UPDATE stats_hits SET duration = ? WHERE id = ? AND duration < ?', [$sec, $row['id'], $sec]);
    json_response(['ok' => true]);
}

/** Les visites des personnes connectées à l'administration ne sont pas comptées. */
function stats_is_admin(): bool
{
    if (empty($_COOKIE['autosan_admin'])) return false;
    return current_user() !== null;
}

/* ============================ Agrégats pour le tableau de bord ============================ */

function stats_report(int $days): array
{
    $from = gmdate('Y-m-d', time() - ($days - 1) * 86400);
    $prevFrom = gmdate('Y-m-d', time() - (2 * $days - 1) * 86400);
    $cur = stats_kpis($from, null);
    $prev = stats_kpis($prevFrom, $from);

    // Série par jour (jours sans visite inclus)
    $rows = db_all('SELECT day, COUNT(DISTINCT visit) AS visits, COUNT(DISTINCT visitor) AS visitors, COUNT(*) AS views FROM stats_hits WHERE day >= ? GROUP BY day', [$from]);
    $byDay = [];
    foreach ($rows as $r) $byDay[$r['day']] = $r;
    $series = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $d = gmdate('Y-m-d', time() - $i * 86400);
        $series[] = ['day' => $d, 'visits' => (int)($byDay[$d]['visits'] ?? 0), 'visitors' => (int)($byDay[$d]['visitors'] ?? 0), 'views' => (int)($byDay[$d]['views'] ?? 0)];
    }

    $pages = db_all('SELECT path, COUNT(*) AS views, COUNT(DISTINCT visitor) AS visitors,
            AVG(CASE WHEN duration > 0 THEN duration END) AS avg_time
        FROM stats_hits WHERE day >= ? GROUP BY path ORDER BY views DESC LIMIT 12', [$from]);
    // Source = site d'où arrive la 1re page de chaque visite
    $sources = db_all("SELECT referrer AS src, COUNT(*) AS visits FROM stats_hits
        WHERE id IN (SELECT MIN(id) FROM stats_hits WHERE day >= ? GROUP BY visit) GROUP BY referrer ORDER BY visits DESC LIMIT 8", [$from]);
    $devices = db_all('SELECT device, COUNT(DISTINCT visit) AS visits FROM stats_hits WHERE day >= ? GROUP BY device ORDER BY visits DESC', [$from]);

    $countries = array_column(db_all("SELECT country, COUNT(DISTINCT visit) AS visits FROM stats_hits WHERE day >= ? AND country <> '' GROUP BY country ORDER BY visits DESC", [$from]), 'visits', 'country');
    $regions = array_column(db_all("SELECT region, COUNT(DISTINCT visit) AS visits FROM stats_hits WHERE day >= ? AND region <> '' GROUP BY region ORDER BY visits DESC", [$from]), 'visits', 'region');

    return compact('cur', 'prev', 'series', 'pages', 'sources', 'devices', 'countries', 'regions', 'days');
}

function stats_kpis(string $from, ?string $to): array
{
    $w = 'day >= ?' . ($to ? ' AND day < ?' : '');
    $p = $to ? [$from, $to] : [$from];
    $views = (int)db_val("SELECT COUNT(*) FROM stats_hits WHERE $w", $p);
    // Visiteurs uniques : l'identifiant change chaque jour (par conception), donc sur une période
    // une même personne venue deux jours différents compte deux fois (somme des uniques journaliers)
    $visitors = (int)db_val("SELECT COUNT(DISTINCT visitor) FROM stats_hits WHERE $w", $p);
    $v = db_all("SELECT visit, COUNT(*) AS n, MIN(created_at) AS first, MAX(created_at) AS last, MAX(id) AS last_id
        FROM stats_hits WHERE $w GROUP BY visit", $p);
    $visits = count($v);
    $bounces = 0; $totalTime = 0;
    $lastDur = [];
    if ($v) {
        foreach (db_all('SELECT id, duration FROM stats_hits WHERE id IN (' . implode(',', array_map(fn($r) => (int)$r['last_id'], $v)) . ')') as $r) $lastDur[(int)$r['id']] = (int)$r['duration'];
    }
    foreach ($v as $r) {
        if ((int)$r['n'] === 1) $bounces++;
        // Durée de visite = de la 1re à la dernière page vue + temps passé sur la dernière page
        $totalTime += max(0, strtotime($r['last']) - strtotime($r['first'])) + ($lastDur[(int)$r['last_id']] ?? 0);
    }
    $ret = db_one("SELECT SUM(CASE WHEN returning_visitor = 1 THEN 1 ELSE 0 END) AS r, COUNT(*) AS n FROM (
        SELECT visit, MAX(returning_visitor) AS returning_visitor FROM stats_hits WHERE $w AND returning_visitor IS NOT NULL GROUP BY visit) t", $p);
    return [
        'views' => $views,
        'visits' => $visits,
        'visitors' => $visitors,
        'pages_per_visit' => $visits ? $views / $visits : 0,
        'avg_visit' => $visits ? (int)round($totalTime / $visits) : 0,
        'bounce' => $visits ? $bounces / $visits : 0,
        'returning' => (int)($ret['n'] ?? 0) ? (int)$ret['r'] / (int)$ret['n'] : null,
        'consented' => (int)($ret['n'] ?? 0),
        'visits_per_visitor' => $visitors ? $visits / $visitors : 0,
    ];
}

function fmt_duration(int $s): string
{
    if ($s < 60) return $s . ' s';
    return intdiv($s, 60) . ' min ' . str_pad((string)($s % 60), 2, '0', STR_PAD_LEFT) . ' s';
}

/** Libellé lisible pour un chemin (titre de la fiche véhicule si possible). */
function stats_page_label(string $path): string
{
    static $named = [
        '/' => 'Accueil', '/occasions/' => 'Stock occasions', '/reprise-de-voitures/' => 'Reprise de voitures',
        '/services-2/' => 'Services', '/gardiennage-vehicule-2/' => 'Gardiennage véhicule', '/garanties/' => 'Garanties',
        '/contactez-nous/' => 'Contactez-nous', '/mentions-legales/' => 'Mentions légales', '/mes-droits-rgpd/' => 'Mes droits RGPD',
    ];
    if (isset($named[$path])) return $named[$path];
    if (preg_match('#^/occasions/([a-z0-9-]+)/$#', $path, $m)) {
        $c = db_one('SELECT make, model, version FROM cars WHERE slug = ?', [$m[1]]);
        if ($c) return 'Véhicule · ' . trim($c['make'] . ' ' . $c['model'] . ' ' . $c['version']);
    }
    return $path;
}
