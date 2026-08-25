<?php
require __DIR__ . '/config/db.php';

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name']        ?? '');
    $email       = trim($_POST['email']       ?? '');
    $pwd         = $_POST['password']         ?? '';
    $pwd2        = $_POST['password_confirm'] ?? '';
    $nationality = $_POST['nationality']      ?? '';
    $phone       = $_POST['phone']            ?? '';
    $dob         = $_POST['dob']              ?? null;

    if (!$name || !$email || !$pwd)        $err = 'Please fill all required fields.';
    elseif (strlen($pwd) < 6)              $err = 'Password must be at least 6 characters.';
    elseif ($pwd !== $pwd2)                $err = 'Passwords do not match.';
    else {
        $exists = db()->prepare("SELECT 1 FROM Users WHERE email = ?");
        $exists->execute([$email]);
        if ($exists->fetch()) {
            $err = 'An account with this email already exists.';
        } else {
            $hash = password_hash($pwd, PASSWORD_BCRYPT);
            db()->prepare(
                "INSERT INTO Users (name,email,password_hash,role,phone,nationality,date_of_birth)
                 VALUES (?,?,?, 'STUDENT', ?,?,?)"
            )->execute([$name, $email, $hash, $phone, $nationality, $dob ?: null]);
            redirect('index.php?msg=registered');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Registration – WKU Admission</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">
<div class="auth-container">
  <div class="auth-card wide">
    <div class="logo">
      <div class="logo-mark">WKU</div>
      <h1>Create Your Account</h1>
      <p class="subtitle">Register as a prospective international student</p>
    </div>

    <?php if ($err): ?>
      <div style="background:#fbe9e7;color:#c0392b;padding:10px;border-radius:6px;margin-bottom:14px;font-size:13px;"><?= h($err) ?></div>
    <?php endif; ?>

    <form class="auth-form two-col" method="post">
      <label>Full Name <input type="text"  name="name"             required></label>
      <label>Email     <input type="email" name="email"            required></label>
      <label>Password  <input type="password" name="password"          required></label>
      <label>Confirm Password <input type="password" name="password_confirm" required></label>
      <label>Nationality
        <select name="nationality" required>
          <option value="">-- Select --</option>
          <option>China</option><option>USA</option><option>UK</option>
          <option>UAE</option><option>India</option><option>Spain</option>
          <option>Korea</option><option>Japan</option><option>Other</option>
        </select>
      </label>
      <label>Phone <input type="tel" name="phone"></label>
      <label>Date of Birth <input type="date" name="dob"></label>
      <label class="full">
        <input type="checkbox" required>
        I agree to the WKU Privacy Policy and Terms of Service.
      </label>
      <button class="btn primary full" type="submit">Register</button>
    </form>

    <div class="auth-foot">
      <a href="index.php">Already have an account? Sign in</a>
    </div>
  </div>
</div>
</body>
</html>
