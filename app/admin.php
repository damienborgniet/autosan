<?php
declare(strict_types=1);

require APP_DIR . '/admin_fields.php';

function admin_layout(string $title, string $body, array $user): string
{
    header('Content-Type: text/html; charset=utf-8');
    $unread = (int)db_val('SELECT COUNT(*) FROM submissions WHERE is_read = 0');
    return render('admin/layout', ['title' => $title, 'body' => $body, 'user' => $user, 'unread' => $unread, 'flashes' => take_flashes()]);
}

function admin_bare(string $title, string $body): string
{
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    return render('admin/bare', ['title' => $title, 'body' => $body, 'flashes' => take_flashes()]);
}

/* ============================ Connexion ============================ */

function admin_login(): string
{
    if (current_user()) redirect('/admin/');
    $error = '';
    $email = '';
    if (request_method() === 'POST') {
        csrf_check();
        $email = clean_text(post('email'), 200);
        $r = attempt_login($email, (string)post('password'));
        if ($r === true) redirect('/admin/');
        if ($r === '2fa') redirect('/admin/verification/');
        $error = $r;
    }
    $noUser = !(int)db_val('SELECT COUNT(*) FROM users');
    return admin_bare('Connexion', render('admin/login', compact('error', 'email', 'noUser')));
}

/* ============================ Double authentification : saisie du code ============================ */

function admin_2fa(): string
{
    if (current_user()) redirect('/admin/');
    start_session();
    if (empty($_SESSION['pending_2fa'])) redirect('/admin/login/');
    $error = '';
    if (request_method() === 'POST') {
        csrf_check();
        $r = twofa_verify_pending((string)post('code'), (bool)post('trust'));
        if ($r === '') {
            $left = $_SESSION['flash_backup_left'] ?? null;
            unset($_SESSION['flash_backup_left']);
            if ($left !== null) flash($left <= 2 ? 'err' : 'ok', "Code de secours utilisé. Il vous en reste $left." . ($left <= 2 ? ' Générez-en de nouveaux dans « Mon compte ».' : ''));
            redirect('/admin/');
        }
        if ($r === 'expired') { flash('err', 'Session expirée. Reconnectez-vous.'); redirect('/admin/login/'); }
        $error = $r;
        if (empty($_SESSION['pending_2fa'])) { flash('err', $r); redirect('/admin/login/'); }
    }
    return admin_bare('Vérification', render('admin/twofa', ['error' => $error]));
}

/* ============================ Mot de passe oublié ============================ */

function admin_forgot(): string
{
    if (current_user()) redirect('/admin/compte/');
    header('Referrer-Policy: same-origin');
    start_session();
    $sent = false;
    $error = '';
    if (request_method() === 'POST') {
        csrf_check();
        $tooFast = (int)post('t') > 0 && time() - (int)post('t') < 2;
        if (post('site') !== '' || $tooFast) {
            usleep(800000);
            $sent = true; // robot : même réponse, rien n'est envoyé
        } else {
            $error = reset_request((string)post('email'));
            $sent = $error === '';
        }
    }
    return admin_bare('Mot de passe oublié', render('admin/forgot', ['sent' => $sent, 'error' => $error]));
}

function admin_reset(): string
{
    header('Referrer-Policy: same-origin');
    start_session();
    // Le jeton quitte l'adresse tout de suite (historique, journaux du serveur, partage d'écran)
    if (isset($_GET['jeton'])) {
        $_SESSION['reset_token'] = (string)$_GET['jeton'];
        // Pas de redirection HTTP : le cookie de session est SameSite=Strict, donc non renvoyé quand la
        // navigation vient d'un autre site (lien dans un e-mail). Une page qui se recharge d'elle-même
        // est une navigation du site vers lui-même : le cookie repart et le jeton est retrouvé.
        header('Cache-Control: no-store');
        return '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="robots" content="noindex">'
            . '<meta http-equiv="refresh" content="0;url=/admin/nouveau-mot-de-passe/"><title>Chargement…</title></head>'
            . '<body><p><a href="/admin/nouveau-mot-de-passe/">Continuer</a></p></body></html>';
    }
    $token = (string)($_SESSION['reset_token'] ?? '');
    $valid = $token !== '' && reset_find($token) !== null;
    $error = '';
    if (request_method() === 'POST' && $valid) {
        csrf_check();
        $error = reset_apply($token, (string)post('password'), (string)post('confirm'));
        if ($error === '') {
            unset($_SESSION['reset_token']);
            logout();
            start_session();
            flash('ok', 'Votre mot de passe a été modifié. Connectez-vous avec le nouveau.');
            redirect('/admin/login/');
        }
        $valid = reset_find($token) !== null;
    }
    return admin_bare('Nouveau mot de passe', render('admin/reset', ['valid' => $valid, 'error' => $error]));
}

function admin_logout(): string
{
    csrf_check();
    logout();
    redirect('/admin/login/');
}

