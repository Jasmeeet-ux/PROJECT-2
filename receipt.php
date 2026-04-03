<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_role('user');

$orderId = (int) ($_GET['order_id'] ?? 0);
if ($orderId <= 0) {
    redirect('/icecream/orders.php');
}

$orderStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
$orderStmt->execute([$orderId, (int) $user['id']]);
$order = $orderStmt->fetch();
if (!$order) {
    set_flash('error', 'Order not found.');
    redirect('/icecream/orders.php');
}

$itemStmt = $pdo->prepare('SELECT oi.quantity, oi.price, p.name AS product_name
                           FROM order_items oi
                           INNER JOIN products p ON p.id = oi.product_id
                           WHERE oi.order_id = ?');
$itemStmt->execute([$orderId]);
$items = $itemStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="panel" style="max-width:840px; margin:0 auto;">
  <div class="row">
    <h2>E-Receipt</h2>
    <button class="btn btn-muted" onclick="window.print()">Print</button>
  </div>
  <div class="meta" style="margin-top:.4rem;"><?= e(BUSINESS_NAME) ?> | GST: <?= e(BUSINESS_GST) ?></div>
  <div class="meta">Address: <?= e(BUSINESS_ADDRESS) ?></div>
  <div class="meta" style="margin-top:.4rem;">Receipt #: <?= e(get_receipt_no((int) $order['id'])) ?> | Date: <?= e($order['created_at']) ?></div>

  <div class="panel" style="margin-top:1rem;">
    <div class="row"><span>Customer</span><strong><?= e($user['name']) ?> (<?= e($user['email']) ?>)</strong></div>
    <div class="row"><span>Delivery Slot</span><strong><?= e((string) ($order['delivery_slot_label'] ?? '-')) ?></strong></div>
    <div class="row"><span>Delivery Address</span><strong><?= e(trim(($order['delivery_address'] ?? '') . ', ' . ($order['delivery_city'] ?? '') . ' ' . ($order['delivery_pincode'] ?? ''))) ?></strong></div>
  </div>

  <div class="table-wrap" style="margin-top:1rem;">
    <table>
      <thead><tr><th>Item</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th></tr></thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <td><?= e($item['product_name']) ?></td>
            <td><?= (int) $item['quantity'] ?></td>
            <td><?= format_money((float) $item['price']) ?></td>
            <td><?= format_money((float) $item['price'] * (int) $item['quantity']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="panel" style="margin-top:1rem;">
    <div class="row"><span>Subtotal</span><strong><?= format_money((float) ($order['subtotal'] ?? 0)) ?></strong></div>
    <div class="row"><span>Discount</span><strong>-<?= format_money((float) ($order['discount_amount'] ?? 0)) ?></strong></div>
    <div class="row"><span>Delivery Fee</span><strong><?= format_money((float) ($order['delivery_fee'] ?? 0)) ?></strong></div>
    <hr style="border:0;border-top:1px solid #ddd;margin:.5rem 0;">
    <div class="row"><span>Total Paid</span><strong><?= format_money((float) $order['total_amount']) ?></strong></div>
    <div class="meta" style="margin-top:.4rem;">Payment Method: <?= e(payment_method_label((string) $order['payment_method'])) ?> | Payment Status: <?= e(strtoupper((string) $order['payment_status'])) ?></div>
    <?php if (!empty($order['payment_reference'])): ?>
      <div class="meta">Payment Ref: <?= e($order['payment_reference']) ?></div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
