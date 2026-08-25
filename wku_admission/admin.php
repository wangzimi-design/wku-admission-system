<?php
require __DIR__ . '/config/db.php';
require_role('ADMIN');
$admin = current_user();
$unread = unread_count((int)$admin['user_id']);

$total      = (int) db()->query("SELECT COUNT(*) FROM Applications")->fetchColumn();
$approved   = (int) db()->query("SELECT COUNT(*) FROM Applications WHERE status='APPROVED'")->fetchColumn();
$pending    = (int) db()->query("SELECT COUNT(*) FROM Applications WHERE status IN ('SUBMITTED','UNDER_REVIEW','DOCUMENTS_REQUIRED')")->fetchColumn();
$enrolled   = (int) db()->query("SELECT COUNT(*) FROM Applications WHERE status='ENROLLED'")->fetchColumn();
$rejected   = (int) db()->query("SELECT COUNT(*) FROM Applications WHERE status='REJECTED'")->fetchColumn();
$totalUsers = (int) db()->query("SELECT COUNT(*) FROM Users")->fetchColumn();
$totalProg  = (int) db()->query("SELECT COUNT(*) FROM Programs WHERE is_active=1")->fetchColumn();

$byProgram = db()->query(
    "SELECT p.program_name, COUNT(a.application_id) AS apps
     FROM Programs p LEFT JOIN Applications a ON a.program_id = p.program_id
     GROUP BY p.program_name ORDER BY apps DESC"
)->fetchAll();
$maxApps = 1;
foreach ($byProgram as $r) if ($r['apps'] > $maxApps) $maxApps = (int)$r['apps'];

$byNationality = db()->query(
    "SELECT u.nationality, COUNT(*) AS apps
     FROM Applications a JOIN Users u ON a.user_id=u.user_id
     GROUP BY u.nationality ORDER BY apps DESC"
)->fetchAll();

$totalDocs = (int) db()->query("SELECT COUNT(*) FROM Documents")->fetchColumn();
$verDocs   = (int) db()->query("SELECT COUNT(*) FROM Documents WHERE status='VERIFIED'")->fetchColumn();
$rate      = $totalDocs ? round($verDocs/$totalDocs*100) : 0;

$upcoming = db()->query("SELECT * FROM Programs WHERE is_active=1 AND deadline >= CURDATE() ORDER BY deadline ASC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Panel – WKU Admission</title>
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
      <a class="nav-item active" href="admin.php">Overview</a>
      <a class="nav-item" href="admin_users.php">Users <span class="badge"><?= $totalUsers ?></span></a>
      <a class="nav-item" href="admin_programs.php">Programs <span class="badge"><?= $totalProg ?></span></a>
      <a class="nav-item" href="admin_announcements.php">Announcements</a>
      <a class="nav-item" href="notifications.php">Notifications <?php if ($unread): ?><span class="badge"><?= $unread ?></span><?php endif; ?></a>
      <a class="nav-item" href="profile.php">Profile</a>
    </nav>
  </aside>

  <main class="content">
    <h2>System Overview</h2>
    <p class="muted">Live admission statistics, user management, and global settings.</p>

    <section class="cards">
      <div class="card stat"><div class="stat-label">Total Applicants</div><div class="stat-value"><?= $total ?></div></div>
      <div class="card stat"><div class="stat-label">Approved</div><div class="stat-value status approved"><?= $approved ?></div></div>
      <div class="card stat"><div class="stat-label">Pending Review</div><div class="stat-value status pending"><?= $pending ?></div></div>
      <div class="card stat"><div class="stat-label">Enrolled</div><div class="stat-value status approved"><?= $enrolled ?></div></div>
    </section>

    <section class="panel">
      <div class="panel-head"><h3>Applications by Program</h3></div>
      <div class="chart">
      <?php if (!$byProgram): ?>
        <p class="muted">No data.</p>
      <?php else: foreach ($byProgram as $r): $pct = round(((int)$r['apps']/$maxApps)*100); ?>
        <div class="bar">
          <span class="bar-label"><?= h($r['program_name']) ?></span>
          <div class="bar-track">
            <div class="bar-fill" style="width:<?= max(8,$pct) ?>%"><?= (int)$r['apps'] ?> apps</div>
          </div>
        </div>
      <?php endforeach; endif; ?>
      </div>
    </section>

    <section class="panel">
      <div class="panel-head">
        <h3>Upcoming Deadlines</h3>
        <a class="btn primary sm" href="admin_programs.php">Manage Programs</a>
      </div>
      <table class="data-table">
        <thead><tr><th>Program</th><th>Level</th><th>Deadline</th><th>Days Left</th></tr></thead>
        <tbody>
        <?php if (!$upcoming): ?>
          <tr><td colspan="4" style="color:#6b7689;text-align:center;">No upcoming deadlines.</td></tr>
        <?php else: foreach ($upcoming as $u):
          $days = (int)((strtotime($u['deadline']) - time())/86400); ?>
          <tr>
            <td><?= h($u['program_name']) ?></td>
            <td><?= h($u['program_level']) ?></td>
            <td><?= h($u['deadline']) ?></td>
            <td><span class="status <?= $days<14?'pending':'approved' ?>"><?= $days ?> days</span></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </section>

    <section class="panel">
      <div class="panel-head"><h3>Reports</h3></div>
      <div class="report-grid">
        <div class="report-card">
          <h4>Overall Admission</h4>
          <p>Total <?= $total ?> · Approved <?= $approved ?> · Rejected <?= $rejected ?> · Pending <?= $pending ?></p>
          <a class="btn primary sm" href="actions/export_csv.php?type=applications">Download CSV</a>
        </div>
        <div class="report-card">
          <h4>Nationality Distribution</h4>
          <p>
            <?php foreach (array_slice($byNationality,0,5) as $n): ?>
              <?= h($n['nationality']) ?>: <?= (int)$n['apps'] ?> ·
            <?php endforeach; ?>
          </p>
          <a class="btn primary sm" href="actions/export_csv.php?type=nationality">Download CSV</a>
        </div>
        <div class="report-card">
          <h4>Document Compliance</h4>
          <p><?= $verDocs ?> / <?= $totalDocs ?> documents verified (<?= $rate ?>%).</p>
          <a class="btn primary sm" href="actions/export_csv.php?type=documents">Download CSV</a>
        </div>
      </div>
    </section>
  </main>
</div>
</body>
</html>
