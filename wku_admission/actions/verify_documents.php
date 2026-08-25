<?php
require __DIR__ . '/../config/db.php';
require_role('OFFICER');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../officer.php');

$app_id = (int)($_POST['application_id'] ?? 0);
$updates = $_POST['doc_status'] ?? [];

foreach ($updates as $doc_id => $status) {
    if (!in_array($status, ['PENDING','VERIFIED','REJECTED'], true)) continue;
    $verifiedAt = $status === 'VERIFIED' ? date('Y-m-d H:i:s') : null;
    db()->prepare(
        "UPDATE Documents SET status=?, verified_at=? WHERE document_id=? AND application_id=?"
    )->execute([$status, $verifiedAt, (int)$doc_id, $app_id]);
}

// Update application status to UNDER_REVIEW once an officer has touched it
db()->prepare("UPDATE Applications SET status='UNDER_REVIEW' WHERE application_id=? AND status='SUBMITTED'")
    ->execute([$app_id]);

flash('ok','Document statuses updated.');
redirect("../officer.php?app=$app_id#review");