/** Création du premier compte, protégée par le jeton de config.php */
function admin_install(): string
{
    // Lien d'invitation : /admin/installation/?invitation=JETON (créé dans Admin → Comptes)
    $invToken = (string)($_GET['invitation'] ?? post('invitation'));
    $hasUsers = (int)db_val('SELECT COUNT(*) FROM users') > 0;
    $inv = $invToken !== '' ? find_invitation($invToken) : null;
    if ($hasUsers && !$inv) {
        if ($invToken !== '') {
            return admin_bare('Invitation', '<h1 style="font-size:20px;margin:0 0 12px">Invitation non valable</h1><p class="adm-flash warn">Ce lien d\'invitation a expiré ou a déjà été utilisé. Demandez un nouveau lien à l\'administrateur du site.</p><p><a href="/admin/login/">Aller à la page de connexion</a></p>');
        }
        redirect('/admin/login/');
    }
    $token = (string)config('setup_token', '');
    $error = '';
    $v = ['email' => $inv['email'] ?? '', 'name' => $inv['name'] ?? ''];
    if (request_method() === 'POST') {
        csrf_check();
        $v = ['email' => mb_strtolower(clean_text(post('email'), 190)), 'name' => clean_text(post('name'), 100)];
        $pw = (string)post('password');
        if (rate_limited('setup:' . client_ip())) $error = 'Trop de tentatives. Réessayez dans 15 minutes.';
        elseif (!$inv && ($token === '' || strlen($token) < 16)) $error = "L'installation web est désactivée : renseignez « setup_token » (16 caractères minimum) dans config.php.";
        elseif (!$inv && !hash_equals($token, (string)post('token'))) { record_attempt('setup:' . client_ip()); $error = "Jeton d'installation incorrect."; }
        elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $error = 'Adresse e-mail invalide.';
        elseif (db_val('SELECT COUNT(*) FROM users WHERE email = ?', [$v['email']])) $error = 'Un compte existe déjà avec cette adresse. Utilisez la page de connexion.';
        elseif ($p = password_problem($pw)) $error = $p;
        elseif ($pw !== (string)post('confirm')) $error = 'Les mots de passe ne correspondent pas.';
        else {
            if ($inv) {
                db_tx(function () use ($inv, $v, $pw) {
                    // Usage unique : on marque l'invitation avant de créer le compte
                    if (db_exec('UPDATE invitations SET used_at = ? WHERE id = ? AND used_at IS NULL', [now(), $inv['id']]) !== 1) throw new RuntimeException('Invitation déjà utilisée.');
                    create_user($v['email'], $v['name'], $pw, $inv['role']);
                });
                flash('ok', 'Votre compte est créé. Connectez-vous avec votre adresse e-mail et votre mot de passe.');
            } else {
                create_user($v['email'], $v['name'], $pw, 'admin');
                flash('ok', 'Compte administrateur créé. Vous pouvez vous connecter. Pensez à vider « setup_token » dans config.php.');
            }
            redirect('/admin/login/');
        }
    }
    return admin_bare($inv ? 'Créer votre compte' : 'Installation', render('admin/install', [
        'error' => $error, 'v' => $v, 'enabled' => $inv || strlen($token) >= 16, 'inv' => $inv, 'invToken' => $inv ? $invToken : '',
    ]));
}

/* ============================ Tableau de bord ============================ */

function admin_dashboard(): string
{
    $u = require_admin();
    $stats = [];
    foreach (array_keys(CAR_STATUSES) as $st) $stats[$st] = (int)db_val('SELECT COUNT(*) FROM cars WHERE status = ?', [$st]);
    $stats['unread'] = (int)db_val('SELECT COUNT(*) FROM submissions WHERE is_read = 0');
    $recent = db_all('SELECT id, data, created_at, is_read FROM submissions ORDER BY created_at DESC LIMIT 5');
    return admin_layout('Tableau de bord', render('admin/dashboard', compact('stats', 'recent')), $u);
}

/* ============================ Véhicules ============================ */

function admin_cars(): string
{
    $u = require_admin();
    return admin_layout('Véhicules', render('admin/cars', ['cars' => list_all_cars()]), $u);
}

function admin_car_edit(string $id = ''): string
{
    $u = require_admin();
    if ($id) {
        $car = get_car($id);
        if (!$car) return site_not_found();
    } else {
        $car = ['id' => '', 'slug' => '', 'make' => '', 'model' => '', 'version' => '', 'price' => null, 'mileage' => null, 'first_registration' => '',
            'fuel' => '', 'power_kw' => null, 'consumption' => '', 'co2' => null, 'transmission' => '', 'vehicle_type' => 'Occasion', 'previous_owners' => null,
            'body_type' => '', 'color' => '', 'doors' => null, 'seats' => null, 'description' => '', 'equipment' => '', 'status' => 'published', 'featured' => 0, 'images' => []];
    }
    return admin_layout($id ? car_full_title($car) : 'Nouveau véhicule', render('admin/car_form', ['car' => $car]), $u);
}

