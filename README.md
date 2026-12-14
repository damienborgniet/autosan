# Autosan — site web et CMS (PHP)

Refonte du site WordPress www.autosan.be, sans WordPress : même design, mêmes contenus, mêmes URLs et même SEO, avec un CMS intégré pour gérer les textes, les images et le stock de véhicules d'occasion (qui ne dépend plus d'AutoScout24).

Conçu pour un **hébergement mutualisé OVH** :
- PHP 8.1 ou plus récent, sans framework ni Composer ;
- base de données dans un fichier (**SQLite**) par défaut, migrable vers **MySQL** en un clic depuis l'admin ;
- aucune commande à lancer sur le serveur : un simple envoi par FTP suffit.

## Lancer le site en local (Windows)

Un PHP portable est fourni dans `.tools/php` (non versionné). Ailleurs, n'importe quel PHP 8.1+ avec les extensions `pdo_sqlite`, `gd` (avec WebP), `mbstring` et `fileinfo` convient.

```bash
cp config.sample.php config.php          # puis renseignez setup_token (et 'debug' => true en local)
.tools/php/php.exe -S localhost:8000 -t public public/index.php
```

- Site : http://localhost:8000
- Admin : http://localhost:8000/admin/

Au premier lancement, la base `data/autosan.sqlite` est créée automatiquement et remplie avec les contenus repris de l'ancien site (pages, réglages, 11 véhicules, 217 images).

Pour créer le premier compte admin, au choix :
- dans le navigateur, sur `/admin/installation/`, avec le jeton `setup_token` de `config.php` ;
- en ligne de commande : `.tools/php/php.exe scripts/create-admin.php vous@domaine.be "Votre nom"`

## Mise en ligne sur OVH (mutualisé)

