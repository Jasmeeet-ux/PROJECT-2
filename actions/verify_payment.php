<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_role('user');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/icecream/orders.php');
}

$pdo = db();
$user = current_user();
$orderId = (int) ($_POST['order_id'] ?? 0);
if ($orderId <= 0) {
    set_flash('error', 'Invalid order.');
    redirect('/icecream/orders.php');
}

$orderStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
$orderStmt->execute([$orderId, (int) $user['id']]);
$order = $orderStmt->fetch();
if (!$order) {
    set_flash('error', 'Order not found.');
    redirect('/icecream/orders.php');
}

$paymentStmt = $pdo->prepare('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1');
$paymentStmt->execute([$orderId]);
$payment = $paymentStmt->fetch();
if (!$payment) {
    set_flash('error', 'Payment record missing.');
    redirect('/icecream/orders.php');
}

$demoSuccess = (int) ($_POST['demo_success'] ?? 0) === 1;
$rzOrderId = trim($_POST['razorpay_order_id'] ?? '');
$rzPaymentId = trim($_POST['razorpay_payment_id'] ?? '');
$rzSignature = trim($_POST['razorpay_signature'] ?? '');
$upiReference = trim($_POST['upi_reference'] ?? '');

$verified = false;
if ($demoSuccess) {
    $verified = true;
    $rzOrderId = $rzOrderId !== '' ? $rzOrderId : 'demo_order_' . $orderId;
    $rzPaymentId = $upiReference !== '' ? $upiReference : ($rzPaymentId !== '' ? $rzPaymentId : 'upi_payment_' . $orderId);
    $rzSignature = $rzSignature !== '' ? $rzSignature : 'demo_signature';
} elseif ($rzOrderId !== '' && $rzPaymentId !== '' && $rzSignature !== '') {
    $verified = verify_razorpay_signature($rzOrderId, $rzPaymentId, $rzSignature);
}

if (!$verified) {
    $up = $pdo->prepare('UPDATE payments SET status = ?, provider_order_id = ?, provider_payment_id = ?, provider_signature = ? WHERE id = ?');
    $up->execute(['failed', $rzOrderId ?: null, $rzPaymentId ?: null, $rzSignature ?: null, (int) $payment['id']]);

    $oUp = $pdo->prepare('UPDATE orders SET payment_status = ? WHERE id = ?');
    $oUp->execute(['failed', $orderId]);

    add_order_timeline($pdo, $orderId, 'payment_failed', 'Online payment verification failed.');
    set_flash('error', 'Payment verification failed.');
    redirect('/icecream/pay_order.php?order_id=' . $orderId);
}

$up = $pdo->prepare('UPDATE payments SET status = ?, provider_order_id = ?, provider_payment_id = ?, provider_signature = ? WHERE id = ?');
$up->execute(['paid', $rzOrderId, $rzPaymentId, $rzSignature, (int) $payment['id']]);

$oUp = $pdo->prepare('UPDATE orders SET payment_status = ?, payment_reference = ? WHERE id = ?');
$oUp->execute(['paid', $rzPaymentId, $orderId]);

add_order_timeline($pdo, $orderId, 'payment_completed', 'Payment verified successfully.');

$receiptLink = APP_URL . '/receipt.php?order_id=' . $orderId;
$paymentHtml = build_receipt_email_html(
    $pdo,
    $orderId,
    $user,
    'Payment Successful - Track Your Order',
    'Your UPI payment has been received successfully. Your e-receipt is ready below and you can now track the order from your order history.'
);
send_email_notification(
    $pdo,
    (int) $user['id'],
    (string) $user['email'],
    'Payment Successful - Track Your Order - ' . APP_NAME,
    'Payment complete for order #' . $orderId . '. Receipt: ' . $receiptLink,
    $paymentHtml
);

set_flash('success', 'Payment successful.');
redirect('/icecream/orders.php');