function admin_car_share(string $id): string
{
    $u = require_admin();
    $car = get_car($id);
    if (!$car) return site_not_found();
    $url = abs_url('/occasions/' . $car['slug'] . '/');
    $collage = null;
    if (share_has_collage($car)) {
        $path = share_image_path($car);
        if (!is_file($path) && ($path = share_build($car))) share_cleanup($car, $path);
        if ($path && is_file($path)) $collage = '/media/share/' . basename($path);
    }
    return admin_layout('Partager : ' . car_full_title($car), render('admin/car_share', [
        'car' => $car, 'url' => $url, 'text' => share_text($car, get_settings(), $url), 'collage' => $collage,
        'local' => (bool)preg_match('#^https?://(localhost|127\.0\.0\.1|\[::1\])#', $url), 'published' => in_array($car['status'], ['published', 'sold'], true),
    ]), $u);
}

/** Photo d'une annonce, convertie en JPEG pour l'envoyer sur Facebook. */
function admin_car_photo(string $id, string $mediaId): string
{
    require_admin();
    $car = get_car($id);
    if (!$car || !in_array($mediaId, array_column($car['images'], 'id'), true)) return site_not_found();
    $bytes = share_photo_jpeg($mediaId);
    if ($bytes === null) return site_not_found();
    header('Content-Type: image/jpeg');
    header('Content-Length: ' . strlen($bytes));
    header('Content-Disposition: attachment; filename="' . $car['slug'] . '.jpg"');
    echo $bytes;
    exit;
}

function admin_car_save(): string
{
    require_admin();
    csrf_check();
    $id = (string)post('id');
    $isNew = $id === '';
    if (!$isNew && !get_car($id)) return site_not_found();

    $make = clean_text(post('make'), 80);
    $model = clean_text(post('model'), 80);
    if ($make === '' || $model === '') {
        flash('err', 'La marque et le modèle sont obligatoires.');
        redirect($isNew ? '/admin/vehicules/nouveau/' : "/admin/vehicules/$id/");
    }
    $version = clean_text(post('version'), 200);
    $int = function ($k, $max = 100_000_000) {
        $s = preg_replace("/[\s.'\x{202F}]/u", '', (string)post($k));
        return $s !== '' && ctype_digit($s) && (int)$s <= $max ? (int)$s : null;
    };
    $oneOf = fn($k, array $list, $fallback = '') => in_array((string)post($k), $list, true) ? (string)post($k) : $fallback;

    $reg = (string)post('first_registration');
    $firstReg = preg_match('/^(\d{4})-(\d{2})$/', $reg, $m) ? "$m[2]/$m[1]" : '';
    $cons = str_replace('.', ',', clean_text(post('consumption'), 10));
    $cons = preg_match('/^\d{1,2}(,\d{1,2})?$/', $cons) ? $cons : '';

    $images = array_values(array_unique(array_filter((array)post('images', []), 'is_media_id')));
    $known = get_media_map($images);
    $images = array_slice(array_values(array_filter($images, fn($x) => isset($known[$x]))), 0, 60);

    $carId = $isNew ? uuid4() : $id;
    $slugInput = clean_text(post('slug'), 120);
    $slug = unique_slug($slugInput !== '' ? $slugInput : "$make $model $version", $carId);

    $vals = [
        'slug' => $slug, 'make' => $make, 'model' => $model, 'version' => $version,
        'price' => $int('price'), 'mileage' => $int('mileage'), 'first_registration' => $firstReg,
        'fuel' => $oneOf('fuel', FUELS), 'power_kw' => $int('power_kw', 2000), 'consumption' => $cons, 'co2' => $int('co2', 2000),
        'transmission' => $oneOf('transmission', TRANSMISSIONS), 'vehicle_type' => $oneOf('vehicle_type', VEHICLE_TYPES, 'Occasion'),
        'previous_owners' => $int('previous_owners', 50), 'body_type' => $oneOf('body_type', BODY_TYPES),
        'color' => clean_text(post('color'), 60), 'doors' => $int('doors', 10), 'seats' => $int('seats', 60),
        'description' => clean_rich_text((string)post('description')),
        'equipment' => car_equipment_from_post(),
        'status' => $oneOf('status', array_keys(CAR_STATUSES), 'draft'),
        'featured' => post('featured') ? 1 : 0,
        'updated_at' => now(),
    ];

    $removed = db_tx(function () use ($isNew, $carId, $vals, $images) {
        if ($isNew) {
            $vals['id'] = $carId;
            $vals['created_at'] = now();
            $vals['sort_order'] = (int)db_val('SELECT COALESCE(MIN(sort_order), 0) FROM cars') - 1;
            db_exec('INSERT INTO cars (' . implode(',', array_keys($vals)) . ') VALUES (' . db_in($vals) . ')', array_values($vals));
        } else {
            $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($vals)));
            db_exec("UPDATE cars SET $set WHERE id = ?", [...array_values($vals), $carId]);
        }
        $before = array_column(db_all('SELECT media_id FROM car_images WHERE car_id = ?', [$carId]), 'media_id');
        db_exec('DELETE FROM car_images WHERE car_id = ?', [$carId]);
        foreach ($images as $i => $mid) db_exec('INSERT INTO car_images (car_id, media_id, position) VALUES (?, ?, ?)', [$carId, $mid, $i]);
        return array_diff($before, $images);
    });
    // Photos retirées : supprimées si plus utilisées nulle part
    foreach ($removed as $mid) if (!media_usage($mid)) delete_media($mid);

    flash('ok', $isNew ? 'Véhicule créé.' : 'Véhicule enregistré.');
    redirect("/admin/vehicules/$carId/");
}

