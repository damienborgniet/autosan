<?php
/**
 * Fabrique les données de localisation des statistiques (app/geo/).
 *
 *   php -d memory_limit=1G scripts/build-geo.php <dossier>
 *
 * Le dossier contient les fichiers téléchargés :
 *   dbip-city-lite-AAAA-MM.csv.gz             https://db-ip.com/db/download/ip-to-city-lite (CC BY 4.0)
 *   ne_50m_admin_0_countries.geojson          https://github.com/nvkelso/natural-earth-vector (domaine public)
 *   ne_10m_admin_1_states_provinces.geojson   idem
 *
 * On ne garde que le pays, et la province ou région pour la Belgique et ses voisins.
 */
declare(strict_types=1);

$in = rtrim($argv[1] ?? '', '/\\');
$out = __DIR__ . '/../app/geo';
$csv = glob("$in/dbip-city-lite-*.csv.gz")[0] ?? null;
if (!$csv) { fwrite(STDERR, "Usage : php scripts/build-geo.php <dossier des fichiers téléchargés>\n"); exit(1); }
if (!is_dir($out)) mkdir($out, 0755, true);

const AROUND = ['BE', 'NL', 'LU', 'DE', 'FR'];
const FR_REGIONS = [
    'Auvergne-Rhône-Alpes' => 'ARA', 'Bourgogne-Franche-Comté' => 'BFC', 'Bretagne' => 'BRE', 'Centre-Val de Loire' => 'CVL',
    'Corse' => 'COR', 'Grand Est' => 'GES', 'Hauts-de-France' => 'HDF', 'Île-de-France' => 'IDF', 'Normandie' => 'NOR',
    'Nouvelle-Aquitaine' => 'NAQ', 'Occitanie' => 'OCC', 'Pays de la Loire' => 'PDL', "Provence-Alpes-Côte-d'Azur" => 'PAC',
];
const NAMES = [
    'BE-VWV' => 'Flandre-Occidentale', 'BE-VOV' => 'Flandre-Orientale', 'BE-VAN' => 'Anvers', 'BE-VLI' => 'Limbourg (BE)',
    'BE-VBR' => 'Brabant flamand', 'BE-WBR' => 'Brabant wallon', 'BE-BRU' => 'Bruxelles', 'BE-WHT' => 'Hainaut',
    'BE-WNA' => 'Namur', 'BE-WLG' => 'Liège', 'BE-WLX' => 'Luxembourg (BE)',
    'LU-L' => 'Luxembourg (ville et sud)', 'LU-D' => 'Diekirch', 'LU-G' => 'Grevenmacher',
];

/* ---------------- Géométries ---------------- */

function features(string $file): array
{
    return json_decode((string)file_get_contents($file), true)['features'];
}

/** Liste des anneaux (contours) d'une géométrie GeoJSON. */
function rings(array $g): array
{
    $polys = $g['type'] === 'Polygon' ? [$g['coordinates']] : $g['coordinates'];
    return array_merge(...$polys);
}

$areas = []; // code => [anneaux]
foreach (features("$in/ne_10m_admin_1_states_provinces.geojson") as $f) {
    $p = $f['properties'];
    $cc = $p['iso_a2'];
    if (!in_array($cc, AROUND, true)) continue;
    if ($cc === 'FR') {
        $short = FR_REGIONS[$p['region'] ?? ''] ?? null;
        if (!$short) continue; // outre-mer : compté au niveau du pays
        $code = "FR-$short";
        $names[$code] = $p['region'];
    } else {
        $code = $p['iso_3166_2'];
        if (str_starts_with($code, 'NL-BQ')) continue;
        $names[$code] = NAMES[$code] ?? $p['name'];
    }
    foreach (rings($f['geometry']) as $r) $areas[$code][] = $r;
}

$boxes = [];
foreach ($areas as $code => $list) {
    foreach ($list as $r) {
        $x = array_column($r, 0); $y = array_column($r, 1);
        $boxes[substr($code, 0, 2)][] = [min($x), max($x), min($y), max($y), $code, $r];
    }
}

