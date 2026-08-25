<?php
require __DIR__ . '/../config/db.php';
require_role('OFFICER');
$officer = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../officer.php');

$app_id   = (int)($_POST['application_id'] ?? 0);
$decision = $_POST['decision'] ?? '';
$remarks  = trim($_POST['remarks'] ?? '');

$map = [
    'APPROVE'      => 'APPROVED',
    'REJECT'       => 'REJECTED',
    'REQUEST_DOCS' => 'DOCUMENTS_REQUIRED',
];
if (!$app_id || !isset($map[$decision])) {
    flash('ok','Invalid decision.'); redirect('../officer.php');
}

$newStatus = $map[$decision];

// Get student user_id
$stmt = db()->prepare("SELECT user_id FROM Applications WHERE application_id=?");
$stmt->execute([$app_id]);
$studentId = (int) $stmt->fetchColumn();
if (!$studentId) { flash('ok','Application not found.'); redirect('../officer.php'); }

// Save review
db()->prepare(
    "INSERT INTO Reviews (application_id, officer_id, decision, remarks)
     VALUES (?,?,?,?)"
)->execute([$app_id, $officer['user_id'], $decision, $remarks]);

// Update application
db()->prepare(
    "UPDATE Applications SET status=?, decision_date=NOW() WHERE application_id=?"
)->execute([$newStatus, $app_id]);

// If approved, issue an offer letter row
if ($decision === 'APPROVE') {
    db()->prepare(
        "INSERT IGNORE INTO OfferLetters (application_id, file_path)
         VALUES (?, ?)"
    )->execute([$app_id, "/offers/$app_id/offer_letter.pdf"]);
}

// Notify student
$msg = [
    'APPROVE'      => 'Congratulations! Your application has been approved. Please log in to view your offer letter.',
    'REJECT'       => 'We regret to inform you that your application has not been successful.' . ($remarks ? ' Reason: '.$remarks : ''),
    'REQUEST_DOCS' => 'Additional documents are required. ' . ($remarks ?: 'Please check your application and upload the requested documents.'),
][$decision];

$title = [
    'APPROVE'      => 'Application Approved',
    'REJECT'       => 'Application Decision',
    'REQUEST_DOCS' => 'Documents Required',
][$decision];

notify($studentId, $title, $msg);

flash('ok', "Decision recorded: $newStatus.");
redirect("../officer.php#queue");
