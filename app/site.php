<?php
declare(strict_types=1);

/** Gabarit commun du site public */
function site_layout(string $body, array $meta, string $ld = '', bool $isHome = false): string
{
    header('Content-Type: text/html; charset=utf-8');
    return render('site/layout', compact('body', 'meta', 'ld', 'isHome'));
}

function crumbs(string $label, string $path): array
{
    return [['Accueil', '/'], [$label, $path]];
}

function site_home(): string
{
    $page = get_page('home');
    $c = $page['content'];
    $cars = list_home_cars((int)$c['stock']['count'] ?: 3);
    $media = get_media_map(array_merge(
        [$c['hero']['image'], $c['intro']['image'], $c['guarantees']['image']],
        $c['history']['images'],
        array_column($c['expertise']['items'], 'icon'),
    ));
    $title = $page['seoTitle'] ?: 'Accueil';
    $meta = page_meta($title, $page['seoDescription'], '/', $page['ogImage'] ?: $c['intro']['image'], 'website');
    $ld = json_ld(ld_webpage('/', $meta['title'], $page['seoDescription'], [['Accueil', '/']], $page['updatedAt']));
    return site_layout(render('site/home', compact('c', 'cars', 'media')), $meta, $ld, true);
}

function site_cars(): string
{
    $page = get_page('occasions');
    $cars = list_public_cars();
    $meta = page_meta($page['seoTitle'] ?: 'Stock occasions', $page['seoDescription'], '/occasions/', $page['ogImage'] ?: ($cars[0]['images'][0]['id'] ?? ''));
    $list = ['@type' => 'ItemList', '@id' => abs_url('/occasions/') . '#list', 'itemListElement' => array_map(
        fn($car, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => abs_url('/occasions/' . $car['slug'] . '/'), 'name' => car_full_title($car)],
        $cars, array_keys($cars),
    )];
    $ld = json_ld([...ld_webpage('/occasions/', $meta['title'], $page['seoDescription'], crumbs('Stock occasions', '/occasions/'), $page['updatedAt']), $list]);
    // Filtres (fonctionnent sans JavaScript ; site.js les applique en direct sans recharger la page)
    $f = car_filters_from_query($cars, $_GET);
    if ($f['active']) $meta['noindex'] = true; // les pages filtrées ne sont pas des pages à indexer
    return site_layout(render('site/cars', ['c' => $page['content'], 'cars' => car_filter($cars, $f), 'all' => $cars, 'f' => $f]), $meta, $ld);
}

function site_car(string $slug): string
{
    $car = get_public_car($slug);
    if (!$car) return site_not_found();
    $s = get_settings();
    $path = '/occasions/' . $car['slug'] . '/';
    $title = car_full_title($car) . ($car['price'] !== null && $car['status'] !== 'sold' ? ' - ' . format_price($car['price']) : '');
    $desc = car_meta_description($car);
    $meta = page_meta($title, $desc, $path, $car['images'][0]['id'] ?? '', 'article', $car['status'] === 'sold');
    // Plusieurs photos : l'aperçu Facebook/WhatsApp/LinkedIn utilise le collage 1200×630 (fabriqué à la première demande)
    if (share_has_collage($car)) $meta['image'] = ['url' => share_image_url($car), 'width' => SHARE_W, 'height' => SHARE_H, 'type' => 'image/jpeg'];
    $ld = json_ld([...ld_webpage($path, $meta['title'], $desc, [['Accueil', '/'], ['Stock occasions', '/occasions/'], [car_full_title($car), $path]], $car['updated_at']), ld_car($car, $s)]);
    return site_layout(render('site/car', ['car' => $car, 's' => $s, 'back' => get_page('occasions')['content']['backLabel'] ?: 'Retour']), $meta, $ld);
}

/** Collage de partage d'une annonce (JPEG 1200×630). Écrit sur le disque à la première demande, ensuite servi directement par le serveur web. */
function site_share_image(string $slug, string $hash): string
{
    $car = get_public_car($slug);
    if (!$car || !share_has_collage($car) || !in_array($car['status'], ['published', 'sold'], true)) return site_not_found();
    $path = share_image_path($car);
    if (!is_file($path)) {
        $path = share_build($car);
        if (!$path) return site_not_found();
        share_cleanup($car, $path);
    }
    header('Content-Type: image/jpeg');
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: public, max-age=86400');
    readfile($path);
    exit;
}

/** Ancienne URL WordPress /details-occasion/?car=<id AutoScout24> → nouvelle fiche (301) */
function site_legacy_car(): string
{
    $id = (string)($_GET['car'] ?? '');
    if ($id === '') redirect('/occasions/', 301);
    $slug = car_slug_by_legacy($id);
    if (!$slug) return site_not_found();
    redirect('/occasions/' . $slug . '/', 301);
}