/** Province ou région qui contient le point, ou '' (test pair/impair). */
function locate(array $boxes, string $cc, float $lon, float $lat): string
{
    foreach ($boxes[$cc] ?? [] as [$x0, $x1, $y0, $y1, $code, $r]) {
        if ($lon < $x0 || $lon > $x1 || $lat < $y0 || $lat > $y1) continue;
        $in = false;
        for ($i = 0, $n = count($r), $j = $n - 1; $i < $n; $j = $i++) {
            [$xi, $yi] = $r[$i]; [$xj, $yj] = $r[$j];
            if (($yi > $lat) !== ($yj > $lat) && $lon < ($xj - $xi) * ($lat - $yi) / ($yj - $yi) + $xi) $in = !$in;
        }
        if ($in) return $code;
    }
    return '';
}

/* ---------------- Plages d'adresses IP ---------------- */

/** Fichier trié d'enregistrements « début de plage + numéro de zone », lu ensuite par recherche dichotomique. */
final class Ranges
{
    private $h;
    private string $key = '';
    private int $code = 0;
    private int $written = -1;
    private string $next = '';
    public int $count = 0;

    public function __construct(string $file, private int $len) { $this->h = fopen($file, 'wb'); }

    public function add(string $start, string $end, int $code): void
    {
        if ($this->next !== '' && $start > $this->next) $this->push($this->next, 0); // trou : inconnu
        $this->push($start, $code);
        $n = self::after($end);
        if ($n > $this->next) $this->next = $n;
    }

    private function push(string $key, int $code): void
    {
        if ($key !== $this->key) $this->flush();
        $this->key = $key;
        $this->code = $code;
    }

    private function flush(): void
    {
        if ($this->key === '' || $this->code === $this->written) return;
        fwrite($this->h, $this->key . pack('n', $this->code));
        $this->written = $this->code;
        $this->count++;
    }

    private static function after(string $k): string
    {
        for ($i = strlen($k) - 1; $i >= 0; $i--) {
            if ($k[$i] !== "\xff") { $k[$i] = chr(ord($k[$i]) + 1); return $k; }
            $k[$i] = "\0";
        }
        return str_repeat("\xff", strlen($k));
    }

    public function close(): void { $this->flush(); fclose($this->h); }
}

$v4 = new Ranges("$out/ip4.bin", 4);
$v6 = new Ranges("$out/ip6.bin", 8); // IPv6 : les 64 premiers bits suffisent
$codes = ['' => 0];
$cache = [];
$h = gzopen($csv, 'rb');
while (($row = fgetcsv($h, null, ',', '"', '')) !== false) {
    if (count($row) < 8) continue;
    [$a, $b, , $cc, , $city, $lat, $lon] = $row;
    $zone = preg_match('/^[A-Z]{2}$/', $cc) && $cc !== 'ZZ' ? $cc : '';
    if ($city !== '' && in_array($zone, AROUND, true)) {
        $region = $cache["$zone$lat,$lon"] ??= locate($boxes, $zone, (float)$lon, (float)$lat);
        if ($region !== '') $zone = $region;
    }
    $n = $codes[$zone] ??= count($codes);
    $s = inet_pton($a); $e = inet_pton($b);
    if (strlen($s) === 4) $v4->add($s, $e, $n);
    else $v6->add(substr($s, 0, 8), substr($e, 0, 8), $n);
}
gzclose($h);
$v4->close();
$v6->close();
file_put_contents("$out/zones.json", json_encode(array_keys($codes)));

/* ---------------- Cartes (tracés SVG) ---------------- */

/** Simplification de Douglas-Peucker. */
function simplify(array $pts, float $tol): array
{
    $n = count($pts);
    if ($n < 3) return $pts;
    $keep = [0 => true, $n - 1 => true];
    $stack = [[0, $n - 1]];
    while ($stack) {
        [$a, $b] = array_pop($stack);
        [$ax, $ay] = $pts[$a]; $dx = $pts[$b][0] - $ax; $dy = $pts[$b][1] - $ay;
        $len = hypot($dx, $dy);
        $max = 0; $far = 0;
        for ($i = $a + 1; $i < $b; $i++) {
            $px = $pts[$i][0] - $ax; $py = $pts[$i][1] - $ay;
            $d = $len > 0 ? abs($dx * $py - $dy * $px) / $len : hypot($px, $py);
            if ($d > $max) { $max = $d; $far = $i; }
        }
        if ($max > $tol) { $keep[$far] = true; $stack[] = [$a, $far]; $stack[] = [$far, $b]; }
    }
    ksort($keep);
    return array_map(fn($i) => $pts[$i], array_keys($keep));
}

