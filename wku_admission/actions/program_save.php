<?php
require __DIR__ . '/../config/db.php';
require_role('ADMIN');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../admin_programs.php');

$action = $_POST['action'] ?? '';
$id = (int)($_POST['program_id'] ?? 0);

if ($action === 'save') {
    $name  = trim($_POST['program_name'] ?? '');
    $level = $_POST['program_level'] ?? '';
    $dept  = trim($_POST['department'] ?? '');
    $dur   = $_POST['duration_years'] ?: null;
    $tuit  = $_POST['tuition_usd']    ?: null;
    $dl    = $_POST['deadline']       ?: null;
    $desc  = trim($_POST['description'] ?? '');
    if (!$name || !in_array($level,['UNDERGRADUATE','GRADUATE'],true)) {
        flash('err','Missing required fields.'); redirect('../admin_programs.php');
    }
    if ($id) {
        db()->prepare("UPDATE Programs SET program_name=?, program_level=?, department=?, duration_years=?,
                       tuition_usd=?, deadline=?, description=? WHERE program_id=?")
            ->execute([$name,$level,$dept,$dur,$tuit,$dl,$desc,$id]);
        flash('ok','Program updated.');
    } else {
        db()->prepare("INSERT INTO Programs (program_name,program_level,department,duration_years,tuition_usd,deadline,description)
                       VALUES (?,?,?,?,?,?,?)")
            ->execute([$name,$level,$dept,$dur,$tuit,$dl,$desc]);
        flash('ok','Program created.');
    }
}
elseif ($action === 'toggle') {
    if ($id) {
        db()->prepare("UPDATE Programs SET is_active = 1 - is_active WHERE program_id=?")->execute([$id]);
        flash('ok','Program status toggled.');
    }
}
elseif ($action === 'delete') {
    if ($id) {
        try {
            db()->prepare("DELETE FROM Programs WHERE program_id=?")->execute([$id]);
            flash('ok','Program deleted.');
        } catch (Throwable $e) {
            flash('err','Cannot delete: program has applications. Disable instead.');
        }
    }
}
redirect('../admin_programs.php');
