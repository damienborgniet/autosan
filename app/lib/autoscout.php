<?php
declare(strict_types=1);

/**
 * Import des annonces du garage publiées sur AutoScout24.
 *
 * AutoScout24 n'a pas d'API publique : on lit les données structurées (JSON « __NEXT_DATA__ »)
 * que ses pages publiques embarquent. 1) La page « professionnel » du garage donne la liste
 * des identifiants d'annonces ; 2) chaque annonce absente du site est lue sur sa propre page.
 * L'identifiant AutoScout24 est rangé dans cars.legacy_id (déjà utilisé pour les annonces
 * reprises de l'ancien site WordPress) : c'est lui qui évite les doublons.
 * Les véhicules importés arrivent avec le statut « disabled » (Désactivée) : rien n'est
 * visible sur le site tant que quelqu'un ne les a pas vérifiés et passés « En ligne ».
 */

const AUTOSCOUT_DEFAULT_URL = 'https://www.autoscout24.be/fr/professional/autosan-srl';
const AUTOSCOUT_MAX_PHOTOS = 30;
const AUTOSCOUT_GUID = '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}';

function autoscout_dealer_url(): string
{
    $u = trim((string)(get_settings()['autoscout']['dealerUrl'] ?? ''));
    return $u !== '' ? $u : AUTOSCOUT_DEFAULT_URL;
}

/** Seuls les sites AutoScout24 en HTTPS (port standard, sans identifiants dans l'adresse) sont autorisés. */
function autoscout_url_allowed(string $url): bool
{
    $p = parse_url($url);
    if (!$p || ($p['scheme'] ?? '') !== 'https' || isset($p['user']) || isset($p['pass']) || (isset($p['port']) && (int)$p['port'] !== 443)) return false;
    return (bool)preg_match('/^([a-z0-9-]+\.)*autoscout24\.(be|com|de|fr|nl|it|es|at|lu|ch|pl|net)$/i', (string)($p['host'] ?? ''));
}

/** Téléchargement HTTP(S) avec un en-tête de navigateur ordinaire. Lève une exception claire en cas d'échec. */
function autoscout_get(string $url, int $timeout = 20): string
{
    if (isset($GLOBALS['autoscout_test_fetch'])) return ($GLOBALS['autoscout_test_fetch'])($url); // tests automatisés uniquement
    if (!autoscout_url_allowed($url)) throw new RuntimeException('Adresse non autorisée : ' . $url);
    $headers = [
        'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36',
        'Accept: text/html,application/xhtml+xml,image/avif,image/webp,image/*;q=0.9,*/*;q=0.8',
        'Accept-Language: fr-BE,fr;q=0.9,en;q=0.6',
    ];
    if (function_exists('curl_init')) {
        // Redirections suivies une à une : chacune doit rester sur un domaine AutoScout24 (pas de rebond vers un autre serveur)
        for ($hop = 0; $hop <= 4; $hop++) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => $timeout, CURLOPT_HTTPHEADER => $headers,
                CURLOPT_ENCODING => '', CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_MAXFILESIZE => 30 * 1024 * 1024,
            ]);
            $body = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $next = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
            $err = curl_error($ch);
            curl_close($ch);
            if ($body === false) throw new RuntimeException("AutoScout24 ne répond pas ($err).");
            if ($code >= 300 && $code < 400 && $next !== '') {
                if (!autoscout_url_allowed($next)) throw new RuntimeException('Redirection non autorisée : ' . $next);
                $url = $next;
                continue;
            }
            break;
        }
    } else {
        $ctx = stream_context_create(['http' => ['header' => implode("\r\n", $headers), 'timeout' => $timeout, 'ignore_errors' => true, 'follow_location' => 0]]);
        $body = @file_get_contents($url, false, $ctx);
        $code = preg_match('#^HTTP/\S+ (\d{3})#', $http_response_header[0] ?? '', $m) ? (int)$m[1] : 0;
        if ($body === false) throw new RuntimeException('AutoScout24 ne répond pas.');
    }
    if ($code === 403 || $code === 429) throw new RuntimeException("AutoScout24 a refusé la connexion depuis l'hébergement (code $code). Réessayez dans quelques minutes.");
    if ($code === 404) throw new RuntimeException("Page introuvable sur AutoScout24 (404) : $url");
    if ($code >= 400 || $code === 0) throw new RuntimeException("AutoScout24 a répondu avec une erreur (code $code).");
    return (string)$body;
}

