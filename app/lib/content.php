<?php
declare(strict_types=1);

/*
 * Description des contenus éditables dans le CMS.
 * Les formulaires d'administration sont générés à partir de ces définitions,
 * et chaque enregistrement est validé/nettoyé avec ces mêmes définitions.
 *
 * Types : text, textarea, url, email, number, richtext, image, images, video, date, choice, group, list
 * « showIf » => ['champ', 'valeur'] : champ affiché dans l'admin seulement si le choix voisin vaut cette valeur.
 */

function f(string $type, string $name, string $label, array $extra = []): array
{
    return ['type' => $type, 'name' => $name, 'label' => $label] + $extra;
}

function simple_page_fields(): array
{
    return [
        f('text', 'title', 'Titre (H1)'),
        f('richtext', 'body', 'Texte'),
        f('image', 'image', 'Image sous le texte (optionnelle)'),
        f('url', 'imageLink', "Lien de l'image (optionnel)"),
        f('text', 'buttonLabel', 'Texte du bouton (optionnel)'),
        f('url', 'buttonUrl', 'Lien du bouton'),
    ];
}

/** Image ou vidéo (+ image d'attente) d'un bandeau. */
function banner_fields(): array
{
    return [
        // Sans choix enregistré (contenus antérieurs) : « vidéo » si une vidéo est présente
        f('choice', 'type', 'Type de fond', ['options' => ['image' => 'Image', 'video' => 'Vidéo'], 'default' => fn(array $src) => !empty($src['video']) ? 'video' : 'image']),
        f('image', 'image', 'Image de fond', ['showIf' => ['type', 'image']]),
        f('video', 'video', 'Vidéo de fond', ['showIf' => ['type', 'video'], 'help' => 'MP4, idéalement 10 à 30 s et moins de 15 Mo. Lue en boucle et sans son.']),
        f('image', 'poster', "Image d'attente de la vidéo (facultative)", ['showIf' => ['type', 'video'], 'help' => 'Affichée pendant le chargement et aux visiteurs qui limitent les animations ou les données. Sans image choisie : la première image de la vidéo.']),
    ];
}

/**
 * Bandeau à afficher un jour donné (AAAA-MM-JJ) : le temporaire pendant sa période (bornes comprises), sinon le principal.
 * Le temporaire exige au moins une date (pour ne pas remplacer le principal indéfiniment par oubli) et une image ou une vidéo.
 */
function current_banner(array $hero, string $today): array
{
    $t = $hero['temp'];
    $hasMedia = $t['type'] === 'video' ? $t['video'] !== '' && is_file(video_dir() . '/' . $t['video']) : $t['image'] !== '';
    $inPeriod = ($t['from'] !== '' || $t['to'] !== '')
        && ($t['from'] === '' || $today >= $t['from'])
        && ($t['to'] === '' || $today <= $t['to']);
    return $hasMedia && $inPeriod ? $t : $hero;
}