function path(array $rings, callable $proj, float $tol, array $view): string
{
    $d = '';
    foreach ($rings as $r) {
        $pts = array_map($proj, $r);
        $x = array_column($pts, 0); $y = array_column($pts, 1);
        if (max($x) < 0 || min($x) > $view[0] || max($y) < 0 || min($y) > $view[1]) continue; // hors cadre
        if (max($x) - min($x) < $tol * 2 && max($y) - min($y) < $tol * 2) continue;           // îlot invisible
        $pts = simplify($pts, $tol);
        if (count($pts) < 3) continue;
        $d .= 'M' . implode('L', array_map(fn($p) => round($p[0], 1) . ' ' . round($p[1], 1), $pts)) . 'Z';
    }
    return $d;
}

/** Contour d'une région faite de plusieurs départements : les segments partagés disparaissent. */
function outline(array $rings): array
{
    $seen = [];
    foreach ($rings as $r) {
        for ($i = 1; $i < count($r); $i++) {
            $a = implode(',', $r[$i - 1]); $b = implode(',', $r[$i]);
            $k = $a < $b ? "$a|$b" : "$b|$a";
            $seen[$k] = isset($seen[$k]) ? false : [$r[$i - 1], $r[$i]];
        }
    }
    $lines = [];
    $cur = [];
    foreach (array_filter($seen) as [$a, $b]) {
        if ($cur && end($cur) === $a) { $cur[] = $b; continue; }
        if ($cur) $lines[] = $cur;
        $cur = [$a, $b];
    }
    if ($cur) $lines[] = $cur;
    return $lines;
}

$countries = [];
foreach (features("$in/ne_50m_admin_0_countries.geojson") as $f) {
    $p = $f['properties'];
    $cc = $p['ISO_A2_EH'];
    if ($cc === 'AQ') continue;
    $key = preg_match('/^[A-Z]{2}$/', $cc) ? $cc : '_' . count($countries);
    $countries[$key] ??= ['name' => $p['NAME_FR'] ?: $p['NAME'], 'rings' => []];
    foreach (rings($f['geometry']) as $r) $countries[$key]['rings'][] = $r;
}

// Monde : projection équirectangulaire, de 58° sud à 84° nord
$world = [1000, 394];
$pw = fn(array $c) => [($c[0] + 180) / 360 * 1000, (84 - $c[1]) / 360 * 1000];
// Belgique et voisins : longitudes resserrées selon la latitude
$k = cos(deg2rad(50.6));
[$w, $e, $s, $n] = [-1.2, 10.2, 47.4, 53.9];
$scale = 800 / (($e - $w) * $k);
$near = [800, (int)round(($n - $s) * $scale)];
$pn = fn(array $c) => [($c[0] - $w) * $k * $scale, ($n - $c[1]) * $scale];

$maps = ['world' => ['size' => $world, 'shapes' => []], 'near' => ['size' => $near, 'shapes' => [], 'background' => '', 'borders' => '']];
$countryNames = [];
foreach ($countries as $code => $c) {
    if ($code[0] !== '_') $countryNames[$code] = $c['name'];
    $d = path($c['rings'], $pw, 0.6, $world);
    if ($d !== '') $maps['world']['shapes'][] = [$code, $d];
    if (!in_array($code, AROUND, true)) $maps['near']['background'] .= path($c['rings'], $pn, 0.8, $near);
    else $maps['near']['borders'] .= path($c['rings'], $pn, 0.8, $near);
}
foreach ($areas as $code => $list) {
    $d = path($list, $pn, 0.6, $near);
    if ($d === '') continue;
    $line = $d;
    if (str_starts_with($code, 'FR-')) {
        $line = '';
        foreach (outline($list) as $l) $line .= 'M' . implode('L', array_map(function ($c) use ($pn) { $p = $pn($c); return round($p[0], 1) . ' ' . round($p[1], 1); }, simplify($l, 0.01)));
    }
    $maps['near']['shapes'][] = [$code, $d, $line];
}

asort($names);
file_put_contents("$out/maps.json", json_encode($maps, JSON_UNESCAPED_UNICODE));
file_put_contents("$out/names.json", json_encode(['countries' => $countryNames, 'regions' => $names], JSON_UNESCAPED_UNICODE));
printf("IPv4 : %d plages, IPv6 : %d plages, %d zones\n", $v4->count, $v6->count, count($codes));
