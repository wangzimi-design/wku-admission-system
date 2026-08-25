<?php
require __DIR__ . '/config/db.php';

if (is_logged_in()) {
    $u = current_user();
    if ($u) { // 增加这一行判断，确保用户真的存在
        $role = strtoupper($u['role']);
        if ($role === 'STUDENT') redirect('student.php');
        elseif ($role === 'OFFICER') redirect('officer.php');
        elseif ($role === 'ADMIN') redirect('admin.php');
    } else {
        // 如果 Session 存在但找不到用户，强制注销
        session_destroy();
    }
}
$msg = $_GET['msg'] ?? '';
$err = flash('err');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>WKU Online Admission System – Login</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">
<div class="auth-container">
  <div class="auth-card">
    <div class="logo">
      <div class="logo-mark">WKU</div>
      <h1>Online Admission System</h1>
      <p class="subtitle">Wenzhou-Kean University · International Office</p>
    </div>

    <?php if ($err): ?>
      <div style="background:#fbe9e7;color:#c0392b;padding:10px;border-radius:6px;margin-bottom:14px;font-size:13px;">
        <?= h($err) ?>
      </div>
    <?php elseif ($msg === 'registered'): ?>
      <div style="background:#e7f5ee;color:#2e8b57;padding:10px;border-radius:6px;margin-bottom:14px;font-size:13px;">
        Registration successful! You can now log in.
      </div>
    <?php elseif ($msg === 'logout'): ?>
      <div style="background:#e8eef7;color:#003366;padding:10px;border-radius:6px;margin-bottom:14px;font-size:13px;">
        You have been logged out.
      </div>
    <?php elseif ($msg === 'auth'): ?>
      <div style="background:#fff4e0;color:#e58a00;padding:10px;border-radius:6px;margin-bottom:14px;font-size:13px;">
        Please log in to access that page.
      </div>
    <?php endif; ?>

    <form class="auth-form" method="post" action="login.php">
      <label>Email
        <input type="email" name="email" required placeholder="you@stu.wku.edu.cn">
      </label>
      <label>Password
        <input type="password" name="password" required placeholder="••••••••">
      </label>
      <button class="btn primary" type="submit">Sign In</button>
    </form>

    <div class="auth-foot">
      <a href="register.php">New student? Register here</a>
      <a href="forgot.php">Forgot password?</a>
    </div>

    <div style="margin-top:24px;padding:14px;background:#f4f6fa;border-radius:8px;font-size:12px;color:#6b7689;">
      <strong style="color:#003366;">Demo Accounts:</strong><br>
      Student: <code>alice@stu.wku.edu.cn</code> / <code>alice123</code><br>
      Officer: <code>jwong@wku.edu.cn</code> / <code>officer123</code><br>
      Admin: <code>admin@wku.edu.cn</code> / <code>admin123</code>
    </div>
  </div>
  <p class="copyright">© 2026 Wenzhou-Kean University · CPS3962 Course Project</p>
</div>
</body>
</html>