function page_defs(): array
{
    static $defs = null;
    if ($defs) return $defs;
    $defs = [
        'home' => ['label' => 'Accueil', 'path' => '/', 'fields' => [
            f('group', 'hero', 'Bandeau principal', ['fields' => [
                f('text', 'title', 'Titre (H1)'),
                f('text', 'subtitle', 'Sous-titre'),
                f('text', 'buttonLabel', 'Texte du bouton'),
                f('url', 'buttonUrl', 'Lien du bouton'),
                ...banner_fields(),
                f('group', 'temp', 'Fond temporaire (fêtes, promotion…)', ['fields' => [
                    f('date', 'from', 'Afficher à partir du', ['help' => 'Jour compris. Il faut au moins une des deux dates, sinon le fond temporaire n\'est pas affiché.']),
                    f('date', 'to', "Jusqu'au", ['help' => 'Jour compris. Ensuite, le fond habituel revient tout seul.']),
                    ...banner_fields(),
                ]]),
            ]]),
            f('group', 'intro', 'Présentation du garage', ['fields' => [
                f('text', 'title', 'Titre'),
                f('richtext', 'text', 'Texte'),
                f('image', 'image', 'Image'),
            ]]),
            f('group', 'expertise', 'Notre expertise', ['fields' => [
                f('text', 'title', 'Titre'),
                f('list', 'items', 'Blocs', ['itemLabel' => 'Bloc', 'max' => 12, 'fields' => [
                    f('image', 'icon', 'Icône'),
                    f('text', 'title', 'Titre'),
                    f('textarea', 'text', 'Texte'),
                ]]),
            ]]),
            f('group', 'history', 'Historique', ['fields' => [
                f('text', 'title', 'Titre'),
                f('richtext', 'text', 'Texte'),
                f('images', 'images', 'Diaporama (défilement automatique)'),
            ]]),
            f('group', 'cta', 'Bandeau reprise', ['fields' => [
                f('text', 'text', 'Texte'),
                f('text', 'buttonLabel', 'Texte du bouton'),
                f('url', 'buttonUrl', 'Lien du bouton'),
            ]]),
            f('group', 'stock', 'Module stock de véhicules', ['fields' => [
                f('text', 'title', 'Titre'),
                f('number', 'count', 'Nombre de véhicules affichés', ['help' => 'Les véhicules « À la une » passent en premier, puis l\'ordre du stock.']),
                f('text', 'buttonLabel', 'Texte du bouton'),
                f('url', 'buttonUrl', 'Lien du bouton'),
            ]]),
            f('group', 'guarantees', 'Garanties', ['fields' => [
                f('text', 'title', 'Titre'),
                f('textarea', 'text', 'Texte'),
                f('text', 'buttonLabel', 'Texte du bouton'),
                f('url', 'buttonUrl', 'Lien du bouton'),
                f('image', 'image', 'Image de fond'),
            ]]),
        ]],
        'occasions' => ['label' => 'Stock occasions', 'path' => '/occasions/', 'fields' => [
            f('text', 'title', 'Titre (H1)'),
            f('textarea', 'emptyText', 'Texte si aucun véhicule'),
            f('text', 'buttonLabel', 'Texte du bouton des véhicules'),
            f('text', 'backLabel', 'Texte du bouton retour (fiche véhicule)'),
        ]],
        'reprise' => ['label' => 'Reprise de voitures', 'path' => '/reprise-de-voitures/', 'fields' => [
            f('text', 'title', 'Titre (H1)'),
            f('richtext', 'intro', 'Texte au-dessus du formulaire'),
            f('textarea', 'successMessage', 'Message après envoi'),
        ]],
        'services' => ['label' => 'Services', 'path' => '/services-2/', 'fields' => simple_page_fields()],
        'gardiennage' => ['label' => 'Gardiennage véhicule', 'path' => '/gardiennage-vehicule-2/', 'fields' => simple_page_fields()],
        'garanties' => ['label' => 'Garanties', 'path' => '/garanties/', 'fields' => simple_page_fields()],
        'contact' => ['label' => 'Contactez-nous', 'path' => '/contactez-nous/', 'fields' => [
            f('text', 'title', 'Surtitre'),
            f('text', 'heading', 'Grand titre (H1) — vide = « Parlons de votre prochain véhicule. »'),
            f('textarea', 'intro', 'Texte sous le titre'),
            f('image', 'image', 'Photo du bandeau (vide = photo par défaut)'),
            f('url', 'mapUrl', 'Adresse de la carte intégrée (uMap / OpenStreetMap)'),
            f('richtext', 'extra', 'Texte complémentaire (optionnel)'),
        ]],
        'mentions' => ['label' => 'Mentions légales', 'path' => '/mentions-legales/', 'fields' => simple_page_fields()],
        'rgpd' => ['label' => 'Mes droits RGPD', 'path' => '/mes-droits-rgpd/', 'fields' => simple_page_fields()],
    ];
    return $defs;
}

/** URL des pages simples → clé de page */
const SIMPLE_PAGES = [
    'services-2' => 'services',
    'gardiennage-vehicule-2' => 'gardiennage',
    'garanties' => 'garanties',
    'mentions-legales' => 'mentions',
    'mes-droits-rgpd' => 'rgpd',
];

