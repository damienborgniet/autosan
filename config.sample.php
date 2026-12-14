<?php
/**
 * Configuration du site Autosan.
 * Copiez ce fichier en « config.php » (au même endroit) puis adaptez les valeurs.
 * Ce fichier ne doit JAMAIS être placé dans le dossier public (www).
 */
return [
    // URL publique du site, sans slash final (sert aux canonicals, sitemap, Open Graph)
    'site_url' => 'https://www.autosan.be',

    // Dossier public servi par Apache. En local : public ; sur OVH : www
    'public_dir' => __DIR__ . '/public',

    // Base de données : 'sqlite' (fichier, aucune installation) ou 'mysql'
    'db' => [
        'driver' => 'sqlite',
        'sqlite_path' => __DIR__ . '/data/autosan.sqlite',
        'mysql' => [
            'host' => 'localhost',     // OVH : xxxxx.mysql.db
            'port' => 3306,
            'name' => '',
            'user' => '',
            'pass' => '',
        ],
    ],

    // Jeton demandé une seule fois pour créer le premier compte admin (/admin/installation/).
    // Mettez une longue valeur aléatoire, ou laissez vide pour désactiver l'installation web.
    'setup_token' => '',

    // E-mail d'expédition des notifications (doit appartenir au domaine du site sur OVH)
    'mail_from' => 'no-reply@autosan.be',

    // Envoi par API Resend (gratuit : 100 mails/jour). Clé créée sur resend.com. Sans domaine vérifié,
    // 'mail_from' doit valoir 'onboarding@resend.dev' et seul le propriétaire du compte Resend reçoit les mails.
    // 'mail_api' => ['key' => 're_...'],

    // Envoi SMTP authentifié (recommandé sur OVH : mail() est souvent bloqué ou classé en spam).
    // Créez la boîte no-reply@autosan.be (espace client OVH → E-mails) puis décommentez :
    // 'smtp' => ['host' => 'ssl0.ovh.net', 'port' => 465, 'secure' => 'ssl', 'user' => 'no-reply@autosan.be', 'pass' => '...'],

    // Afficher les erreurs PHP (uniquement en local)
    'debug' => false,
];
