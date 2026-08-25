<?php
require __DIR__ . '/config/db.php';
require_role('ADMIN');
$admin = current_user();

$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$edit = null;
if ($edit_id) {
    $s = db()->prepare("SELECT * FROM Announcements WHERE announcement_id=?");
    $s->execute([$edit_id]);
    $edit = $s->fetch();
}

$rows = db()->query("SELECT * FROM Announcements ORDER BY published_at DESC")->fetchAll();
$flashMsg = flash('ok');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Announcements – Admin</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="topbar">
  <div class="brand"><span class="logo-mark sm">WKU</span><span>Administrator Panel</span></div>
  <div class="user-chip">
    <span><?= h($admin['name']) ?> · Admin</span>
    <a href="logout.php" class="btn ghost sm">Logout</a>
  </div>
</header>
<div class="layout">
  <aside class="sidebar">
    <nav>
      <a class="nav-item" href="admin.php">Overview</a>
      <a class="nav-item" href="admin_users.php">Users</a>
      <a class="nav-item" href="admin_programs.php">Programs</a>
      <a class="nav-item active" href="admin_announcements.php">Announcements</a>
      <a class="nav-item" href="notifications.php">Notifications</a>
      <a class="nav-item" href="profile.php">Profile</a>
    </nav>
  </aside>
  <main class="content">
    <h2>Announcements</h2>
    <p class="muted">Broadcast messages to all users or specific roles.</p>

    <?php if ($flashMsg): ?><div style="background:#e7f5ee;color:#2e8b57;padding:12px;border-radius:8px;margin:12px 0;"><?= h($flashMsg) ?></div><?php endif; ?>

    <section class="panel">
      <div class="panel-head"><h3><?= $edit ? 'Edit Announcement' : 'New Announcement' ?></h3></div>
      <form method="post" action="actions/announcement_save.php" class="auth-form two-col">
        <?php if ($edit): ?><input type="hidden" name="announcement_id" value="<?= (int)$edit['announcement_id'] ?>"><?php endif; ?>
        <label class="full">Title <input name="title" value="<?= h($edit['title'] ?? '') ?>" required></label>
        <label>Audience
          <select name="audience">
            <?php foreach (['ALL','STUDENT','OFFICER'] as $a): ?>
              <option value="<?= $a ?>" <?= ($edit && $edit['audience']===$a)?'selected':'' ?>><?= $a ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Status
          <select name="is_active">
            <option value="1" <?= (!$edit || $edit['is_active'])?'selected':'' ?>>Active</option>
            <option value="0" <?= ($edit && !$edit['is_active'])?'selected':'' ?>>Inactive</option>
          </select>
        </label>
        <label class="full">Content <textarea name="content" rows="4" required><?= h($edit['content'] ?? '') ?></textarea></label>
        <button type="submit" name="action" value="save" class="btn primary full">
          <?= $edit ? 'Save Changes' : 'Publish Announcement' ?>
        </button>
        <?php if ($edit): ?>
          <a href="admin_announcements.php" class="btn ghost full" style="border-color:#003366;color:#003366;text-align:center;text-decoration:none;line-height:36px;">Cancel</a>
        <?php endif; ?>
      </form>
    </section>

    <section class="panel">
      <div class="panel-head"><h3>All Announcements (<?= count($rows) ?>)</h3></div>
      <table class="data-table">
        <thead><tr><th>ID</th><th>Title</th><th>Audience</th><th>Published</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="6" style="color:#6b7689;text-align:center;">No announcements yet.</td></tr>
        <?php else: foreach ($rows as $a): ?>
          <tr>
            <td>AN-<?= str_pad($a['announcement_id'],3,'0',STR_PAD_LEFT) ?></td>
            <td><strong><?= h($a['title']) ?></strong><br><span style="color:#6b7689;font-size:12px;"><?= h(mb_substr($a['content'],0,80)) ?>...</span></td>
            <td><?= h($a['audience']) ?></td>
            <td><?= h(date('Y-m-d', strtotime($a['published_at']))) ?></td>
            <td><span class="status <?= $a['is_active']?'approved':'rejected' ?>"><?= $a['is_active']?'Active':'Inactive' ?></span></td>
            <td>
              <a href="?edit=<?= (int)$a['announcement_id'] ?>">Edit</a>
              · <form method="post" action="actions/announcement_save.php" style="display:inline;" onsubmit="return confirm('Delete this announcement?');">
                  <input type="hidden" name="announcement_id" value="<?= (int)$a['announcement_id'] ?>">
                  <input type="hidden" name="action" value="delete">
                  <button type="submit" style="background:none;border:none;color:#c0392b;cursor:pointer;padding:0;font:inherit;">Delete</button>
                </form>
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
