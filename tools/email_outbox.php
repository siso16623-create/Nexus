<?php
/** STEP 50 — Envoi des e-mails en attente via le transport configuré dans PHP (mail()).
 * CLI only. Configurez le MTA/SMTP dans php.ini ou l'environnement d'hébergement.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only\n"); }
require_once __DIR__ . '/../config/database.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$limit = 50;
foreach ($argv as $arg) if (preg_match('/^--limit=(\d+)$/', $arg, $m)) $limit = max(1, min(200, (int)$m[1]));
$from = getenv('R13_MAIL_FROM') ?: '';
if ($from === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) { fwrite(STDERR, "R13_MAIL_FROM absent ou invalide; aucun e-mail envoyé.\n"); exit(2); }
if (!function_exists('mail')) { fwrite(STDERR, "La fonction PHP mail() est indisponible.\n"); exit(2); }
$sent=0; $failed=0;
for ($i=0; $i<$limit; $i++) {
    $row=null;
    $pdo->beginTransaction();
    try {
        $q=$pdo->query("SELECT id,recipient,subject,body,attempts FROM notification_outbox WHERE channel='email' AND status IN ('pending','failed') AND next_attempt_at<=NOW() AND attempts<6 ORDER BY id LIMIT 1 FOR UPDATE SKIP LOCKED");
        $row=$q->fetch(PDO::FETCH_ASSOC);
        if (!$row) { $pdo->commit(); break; }
        $pdo->prepare("UPDATE notification_outbox SET status='processing',attempts=attempts+1 WHERE id=?")->execute([(int)$row['id']]);
        $pdo->commit();
        $to=(string)$row['recipient'];
        if (!filter_var($to,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Adresse destinataire invalide.');
        $subject='=?UTF-8?B?'.base64_encode((string)$row['subject']).'?=';
        $headers=['From: '.$from,'MIME-Version: 1.0','Content-Type: text/plain; charset=UTF-8','X-Mailer: UBMA-Smart-Rooms'];
        $ok=mail($to,$subject,(string)$row['body'],implode("\r\n",$headers));
        if (!$ok) throw new RuntimeException('Le transport PHP mail() a refusé le message.');
        $pdo->prepare("UPDATE notification_outbox SET status='sent',sent_at=NOW(),last_error=NULL WHERE id=?")->execute([(int)$row['id']]);
        $sent++;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if (isset($row['id'])) {
            $attempt=(int)$row['attempts']+1; $delay=min(1440,5*(2 ** min(8,$attempt-1)));
            $status=$attempt>=6?'failed':'pending';
            $u=$pdo->prepare('UPDATE notification_outbox SET status=?,last_error=?,next_attempt_at=DATE_ADD(NOW(),INTERVAL ? MINUTE) WHERE id=?');
            $u->execute([$status,mb_substr($e->getMessage(),0,500),$delay,(int)$row['id']]);
        }
        $failed++; fwrite(STDERR,$e->getMessage()."\n");
    }
}
printf("STEP50 email worker: %d envoyé(s), %d échec(s).\n",$sent,$failed);