/* ============================ Import AutoScout24 ============================ */

function admin_autoscout(): string
{
    $u = require_admin();
    $error = '';
    $r = ['new' => [], 'gone' => [], 'total' => 0];
    try {
        $r = autoscout_check();
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
    return admin_layout('Importer depuis AutoScout24', render('admin/autoscout', $r + ['error' => $error, 'dealerUrl' => autoscout_dealer_url()]), $u);
}

/** Importe UNE annonce (appelé en boucle par admin.js, pour rester sous la limite de temps de l'hébergement). */
function api_autoscout_import(): string
{
    require_admin();
    csrf_check();
    try {
        $r = autoscout_import((string)post('id'));
        json_response(['ok' => true] + $r);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'message' => $e->getMessage()]);
    }
}

/** Équipements cochés + équipements saisis librement (un par ligne), sans doublon. */
function car_equipment_from_post(): string
{
    $lines = [];
    foreach ((array)post('equipment_pick', []) as $e) if (in_array($e, CAR_EQUIPMENT_COMMON, true)) $lines[mb_strtolower($e)] = $e;
    foreach (explode("\n", clean_text(post('equipment'), 10000)) as $e) {
        $e = trim($e);
        if ($e !== '' && !isset($lines[mb_strtolower($e)])) $lines[mb_strtolower($e)] = $e;
    }
    return implode("\n", $lines);
}

function api_car_status(): string
{
    require_admin();
    csrf_check();
    $st = (string)post('status');
    if (!isset(CAR_STATUSES[$st])) json_response(['ok' => false], 400);
    db_exec('UPDATE cars SET status = ?, updated_at = ? WHERE id = ?', [$st, now(), (string)post('id')]);
    json_response(['ok' => true]);
}

function api_cars_reorder(): string
{
    require_admin();
    csrf_check();
    $ids = (array)post('ids', []);
    db_tx(function () use ($ids) {
        foreach (array_values($ids) as $i => $id) db_exec('UPDATE cars SET sort_order = ? WHERE id = ?', [$i, (string)$id]);
    });
    json_response(['ok' => true]);
}

function api_car_delete(): string
{
    require_admin();
    csrf_check();
    $id = (string)post('id');
    $imgs = array_column(db_all('SELECT media_id FROM car_images WHERE car_id = ?', [$id]), 'media_id');
    db_exec('DELETE FROM car_images WHERE car_id = ?', [$id]);
    db_exec('DELETE FROM cars WHERE id = ?', [$id]);
    foreach ($imgs as $mid) if (!media_usage($mid)) delete_media($mid);
    json_response(['ok' => true]);
}

/* ============================ Pages & réglages ============================ */

function admin_pages(): string
{
    $u = require_admin();
    $pages = [];
    foreach (page_defs() as $key => $def) $pages[$key] = $def + ['page' => get_page($key)];
    return admin_layout('Pages', render('admin/pages', compact('pages')), $u);
}

function admin_page_edit(string $key): string
{
    $u = require_admin();
    $def = page_defs()[$key] ?? null;
    if (!$def) return site_not_found();
    if (request_method() === 'POST') {
        csrf_check();
        save_page($key, (array)post('content', []), (string)post('seoTitle'), (string)post('seoDescription'), (string)post('ogImage'));
        cleanup_unused_videos();
        flash('ok', 'Page enregistrée.');
        redirect("/admin/pages/$key/");
    }
    $page = get_page($key);
    $media = get_media_map([...collect_media_ids($def['fields'], $page['content']), $page['ogImage']]);
    return admin_layout($def['label'], render('admin/page_edit', compact('key', 'def', 'page', 'media')), $u);
}

function admin_settings(): string
{
    $u = require_admin();
    if (request_method() === 'POST') {
        csrf_check();
        save_settings((array)post('content', []));
        flash('ok', 'Réglages enregistrés.');
        redirect('/admin/reglages/');
    }
    $s = get_settings();
    $media = get_media_map(collect_media_ids(settings_fields(), $s));
    return admin_layout('Réglages', render('admin/settings', compact('s', 'media')), $u);
}

/* ============================ Médias ============================ */

function admin_media(): string
{
    $u = require_admin();
    return admin_layout('Images', render('admin/media', ['items' => list_media()]), $u);
}

function media_json(array $m): array
{
    return ['id' => $m['id'], 'alt' => $m['alt'], 'width' => (int)$m['width'], 'height' => (int)$m['height'], 'originalName' => $m['original_name'] ?? ($m['originalName'] ?? '')];
}

function api_media_list(): string
{
    require_admin();
    json_response(['ok' => true, 'items' => array_map('media_json', list_media())]);
}

