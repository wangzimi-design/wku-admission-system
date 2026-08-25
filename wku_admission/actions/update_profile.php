<?php
require __DIR__ . '/../config/db.php';
if (!is_logged_in()) redirect('../index.php?msg=auth');
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../profile.php');

$action = $_POST['action'] ?? '';

if ($action === 'info') {
    db()->prepare(
        "UPDATE Users SET name=?, phone=?, nationality=?, date_of_birth=? WHERE user_id=?"
    )->execute([
        trim($_POST['name'] ?? ''),
        trim($_POST['phone'] ?? ''),
        $_POST['nationality'] ?? null,
        $_POST['date_of_birth'] ?: null,
        $u['user_id'],
    ]);
    flash('ok','Personal info updated.');
}
elseif ($action === 'password') {
    $cur  = $_POST['current_password'] ?? '';
    $new  = $_POST['new_password'] ?? '';
    $new2 = $_POST['new_password_confirm'] ?? '';
    if (!password_verify($cur, $u['password_hash']))   flash('err','Current password is incorrect.');
    elseif (strlen($new) < 6)                          flash('err','New password must be at least 6 characters.');
    elseif ($new !== $new2)                            flash('err','New passwords do not match.');
    else {
        $hash = password_hash($new, PASSWORD_BCRYPT);
        db()->prepare("UPDATE Users SET password_hash=? WHERE user_id=?")->execute([$hash, $u['user_id']]);
        flash('ok','Password changed successfully.');
    }
}

redirect('../profile.php');