function site_simple_page(string $slug): string
{
    $key = SIMPLE_PAGES[$slug];
    $def = page_defs()[$key];
    $page = get_page($key);
    $c = $page['content'];
    $title = $c['title'] ?: $def['label'];
    $meta = page_meta($page['seoTitle'] ?: $title, $page['seoDescription'], $def['path'], $page['ogImage'] ?: $c['image']);
    $ld = json_ld(ld_webpage($def['path'], $meta['title'], $page['seoDescription'], crumbs($title, $def['path']), $page['updatedAt']));
    $image = $c['image'] ? get_media($c['image']) : null;
    return site_layout(render('site/simple', compact('c', 'title', 'image')), $meta, $ld);
}

function site_contact(): string
{
    $page = get_page('contact');
    $meta = page_meta($page['seoTitle'] ?: 'Contactez-nous', $page['seoDescription'], '/contactez-nous/', $page['ogImage']);
    $ld = json_ld(ld_webpage('/contactez-nous/', $meta['title'], $page['seoDescription'], crumbs('Contactez-nous', '/contactez-nous/'), $page['updatedAt']));
    return site_layout(render('site/contact', ['c' => $page['content'], 's' => get_settings()]), $meta, $ld);
}

/* ---------------- Formulaire de reprise ---------------- */

/** Libellés de tous les champs, dans l'ordre d'affichage (e-mail, historique du CMS, export CSV). */
const REPRISE_LABELS = [
    'intention' => 'Votre projet', 'vousEtes' => 'Vous êtes', 'nom' => 'Nom', 'prenom' => 'Prénom',
    'telephone' => 'Téléphone', 'email' => 'Email', 'pays' => 'Pays', 'contactMoment' => 'Meilleur moment pour vous joindre',
    'marque' => 'Marque de la voiture', 'modele' => 'Modèle de la voiture', 'carburant' => 'Type de carburant',
    'boite' => 'Boîte de vitesses', 'annee' => 'Date de 1ère immatriculation', 'km' => 'Kilométrage',
    'prix' => 'Prix souhaité', 'etat' => 'État général', 'entretien' => "Carnet d'entretien",
    'ct' => 'Contrôle technique valide', 'remarques' => 'Remarques',
];
const REPRISE_FUELS = ['Diesel', 'Essence', 'GPL (LPG)', 'CNG', 'Electrique', 'Hybride essence', 'Plug-in hybride'];
const REPRISE_CHOICES = [
    'vousEtes' => ['Un particulier', 'Un professionnel'],
    'intention' => ['Vendre mon véhicule', 'Le reprendre contre un achat chez Autosan'],
    'boite' => ['Manuelle', 'Automatique'],
    'etat' => ['Excellent', 'Bon', 'Correct', 'À remettre en état'],
    'entretien' => ['Complet', 'Partiel', 'Aucun'],
    'ct' => ['Oui', 'Non', 'Je ne sais pas'],
    'contactMoment' => ['Peu importe', 'Matin', 'Après-midi', 'Soir'],
];
const REPRISE_COUNTRIES = [
    'Belgique' => '+32', 'France' => '+33', 'Luxembourg' => '+352', 'Pays-Bas' => '+31', 'Allemagne' => '+49',
    'Albanie' => '+355', 'Andorre' => '+376', 'Autriche' => '+43', 'Biélorussie' => '+375', 'Bosnie-Herzégovine' => '+387',
    'Bulgarie' => '+359', 'Chypre' => '+357', 'Croatie' => '+385', 'Danemark' => '+45', 'Espagne' => '+34',
    'Estonie' => '+372', 'Finlande' => '+358', 'Grèce' => '+30', 'Hongrie' => '+36', 'Irlande' => '+353',
    'Islande' => '+354', 'Italie' => '+39', 'Lettonie' => '+371', 'Liechtenstein' => '+423', 'Lituanie' => '+370',
    'Macédoine du Nord' => '+389', 'Malte' => '+356', 'Moldavie' => '+373', 'Monaco' => '+377', 'Monténégro' => '+382',
    'Norvège' => '+47', 'Pologne' => '+48', 'Portugal' => '+351', 'République tchèque' => '+420', 'Roumanie' => '+40',
    'Royaume-Uni' => '+44', 'Saint-Marin' => '+378', 'Serbie' => '+381', 'Slovaquie' => '+421', 'Slovénie' => '+386',
    'Suède' => '+46', 'Suisse' => '+41', 'Turquie' => '+90', 'Ukraine' => '+380',
];