function api_upload(): string
{
    require_admin();
    csrf_check();
    $f = $_FILES['file'] ?? null;
    if (!$f || !is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $code = $f['error'] ?? UPLOAD_ERR_NO_FILE;
        $msg = in_array($code, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'Fichier trop lourd pour le serveur.' : 'Aucun fichier reçu.';
        json_response(['ok' => false, 'message' => $msg], 400);
    }
    if (!is_uploaded_file($f['tmp_name'])) json_response(['ok' => false, 'message' => 'Envoi invalide.'], 400);
    try {
        $m = save_image($f['tmp_name'], (string)$f['name'], clean_text(post('alt'), 300));
        json_response(['ok' => true, 'media' => media_json($m)]);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'message' => $e instanceof RuntimeException ? $e->getMessage() : "Échec de l'envoi."], 400);
    }
}

function api_upload_video(): string
{
    require_admin();
    csrf_check();
    $f = $_FILES['file'] ?? null;
    if (!$f || !is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $code = $f['error'] ?? UPLOAD_ERR_NO_FILE;
        $max = ini_get('upload_max_filesize');
        $msg = in_array($code, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? "Vidéo trop lourde pour le serveur (limite : $max)." : 'Aucun fichier reçu.';
        json_response(['ok' => false, 'message' => $msg], 400);
    }
    if (!is_uploaded_file($f['tmp_name'])) json_response(['ok' => false, 'message' => 'Envoi invalide.'], 400);
    try {
        $file = save_video($f['tmp_name'], (string)$f['name']);
        json_response(['ok' => true, 'file' => $file, 'url' => video_url($file)]);
    } catch (RuntimeException $e) {
        json_response(['ok' => false, 'message' => $e->getMessage()], 400);
    }
}

function api_upload_video_poster(): string
{
    require_admin();
    csrf_check();
    $f = $_FILES['poster'] ?? null;
    if (!$f || !is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        json_response(['ok' => false, 'message' => 'Envoi invalide.'], 400);
    }
    try {
        save_video_poster($f['tmp_name'], (string)post('video'));
        json_response(['ok' => true]);
    } catch (RuntimeException $e) {
        json_response(['ok' => false, 'message' => $e->getMessage()], 400);
    }
}

function api_media_alt(): string
{
    require_admin();
    csrf_check();
    db_exec('UPDATE media SET alt = ? WHERE id = ?', [clean_text(post('alt'), 300), (string)post('id')]);
    json_response(['ok' => true]);
}

function api_media_delete(): string
{
    require_admin();
    csrf_check();
    $id = (string)post('id');
    if (!is_media_id($id)) json_response(['ok' => false], 400);
    $uses = media_usage($id);
    if ($uses) json_response(['ok' => false, 'message' => 'Image utilisée (' . implode(', ', $uses) . "). Retirez-la d'abord."]);
    delete_media($id);
    json_response(['ok' => true]);
}

/* ============================ Demandes ============================ */

function admin_submissions(): string
{
    $u = require_admin();
    $filter = (string)($_GET['filtre'] ?? '') === 'nonlues' ? 'nonlues' : 'toutes';
    $q = trim((string)($_GET['q'] ?? ''));
    $rows = db_all('SELECT * FROM submissions ORDER BY created_at DESC LIMIT 2000');
    $total = count($rows);
    $unread = 0;
    foreach ($rows as $r) if (!$r['is_read']) $unread++;
    $rows = array_values(array_filter($rows, function ($r) use ($filter, $q) {
        if ($filter === 'nonlues' && $r['is_read']) return false;
        if ($q === '') return true;
        $hay = implode(' ', array_map('strval', array_filter((array)json_decode($r['data'], true), 'is_scalar')));
        return mb_stripos($hay, $q) !== false;
    }));
    return admin_layout('Demandes de reprise', render('admin/submissions', ['rows' => $rows, 'filter' => $filter, 'q' => $q, 'total' => $total, 'unread' => $unread, 'driver' => db_driver()]), $u);
}

/** Export CSV (séparateur « ; », UTF-8 avec BOM pour Excel) de toutes les demandes de reprise. */
function admin_submissions_export(): string
{
    require_admin();
    $csv = static function (array $cells): string {
        return implode(';', array_map(function ($c) {
            $c = (string)$c;
            if ($c !== '' && strpbrk($c[0], "=+-@\t\r") !== false) $c = "'" . $c;   // évite l'exécution de formules dans Excel
            return '"' . str_replace('"', '""', $c) . '"';
        }, $cells)) . "\r\n";
    };
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="demandes-reprise-' . date('Y-m-d') . '.csv"');
    $out = "\xEF\xBB\xBF" . $csv(array_merge(['Date', 'Lue'], array_values(REPRISE_LABELS), ['E-mail de notification']));
    foreach (db_all("SELECT * FROM submissions WHERE form = 'reprise' ORDER BY created_at DESC") as $r) {
        $d = json_decode($r['data'], true) ?: [];
        $line = [fr_date($r['created_at']), $r['is_read'] ? 'oui' : 'non'];
        foreach (array_keys(REPRISE_LABELS) as $k) $line[] = $d[$k] ?? '';
        $line[] = $d['mail'] ?? '';
        $out .= $csv($line);
    }
    echo $out;
    exit;
}

function admin_submission_action(string $id, string $action): string
{
    require_admin();
    csrf_check();
    if ($action === 'renvoyer') {
        $row = db_one("SELECT id, data FROM submissions WHERE id = ? AND form = 'reprise'", [(int)$id]);
        if (!$row) { flash('err', 'Demande introuvable.'); redirect('/admin/demandes/'); }
        $d = json_decode($row['data'], true) ?: [];
        $ok = reprise_notify($d);
        $d['mail'] = $ok ? 'envoyé' : 'échec';
        db_exec('UPDATE submissions SET data = ? WHERE id = ?', [json_encode($d, JSON_UNESCAPED_UNICODE), $row['id']]);
        flash($ok ? 'ok' : 'err', $ok ? 'E-mail renvoyé au destinataire des formulaires.' : "L'envoi a de nouveau échoué : la demande reste conservée ici, réessayez plus tard.");
        redirect('/admin/demandes/#d' . (int)$id);
    }
    match ($action) {
        'lu' => db_exec('UPDATE submissions SET is_read = 1 WHERE id = ?', [(int)$id]),
        'nonlu' => db_exec('UPDATE submissions SET is_read = 0 WHERE id = ?', [(int)$id]),
        'supprimer' => db_exec('DELETE FROM submissions WHERE id = ?', [(int)$id]),
    };
    if ($action === 'supprimer') flash('ok', 'Demande supprimée.');
    redirect('/admin/demandes/');
}

/* ============================ Comptes ============================ */

function admin_account(): string
{
    $u = require_admin();
    if (request_method() === 'POST') {
        csrf_check();
        $act = (string)post('action');
        if ($act === 'password') {
            $row = db_one('SELECT password_hash FROM users WHERE id = ?', [$u['id']]);
            $next = (string)post('next');
            if (!password_verify((string)post('current'), $row['password_hash'])) flash('err', 'Mot de passe actuel incorrect.');
            elseif ($next !== (string)post('confirm')) flash('err', 'Les deux nouveaux mots de passe ne correspondent pas.');
            elseif ($p = password_problem($next)) flash('err', $p);
            else {
                db_exec('UPDATE users SET password_hash = ?, session_version = session_version + 1 WHERE id = ?', [password_hash($next, PASSWORD_DEFAULT), $u['id']]);
                trusted_devices_forget($u['id']);
                logout();
                start_session();
                flash('ok', 'Mot de passe modifié. Reconnectez-vous avec le nouveau.');
                redirect('/admin/login/');
            }
        } elseif ($act === '2fa_start') {
            $_SESSION['totp_setup'] = totp_new_secret();
            redirect('/admin/compte/#deux-facteurs');
        } elseif ($act === '2fa_confirm') {
            $secret = (string)($_SESSION['totp_setup'] ?? '');
            $step = $secret !== '' ? totp_match($secret, (string)post('code')) : null;
            if ($step === null) {
                flash('err', 'Code incorrect : vérifiez l\'heure de votre téléphone et saisissez le code affiché maintenant.');
            } else {
                [$codes, $hashes] = backup_codes_generate();
                db_exec('UPDATE users SET totp_secret = ?, totp_last_step = ?, backup_codes = ? WHERE id = ?', [$secret, $step, $hashes, $u['id']]);
                unset($_SESSION['totp_setup']);
                trusted_devices_forget($u['id']);
                trusted_device_remember($u['id']);
                $_SESSION['backup_codes_show'] = $codes;
                flash('ok', 'Double authentification activée. Notez vos codes de secours maintenant.');
            }
            redirect('/admin/compte/#deux-facteurs');
        } elseif ($act === '2fa_cancel') {
            unset($_SESSION['totp_setup']);
            redirect('/admin/compte/#deux-facteurs');
        } elseif ($act === '2fa_backup' || $act === '2fa_disable') {
            $row = db_one('SELECT password_hash FROM users WHERE id = ?', [$u['id']]);
            if (!password_verify((string)post('current'), $row['password_hash'])) {
                flash('err', 'Mot de passe incorrect.');
            } elseif ($act === '2fa_backup') {
                [$codes, $hashes] = backup_codes_generate();
                db_exec('UPDATE users SET backup_codes = ? WHERE id = ?', [$hashes, $u['id']]);
                $_SESSION['backup_codes_show'] = $codes;
                flash('ok', 'Nouveaux codes de secours générés : les anciens ne fonctionnent plus.');
            } else {
                db_exec('UPDATE users SET totp_secret = NULL, totp_last_step = NULL, backup_codes = NULL WHERE id = ?', [$u['id']]);
                trusted_devices_forget($u['id']);
                flash('ok', 'Double authentification désactivée.');
            }
            redirect('/admin/compte/#deux-facteurs');
        } elseif ($act === 'devices_forget') {
            trusted_devices_forget($u['id']);
            setcookie(TRUSTED_COOKIE, '', ['expires' => time() - 3600, 'path' => '/admin/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Strict']);
            flash('ok', 'Tous les appareils de confiance ont été oubliés : le code sera redemandé à la prochaine connexion.');
            redirect('/admin/compte/#deux-facteurs');
        } elseif (!is_admin($u)) {
            flash('err', 'La gestion des comptes est réservée aux administrateurs.');
        } elseif ($act === '2fa_reset') {
            $id = (int)post('id');
            if ($id === $u['id']) flash('err', 'Utilisez la section « Double authentification » pour votre propre compte.');
            else {
                db_exec('UPDATE users SET totp_secret = NULL, totp_last_step = NULL, backup_codes = NULL, session_version = session_version + 1 WHERE id = ?', [$id]);
                trusted_devices_forget($id);
                flash('ok', 'Double authentification réinitialisée pour ce compte : la personne pourra la réactiver depuis « Mon compte ».');
            }
        } elseif ($act === 'suspend' || $act === 'unsuspend' || $act === 'send_reset') {
            $id = (int)post('id');
            $t = db_one('SELECT id, email, name, role, suspended_at FROM users WHERE id = ?', [$id]);
            if (!$t) flash('err', 'Compte introuvable.');
            elseif ($id === $u['id']) flash('err', 'Action impossible sur votre propre compte.');
            elseif ($act === 'suspend') {
                if ($t['role'] === 'admin') flash('err', 'Un compte administrateur ne peut pas être suspendu.');
                elseif (suspend_user($id, 'Suspendu par ' . ($u['name'] ?: $u['email']), $u['name'] ?: $u['email'])) flash('ok', 'Compte suspendu : ses sessions sont fermées et il ne peut plus se connecter.');
                else flash('err', 'Ce compte est déjà suspendu.');
            } elseif ($act === 'unsuspend') {
                unsuspend_user($id);
                flash('ok', 'Compte réactivé. Le compteur de tentatives est remis à zéro.');
            } elseif ($t['suspended_at']) {
                flash('err', 'Ce compte est suspendu : réactivez-le avant d\'envoyer un lien.');
            } elseif ((int)db_val('SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at > ?', [$id, gmdate('Y-m-d H:i:s', time() - RESET_MIN_INTERVAL)])) {
                flash('err', 'Un lien vient déjà d\'être envoyé à ce compte : patientez 2 minutes.');
            } else {
                $sent = reset_issue($t, client_ip(), $u['name'] ?: $u['email']);
                flash($sent ? 'ok' : 'err', $sent ? 'Lien de réinitialisation envoyé à ' . $t['email'] . ' (valable 30 minutes).' : 'L\'envoi de l\'e-mail a échoué : vérifiez la configuration d\'envoi.');
            }
        } elseif ($act === 'invite') {
            $email = mb_strtolower(clean_text(post('email'), 190));
            $role = (string)post('role');
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) flash('err', 'Adresse e-mail invalide.');
            elseif ($email !== '' && db_val('SELECT COUNT(*) FROM users WHERE email = ?', [$email])) flash('err', 'Un compte existe déjà avec cette adresse.');
            else {
                $tok = create_invitation($role, $email, (string)post('name'), $u['id']);
                // Le lien n'est affiché qu'une fois (seule son empreinte est conservée) ; adresse fixée par config.php, pas par l'en-tête Host
                $url = abs_url('/admin/installation/?invitation=' . $tok);
                $_SESSION['new_invite'] = ['url' => $url, 'role' => $role, 'email' => $email, 'mailed' => false];
                if ($email !== '' && post('send_mail')) {
                    $name = clean_text(post('name'), 100);
                    $_SESSION['new_invite']['mailed'] = send_mail($email, 'Votre accès à l\'administration du site Autosan',
                        'Bonjour' . ($name ? " $name" : '') . ",\n\n" . ($u['name'] ?: $u['email']) . " vous invite à gérer le site autosan.be en tant que "
                        . mb_strtolower(ROLES[$role] ?? 'Rédacteur') . ".\n\nPour créer votre compte et choisir votre mot de passe, ouvrez ce lien personnel "
                        . "(valable " . INVITATION_DAYS . " jours, utilisable une seule fois) :\n$url\n\nSi vous ne vous attendiez pas à ce message, ignorez-le simplement.\n");
                }
                flash('ok', 'Invitation créée. Copiez le lien ci-dessous et envoyez-le : il est valable ' . INVITATION_DAYS . ' jours et ne fonctionne qu\'une fois.');
            }
        } elseif ($act === 'revoke') {
            db_exec('DELETE FROM invitations WHERE id = ? AND used_at IS NULL', [(int)post('id')]);
            flash('ok', 'Invitation annulée.');
        } elseif ($act === 'role') {
            $id = (int)post('id');
            $role = (string)post('role');
            if ($id === $u['id']) flash('err', 'Vous ne pouvez pas modifier votre propre rôle.');
            elseif (!isset(ROLES[$role])) flash('err', 'Rôle inconnu.');
            else {
                // session_version + 1 : l'utilisateur est déconnecté et reprend ses nouveaux droits à la reconnexion
                db_exec('UPDATE users SET role = ?, session_version = session_version + 1 WHERE id = ?', [$role, $id]);
                flash('ok', 'Rôle modifié.');
            }
        } elseif ($act === 'add') {
            $email = mb_strtolower(clean_text(post('email'), 190));
            $pw = (string)post('password');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) flash('err', 'Adresse e-mail invalide.');
            elseif ($p = password_problem($pw)) flash('err', $p);
            elseif (db_val('SELECT COUNT(*) FROM users WHERE email = ?', [$email])) flash('err', 'Ce compte existe déjà.');
            else { create_user($email, (string)post('name'), $pw, (string)post('role')); flash('ok', "Compte $email créé."); }
        } elseif ($act === 'delete') {
            $id = (int)post('id');
            if ($id === $u['id']) flash('err', 'Vous ne pouvez pas supprimer votre propre compte.');
            else { db_exec('DELETE FROM users WHERE id = ?', [$id]); flash('ok', 'Compte supprimé.'); }
        }
        redirect('/admin/compte/');
    }
    $users = is_admin($u) ? db_all('SELECT id, email, name, role, last_login_at, suspended_at, suspended_reason, totp_secret IS NOT NULL AS has2fa FROM users ORDER BY id') : [];
    $me2fa = db_one('SELECT totp_secret, backup_codes FROM users WHERE id = ?', [$u['id']]);
    $twofa = [
        'enabled' => !empty($me2fa['totp_secret']),
        'backupLeft' => count(json_decode((string)($me2fa['backup_codes'] ?? ''), true) ?: []),
        'setup' => empty($me2fa['totp_secret']) && !empty($_SESSION['totp_setup']) ? ['secret' => $_SESSION['totp_setup'], 'uri' => totp_uri($_SESSION['totp_setup'], $u['email'])] : null,
        'codes' => $_SESSION['backup_codes_show'] ?? null,
        'devices' => db_all('SELECT label, created_at, last_used_at, expires_at FROM trusted_devices WHERE user_id = ? AND expires_at > ? ORDER BY last_used_at DESC', [$u['id'], now()]),
    ];
    unset($_SESSION['backup_codes_show']);
    $invites = is_admin($u) ? db_all('SELECT id, role, email, name, created_at, expires_at FROM invitations WHERE used_at IS NULL AND expires_at > ? ORDER BY id DESC', [now()]) : [];
    $newInvite = $_SESSION['new_invite'] ?? null;
    unset($_SESSION['new_invite']);
    return admin_layout(is_admin($u) ? 'Comptes' : 'Mon compte', render('admin/account', ['users' => $users, 'me' => $u, 'invites' => $invites, 'newInvite' => $newInvite, 'twofa' => $twofa]), $u);
}

