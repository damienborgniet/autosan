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

    // Facultatif : clé API Claude (Anthropic, https://console.anthropic.com) pour reconnaître
    // la marque et le modèle d'après la première photo dans le formulaire d'annonce.
    // Payant à l'usage (une fraction de centime par photo). Vide = fonction désactivée.
    'anthropic_api_key' => '',

    // E-mail d'expédition des notifications (doit appartenir au domaine du site sur OVH)
    'mail_from' => 'no-reply@autosan.be',

    // Afficher les erreurs PHP (uniquement en local)
    'debug' => false,
];