/** Contenu JSON « __NEXT_DATA__ » d'une page AutoScout24 (props.pageProps), ou null. */
function autoscout_page_props(string $html): ?array
{
    if (!preg_match('#<script[^>]+id="__NEXT_DATA__"[^>]*>(.*?)</script>#s', $html, $m)) return null;
    $d = json_decode(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), true) ?? json_decode($m[1], true);
    return is_array($d) ? ($d['props']['pageProps'] ?? null) : null;
}

/**
 * Annonces actuellement en ligne sur la page du garage.
 * @return array<string, array{id:string, title:string, price:?int, url:string}> indexé par identifiant
 */
function autoscout_dealer_listings(): array
{
    $base = autoscout_dealer_url();
    $out = [];
    for ($page = 1; $page <= 10; $page++) {
        $url = $base . ($page > 1 ? (str_contains($base, '?') ? '&' : '?') . 'page=' . $page : '');
        $html = autoscout_get($url);
        $found = 0;
        $props = autoscout_page_props($html);
        foreach (($props['listings'] ?? []) as $l) {
            $id = strtolower((string)($l['id'] ?? ''));
            if (!preg_match('/^' . AUTOSCOUT_GUID . '$/', $id)) continue;
            $v = $l['vehicle'] ?? [];
            $out[$id] = [
                'id' => $id,
                'title' => trim(($v['make'] ?? '') . ' ' . ($v['model'] ?? '') . ' ' . ($v['modelVersionInput'] ?? ($v['variant'] ?? ''))),
                'price' => autoscout_price($l['price']['priceFormatted'] ?? ($l['prices']['public']['priceRaw'] ?? null)),
                'url' => autoscout_listing_url($id, (string)($l['url'] ?? '')),
            ];
            $found++;
        }
        // Repli si la structure JSON change : identifiants lus dans les liens et les photos des annonces
        if (!$found) {
            preg_match_all('#/(?:offres|angebote|offers|aanbod)/[^"\'\s<>]*?(' . AUTOSCOUT_GUID . ')|listing-images/(' . AUTOSCOUT_GUID . ')_#i', $html, $mm, PREG_SET_ORDER);
            foreach ($mm as $x) {
                $id = strtolower($x[1] ?: $x[2]);
                if (isset($out[$id])) continue;
                $out[$id] = ['id' => $id, 'title' => '', 'price' => null, 'url' => autoscout_listing_url($id, '')];
                $found++;
            }
        }
        $pages = (int)($props['numberOfPages'] ?? 1);
        if (!$found || $page >= $pages) break;
    }
    if (!$out) throw new RuntimeException("Aucune annonce trouvée sur la page AutoScout24 du garage. Vérifiez l'adresse dans Coordonnées & réglages.");
    return $out;
}

function autoscout_listing_url(string $id, string $path): string
{
    $host = preg_match('#^(https://[^/]+)(/[a-z]{2})?/#i', autoscout_dealer_url(), $m) ? $m[1] . ($m[2] ?? '') : 'https://www.autoscout24.be/fr';
    if ($path !== '' && $path[0] === '/') return preg_replace('#/[a-z]{2}$#', '', $host) . $path;
    return $host . '/offres/' . $id;
}

function autoscout_price($v): ?int
{
    if (is_int($v) || is_float($v)) return (int)$v;
    $d = preg_replace('/\D+/', '', (string)$v);
    return $d !== '' ? (int)$d : null;
}