/* ============================ Statistiques ============================ */

function admin_stats(): string
{
    $u = require_admin();
    $days = (int)($_GET['periode'] ?? 30);
    if (!in_array($days, [7, 30, 90, 365], true)) $days = 30;
    return admin_layout('Statistiques', render('admin/stats', ['r' => stats_report($days)]), $u);
}

/* ============================ Outils : sauvegarde & MySQL ============================ */

function admin_tools(): string
{
    $u = require_full_admin();
    $result = null;
    if (request_method() === 'POST') {
        csrf_check();
        $act = (string)post('action');
        if ($act === 'backup') {
            header('Content-Type: application/sql; charset=utf-8');
            header('Content-Disposition: attachment; filename="autosan-sauvegarde-' . date('Y-m-d-His') . '.sql"');
            echo db_dump_sql();
            exit;
        }
        if ($act === 'download_backup') {
            $name = basename((string)post('file'));
            $path = autobackup_dir() . '/' . $name;
            if (!preg_match('/^autosan-[0-9]{4}(-[0-9]{2}){2}-[0-9]{6}(-[a-f0-9]{8})?\.(sqlite|sql)\.gz$/', $name) || !is_file($path)) { flash('err', 'Sauvegarde introuvable.'); redirect('/admin/outils/'); }
            header('Content-Type: application/gzip');
            header('Content-Disposition: attachment; filename="' . $name . '"');
            header('Content-Length: ' . filesize($path));
            readfile($path);
            exit;
        }
        if ($act === 'mysql') {
            if (db_driver() === 'mysql') {
                flash('err', 'Le site utilise déjà MySQL.');
            } else {
                $m = (array)config('db.mysql', []);
                try {
                    $counts = db_copy_to_mysql($m);
                    $total = array_sum($counts);
                    flash('ok', "Migration réussie : $total lignes copiées vers MySQL. Dernière étape : dans config.php, remplacez 'driver' => 'sqlite' par 'driver' => 'mysql'.");
                } catch (Throwable $e) {
                    flash('err', 'Migration impossible : ' . ($e instanceof PDOException ? 'connexion ou requête MySQL refusée (' . $e->getMessage() . ')' : $e->getMessage()));
                }
            }
            redirect('/admin/outils/');
        }
    }
    return admin_layout('Outils', render('admin/tools', ['backups' => autobackup_list(), 'driver' => db_driver(), 'mysql' => (array)config('db.mysql', [])]), $u);
}
