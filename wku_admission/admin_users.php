<?php
require __DIR__ . '/config/db.php';
require_role('ADMIN');
$admin = current_user();

$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$edit_user = null;
if ($edit_id) {
    $s = db()->prepare("SELECT * FROM Users WHERE user_id=?");
    $s->execute([$edit_id]);
    $edit_user = $s->fetch();
}

$search = trim($_GET['q'] ?? '');
$role_f = $_GET['role'] ?? '';

$sql = "SELECT * FROM Users";
$cond = []; $params = [];
if ($search) { $cond[] = "(name LIKE ? OR email LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if (in_array($role_f, ['STUDENT','OFFICER','ADMIN'], true)) { $cond[] = "role = ?"; $params[] = $role_f; }
if ($cond) $sql .= " WHERE " . implode(' AND ', $cond);
$sql .= " ORDER BY role, created_at DESC";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$flashMsg = flash('ok');
$err = flash('err');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>User Management – Admin</title>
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
      <a class="nav-item active" href="admin_users.php">Users</a>
      <a class="nav-item" href="admin_programs.php">Programs</a>
      <a class="nav-item" href="admin_announcements.php">Announcements</a>
      <a class="nav-item" href="notifications.php">Notifications</a>
      <a class="nav-item" href="profile.php">Profile</a>
    </nav>
  </aside>
  <main class="content">
    <h2>User Management</h2>
    <p class="muted">Add, edit, enable or disable system users.</p>

    <?php if ($flashMsg): ?><div style="background:#e7f5ee;color:#2e8b57;padding:12px;border-radius:8px;margin:12px 0;"><?= h($flashMsg) ?></div><?php endif; ?>
    <?php if ($err): ?><div style="background:#fbe9e7;color:#c0392b;padding:12px;border-radius:8px;margin:12px 0;"><?= h($err) ?></div><?php endif; ?>

    <section class="panel">
      <div class="panel-head"><h3><?= $edit_user ? 'Edit User U-'.str_pad($edit_user['user_id'],3,'0',STR_PAD_LEFT) : 'Add New User' ?></h3></div>
      <form method="post" action="actions/user_save.php" class="auth-form two-col">
        <?php if ($edit_user): ?>
          <input type="hidden" name="user_id" value="<?= (int)$edit_user['user_id'] ?>">
        <?php endif; ?>
        <label>Full Name <input name="name" value="<?= h($edit_user['name'] ?? '') ?>" required></label>
        <label>Email <input type="email" name="email" value="<?= h($edit_user['email'] ?? '') ?>" required <?= $edit_user?'readonly':'' ?>></label>
        <label>Role
          <select name="role" required>
            <?php foreach (['STUDENT','OFFICER','ADMIN'] as $r): ?>
              <option value="<?= $r ?>" <?= ($edit_user && $edit_user['role']===$r)?'selected':'' ?>><?= $r ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Nationality
          <select name="nationality">
            <option value="">--</option>
            <?php foreach (['China','USA','UK','UAE','India','Spain','Korea','Japan','Other'] as $n): ?>
              <option <?= ($edit_user && $edit_user['nationality']===$n)?'selected':'' ?>><?= $n ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Phone <input name="phone" value="<?= h($edit_user['phone'] ?? '') ?>"></label>
        <label><?= $edit_user ? 'New Password (leave blank to keep)' : 'Password (min 6 chars)' ?>
          <input type="password" name="password" <?= $edit_user?'':'required' ?>>
        </label>
        <button type="submit" name="action" value="save" class="btn primary full">
          <?= $edit_user ? 'Save Changes' : 'Add User' ?>
        </button>
        <?php if ($edit_user): ?>
          <a href="admin_users.php" class="btn ghost full" style="border-color:#003366;color:#003366;text-align:center;text-decoration:none;line-height:36px;">Cancel</a>
        <?php endif; ?>
      </form>
    </section>

    <section class="panel">
      <div class="panel-head">
        <h3>All Users (<?= count($users) ?>)</h3>
        <form method="get" style="display:flex;gap:8px;">
          <input class="search" name="q" value="<?= h($search) ?>" placeholder="Search name or email...">
          <select name="role" style="padding:8px;border:1px solid #e3e8f0;border-radius:6px;">
            <option value="">All roles</option>
            <?php foreach (['STUDENT','OFFICER','ADMIN'] as $r): ?>
              <option value="<?= $r ?>" <?= $role_f===$r?'selected':'' ?>><?= $r ?></option>
            <?php endforeach; ?>
          </select>
          <button class="btn primary sm" type="submit">Filter</button>
        </form>
      </div>
      <table class="data-table">
        <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Phone</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td>U-<?= str_pad($u['user_id'],3,'0',STR_PAD_LEFT) ?></td>
            <td><?= h($u['name']) ?></td>
            <td><?= h($u['email']) ?></td>
            <td><?= h($u['role']) ?></td>
            <td><?= h($u['phone']) ?></td>
            <td><span class="status <?= $u['is_active']?'approved':'rejected' ?>"><?= $u['is_active']?'Active':'Disabled' ?></span></td>
            <td><?= h(date('Y-m-d', strtotime($u['created_at']))) ?></td>
            <td>
              <a href="?edit=<?= (int)$u['user_id'] ?>">Edit</a>
              <?php if ((int)$u['user_id'] !== (int)$admin['user_id']): ?>
                · <form method="post" action="actions/user_save.php" style="display:inline;">
                  <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                  <input type="hidden" name="action" value="toggle">
                  <button type="submit" style="background:none;border:none;color:#003366;cursor:pointer;padding:0;font:inherit;">
                    <?= $u['is_active']?'Disable':'Enable' ?>
                  </button>
                </form>
                · <form method="post" action="actions/user_save.php" style="display:inline;" onsubmit="return confirm('Delete this user?');">
                  <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                  <input type="hidden" name="action" value="delete">
                  <button type="submit" style="background:none;border:none;color:#c0392b;cursor:pointer;padding:0;font:inherit;">Delete</button>
                </form>
              <?php endif; ?>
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