/** Comparaison avec le stock du site. */
function autoscout_check(): array
{
    $remote = autoscout_dealer_listings();
    $known = [];
    foreach (db_all('SELECT id, legacy_id, make, model, version, status FROM cars WHERE legacy_id IS NOT NULL') as $c) $known[strtolower($c['legacy_id'])] = $c;
    $new = array_values(array_filter($remote, fn($l) => !isset($known[$l['id']])));
    // Annonces en ligne sur le site mais retirées d'AutoScout24 (peut-être vendues) : simple signalement
    $gone = array_values(array_filter($known, fn($c, $id) => $c['status'] === 'published' && !isset($remote[$id]), ARRAY_FILTER_USE_BOTH));
    return ['new' => $new, 'gone' => $gone, 'total' => count($remote)];
}

/* ---------------- Import d'une annonce ---------------- */

function autoscout_map_fuel(array $v): string
{
    $raw = strtoupper((string)($v['fuelCategory']['raw'] ?? ''));
    $txt = mb_strtolower(($v['fuelCategory']['formatted'] ?? '') . ' ' . ($v['primaryFuel']['formatted'] ?? ''));
    if (str_contains($txt, 'plug')) return 'Plug-in hybride';
    return match ($raw) {
        'B' => 'Essence', 'D' => 'Diesel', 'E' => 'Electrique', '2' => 'Hybride essence', '3' => 'Hybride diesel',
        'L' => 'GPL (LPG)', 'C' => 'CNG',
        default => match (true) {
            (bool)preg_match('/hybri.*diesel|diesel.*hybri/', $txt) => 'Hybride diesel',
            str_contains($txt, 'hybri') => 'Hybride essence',
            (bool)preg_match('/essence|benzin|gasoline|petrol/', $txt) => 'Essence',
            str_contains($txt, 'diesel') => 'Diesel',
            (bool)preg_match('/électri|electri/', $txt) => 'Electrique',
            (bool)preg_match('/lpg|gpl/', $txt) => 'GPL (LPG)',
            (bool)preg_match('/cng|gnc/', $txt) => 'CNG',
            $txt !== ' ' => 'Autre',
            default => '',
        },
    };
}

function autoscout_map_transmission(string $t): string
{
    $t = mb_strtolower($t);
    return match (true) {
        $t === '' => '',
        str_contains($t, 'semi') => 'Semi-automatique',
        (bool)preg_match('/auto/', $t) => 'Boîte automatique',
        (bool)preg_match('/manu|schalt/', $t) => 'Boîte manuelle',
        default => '',
    };
}

function autoscout_map_body(string $b): string
{
    $b = mb_strtolower($b);
    return match (true) {
        $b === '' => '',
        (bool)preg_match('/break|station|wagon|kombi/', $b) => 'Break',
        (bool)preg_match('/cabrio|convertible|roadster/', $b) => 'Cabriolet',
        (bool)preg_match('/coup/', $b) => 'Coupé',
        (bool)preg_match('/suv|tout-terrain|off-?road|4x4/', $b) => 'SUV / Tout-terrain',
        (bool)preg_match('/monospace|van|mpv/', $b) => 'Monospace',
        (bool)preg_match('/citadine|compact|small|kleinwagen/', $b) => 'Citadine',
        (bool)preg_match('/berline|sedan|limousine/', $b) => 'Berline',
        (bool)preg_match('/utilitaire|transporter|camionnette|pick/', $b) => 'Utilitaire',
        default => 'Autre',
    };
}

function autoscout_map_type(array $v): string
{
    $cats = implode(' ', (array)($v['legalCategoriesRaw'] ?? [])) . ' ' . ($v['offerType'] ?? '');
    return match (true) {
        (bool)preg_match('/Oldtimer|Classic|\bO$/', $cats) => 'Oldtimer',
        (bool)preg_match('/Demonstration|\bD$/', $cats) => 'Démonstration',
        (bool)preg_match('/NewVehicle|\bN$/', $cats) => 'Neuf',
        default => 'Occasion',
    };
}

