<?php
require __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$email    = trim($_POST['email']    ?? '');
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    flash('err', 'Please enter email and password.');
    redirect('index.php');
}

$stmt = db()->prepare("SELECT * FROM Users WHERE email = ? AND is_active = 1");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    flash('err', 'Invalid email or password.');
    redirect('index.php');
}

$_SESSION['user_id'] = $user['user_id'];
$_SESSION['role']    = $user['role'];

switch ($user['role']) {
    case 'STUDENT': redirect('student.php');
    case 'OFFICER': redirect('officer.php');
    case 'ADMIN':   redirect('admin.php');
    default:        redirect('index.php');
}
