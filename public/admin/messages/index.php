<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/helpers.php';
require_once __DIR__ . '/../../../includes/spam.php';
require_login();

$pdo = db();
ensure_message_spam_columns($pdo);
$hasSpamCols = messages_has_spam_columns($pdo);

function messages_redirect_back(): void {
    $qs = $_GET;
    unset($qs['view']);
    $loc = ADMIN_URL . '/messages/index.php' . ($qs ? ('?' . http_build_query($qs)) : '');
    header('Location: ' . $loc);
    exit;
}

// Handle single actions (mark spam/real)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id']) && trim((string)($_POST['bulk_action'] ?? '')) === '') {
    $id = (int)$_POST['id'];
    $action = $_POST['action'];
    if ($id > 0 && in_array($action, ['mark_spam', 'mark_real'], true) && $hasSpamCols) {
        $isSpam = $action === 'mark_spam' ? 1 : 0;
        $pdo->prepare("UPDATE messages SET is_spam = ?, spam_reason = CASE WHEN ? = 1 THEN COALESCE(spam_reason, 'manually_marked_spam') ELSE COALESCE(spam_reason, 'manually_marked_real') END WHERE id = ?")
            ->execute([$isSpam, $isSpam, $id]);

        // If manually marked as real and never notified, send notification.
        if ($action === 'mark_real') {
            require_once __DIR__ . '/../../../includes/notify.php';
            $stmtN = $pdo->prepare("SELECT * FROM messages WHERE id = ? LIMIT 1");
            $stmtN->execute([$id]);
            $msgN = $stmtN->fetch(PDO::FETCH_ASSOC);
            if ($msgN && empty($msgN['notified_at'])) {
                send_real_contact_notification($msgN, $pdo);
            }
        }
    }
    messages_redirect_back();
}

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'], $_POST['ids']) && is_array($_POST['ids']) && trim((string)$_POST['bulk_action']) !== '') {
    $ids = [];
    foreach ($_POST['ids'] as $v) {
        $n = (int)$v;
        if ($n > 0) $ids[] = $n;
    }
    $ids = array_values(array_unique($ids));
    $bulk = (string)$_POST['bulk_action'];

    if ($ids && in_array($bulk, ['mark_spam', 'mark_real', 'delete'], true)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        if ($bulk === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM messages WHERE id IN ($placeholders)");
            $stmt->execute($ids);
        } elseif ($hasSpamCols) {
            $isSpam = $bulk === 'mark_spam' ? 1 : 0;
            $sql = "UPDATE messages
                    SET is_spam = ?,
                        spam_reason = CASE
                            WHEN ? = 1 THEN COALESCE(spam_reason, 'manually_marked_spam')
                            ELSE COALESCE(spam_reason, 'manually_marked_real')
                        END
                    WHERE id IN ($placeholders)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(array_merge([$isSpam, $isSpam], $ids));

            if ($bulk === 'mark_real') {
                require_once __DIR__ . '/../../../includes/notify.php';
                $stmtN = $pdo->prepare("SELECT * FROM messages WHERE id IN ($placeholders) ORDER BY created_at ASC");
                $stmtN->execute($ids);
                $rows = $stmtN->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $msgN) {
                    if (empty($msgN['notified_at'])) {
                        send_real_contact_notification($msgN, $pdo);
                    }
                }
            }
        }
    }

    messages_redirect_back();
}

$filter = $_GET['filter'] ?? ($hasSpamCols ? 'real' : 'all');
if (!in_array($filter, ['real', 'spam', 'all', 'unread'], true)) $filter = $hasSpamCols ? 'real' : 'all';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$where = '1=1';
$params = [];
if ($hasSpamCols) {
    if ($filter === 'real') {
        $where = '(is_spam = 0 OR is_spam IS NULL)';
    } elseif ($filter === 'spam') {
        $where = 'is_spam = 1';
    } elseif ($filter === 'unread') {
        $where = '(is_spam = 0 OR is_spam IS NULL) AND is_read = 0';
    }
} else {
    // No spam columns yet: show all messages in inbox view.
    if ($filter === 'spam') $filter = 'all';
    if ($filter === 'real' || $filter === 'unread') {
        $where = $filter === 'unread' ? 'is_read = 0' : '1=1';
    }
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));

