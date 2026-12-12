<?php
declare(strict_types=1);

/**
 * Double authentification (2FA) par application : Google Authenticator, Microsoft Authenticator,
 * 1Password, etc. (codes TOTP à 6 chiffres, RFC 6238, SHA-1, 30 s).
 *
 * - Activation facultative, compte par compte, depuis « Mon compte » (QR code généré dans le navigateur :
 *   le secret n'est envoyé à aucun service extérieur).
 * - 10 codes de secours à usage unique (seule leur empreinte est stockée).
 * - Un code déjà utilisé ne peut pas resservir (anti-rejeu), tolérance de ±30 s pour l'horloge du téléphone.
 * - « Appareil de confiance » : après un code valide, l'appareil n'a plus besoin de code pendant 30 jours
 *   (cookie aléatoire HttpOnly/Secure/SameSite=Strict ; seule son empreinte est stockée ; annulé si le mot de
 *   passe change ou si la 2FA est désactivée).
 * - Essais limités : 5 par tentative de connexion, 10 par compte et par quart d'heure.
 */

const TOTP_PERIOD = 30;
const TOTP_DIGITS = 6;
const TRUSTED_DEVICE_DAYS = 30;
const TRUSTED_COOKIE = 'autosan_device';
const TWOFA_ISSUER = 'Admin AutoSan.be';

function base32_encode(string $bin): string
{
    $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($bin) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    $out = '';
    foreach (str_split($bits, 5) as $chunk) $out .= $alpha[bindec(str_pad($chunk, 5, '0'))];
    return $out;
}

function base32_decode(string $b32): string
{
    $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $b32 = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $b32));
    $bits = '';
    foreach (str_split($b32) as $c) $bits .= str_pad(decbin(strpos($alpha, $c)), 5, '0', STR_PAD_LEFT);
    $out = '';
    foreach (str_split($bits, 8) as $byte) if (strlen($byte) === 8) $out .= chr(bindec($byte));
    return $out;
}

function totp_new_secret(): string
{
    return base32_encode(random_bytes(20)); // 160 bits, recommandé par la RFC 4226
}

function totp_code(string $secret, int $step): string
{
    $hash = hash_hmac('sha1', pack('J', $step), base32_decode($secret), true);
    $o = ord($hash[19]) & 0x0F;
    $n = ((ord($hash[$o]) & 0x7F) << 24) | (ord($hash[$o + 1]) << 16) | (ord($hash[$o + 2]) << 8) | ord($hash[$o + 3]);
    return str_pad((string)($n % 10 ** TOTP_DIGITS), TOTP_DIGITS, '0', STR_PAD_LEFT);
}

/** Pas de temps du code s'il est valide (±1 pas), sinon null. */
function totp_match(string $secret, string $code, ?int $lastStep = null): ?int
{
    $code = preg_replace('/\D/', '', $code);
    if (strlen($code) !== TOTP_DIGITS) return null;
    $now = intdiv(time(), TOTP_PERIOD);
    foreach ([0, -1, 1] as $d) {
        $step = $now + $d;
        if ($lastStep !== null && $step <= $lastStep) continue; // déjà utilisé : refusé
        if (hash_equals(totp_code($secret, $step), $code)) return $step;
    }
    return null;
}

function totp_uri(string $secret, string $account): string
{
    return 'otpauth://totp/' . rawurlencode(TWOFA_ISSUER . ':' . $account) . '?secret=' . $secret
        . '&issuer=' . rawurlencode(TWOFA_ISSUER) . '&algorithm=SHA1&digits=' . TOTP_DIGITS . '&period=' . TOTP_PERIOD;
}

/** Génère 10 codes de secours ; renvoie [codes en clair à afficher une fois, JSON des empreintes à stocker]. */
function backup_codes_generate(): array
{
    $codes = [];
    for ($i = 0; $i < 10; $i++) {
        $c = strtolower(base32_encode(random_bytes(5))); // 8 caractères
        $codes[] = substr($c, 0, 4) . '-' . substr($c, 4, 4);
    }
    return [$codes, json_encode(array_map(fn($c) => hash('sha256', str_replace('-', '', $c)), $codes))];
}

function twofa_enabled(array $u): bool
{
    return !empty($u['totp_secret']);
}

/* ---------------- Appareils de confiance ---------------- */

