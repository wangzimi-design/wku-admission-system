<?php
require __DIR__ . '/config/db.php';
require_role('STUDENT');
$user = current_user();
$unread = unread_count((int)$user['user_id']);
$announcements = get_announcements('STUDENT');

// Programs list for the form
$programs = db()->query("SELECT * FROM Programs WHERE is_active = 1 ORDER BY program_name")->fetchAll();

// Latest application for this user
$app = db()->prepare("SELECT a.*, p.program_name, p.tuition_usd FROM Applications a
                      JOIN Programs p ON a.program_id = p.program_id
                      WHERE a.user_id = ? ORDER BY a.application_id DESC LIMIT 1");
$app->execute([$user['user_id']]);
$app = $app->fetch();

$docs = [];
if ($app) {
    $stmt = db()->prepare("SELECT * FROM Documents WHERE application_id = ? ORDER BY uploaded_at DESC");
    $stmt->execute([$app['application_id']]);
    $docs = $stmt->fetchAll();
}

$notifs = db()->prepare("SELECT * FROM Notifications WHERE user_id = ? ORDER BY sent_at DESC LIMIT 5");
$notifs->execute([$user['user_id']]);
$notifs = $notifs->fetchAll();

$verifiedCount = 0; $totalCount = count($docs);
foreach ($docs as $d) if ($d['status'] === 'VERIFIED') $verifiedCount++;

$paid = false;
$offer = null;
if ($app) {
    $p = db()->prepare("SELECT 1 FROM Payments WHERE application_id = ? AND status = 'PAID'");
    $p->execute([$app['application_id']]);
    $paid = (bool) $p->fetchColumn();
    $o = db()->prepare("SELECT * FROM OfferLetters WHERE application_id = ?");
    $o->execute([$app['application_id']]);
    $offer = $o->fetch();
}

$flashMsg = flash('ok');
$canEdit = !$app || $app['status'] === 'DRAFT';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Dashboard – WKU Admission</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="topbar">
  <div class="brand"><span class="logo-mark sm">WKU</span><span>Online Admission System</span></div>
  <div class="user-chip">
    <span><?= h($user['name']) ?> · Student</span>
    <a href="logout.php" class="btn ghost sm">Logout</a>
  </div>
</header>

<div class="layout">
  <aside class="sidebar">
    <nav>
      <a class="nav-item active" href="student.php">Dashboard</a>
      <a class="nav-item" href="student.php#apply">My Application</a>
      <a class="nav-item" href="student.php#docs">Documents</a>
      <a class="nav-item" href="payment.php">Application Fee
        <?php if ($paid): ?><span class="badge" style="background:#2e8b57;">Paid</span><?php endif; ?>
      </a>
      <a class="nav-item" href="offer.php">Offer Letter
        <?php if ($offer && $offer['accepted']): ?><span class="badge" style="background:#2e8b57;">Accepted</span><?php endif; ?>
      </a>
      <a class="nav-item" href="notifications.php">Notifications
        <?php if ($unread): ?><span class="badge"><?= $unread ?></span><?php endif; ?>
      </a>
      <a class="nav-item" href="profile.php">Profile</a>
    </nav>
  </aside>

  <main class="content">
    <h2>Welcome back, <?= h(explode(' ', $user['name'])[0]) ?></h2>
    <p class="muted">Track your application, upload documents, and manage your admission journey.</p>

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
      <div class="card stat">
        <div class="stat-label">Application Status</div>
        <div class="stat-value status <?= $app ? strtolower(str_replace('_','-',$app['status'])) : 'pending' ?>">
          <?= $app ? h(str_replace('_',' ', $app['status'])) : 'No Application' ?>
        </div>
      </div>
      <div class="card stat">
        <div class="stat-label">Program</div>
        <div class="stat-value" style="font-size:14px;"><?= $app ? h($app['program_name']) : '—' ?></div>
      </div>
      <div class="card stat">
        <div class="stat-label">Documents</div>
        <div class="stat-value"><?= $verifiedCount ?> / <?= $totalCount ?> Verified</div>
      </div>
      <div class="card stat">
        <div class="stat-label">Application Fee</div>
        <div class="stat-value status <?= $paid ? 'approved' : 'pending' ?>">
          <a href="payment.php" style="color:inherit;text-decoration:none;">
            <?= $paid ? 'Paid ($100)' : 'Pay $100' ?>
          </a>
        </div>
      </div>
    </section>

    <section class="panel" id="apply">
      <div class="panel-head">
        <h3>Application Form</h3>
        <?php if ($app): ?>
          <span class="tag">Last updated <?= h(date('Y-m-d H:i', strtotime($app['updated_at']))) ?></span>
        <?php endif; ?>
      </div>

      <?php if (!$canEdit): ?>
        <p>Your application has been <strong><?= h(str_replace('_',' ',$app['status'])) ?></strong> and cannot be edited.</p>
        <table class="data-table"><tbody>
          <tr><td><strong>Program</strong></td><td><?= h($app['program_name']) ?></td></tr>
          <tr><td><strong>GPA</strong></td><td><?= h($app['gpa']) ?></td></tr>
          <tr><td><strong>English Score</strong></td><td><?= h($app['english_score']) ?></td></tr>
          <tr><td><strong>Submitted</strong></td><td><?= h($app['submission_date']) ?></td></tr>
          <tr><td><strong>Personal Statement</strong></td><td><?= nl2br(h($app['personal_stmt'])) ?></td></tr>
        </tbody></table>
        <?php if ($app['status'] === 'APPROVED' || $app['status'] === 'ENROLLED'): ?>
          <p style="margin-top:14px;"><a class="btn success" href="offer.php">View Offer Letter →</a></p>
        <?php elseif ($app['status'] === 'DOCUMENTS_REQUIRED'): ?>
          <p style="margin-top:14px;color:#e58a00;"><strong>Action needed:</strong> The officer has requested additional documents. Please upload them below.</p>
        <?php endif; ?>
      <?php else: ?>
        <form class="auth-form two-col" method="post" action="actions/save_application.php">
          <label>Program of Interest
            <select name="program_id" required>
              <?php foreach ($programs as $p): ?>
                <option value="<?= (int)$p['program_id'] ?>"
                  <?= ($app && $app['program_id']==$p['program_id'])?'selected':'' ?>>
                  <?= h($p['program_name']) ?> ($<?= number_format($p['tuition_usd']) ?>/yr)
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>GPA
            <input type="number" step="0.01" name="gpa" value="<?= h($app['gpa'] ?? '') ?>" placeholder="e.g. 3.85">
          </label>
          <label>English Test Score
            <input type="text" name="english_score" value="<?= h($app['english_score'] ?? '') ?>" placeholder="IELTS 7.0 / TOEFL 95">
          </label>
          <label>&nbsp;</label>
          <label class="full">Personal Statement
            <textarea rows="4" name="personal_stmt" placeholder="Tell us about yourself and why you want to join WKU..."><?= h($app['personal_stmt'] ?? '') ?></textarea>
          </label>
          <button type="submit" name="action" value="draft"  class="btn primary">Save Draft</button>
          <button type="submit" name="action" value="submit" class="btn success">Submit Application</button>
        </form>
      <?php endif; ?>
    </section>

    <section class="panel" id="docs">
      <div class="panel-head">
        <h3>Required Documents</h3>
        <?php if ($app): ?>
          <form method="post" action="actions/upload_document.php" enctype="multipart/form-data" style="display:flex;gap:8px;">
            <input type="hidden" name="application_id" value="<?= (int)$app['application_id'] ?>">
            <select name="type" required style="padding:6px;border:1px solid #e3e8f0;border-radius:6px;">
              <option value="">-- Type --</option>
              <option value="PASSPORT">Passport</option>
              <option value="TRANSCRIPT">Transcript</option>
              <option value="ENGLISH_CERT">English Cert.</option>
              <option value="RECOMMENDATION">Recommendation</option>
              <option value="FINANCIAL">Financial</option>
            </select>
            <input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png">
            <button class="btn primary sm" type="submit">+ Upload</button>
          </form>
        <?php else: ?>
          <span class="tag">Create an application first to upload documents</span>
        <?php endif; ?>
      </div>
      <table class="data-table">
        <thead><tr><th>Document</th><th>Type</th><th>Uploaded</th><th>Status</th><th>Note</th><th>Action</th></tr></thead>
        <tbody>
        <?php if (!$docs): ?>
          <tr><td colspan="6" style="color:#6b7689;text-align:center;">No documents uploaded yet.</td></tr>
        <?php else: foreach ($docs as $d): ?>
          <tr>
            <td><?= h($d['file_name']) ?></td>
            <td><?= h(str_replace('_',' ',$d['type'])) ?></td>
            <td><?= h(date('Y-m-d', strtotime($d['uploaded_at']))) ?></td>
            <td><span class="status <?= strtolower($d['status']) ?>"><?= h($d['status']) ?></span></td>
            <td><?= h($d['rejection_note'] ?? '') ?></td>
            <td>
              <a href="actions/file.php?doc=<?= (int)$d['document_id'] ?>" target="_blank">View</a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </section>

    <section class="panel">
      <div class="panel-head">
        <h3>Recent Notifications</h3>
        <a class="btn primary sm" href="notifications.php">View All<?php if ($unread): ?> (<?= $unread ?> unread)<?php endif; ?></a>
      </div>
      <ul class="notif-list">
      <?php if (!$notifs): ?>
        <li style="color:#6b7689;">No notifications yet.</li>
      <?php else: foreach ($notifs as $n): ?>
        <li>
          <strong><?= h(date('Y-m-d H:i', strtotime($n['sent_at']))) ?></strong> ·
          <em><?= h($n['title']) ?></em> — <?= h($n['message']) ?>
          <?php if (!$n['is_read']): ?> <span class="status pending" style="font-size:10px;">NEW</span><?php endif; ?>
        </li>
      <?php endforeach; endif; ?>
      </ul>
    </section>
  </main>
</div>
</body>
</html>