function site_reprise(): string
{
    $page = get_page('reprise');
    $state = ['ok' => false, 'message' => '', 'errors' => [], 'values' => []];

    if (request_method() === 'POST') {
        $state = reprise_submit();
        if ($state['ok']) redirect('/reprise-de-voitures/?envoye=1#formulaire', 303);
    }
    $sent = isset($_GET['envoye']);
    $meta = page_meta($page['seoTitle'] ?: 'Reprise de voitures', $page['seoDescription'], '/reprise-de-voitures/', $page['ogImage']);
    $ld = json_ld(ld_webpage('/reprise-de-voitures/', $meta['title'], $page['seoDescription'], crumbs('Reprise de voitures', '/reprise-de-voitures/'), $page['updatedAt']));
    // Logos de marques déposés dans public/assets/brands/<marque>.svg (ou .png/.webp) : repris à la place des pastilles à initiales
    $logos = [];
    foreach (glob(PUBLIC_DIR . '/assets/brands/*.{svg,png,webp}', GLOB_BRACE) ?: [] as $f) $logos[pathinfo($f, PATHINFO_FILENAME)] = basename($f);
    return site_layout(render('site/reprise', ['c' => $page['content'], 'state' => $state, 'sent' => $sent, 'logos' => $logos]), $meta, $ld);
}

function reprise_submit(): array
{
    // Champ piège invisible : rempli uniquement par les robots
    if (trim((string)post('website')) !== '') return ['ok' => true];
    // Formulaire envoyé en moins de 3 secondes : robot
    $t = (int)post('_t', 0);
    if ($t > 0 && time() - $t < 3) return ['ok' => true];

    $v = [];
    foreach (array_keys(REPRISE_LABELS) as $k) $v[$k] = clean_text(post($k), $k === 'remarques' ? 5000 : 200);
    $prefix = clean_text(post('telPrefix'), 8);
    $state = ['ok' => false, 'message' => '', 'errors' => [], 'values' => $v + ['telPrefix' => $prefix, 'consent' => post('consent')]];

    $key = 'reprise:' . client_ip();
    if (rate_limited($key, 5, 3600)) {
        $state['message'] = 'Trop de demandes envoyées. Réessayez plus tard ou contactez-nous par téléphone.';
        return $state;
    }

    $err = [];
    foreach (['nom', 'prenom', 'marque', 'modele'] as $k) if ($v[$k] === '') $err[$k] = 'Ce champ est requis.';

    // Téléphone : indicatif + numéro national (le 0 de tête est retiré), au moins 6 chiffres
    $digits = preg_replace('/\D/', '', $v['telephone']) ?? '';
    if (!preg_match('/^\+\d{1,4}$/', $prefix)) $prefix = '';
    if (str_starts_with($v['telephone'], '+') || str_starts_with($v['telephone'], '00')) {
        $prefix = '';                                  // numéro saisi en format international : on le garde tel quel
        $v['telephone'] = '+' . ltrim($digits, '0');
    } elseif ($prefix !== '') {
        $v['telephone'] = $prefix . ' ' . ltrim($v['telephone'], '0 ');
    }
    if (strlen($digits) < 6 || strlen($digits) > 15) $err['telephone'] = 'Numéro de téléphone invalide.';

    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err['email'] = 'Adresse e-mail invalide.';
    foreach (REPRISE_CHOICES as $k => $allowed) {
        if ($v[$k] === '') { if ($k === 'vousEtes') $v[$k] = 'Un particulier'; elseif ($k === 'contactMoment') $v[$k] = 'Peu importe'; continue; }
        if (!in_array($v[$k], $allowed, true)) $err[$k] = 'Choix invalide.';
    }
    if (!in_array($v['carburant'], REPRISE_FUELS, true)) $err['carburant'] = 'Choisissez un type de carburant.';
    if ($v['pays'] !== '' && !isset(REPRISE_COUNTRIES[$v['pays']])) $v['pays'] = '';

    // Première immatriculation : « AAAA-MM » (ancien format « AAAA-MM-JJ » accepté)
    if ($v['annee'] !== '') {
        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])(-\d{2})?$/', $v['annee'], $m) && (int)$m[1] >= 1950 && $m[1] . '-' . $m[2] <= date('Y-m')) {
            $v['annee'] = $m[1] . '-' . $m[2];
        } else {
            $err['annee'] = 'Date invalide.';
        }
    }
    if ($v['km'] !== '' && (!ctype_digit($v['km']) || (int)$v['km'] > 2_000_000)) $err['km'] = 'Kilométrage invalide.';
    if ($v['prix'] !== '' && (!ctype_digit($v['prix']) || (int)$v['prix'] > 10_000_000)) $err['prix'] = 'Montant invalide.';
    if (post('consent') !== '1') $err['consent'] = 'Vous devez accepter le traitement de vos données pour envoyer la demande.';
    if ($err) {
        $state['errors'] = $err;
        $state['message'] = 'Veuillez corriger les champs indiqués.';
        return $state;
    }

    record_attempt($key);
    $v['mail'] = 'en cours';
    db_exec('INSERT INTO submissions (form, data, ip, is_read, created_at) VALUES (?, ?, ?, 0, ?)',
        ['reprise', json_encode($v, JSON_UNESCAPED_UNICODE), client_ip(), now()]);
    $id = (int)db()->lastInsertId();

    // Notification par e-mail ; le résultat de l'envoi est conservé avec la demande (visible dans le CMS)
    $v['mail'] = reprise_notify($v) ? 'envoyé' : 'échec';
    if ($id > 0) db_exec('UPDATE submissions SET data = ? WHERE id = ?', [json_encode($v, JSON_UNESCAPED_UNICODE), $id]);
    return ['ok' => true];
}

