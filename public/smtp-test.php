<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

header('Content-Type: text/plain; charset=utf-8');

$secret = (string)($_GET['secret'] ?? '');
$expected = defined('CRON_SECRET') ? (string)CRON_SECRET : '';
if ($expected === '' || $expected === 'CHANGE_ME_TO_A_LONG_RANDOM_STRING' || !hash_equals($expected, $secret)) {
    http_response_code(403);
    echo "Forbidden\n";
    exit;
}

$to = $_GET['to'] ?? (defined('SMTP_FROM') ? SMTP_FROM : '');
if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo "Invalid 'to' email.\n";
    exit;
}

$mail = new PHPMailer(true);
try {
    $mail->SMTPDebug = 0;
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USERNAME;
    $mail->Password   = SMTP_PASSWORD;

    $port = (int)(defined('SMTP_PORT') ? SMTP_PORT : 587);
    $enc  = strtolower(trim((string)(defined('SMTP_ENCRYPTION') ? SMTP_ENCRYPTION : '')));
    if ($enc === 'ssl' || $enc === 'smtps' || ($port === 465 && $enc !== 'tls' && $enc !== 'starttls')) {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        if ($port <= 0) $port = 465;
    } elseif ($enc === 'tls' || $enc === 'starttls' || $port === 587) {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        if ($port <= 0) $port = 587;
    } else {
        $mail->SMTPSecure = $enc ?: PHPMailer::ENCRYPTION_STARTTLS;
        if ($port <= 0) $port = 587;
    }
    if ($port === 465) $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // cPanel common case
    $mail->Port = $port;
    $mail->Timeout = 20;
    $mail->CharSet = 'UTF-8';

    $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME ?: 'Website');
    $mail->addAddress($to);
    $mail->Subject = 'SMTP test - Ahmed Olusesi website';
    $mail->Body = 'SMTP test successful.';

    $mail->send();
    echo "OK: sent\n";
    echo "Host=" . SMTP_HOST . "\nPort=" . $port . "\nEnc=" . $mail->SMTPSecure . "\nUser=" . SMTP_USERNAME . "\nFrom=" . SMTP_FROM . "\nTo=" . $to . "\n";
} catch (Throwable $e) {
    http_response_code(500);
    $err = $e instanceof MailException ? $mail->ErrorInfo : $e->getMessage();
    echo "ERROR: " . $err . "\n";
    echo "Host=" . SMTP_HOST . "\nPort=" . (defined('SMTP_PORT')?SMTP_PORT:'') . "\nEncConfig=" . (defined('SMTP_ENCRYPTION')?SMTP_ENCRYPTION:'') . "\nResolvedEnc=" . (isset($mail) ? $mail->SMTPSecure : '') . "\nUser=" . SMTP_USERNAME . "\nFrom=" . SMTP_FROM . "\n";
    echo "Hint: For cPanel use port 465 + ssl (recommended) OR port 587 + tls. Also confirm mailbox password and SMTP username.\n";
}
