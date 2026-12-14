<?php
declare(strict_types=1);

/**
 * Envoi d'un e-mail texte.
 * - Si 'smtp' est renseigné dans config.php : SMTP authentifié (recommandé, ex. ssl0.ovh.net:465 avec la boîte no-reply@autosan.be).
 * - Sinon : fonction mail() de PHP (peu fiable sur les mutualisés OVH : expéditeur refusé, filtré en spam…).
 * Tout échec est écrit dans le journal d'erreurs PHP (préfixe « [autosan] mail »).
 */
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
    $origSubject = $subject;
    $subject = mb_encode_mimeheader(str_replace(["\r", "\n"], ' ', $subject), 'UTF-8');

    // Service d'envoi par API HTTPS (Resend) : aucune boîte e-mail ni mot de passe, juste une clé d'API.
    $api = config('mail_api');
    if (is_array($api) && !empty($api['key'])) {
        $payload = ['from' => 'Site Autosan <' . $from . '>', 'to' => [$to], 'subject' => str_replace(["\r", "\n"], ' ', $origSubject), 'text' => $text];
        if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $payload['reply_to'] = $replyTo;
        $ch = curl_init('https://api.resend.com/emails');
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $api['key'], 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
        $res = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($code >= 200 && $code < 300) return true;
        error_log('[autosan] mail API en échec vers ' . $to . ' : HTTP ' . $code . ' ' . ($err ?: (string)$res));
        return false;
    }

    $smtp = config('smtp');
    if (is_array($smtp) && !empty($smtp['host'])) {
        try {
            smtp_send($smtp, $from, $to, $subject, $headers, $text);
            return true;
        } catch (Throwable $e) {
            error_log('[autosan] mail SMTP en échec vers ' . $to . ' : ' . $e->getMessage());
            return false;
        }
    }

    $ok = @mail($to, $subject, $text, implode("\r\n", $headers), '-f' . $from);
    if (!$ok) error_log('[autosan] mail() a échoué vers ' . $to . ' (expéditeur ' . $from . ')');
    return $ok;
}

/** Client SMTP minimal (SSL implicite sur 465 ou STARTTLS sur 587), authentification LOGIN. */
function smtp_send(array $c, string $from, string $to, string $subject, array $headers, string $body): void
{
    $host = (string)$c['host'];
    $port = (int)($c['port'] ?? 465);
    $secure = (string)($c['secure'] ?? ($port === 465 ? 'ssl' : 'tls'));
    $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $errstr, 15);
    if (!$fp) throw new RuntimeException("connexion à $host:$port impossible ($errstr)");
    stream_set_timeout($fp, 15);

    $read = function () use ($fp): string {
        $out = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $out .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') break;
        }
        return $out;
    };
    $cmd = function (string $line, array $ok) use ($fp, $read): string {
        fwrite($fp, $line . "\r\n");
        $r = $read();
        if (!in_array((int)substr($r, 0, 3), $ok, true)) throw new RuntimeException('réponse SMTP inattendue : ' . trim($r));
        return $r;
    };

    try {
        $r = $read();
        if ((int)substr($r, 0, 3) !== 220) throw new RuntimeException('bannière SMTP inattendue : ' . trim($r));
        $name = preg_replace('/[^a-z0-9.-]/i', '', (string)parse_url((string)config('site_url', ''), PHP_URL_HOST)) ?: 'localhost';
        $cmd('EHLO ' . $name, [250]);
        if ($secure === 'tls') {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('STARTTLS refusé');
            $cmd('EHLO ' . $name, [250]);
        }
        if (!empty($c['user'])) {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode((string)$c['user']), [334]);
            $cmd(base64_encode((string)($c['pass'] ?? '')), [235]);
        }
        $cmd('MAIL FROM:<' . $from . '>', [250]);
        $cmd('RCPT TO:<' . $to . '>', [250, 251]);
        $cmd('DATA', [354]);
        $headers[] = 'To: <' . $to . '>';
        $headers[] = 'Subject: ' . $subject;
        $headers[] = 'Date: ' . date('r');
        $headers[] = 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $name . '>';
        $data = implode("\r\n", $headers) . "\r\n\r\n" . preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", $body));
        $data = str_replace("\n", "\r\n", $data);
        $cmd($data . "\r\n.", [250]);
        @fwrite($fp, "QUIT\r\n");
    } finally {
        @fclose($fp);
    }
}
