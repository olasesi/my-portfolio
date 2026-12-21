<?php

function contact_form_started_at(): int {
    return time();
}

function spam_honeypot_field_name(): string {
    return 'website';
}

function classify_contact_message(array $data, array $context = []): array {
    $score = 0;
    $reasons = [];

    $name    = trim((string)($data['name'] ?? ''));
    $email   = trim((string)($data['email'] ?? ''));
    $company = trim((string)($data['company'] ?? ''));
    $budget  = trim((string)($data['budget'] ?? ''));
    $message = trim((string)($data['message'] ?? ''));
    $subject = trim((string)($data['subject'] ?? ''));
    $honeypot = trim((string)($data['honeypot'] ?? ''));
    $startedAt = (int)($context['started_at'] ?? 0);
    $ip = trim((string)($context['ip'] ?? ''));
    $ua = trim((string)($context['user_agent'] ?? ''));

    $fullText = strtolower(implode("\n", [$name, $email, $company, $subject, $message]));
    $messageLower = strtolower($message);

    // 1) Honeypot (bots often fill hidden fields)
    if ($honeypot !== '') {
        $score += 100;
        $reasons[] = 'honeypot_filled';
    }

    // 2) Submitted too fast / missing timing token
    if ($startedAt > 0) {
        $elapsed = time() - $startedAt;
        if ($elapsed >= 0 && $elapsed < 4) {
            $score += 80;
            $reasons[] = 'submitted_too_fast';
        } elseif ($elapsed < 0) {
            $score += 40;
            $reasons[] = 'invalid_form_timer';
        }
    }

    // 3) User agent missing (common in low-quality bots)
    if ($ua === '') {
        $score += 10;
        $reasons[] = 'missing_user_agent';
    }

    // 4) Link count
    $linkMatches = [];
    preg_match_all('~https?://|www\.|<a\s|\\[url=|\\[link~i', $fullText, $linkMatches);
    $linkCount = count($linkMatches[0] ?? []);
    if ($linkCount >= 3) {
        $score += 60;
        $reasons[] = 'too_many_links';
    } elseif ($linkCount >= 2) {
        $score += 25;
        $reasons[] = 'multiple_links';
    } elseif ($linkCount === 1 && strlen($message) < 120) {
        $score += 20;
        $reasons[] = 'short_message_with_link';
    }

    // 5) Spam keywords / phrases
    $keywords = [
        'seo', 'backlink', 'backlinks', 'guest post', 'link building', 'domain authority',
        'google ranking', 'search engine ranking', 'index your website', 'organic traffic',
        'crypto', 'bitcoin', 'forex', 'investment opportunity', 'passive income',
        'casino', 'gambling', 'betting', 'viagra', 'cialis', 'porn', 'escort',
        'payday loan', 'quick loan', 'usdt', 'whatsapp marketing', 'bulk message',
        'telegram marketing', 'lead generation service', 'buy followers', 'social media promotion'
    ];
    $keywordHits = [];
    foreach ($keywords as $kw) {
        if ($kw !== '' && strpos($fullText, $kw) !== false) {
            $keywordHits[] = $kw;
        }
    }
    if (count($keywordHits) >= 2) {
        $score += 60;
        $reasons[] = 'spam_keywords:' . implode(',', array_slice($keywordHits, 0, 5));
    } elseif (count($keywordHits) === 1) {
        $score += 20;
        $reasons[] = 'spam_keyword:' . $keywordHits[0];
    }

    // 6) Message contains HTML/script tags
    if (preg_match('/<(script|iframe|object|embed|form|meta|style)\b/i', $message)) {
        $score += 80;
        $reasons[] = 'html_or_script_tag';
    }

    // 7) Name contains URL or nonsense patterns
    if (preg_match('~https?://|www\.~i', $name)) {
        $score += 50;
        $reasons[] = 'name_contains_url';
    }
    if (preg_match('/^[A-Za-z]{20,}$/', str_replace(' ', '', $name))) {
        $score += 10;
        $reasons[] = 'suspicious_name';
    }

    // 8) Very short or very low-signal message
    $wordCount = str_word_count($messageLower);
    if ($message !== '' && $wordCount < 3 && $linkCount > 0) {
        $score += 25;
        $reasons[] = 'low_signal_message';
    }

    // 9) Excessive repeated characters/words
    if (preg_match('/(.)\1{8,}/u', $message)) {
        $score += 25;
        $reasons[] = 'repeated_characters';
    }

    // 10) Same email/name/domain oddities are weak signals only
    if ($email !== '' && preg_match('/@(example\.com|test\.com)$/i', $email)) {
        $score += 10;
        $reasons[] = 'test_email_domain';
    }

    // 11) All-caps shouting long message
    $letters = preg_replace('/[^A-Za-z]/', '', $message);
    if (strlen($letters) > 40 && $letters === strtoupper($letters)) {
        $score += 10;
        $reasons[] = 'mostly_uppercase';
    }

    // 12) Budget field abuse (bots stuffing URLs)
    if (preg_match('~https?://|www\.~i', $budget)) {
        $score += 40;
        $reasons[] = 'budget_contains_url';
    }

    // Negative signals (likely real)
    if ($budget !== '') {
        $score -= 10;
        $reasons[] = 'has_budget_signal';
    }
    if ($wordCount >= 12) {
        $score -= 10;
        $reasons[] = 'has_detail_signal';
    }
    if (preg_match('/\b(project|website|app|api|build|redesign|hire|quote|budget|timeline|company|business)\b/i', $message)) {
        $score -= 10;
        $reasons[] = 'project_intent_signal';
    }

    $isSpam = $score >= 35;
    return [
        'is_spam' => $isSpam,
        'score'   => $score,
        'label'   => $isSpam ? 'spam' : 'real',
        'reasons' => array_values($reasons),
    ];
}

