<?php
require __DIR__ . '/config/db.php';

$msg = '';
$ok  = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!$email) {
        $msg = 'Please enter your email address.';
    } else {
        // Privacy-safe: we always say "if exists, instructions sent"
        $s = db()->prepare("SELECT user_id, name FROM Users WHERE email=? AND is_active=1");
        $s->execute([$email]);
        $u = $s->fetch();
        if ($u) {
            // Demo: drop an in-app notification. A real system would email a reset token.
            notify((int)$u['user_id'], 'Password Reset Requested',
                   'A password reset was requested for your account. (Demo: please contact the WKU IT helpdesk to reset.)');
        }
        $ok = true;
        $msg = 'If an account with that email exists, password reset instructions have been sent.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Forgot Password – WKU Admission</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">
<div class="auth-container">
  <div class="auth-card">
    <div class="logo">
      <div class="logo-mark">WKU</div>
      <h1>Forgot Password?</h1>
      <p class="subtitle">We'll send you reset instructions</p>
    </div>

    <?php if ($msg): ?>
      <div style="background:<?= $ok?'#e7f5ee;color:#2e8b57':'#fbe9e7;color:#c0392b' ?>;padding:12px;border-radius:8px;margin-bottom:14px;font-size:13px;">
        <?= h($msg) ?>
      </div>
    <?php endif; ?>

    <form class="auth-form" method="post">
      <label>Email
        <input type="email" name="email" required placeholder="you@stu.wku.edu.cn">
      </label>
      <button class="btn primary" type="submit">Send Reset Instructions</button>
    </form>

    <div class="auth-foot">
      <a href="index.php">← Back to Sign In</a>
      <a href="register.php">Need an account?</a>
    </div>
  </div>
</div>
</body>
</html>
