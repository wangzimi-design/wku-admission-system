<?php
require __DIR__ . '/../config/db.php';
require_role('STUDENT');
$u = current_user();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../payment.php');

$app_id = (int)($_POST['application_id'] ?? 0);
$method = $_POST['method'] ?? '';
$allowed = ['ALIPAY','WECHAT','CREDIT_CARD','BANK_TRANSFER'];
if (!$app_id || !in_array($method,$allowed,true)) { flash('err','Invalid payment.'); redirect('../payment.php'); }

// Verify ownership
$own = db()->prepare("SELECT 1 FROM Applications WHERE application_id=? AND user_id=?");
$own->execute([$app_id, $u['user_id']]);
if (!$own->fetchColumn()) { flash('err','Not your application.'); redirect('../payment.php'); }

// Already paid?
$check = db()->prepare("SELECT 1 FROM Payments WHERE application_id=? AND status='PAID'");
$check->execute([$app_id]);
if ($check->fetchColumn()) { flash('ok','Already paid.'); redirect('../payment.php'); }

$txn = 'TXN-' . date('Ymd') . '-' . str_pad((string)random_int(100,9999),4,'0',STR_PAD_LEFT);
db()->prepare(
    "INSERT INTO Payments (application_id, amount, method, status, transaction_id, paid_at)
     VALUES (?, 100.00, ?, 'PAID', ?, NOW())"
)->execute([$app_id, $method, $txn]);

notify((int)$u['user_id'], 'Payment Received',
       "We received your application-fee payment of USD \$100. Transaction $txn.");

flash('ok',"Payment successful! Transaction ID: $txn");
redirect('../payment.php');
