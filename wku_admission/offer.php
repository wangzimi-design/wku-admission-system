<?php
require __DIR__ . '/config/db.php';
require_role('STUDENT');
$u = current_user();

$app = db()->prepare(
    "SELECT a.*, p.program_name, p.tuition_usd, p.duration_years
     FROM Applications a JOIN Programs p ON a.program_id=p.program_id
     WHERE a.user_id=? ORDER BY a.application_id DESC LIMIT 1"
);
$app->execute([$u['user_id']]);
$app = $app->fetch();

$offer = null;
if ($app) {
    $s = db()->prepare("SELECT * FROM OfferLetters WHERE application_id=?");
    $s->execute([$app['application_id']]);
    $offer = $s->fetch();
}

$flashMsg = flash('ok');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Offer Letter – WKU Admission</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .offer-paper {background:#fff;border:1px solid #e3e8f0;border-radius:10px;padding:40px;
                max-width:800px;margin:20px auto;box-shadow:var(--shadow);}
  .offer-paper h2 {color:var(--primary);text-align:center;}
  .offer-paper p {line-height:1.7;}
  .offer-paper .seal {display:inline-block;border:3px solid var(--accent);color:var(--accent);
                      padding:8px 18px;border-radius:8px;font-weight:700;letter-spacing:2px;}
</style>
</head>
<body>
<header class="topbar">
  <div class="brand"><span class="logo-mark sm">WKU</span><span>Online Admission System</span></div>
  <div class="user-chip">
    <span><?= h($u['name']) ?> · Student</span>
    <a href="logout.php" class="btn ghost sm">Logout</a>
  </div>
</header>
<div class="layout">
  <aside class="sidebar">
    <nav>
      <a class="nav-item" href="student.php">← Back to Dashboard</a>
      <a class="nav-item active" href="offer.php">Offer Letter</a>
    </nav>
  </aside>
  <main class="content">
    <h2>Offer Letter</h2>

    <?php if ($flashMsg): ?>
      <div style="background:#e7f5ee;color:#2e8b57;padding:12px;border-radius:8px;margin:12px 0;"><?= h($flashMsg) ?></div>
    <?php endif; ?>

    <?php if (!$app || $app['status'] !== 'APPROVED' && $app['status'] !== 'ENROLLED'): ?>
      <div class="panel">
        <p>No offer has been issued yet. Once your application is approved, your offer letter will appear here.</p>
        <p>Current status: <strong><?= h($app['status'] ?? 'No application') ?></strong></p>
      </div>
    <?php else: ?>
      <div class="offer-paper">
        <p style="text-align:center;"><span class="seal">WKU OFFICIAL</span></p>
        <h2>Letter of Admission</h2>
        <p style="text-align:right;color:#6b7689;font-size:13px;">
          Date: <?= h(date('F j, Y', strtotime($offer['issued_at'] ?? 'now'))) ?><br>
          Reference: WKU-<?= str_pad($app['application_id'],6,'0',STR_PAD_LEFT) ?>
        </p>
        <p>Dear <strong><?= h($u['name']) ?></strong>,</p>
        <p>It is our great pleasure to inform you that you have been <strong>admitted</strong> to
           <strong><?= h($app['program_name']) ?></strong> (<?= h($app['duration_years']) ?>-year program)
           at Wenzhou-Kean University, commencing Fall 2026.</p>
        <p>Annual tuition: <strong>USD $<?= number_format($app['tuition_usd']) ?></strong>.
           A non-refundable enrollment deposit of USD $1,000 is due within 30 days of accepting this offer.</p>
        <p>Please confirm your acceptance using the button below. If you do not accept within 30 days,
           your offer will be considered withdrawn.</p>
        <p>We look forward to welcoming you to the WKU community.</p>
        <p style="margin-top:30px;">
          Sincerely,<br>
          <strong>WKU International Admissions Office</strong><br>
          Wenzhou-Kean University
        </p>
      </div>

      <div style="text-align:center;margin:20px;">
        <?php if ($offer && $offer['accepted']): ?>
          <p><span class="status approved">Offer Accepted</span> on <?= h(date('Y-m-d', strtotime($offer['accepted_at']))) ?></p>
        <?php else: ?>
          <form method="post" action="actions/accept_offer.php" style="display:inline;">
            <input type="hidden" name="application_id" value="<?= (int)$app['application_id'] ?>">
            <button type="submit" class="btn success" onclick="return confirm('Accept this offer? This action cannot be undone.')">
              ✓ Accept Offer
            </button>
          </form>
          <button class="btn primary" onclick="window.print()">Print / Save as PDF</button>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
