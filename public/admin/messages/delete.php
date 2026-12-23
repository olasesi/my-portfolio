<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/helpers.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = db();
    $ids = [];
    if (isset($_POST['ids']) && is_array($_POST['ids'])) {
        foreach ($_POST['ids'] as $v) {
            $n = (int)$v;
            if ($n > 0) $ids[] = $n;
        }
    } elseif (isset($_POST['id'])) {
        $n = (int)$_POST['id'];
        if ($n > 0) $ids[] = $n;
    }
    $ids = array_values(array_unique($ids));
    if ($ids) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("DELETE FROM messages WHERE id IN ($placeholders)");
        $stmt->execute($ids);
    }
}

$return = ADMIN_URL . '/messages/index.php';
$qs = [];
foreach (['filter', 'page'] as $k) {
    if (isset($_POST[$k]) && $_POST[$k] !== '') $qs[$k] = $_POST[$k];
}
if ($qs) $return .= '?' . http_build_query($qs);
header('Location: ' . $return);
exit;