/** Nombre au format du site (« 5,2 ») à partir d'une valeur AutoScout24. */
function autoscout_decimal($v): string
{
    if ($v === null || $v === '') return '';
    if (!is_numeric($v) && !preg_match('/^\d+([.,]\d+)?/', (string)$v, $m)) return '';
    $n = is_numeric($v) ? (float)$v : (float)str_replace(',', '.', $m[0]);
    if ($n <= 0 || $n >= 100) return '';
    return str_replace('.', ',', rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.'));
}

/** Données d'une annonce AutoScout24, converties dans le format des véhicules du site. */
function autoscout_fetch_listing(string $id): array
{
    $id = strtolower($id);
    if (!preg_match('/^' . AUTOSCOUT_GUID . '$/', $id)) throw new RuntimeException('Identifiant AutoScout24 invalide.');
    $html = autoscout_get(autoscout_listing_url($id, ''));
    $d = autoscout_page_props($html)['listingDetails'] ?? null;
    if (!is_array($d) || !isset($d['vehicle'])) throw new RuntimeException("Impossible de lire les données de l'annonce $id (structure de la page AutoScout24 inattendue).");
    $v = $d['vehicle'];

    $reg = (string)($v['firstRegistrationDateRaw'] ?? '');
    $firstReg = preg_match('/^(\d{4})-(\d{2})/', $reg, $m) ? "$m[2]/$m[1]"
        : (preg_match('#^(\d{2})/(\d{4})$#', (string)($v['firstRegistrationDate'] ?? ''), $m) ? "$m[1]/$m[2]" : '');
    $co2 = $v['co2emissionInGramPerKmWithFallback']['raw'] ?? ($v['wltp']['co2EmissionsCombinedWithFallback']['raw'] ?? null);
    $cons = $v['fuelConsumptionCombined']['raw'] ?? ($v['wltp']['consumptionCombinedWithFallback']['raw'] ?? null);

    $equipment = [];
    foreach ((array)($v['equipment'] ?? []) as $group) {
        foreach ((array)$group as $item) {
            $name = is_array($item) ? ($item['id'] ?? ($item['name'] ?? '')) : $item;
            $name = trim(strip_tags((string)$name));
            if ($name !== '') $equipment[$name] = true;
        }
    }

    $photos = [];
    foreach ((array)($d['images'] ?? []) as $img) {
        $u = is_array($img) ? ($img['url'] ?? ($img['src'] ?? '')) : (string)$img;
        if (preg_match('#^https://prod\.pictures\.autoscout24\.net/listing-images/[^/]+\.(jpe?g|png|webp)#i', $u, $mm)) $photos[$mm[0]] = true;
    }

    $make = clean_text((string)($v['make'] ?? ''), 80);
    $model = clean_text((string)($v['model'] ?? ($v['modelGroup'] ?? '')), 80);
    if ($make === '' || $model === '') throw new RuntimeException("Marque ou modèle manquant dans l'annonce $id.");

    return [
        'legacy_id' => $id,
        'make' => $make,
        'model' => $model,
        'version' => clean_text((string)($v['modelVersionInput'] ?? ($v['variant'] ?? '')), 200),
        'price' => autoscout_price($d['prices']['public']['priceRaw'] ?? ($d['price']['priceFormatted'] ?? null)),
        'mileage' => isset($v['mileageInKmRaw']) ? (int)$v['mileageInKmRaw'] : null,
        'first_registration' => $firstReg,
        'fuel' => autoscout_map_fuel($v),
        'power_kw' => isset($v['rawPowerInKw']) ? (int)$v['rawPowerInKw'] : null,
        'consumption' => autoscout_decimal($cons),
        'co2' => is_numeric($co2) ? (int)round((float)$co2) : null,
        'transmission' => autoscout_map_transmission((string)($v['transmissionType'] ?? '')),
        'vehicle_type' => autoscout_map_type($v),
        'previous_owners' => isset($v['noOfPreviousOwners']) && is_numeric($v['noOfPreviousOwners']) ? (int)$v['noOfPreviousOwners'] : null,
        'body_type' => autoscout_map_body((string)($v['bodyType'] ?? '')),
        'color' => clean_text((string)($v['bodyColorOriginal'] ?? '') ?: (string)($v['bodyColor'] ?? ''), 60),
        'doors' => isset($v['numberOfDoors']) && is_numeric($v['numberOfDoors']) ? (int)$v['numberOfDoors'] : null,
        'seats' => isset($v['numberOfSeats']) && is_numeric($v['numberOfSeats']) ? (int)$v['numberOfSeats'] : null,
        'description' => clean_rich_text((string)($d['description'] ?? '')),
        'equipment' => implode("\n", array_keys($equipment)),
        'photos' => array_slice(array_keys($photos), 0, AUTOSCOUT_MAX_PHOTOS),
    ];
}

/** Télécharge une photo AutoScout24 dans la médiathèque. Renvoie l'identifiant du média ou null. */
function autoscout_import_photo(string $url, string $alt): ?string
{
    // Variante JPEG grande taille, lisible par GD sur tous les hébergements
    $base = preg_replace('#(\.(?:jpe?g|png|webp)).*$#i', '$1', $url);
    foreach ([$base . '/1280x960.jpg', $base . '/1280x960.webp', $base] as $try) {
        try {
            $bin = autoscout_get($try, 25);
        } catch (Throwable $e) {
            continue;
        }
        if (strlen($bin) < 2000 || !@getimagesizefromstring($bin)) continue;
        $tmp = tempnam(sys_get_temp_dir(), 'as24');
        file_put_contents($tmp, $bin);
        try {
            $m = save_image($tmp, basename(parse_url($base, PHP_URL_PATH) ?: 'photo.jpg'), $alt);
            return $m['id'] ?? null;
        } catch (Throwable $e) {
            continue;
        } finally {
            @unlink($tmp);
        }
    }
    return null;
}

/** Crée le véhicule (statut « Désactivée ») avec ses photos. Renvoie [id, titre, nb de photos]. */
function autoscout_import(string $id): array
{
    $id = strtolower($id);
    if ($c = db_one('SELECT id FROM cars WHERE LOWER(legacy_id) = ?', [$id])) {
        throw new RuntimeException('Cette annonce est déjà sur le site.');
    }
    @set_time_limit(120);
    $data = autoscout_fetch_listing($id);
    $photos = $data['photos'];
    unset($data['photos']);
    $title = trim($data['make'] . ' ' . $data['model'] . ' ' . $data['version']);

    $media = [];
    foreach ($photos as $u) {
        $mid = autoscout_import_photo($u, $title);
        if ($mid) $media[] = $mid;
    }

    $carId = uuid4();
    $vals = $data + [
        'id' => $carId,
        'slug' => unique_slug($title, $carId),
        'status' => 'disabled',
        'featured' => 0,
        'sort_order' => (int)db_val('SELECT COALESCE(MIN(sort_order), 0) FROM cars') - 1,
        'created_at' => now(),
        'updated_at' => now(),
    ];
    db_tx(function () use ($vals, $media, $carId) {
        db_exec('INSERT INTO cars (' . implode(',', array_keys($vals)) . ') VALUES (' . db_in($vals) . ')', array_values($vals));
        foreach ($media as $i => $mid) db_exec('INSERT INTO car_images (car_id, media_id, position) VALUES (?, ?, ?)', [$carId, $mid, $i]);
    });
    return ['id' => $carId, 'title' => $title, 'photos' => count($media), 'photosFound' => count($photos)];
}
