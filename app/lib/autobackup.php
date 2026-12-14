<?php
declare(strict_types=1);

/**
 * Sauvegarde automatique de la base, sans tâche planifiée (cron).
 *
 * - Déclenchée par une visite (page publique ou admin), au plus une fois par 24 h, APRÈS l'envoi de la réponse :
 *   le visiteur n'attend pas.
 * - Rangée hors du dossier public (par défaut data/backups/, jamais servi par le web ; un .htaccess « deny » y est ajouté).
 * - SQLite : copie cohérente du fichier (VACUUM INTO), compressée en .sqlite.gz. À restaurer en remplaçant data/autosan.sqlite.
 *   MySQL : export SQL compressé en .sql.gz.
 * - Les 14 dernières sauvegardes sont conservées ; les plus anciennes sont supprimées.
 * - En cas d'échec, une nouvelle tentative a lieu une heure plus tard et l'erreur est écrite dans le journal PHP.
 * - Désactivable dans config.php : 'autobackup' => false. Dossier : 'backup_dir' => '/chemin'.
 */
const AUTOBACKUP_EVERY = 86400;
const AUTOBACKUP_RETRY = 3600;
const AUTOBACKUP_KEEP = 14;

function autobackup_dir(): string
{
    return rtrim((string)config('backup_dir', ROOT_DIR . '/data/backups'), '/\\');
}

/** À appeler une fois au démarrage : programme la vérification à la fin de la requête. */
function autobackup_register(): void
{
    if (config('autobackup', true) === false || PHP_SAPI === 'cli') return;
    register_shutdown_function('autobackup_run_if_due');
}

function autobackup_run_if_due(): void
{
    $dir = autobackup_dir();
    $marker = $dir . '/.derniere';
    $mtime = @filemtime($marker);
    if ($mtime !== false && time() - $mtime < AUTOBACKUP_EVERY) return;   // une seule vérification de fichier par visite

    // La réponse est déjà partie : on termine le travail sans bloquer le visiteur
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    ignore_user_abort(true);
    @set_time_limit(300);

    try {
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) throw new RuntimeException("dossier $dir impossible à créer");
        if (!is_file($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
        if (!is_file($dir . '/index.html')) @file_put_contents($dir . '/index.html', '');

        // Un seul processus à la fois (deux visites simultanées)
        $lock = @fopen($dir . '/.verrou', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) return;
        clearstatcache(true, $marker);
        $mtime = @filemtime($marker);
        if ($mtime !== false && time() - $mtime < AUTOBACKUP_EVERY) return;   // déjà faite par un autre processus

        try {
            $file = autobackup_create($dir);
            touch($marker);
            autobackup_prune($dir);
            error_log('[autosan] Sauvegarde automatique créée : ' . basename($file));
        } catch (Throwable $e) {
            touch($marker, time() - AUTOBACKUP_EVERY + AUTOBACKUP_RETRY);   // nouvel essai dans une heure
            error_log('[autosan] Sauvegarde automatique en échec : ' . $e->getMessage());
        }
        flock($lock, LOCK_UN);
        fclose($lock);
    } catch (Throwable $e) {
        error_log('[autosan] Sauvegarde automatique impossible : ' . $e->getMessage());
        @touch($marker, time() - AUTOBACKUP_EVERY + AUTOBACKUP_RETRY);
    }
}

/** Crée la sauvegarde et renvoie son chemin. */
function autobackup_create(string $dir): string
{
    if (!function_exists('gzopen')) throw new RuntimeException('extension zlib absente');
    $stamp = date('Y-m-d-His') . '-' . bin2hex(random_bytes(4));
    $tmp = $dir . '/.en-cours-' . bin2hex(random_bytes(4));
    $ext = 'sql';
    try {
        if (db_driver() === 'sqlite') {
            try {
                db()->exec("VACUUM INTO '" . str_replace("'", "''", $tmp) . "'");
                $ext = 'sqlite';
            } catch (Throwable $e) {
                @unlink($tmp);   // SQLite trop ancien pour VACUUM INTO : export SQL
                file_put_contents($tmp, db_dump_sql());
            }
        } else {
            file_put_contents($tmp, db_dump_sql());
        }
        $final = $dir . "/autosan-$stamp.$ext.gz";
        $in = fopen($tmp, 'rb');
        $out = gzopen($final . '.part', 'wb6');
        if (!$in || !$out) throw new RuntimeException('écriture impossible');
        while (!feof($in)) gzwrite($out, (string)fread($in, 1 << 20));
        fclose($in);
        gzclose($out);
        if (!rename($final . '.part', $final)) throw new RuntimeException('renommage impossible');
        @chmod($final, 0640);
        return $final;
    } finally {
        @unlink($tmp);
        @unlink($dir . '/autosan-' . $stamp . '.sqlite.gz.part');
        @unlink($dir . '/autosan-' . $stamp . '.sql.gz.part');
    }
}

/** Liste des sauvegardes, de la plus récente à la plus ancienne. */
function autobackup_list(): array
{
    $out = [];
    foreach (glob(autobackup_dir() . '/autosan-*.gz') ?: [] as $f) {
        $out[] = ['name' => basename($f), 'size' => (int)filesize($f), 'time' => (int)filemtime($f)];
    }
    usort($out, fn($a, $b) => strcmp($b['name'], $a['name']));
    return $out;
}

function autobackup_prune(string $dir): void
{
    foreach (array_slice(autobackup_list(), AUTOBACKUP_KEEP) as $b) @unlink($dir . '/' . $b['name']);
}
