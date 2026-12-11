<?php
declare(strict_types=1);

/** Envoi d'un e-mail texte via la fonction mail() de PHP (disponible sur les mutualisés OVH). */
function send_mail(string $to, string $subject, string $text, string $replyTo = ''): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $from = (string)config('mail_from', 'no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $headers = [
        'From: ' . mb_encode_mimeheader('Site Autosan', 'UTF-8') . ' <' . $from . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];
    if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $headers[] = 'Reply-To: ' . $replyTo;
    $subject = mb_encode_mimeheader(str_replace(["\r", "\n"], ' ', $subject), 'UTF-8');
    return @mail($to, $subject, $text, implode("\r\n", $headers), '-f' . $from);
}
