<?php
/**
 * Crée (ou réinitialise) un compte administrateur en ligne de commande.
 * Usage : php scripts/create-admin.php email@domaine.be "Nom affiché"
 * Le mot de passe est demandé au clavier (ou lu dans la variable ADMIN_PASSWORD).
 * Sur un hébergement sans SSH, utilisez plutôt /admin/installation/ (voir README).
 */
if (PHP_SAPI !== 'cli') exit("À lancer en ligne de commande.\n");

require __DIR__ . '/../app/bootstrap.php';

[$email, $name] = [$argv[1] ?? '', $argv[2] ?? ''];
$email = mb_strtolower(trim($email));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) exit("Usage : php scripts/create-admin.php email@domaine.be \"Nom affiché\"\n");

function ask(string $q): string
{
    echo $q;
    if (DIRECTORY_SEPARATOR === '/') { system('stty -echo'); $v = trim((string)fgets(STDIN)); system('stty echo'); echo "\n"; return $v; }
    return trim((string)fgets(STDIN)); // Windows : saisie visible
}

$pw = getenv('ADMIN_PASSWORD') ?: '';
if ($pw === '') {
    $pw = ask('Mot de passe (12 caractères min., lettres et chiffres) : ');
    if ($pw !== ask('Confirmez le mot de passe : ')) exit("Les mots de passe ne correspondent pas.\n");
}
if ($p = password_problem($pw)) exit($p . "\n");

$existing = db_one('SELECT id FROM users WHERE email = ?', [$email]);
if ($existing) {
    db_exec('UPDATE users SET password_hash = ?, session_version = session_version + 1' . ($name !== '' ? ', name = ?' : '') . ' WHERE id = ?',
        array_merge([password_hash($pw, PASSWORD_DEFAULT)], $name !== '' ? [clean_text($name, 100)] : [], [$existing['id']]));
    echo "Mot de passe de $email réinitialisé (sessions existantes déconnectées).\n";
} else {
    create_user($email, $name, $pw);
    echo "Compte admin $email créé. Connexion : /admin/login/\n";
}
