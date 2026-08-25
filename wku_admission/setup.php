<?php
/**
 * One-time setup script — run this ONCE after importing the SQL.
 * It replaces the demo placeholder password hashes with real bcrypt hashes.
 *
 * Visit:  http://localhost/wku-admission/setup.php
 */
require __DIR__ . '/config/db.php';

$accounts = [
    ['alice@stu.wku.edu.cn',    'alice123'],
    ['mohammed@stu.wku.edu.cn', 'mohammed123'],
    ['maria@stu.wku.edu.cn',    'maria123'],
    ['jwong@wku.edu.cn',        'officer123'],
    ['lpark@wku.edu.cn',        'officer123'],
    ['admin@wku.edu.cn',        'admin123'],
];

echo "<html><head><title>WKU Setup</title>";
echo "<style>body{font-family:Segoe UI,Arial;max-width:700px;margin:40px auto;color:#1f2a44}
       h1{color:#003366}.ok{color:#2e8b57}.warn{color:#c8102e}
       table{border-collapse:collapse;width:100%;margin:20px 0}
       th,td{padding:10px;border-bottom:1px solid #e3e8f0;text-align:left}
       th{background:#003366;color:#fff}
       .btn{display:inline-block;background:#003366;color:#fff;padding:10px 20px;
            text-decoration:none;border-radius:6px;margin-top:20px}</style></head><body>";

echo "<h1>WKU Admission System – Initial Setup</h1>";
echo "<p>Re-hashing demo account passwords with bcrypt...</p>";
echo "<table><tr><th>Email</th><th>Password (for demo)</th><th>Status</th></tr>";

foreach ($accounts as [$email, $plain]) {
    $hash = password_hash($plain, PASSWORD_BCRYPT);
    $stmt = db()->prepare("UPDATE Users SET password_hash=? WHERE email=?");
    $stmt->execute([$hash, $email]);
    $ok = $stmt->rowCount() > 0;
    echo "<tr><td>" . h($email) . "</td><td><code>" . h($plain) . "</code></td>"
       . "<td class='" . ($ok ? 'ok' : 'warn') . "'>"
       . ($ok ? 'Updated' : 'Email not found in DB') . "</td></tr>";
}
echo "</table>";

echo "<p class='ok'><strong>Setup complete!</strong> You can now log in with any of the accounts above.</p>";
echo "<p class='warn'><strong>Important:</strong> Delete <code>setup.php</code> after use for security.</p>";
echo "<a class='btn' href='index.php'>→ Go to Login</a>";
echo "</body></html>";
