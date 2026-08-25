<?php
/**
 * Diagnose AND repair the login issue.
 * Visit:  http://localhost/wku-admission/fix_login.php
 * Delete this file after use.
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

echo "<html><head><title>Fix Login</title>
<style>body{font-family:Segoe UI,Arial;max-width:900px;margin:30px auto;color:#1f2a44;padding:0 20px}
       h1,h2{color:#003366}.ok{color:#2e8b57;font-weight:600}.warn{color:#c8102e;font-weight:600}
       table{border-collapse:collapse;width:100%;margin:14px 0}
       th,td{padding:8px;border-bottom:1px solid #e3e8f0;text-align:left;font-size:13px}
       th{background:#003366;color:#fff}
       code{background:#f4f6fa;padding:2px 6px;border-radius:4px;font-size:12px}
       .btn{display:inline-block;background:#003366;color:#fff;padding:10px 20px;
            text-decoration:none;border-radius:6px;margin-top:20px}
       .box{background:#f4f6fa;padding:14px;border-radius:8px;margin:12px 0}
       </style></head><body>";

echo "<h1>WKU Login Diagnostic & Repair</h1>";

// 1. Check DB connection
echo "<h2>Step 1 - Database connection</h2>";
try {
    $version = db()->query("SELECT VERSION()")->fetchColumn();
    echo "<p class='ok'>OK - Connected to MySQL " . h($version) . "</p>";
} catch (Throwable $e) {
    echo "<p class='warn'>FAIL: " . h($e->getMessage()) . "</p>"; exit;
}

// 2. Check Users table exists
echo "<h2>Step 2 - Users table</h2>";
try {
    $count = (int) db()->query("SELECT COUNT(*) FROM Users")->fetchColumn();
    echo "<p class='ok'>OK - Users table has $count rows.</p>";
} catch (Throwable $e) {
    echo "<p class='warn'>FAIL: " . h($e->getMessage()) . " (did you import wku_admission.sql?)</p>"; exit;
}

// 3. Show what is currently stored
echo "<h2>Step 3 - Current state of demo accounts</h2>";
echo "<table><tr><th>Email</th><th>Found?</th><th>Hash prefix</th><th>Looks like bcrypt?</th><th>password_verify(\"...\")</th></tr>";
$needsRepair = false;
foreach ($accounts as [$email, $plain]) {
    $s = db()->prepare("SELECT password_hash FROM Users WHERE email=?");
    $s->execute([$email]);
    $hash = $s->fetchColumn();
    $found = $hash !== false;
    $isBcrypt = $found && (str_starts_with($hash,'$2y$') || str_starts_with($hash,'$2a$') || str_starts_with($hash,'$2b$'));
    $verify = $found ? password_verify($plain, $hash) : false;
    if (!$verify) $needsRepair = true;
    echo "<tr>";
    echo "<td><code>" . h($email) . "</code></td>";
    echo "<td>" . ($found ? "<span class='ok'>Yes</span>" : "<span class='warn'>NO</span>") . "</td>";
    echo "<td><code>" . h(substr((string)$hash, 0, 20)) . "...</code></td>";
    echo "<td>" . ($isBcrypt ? "<span class='ok'>Yes</span>" : "<span class='warn'>NO</span>") . "</td>";
    echo "<td>" . ($verify ? "<span class='ok'>PASS</span>" : "<span class='warn'>FAIL</span>") . "</td>";
    echo "</tr>";
}
echo "</table>";

// 4. Repair if needed
echo "<h2>Step 4 - Repair</h2>";
if (!$needsRepair) {
    echo "<p class='ok'>All accounts already log in correctly. No repair needed.</p>";
} else {
    echo "<div class='box'>Re-hashing demo passwords now...</div>";
    $fixed = 0;
    foreach ($accounts as [$email, $plain]) {
        $hash = password_hash($plain, PASSWORD_BCRYPT);
        $u = db()->prepare("UPDATE Users SET password_hash=?, is_active=1 WHERE email=?");
        $u->execute([$hash, $email]);
        if ($u->rowCount() > 0) $fixed++;
    }
    echo "<p class='ok'>Updated $fixed row(s). Re-verifying...</p>";

    echo "<table><tr><th>Email</th><th>Plain Password</th><th>password_verify() now</th></tr>";
    $allGood = true;
    foreach ($accounts as [$email, $plain]) {
        $s = db()->prepare("SELECT password_hash FROM Users WHERE email=?");
        $s->execute([$email]);
        $hash = $s->fetchColumn();
        $ok = $hash && password_verify($plain, $hash);
        if (!$ok) $allGood = false;
        echo "<tr><td><code>" . h($email) . "</code></td><td><code>" . h($plain) . "</code></td>";
        echo "<td>" . ($ok ? "<span class='ok'>PASS - can log in</span>" : "<span class='warn'>STILL FAILS</span>") . "</td></tr>";
    }
    echo "</table>";

    if ($allGood) {
        echo "<p class='ok'>SUCCESS - all demo accounts now work.</p>";
    } else {
        echo "<p class='warn'>Some accounts still fail. Check the table above for which emails are missing in the DB.</p>";
    }
}

echo "<a class='btn' href='index.php'>Go to Login Page</a>";
echo "<p style='color:#6b7689;margin-top:30px;font-size:12px;'>For security, delete this file after successful login.</p>";
echo "</body></html>";
