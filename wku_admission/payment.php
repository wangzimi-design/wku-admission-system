<?php
require __DIR__ . '/config/db.php';
require_role('STUDENT');
$u = current_user();

$app = db()->prepare("SELECT a.*, p.program_name, p.tuition_usd
                      FROM Applications a JOIN Programs p ON a.program_id=p.program_id
                      WHERE a.user_id=? ORDER BY a.application_id DESC LIMIT 1");
$app->execute([$u['user_id']]);
$app = $app->fetch();

if (!$app) { flash('ok','Please create an application first.'); redirect('student.php'); }

$paid = false;
$pay  = db()->prepare("SELECT * FROM Payments WHERE application_id=? AND status='PAID' LIMIT 1");
$pay->execute([$app['application_id']]);
$pay = $pay->fetch();
if ($pay) $paid = true;

$flashMsg = flash('ok');
$err = flash('err');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Application Fee – WKU Admission</title>
<link rel="stylesheet" href="css/style.css">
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
      <a class="nav-item active" href="payment.php">Application Fee</a>
    </nav>
  </aside>
  <main class="content">
    <h2>Application Fee Payment</h2>
    <p class="muted">A non-refundable USD $100 fee is required to process your application.</p>

    <?php if ($flashMsg): ?>
      <div style="background:#e7f5ee;color:#2e8b57;padding:12px;border-radius:8px;margin:12px 0;"><?= h($flashMsg) ?></div>
    <?php endif; ?>
    <?php if ($err): ?>
      <div style="background:#fbe9e7;color:#c0392b;padding:12px;border-radius:8px;margin:12px 0;"><?= h($err) ?></div>
    <?php endif; ?>

    <section class="panel">
      <div class="panel-head"><h3>Order Summary</h3></div>
      <table class="data-table"><tbody>
        <tr><td>Application ID</td><td>#A-<?= str_pad($app['application_id'],4,'0',STR_PAD_LEFT) ?></td></tr>
        <tr><td>Program</td><td><?= h($app['program_name']) ?></td></tr>
        <tr><td>Applicant</td><td><?= h($u['name']) ?></td></tr>
        <tr><td><strong>Total Due</strong></td><td><strong>USD $100.00</strong></td></tr>
      </tbody></table>
    </section>

    <?php if ($paid): ?>
      <section class="panel">
        <div class="panel-head"><h3>Payment Status</h3></div>
        <p><span class="status approved">Paid</span> on <?= h($pay['paid_at']) ?></p>
        <p class="muted">Transaction ID: <code><?= h($pay['transaction_id']) ?></code> · Method: <?= h($pay['method']) ?></p>
      </section>
    <?php else: ?>
      <section class="panel">
        <div class="panel-head"><h3>Choose Payment Method</h3></div>
        <form method="post" action="actions/pay_fee.php" class="auth-form two-col">
          <input type="hidden" name="application_id" value="<?= (int)$app['application_id'] ?>">
          <label>Payment Method
            <select name="method" required>
              <option value="ALIPAY">Alipay</option>
              <option value="WECHAT">WeChat Pay</option>
              <option value="CREDIT_CARD">Credit Card</option>
              <option value="BANK_TRANSFER">Bank Transfer</option>
            </select>
          </label>
          <label>Amount (USD)
            <input type="number" value="100.00" readonly>
          </label>
          <label class="full"><input type="checkbox" required> I confirm I am authorising this payment.</label>
          <button class="btn success full" type="submit">Pay $100 Now</button>
        </form>
        <p class="muted" style="margin-top:12px;font-size:12px;">
          (Demo: this simulates a successful payment without a real gateway.)
        </p>
      </section>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
