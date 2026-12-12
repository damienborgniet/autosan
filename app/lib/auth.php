<?php
declare(strict_types=1);

const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_WINDOW = 900;          // 15 min
const SESSION_IDLE_LIMIT = 8 * 3600;

function rate_limited(string $key, int $max = LOGIN_MAX_ATTEMPTS, int $window = LOGIN_WINDOW): bool
{
    db_exec('DELETE FROM login_attempts WHERE at < ?', [time() - 86400]);
    return (int)db_val('SELECT COUNT(*) FROM login_attempts WHERE rl_key = ? AND at > ?', [$key, time() - $window]) >= $max;
}

function record_attempt(string $key): void
{
    db_exec('INSERT INTO login_attempts (rl_key, at) VALUES (?, ?)', [$key, time()]);
}

/** @return true|string  true si connecté, '2fa' si un code est demandé, sinon message d'erreur */
function attempt_login(string $email, string $password)
{
    $email = mb_strtolower(trim($email));
    $keys = ['login-ip:' . client_ip(), 'login-email:' . $email];
    foreach ($keys as $k) {
        if (rate_limited($k)) return 'Trop de tentatives. Réessayez dans 15 minutes.';
    }
    $user = db_one('SELECT id, password_hash, session_version, totp_secret FROM users WHERE email = ?', [$email]);
    // Vérification exécutée même si le compte n'existe pas (temps de réponse constant)
    $hash = $user['password_hash'] ?? password_hash('autosan-dummy-password', PASSWORD_DEFAULT);
    $ok = password_verify($password, $hash);
    if (!$user || !$ok) {
        foreach ($keys as $k) record_attempt($k);
        return 'E-mail ou mot de passe incorrect.';
    }
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        db_exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    db_exec('DELETE FROM login_attempts WHERE rl_key IN (?, ?)', $keys);

    // 2FA activée et appareil pas encore reconnu : on demande le code avant d'ouvrir la session
    if (!empty($user['totp_secret']) && !trusted_device_valid((int)$user['id'])) {
        start_session();
        session_regenerate_id(true);
        $_SESSION = ['pending_2fa' => ['uid' => (int)$user['id'], 'ver' => (int)$user['session_version'], 'at' => time(), 'tries' => 0], 'csrf' => bin2hex(random_bytes(32))];
        return '2fa';
    }
    login_complete((int)$user['id'], (int)$user['session_version']);
    return true;
}

function logout(): void
{
    start_session();
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Strict']);
    session_destroy();
}

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) return $user;
    start_session();
    if (empty($_SESSION['uid'])) return $user = null;
    if (time() - (int)($_SESSION['last'] ?? 0) > SESSION_IDLE_LIMIT) {
        logout();
        return $user = null;
    }
    $u = db_one('SELECT id, email, name, role, session_version FROM users WHERE id = ?', [$_SESSION['uid']]);
    if (!$u || (int)$u['session_version'] !== (int)($_SESSION['ver'] ?? -1)) {
        logout();
        return $user = null;
    }
    $_SESSION['last'] = time();
    return $user = ['id' => (int)$u['id'], 'email' => $u['email'], 'name' => $u['name'], 'role' => $u['role'] === 'editor' ? 'editor' : 'admin'];
}

/** À appeler en tête de chaque page et action d'administration. */
function require_admin(): array
{
    $u = current_user();
    if (!$u) {
        if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/admin/api/')) json_response(['ok' => false, 'message' => 'Session expirée, reconnectez-vous.'], 401);
        redirect('/admin/login/');
    }
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    return $u;
}

/** Rôles : « admin » (tout) et « editor » (rédacteur : pages, véhicules, partage, images, demandes, statistiques). */
const ROLES = ['admin' => 'Administrateur', 'editor' => 'Rédacteur'];

function is_admin(array $u): bool
{
    return ($u['role'] ?? 'admin') === 'admin';
}

/** Pages et actions réservées aux administrateurs (comptes, réglages techniques, sauvegarde & base). */
function require_full_admin(): array
{
    $u = require_admin();
    if (!is_admin($u)) {
        if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/admin/api/')) json_response(['ok' => false, 'message' => 'Action réservée aux administrateurs.'], 403);
        flash('err', 'Cette page est réservée aux administrateurs.');
        redirect('/admin/');
    }
    return $u;
}

/**
 * Politique de mot de passe : 12 caractères minimum, au moins une minuscule, une majuscule,
 * un chiffre et un symbole ; pas de suite triviale ni de mot de passe courant.
 * (S'applique aux nouveaux mots de passe ; les mots de passe existants restent valables.)
 */
const PASSWORD_RULES = [
    'len' => '12 caractères minimum',
    'lower' => 'une minuscule',
    'upper' => 'une majuscule',
    'digit' => 'un chiffre',
    'symbol' => 'un symbole (ex. ! ? @ # - _ *)',
];

