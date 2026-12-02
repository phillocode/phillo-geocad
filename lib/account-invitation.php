<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function geocad_invitation_base_url(): string {
    $base = rtrim((string)(geocad_config()['base_url'] ?? 'https://geocad.rilievogps.it'), '/');
    $parts = parse_url($base);
    if (!filter_var($base, FILTER_VALIDATE_URL) || ($parts['scheme'] ?? '') !== 'https'
        || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
        || preg_match('/[\x00-\x20\x7f]/', $base)) {
        throw new RuntimeException('Indirizzo GeoCAD non valido nella configurazione.');
    }
    return $base;
}

function geocad_invitation_minutes(): int {
    return max(10, min(10080, (int)(geocad_config()['password_invite_minutes'] ?? 1440)));
}

function geocad_invitation_message(string $username, string $url, int $minutes, bool $preview = false): array {
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $name = $escape($username);
    $link = $escape($url);
    $logo = $escape(geocad_invitation_base_url() . '/assets/mail-logo-rilievogps.png');
    $duration = $minutes % 60 === 0
        ? intdiv($minutes, 60) . (intdiv($minutes, 60) === 1 ? ' ora' : ' ore')
        : $minutes . ' minuti';
    $subject = ($preview ? '[PROVA] ' : '') . 'Benvenuto in Phillo GeoCAD - imposta la tua password';
    $intro = $preview
        ? 'Questa è una prova dell’email di benvenuto per i nuovi utenti di Phillo GeoCAD.'
        : 'Il tuo account Phillo GeoCAD è stato creato. Scegli la tua password personale per iniziare a lavorare.';
    $notice = $preview
        ? '<p style="margin:0 0 20px;padding:12px 14px;background:#edf2ff;color:#2454d6;font-size:13px;line-height:20px;"><strong>Email di prova.</strong> Il pulsante apre la pagina di recupero password. Questo messaggio non modifica il tuo account.</p>'
        : '';
    $deadline = $preview
        ? 'Nell’invito reale il collegamento personale sarà valido per ' . $duration . '.'
        : 'Il collegamento è personale e rimane valido per ' . $duration . '. Se scade, puoi richiederne uno nuovo dalla pagina “Password dimenticata?”.';
    $year = date('Y');
    $text = ($preview ? "EMAIL DI PROVA\n\n" : '')
        . "Ciao {$username},\n\n{$intro}\n\nUsername: {$username}\n\n"
        . "Imposta la tua password:\n{$url}\n\n{$deadline}\n\n"
        . "RilievoGPS · Phillo GeoCAD\nhttps://rilievogps.it\nAssistenza: info@rilievogps.it\n";
    $introHtml = $escape($intro);
    $deadlineHtml = $escape($deadline);
    $html = <<<HTML
<!doctype html>
<html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Benvenuto in Phillo GeoCAD</title></head>
<body style="margin:0;padding:0;background:#edf2f7;color:#121722;font-family:'Trebuchet MS','Segoe UI',Arial,sans-serif;">
<div style="display:none;max-height:0;overflow:hidden;font-size:1px;line-height:1px;color:#edf2f7;">Il tuo account GeoCAD: scegli la password e inizia il prossimo rilievo.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;background:#edf2f7;"><tr><td align="center" style="padding:28px 12px;">
<table role="presentation" width="620" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:620px;background:#ffffff;border:1px solid #dce2ec;border-radius:3px;">
<tr><td style="padding:12px 28px;background:#090e18;color:#ffffff;font-size:10px;line-height:16px;font-weight:bold;letter-spacing:1px;">STRUMENTI PER IL TUO LAVORO SUL CAMPO</td></tr>
<tr><td align="center" style="padding:25px 24px;border-bottom:1px solid #dce2ec;"><a href="https://rilievogps.it" style="text-decoration:none;"><img src="{$logo}" width="260" height="59" alt="RilievoGPS" border="0" style="display:block;width:260px;max-width:100%;height:auto;"></a></td></tr>
<tr><td style="padding:30px 28px 28px;">
{$notice}
<p style="margin:0 0 12px;color:#2454d6;font-size:11px;line-height:17px;font-weight:bold;letter-spacing:1px;">PHILLO GEOCAD / BENVENUTO</p>
<h1 style="margin:0 0 22px;color:#121722;font-size:30px;line-height:37px;font-weight:bold;">Il tuo account<br>è pronto.</h1>
<p style="margin:0 0 14px;color:#121722;font-size:16px;line-height:25px;">Ciao <strong>{$name}</strong>,</p>
<p style="margin:0 0 22px;color:#596273;font-size:16px;line-height:25px;">{$introHtml}</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;background:#edf2ff;"><tr><td style="padding:14px 16px;"><span style="display:block;color:#596273;font-size:11px;line-height:18px;letter-spacing:1px;">IL TUO USERNAME</span><strong style="display:block;color:#121722;font-size:17px;line-height:25px;word-break:break-word;">{$name}</strong></td></tr></table>
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;"><tr><td bgcolor="#2454d6" style="background:#2454d6;border-radius:3px;"><a href="{$link}" style="display:inline-block;padding:16px 23px;border:1px solid #2454d6;border-radius:3px;color:#ffffff;text-decoration:none;font-size:16px;line-height:20px;font-weight:bold;">Imposta la tua password&nbsp; &#8599;</a></td></tr></table>
<p style="margin:0 0 23px;color:#596273;font-size:13px;line-height:21px;">{$deadlineHtml}</p>
<p style="margin:0 0 5px;color:#596273;font-size:12px;line-height:19px;">Se il pulsante non funziona, copia questo collegamento nel browser:</p>
<p style="margin:0;font-size:12px;line-height:19px;word-break:break-all;overflow-wrap:anywhere;"><a href="{$link}" style="color:#2454d6;text-decoration:underline;word-break:break-all;">{$link}</a></p>
</td></tr>
<tr><td style="padding:22px 28px;background:#f7f9fc;border-top:1px solid #dce2ec;color:#596273;font-size:12px;line-height:20px;"><strong style="color:#121722;">RilievoGPS</strong> · Rileva oggi, ritrova domani.<br>Hai bisogno di aiuto? <a href="mailto:info@rilievogps.it" style="color:#2454d6;text-decoration:underline;">info@rilievogps.it</a><br><a href="https://rilievogps.it" style="color:#596273;text-decoration:none;">rilievogps.it</a> &nbsp;·&nbsp; © {$year}</td></tr>
</table></td></tr></table>
</body></html>
HTML;
    return ['subject' => $subject, 'text' => $text, 'html' => $html];
}

