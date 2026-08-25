<?php
require __DIR__ . '/../config/db.php';
require_role('OFFICER');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../officer_verify.php');

$updates = $_POST['doc_status'] ?? [];
$count = 0;
foreach ($updates as $doc_id => $status) {
    if (!$status) continue;
    if (!in_array($status, ['PENDING','VERIFIED','REJECTED'], true)) continue;
    $verifiedAt = $status === 'VERIFIED' ? date('Y-m-d H:i:s') : null;
    db()->prepare("UPDATE Documents SET status=?, verified_at=? WHERE document_id=?")
        ->execute([$status, $verifiedAt, (int)$doc_id]);
    $count++;
}
flash('ok', "Updated $count document(s).");
redirect('../officer_verify.php');