function trusted_device_remember(int $userId): void
{
    $token = bin2hex(random_bytes(32));
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    $label = match (true) {
        (bool)preg_match('/iPhone|iPad/', $ua) => 'iPhone / iPad',
        (bool)preg_match('/Android/', $ua) => 'Android',
        (bool)preg_match('/Macintosh/', $ua) => 'Mac',
        (bool)preg_match('/Windows/', $ua) => 'PC Windows',
        default => 'Appareil',
    } . (preg_match('/Edg\//', $ua) ? ' · Edge' : (preg_match('/Firefox\//', $ua) ? ' · Firefox' : (preg_match('/Chrome\//', $ua) ? ' · Chrome' : (preg_match('/Safari\//', $ua) ? ' · Safari' : ''))));
    db_exec('INSERT INTO trusted_devices (user_id, token_hash, label, created_at, expires_at, last_used_at) VALUES (?, ?, ?, ?, ?, ?)', [
        $userId, hash('sha256', $token), $label, now(), gmdate('Y-m-d H:i:s', time() + TRUSTED_DEVICE_DAYS * 86400), now(),
    ]);
    setcookie(TRUSTED_COOKIE, $token, [
        'expires' => time() + TRUSTED_DEVICE_DAYS * 86400, 'path' => '/admin/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Strict',
    ]);
}

function trusted_device_valid(int $userId): bool
{
    $token = (string)($_COOKIE[TRUSTED_COOKIE] ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) return false;
    $row = db_one('SELECT id FROM trusted_devices WHERE user_id = ? AND token_hash = ? AND expires_at > ?', [$userId, hash('sha256', $token), gmdate('Y-m-d H:i:s')]);
    if (!$row) return false;
    db_exec('UPDATE trusted_devices SET last_used_at = ? WHERE id = ?', [now(), $row['id']]);
    return true;
}

function trusted_devices_forget(int $userId): void
{
    db_exec('DELETE FROM trusted_devices WHERE user_id = ?', [$userId]);
}

/* ---------------- Étape 2 de la connexion ---------------- */

/** Ouvre la session complète (après mot de passe, et code 2FA si besoin). */
function login_complete(int $userId, int $sessionVersion): void
{
    start_session();
    session_regenerate_id(true);
    unset($_SESSION['pending_2fa']);
    $_SESSION['uid'] = $userId;
    $_SESSION['ver'] = $sessionVersion;
    $_SESSION['last'] = time();
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    db_exec('UPDATE users SET last_login_at = ? WHERE id = ?', [now(), $userId]);
}

/** Vérifie le code (ou un code de secours) de la connexion en attente. Renvoie '' si connecté, sinon une erreur. */
function twofa_verify_pending(string $code, bool $trust): string
{
    start_session();
    $p = $_SESSION['pending_2fa'] ?? null;
    if (!$p || $p['at'] < time() - 600) { unset($_SESSION['pending_2fa']); return 'expired'; }
    $uid = (int)$p['uid'];
    if (($p['tries'] ?? 0) >= 5 || rate_limited('2fa-user:' . $uid, 10, 900)) {
        unset($_SESSION['pending_2fa']);
        return 'Trop de codes erronés. Reconnectez-vous dans 15 minutes.';
    }
    $u = db_one('SELECT id, session_version, totp_secret, totp_last_step, backup_codes FROM users WHERE id = ?', [$uid]);
    if (!$u || !$u['totp_secret'] || (int)$u['session_version'] !== (int)$p['ver']) { unset($_SESSION['pending_2fa']); return 'expired'; }

    $ok = false;
    $clean = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $code));
    if (strlen($clean) === TOTP_DIGITS && ctype_digit($clean)) {
        $step = totp_match($u['totp_secret'], $clean, $u['totp_last_step'] !== null ? (int)$u['totp_last_step'] : null);
        // Mise à jour conditionnelle : un même code envoyé deux fois en parallèle ne passe qu'une fois
        if ($step !== null) $ok = db_exec('UPDATE users SET totp_last_step = ? WHERE id = ? AND (totp_last_step IS NULL OR totp_last_step < ?)', [$step, $uid, $step]) === 1;
    } elseif (strlen($clean) === 8) {
        $hashes = json_decode((string)$u['backup_codes'], true) ?: [];
        $h = hash('sha256', $clean);
        $i = array_search($h, $hashes, true);
        if ($i !== false) {
            array_splice($hashes, $i, 1);
            $ok = db_exec('UPDATE users SET backup_codes = ? WHERE id = ? AND backup_codes = ?', [json_encode($hashes), $uid, $u['backup_codes']]) === 1;
            if ($ok) $_SESSION['flash_backup_left'] = count($hashes);
        }
    }
    if (!$ok) {
        $_SESSION['pending_2fa']['tries'] = ($p['tries'] ?? 0) + 1;
        record_attempt('2fa-user:' . $uid);
        return 'Code incorrect.';
    }
    login_complete($uid, (int)$u['session_version']);
    if ($trust) trusted_device_remember($uid);
    return '';
}
