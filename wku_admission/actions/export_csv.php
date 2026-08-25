<?php
require __DIR__ . '/../config/db.php';
require_role('ADMIN');

$type = $_GET['type'] ?? 'applications';

header('Content-Type: text/csv; charset=utf-8');
header("Content-Disposition: attachment; filename=wku_{$type}_" . date('Ymd') . ".csv");
echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel
$out = fopen('php://output', 'w');

switch ($type) {
    case 'applications':
        fputcsv($out, ['Application ID','Student','Nationality','Program','Status','Submitted','GPA','English']);
        $rows = db()->query(
            "SELECT a.application_id, u.name, u.nationality, p.program_name, a.status,
                    a.submission_date, a.gpa, a.english_score
             FROM Applications a JOIN Users u ON a.user_id=u.user_id
             JOIN Programs p ON a.program_id=p.program_id ORDER BY a.application_id"
        );
        foreach ($rows as $r) fputcsv($out, $r);
        break;
    case 'nationality':
        fputcsv($out, ['Nationality','Applications']);
        $rows = db()->query(
            "SELECT u.nationality, COUNT(*) AS apps
             FROM Applications a JOIN Users u ON a.user_id=u.user_id
             GROUP BY u.nationality ORDER BY apps DESC"
        );
        foreach ($rows as $r) fputcsv($out, $r);
        break;
    case 'documents':
        fputcsv($out, ['Document ID','Application','Type','Status','Uploaded']);
        $rows = db()->query(
            "SELECT document_id, application_id, type, status, uploaded_at
             FROM Documents ORDER BY uploaded_at DESC"
        );
        foreach ($rows as $r) fputcsv($out, $r);
        break;
    default:
        fputcsv($out, ['Unknown report type']);
}
fclose($out);
