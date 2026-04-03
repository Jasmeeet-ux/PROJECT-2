<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_role('user');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/icecream/checkout.php');
}

$pdo = db();
$user = current_user();
$userId = (int) $user['id'];

$paymentMethod = ($_POST['payment_method'] ?? 'razorpay') === 'cod' ? 'cod' : 'razorpay';
$couponCode = strtoupper(trim($_POST['coupon_code'] ?? ''));
$deliveryAddress = trim($_POST['delivery_address'] ?? '');
$deliveryCity = trim($_POST['delivery_city'] ?? '');
$deliveryPincode = trim($_POST['delivery_pincode'] ?? '');
$slotId = (int) ($_POST['slot_id'] ?? 0);
$lat = (float) ($_POST['lat'] ?? 0);
$lng = (float) ($_POST['lng'] ?? 0);

if ($deliveryAddress === '' || $deliveryCity === '' || $deliveryPincode === '' || $slotId <= 0) {
    set_flash('error', 'Delivery details are required.');
    redirect('/icecream/checkout.php');
}

$slotStmt = $pdo->prepare('SELECT * FROM delivery_slots WHERE id = ? AND is_active = 1 LIMIT 1');
$slotStmt->execute([$slotId]);
$slot = $slotStmt->fetch();
if (!$slot) {
    set_flash('error', 'Selected slot is not available.');
    redirect('/icecream/checkout.php');
}

$cartStmt = $pdo->prepare('SELECT ci.product_id, ci.quantity, p.name, p.price, p.inventory, p.seller_id
                           FROM cart_items ci
                           INNER JOIN products p ON p.id = ci.product_id
                           WHERE ci.user_id = ?');
$cartStmt->execute([$userId]);
$items = $cartStmt->fetchAll();

if (!$items) {
    set_flash('error', 'Your cart is empty.');
    redirect('/icecream/cart.php');
}

$subtotal = 0.0;
$sellerIds = [];
foreach ($items as $item) {
    $qty = (int) $item['quantity'];
    $inventory = (int) $item['inventory'];
    if ($qty > $inventory) {
        set_flash('error', 'Insufficient inventory for ' . $item['name']);
        redirect('/icecream/cart.php');
    }
    $subtotal += (float) $item['price'] * $qty;
    $sellerIds[] = (int) $item['seller_id'];
}

$distance = ($lat !== 0.0 || $lng !== 0.0) ? haversine_km(STORE_LAT, STORE_LNG, $lat, $lng) : 5.0;
$deliveryFee = calculate_delivery_fee($distance);

$discountAmount = 0.0;
$appliedCoupon = null;
if ($couponCode !== '') {
    $couponResult = get_coupon_discount($pdo, $couponCode, $subtotal, array_values(array_unique($sellerIds)));
    if (!$couponResult['ok']) {
        set_flash('error', $couponResult['message']);
        redirect('/icecream/checkout.php?coupon=' . urlencode($couponCode));
    }
    $discountAmount = (float) $couponResult['discount'];
    $appliedCoupon = $couponResult['coupon'];
}

$totalAmount = round(max(0.0, $subtotal + $deliveryFee - $discountAmount), 2);

try {
    $pdo->beginTransaction();

    $orderStmt = $pdo->prepare('INSERT INTO orders (
                                  user_id, total_amount, subtotal, discount_amount, delivery_fee, coupon_code,
                                  payment_method, payment_status, status, delivery_address, delivery_city,
                                  delivery_pincode, delivery_slot_label, distance_km
                                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');

    $orderStmt->execute([
        $userId,
        $totalAmount,
        $subtotal,
        $discountAmount,
        $deliveryFee,
        $couponCode !== '' ? $couponCode : null,
        $paymentMethod,
        $paymentMethod === 'cod' ? 'pending' : 'pending',
        'placed',
        $deliveryAddress,
        $deliveryCity,
        $deliveryPincode,
        $slot['slot_label'],
        $distance,
    ]);

    $orderId = (int) $pdo->lastInsertId();

    $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, seller_id, quantity, price, status)
                               VALUES (?, ?, ?, ?, ?, ?)');
    $stockStmt = $pdo->prepare('UPDATE products SET inventory = inventory - ? WHERE id = ? AND inventory >= ?');

    foreach ($items as $item) {
        $qty = (int) $item['quantity'];
        $itemStmt->execute([$orderId, (int) $item['product_id'], (int) $item['seller_id'], $qty, (float) $item['price'], 'pending']);
        $stockStmt->execute([$qty, (int) $item['product_id'], $qty]);
        if ($stockStmt->rowCount() === 0) {
            throw new RuntimeException('Unable to reserve stock for one or more products.');
        }
    }

    if ($appliedCoupon) {
        $couponRed = $pdo->prepare('INSERT INTO coupon_redemptions (coupon_id, order_id, user_id, discount_amount) VALUES (?, ?, ?, ?)');
        $couponRed->execute([(int) $appliedCoupon['id'], $orderId, $userId, $discountAmount]);

        $couponUse = $pdo->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE id = ?');
        $couponUse->execute([(int) $appliedCoupon['id']]);
    }

    $paymentStmt = $pdo->prepare('INSERT INTO payments (order_id, user_id, provider, amount, status) VALUES (?, ?, ?, ?, ?)');
    $paymentStmt->execute([$orderId, $userId, $paymentMethod === 'cod' ? 'cod' : 'razorpay', $totalAmount, $paymentMethod === 'cod' ? 'created' : 'created']);

    add_order_timeline($pdo, $orderId, 'placed', 'Order was placed by customer.');
    add_order_timeline($pdo, $orderId, 'payment_pending', $paymentMethod === 'cod' ? 'Cash on Delivery selected.' : 'Awaiting online payment.');

    $clear = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?');
    $clear->execute([$userId]);

    $pdo->commit();

    $receiptLink = APP_URL . '/receipt.php?order_id=' . $orderId;
    $subject = $paymentMethod === 'razorpay' ? 'Track your order - complete UPI payment' : 'Track your order - order placed successfully';
    $intro = $paymentMethod === 'razorpay'
        ? 'Your order has been created. Complete the UPI payment to confirm the order and start tracking it.'
        : 'Your order has been placed successfully. Your e-receipt is ready below and the order is available in your tracking page.';
    $orderHtml = build_receipt_email_html($pdo, $orderId, $user, $subject, $intro);
    send_email_notification(
        $pdo,
        $userId,
        (string) $user['email'],
        $subject . ' - ' . APP_NAME,
        'Order #' . $orderId . ' placed. Receipt: ' . $receiptLink,
        $orderHtml
    );

    if ($paymentMethod === 'razorpay') {
        redirect('/icecream/pay_order.php?order_id=' . $orderId);
    }

    set_flash('success', 'Order placed with Cash on Delivery.');
    redirect('/icecream/orders.php');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', $e->getMessage());
    redirect('/icecream/checkout.php');
}
