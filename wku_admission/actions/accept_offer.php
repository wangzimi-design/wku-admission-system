<?php
require __DIR__ . '/../config/db.php';
require_role('STUDENT');
$u = current_user();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../offer.php');

$app_id = (int)($_POST['application_id'] ?? 0);
$own = db()->prepare("SELECT 1 FROM Applications WHERE application_id=? AND user_id=?");
$own->execute([$app_id, $u['user_id']]);
if (!$own->fetchColumn()) { flash('ok','Not authorized.'); redirect('../offer.php'); }

db()->prepare("UPDATE OfferLetters SET accepted=1, accepted_at=NOW() WHERE application_id=?")
    ->execute([$app_id]);
db()->prepare("UPDATE Applications SET status='ENROLLED' WHERE application_id=?")
    ->execute([$app_id]);

notify((int)$u['user_id'], 'Offer Accepted',
       'You have accepted your offer. Welcome to Wenzhou-Kean University!');

flash('ok','Offer accepted. Welcome to WKU!');
redirect('../offer.php');