$stmt = $pdo->prepare("SELECT * FROM messages WHERE $where ORDER BY created_at DESC LIMIT ? OFFSET ?");
$stmt->bindValue(1, $perPage, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$messages = $stmt->fetchAll();

$allCount = (int)$pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn();
if ($hasSpamCols) {
    $realCount = (int)$pdo->query("SELECT COUNT(*) FROM messages WHERE (is_spam = 0 OR is_spam IS NULL)")->fetchColumn();
    $spamCount = (int)$pdo->query("SELECT COUNT(*) FROM messages WHERE is_spam = 1")->fetchColumn();
    $unreadRealCount = (int)$pdo->query("SELECT COUNT(*) FROM messages WHERE (is_spam = 0 OR is_spam IS NULL) AND is_read = 0")->fetchColumn();
} else {
    $realCount = $allCount;
    $spamCount = 0;
    $unreadRealCount = (int)$pdo->query("SELECT COUNT(*) FROM messages WHERE is_read = 0")->fetchColumn();
}

$page_title = 'Messages';
require_once __DIR__ . '/../layout.php';
layout_head($page_title);
?>

<div class="topbar">
  <div class="topbar-title">Messages</div>
  <div class="topbar-right">
    <span style="font-size:0.82rem;color:var(--slate);">Real: <?= $realCount ?> &nbsp;|&nbsp; Spam: <?= $spamCount ?> &nbsp;|&nbsp; Unread real: <?= $unreadRealCount ?></span>
  </div>
</div>

<div class="content">
  <div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-bottom:1rem;">
    <?php
      $tabs = [
        'real' => "Real ($realCount)",
        'unread' => "Unread Real ($unreadRealCount)",
        'spam' => "Spam ($spamCount)",
        'all' => "All ($allCount)",
      ];
      foreach ($tabs as $key => $label):
        $active = $filter === $key;
    ?>
      <a href="?filter=<?= urlencode($key) ?>" class="tb-btn <?= $active ? 'tb-btn-primary' : 'tb-btn-ghost' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>

  <div class="card" style="margin-bottom:1rem;">
    <div class="card-body" style="padding:1rem 1.25rem;">
      <div style="font-size:0.82rem;color:var(--slate);line-height:1.7;">
        <strong style="color:var(--slatel);">Spam protection:</strong> New contact form messages are auto-classified. Real messages trigger an email notification to <strong style="color:var(--slatel);"><?= e(defined('SMTP_FROM') ? SMTP_FROM : 'your inbox') ?></strong>. Spam is stored here for review (not emailed).
        <?php if (!$hasSpamCols): ?>
          <br><strong style="color:#FCA5A5;">Note:</strong> Spam columns are not available in the live <code>messages</code> table yet (DB user may not have ALTER permission). Messages will still be saved and shown, but spam filtering/labels will fully activate after the DB schema is updated.
        <?php endif; ?>
        <br>Optional job/cron (recommended as backup): <code style="color:var(--teal);">php <?= e(str_replace('\\','/', realpath(__DIR__ . '/../../notify-real-messages.php') ?: (dirname(__DIR__,2) . '/notify-real-messages.php'))) ?></code>
        or call <code style="color:var(--teal);">/notify-real-messages.php?secret=YOUR_CRON_SECRET</code>
      </div>
    </div>
  </div>

  <?php if (empty($messages)): ?>
    <div class="empty">
      <div class="empty-icon">dY"�</div>
      <div class="empty-title">No messages in this view</div>
      <p><?= $filter === 'spam' ? 'Spam messages will appear here when detected.' : 'Contact form submissions will appear here.' ?></p>
    </div>
  <?php else: ?>
    <form method="POST" action="?<?= e(http_build_query($_GET)) ?>" id="bulkMessagesForm">
      <input type="hidden" name="bulk_action" id="bulkActionField" value="">
      <input type="hidden" name="filter" value="<?= e($filter) ?>">
      <input type="hidden" name="page" value="<?= (int)$page ?>">

      <div class="bulk-bar card" style="margin-bottom:1rem;">
        <div class="card-body" style="padding:0.85rem 1rem;display:flex;gap:0.75rem;align-items:center;justify-content:space-between;flex-wrap:wrap;">
          <div style="font-size:0.8rem;color:var(--slate);"><strong id="selectedCount" style="color:var(--white);">0</strong> selected</div>
          <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <?php if ($hasSpamCols): ?>
              <button type="submit" class="tb-btn tb-btn-ghost js-bulk-btn" data-action="mark_spam" disabled>Mark as Spam</button>
              <button type="submit" class="tb-btn tb-btn-ghost js-bulk-btn" data-action="mark_real" disabled>Mark as Real</button>
            <?php endif; ?>
            <button type="submit" class="tb-btn js-bulk-btn" data-action="delete" data-confirm="Delete selected messages? This cannot be undone." disabled style="background:rgba(239,68,68,0.12);color:#FCA5A5;border:1px solid rgba(239,68,68,0.3);">Delete Selected</button>
          </div>
        </div>
      </div>

    <div class="card">
      <div class="card-body" style="padding:0;overflow-x:auto;">
        <table class="tbl">
          <thead>
            <tr>
              <th class="col-check"><input type="checkbox" id="selectAllMessages" aria-label="Select all messages"></th>
              <th class="col-dot"></th>
              <th>From</th>
              <th>Email</th>
              <th>Status</th>
              <th>Budget</th>
              <th>Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($messages as $m): ?>
              <?php $isSpam = (int)($m['is_spam'] ?? 0) === 1; $isRead = (int)($m['is_read'] ?? 0) === 1; ?>
              <tr style="<?= (!$isRead && !$isSpam) ? 'background:rgba(0,201,174,0.03);' : '' ?>">
                <td class="col-check"><input type="checkbox" class="msg-check" name="ids[]" value="<?= (int)$m['id'] ?>" aria-label="Select message from <?= e($m['name']) ?>"></td>
                <td class="col-dot">
                  <?php if (!$isRead && !$isSpam): ?>
                    <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--teal);" title="Unread real message"></span>
                  <?php elseif ($isSpam): ?>
                    <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#f59e0b;" title="Spam"></span>
                  <?php endif; ?>
                </td>
                <td style="font-weight:600;color:var(--white);" data-label="From">
                  <div class="msg-from-cell">
                    <span><?= e($m['name']) ?></span>
                    <?php if (!$isRead && !$isSpam): ?><span class="msg-mobile-dot" title="Unread"></span><?php endif; ?>
                  </div>
                </td>
                <td data-label="Email"><a href="mailto:<?= e($m['email']) ?>" style="color:var(--teal);text-decoration:none;word-break:break-word;"><?= e($m['email']) ?></a></td>
                <td data-label="Status">
                  <?php if ($isSpam): ?>
                    <span class="badge" style="background:rgba(245,158,11,0.12);color:#fbbf24;border:1px solid rgba(245,158,11,0.25);">Spam</span>
                    <div style="font-size:0.68rem;color:var(--slate);margin-top:0.25rem;">Score: <?= (int)($m['spam_score'] ?? 0) ?></div>
                  <?php else: ?>
                    <span class="badge badge-published">Real</span>
                    <?php if (!empty($m['notified_at'])): ?>
                      <div style="font-size:0.68rem;color:var(--slate);margin-top:0.25rem;">Notified</div>
                    <?php elseif (!empty($m['notification_error'])): ?>
                      <div style="font-size:0.68rem;color:#FCA5A5;margin-top:0.25rem;">Notify failed</div>
                    <?php endif; ?>
                  <?php endif; ?>
                </td>
                <td data-label="Budget"><?= e($m['budget'] ?: '—') ?></td>
                <td style="white-space:nowrap;" data-label="Date"><?= date('M d, Y', strtotime($m['created_at'])) ?></td>
                <td data-label="Actions">
                  <div class="actions" style="flex-wrap:wrap;">
                    <a href="?<?= e(http_build_query(array_merge($_GET, ['view' => $m['id']]))) ?>" class="act-btn">View</a>
                    <?php if ($hasSpamCols): ?>
                    <button type="submit" class="act-btn js-row-action" name="action" value="<?= $isSpam ? 'mark_real' : 'mark_spam' ?>" formaction="?<?= e(http_build_query($_GET)) ?>" formmethod="post" onclick="this.form.querySelectorAll('.single-id-field').forEach(el=>el.value='<?= (int)$m['id'] ?>'); this.form.querySelectorAll('.msg-check').forEach(c=>c.checked=false); const b=document.getElementById('bulkActionField'); if(b) b.value='';">
                      <?= $isSpam ? 'Mark Real' : 'Mark Spam' ?>
                    </button>
                    <?php endif; ?>
                    <button type="submit" class="act-btn act-btn-danger js-row-delete" formaction="delete.php" formmethod="post" onclick="return setSingleDelete(this, <?= (int)$m['id'] ?>);">Delete</button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
      <input type="hidden" name="id" class="single-id-field" value="">
    </form>

    <?php if ($pages > 1): ?>
      <div class="pagination">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
          <?php $qs = $_GET; $qs['page'] = $i; unset($qs['view']); ?>
          <a class="page-btn <?= $i === $page ? 'active' : '' ?>" href="?<?= e(http_build_query($qs)) ?>"><?= $i ?></a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<script>
