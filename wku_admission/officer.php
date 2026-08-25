<?php
require __DIR__ . '/config/db.php';
require_role('OFFICER');
$officer = current_user();
$unread = unread_count((int)$officer['user_id']);
$announcements = get_announcements('OFFICER');

// Filters
$sel_id  = isset($_GET['app']) ? (int)$_GET['app'] : 0;
$search  = trim($_GET['q'] ?? '');

// Stats
$stats = [
    'pending'  => db()->query("SELECT COUNT(*) FROM Applications WHERE status IN ('SUBMITTED','UNDER_REVIEW','DOCUMENTS_REQUIRED')")->fetchColumn(),
    'today'    => db()->query("SELECT COUNT(*) FROM Reviews WHERE DATE(reviewed_at) = CURDATE() AND officer_id = " . (int)$officer['user_id'])->fetchColumn(),
    'approved' => db()->query("SELECT COUNT(*) FROM Applications WHERE status='APPROVED' AND MONTH(decision_date)=MONTH(CURDATE())")->fetchColumn(),
    'rejected' => db()->query("SELECT COUNT(*) FROM Applications WHERE status='REJECTED' AND MONTH(decision_date)=MONTH(CURDATE())")->fetchColumn(),
];

// Queue with optional search
$sql = "SELECT a.*, u.name AS student_name, u.nationality, p.program_name,
        (SELECT COUNT(*) FROM Documents d WHERE d.application_id=a.application_id) AS doc_count,
        (SELECT COUNT(*) FROM Documents d WHERE d.application_id=a.application_id AND d.status='VERIFIED') AS doc_verified
        FROM Applications a
        JOIN Users u ON a.user_id=u.user_id
        JOIN Programs p ON a.program_id=p.program_id
        WHERE a.status IN ('SUBMITTED','UNDER_REVIEW','DOCUMENTS_REQUIRED')";
$params = [];
if ($search) {
    $sql .= " AND (u.name LIKE ? OR p.program_name LIKE ? OR a.application_id = ?)";
    $like = "%$search%";
    $params = [$like, $like, is_numeric($search) ? (int)$search : -1];
}
$sql .= " ORDER BY a.submission_date ASC";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$queue = $stmt->fetchAll();

if (!$sel_id && $queue) $sel_id = (int)$queue[0]['application_id'];

// Selected app details
$sel = null; $sel_docs = []; $sel_payments = [];
if ($sel_id) {
    $stmt = db()->prepare(
        "SELECT a.*, u.name AS student_name, u.nationality, u.email, p.program_name
         FROM Applications a
         JOIN Users u ON a.user_id=u.user_id
         JOIN Programs p ON a.program_id=p.program_id
         WHERE a.application_id = ?"
    );
    $stmt->execute([$sel_id]);
    $sel = $stmt->fetch();
    if ($sel) {
        $stmt = db()->prepare("SELECT * FROM Documents WHERE application_id = ?");
        $stmt->execute([$sel_id]);
        $sel_docs = $stmt->fetchAll();
        $stmt = db()->prepare("SELECT * FROM Payments WHERE application_id = ? ORDER BY paid_at DESC");
        $stmt->execute([$sel_id]);
        $sel_payments = $stmt->fetchAll();
    }
}

