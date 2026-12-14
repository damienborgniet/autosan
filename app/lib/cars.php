<?php
declare(strict_types=1);

function car_hydrate(array $rows): array
{
    if (!$rows) return [];
    $ids = array_column($rows, 'id');
    $imgs = [];
    foreach (db_all('SELECT ci.car_id, m.id, m.width, m.height, m.alt FROM car_images ci JOIN media m ON m.id = ci.media_id
                     WHERE ci.car_id IN (' . db_in($ids) . ') ORDER BY ci.position ASC', $ids) as $r) {
        $imgs[$r['car_id']][] = ['id' => $r['id'], 'width' => (int)$r['width'], 'height' => (int)$r['height'], 'alt' => $r['alt']];
    }
    foreach ($rows as &$r) {
        $r['images'] = $imgs[$r['id']] ?? [];
        foreach (['price', 'mileage', 'power_kw', 'co2', 'previous_owners', 'doors', 'seats'] as $k) {
            $r[$k] = $r[$k] === null ? null : (int)$r[$k];
        }
        $r['featured'] = (int)$r['featured'];
        $r['sort_order'] = (int)$r['sort_order'];
    }
    return $rows;
}

function list_public_cars(): array
{
    // Les véhicules vendus restent dans le stock, après les véhicules disponibles, avec la mention VENDU à la place du prix.
    return car_hydrate(db_all("SELECT * FROM cars WHERE status IN ('published','sold') ORDER BY CASE status WHEN 'sold' THEN 1 ELSE 0 END ASC, sort_order ASC, created_at DESC"));
}

function list_home_cars(int $count): array
{
    return car_hydrate(db_all("SELECT * FROM cars WHERE status = 'published' ORDER BY featured DESC, sort_order ASC, created_at DESC LIMIT " . max(1, $count ?: 3)));
}

function get_public_car(string $slug): ?array
{
    $r = db_one("SELECT * FROM cars WHERE slug = ? AND status IN ('published','sold')", [$slug]);
    return $r ? car_hydrate([$r])[0] : null;
}

function get_car(string $id): ?array
{
    $r = db_one('SELECT * FROM cars WHERE id = ?', [$id]);
    return $r ? car_hydrate([$r])[0] : null;
}

function list_all_cars(): array
{
    return car_hydrate(db_all("SELECT * FROM cars ORDER BY CASE status WHEN 'disabled' THEN 0 WHEN 'published' THEN 1 WHEN 'draft' THEN 2 WHEN 'invisible' THEN 3 ELSE 4 END, sort_order ASC, created_at DESC"));
}

function car_slug_by_legacy(string $legacy): ?string
{
    $v = db_val('SELECT slug FROM cars WHERE legacy_id = ? OR id = ?', [$legacy, $legacy]);
    return $v ? (string)$v : null;
}

/* ---------------- Formatage (identique au site d'origine) ---------------- */

function car_title(array $c): string
{
    return trim($c['make'] . ' ' . $c['model']);
}

function car_full_title(array $c): string
{
    return trim($c['make'] . ' ' . $c['model'] . ' ' . $c['version']);
}

function format_price(?int $p): string
{
    return $p === null ? 'Prix sur demande' : nf($p) . ' €';
}

function horse_power(?int $kw): ?int
{
    return $kw === null ? null : (int)round($kw * 1.35962);
}

function car_specs(array $c): array
{
    $specs = [
        ['Kilométrage', $c['mileage'] === null ? '-' : nf($c['mileage']) . ' km'],
        ['Année', $c['first_registration'] ?: '-'],
        ['Carburant', $c['fuel'] ?: '-'],
        ['Puissance', $c['power_kw'] === null ? '-' : $c['power_kw'] . ' kW (' . horse_power($c['power_kw']) . ' Ch)'],
        ['Consommation', $c['consumption'] !== '' ? $c['consumption'] . ' l/100 km (mixte)' : '- (l/100 km)'],
        ['Emissions de CO₂', $c['co2'] === null ? '- (g/km)' : $c['co2'] . ' g/km (mixte)'],
        ['Transmission', $c['transmission'] ?: '-'],
        ['Type', $c['vehicle_type'] ?: '-'],
        ['Première mise en circulation', $c['first_registration'] ?: '-'],
        ['Historique', $c['previous_owners'] === null ? '- (Propriétaires préc.)' : $c['previous_owners'] . ' ' . ($c['previous_owners'] > 1 ? 'Propriétaires' : 'Propriétaire') . ' préc.'],
    ];
    if ($c['body_type']) $specs[] = ['Carrosserie', $c['body_type']];
    if ($c['color']) $specs[] = ['Couleur', $c['color']];
    if ($c['doors']) $specs[] = ['Portes', (string)$c['doors']];
    if ($c['seats']) $specs[] = ['Places', (string)$c['seats']];
    return $specs;
}

function car_summary(array $c): string
{
    return implode(' · ', array_filter([
        $c['first_registration'],
        $c['mileage'] !== null ? nf($c['mileage']) . ' km' : '',
        $c['fuel'],
        $c['transmission'],
    ]));
}

function slugify(string $s): string
{
    $s = transliterator_transliterate_safe($s);
    $s = strtolower($s);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
    return substr(trim($s, '-'), 0, 90);
}

function transliterator_transliterate_safe(string $s): string
{
    if (function_exists('transliterator_transliterate')) {
        $r = transliterator_transliterate('Any-Latin; Latin-ASCII', $s);
        if ($r !== false) return $r;
    }
    $map = ['à'=>'a','â'=>'a','ä'=>'a','á'=>'a','ã'=>'a','å'=>'a','ç'=>'c','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','í'=>'i','ì'=>'i','î'=>'i','ï'=>'i','ñ'=>'n','ó'=>'o','ò'=>'o','ô'=>'o','ö'=>'o','õ'=>'o','ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ý'=>'y','ÿ'=>'y','œ'=>'oe','æ'=>'ae','ß'=>'ss'];
    return strtr(mb_strtolower($s), $map);
}

function unique_slug(string $base, string $excludeId = ''): string
{
    $root = slugify($base) ?: 'vehicule';
    $slug = $root;
    $i = 2;
    while (db_val('SELECT COUNT(*) FROM cars WHERE slug = ? AND id != ?', [$slug, $excludeId])) $slug = $root . '-' . $i++;
    return $slug;
}

/** Description automatique pour Google */
function car_meta_description(array $c): string
{
    $facts = implode(', ', array_filter([
        $c['first_registration'],
        $c['mileage'] !== null ? nf($c['mileage']) . ' km' : '',
        $c['fuel'],
        $c['transmission'],
        $c['price'] !== null ? format_price($c['price']) : '',
    ]));
    $intro = mb_substr(plain_text($c['description']), 0, 120);
    return mb_substr(car_full_title($c) . " d'occasion à Braine-l'Alleud : $facts." . ($intro ? " $intro" : ''), 0, 160);
}


/* ---------------- Filtres et tri de la liste publique ---------------- */

const CAR_PRICE_STEPS = [5000, 10000, 15000, 20000, 25000, 30000, 40000, 50000, 75000, 100000];
const CAR_SORTS = [
    '' => 'Sélection du garage',
    'recent' => 'Dernières annonces',
    'prix-asc' => 'Prix croissant',
    'prix-desc' => 'Prix décroissant',
    'annee-desc' => 'Année : plus récente',
    'annee-asc' => 'Année : plus ancienne',
];

/** Clé de tri de l'année de mise en circulation (« 05/2014 » → 201405). */
function car_year_key(array $c): int
{
    return preg_match('#^(\d{1,2})/(\d{4})$#', (string)$c['first_registration'], $m) ? (int)$m[2] * 100 + (int)$m[1] : 0;
}

/** Valeurs de filtre validées contre ce qui existe réellement dans le stock. */
function car_filters_from_query(array $cars, array $q): array
{
    $makes = array_values(array_unique(array_filter(array_column($cars, 'make'))));
    $fuels = array_values(array_unique(array_filter(array_column($cars, 'fuel'))));
    sort($makes, SORT_NATURAL | SORT_FLAG_CASE);
    sort($fuels, SORT_NATURAL | SORT_FLAG_CASE);
    $pick = fn($v, array $allowed) => in_array((string)$v, $allowed, true) ? (string)$v : '';
    $steps = array_map('strval', CAR_PRICE_STEPS);
    $f = [
        'marque' => $pick($q['marque'] ?? '', $makes),
        'carburant' => $pick($q['carburant'] ?? '', $fuels),
        'prix_min' => (int)$pick($q['prix_min'] ?? '', $steps),
        'prix_max' => (int)$pick($q['prix_max'] ?? '', $steps),
        'tri' => isset(CAR_SORTS[(string)($q['tri'] ?? '')]) ? (string)($q['tri'] ?? '') : '',
        'makes' => $makes,
        'fuels' => $fuels,
    ];
    if ($f['prix_min'] && $f['prix_max'] && $f['prix_min'] > $f['prix_max']) [$f['prix_min'], $f['prix_max']] = [$f['prix_max'], $f['prix_min']];
    $f['active'] = $f['marque'] !== '' || $f['carburant'] !== '' || $f['prix_min'] || $f['prix_max'] || $f['tri'] !== '';
    return $f;
}

function car_filter(array $cars, array $f): array
{
    $out = array_values(array_filter($cars, function ($c) use ($f) {
        if ($f['marque'] !== '' && $c['make'] !== $f['marque']) return false;
        if ($f['carburant'] !== '' && $c['fuel'] !== $f['carburant']) return false;
        if ($f['prix_min'] && ($c['price'] === null || $c['price'] < $f['prix_min'])) return false;
        if ($f['prix_max'] && ($c['price'] === null || $c['price'] > $f['prix_max'])) return false;
        return true;
    }));
    $byPrice = fn($a, $b, $dir) => ($a['price'] === null) <=> ($b['price'] === null) ?: $dir * ((int)$a['price'] <=> (int)$b['price']);
    match ($f['tri']) {
        'recent' => usort($out, fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at'])),
        'prix-asc' => usort($out, fn($a, $b) => $byPrice($a, $b, 1)),
        'prix-desc' => usort($out, fn($a, $b) => $byPrice($a, $b, -1)),
        'annee-desc' => usort($out, fn($a, $b) => car_year_key($b) <=> car_year_key($a)),
        'annee-asc' => usort($out, fn($a, $b) => car_year_key($a) <=> car_year_key($b)),
        default => null,
    };
    return $out;
}
