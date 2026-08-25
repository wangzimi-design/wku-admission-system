<?php
require __DIR__ . '/../config/db.php';
require_role('ADMIN');
$admin = current_user();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../admin_users.php');

$action = $_POST['action'] ?? '';
$id = (int)($_POST['user_id'] ?? 0);

if ($action === 'save') {
    $name = trim($_POST['name'] ?? '');
    $email= trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? '';
    $nat  = $_POST['nationality'] ?? null;
    $ph   = $_POST['phone'] ?? null;
    $pwd  = $_POST['password'] ?? '';
    if (!$name || !$email || !in_array($role,['STUDENT','OFFICER','ADMIN'],true)) {
        flash('err','Please fill required fields.'); redirect('../admin_users.php');
    }
    if ($id) {
        if ($pwd) {
            if (strlen($pwd)<6) { flash('err','Password too short.'); redirect("../admin_users.php?edit=$id"); }
            db()->prepare("UPDATE Users SET name=?, role=?, nationality=?, phone=?, password_hash=? WHERE user_id=?")
                ->execute([$name, $role, $nat, $ph, password_hash($pwd,PASSWORD_BCRYPT), $id]);
        } else {
            db()->prepare("UPDATE Users SET name=?, role=?, nationality=?, phone=? WHERE user_id=?")
                ->execute([$name, $role, $nat, $ph, $id]);
        }
        flash('ok','User updated.');
    } else {
        if (strlen($pwd)<6) { flash('err','Password must be at least 6 characters.'); redirect('../admin_users.php'); }
        $exists = db()->prepare("SELECT 1 FROM Users WHERE email=?");
        $exists->execute([$email]);
        if ($exists->fetchColumn()) { flash('err','Email already exists.'); redirect('../admin_users.php'); }
        db()->prepare("INSERT INTO Users (name,email,password_hash,role,nationality,phone) VALUES (?,?,?,?,?,?)")
            ->execute([$name,$email,password_hash($pwd,PASSWORD_BCRYPT),$role,$nat,$ph]);
        flash('ok','User created.');
    }
}
elseif ($action === 'toggle') {
    if ($id && $id !== (int)$admin['user_id']) {
        db()->prepare("UPDATE Users SET is_active = 1 - is_active WHERE user_id=?")->execute([$id]);
        flash('ok','User status toggled.');
    }
}
elseif ($action === 'delete') {
    if ($id && $id !== (int)$admin['user_id']) {
        try {
            db()->prepare("DELETE FROM Users WHERE user_id=?")->execute([$id]);
            flash('ok','User deleted.');
        } catch (Throwable $e) {
            flash('err','Cannot delete: user has linked records. Disable instead.');
        }
    }
}

redirect('../admin_users.php');