$flashMsg = flash('ok');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Officer Portal – WKU Admission</title>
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
      <a class="nav-item active" href="officer.php">Review Queue <span class="badge"><?= (int)$stats['pending'] ?></span></a>
      <a class="nav-item" href="officer_verify.php">Document Verification</a>
      <a class="nav-item" href="officer_history.php">Review History</a>
      <a class="nav-item" href="notifications.php">Notifications <?php if ($unread): ?><span class="badge"><?= $unread ?></span><?php endif; ?></a>
      <a class="nav-item" href="profile.php">Profile</a>
    </nav>
  </aside>

  <main class="content">
    <h2>Application Review Queue</h2>
    <p class="muted">Review submitted applications, verify documents, and issue admission decisions.</p>

    <?php if ($flashMsg): ?>
      <div style="background:#e7f5ee;color:#2e8b57;padding:12px;border-radius:8px;margin:12px 0;"><?= h($flashMsg) ?></div>
    <?php endif; ?>

    <?php if ($announcements): ?>
      <section class="panel" style="background:linear-gradient(90deg,#fff,#fafbfd);">
        <div class="panel-head"><h3>Announcements</h3></div>
        <ul class="notif-list">
          <?php foreach ($announcements as $a): ?>
            <li><strong><?= h($a['title']) ?></strong> — <?= h($a['content']) ?>
                <span style="color:#6b7689;font-size:12px;"> · <?= h(date('Y-m-d', strtotime($a['published_at']))) ?></span></li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>

    <section class="cards">
      <div class="card stat"><div class="stat-label">Pending Review</div><div class="stat-value"><?= (int)$stats['pending'] ?></div></div>
      <div class="card stat"><div class="stat-label">My Reviews Today</div><div class="stat-value"><?= (int)$stats['today'] ?></div></div>
      <div class="card stat"><div class="stat-label">Approved (Month)</div><div class="stat-value status approved"><?= (int)$stats['approved'] ?></div></div>
      <div class="card stat"><div class="stat-label">Rejected (Month)</div><div class="stat-value status rejected"><?= (int)$stats['rejected'] ?></div></div>
    </section>

    <section class="panel">
      <div class="panel-head">
        <h3>Pending Applications</h3>
        <form method="get" style="display:flex;gap:8px;">
          <input class="search" name="q" value="<?= h($search) ?>" placeholder="Search name / program / ID...">
          <button class="btn primary sm" type="submit">Search</button>
          <?php if ($search): ?><a class="btn ghost sm" style="border-color:#003366;color:#003366;" href="officer.php">Clear</a><?php endif; ?>
        </form>
      </div>
      <table class="data-table">
        <thead><tr><th>ID</th><th>Student</th><th>Nationality</th><th>Program</th><th>Submitted</th><th>Docs</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php if (!$queue): ?>
          <tr><td colspan="8" style="color:#6b7689;text-align:center;">No applications match.</td></tr>
        <?php else: foreach ($queue as $q): ?>
          <tr>
            <td>#A-<?= str_pad($q['application_id'],4,'0',STR_PAD_LEFT) ?></td>
            <td><?= h($q['student_name']) ?></td>
            <td><?= h($q['nationality']) ?></td>
            <td><?= h($q['program_name']) ?></td>
            <td><?= h(date('Y-m-d', strtotime($q['submission_date']))) ?></td>
            <td><?= (int)$q['doc_verified'] ?> / <?= (int)$q['doc_count'] ?> verified</td>
            <td><span class="status <?= strtolower(str_replace('_','-',$q['status'])) ?>"><?= h(str_replace('_',' ',$q['status'])) ?></span></td>
            <td><a class="btn primary sm" href="?app=<?= (int)$q['application_id'] ?>#review">Review</a></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </section>

    <?php if ($sel): ?>
    <section class="panel" id="review">
      <div class="panel-head"><h3>Review: Application #A-<?= str_pad($sel['application_id'],4,'0',STR_PAD_LEFT) ?> – <?= h($sel['student_name']) ?></h3></div>
      <div class="review-grid">
        <div>
          <h4>Applicant Profile</h4>
          <p><strong>Program:</strong> <?= h($sel['program_name']) ?></p>
          <p><strong>GPA:</strong> <?= h($sel['gpa']) ?> / 4.00</p>
          <p><strong>English:</strong> <?= h($sel['english_score']) ?></p>
          <p><strong>Nationality:</strong> <?= h($sel['nationality']) ?></p>
          <p><strong>Email:</strong> <?= h($sel['email']) ?></p>
          <p><strong>Submitted:</strong> <?= h($sel['submission_date']) ?></p>
          <p><strong>Payment:</strong>
            <?php $paid=false; foreach($sel_payments as $p){ if($p['status']==='PAID'){$paid=true; break;} } ?>
            <span class="status <?= $paid?'approved':'pending' ?>"><?= $paid?'Paid':'Unpaid' ?></span>
          </p>
          <p><strong>Personal Statement:</strong></p>
          <p class="quote"><?= nl2br(h($sel['personal_stmt'])) ?></p>
        </div>
        <div>
          <h4>Document Verification</h4>
          <form method="post" action="actions/verify_documents.php">
            <input type="hidden" name="application_id" value="<?= (int)$sel['application_id'] ?>">
            <ul class="doc-check">
            <?php if (!$sel_docs): ?>
              <li style="color:#6b7689;">No documents uploaded.</li>
            <?php else: foreach ($sel_docs as $d): ?>
              <li>
                <span>
                  <?= h(str_replace('_',' ',$d['type'])) ?> —
                  <a href="actions/file.php?doc=<?= (int)$d['document_id'] ?>" target="_blank"><?= h($d['file_name']) ?></a>
                  <span class="status <?= strtolower($d['status']) ?>" style="margin-left:6px;"><?= h($d['status']) ?></span>
                </span>
                <select name="doc_status[<?= (int)$d['document_id'] ?>]">
                  <option value="PENDING"  <?= $d['status']==='PENDING'?'selected':'' ?>>Pending</option>
                  <option value="VERIFIED" <?= $d['status']==='VERIFIED'?'selected':'' ?>>Verify</option>
                  <option value="REJECTED" <?= $d['status']==='REJECTED'?'selected':'' ?>>Reject</option>
                </select>
              </li>
            <?php endforeach; endif; ?>
            </ul>
            <button class="btn primary sm" type="submit">Save Document Statuses</button>
          </form>

          <h4 style="margin-top:18px;">Decision</h4>
          <form method="post" action="actions/decide_application.php">
            <input type="hidden" name="application_id" value="<?= (int)$sel['application_id'] ?>">
            <label>Remarks
              <textarea rows="3" name="remarks" placeholder="Comments visible to student and admin..."></textarea>
            </label>
            <div class="actions">
              <button name="decision" value="APPROVE"       class="btn success">Approve</button>
              <button name="decision" value="REQUEST_DOCS"  class="btn warn">Request Documents</button>
              <button name="decision" value="REJECT"        class="btn danger">Reject</button>
            </div>
          </form>
        </div>
      </div>
    </section>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
