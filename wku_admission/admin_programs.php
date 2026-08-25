<?php
require __DIR__ . '/config/db.php';
require_role('ADMIN');
$admin = current_user();

$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$edit = null;
if ($edit_id) {
    $s = db()->prepare("SELECT * FROM Programs WHERE program_id=?");
    $s->execute([$edit_id]);
    $edit = $s->fetch();
}

$programs = db()->query("SELECT p.*, (SELECT COUNT(*) FROM Applications a WHERE a.program_id=p.program_id) AS apps
                         FROM Programs p ORDER BY is_active DESC, program_name")->fetchAll();

$flashMsg = flash('ok');
$err = flash('err');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Programs – Admin</title>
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
      <a class="nav-item active" href="admin_programs.php">Programs</a>
      <a class="nav-item" href="admin_announcements.php">Announcements</a>
      <a class="nav-item" href="notifications.php">Notifications</a>
      <a class="nav-item" href="profile.php">Profile</a>
    </nav>
  </aside>
  <main class="content">
    <h2>Programs & Deadlines</h2>
    <p class="muted">Manage academic programs, tuition, and application deadlines.</p>

    <?php if ($flashMsg): ?><div style="background:#e7f5ee;color:#2e8b57;padding:12px;border-radius:8px;margin:12px 0;"><?= h($flashMsg) ?></div><?php endif; ?>
    <?php if ($err): ?><div style="background:#fbe9e7;color:#c0392b;padding:12px;border-radius:8px;margin:12px 0;"><?= h($err) ?></div><?php endif; ?>

    <section class="panel">
      <div class="panel-head"><h3><?= $edit ? 'Edit Program' : 'Add New Program' ?></h3></div>
      <form method="post" action="actions/program_save.php" class="auth-form two-col">
        <?php if ($edit): ?><input type="hidden" name="program_id" value="<?= (int)$edit['program_id'] ?>"><?php endif; ?>
        <label>Program Name <input name="program_name" value="<?= h($edit['program_name'] ?? '') ?>" required></label>
        <label>Level
          <select name="program_level" required>
            <?php foreach (['UNDERGRADUATE','GRADUATE'] as $l): ?>
              <option <?= ($edit && $edit['program_level']===$l)?'selected':'' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Department <input name="department" value="<?= h($edit['department'] ?? '') ?>"></label>
        <label>Duration (years) <input type="number" step="0.5" name="duration_years" value="<?= h($edit['duration_years'] ?? '4.0') ?>"></label>
        <label>Tuition (USD / year) <input type="number" step="100" name="tuition_usd" value="<?= h($edit['tuition_usd'] ?? '14000') ?>"></label>
        <label>Application Deadline <input type="date" name="deadline" value="<?= h($edit['deadline'] ?? '') ?>"></label>
        <label class="full">Description <textarea rows="3" name="description"><?= h($edit['description'] ?? '') ?></textarea></label>
        <button type="submit" name="action" value="save" class="btn primary full">
          <?= $edit ? 'Save Changes' : 'Add Program' ?>
        </button>
        <?php if ($edit): ?>
          <a href="admin_programs.php" class="btn ghost full" style="border-color:#003366;color:#003366;text-align:center;text-decoration:none;line-height:36px;">Cancel</a>
        <?php endif; ?>
      </form>
    </section>

    <section class="panel">
      <div class="panel-head"><h3>All Programs (<?= count($programs) ?>)</h3></div>
      <table class="data-table">
        <thead><tr><th>ID</th><th>Name</th><th>Level</th><th>Department</th><th>Tuition</th><th>Deadline</th><th>Apps</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($programs as $p): ?>
          <tr>
            <td>P-<?= str_pad($p['program_id'],3,'0',STR_PAD_LEFT) ?></td>
            <td><?= h($p['program_name']) ?></td>
            <td><?= h($p['program_level']) ?></td>
            <td><?= h($p['department']) ?></td>
            <td>$<?= number_format($p['tuition_usd']) ?></td>
            <td><?= h($p['deadline']) ?></td>
            <td><?= (int)$p['apps'] ?></td>
            <td><span class="status <?= $p['is_active']?'approved':'rejected' ?>"><?= $p['is_active']?'Active':'Inactive' ?></span></td>
            <td>
              <a href="?edit=<?= (int)$p['program_id'] ?>">Edit</a>
              · <form method="post" action="actions/program_save.php" style="display:inline;">
                  <input type="hidden" name="program_id" value="<?= (int)$p['program_id'] ?>">
                  <input type="hidden" name="action" value="toggle">
                  <button type="submit" style="background:none;border:none;color:#003366;cursor:pointer;padding:0;font:inherit;">
                    <?= $p['is_active']?'Disable':'Enable' ?>
                  </button>
                </form>
              · <form method="post" action="actions/program_save.php" style="display:inline;" onsubmit="return confirm('Delete this program?');">
                  <input type="hidden" name="program_id" value="<?= (int)$p['program_id'] ?>">
                  <input type="hidden" name="action" value="delete">
                  <button type="submit" style="background:none;border:none;color:#c0392b;cursor:pointer;padding:0;font:inherit;">Delete</button>
                </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  </main>
</div>
</body>
</html>
