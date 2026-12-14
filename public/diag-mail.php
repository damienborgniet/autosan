<?php
// DIAGNOSTIC TEMPORAIRE — à supprimer après usage. N'envoie qu'aux comptes administrateurs, 3 essais / heure.
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
$app = is_dir(__DIR__ . '/../app') ? __DIR__ . '/../app' : __DIR__ . '/../autosan-app';
require $app . '/bootstrap.php';
echo "PHP ", PHP_VERSION, " (", PHP_SAPI, ")\n";
echo "disable_functions : ", ini_get('disable_functions') ?: '(vide)', "\n";
echo "mail() existe     : ", function_exists('mail') ? 'oui' : 'NON', "\n";
echo "sendmail_path     : ", ini_get('sendmail_path'), "\n";
echo "mail_from config  : ", config('mail_from', '(non défini)'), "\n";
echo "smtp config       : ", is_array(config('smtp')) ? 'oui' : 'non', "\n";
echo "mail.php à jour   : ", function_exists('smtp_send') ? 'oui' : 'non', "\n";
if (($_GET['send'] ?? '') !== '1') { echo "\nAjoutez ?send=1 pour envoyer un mail de test aux administrateurs.\n"; exit; }
if (rate_limited('diag-mail', 3, 3600)) { echo "\nLimite atteinte (3 / heure).\n"; exit; }
record_attempt('diag-mail');
$from = (string)config('mail_from', 'no-reply@autosan.be');
foreach (db_all('SELECT email FROM users') as $u) {
    $to = $u['email'];
    $ok = @mail($to, 'Test Autosan', "Test d'envoi depuis le serveur.", "From: $from", "-f$from");
    $err = error_get_last();
    echo "\nmail() depuis $from vers ", preg_replace('/^(.).*(@.*)$/', '$1***$2', $to), " : ", $ok ? 'ACCEPTÉ par le serveur' : 'REFUSÉ', "\n";
    if (!$ok && $err) echo "  erreur PHP : ", $err['message'], "\n";
}
