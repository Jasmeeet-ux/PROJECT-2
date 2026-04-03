<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_role('seller');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/icecream/seller/orders.php');
}

$pdo = db();
$user = current_user();
$orderItemId = (int) ($_POST['order_item_id'] ?? 0);
$orderId = (int) ($_POST['order_id'] ?? 0);
$status = strtolower(trim($_POST['status'] ?? ''));

$allowed = ['pending', 'processing', 'shipped', 'completed', 'cancelled'];
if (!in_array($status, $allowed, true) || $orderItemId <= 0 || $orderId <= 0) {
    set_flash('error', 'Invalid order status update.');
    redirect('/icecream/seller/orders.php');
}

$update = $pdo->prepare('UPDATE order_items SET status = ? WHERE id = ? AND order_id = ? AND seller_id = ?');
$update->execute([$status, $orderItemId, $orderId, (int) $user['id']]);

if ($update->rowCount() > 0) {
    add_order_timeline($pdo, $orderId, 'seller_item_' . $status, 'Seller updated one order item to ' . $status . '.');
    sync_order_status($pdo, $orderId);

    $orderInfoStmt = $pdo->prepare('SELECT status, payment_method, payment_status FROM orders WHERE id = ? LIMIT 1');
    $orderInfoStmt->execute([$orderId]);
    $orderInfo = $orderInfoStmt->fetch();
    if ($orderInfo && $orderInfo['status'] === 'completed' && $orderInfo['payment_method'] === 'cod' && $orderInfo['payment_status'] !== 'paid') {
        $markPaid = $pdo->prepare('UPDATE orders SET payment_status = ? WHERE id = ?');
        $markPaid->execute(['paid', $orderId]);
        add_order_timeline($pdo, $orderId, 'payment_completed', 'Cash on delivery marked paid after completion.');
    }

    set_flash('success', 'Order status updated.');
} else {
    set_flash('error', 'Could not update order status.');
}

redirect('/icecream/seller/orders.php');
