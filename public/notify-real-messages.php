<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/spam.php';
require_once __DIR__ . '/../includes/notify.php';
require_once __DIR__ . '/../vendor/autoload.php';

header('Content-Type: application/json; charset=utf-8');

// Allow CLI, or HTTP with secret
$isCli = (PHP_SAPI === 'cli');
$secret = '';
if (!$isCli) {
    $secret = (string)($_GET['secret'] ?? $_POST['secret'] ?? $_SERVER['HTTP_X_CRON_SECRET'] ?? '');
    $expected = defined('CRON_SECRET') ? (string)CRON_SECRET : '';
    if ($expected === '' || $expected === 'CHANGE_ME_TO_A_LONG_RANDOM_STRING' || !hash_equals($expected, $secret)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Forbidden']);
        exit;
    }
}

try {
    $pdo = db();
    ensure_message_spam_columns($pdo);
    $limit = isset($_GET['limit']) ? max(1, min(100, (int)$_GET['limit'])) : 20;
    $result = notify_pending_real_messages($pdo, $limit);
    if (isset($result['error'])) {
        http_response_code(500);
        echo json_encode(['ok' => false] + $result);
        exit;
    }
    echo json_encode(['ok' => true] + $result);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
