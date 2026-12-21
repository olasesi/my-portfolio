<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

function send_real_contact_notification(array $message, PDO $pdo): array {
    if (!class_exists(PHPMailer::class)) {
        $autoload = __DIR__ . '/../vendor/autoload.php';
        if (file_exists($autoload)) {
            require_once $autoload;
        }
    }
    $to = defined('SMTP_FROM') ? trim((string)SMTP_FROM) : '';
    if ($to === '' && function_exists('get_setting')) {
        $to = trim((string)get_setting('contact_email', ''));
    }
    if ($to === '' && defined('SMTP_USERNAME')) {
        $to = trim((string)SMTP_USERNAME);
    }
    if ($to === '') {
        return ['ok' => false, 'error' => 'No destination email configured (SMTP_FROM/contact_email).'];
    }

    $name = (string)($message['name'] ?? '');
    $email = (string)($message['email'] ?? '');
    $company = (string)($message['company'] ?? '');
    $budget = (string)($message['budget'] ?? '');
    $subjectLine = (string)($message['subject'] ?? ('Portfolio enquiry from ' . $name));
    $body = (string)($message['body'] ?? '');
    $id = (int)($message['id'] ?? 0);
    $score = (int)($message['spam_score'] ?? 0);
    $reasons = (string)($message['spam_reason'] ?? '');

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;

        $port = (int)(defined('SMTP_PORT') ? SMTP_PORT : 587);
        $enc  = strtolower(trim((string)(defined('SMTP_ENCRYPTION') ? SMTP_ENCRYPTION : '')));
        // Handle common cPanel configs (and misconfigs like 465+tls).
        if ($enc === 'ssl' || $enc === 'smtps' || ($port === 465 && $enc !== 'tls' && $enc !== 'starttls')) {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // implicit SSL (usually 465)
            if ($port <= 0) $port = 465;
        } elseif ($enc === 'tls' || $enc === 'starttls' || $port === 587) {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // STARTTLS (usually 587)
            if ($port <= 0) $port = 587;
        } else {
            $mail->SMTPSecure = $enc ?: PHPMailer::ENCRYPTION_STARTTLS;
            if ($port <= 0) $port = 587;
        }
        // Explicit mismatch guard: port 465 is implicit SSL on most hosts.
        if ($port === 465) {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        }

        $mail->Port       = $port;
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 20;

        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME ?: 'Website');
        $mail->addAddress($to);
        if ($email) {
            $mail->addReplyTo($email, $name ?: $email);
        }

        $mail->isHTML(true);
        $mail->Subject = '[REAL LEAD] ' . $subjectLine;

        $html  = "<h2 style='margin:0 0 12px;color:#07111F;font-family:Arial,sans-serif;'>New real contact message</h2>";
        $html .= "<p style='margin:0 0 16px;color:#334155;font-family:Arial,sans-serif;'>This message passed spam checks and was saved in your admin inbox.</p>";
        $html .= "<table style='border-collapse:collapse;width:100%;max-width:680px;font-family:Arial,sans-serif;font-size:14px;'>";
        $rows = [
            'Name' => $name,
            'Email' => $email,
            'Company' => $company,
            'Budget' => $budget,
            'Spam score' => (string)$score,
            'Signals' => $reasons ?: 'none',
            'Message ID' => $id ? (string)$id : '',
        ];
        foreach ($rows as $k => $v) {
            if ($v === '') continue;
            $html .= "<tr>";
            $html .= "<td style='padding:8px 10px;border:1px solid #dbe3ee;background:#f8fafc;font-weight:700;width:160px;vertical-align:top;'>" . htmlspecialchars($k, ENT_QUOTES, 'UTF-8') . "</td>";
            $html .= "<td style='padding:8px 10px;border:1px solid #dbe3ee;vertical-align:top;'>" . nl2br(htmlspecialchars($v, ENT_QUOTES, 'UTF-8')) . "</td>";
            $html .= "</tr>";
        }
        $html .= "</table>";
        $html .= "<h3 style='margin:18px 0 8px;color:#07111F;font-family:Arial,sans-serif;'>Message</h3>";
        $html .= "<div style='padding:14px;border:1px solid #dbe3ee;border-radius:8px;background:#fff;color:#1f2937;line-height:1.7;font-family:Arial,sans-serif;'>" . nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8')) . "</div>";
        $html .= "<p style='margin:16px 0 0;color:#64748b;font-size:12px;font-family:Arial,sans-serif;'>Reply directly to this email to contact the sender.</p>";

        $mail->Body = $html;
        $mail->AltBody = "New real contact message\n\n"
            . "Name: {$name}\nEmail: {$email}\n" . ($company ? "Company: {$company}\n" : '') . ($budget ? "Budget: {$budget}\n" : '')
            . "Spam score: {$score}\nSignals: " . ($reasons ?: 'none') . "\nMessage ID: {$id}\n\nMessage:\n{$body}";

        $mail->send();

        if ($id > 0) {
            try {
                $pdo->prepare("UPDATE messages SET notified_at = NOW(), notification_error = NULL WHERE id = ?")->execute([$id]);
            } catch (Throwable $e) {
                // notification sent; DB bookkeeping failure should not block
            }
        }

        return ['ok' => true, 'error' => null];
    } catch (Throwable $e) {
        $err = $e instanceof MailException ? $mail->ErrorInfo : $e->getMessage();
        $ctx = 'host=' . (defined('SMTP_HOST') ? SMTP_HOST : '') .
               ' port=' . (defined('SMTP_PORT') ? (string)SMTP_PORT : '') .
               ' enc=' . (defined('SMTP_ENCRYPTION') ? (string)SMTP_ENCRYPTION : '') .
               ' user=' . (defined('SMTP_USERNAME') ? SMTP_USERNAME : '');
        $fullErr = (string)$err . ' [' . $ctx . ']';
        if ($id > 0) {
            try {
                $pdo->prepare("UPDATE messages SET notification_error = ? WHERE id = ?")->execute([substr($fullErr, 0, 500), $id]);
            } catch (Throwable $e2) {}
        }
        return ['ok' => false, 'error' => $fullErr];
    }
}

function notify_pending_real_messages(PDO $pdo, int $limit = 20): array {
    $stats = ['checked' => 0, 'sent' => 0, 'failed' => 0];
    try {
        $hasSpamCols = function_exists('messages_has_spam_columns') ? messages_has_spam_columns($pdo) : true;
        if (!$hasSpamCols) {
            // Without spam/notification columns we can't safely track what was already notified.
            return $stats + ['skipped' => true, 'reason' => 'messages table missing spam/notification columns'];
        }
        $stmt = $pdo->prepare("SELECT * FROM messages WHERE (is_spam = 0 OR is_spam IS NULL) AND notified_at IS NULL ORDER BY created_at ASC LIMIT ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return $stats + ['error' => $e->getMessage()];
    }

    foreach ($rows as $row) {
        $stats['checked']++;
        $res = send_real_contact_notification($row, $pdo);
        if (!empty($res['ok'])) $stats['sent']++; else $stats['failed']++;
    }
    return $stats;
}