(function() {
  const form = document.getElementById('bulkMessagesForm');
  if (!form) return;
  const checks = Array.from(form.querySelectorAll('.msg-check'));
  const selectAll = document.getElementById('selectAllMessages');
  const countEl = document.getElementById('selectedCount');
  const buttons = Array.from(form.querySelectorAll('.js-bulk-btn'));
  const bulkAction = document.getElementById('bulkActionField');

  function refresh() {
    const selected = checks.filter(c => c.checked).length;
    if (countEl) countEl.textContent = String(selected);
    buttons.forEach(btn => { btn.disabled = selected === 0; });
    if (selectAll) {
      selectAll.checked = selected > 0 && selected === checks.length;
      selectAll.indeterminate = selected > 0 && selected < checks.length;
    }
  }

  if (selectAll) {
    selectAll.addEventListener('change', function() {
      checks.forEach(c => { c.checked = selectAll.checked; });
      refresh();
    });
  }
  checks.forEach(c => c.addEventListener('change', refresh));

  buttons.forEach(btn => {
    btn.addEventListener('click', function(e) {
      const action = btn.getAttribute('data-action') || '';
      const selected = checks.filter(c => c.checked).length;
      if (!selected) { e.preventDefault(); return; }
      const confirmMsg = btn.getAttribute('data-confirm');
      if (confirmMsg && !window.confirm(confirmMsg)) { e.preventDefault(); return; }
      bulkAction.value = action;
    });
  });

  // Clear bulk action for per-row mark actions
  form.querySelectorAll('.js-row-action').forEach(btn => {
    btn.addEventListener('click', function() { bulkAction.value = ''; });
  });

  refresh();
})();