function settings_fields(): array
{
    return [
        f('group', 'identity', 'Identité', ['fields' => [
            f('text', 'siteName', 'Nom du site (suffixe des titres de page)'),
            f('image', 'logo', 'Logo (fond sombre)'),
            f('image', 'defaultOgImage', 'Image de partage par défaut (réseaux sociaux)'),
        ]]),
        f('group', 'company', 'Coordonnées', ['fields' => [
            f('text', 'name', 'Raison sociale'),
            f('text', 'contactPerson', 'Personne de contact'),
            f('text', 'street', 'Rue et numéro'),
            f('text', 'postalCode', 'Code postal'),
            f('text', 'city', 'Localité'),
            f('text', 'countryCode', 'Code pays (BE)'),
            f('text', 'vatNumber', "N° d'entreprise"),
            f('email', 'email', 'E-mail'),
            f('text', 'phone', 'Téléphone'),
            f('text', 'mobile', 'Mobile'),
        ]]),
        f('list', 'hours', "Heures d'ouverture", ['itemLabel' => 'Jour', 'max' => 7, 'fields' => [
            f('text', 'day', 'Jour (abrégé, ex. Lun.)'),
            f('textarea', 'slots', 'Plages (une par ligne, ex. 10:00-12:00) — vide = Fermé'),
        ]]),
        f('group', 'social', 'Réseaux sociaux', ['fields' => [
            f('url', 'facebook', 'Facebook'),
            f('url', 'instagram', 'Instagram'),
        ]]),
        f('group', 'forms', 'Formulaires', ['fields' => [
            f('email', 'notificationEmail', 'Adresse qui reçoit les demandes de reprise'),
        ]]),
        f('group', 'autoscout', 'AutoScout24', ['fields' => [
            f('url', 'dealerUrl', 'Page AutoScout24 du garage (liste de ses annonces) — vide = ' . AUTOSCOUT_DEFAULT_URL),
        ]]),
        f('group', 'cookies', 'Bandeau cookies', ['fields' => [
            f('textarea', 'text', 'Texte'),
            f('url', 'linkUrl', 'Lien « En savoir plus »'),
        ]]),
    ];
}

const FUELS = ['Essence', 'Diesel', 'Hybride essence', 'Hybride diesel', 'Plug-in hybride', 'Electrique', 'GPL (LPG)', 'CNG', 'Autre'];
const TRANSMISSIONS = ['Boîte manuelle', 'Boîte automatique', 'Semi-automatique'];
const VEHICLE_TYPES = ['Occasion', 'Neuf', 'Démonstration', 'Véhicule de collection', 'Oldtimer'];
/** Statuts d'une annonce. « published » et « sold » (affiché avec la mention VENDU à la place du prix) sont visibles sur le site public ; « draft », « disabled » et « invisible » ne le sont pas. */
const CAR_STATUSES = [
    'published' => 'En ligne',
    'draft' => 'Brouillon',
    'disabled' => 'Désactivée',
    'sold' => 'Vendu',
    'invisible' => 'Non visible',
];
const BODY_TYPES = ['', 'Berline', 'Break', 'Citadine', 'Coupé', 'Cabriolet', 'SUV / Tout-terrain', 'Monospace', 'Utilitaire', 'Autre'];

/** Valide et nettoie une valeur selon la définition des champs. */
function normalize_content(array $fields, $input): array
{
    $src = is_array($input) ? $input : [];
    $out = [];
    foreach ($fields as $fd) {
        $v = $src[$fd['name']] ?? null;
        switch ($fd['type']) {
            case 'text':
            case 'email':
                $out[$fd['name']] = clean_text($v, 500);
                break;
            case 'textarea':
                $out[$fd['name']] = clean_text($v, 5000);
                break;
            case 'url':
                $out[$fd['name']] = clean_url($v);
                break;
            case 'richtext':
                $out[$fd['name']] = is_string($v) ? clean_rich_text($v) : '';
                break;
            case 'image':
                $out[$fd['name']] = is_media_id($v) ? $v : '';
                break;
            case 'images':
                $out[$fd['name']] = is_array($v) ? array_values(array_slice(array_filter($v, 'is_media_id'), 0, 50)) : [];
                break;
            case 'video':
                $out[$fd['name']] = is_video_file($v) ? $v : '';
                break;
            case 'choice':
                $out[$fd['name']] = is_string($v) && isset($fd['options'][$v]) ? $v : $fd['default']($src);
                break;
            case 'date':
                $ok = is_string($v) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
                $out[$fd['name']] = $ok ? $v : '';
                break;
            case 'number':
                $out[$fd['name']] = max(0, min(1000, (int)$v));
                break;
            case 'group':
                $out[$fd['name']] = normalize_content($fd['fields'], $v);
                break;
            case 'list':
                $items = is_array($v) ? array_values($v) : [];
                $out[$fd['name']] = array_map(fn($it) => normalize_content($fd['fields'], $it), array_slice($items, 0, $fd['max'] ?? 100));
                break;
        }
    }
    return $out;
}

