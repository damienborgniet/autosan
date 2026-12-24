<?php
declare(strict_types=1);

require APP_DIR . '/site.php';
require APP_DIR . '/admin.php';

$path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$method = request_method();

// Les URLs du site se terminent par un slash (comme sur WordPress)
if ($path !== '/' && !str_ends_with($path, '/') && !preg_match('/\.(xml|txt|jpg)$/', $path)) {
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    redirect($path . '/' . ($qs !== '' ? '?' . $qs : ''), 301);
}

$routes = [
    // ---- Site public ----
    ['GET', '#^/$#', 'site_home'],
    ['GET', '#^/occasions/$#', 'site_cars'],
    ['GET', '#^/occasions/([a-z0-9-]+)/$#', 'site_car'],
    ['GET', '#^/media/share/([a-z0-9-]+)-([a-f0-9]{8})\.jpg$#', 'site_share_image'],
    ['GET', '#^/details-occasion/$#', 'site_legacy_car'],
    ['GET', '#^/stock-occasions/$#', fn() => redirect('/occasions/', 301)],
    ['GET|POST', '#^/reprise-de-voitures/$#', 'site_reprise'],
    ['GET', '#^/contactez-nous/$#', 'site_contact'],
    ['GET', '#^/(services-2|gardiennage-vehicule-2|garanties|mentions-legales|mes-droits-rgpd)/$#', 'site_simple_page'],
    ['GET', '#^/sitemap\.xml$#', 'site_sitemap'],
    ['GET', '#^/(sitemap_index|page-sitemap)\.xml$#', fn() => redirect('/sitemap.xml', 301)],
    ['GET', '#^/robots\.txt$#', 'site_robots'],
    ['POST', '#^/stats/vue/$#', 'stats_collect'],
    ['POST', '#^/stats/duree/$#', 'stats_duration'],
    ['GET', '#^/(wp-admin|wp-login\.php)/#', fn() => redirect('/admin/', 302)],

    // ---- Administration ----
    ['GET|POST', '#^/admin/login/$#', 'admin_login'],
    ['GET|POST', '#^/admin/installation/$#', 'admin_install'],
    ['GET|POST', '#^/admin/verification/$#', 'admin_2fa'],
    ['GET|POST', '#^/admin/mot-de-passe-oublie/$#', 'admin_forgot'],
    ['GET|POST', '#^/admin/nouveau-mot-de-passe/$#', 'admin_reset'],
    ['POST', '#^/admin/logout/$#', 'admin_logout'],
    ['GET', '#^/admin/$#', 'admin_dashboard'],
    ['GET', '#^/admin/vehicules/$#', 'admin_cars'],
    ['GET', '#^/admin/vehicules/nouveau/$#', 'admin_car_edit'],
    ['GET', '#^/admin/vehicules/([a-f0-9-]{36})/$#', 'admin_car_edit'],
    ['POST', '#^/admin/vehicules/enregistrer/$#', 'admin_car_save'],
    ['GET', '#^/admin/vehicules/([a-f0-9-]{36})/partage/$#', 'admin_car_share'],
    ['GET', '#^/admin/vehicules/([a-f0-9-]{36})/photo/([a-f0-9-]{36})\.jpg$#', 'admin_car_photo'],
    ['GET', '#^/admin/pages/$#', 'admin_pages'],
    ['GET|POST', '#^/admin/pages/([a-z]+)/$#', 'admin_page_edit'],
    ['GET|POST', '#^/admin/reglages/$#', 'admin_settings'],
    ['GET', '#^/admin/medias/$#', 'admin_media'],
    ['GET', '#^/admin/demandes/$#', 'admin_submissions'],
    ['GET', '#^/admin/demandes/export/$#', 'admin_submissions_export'],
    ['POST', '#^/admin/demandes/(\d+)/(lu|nonlu|supprimer|renvoyer)/$#', 'admin_submission_action'],
    ['GET|POST', '#^/admin/compte/$#', 'admin_account'],
    ['GET|POST', '#^/admin/outils/$#', 'admin_tools'],
    ['GET', '#^/admin/statistiques/$#', 'admin_stats'],
    ['GET', '#^/admin/vehicules/autoscout/$#', 'admin_autoscout'],
    ['POST', '#^/admin/api/autoscout/import/$#', 'api_autoscout_import'],
    // API JSON utilisée par l'interface d'administration
    ['GET', '#^/admin/api/media/$#', 'api_media_list'],
    ['POST', '#^/admin/api/upload/$#', 'api_upload'],
    ['POST', '#^/admin/api/upload-video/$#', 'api_upload_video'],
    ['POST', '#^/admin/api/upload-video-poster/$#', 'api_upload_video_poster'],
    ['POST', '#^/admin/api/media/alt/$#', 'api_media_alt'],
    ['POST', '#^/admin/api/media/delete/$#', 'api_media_delete'],
    ['POST', '#^/admin/api/cars/status/$#', 'api_car_status'],
    ['POST', '#^/admin/api/cars/reorder/$#', 'api_cars_reorder'],
    ['POST', '#^/admin/api/cars/delete/$#', 'api_car_delete'],
];

foreach ($routes as [$methods, $pattern, $handler]) {
    if (preg_match($pattern, $path, $m)) {
        if (!in_array($method, explode('|', $methods), true) && !($method === 'HEAD' && str_contains($methods, 'GET'))) {
            http_response_code(405);
            header('Allow: ' . str_replace('|', ', ', $methods));
            exit('Méthode non autorisée');
        }
        array_shift($m);
        echo $handler(...$m);
        exit;
    }
}

echo site_not_found();
