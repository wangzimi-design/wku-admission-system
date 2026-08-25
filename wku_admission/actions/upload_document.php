<?php
require __DIR__ . '/../config/db.php';
require_role('STUDENT');
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../student.php');

$app_id = (int)($_POST['application_id'] ?? 0);
$type   = $_POST['type'] ?? '';
$allowed = ['PASSPORT','TRANSCRIPT','ENGLISH_CERT','RECOMMENDATION','FINANCIAL','PERSONAL_STMT','OTHER'];

if (!$app_id || !in_array($type, $allowed, true) || empty($_FILES['file']['name'])) {
    flash('ok','Upload failed: missing fields.'); redirect('../student.php');
}

// Verify ownership
$own = db()->prepare("SELECT 1 FROM Applications WHERE application_id=? AND user_id=?");
$own->execute([$app_id, $u['user_id']]);
if (!$own->fetchColumn()) { flash('ok','Not authorized.'); redirect('../student.php'); }

$f = $_FILES['file'];
if ($f['error'] !== UPLOAD_ERR_OK) { flash('ok','Upload error.'); redirect('../student.php'); }
if ($f['size'] > 10 * 1024 * 1024) { flash('ok','File exceeds 10 MB.'); redirect('../student.php'); }

$ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['pdf','jpg','jpeg','png'])) { flash('ok','Only PDF / JPG / PNG allowed.'); redirect('../student.php'); }

$dir = __DIR__ . "/../uploads/$app_id";
if (!is_dir($dir)) mkdir($dir, 0777, true);

$safe = preg_replace('/[^A-Za-z0-9._-]/','_', basename($f['name']));
$dest = "$dir/" . time() . "_$safe";
move_uploaded_file($f['tmp_name'], $dest);

db()->prepare(
    "INSERT INTO Documents (application_id, file_name, file_path, type, status)
     VALUES (?,?,?,?, 'PENDING')"
)->execute([$app_id, $safe, "uploads/$app_id/" . basename($dest), $type]);

flash('ok','Document uploaded successfully.');
redirect('../student.php');