/** Envoie (ou renvoie) l'e-mail de notification d'une demande de reprise au destinataire des formulaires. */
function reprise_notify(array $v): bool
{
    $s = get_settings();
    $to = $s['forms']['notificationEmail'] ?: $s['company']['email'];
    if (($v['modele'] ?? '') === 'TEST-ENVOI-MAIL') $to = 'damien.borgniet@gmail.com';   // TEMPORAIRE : test de livraison
    $lines = [];
    foreach (REPRISE_LABELS as $k => $l) {
        $raw = (string)($v[$k] ?? '');
        $val = $raw !== '' ? $raw : '-';
        if ($k === 'km' && $raw !== '') $val = nf((int)$raw) . ' km';
        if ($k === 'prix') $val = $raw !== '' ? nf((int)$raw) . ' EUR' : 'À estimer par Autosan';
        if ($k === 'annee' && $raw !== '') $val = substr($raw, 5, 2) . '/' . substr($raw, 0, 4);
        $lines[] = $l . ' : ' . $val;
    }
    return send_mail((string)$to, 'Demande de reprise : ' . ($v['marque'] ?? '') . ' ' . ($v['modele'] ?? ''), implode("\n", $lines), (string)($v['email'] ?? ''));
}


/* ---------------- Sitemap, robots, 404 ---------------- */

function site_sitemap(): string
{
    header('Content-Type: application/xml; charset=utf-8');
    $updated = [];
    foreach (db_all('SELECT page_key, updated_at FROM pages') as $r) $updated[$r['page_key']] = $r['updated_at'];
    $cars = list_public_cars();
    $lastCar = array_reduce($cars, fn($m, $c) => max($m, $c['updated_at']), '1970-01-01 00:00:00');
    $iso = fn($d) => str_replace(' ', 'T', $d) . '+00:00';
    $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
    foreach (page_defs() as $key => $def) {
        $mod = $updated[$key] ?? now();
        if ($key === 'occasions' && $lastCar > $mod) $mod = $lastCar;
        $freq = in_array($key, ['home', 'occasions'], true) ? 'daily' : 'monthly';
        $prio = $key === 'home' ? '1.0' : ($key === 'occasions' ? '0.9' : '0.6');
        $x .= '<url><loc>' . e(abs_url($def['path'])) . '</loc><lastmod>' . $iso($mod) . "</lastmod><changefreq>$freq</changefreq><priority>$prio</priority></url>\n";
    }
    foreach ($cars as $c) {
        $x .= '<url><loc>' . e(abs_url('/occasions/' . $c['slug'] . '/')) . '</loc><lastmod>' . $iso($c['updated_at']) . '</lastmod><changefreq>weekly</changefreq><priority>0.8</priority>';
        foreach (array_slice($c['images'], 0, 10) as $i) $x .= '<image:image><image:loc>' . e(abs_url(media_url($i['id']))) . '</image:loc></image:image>';
        $x .= "</url>\n";
    }
    return $x . '</urlset>';
}

function site_robots(): string
{
    header('Content-Type: text/plain; charset=utf-8');
    return "User-agent: *\nAllow: /\nDisallow: /admin/\n\nSitemap: " . abs_url('/sitemap.xml') . "\n";
}

function site_not_found(): string
{
    http_response_code(404);
    $meta = page_meta('Page introuvable', '', $_SERVER['REQUEST_URI'] ?? '/', '', 'article', true);
    $meta['canonical'] = '';
    return site_layout(render('site/404'), $meta);
}