function setSingleDelete(btn, id) {
  if (!window.confirm('Delete this message?')) return false;
  const form = btn.form;
  if (!form) return false;
  const bulk = form.querySelector('#bulkActionField');
  if (bulk) bulk.value = '';
  form.querySelectorAll('.msg-check').forEach(c => { c.checked = false; });
  const idField = form.querySelector('.single-id-field');
  if (idField) idField.value = String(id);
  return true;
}
</script>

<?php
// View single message
if (isset($_GET['view'])) {
  $id = (int)$_GET['view'];
  $msg = $pdo->prepare("SELECT * FROM messages WHERE id = ?");
  $msg->execute([$id]);
  $msg = $msg->fetch();
  if ($msg) {
    $isSpamMsg = (int)($msg['is_spam'] ?? 0) === 1;
    // Mark as read only for real messages (or mark anyway; keep simple and mark read)
    $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ?")->execute([$id]);
    $closeQs = $_GET; unset($closeQs['view']);
    $closeUrl = ADMIN_URL . '/messages/index.php' . ($closeQs ? ('?' . http_build_query($closeQs)) : '');
    echo '<div style="position:fixed;inset:0;z-index:200;background:rgba(4,10,18,0.85);backdrop-filter:blur(6px);display:flex;align-items:center;justify-content:center;padding:1rem;" onclick="if(event.target===this)window.location.href=' . json_encode($closeUrl) . '">';
    echo '<div style="background:var(--navy2);border:1px solid var(--borderl);border-radius:12px;max-width:720px;width:100%;max-height:85vh;overflow-y:auto;padding:2rem;">';
    echo '<div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:1.5rem;gap:1rem;flex-wrap:wrap;">';
    echo '<div><div style="display:flex;gap:0.5rem;align-items:center;margin-bottom:0.5rem;flex-wrap:wrap;">';
    echo '<h2 style="font-size:1.1rem;font-weight:700;color:var(--white);margin:0;">' . e($msg['name']) . '</h2>';
    if ($isSpamMsg) {
      echo '<span class="badge" style="background:rgba(245,158,11,0.12);color:#fbbf24;border:1px solid rgba(245,158,11,0.25);">Spam</span>';
    } else {
      echo '<span class="badge badge-published">Real</span>';
    }
    echo '</div>';
    echo '<a href="mailto:' . e($msg['email']) . '" style="color:var(--teal);font-size:0.85rem;text-decoration:none;word-break:break-word;">' . e($msg['email']) . '</a></div>';
    echo '<span style="font-size:0.78rem;color:var(--slate);white-space:nowrap;">' . date('M d, Y - H:i', strtotime($msg['created_at'])) . '</span>';
    echo '</div>';
    if ($msg['company']) echo '<p style="font-size:0.82rem;color:var(--slate);margin-bottom:0.5rem;"><strong>Company:</strong> ' . e($msg['company']) . '</p>';
    if ($msg['budget']) echo '<p style="font-size:0.82rem;color:var(--slate);margin-bottom:0.5rem;"><strong>Budget:</strong> ' . e($msg['budget']) . '</p>';
    echo '<p style="font-size:0.82rem;color:var(--slate);margin-bottom:0.5rem;"><strong>Spam score:</strong> ' . (int)($msg['spam_score'] ?? 0) . '</p>';
    if (!empty($msg['spam_reason'])) echo '<p style="font-size:0.82rem;color:var(--slate);margin-bottom:0.5rem;"><strong>Signals:</strong> ' . e($msg['spam_reason']) . '</p>';
    if (!empty($msg['ip_address'])) echo '<p style="font-size:0.82rem;color:var(--slate);margin-bottom:0.5rem;"><strong>IP:</strong> ' . e($msg['ip_address']) . '</p>';
    if (!empty($msg['notified_at'])) echo '<p style="font-size:0.82rem;color:var(--slate);margin-bottom:0.5rem;"><strong>Notified:</strong> ' . e($msg['notified_at']) . '</p>';
    if (!empty($msg['notification_error'])) echo '<p style="font-size:0.82rem;color:#FCA5A5;margin-bottom:0.5rem;"><strong>Notification error:</strong> ' . e($msg['notification_error']) . '</p>';
    echo '<div style="border-top:1px solid var(--border);padding-top:1.25rem;margin-top:1rem;">';
    echo '<p style="font-size:0.88rem;color:var(--slatel);line-height:1.8;white-space:pre-wrap;">' . e($msg['body']) . '</p>';
    echo '</div>';
    echo '<div style="margin-top:1.5rem;display:flex;gap:0.75rem;flex-wrap:wrap;">';
    echo '<a href="mailto:' . e($msg['email']) . '?subject=Re: ' . rawurlencode($msg['subject'] ?: 'Your message') . '" style="padding:0.6rem 1.25rem;background:var(--teal);color:var(--navy);border:none;border-radius:7px;font-size:0.82rem;font-weight:700;text-decoration:none;">Reply via Email</a>';
    if ($hasSpamCols) {
      echo '<form method="POST" action="?' . e(http_build_query($closeQs)) . '" style="display:inline;">';
      echo '<input type="hidden" name="id" value="' . (int)$msg['id'] . '">';
      echo '<input type="hidden" name="action" value="' . ($isSpamMsg ? 'mark_real' : 'mark_spam') . '">';
      echo '<button type="submit" style="padding:0.6rem 1.25rem;background:transparent;border:1px solid var(--borderl);color:var(--slatel);border-radius:7px;font-size:0.82rem;font-weight:600;cursor:pointer;">' . ($isSpamMsg ? 'Mark as Real' : 'Mark as Spam') . '</button>';
      echo '</form>';
    }
    echo '<a href="' . e($closeUrl) . '" style="padding:0.6rem 1.25rem;background:transparent;border:1px solid var(--borderl);color:var(--slatel);border-radius:7px;font-size:0.82rem;font-weight:600;text-decoration:none;">Close</a>';
    echo '</div>';
    echo '</div></div>';
  }
}

layout_foot();
?>