function password_problem(string $pw): ?string
{
    if (strlen($pw) > 72) return 'Le mot de passe est trop long (72 octets maximum).'; // limite de bcrypt
    $missing = [];
    if (mb_strlen($pw) < 12) $missing[] = PASSWORD_RULES['len'];
    if (!preg_match('/\p{Ll}/u', $pw)) $missing[] = PASSWORD_RULES['lower'];
    if (!preg_match('/\p{Lu}/u', $pw)) $missing[] = PASSWORD_RULES['upper'];
    if (!preg_match('/\d/', $pw)) $missing[] = PASSWORD_RULES['digit'];
    if (!preg_match('/[^\p{L}\d]/u', $pw)) $missing[] = PASSWORD_RULES['symbol'];
    if ($missing) return 'Mot de passe trop faible. Il manque : ' . implode(', ', $missing) . '.';
    if (preg_match('/(.)\1{3,}/u', $pw)) return 'Le mot de passe ne doit pas répéter 4 fois de suite le même caractère.';
    $flat = mb_strtolower(preg_replace('/[^\p{L}\d]/u', '', $pw));
    foreach (['autosan', 'password', 'motdepasse', 'azerty', 'qwerty', '123456', 'abcdef', 'admin', 'bruxelles', 'belgique'] as $bad) {
        if (str_contains($flat, $bad)) return "Le mot de passe ne doit pas contenir un mot ou une suite trop courante (« $bad »).";
    }
    return null;
}

/** Liste des règles affichée sous les champs « nouveau mot de passe » (cochée en direct par password-rules.js). */
function password_rules_html(): string
{
    $h = '<ul class="pw-rules" data-pw-rules aria-label="Règles du mot de passe">';
    foreach (PASSWORD_RULES as $k => $l) $h .= '<li data-rule="' . $k . '">' . e($l) . '</li>';
    return $h . '</ul>';
}

function create_user(string $email, string $name, string $password, string $role = 'admin'): void
{
    db_exec('INSERT INTO users (email, name, password_hash, session_version, role, created_at) VALUES (?, ?, ?, 1, ?, ?)',
        [mb_strtolower(trim($email)), clean_text($name, 100), password_hash($password, PASSWORD_DEFAULT), isset(ROLES[$role]) ? $role : 'editor', now()]);
}

/* ---------------- Invitations (lien à usage unique pour créer son propre compte) ---------------- */

const INVITATION_DAYS = 30;

/** Crée une invitation et renvoie le jeton en clair (seule son empreinte est stockée). */
function create_invitation(string $role, string $email, string $name, int $by): string
{
    $token = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
    db_exec('INSERT INTO invitations (token_hash, role, email, name, created_by, created_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)', [
        hash('sha256', $token), isset(ROLES[$role]) ? $role : 'editor', mb_strtolower(trim($email)), clean_text($name, 100), $by,
        now(), gmdate('Y-m-d H:i:s', time() + INVITATION_DAYS * 86400),
    ]);
    return $token;
}

/**
 * Invitations créées sans passer par l'admin (quand personne ne peut s'y connecter).
 * Seule l'EMPREINTE SHA-256 du jeton figure ici : le dépôt étant public, le jeton lui-même
 * n'est jamais écrit dans le code. Au premier usage, l'invitation est copiée dans la table
 * « invitations », ce qui la rend à usage unique comme les autres.
 */
const PRESET_INVITATIONS = [
    ['hash' => 'e9dd972d3170791002a38afc036e4eaa85f74ea8421084f493e650507f15d17f', 'email' => 'autosan@skynet.be', 'role' => 'editor', 'name' => '', 'expires_at' => '2027-01-11 20:21:51'],
];

/** Invitation valide (non utilisée, non expirée) pour ce jeton, sinon null. */
function find_invitation(string $token): ?array
{
    if (strlen($token) < 20 || strlen($token) > 100) return null;
    $h = hash('sha256', $token);
    $inv = db_one('SELECT * FROM invitations WHERE token_hash = ?', [$h]);
    if (!$inv) {
        foreach (PRESET_INVITATIONS as $p) {
            if (!hash_equals($p['hash'], $h) || $p['expires_at'] < gmdate('Y-m-d H:i:s')) continue;
            try {
                db_exec('INSERT INTO invitations (token_hash, role, email, name, created_by, created_at, expires_at) VALUES (?, ?, ?, ?, NULL, ?, ?)',
                    [$h, $p['role'], $p['email'], $p['name'], now(), $p['expires_at']]);
            } catch (PDOException $e) {
                // déjà copiée par une requête simultanée
            }
            $inv = db_one('SELECT * FROM invitations WHERE token_hash = ?', [$h]);
        }
    }
    if (!$inv || $inv['used_at'] || $inv['expires_at'] < gmdate('Y-m-d H:i:s')) return null;
    return $inv;
}