function geocad_invitation_mime(array $content, string $from, string $fromName): array {
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Mittente email non valido.');
    $safeName = str_replace(["\r", "\n"], '', $fromName);
    $encodedName = '=?UTF-8?B?' . base64_encode($safeName) . '?=';
    $boundary = 'geocad_' . bin2hex(random_bytes(18));
    $headers = [
        'From' => $encodedName . ' <' . $from . '>',
        'Reply-To' => $from,
        'MIME-Version' => '1.0',
        'Content-Type' => 'multipart/alternative; boundary="' . $boundary . '"',
        'X-Mailer' => 'Phillo-GeoCAD'
    ];
    $normalize = static fn(string $value): string => preg_replace('/\r\n|\r|\n/', "\r\n", $value);
    $body = '--' . $boundary . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n"
        . quoted_printable_encode($normalize($content['text']))
        . "\r\n--" . $boundary . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n"
        . quoted_printable_encode($normalize($content['html'])) . "\r\n--" . $boundary . "--\r\n";
    return ['subject' => $content['subject'], 'headers' => $headers, 'body' => $body];
}

function geocad_send_account_invitation(string $to, string $username, string $url, int $minutes, bool $preview = false): bool {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $settings = geocad_config()['mail'] ?? [];
    $from = trim((string)($settings['from'] ?? 'noreply@rilievogps.it'));
    $fromName = trim((string)($settings['from_name'] ?? 'Phillo GeoCAD'));
    $message = geocad_invitation_mime(geocad_invitation_message($username, $url, $minutes, $preview), $from, $fromName);
    return @mail($to, $message['subject'], $message['body'], $message['headers']);
}

function geocad_issue_account_invitation(PDO $pdo, int $userId): array {
    if ($userId < 1) throw new InvalidArgumentException('Utente non valido.');
    $minutes = geocad_invitation_minutes();
    $token = bin2hex(random_bytes(32));
    $url = geocad_invitation_base_url() . '/reset-password.php?token=' . rawurlencode($token);
    $pdo->prepare('DELETE FROM password_resets WHERE user_id=? OR expires_at < NOW()')->execute([$userId]);
    $pdo->prepare('INSERT INTO password_resets (user_id,token_hash,expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ' . $minutes . ' MINUTE))')
        ->execute([$userId, hash('sha256', $token)]);
    return ['url' => $url, 'minutes' => $minutes];
}

function geocad_create_invited_user(PDO $pdo, array $values, ?callable $sender = null): array {
    $sender ??= 'geocad_send_account_invitation';
    $pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT INTO users (username,email,password_hash,role,project_limit,active) VALUES (?,?,?,?,?,?)')
            ->execute([$values['username'], $values['email'], $values['password_hash'], $values['role'], $values['project_limit'], $values['active']]);
        $userId = (int)$pdo->lastInsertId();
        if ($userId < 1) throw new RuntimeException('Creazione utente non riuscita.');
        $invite = (int)$values['active'] === 1 ? geocad_issue_account_invitation($pdo, $userId) : null;
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    if (!$invite) return ['user_id' => $userId, 'invite_status' => 'inactive'];
    try {
        $sent = (bool)$sender((string)$values['email'], (string)$values['username'], $invite['url'], $invite['minutes']);
    } catch (Throwable $e) {
        $sent = false;
    }
    if (!$sent) error_log('GeoCAD: invio invito non riuscito per user_id=' . $userId);
    return ['user_id' => $userId, 'invite_status' => $sent ? 'sent' : 'failed'];
}
