<?php
require __DIR__ . '/config/db.php';
if (!is_logged_in()) redirect('index.php?msg=auth');
$u = current_user();
$role = $u['role'];
$back = $role === 'STUDENT' ? 'student.php' : ($role === 'OFFICER' ? 'officer.php' : 'admin.php');
$portal = $role === 'STUDENT' ? 'Online Admission System'
        : ($role === 'OFFICER' ? 'Admission Officer Portal' : 'Administrator Panel');

$all = db()->prepare("SELECT * FROM Notifications WHERE user_id=? ORDER BY sent_at DESC");
$all->execute([$u['user_id']]);
$all = $all->fetchAll();
$flashMsg = flash('ok');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Notifications – WKU Admission</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="topbar">
  <div class="brand"><span class="logo-mark sm">WKU</span><span><?= h($portal) ?></span></div>
  <div class="user-chip">
    <span><?= h($u['name']) ?> · <?= ucfirst(strtolower($role)) ?></span>
    <a href="logout.php" class="btn ghost sm">Logout</a>
  </div>
</header>
<div class="layout">
  <aside class="sidebar">
    <nav>
      <a class="nav-item" href="<?= h($back) ?>">← Back to Dashboard</a>
      <a class="nav-item active" href="notifications.php">All Notifications</a>
    </nav>
  </aside>
  <main class="content">
    <h2>Notifications</h2>
    <?php if ($flashMsg): ?>
      <div style="background:#e7f5ee;color:#2e8b57;padding:12px;border-radius:8px;margin:12px 0;"><?= h($flashMsg) ?></div>
    <?php endif; ?>

    <section class="panel">
      <div class="panel-head">
        <h3>Inbox (<?= count($all) ?>)</h3>
        <form method="post" action="actions/mark_read.php" style="display:flex;gap:8px;">
          <input type="hidden" name="all" value="1">
          <button class="btn primary sm" type="submit">Mark All as Read</button>
        </form>
      </div>
      <table class="data-table">
        <thead><tr><th>Date</th><th>Title</th><th>Message</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php if (!$all): ?>
            <tr><td colspan="5" style="color:#6b7689;text-align:center;">No notifications.</td></tr>
          <?php else: foreach ($all as $n): ?>
            <tr style="<?= !$n['is_read'] ? 'background:#fafbfd;font-weight:600;' : '' ?>">
              <td><?= h(date('Y-m-d H:i', strtotime($n['sent_at']))) ?></td>
              <td><?= h($n['title']) ?></td>
              <td><?= h($n['message']) ?></td>
              <td>
                <span class="status <?= $n['is_read']?'approved':'pending' ?>">
                  <?= $n['is_read']?'Read':'Unread' ?>
                </span>
              </td>
              <td>
                <?php if (!$n['is_read']): ?>
                  <form method="post" action="actions/mark_read.php" style="display:inline;">
                    <input type="hidden" name="id" value="<?= (int)$n['notification_id'] ?>">
                    <button class="btn ghost sm" style="border-color:#003366;color:#003366;" type="submit">Mark read</button>
                  </form>
                <?php else: ?>—<?php endif; ?>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </section>
  </main>
</div>
</body>
</html>
