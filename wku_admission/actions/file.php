<?php
/**
 * Serve an uploaded student document securely.
 * Only the owner student, officers, and admins can access.
 */
require __DIR__ . '/../config/db.php';
if (!is_logged_in()) { http_response_code(401); echo 'Login required.'; exit; }
$u = current_user();

$id = (int)($_GET['doc'] ?? 0);
if (!$id) { http_response_code(400); echo 'Bad request.'; exit; }

$s = db()->prepare(
    "SELECT d.*, a.user_id FROM Documents d
     JOIN Applications a ON d.application_id = a.application_id
     WHERE d.document_id=?"
);
$s->execute([$id]);
$doc = $s->fetch();
if (!$doc) { http_response_code(404); echo 'Not found.'; exit; }

if ($u['role'] === 'STUDENT' && (int)$u['user_id'] !== (int)$doc['user_id']) {
    http_response_code(403); echo 'Forbidden.'; exit;
}

$path = realpath(__DIR__ . '/../' . $doc['file_path']);
$base = realpath(__DIR__ . '/../uploads');
if (!$path || !$base || strpos($path, $base) !== 0 || !is_file($path)) {
    http_response_code(404); echo 'File missing on disk.'; exit;
}

$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$mime = [
    'pdf'  => 'application/pdf',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
][$ext] ?? 'application/octet-stream';

header("Content-Type: $mime");
header("Content-Length: " . filesize($path));
header("Content-Disposition: inline; filename=\"" . basename($doc['file_name']) . "\"");
readfile($path);
exit;