1. **Préparer `config.php`** à partir de `config.sample.php` :
   - `'site_url' => 'https://www.autosan.be'`
   - `'public_dir' => __DIR__ . '/www'`
   - `'setup_token'` : une longue valeur aléatoire (vous la viderez après l'installation)
   - `'mail_from'` : une adresse du domaine (ex. `no-reply@autosan.be`), sinon OVH bloque l'envoi
   - `'debug' => false`
2. **Envoyer les fichiers par FTP** (FileZilla) à la racine de l'hébergement :
   ```
   /                    ← racine FTP de l'hébergement
   ├── .ovhconfig       ← fixe PHP 8.3
   ├── config.php
   ├── app/
   ├── data/            ← doit être accessible en écriture (droits 755 par défaut OK)
   └── www/             ← CONTENU du dossier public/ (index.php, .htaccess, assets/, media/, favicons)
   ```
   Le code (`app/`), la configuration et la base (`data/`) restent **hors** du dossier public `www/`.
3. **Créer le compte admin** : ouvrez `https://www.autosan.be/admin/installation/`, saisissez le jeton et créez votre compte. Videz ensuite `setup_token` dans `config.php`.
4. **HTTPS** : une fois le certificat SSL actif (espace client OVH, gratuit), décommentez dans `www/.htaccess` les 3 lignes de redirection vers `https://www`.
5. **Vérifier** les redirections des anciennes URLs, par exemple `/details-occasion/?car=fe7e18cd-0764-44b3-9c17-9c6f44628816` doit renvoyer vers `/occasions/audi-a3-…/`. Soumettez ensuite `https://www.autosan.be/sitemap.xml` dans la Google Search Console.

**Sauvegarde automatique** : une copie de la base est faite lors d'une visite, au plus une fois par 24 h (sans cron), dans `data/backups/` (hors du dossier public, 14 conservées). Liste et téléchargement dans admin → *Sauvegarde & base*. Désactivable avec `'autobackup' => false` dans `config.php`.

**Sauvegardes manuelles** : admin → *Sauvegarde & base* → *Télécharger une sauvegarde (.sql)*, plus le dossier `www/media/` par FTP. Avec SQLite, copier le dossier `data/` suffit aussi.

## Déploiement automatique (GitHub Actions)

Chaque push sur `main` vérifie la syntaxe PHP puis envoie le site par FTP (workflow `.github/workflows/deploy.yml`). Il peut aussi être lancé à la main : onglet *Actions* → *Déploiement OVH* → *Run workflow*.

1. Dans GitHub : *Settings → Secrets and variables → Actions → New repository secret*, créer `FTP_SERVER`, `FTP_USERNAME` et `FTP_PASSWORD`.
2. Créer **une seule fois** `config.php` sur le serveur (jamais versionné, jamais écrasé par le déploiement) en suivant la rubrique « Mise en ligne sur OVH ».
3. Le déploiement envoie `app/` → `/app/`, `public/` → `/www/`, plus `.ovhconfig` et `data/.htaccess` à la racine. La base (`data/*.sqlite`) et les photos envoyées depuis le CMS ne sont jamais touchées.

Au tout premier déploiement (ni `media/` ni fichier de suivi sur le serveur), `www/` est vidé de l'ancien site, **sauf le dossier `www/backup/`** qui doit exister (sinon le nettoyage est annulé). Ce nettoyage ne se reproduit jamais ensuite. `/backup/` n'est de toute façon jamais servi par le web (règle dans `.htaccess`).

Le premier déploiement envoie tous les fichiers (plusieurs centaines d'images) et peut durer quelques minutes ; les suivants n'envoient que ce qui a changé.

## Passer à MySQL

Le site fonctionne en SQLite (un fichier). Pour passer à MySQL :

1. Créez une base MySQL vide (OVH : Hébergement → Bases de données).
2. Renseignez ses accès dans `config.php`, rubrique `'mysql'`, **sans changer** `'driver'`.
3. Admin → *Sauvegarde & base* → **Copier les données vers MySQL** : tables créées et données copiées dans une transaction.
4. Dans `config.php`, remplacez `'driver' => 'sqlite'` par `'driver' => 'mysql'`.

Le code n'utilise que du SQL commun aux deux moteurs. Les schémas sont dans `app/schema/sqlite.sql` et `app/schema/mysql.sql`. Une installation neuve directement en MySQL fonctionne aussi : avec `'driver' => 'mysql'` et une base vide, les tables et les contenus initiaux sont créés au premier affichage.

## Ce qui est repris de l'ancien site

- **Pages** : Accueil, Stock occasions, fiche véhicule, Reprise de voitures (formulaire), Services, Gardiennage véhicule, Garanties, Contactez-nous (carte uMap, coordonnées, horaires), Mentions légales, Mes droits RGPD, bandeau cookies.
- **Design** : police Work Sans (hébergée sur le site, aucun appel à Google Fonts), couleurs, tailles et espacements mesurés sur l'original, diaporama de la section Historique, galerie de la fiche véhicule (flèches, miniatures, défilement automatique). Entièrement responsive, avec un menu mobile plein écran.
- **SEO** : mêmes URLs avec slash final, titres `Page - Autosan`, meta descriptions, canonical, Open Graph, Twitter card, robots.txt, sitemap.xml avec images, données structurées (AutoDealer, Car + Offer, ItemList, fil d'Ariane).
- **Redirections permanentes (301)** :
  - `/details-occasion/?car=<id AutoScout24>` → nouvelle fiche ;
  - `/stock-occasions/` → `/occasions/` ;
  - `/sitemap_index.xml` → `/sitemap.xml`.

## CMS (`/admin/`)

- **Véhicules** : ajout, modification, statut (en ligne / brouillon / vendu), « À la une », ordre d'affichage, photos (envoi multiple, glisser-déposer, photo principale), description, équipements, adresse de la fiche.
- **Pages & textes** : tous les textes et images de chaque page, avec un bloc SEO (titre, description avec aperçu Google, image de partage).
- **Images** : bibliothèque et texte alternatif. La suppression est refusée si l'image est utilisée.
- **Partage Facebook** : bouton « Partager » sur chaque véhicule. Il prépare le lien à partager (aperçu automatique avec un collage 1200×630 des photos, fabriqué par le serveur dans `media/share/`), le texte de la publication à copier et les photos en JPEG à télécharger pour un carrousel. Aucune clé d'accès Facebook n'est nécessaire ; l'aperçu ne fonctionne qu'avec le site en ligne.
- **Demandes de reprise** : formulaires reçus (aussi envoyés par e-mail), lu / non lu.
- **Coordonnées & réglages** : adresse, téléphones, horaires, réseaux sociaux, logo, destinataire des formulaires, bandeau cookies.
- **Statistiques** : visites, visiteurs uniques, pages vues, durée des visites, temps par page, pages les plus vues, sources, appareils, visiteurs qui reviennent (7 jours à 12 mois). Mesure maison sans cookie : voir ci-dessous.
- **Comptes** : mot de passe, invitations, rôles, suppression des comptes.
- **Sauvegarde & base** : export SQL, migration vers MySQL.

### Formulaire d'annonce

Formulaire en 6 étapes, photos en premier : marques et modèles en un clic (+ « Autre… » en saisie libre), curseurs doublés de champs modifiables à la main (prix, km, année, puissance, consommation, CO₂), carburant / boîte / carrosserie / portes / places en boutons, pastilles de couleur, équipements courants à cocher.

### Import AutoScout24

Véhicules → « Importer depuis AutoScout24 » : liste les annonces de la page AutoScout24 du garage absentes du site (identifiant AutoScout24 = `legacy_id`) et les importe avec le statut **Désactivée** (non visible). Adresse de la page réglable dans Coordonnées & réglages.

### Rôles et invitations

- **Administrateur** : tout.
- **Rédacteur** : véhicules (et partage), pages & textes, images, demandes, statistiques, coordonnées & réglages, son propre mot de passe. Pas d'accès aux comptes ni à « Sauvegarde & base ».

Pour ajouter quelqu'un : Admin → *Comptes* → *Inviter un utilisateur*. Le lien généré (`/admin/installation/?invitation=…`) est valable 7 jours, ne fonctionne qu'une fois et n'est affiché qu'une fois (seule son empreinte est stockée). La personne y choisit elle-même son mot de passe. `setup_token` ne sert plus qu'à créer le tout premier compte.

### Statistiques et vie privée (RGPD / ePrivacy, Belgique)

- Aucun cookie ni stockage dans le navigateur pour les chiffres de base, aucun service tiers, aucune adresse IP enregistrée.
- Identifiant de visiteur = empreinte (IP + navigateur + sel aléatoire du jour) ; le sel est effacé après 48 h, d'où des visiteurs uniques comptés par jour.
- « Visiteurs qui reviennent » : uniquement si le visiteur a cliqué « Accepter » dans le bandeau cookies (le navigateur garde la date de sa dernière visite).
- Do Not Track / Global Privacy Control respectés, robots et administrateurs connectés exclus, données brutes effacées après 13 mois.
- À mentionner dans la page « Mes droits RGPD » (finalité : statistiques de fréquentation ; base : intérêt légitime ; données : pages vues, site d'origine, type d'appareil ; conservation 13 mois ; pas de transfert à des tiers).

## Sécurité

- **Mots de passe** : `password_hash` (bcrypt), 12 caractères minimum.
- **Session** :
  - cookie `HttpOnly`, `SameSite=Strict`, `Secure` en HTTPS ;
  - identifiant régénéré à la connexion ;
  - expiration après 8 h d'inactivité ;
  - changer son mot de passe déconnecte ses autres sessions.
- **Connexion** : blocage progressif, par IP et par e-mail : 3 échecs → 15 min, 3 de plus → 24 h, 3 de plus → compte suspendu (réactivable par un administrateur, tous les administrateurs sont prévenus par e-mail). Une connexion réussie remet les compteurs à zéro. Les comptes administrateur ne sont jamais suspendus (blocage 24 h au maximum).
- **Comptes** (administrateur) : suspendre / réactiver un compte non administrateur, envoyer un lien de réinitialisation de mot de passe à un compte.
- **Requêtes de l'admin** : chaque action vérifie la session et un jeton CSRF, et refuse les requêtes venant d'un autre site.
- **Textes riches** : HTML nettoyé côté serveur par liste blanche. Scripts, attributs `on…`, liens `javascript:` et images insérées sont supprimés.
- **Images envoyées** :
  - décodées puis ré-encodées en WebP par GD : un faux fichier image est refusé et les métadonnées EXIF/GPS supprimées ;
  - 20 Mo maximum ;
  - le dossier `media/` n'exécute aucun script.
- **Formulaire public** : validation serveur, champ piège et délai minimal anti-robot, 5 envois par heure et par IP.
- **En-têtes HTTP** : CSP stricte (aucun script externe), `X-Frame-Options: DENY`, `nosniff`, HSTS en HTTPS. L'admin est en `noindex` / `no-store`.
- **Fichiers protégés** : `app/`, `data/` et `config.php` sont hors du dossier public, avec en plus un `.htaccess` « deny » dans chacun.

## Structure

```
app/
  bootstrap.php, routes.php     démarrage et routage
  site.php, admin.php            pages publiques et administration
  admin_fields.php               formulaires générés depuis le schéma des contenus
  lib/                           base de données, contenus, images, véhicules, SEO, auth, e-mail
  views/site, views/admin        gabarits HTML
  schema/                        tables SQLite et MySQL
  seed/seed.sql                  contenus repris de l'ancien site (installés au premier lancement)
public/                          racine web (→ www/ sur OVH)
  index.php, .htaccess
  assets/                        CSS, JS, polices
  media/                         images optimisées (WebP)
data/                            base SQLite (créée automatiquement)
scripts/create-admin.php         création d'un compte en ligne de commande
seed/                            sources de l'import (photos originales non versionnées)
config.sample.php                modèle de configuration
```
