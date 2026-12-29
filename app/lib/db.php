<?php
declare(strict_types=1);

/**
 * Accès base de données (PDO) — SQLite ou MySQL selon config.php.
 * Les requêtes de l'application n'utilisent que du SQL commun aux deux moteurs.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = db_connect((string)config('db.driver', 'sqlite'));
    db_install_if_needed($pdo);
    db_migrate($pdo);
    return $pdo;
}

function db_connect(string $driver, ?array $mysql = null): PDO
{
    $opts = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if ($driver === 'mysql') {
        $m = $mysql ?? (array)config('db.mysql', []);
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $m['host'] ?? 'localhost', (int)($m['port'] ?? 3306), $m['name'] ?? '');
        $pdo = new PDO($dsn, (string)($m['user'] ?? ''), (string)($m['pass'] ?? ''), $opts);
        $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        return $pdo;
    }
    $path = (string)config('db.sqlite_path', ROOT_DIR . '/data/autosan.sqlite');
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0755, true);
    $pdo = new PDO('sqlite:' . $path, null, null, $opts);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA busy_timeout = 5000');
    return $pdo;
}

function db_driver(?PDO $pdo = null): string
{
    return ($pdo ?? db())->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? 'mysql' : 'sqlite';
}

/** Crée les tables et charge les contenus initiaux à la première utilisation. */
function db_install_if_needed(PDO $pdo): void
{
    try {
        $pdo->query('SELECT 1 FROM settings LIMIT 1');
        return;
    } catch (PDOException $e) {
        // tables absentes : installation
    }
    db_run_sql_file($pdo, APP_DIR . '/schema/' . db_driver($pdo) . '.sql');
    $pdo->beginTransaction();
    try {
        db_run_seed($pdo, APP_DIR . '/seed/seed.sql');
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Mises à jour de structure des bases déjà installées (idempotentes).
 * Une seule requête de contrôle par chargement de page tant que tout est à jour.
 */
function db_migrate(PDO $pdo): void
{
    db_forget_location($pdo);
    try {
        $pdo->query('SELECT suspended_at FROM users LIMIT 1');
        return; // dernière migration déjà appliquée
    } catch (PDOException $e) {
        // à appliquer
    }
    try {
        $pdo->query('SELECT role FROM users LIMIT 1');
    } catch (PDOException $e) {
        // Comptes existants : administrateurs
        $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'admin'");
    }
    try {
        $pdo->query('SELECT totp_secret FROM users LIMIT 1');
    } catch (PDOException $e) {
        // Double authentification (facultative, désactivée par défaut)
        $pdo->exec('ALTER TABLE users ADD COLUMN totp_secret VARCHAR(64) NULL');
        $pdo->exec('ALTER TABLE users ADD COLUMN totp_last_step INTEGER NULL');
        $pdo->exec('ALTER TABLE users ADD COLUMN backup_codes TEXT NULL');
    }
    try {
        $pdo->query('SELECT suspended_at FROM users LIMIT 1');
    } catch (PDOException $e) {
        // Suspension des comptes non administrateurs (la table login_lockouts vient du fichier de schéma ci-dessous)
        $pdo->exec('ALTER TABLE users ADD COLUMN suspended_at VARCHAR(19) NULL');
        $pdo->exec('ALTER TABLE users ADD COLUMN suspended_reason VARCHAR(100) NULL');
    }
    // Les CREATE TABLE IF NOT EXISTS du schéma ajoutent les nouvelles tables sans toucher aux autres
    db_run_sql_file($pdo, APP_DIR . '/schema/' . db_driver($pdo) . '.sql');
}

/** La localisation des visiteurs a été abandonnée : les colonnes et leur contenu sont supprimés. */
function db_forget_location(PDO $pdo): void
{
    try {
        $pdo->query('SELECT country FROM stats_hits LIMIT 1')->closeCursor();
    } catch (PDOException $e) {
        return; // déjà fait, ou jamais ajoutées
    }
    try {
        $pdo->exec('ALTER TABLE stats_hits DROP COLUMN region');
        $pdo->exec('ALTER TABLE stats_hits DROP COLUMN country');
    } catch (PDOException $e) {
        // SQLite trop ancien pour supprimer une colonne : on vide au moins le contenu
        $pdo->exec("UPDATE stats_hits SET country = '', region = '' WHERE country <> '' OR region <> ''");
    }
}

function db_run_sql_file(PDO $pdo, string $file): void
{
    $sql = preg_replace('/^\s*--.*$/m', '', (string)file_get_contents($file));
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        $pdo->exec($stmt);
    }
}

/** Le fichier de contenus contient une instruction INSERT par ligne. */
function db_run_seed(PDO $pdo, string $file): void
{
    if (!is_file($file)) return;
    $h = fopen($file, 'r');
    $buf = '';
    while (($line = fgets($h)) !== false) {
        if ($buf === '' && !str_starts_with($line, 'INSERT INTO')) continue;
        $buf .= $line;
        if (preg_match('/\);\s*$/', $line)) {
            $pdo->exec(rtrim(trim($buf), ';'));
            $buf = '';
        }
    }
    fclose($h);
}

function db_all(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function db_one(string $sql, array $params = []): ?array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $r = $st->fetch();
    return $r === false ? null : $r;
}

function db_val(string $sql, array $params = [])
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $v = $st->fetchColumn();
    return $v === false ? null : $v;
}

