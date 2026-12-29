<?php
declare(strict_types=1);

define('APP_DIR', __DIR__);
define('ROOT_DIR', dirname(__DIR__));

$configFile = ROOT_DIR . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Configuration manquante : copiez config.sample.php en config.php et adaptez-le.');
}
$GLOBALS['config'] = require $configFile;

function config(string $key, $default = null)
{
    $v = $GLOBALS['config'];
    foreach (explode('.', $key) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) return $default;
        $v = $v[$k];
    }
    return $v;
}

error_reporting(E_ALL);
ini_set('display_errors', config('debug') ? '1' : '0');
ini_set('log_errors', '1');
date_default_timezone_set('Europe/Brussels');
mb_internal_encoding('UTF-8');

define('PUBLIC_DIR', rtrim((string)config('public_dir', ROOT_DIR . '/public'), '/\\'));
define('MEDIA_DIR', PUBLIC_DIR . '/media');
define('SITE_URL', rtrim((string)config('site_url', ''), '/'));

require APP_DIR . '/lib/helpers.php';
require APP_DIR . '/lib/db.php';
require APP_DIR . '/lib/sanitize.php';
require APP_DIR . '/lib/content.php';
require APP_DIR . '/lib/media.php';
require APP_DIR . '/lib/cars.php';
require APP_DIR . '/lib/seo.php';
require APP_DIR . '/lib/auth.php';
require APP_DIR . '/lib/mail.php';
require APP_DIR . '/lib/share.php';
require APP_DIR . '/lib/geo.php';
require APP_DIR . '/lib/stats.php';
require APP_DIR . '/lib/autoscout.php';
require APP_DIR . '/lib/password_reset.php';
require APP_DIR . '/lib/twofa.php';
require APP_DIR . '/lib/autobackup.php';

set_exception_handler(function (Throwable $e) {
    error_log((string)$e);
    if (!headers_sent()) http_response_code(500);
    if (config('debug')) {
        echo '<pre>' . e((string)$e) . '</pre>';
    } else {
        echo '<!doctype html><meta charset="utf-8"><title>Erreur</title><p style="font-family:sans-serif;padding:40px">Une erreur est survenue. Merci de réessayer dans quelques instants.</p>';
    }
});

send_security_headers();
autobackup_register();
