<?php
require __DIR__ . '/config/db.php';
if (!is_logged_in()) redirect('index.php?msg=auth');
$user = current_user();
$role = $user['role'];
$flashMsg = flash('ok');
$err = flash('err');
$back = $role === 'STUDENT' ? 'student.php' : ($role === 'OFFICER' ? 'officer.php' : 'admin.php');
$portal = $role === 'STUDENT' ? 'Online Admission System'
        : ($role === 'OFFICER' ? 'Admission Officer Portal' : 'Administrator Panel');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Profile – WKU Admission</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="topbar">
  <div class="brand"><span class="logo-mark sm">WKU</span><span><?= h($portal) ?></span></div>
  <div class="user-chip">
    <span><?= h($user['name']) ?> · <?= ucfirst(strtolower($role)) ?></span>
    <a href="logout.php" class="btn ghost sm">Logout</a>
  </div>
</header>

<div class="layout">
  <aside class="sidebar">
    <nav>
      <a class="nav-item" href="<?= h($back) ?>">← Back to Dashboard</a>
      <a class="nav-item active" href="profile.php">My Profile</a>
    </nav>
  </aside>

  <main class="content">
    <h2>My Profile</h2>
    <p class="muted">Manage your personal details and password.</p>

    <?php if ($flashMsg): ?>
      <div style="background:#e7f5ee;color:#2e8b57;padding:12px;border-radius:8px;margin:12px 0;"><?= h($flashMsg) ?></div>
    <?php endif; ?>
    <?php if ($err): ?>
      <div style="background:#fbe9e7;color:#c0392b;padding:12px;border-radius:8px;margin:12px 0;"><?= h($err) ?></div>
    <?php endif; ?>

    <section class="panel">
      <div class="panel-head"><h3>Personal Information</h3></div>
      <form method="post" action="actions/update_profile.php" class="auth-form two-col">
        <label>Full Name <input type="text" name="name" value="<?= h($user['name']) ?>" required></label>
        <label>Email (read-only) <input type="email" value="<?= h($user['email']) ?>" disabled></label>
        <label>Phone <input type="tel" name="phone" value="<?= h($user['phone']) ?>"></label>
        <label>Nationality
          <select name="nationality">
            <?php foreach (['China','USA','UK','UAE','India','Spain','Korea','Japan','Other'] as $n): ?>
              <option <?= $user['nationality']===$n?'selected':'' ?>><?= $n ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Date of Birth <input type="date" name="date_of_birth" value="<?= h($user['date_of_birth']) ?>"></label>
        <label>Role (read-only) <input value="<?= h($role) ?>" disabled></label>
        <button type="submit" name="action" value="info" class="btn primary full">Save Personal Info</button>
      </form>
    </section>

    <section class="panel">
      <div class="panel-head"><h3>Change Password</h3></div>
      <form method="post" action="actions/update_profile.php" class="auth-form two-col">
        <label>Current Password <input type="password" name="current_password" required></label>
        <label>&nbsp;</label>
        <label>New Password <input type="password" name="new_password" required></label>
        <label>Confirm New Password <input type="password" name="new_password_confirm" required></label>
        <button type="submit" name="action" value="password" class="btn primary full">Change Password</button>
      </form>
    </section>

    <section class="panel">
      <div class="panel-head"><h3>Account Information</h3></div>
      <table class="data-table"><tbody>
        <tr><td><strong>User ID</strong></td><td>U-<?= str_pad($user['user_id'],3,'0',STR_PAD_LEFT) ?></td></tr>
        <tr><td><strong>Account Created</strong></td><td><?= h($user['created_at']) ?></td></tr>
        <tr><td><strong>Last Updated</strong></td><td><?= h($user['updated_at']) ?></td></tr>
        <tr><td><strong>Status</strong></td><td><span class="status approved">Active</span></td></tr>
      </tbody></table>
    </section>
  </main>
</div>
</body>
</html>