function spam_reasons_to_text(array $reasons): string {
    $text = implode(', ', array_values(array_filter(array_map('strval', $reasons))));
    if (strlen($text) > 500) $text = substr($text, 0, 497) . '...';
    return $text;
}

function messages_has_spam_columns(PDO $pdo): bool {
    static $has = null;
    if ($has !== null) return $has;
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM messages LIKE 'is_spam'");
        $has = (bool)$stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $has = false;
    }
    return $has;
}

function ensure_message_spam_columns(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $cols = [];
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM messages");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $cols[strtolower((string)$row['Field'])] = true;
        }
    } catch (Throwable $e) {
        $done = true; // don't keep retrying on broken schema checks
        return;
    }

    $alters = [];
    if (empty($cols['is_spam']))            $alters[] = "ADD COLUMN is_spam TINYINT(1) NOT NULL DEFAULT 0 AFTER is_read";
    if (empty($cols['spam_score']))         $alters[] = "ADD COLUMN spam_score INT NOT NULL DEFAULT 0 AFTER is_spam";
    if (empty($cols['spam_reason']))        $alters[] = "ADD COLUMN spam_reason VARCHAR(500) NULL AFTER spam_score";
    if (empty($cols['ip_address']))         $alters[] = "ADD COLUMN ip_address VARCHAR(64) NULL AFTER spam_reason";
    if (empty($cols['user_agent']))         $alters[] = "ADD COLUMN user_agent VARCHAR(255) NULL AFTER ip_address";
    if (empty($cols['notified_at']))        $alters[] = "ADD COLUMN notified_at DATETIME NULL AFTER user_agent";
    if (empty($cols['notification_error'])) $alters[] = "ADD COLUMN notification_error VARCHAR(500) NULL AFTER notified_at";

    $addedNotifiedAt = empty($cols['notified_at']);
    if ($alters) {
        try {
            $pdo->exec("ALTER TABLE messages " . implode(', ', $alters));
            // Refresh column map after successful ALTER
            try {
                $stmt = $pdo->query("SHOW COLUMNS FROM messages");
                $cols = [];
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $cols[strtolower((string)$row['Field'])] = true;
                }
            } catch (Throwable $e) {}
        } catch (Throwable $e) {
            // Shared hosts may deny ALTER privileges; continue without schema upgrade.
            error_log('ensure_message_spam_columns ALTER failed: ' . $e->getMessage());
            $done = true;
            return;
        }
    }

    // Avoid sending email notifications for old backlog when upgrading an existing site.
    if ($addedNotifiedAt && !empty($cols['notified_at'])) {
        try { $pdo->exec("UPDATE messages SET notified_at = NOW() WHERE notified_at IS NULL"); } catch (Throwable $e) {}
    }

    // Helpful indexes (ignore if exists)
    if (!empty($cols['is_spam'])) {
        try { $pdo->exec("CREATE INDEX idx_messages_spam_created ON messages (is_spam, created_at)"); } catch (Throwable $e) {}
    }
    if (!empty($cols['notified_at'])) {
        try { $pdo->exec("CREATE INDEX idx_messages_notified ON messages (notified_at)"); } catch (Throwable $e) {}
    }

    $done = true;
}
