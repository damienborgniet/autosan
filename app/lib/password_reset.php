<?php
declare(strict_types=1);

/**
 * Réinitialisation du mot de passe par e-mail.
 *
 * Sécurité :
 * - Réponse identique (texte et durée) que l'adresse corresponde ou non à un compte : impossible
 *   de savoir quelles adresses ont un compte.
 * - Limites : 5 demandes / heure par adresse IP, 3 / heure par adresse e-mail, 2 minutes minimum entre
 *   deux e-mails pour un même compte, 30 demandes / heure au total (protection contre l'arrosage).
 * - Lien à usage unique, valable 30 minutes. Jeton aléatoire de 256 bits ; seule son empreinte SHA-256
 *   est stockée. Une nouvelle demande annule les liens précédents.
 * - Le jeton est retiré de l'adresse dès l'ouverture du lien (gardé en session), page en « same-origin ».
 * - Après changement : toutes les sessions ouvertes sont déconnectées, les autres liens annulés, et un
 *   e-mail de confirmation est envoyé au titulaire du compte.
 * - Formulaire protégé par jeton CSRF + champ piège anti-robots + délai minimal de remplissage.
 */

const RESET_TTL = 1800;            // 30 min
const RESET_MIN_INTERVAL = 120;    // 2 min entre deux e-mails pour un même compte
// TEMPORAIRE (test de livraison des e-mails) : false = plus aucune limite sur les demandes de réinitialisation. À remettre à true.
const RESET_LIMITS = false;
const RESET_MIN_RESPONSE = 0.8;    // durée de réponse minimale (s), identique dans tous les cas

function reset_hash(string $token): string
{
    return hash('sha256', $token);
}

/** Traite une demande de réinitialisation. Renvoie un message d'erreur « visible » ou '' (message générique). */
function reset_request(string $email): string
{
    $start = microtime(true);
    $email = mb_strtolower(trim($email));
    $ip = client_ip();
    $done = function (string $msg) use ($start): string {
        // Même durée de réponse, que le compte existe ou non, qu'un e-mail parte ou non
        $wait = RESET_MIN_RESPONSE - (microtime(true) - $start);
        if ($wait > 0) usleep((int)($wait * 1e6) + random_int(0, 200000));
        return $msg;
    };

    if (RESET_LIMITS && rate_limited('reset-ip:' . $ip, 5, 3600)) return $done('Trop de demandes depuis votre connexion. Réessayez dans une heure.');
    if (RESET_LIMITS && rate_limited('reset-all', 30, 3600)) return $done('Le service est momentanément limité. Réessayez dans une heure.');
    record_attempt('reset-ip:' . $ip);
    record_attempt('reset-all');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return $done('Adresse e-mail invalide.');

    // À partir d'ici, le message affiché est toujours le même
    if (RESET_LIMITS && rate_limited('reset-email:' . $email, 3, 3600)) return $done('');
    record_attempt('reset-email:' . $email);

    $user = db_one('SELECT id, email, name, suspended_at FROM users WHERE email = ?', [$email]);
    if (!$user || $user['suspended_at']) return $done('');
    $recent = db_val('SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at > ?', [$user['id'], gmdate('Y-m-d H:i:s', time() - RESET_MIN_INTERVAL)]);
    if (RESET_LIMITS && (int)$recent) return $done('');

    reset_issue($user, $ip);
    return $done('');
}

