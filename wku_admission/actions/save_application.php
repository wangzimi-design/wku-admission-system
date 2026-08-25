<?php
require __DIR__ . '/../config/db.php';
require_role('STUDENT');
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../student.php');

$program_id    = (int)($_POST['program_id'] ?? 0);
$gpa           = $_POST['gpa']           ?? null;
$english_score = trim($_POST['english_score'] ?? '');
$stmt_text     = trim($_POST['personal_stmt']  ?? '');
$action        = $_POST['action'] ?? 'draft';

if (!$program_id) { flash('ok','Please select a program.'); redirect('../student.php'); }

// Check for an existing DRAFT application
$check = db()->prepare("SELECT * FROM Applications WHERE user_id=? ORDER BY application_id DESC LIMIT 1");
$check->execute([$u['user_id']]);
$existing = $check->fetch();

$status   = ($action === 'submit') ? 'SUBMITTED' : 'DRAFT';
$submDate = ($action === 'submit') ? date('Y-m-d H:i:s') : null;

if ($existing && $existing['status'] === 'DRAFT') {
    db()->prepare(
        "UPDATE Applications
            SET program_id=?, gpa=?, english_score=?, personal_stmt=?, status=?, submission_date=COALESCE(?,submission_date)
          WHERE application_id=?"
    )->execute([$program_id, $gpa ?: null, $english_score, $stmt_text, $status, $submDate, $existing['application_id']]);
    $app_id = $existing['application_id'];
} else {
    db()->prepare(
        "INSERT INTO Applications (user_id, program_id, status, submission_date, gpa, english_score, personal_stmt)
         VALUES (?,?,?,?,?,?,?)"
    )->execute([$u['user_id'], $program_id, $status, $submDate, $gpa ?: null, $english_score, $stmt_text]);
    $app_id = (int) db()->lastInsertId();
}

if ($action === 'submit') {
    notify((int)$u['user_id'], 'Application Submitted',
           'Your application has been received. An officer will review it shortly.');
    flash('ok', 'Application submitted successfully!');
} else {
    flash('ok', 'Draft saved.');
}
redirect('../student.php');
