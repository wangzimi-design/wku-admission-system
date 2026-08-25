<?php
require __DIR__ . '/../config/db.php';
if (!is_logged_in()) redirect('../index.php?msg=auth');
$u = current_user();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../notifications.php');

if (!empty($_POST['all'])) {
    db()->prepare("UPDATE Notifications SET is_read=1 WHERE user_id=?")
        ->execute([$u['user_id']]);
    flash('ok','All notifications marked as read.');
} else {
    $id = (int)($_POST['id'] ?? 0);
    db()->prepare("UPDATE Notifications SET is_read=1 WHERE notification_id=? AND user_id=?")
        ->execute([$id, $u['user_id']]);
    flash('ok','Notification marked as read.');
}
redirect('../notifications.php');
