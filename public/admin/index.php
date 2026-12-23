<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/spam.php';

require_login();
require_once __DIR__ . '/layout.php';

$pdo = db();
ensure_message_spam_columns($pdo);
$hasSpamCols = messages_has_spam_columns($pdo);

$totalMessages     = (int)$pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn();
$totalProjects     = (int)$pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn();
$publishedProjects = (int)$pdo->query("SELECT COUNT(*) FROM projects WHERE status='published'")->fetchColumn();

if ($hasSpamCols) {
    $realMessages   = (int)$pdo->query("SELECT COUNT(*) FROM messages WHERE (is_spam = 0 OR is_spam IS NULL)")->fetchColumn();
    $spamMessages   = (int)$pdo->query("SELECT COUNT(*) FROM messages WHERE is_spam = 1")->fetchColumn();
    $unreadMessages = (int)$pdo->query("SELECT COUNT(*) FROM messages WHERE (is_spam = 0 OR is_spam IS NULL) AND is_read = 0")->fetchColumn();
    $recentMessages = $pdo->query("
        SELECT m.id, m.name, m.email, m.subject, m.is_read, m.is_spam, m.spam_score, m.created_at
        FROM messages m
        ORDER BY m.created_at DESC
        LIMIT 8
    ")->fetchAll();
} else {
    $realMessages   = $totalMessages;
    $spamMessages   = 0;
    $unreadMessages = (int)$pdo->query("SELECT COUNT(*) FROM messages WHERE is_read = 0")->fetchColumn();
    $recentMessages = $pdo->query("
        SELECT m.id, m.name, m.email, m.subject, m.is_read, 0 AS is_spam, 0 AS spam_score, m.created_at
        FROM messages m
        ORDER BY m.created_at DESC
        LIMIT 8
    ")->fetchAll();
}

layout_head('Dashboard');
?>
<div class="topbar">
  <div class="topbar-title">Dashboard</div>
  <div class="topbar-right">
    <?php $blogAdminUrl = defined('BLOG_URL') ? BLOG_URL . '/admin/index.php' : ''; ?>
    <?php if ($blogAdminUrl): ?><a class="tb-btn tb-btn-ghost" href="<?= e($blogAdminUrl) ?>" target="_blank">Blog Admin &nearr;</a><?php endif; ?>
    <a class="tb-btn tb-btn-primary" href="<?= ADMIN_URL ?>/settings/index.php">&#9881; Site Settings</a>
  </div>
</div>

<div class="content">
  <?php render_flash(); ?>

  <div class="stats-row stats-row-4">
    <div class="stat-card">
      <div class="stat-num"><?= $realMessages ?></div>
      <div class="stat-label">Real Messages</div>
    </div>
    <div class="stat-card">
      <div class="stat-num"><?= $unreadMessages ?></div>
      <div class="stat-label">Unread Real</div>
    </div>
    <div class="stat-card">
      <div class="stat-num"><?= $spamMessages ?></div>
      <div class="stat-label">Spam Captured</div>
    </div>
    <div class="stat-card">
      <div class="stat-num"><?= $publishedProjects ?></div>
      <div class="stat-label">Published Projects</div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div class="card-title">Recent Messages</div>
      <a class="tb-btn tb-btn-ghost" href="<?= ADMIN_URL ?>/messages/index.php">View All</a>
    </div>
    <?php if ($recentMessages): ?>
      <table class="tbl">
        <thead>
          <tr>
            <th>Name</th>
            <th>Subject</th>
            <th>Date</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentMessages as $m): ?>
            <?php $isSpam = (int)($m['is_spam'] ?? 0) === 1; $isRead = (int)($m['is_read'] ?? 0) === 1; ?>
            <tr>
              <td style="color:var(--white);font-weight:600;max-width:220px;" data-label="Name">
                <?= e($m['name']) ?>
              </td>
              <td><?= e($m['subject'] ?: 'â€”') ?></td>
              <td data-label="Date"><?= fmt_date($m['created_at']) ?></td>
              <td>
                <?php if ($isSpam): ?>
                  <span class="badge" style="background:rgba(245,158,11,0.12);color:#fbbf24;border:1px solid rgba(245,158,11,0.25);">Spam</span>
                <?php elseif ($isRead): ?>
                  <span class="badge badge-published">Read</span>
                <?php else: ?>
                  <span class="badge badge-draft">Unread</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="actions">
                  <a class="act-btn" href="<?= ADMIN_URL ?>/messages/index.php?filter=<?= $isSpam ? 'spam' : 'real' ?>&view=<?= (int)$m['id'] ?>">View</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php else: ?>
      <div class="empty">
        <div class="empty-icon">ðŸ“¥</div>
        <div class="empty-title">No messages yet</div>
        <p style="margin-top:0.5rem;font-size:0.84rem;">
          Contact form submissions will show up here.
        </p>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php layout_foot(); ?>