function is_media_id($v): bool
{
    return is_string($v) && (bool)preg_match('/^[a-f0-9-]{36}$/', $v);
}

function is_video_file($v): bool
{
    return is_string($v) && (bool)preg_match('/^[a-f0-9-]{36}\.mp4$/', $v);
}

function collect_media_ids(array $fields, $value): array
{
    $ids = [];
    foreach ($fields as $fd) {
        $v = is_array($value) ? ($value[$fd['name']] ?? null) : null;
        if ($fd['type'] === 'image' && is_string($v) && $v !== '') $ids[] = $v;
        if ($fd['type'] === 'images' && is_array($v)) array_push($ids, ...$v);
        if ($fd['type'] === 'group') array_push($ids, ...collect_media_ids($fd['fields'], $v));
        if ($fd['type'] === 'list' && is_array($v)) foreach ($v as $it) array_push($ids, ...collect_media_ids($fd['fields'], $it));
    }
    return $ids;
}

/* ---------------- Lecture / écriture ---------------- */

function get_settings(): array
{
    static $cache = null;
    if ($cache !== null) return $cache;
    $row = db_one('SELECT data FROM settings WHERE id = 1');
    return $cache = normalize_content(settings_fields(), $row ? json_decode($row['data'], true) : []);
}

function save_settings(array $input): void
{
    $data = json_encode(normalize_content(settings_fields(), $input), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (db_val('SELECT COUNT(*) FROM settings WHERE id = 1')) {
        db_exec('UPDATE settings SET data = ?, updated_at = ? WHERE id = 1', [$data, now()]);
    } else {
        db_exec('INSERT INTO settings (id, data, updated_at) VALUES (1, ?, ?)', [$data, now()]);
    }
}

function get_page(string $key): array
{
    static $cache = [];
    if (isset($cache[$key])) return $cache[$key];
    $def = page_defs()[$key] ?? null;
    if (!$def) throw new InvalidArgumentException("Page inconnue : $key");
    $row = db_one('SELECT * FROM pages WHERE page_key = ?', [$key]);
    return $cache[$key] = [
        'key' => $key,
        'seoTitle' => $row['seo_title'] ?? '',
        'seoDescription' => $row['seo_description'] ?? '',
        'ogImage' => $row['og_image'] ?? '',
        'content' => normalize_content($def['fields'], $row ? json_decode($row['content'], true) : []),
        'updatedAt' => $row['updated_at'] ?? now(),
    ];
}

function save_page(string $key, array $content, string $seoTitle, string $seoDesc, string $ogImage): void
{
    $def = page_defs()[$key];
    $normalized = normalize_content($def['fields'], $content);
    $json = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $params = [clean_text($seoTitle, 120), clean_text($seoDesc, 320), is_media_id($ogImage) && get_media($ogImage) ? $ogImage : '', $json, now(), $key];
    if (db_val('SELECT COUNT(*) FROM pages WHERE page_key = ?', [$key])) {
        db_exec('UPDATE pages SET seo_title = ?, seo_description = ?, og_image = ?, content = ?, updated_at = ? WHERE page_key = ?', $params);
    } else {
        db_exec('INSERT INTO pages (seo_title, seo_description, og_image, content, updated_at, page_key) VALUES (?, ?, ?, ?, ?, ?)', $params);
    }
}

/* ---------------- Aides à la saisie du formulaire d'annonce ---------------- */

/** Marques proposées en un clic, avec leurs modèles courants (le champ libre reste toujours possible). */
const CAR_MAKES_MODELS = [
    'Audi' => ['A1', 'A3', 'A4', 'A5', 'A6', 'Q2', 'Q3', 'Q5', 'Q7', 'Q8', 'e-tron', 'TT'],
    'BMW' => ['Série 1', 'Série 2', 'Série 3', 'Série 4', 'Série 5', 'X1', 'X2', 'X3', 'X5', 'i3', 'i4', 'iX'],
    'Citroën' => ['C1', 'C3', 'C3 Aircross', 'C4', 'C5 Aircross', 'Berlingo', 'SpaceTourer'],
    'Dacia' => ['Sandero', 'Duster', 'Jogger', 'Spring', 'Logan'],
    'Fiat' => ['500', '500X', 'Panda', 'Tipo', 'Doblo'],
    'Ford' => ['Fiesta', 'Focus', 'Puma', 'Kuga', 'Mondeo', 'Mustang', 'Transit', 'Tourneo Courier', 'Tourneo Connect'],
    'Hyundai' => ['i10', 'i20', 'i30', 'Kona', 'Tucson', 'Santa Fe', 'Ioniq'],
    'Jaguar' => ['E-Pace', 'F-Pace', 'F-Type', 'XE', 'XF'],
    'Kia' => ['Picanto', 'Rio', 'Ceed', 'Stonic', 'Niro', 'Sportage', 'Sorento', 'EV6'],
    'Land Rover' => ['Defender', 'Discovery', 'Discovery Sport', 'Range Rover', 'Range Rover Evoque', 'Range Rover Sport', 'Range Rover Velar'],
    'Mazda' => ['2', '3', '6', 'CX-3', 'CX-30', 'CX-5', 'MX-5'],
    'Mercedes-Benz' => ['Classe A', 'Classe B', 'Classe C', 'Classe E', 'CLA', 'GLA', 'GLB', 'GLC', 'GLE', 'A 35 AMG', 'C 180', 'CLA 180', 'Vito', 'Sprinter'],
    'MG' => ['MG3', 'MG4', 'ZS', 'HS', 'MGB', 'MGC'],
    'Mini' => ['Mini', 'Clubman', 'Countryman', 'Cabrio'],
    'Nissan' => ['Micra', 'Juke', 'Qashqai', 'X-Trail', 'Leaf'],
    'Opel' => ['Corsa', 'Astra', 'Mokka', 'Crossland', 'Grandland', 'Zafira'],
    'Peugeot' => ['108', '208', '308', '508', '2008', '3008', '5008', 'Partner', 'Rifter'],
    'Porsche' => ['911', 'Boxster', 'Cayman', 'Cayenne', 'Macan', 'Panamera', 'Taycan'],
    'Renault' => ['Twingo', 'Clio', 'Captur', 'Mégane', 'Arkana', 'Austral', 'Kadjar', 'Scénic', 'Kangoo', 'Zoe'],
    'Seat' => ['Ibiza', 'Leon', 'Arona', 'Ateca', 'Tarraco'],
    'Skoda' => ['Fabia', 'Scala', 'Octavia', 'Superb', 'Kamiq', 'Karoq', 'Kodiaq', 'Enyaq'],
    'Tesla' => ['Model 3', 'Model Y', 'Model S', 'Model X'],
    'Toyota' => ['Aygo', 'Yaris', 'Yaris Cross', 'Corolla', 'C-HR', 'RAV4', 'Prius'],
    'Volkswagen' => ['Up!', 'Polo', 'Golf', 'T-Roc', 'T-Cross', 'Tiguan', 'Touran', 'Passat', 'ID.3', 'ID.4', 'Caddy', 'Transporter'],
    'Volvo' => ['XC40', 'XC60', 'XC90', 'V40', 'V60', 'S60', 'V90'],
];

/** Équipements courants cochables (les autres se saisissent librement, un par ligne). */
const CAR_EQUIPMENT_COMMON = [
    'GPS', 'Apple CarPlay / Android Auto', 'Bluetooth', 'Climatisation automatique', 'Régulateur de vitesse',
    'Régulateur adaptatif', 'Caméra de recul', 'Capteurs de stationnement', 'Sièges chauffants', 'Sièges en cuir',
    'Toit panoramique', 'Jantes en alliage', 'Phares LED', 'Attelage', 'Hayon électrique', 'Démarrage sans clé',
    'Aide au maintien de voie', 'Vitres teintées',
];

/** Couleurs proposées en pastilles (nom → teinte d'affichage). */
const CAR_COLORS = [
    'Blanc' => '#ffffff', 'Noir' => '#111111', 'Gris' => '#7d8188', 'Argent' => '#c6c9ce', 'Bleu' => '#1f4fa3',
    'Rouge' => '#c8102e', 'Vert' => '#2e6b3a', 'Beige' => '#d8c8a8', 'Brun' => '#6b4a2f', 'Jaune' => '#f2c200', 'Orange' => '#e8731c',
];