function db_exec(string $sql, array $params = []): int
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->rowCount();
}

function db_tx(callable $fn)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $r = $fn();
        $pdo->commit();
        return $r;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Placeholders « ?, ?, ? » */
function db_in(array $values): string
{
    return implode(',', array_fill(0, max(1, count($values)), '?'));
}

/* ---------------- Migration SQLite → MySQL ---------------- */

const DB_TABLES = ['users', 'settings', 'pages', 'media', 'cars', 'car_images', 'submissions', 'invitations', 'stats_hits'];

/**
 * Copie toutes les données de la base actuelle vers une base MySQL vide.
 * Renvoie le nombre de lignes copiées par table.
 */
function db_copy_to_mysql(array $mysql): array
{
    $src = db();
    $dst = db_connect('mysql', $mysql);
    foreach (DB_TABLES as $t) {
        try {
            if ((int)$dst->query("SELECT COUNT(*) FROM $t")->fetchColumn() > 0) {
                throw new RuntimeException("La table MySQL « $t » contient déjà des données : utilisez une base vide.");
            }
        } catch (PDOException $e) {
            // table absente : sera créée
        }
    }
    db_run_sql_file($dst, APP_DIR . '/schema/mysql.sql');
    $counts = [];
    $dst->beginTransaction();
    try {
        foreach (DB_TABLES as $t) {
            $rows = $src->query("SELECT * FROM $t")->fetchAll();
            $counts[$t] = count($rows);
            if (!$rows) continue;
            $cols = array_keys($rows[0]);
            $st = $dst->prepare("INSERT INTO $t (" . implode(',', $cols) . ') VALUES (' . db_in($cols) . ')');
            foreach ($rows as $r) $st->execute(array_values($r));
        }
        $dst->commit();
    } catch (Throwable $e) {
        $dst->rollBack();
        throw $e;
    }
    return $counts;
}

/** Sauvegarde complète en SQL (INSERT portables). */
function db_dump_sql(): string
{
    $out = "-- Sauvegarde Autosan du " . date('d/m/Y H:i') . " (" . db_driver() . ")\n";
    foreach (DB_TABLES as $t) {
        foreach (db()->query("SELECT * FROM $t")->fetchAll() as $r) {
            $vals = array_map(fn($v) => $v === null ? 'NULL' : (is_int($v) ? (string)$v : "'" . str_replace("'", "''", (string)$v) . "'"), array_values($r));
            $out .= "INSERT INTO $t (" . implode(', ', array_keys($r)) . ') VALUES (' . implode(', ', $vals) . ");\n";
        }
    }
    return $out;
}
