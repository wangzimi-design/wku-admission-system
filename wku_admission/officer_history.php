<?php
require __DIR__ . '/config/db.php';
require_role('OFFICER');
$officer = current_user();

$mine_only = isset($_GET['mine']) && $_GET['mine'] === '1';
$decision  = $_GET['decision'] ?? '';
$where = [];
$params = [];
if ($mine_only) { $where[] = "r.officer_id = ?"; $params[] = $officer['user_id']; }
if (in_array($decision, ['APPROVE','REJECT','REQUEST_DOCS','PENDING'], true)) {
    $where[] = "r.decision = ?"; $params[] = $decision;
}
$sql = "SELECT r.*, a.application_id, u.name AS student_name, u.nationality, p.program_name,
               o.name AS officer_name
        FROM Reviews r
        JOIN Applications a ON r.application_id=a.application_id
        JOIN Users u ON a.user_id=u.user_id
        JOIN Programs p ON a.program_id=p.program_id
        JOIN Users o ON r.officer_id=o.user_id";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY r.reviewed_at DESC";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Review History – Officer Portal</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="topbar">
  <div class="brand"><span class="logo-mark sm">WKU</span><span>Admission Officer Portal</span></div>
  <div class="user-chip">
    <span><?= h($officer['name']) ?> · Officer</span>
    <a href="logout.php" class="btn ghost sm">Logout</a>
  </div>
</header>
<div class="layout">
  <aside class="sidebar">
    <nav>
      <a class="nav-item" href="officer.php">Review Queue</a>
      <a class="nav-item" href="officer_verify.php">Document Verification</a>
      <a class="nav-item active" href="officer_history.php">Review History</a>
      <a class="nav-item" href="notifications.php">Notifications</a>
      <a class="nav-item" href="profile.php">Profile</a>
    </nav>
  </aside>
  <main class="content">
    <h2>Review History</h2>
    <p class="muted">Past decisions on applications, with filtering.</p>

    <section class="panel">
      <div class="panel-head">
        <h3>Filter</h3>
        <form method="get" style="display:flex;gap:10px;align-items:center;">
          <label style="font-size:13px;display:flex;align-items:center;gap:4px;">
            <input type="checkbox" name="mine" value="1" <?= $mine_only?'checked':'' ?>> My reviews only
          </label>
          <select name="decision" style="padding:8px;border:1px solid #e3e8f0;border-radius:6px;">
            <option value="">All decisions</option>
            <?php foreach (['APPROVE','REJECT','REQUEST_DOCS','PENDING'] as $d): ?>
              <option value="<?= $d ?>" <?= $decision===$d?'selected':'' ?>><?= $d ?></option>
            <?php endforeach; ?>
          </select>
          <button class="btn primary sm" type="submit">Apply</button>
          <a class="btn ghost sm" style="border-color:#003366;color:#003366;" href="officer_history.php">Clear</a>
        </form>
      </div>
      <table class="data-table">
        <thead><tr><th>Date</th><th>App ID</th><th>Student</th><th>Program</th><th>Decision</th><th>Officer</th><th>Remarks</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="7" style="color:#6b7689;text-align:center;">No reviews match the filter.</td></tr>
        <?php else: foreach ($rows as $r):
          $cls = ['APPROVE'=>'approved','REJECT'=>'rejected','REQUEST_DOCS'=>'pending','PENDING'=>'under-review'][$r['decision']] ?? 'pending';
        ?>
          <tr>
            <td><?= h(date('Y-m-d H:i', strtotime($r['reviewed_at']))) ?></td>
            <td>#A-<?= str_pad($r['application_id'],4,'0',STR_PAD_LEFT) ?></td>
            <td><?= h($r['student_name']) ?> (<?= h($r['nationality']) ?>)</td>
            <td><?= h($r['program_name']) ?></td>
            <td><span class="status <?= $cls ?>"><?= h($r['decision']) ?></span></td>
            <td><?= h($r['officer_name']) ?></td>
            <td><?= h($r['remarks']) ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </section>
  </main>
</div>
</body>
</html>
