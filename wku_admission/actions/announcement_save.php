<?php
require __DIR__ . '/../config/db.php';
require_role('ADMIN');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../admin_announcements.php');

$action = $_POST['action'] ?? '';
$id = (int)($_POST['announcement_id'] ?? 0);

if ($action === 'save') {
    $title    = trim($_POST['title'] ?? '');
    $content  = trim($_POST['content'] ?? '');
    $audience = $_POST['audience'] ?? 'ALL';
    $active   = !empty($_POST['is_active']) ? 1 : 0;
    if (!$title || !$content || !in_array($audience,['ALL','STUDENT','OFFICER'],true)) {
        flash('ok','Missing fields.'); redirect('../admin_announcements.php');
    }
    if ($id) {
        db()->prepare("UPDATE Announcements SET title=?, content=?, audience=?, is_active=? WHERE announcement_id=?")
            ->execute([$title,$content,$audience,$active,$id]);
        flash('ok','Announcement updated.');
    } else {
        db()->prepare("INSERT INTO Announcements (title,content,audience,is_active) VALUES (?,?,?,?)")
            ->execute([$title,$content,$audience,$active]);
        flash('ok','Announcement published.');
    }
}
elseif ($action === 'delete') {
    if ($id) {
        db()->prepare("DELETE FROM Announcements WHERE announcement_id=?")->execute([$id]);
        flash('ok','Announcement deleted.');
    }
}
redirect('../admin_announcements.php');