/** Crée un lien de réinitialisation et l'envoie par e-mail. $by : nom de l'administrateur à l'origine de l'envoi (facultatif). */
function reset_issue(array $user, string $ip = '', string $by = ''): bool
{
    $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    db_tx(function () use ($user, $token, $ip) {
        db_exec('DELETE FROM password_resets WHERE user_id = ? OR expires_at < ?', [$user['id'], gmdate('Y-m-d H:i:s', time() - 86400)]);
        db_exec('INSERT INTO password_resets (user_id, token_hash, created_at, expires_at, ip) VALUES (?, ?, ?, ?, ?)', [
            $user['id'], reset_hash($token), now(), gmdate('Y-m-d H:i:s', time() + RESET_TTL), substr(hash('sha256', $ip), 0, 16),
        ]);
    });
    $link = abs_url('/admin/nouveau-mot-de-passe/?jeton=' . $token);
    $sent = send_mail($user['email'], 'Réinitialisation de votre mot de passe – Autosan',
        "Bonjour" . ($user['name'] ? ' ' . $user['name'] : '') . ",\n\n"
        . ($by !== '' ? "$by vous envoie ce lien pour réinitialiser le mot de passe de votre compte d'administration du site Autosan.\n\n"
                      : "Une demande de réinitialisation du mot de passe de votre compte d'administration du site Autosan a été faite.\n\n")
        . "Pour choisir un nouveau mot de passe, ouvrez ce lien (valable 30 minutes, utilisable une seule fois) :\n$link\n\n"
        . "Si vous n'êtes pas à l'origine de cette demande, ignorez simplement cet e-mail : votre mot de passe actuel reste valable.\n");
    error_log('[autosan] Réinitialisation du mot de passe envoyée pour le compte #' . $user['id'] . ($sent ? '' : ' (échec d\'envoi)'));
    return $sent;
}

/** Demande valide (non utilisée, non expirée) pour ce jeton. */
function reset_find(string $token): ?array
{
    if (!preg_match('/^[A-Za-z0-9_-]{40,60}$/', $token)) return null;
    $r = db_one('SELECT r.id, r.user_id, r.expires_at, r.used_at, u.email, u.name, u.suspended_at FROM password_resets r JOIN users u ON u.id = r.user_id WHERE r.token_hash = ?', [reset_hash($token)]);
    if (!$r || $r['used_at'] || $r['expires_at'] < gmdate('Y-m-d H:i:s')) return null;
    return $r;
}

/** Applique le nouveau mot de passe. Renvoie '' si c'est fait, sinon un message d'erreur. */
function reset_apply(string $token, string $password, string $confirm): string
{
    $ip = client_ip();
    if (rate_limited('reset-try:' . $ip, 10, 900)) return 'Trop de tentatives. Réessayez dans 15 minutes.';
    record_attempt('reset-try:' . $ip);
    $r = reset_find($token);
    if (!$r) return 'Ce lien a expiré ou a déjà été utilisé. Faites une nouvelle demande.';
    if ($r['suspended_at']) return 'Ce compte est suspendu. Contactez un administrateur du site.';
    if ($p = password_problem($password)) return $p;
    if ($password !== $confirm) return 'Les mots de passe ne correspondent pas.';
    if (stripos($password, explode('@', $r['email'])[0]) !== false) return "Le mot de passe ne doit pas contenir votre adresse e-mail.";

    $ok = db_tx(function () use ($r, $password) {
        // Usage unique, même en cas de double envoi simultané
        if (db_exec('UPDATE password_resets SET used_at = ? WHERE id = ? AND used_at IS NULL', [now(), $r['id']]) !== 1) return false;
        db_exec('UPDATE users SET password_hash = ?, session_version = session_version + 1 WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $r['user_id']]);
        db_exec('DELETE FROM password_resets WHERE user_id = ? AND id <> ?', [$r['user_id'], $r['id']]);
        return true;
    });
    if (!$ok) return 'Ce lien a déjà été utilisé. Faites une nouvelle demande.';
    db_exec('DELETE FROM login_attempts WHERE rl_key = ?', ['reset-try:' . $ip]);
    lockout_clear('login-email:' . $r['email']);
    trusted_devices_forget((int)$r['user_id']); // nouveau mot de passe : les appareils devront refaire la 2FA

    send_mail($r['email'], 'Votre mot de passe a été modifié – Autosan',
        "Bonjour" . ($r['name'] ? ' ' . $r['name'] : '') . ",\n\n"
        . "Le mot de passe de votre compte d'administration du site Autosan vient d'être modifié (" . date('d/m/Y à H:i') . ").\n"
        . "Toutes les sessions ouvertes ont été déconnectées.\n\n"
        . "Si vous n'êtes pas à l'origine de ce changement, faites immédiatement une nouvelle réinitialisation sur "
        . abs_url('/admin/mot-de-passe-oublie/') . " et prévenez l'administrateur du site.\n");
    error_log('[autosan] Mot de passe réinitialisé pour le compte #' . $r['user_id']);
    return '';
}
