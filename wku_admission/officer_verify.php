<?php
require __DIR__ . '/config/db.php';
require_role('OFFICER');
$officer = current_user();

$filter = $_GET['status'] ?? 'PENDING';
$allowed = ['PENDING','VERIFIED','REJECTED','ALL'];
if (!in_array($filter,$allowed,true)) $filter = 'PENDING';

$sql = "SELECT d.*, a.application_id, u.name AS student_name, p.program_name
        FROM Documents d
        JOIN Applications a ON d.application_id=a.application_id
        JOIN Users u ON a.user_id=u.user_id
        JOIN Programs p ON a.program_id=p.program_id";
$params = [];
if ($filter !== 'ALL') { $sql .= " WHERE d.status = ?"; $params[] = $filter; }
$sql .= " ORDER BY d.uploaded_at DESC";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$docs = $stmt->fetchAll();

$flashMsg = flash('ok');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Document Verification – Officer Portal</title>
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
      <a class="nav-item active" href="officer_verify.php">Document Verification</a>
      <a class="nav-item" href="officer_history.php">Review History</a>
      <a class="nav-item" href="notifications.php">Notifications</a>
      <a class="nav-item" href="profile.php">Profile</a>
    </nav>
  </aside>
  <main class="content">
    <h2>Document Verification</h2>
    <p class="muted">Inspect uploaded documents directly without opening individual applications.</p>

    <?php if ($flashMsg): ?>
      <div style="background:#e7f5ee;color:#2e8b57;padding:12px;border-radius:8px;margin:12px 0;"><?= h($flashMsg) ?></div>
    <?php endif; ?>

    <section class="panel">
      <div class="panel-head">
        <h3>Documents (<?= count($docs) ?>)</h3>
        <div>
          <?php foreach (['PENDING','VERIFIED','REJECTED','ALL'] as $s): ?>
            <a class="btn <?= $filter===$s?'primary':'ghost' ?> sm"
               style="<?= $filter===$s?'':'border-color:#003366;color:#003366;' ?>"
               href="?status=<?= $s ?>"><?= $s ?></a>
          <?php endforeach; ?>
        </div>
      </div>

      <form method="post" action="actions/verify_documents_bulk.php">
        <table class="data-table">
          <thead><tr>
            <th>Application</th><th>Student</th><th>Program</th>
            <th>Type</th><th>File</th><th>Uploaded</th><th>Current</th><th>Set Status</th>
          </tr></thead>
          <tbody>
            <?php if (!$docs): ?>
              <tr><td colspan="8" style="color:#6b7689;text-align:center;">No documents match the filter.</td></tr>
            <?php else: foreach ($docs as $d): ?>
              <tr>
                <td>#A-<?= str_pad($d['application_id'],4,'0',STR_PAD_LEFT) ?></td>
                <td><?= h($d['student_name']) ?></td>
                <td><?= h($d['program_name']) ?></td>
                <td><?= h(str_replace('_',' ',$d['type'])) ?></td>
                <td><a href="actions/file.php?doc=<?= (int)$d['document_id'] ?>" target="_blank"><?= h($d['file_name']) ?></a></td>
                <td><?= h(date('Y-m-d', strtotime($d['uploaded_at']))) ?></td>
                <td><span class="status <?= strtolower($d['status']) ?>"><?= h($d['status']) ?></span></td>
                <td>
                  <select name="doc_status[<?= (int)$d['document_id'] ?>]">
                    <option value="">-- keep --</option>
                    <option value="VERIFIED">Verify</option>
                    <option value="REJECTED">Reject</option>
                    <option value="PENDING">Re-pending</option>
                  </select>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
        <?php if ($docs): ?>
          <div style="margin-top:14px;">
            <button class="btn primary" type="submit">Apply Bulk Updates</button>
          </div>
        <?php endif; ?>
      </form>
    </section>
  </main>
</div>
</body>
</html>
