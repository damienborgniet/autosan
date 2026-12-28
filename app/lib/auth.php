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

/*
 * Blocage progressif des connexions ratées, par adresse IP et par adresse e-mail :
 *   3 échecs -> blocage 15 min ; 3 nouveaux échecs -> 24 h ; 3 nouveaux échecs -> compte suspendu
 *   (réactivable par un administrateur, qui est prévenu par e-mail). Une connexion réussie remet tout à zéro.
 * Les comptes administrateur ne sont jamais suspendus : ils restent bloqués 24 h. Une adresse IP aussi.
 * Sans nouvel échec pendant 30 jours, le compteur retombe à zéro.
 */
const LOCK_FAILS = 3;
const LOCK_FIRST = 900;            // 15 min
const LOCK_NEXT = 86400;           // 24 h
const LOCK_FORGET = 30 * 86400;    // oubli des anciens échecs

function lockout_remaining(string $key): int
{
    return max(0, (int)db_val('SELECT locked_until FROM login_lockouts WHERE rl_key = ?', [$key]) - time());
}

function lockout_wait_text(int $seconds): string
{
    if ($seconds >= 5400) return (int)ceil($seconds / 3600) . ' heures';
    return max(1, (int)ceil($seconds / 60)) . ' minutes';
}

/** Enregistre un échec. Renvoie le niveau atteint si un nouveau blocage vient d'être posé (1 = 15 min, 2 et + = 24 h), sinon 0. */
function lockout_fail(string $key): int
{
    $row = db_one('SELECT fails, level, locked_until FROM login_lockouts WHERE rl_key = ?', [$key]);
    $fails = (int)($row['fails'] ?? 0) + 1;
    $level = (int)($row['level'] ?? 0);
    $until = (int)($row['locked_until'] ?? 0);
    $new = 0;
    if ($fails >= LOCK_FAILS) {
        $fails = 0;
        $level++;
        $until = time() + ($level === 1 ? LOCK_FIRST : LOCK_NEXT);
        $new = $level;
    }
    if ($row) db_exec('UPDATE login_lockouts SET fails = ?, level = ?, locked_until = ?, updated_at = ? WHERE rl_key = ?', [$fails, $level, $until, time(), $key]);
    else db_exec('INSERT INTO login_lockouts (rl_key, fails, level, locked_until, updated_at) VALUES (?, ?, ?, ?, ?)', [$key, $fails, $level, $until, time()]);
    return $new;
}

function lockout_clear(string ...$keys): void
{
    foreach ($keys as $k) db_exec('DELETE FROM login_lockouts WHERE rl_key = ?', [$k]);
}

/**
 * Suspend un compte non administrateur et prévient les administrateurs par e-mail.
 * Renvoie false si c'est impossible (compte administrateur, introuvable ou déjà suspendu).
 */
function suspend_user(int $id, string $reason, string $by = ''): bool
{
    $u = db_one('SELECT id, email, name, role, suspended_at FROM users WHERE id = ?', [$id]);
    if (!$u || $u['role'] === 'admin' || $u['suspended_at']) return false;
    db_exec('UPDATE users SET suspended_at = ?, suspended_reason = ?, session_version = session_version + 1 WHERE id = ?', [now(), clean_text($reason, 100), $id]);
    $who = $u['name'] ? $u['name'] . ' (' . $u['email'] . ')' : $u['email'];
    foreach (db_all("SELECT email FROM users WHERE role = 'admin' AND suspended_at IS NULL") as $a) {
        send_mail($a['email'], 'Compte suspendu – Autosan',
            "Bonjour,\n\nLe compte $who du site Autosan a été suspendu" . ($by !== '' ? " par $by" : '') . ".\nMotif : $reason.\n\n"
            . "Pour le réactiver : administration → Comptes → « Réactiver ».\n");
    }
    return true;
}

function unsuspend_user(int $id): void
{
    $u = db_one('SELECT email FROM users WHERE id = ?', [$id]);
    db_exec('UPDATE users SET suspended_at = NULL, suspended_reason = NULL WHERE id = ?', [$id]);
    if ($u) lockout_clear('login-email:' . $u['email']);
}

/** @return true|string  true si connecté, '2fa' si un code est demandé, sinon message d'erreur */
function attempt_login(string $email, string $password)
{
    $email = mb_strtolower(trim($email));
    // bcrypt refuse l'octet nul (password_hash lève une erreur) : traité comme un mot de passe faux
    if (str_contains($password, "\0")) $password = '';
    $keys = ['login-ip:' . client_ip(), 'login-email:' . $email];
    db_exec('DELETE FROM login_lockouts WHERE locked_until < ? AND updated_at < ?', [time(), time() - LOCK_FORGET]);
    foreach ($keys as $k) {
        if ($w = lockout_remaining($k)) return 'Trop de tentatives. Réessayez dans ' . lockout_wait_text($w) . '.';
    }
    $user = db_one('SELECT id, password_hash, session_version, totp_secret, suspended_at FROM users WHERE email = ?', [$email]);
    // Même travail que le compte existe ou non (un seul calcul bcrypt), pour ne pas révéler les adresses
    if ($user) $ok = password_verify($password, $user['password_hash']);
    else { password_hash($password, PASSWORD_DEFAULT); $ok = false; }
    if (!$user || !$ok) {
        $levels = array_map('lockout_fail', $keys);
        if ($levels[1] >= 3 && $user && suspend_user((int)$user['id'], 'Trop de tentatives de connexion échouées')) {
            send_mail($email, 'Votre compte Autosan a été suspendu',
                "Bonjour,\n\nVotre compte d'administration du site Autosan a été suspendu après plusieurs tentatives de connexion échouées.\n"
                . "Si vous êtes à l'origine de ces tentatives, demandez à un administrateur du site de le réactiver.\n");
            // Pas de message particulier à l'écran (il révélerait que le compte existe) : la personne est prévenue par e-mail
        }
        if (max($levels) > 0) return 'Trop de tentatives. Réessayez dans ' . lockout_wait_text(max(lockout_remaining($keys[0]), lockout_remaining($keys[1]))) . '.';
        return 'E-mail ou mot de passe incorrect.';
    }
    if (!empty($user['suspended_at'])) return 'Ce compte est suspendu. Contactez un administrateur du site.';
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        db_exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    lockout_clear(...$keys);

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
    $u = db_one('SELECT id, email, name, role, session_version, suspended_at FROM users WHERE id = ?', [$_SESSION['uid']]);
    if (!$u || $u['suspended_at'] || (int)$u['session_version'] !== (int)($_SESSION['ver'] ?? -1)) {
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
    if (str_contains($pw, "\0")) return 'Le mot de passe contient un caractère non autorisé.';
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

const INVITATION_DAYS = 7;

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

/** Invitation valide (non utilisée, non expirée) pour ce jeton, sinon null. */
function find_invitation(string $token): ?array
{
    if (strlen($token) < 20 || strlen($token) > 100) return null;
    $inv = db_one('SELECT * FROM invitations WHERE token_hash = ?', [hash('sha256', $token)]);
    if (!$inv || $inv['used_at'] || $inv['expires_at'] < gmdate('Y-m-d H:i:s')) return null;
    return $inv;
}
