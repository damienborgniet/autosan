<?php
// Point d'entrée unique du site.
// Avec le serveur intégré de PHP (php -S), les fichiers existants sont servis tels quels.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (str_contains($file, '/.')) { http_response_code(403); exit; }
    if ($file !== __DIR__ . '/' && is_file($file) && !str_ends_with($file, '.php')) {
        return false;
    }
}

// Le code de l'application est à côté du dossier public (jamais dedans).
$app = is_dir(__DIR__ . '/../app') ? __DIR__ . '/../app' : __DIR__ . '/../autosan-app';
require $app . '/bootstrap.php';
require $app . '/routes.php';
