<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_role('user');

$stmt = $pdo->prepare('SELECT id, total_amount, subtotal, discount_amount, delivery_fee, payment_method, payment_status, status, created_at
                      FROM orders
                      WHERE user_id = ?
                      ORDER BY created_at DESC');
$stmt->execute([(int) $user['id']]);
$orders = $stmt->fetchAll();

$itemsByOrder = [];
$timelineByOrder = [];
if ($orders) {
    $orderIds = array_map(static fn(array $o): int => (int) $o['id'], $orders);
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

    $itemStmt = $pdo->prepare("SELECT oi.order_id, oi.product_id, oi.quantity, oi.price, oi.status AS item_status,
                                      p.name AS product_name
                               FROM order_items oi
                               INNER JOIN products p ON p.id = oi.product_id
                               WHERE oi.order_id IN ($placeholders)
                               ORDER BY oi.id DESC");
    $itemStmt->execute($orderIds);
    foreach ($itemStmt->fetchAll() as $item) {
        $itemsByOrder[(int) $item['order_id']][] = $item;
    }

    $timeStmt = $pdo->prepare("SELECT order_id, status, note, created_at
                               FROM order_timeline
                               WHERE order_id IN ($placeholders)
                               ORDER BY id ASC");
    $timeStmt->execute($orderIds);
    foreach ($timeStmt->fetchAll() as $t) {
        $timelineByOrder[(int) $t['order_id']][] = $t;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="panel">
  <h2>My Orders</h2>
</section>

<?php foreach ($orders as $order): ?>
  <section class="panel">
    <div class="row">
      <strong>Order #<?= (int) $order['id'] ?> (<?= e(get_receipt_no((int) $order['id'])) ?>)</strong>
      <span class="meta">Placed: <?= e($order['created_at']) ?></span>
    </div>

    <div class="row" style="margin-top:0.4rem;">
      <span>Status: <strong><?= e(ucfirst($order['status'])) ?></strong></span>
      <span>Payment: <strong><?= e(strtoupper($order['payment_status'])) ?> (<?= e(payment_method_label((string) $order['payment_method'])) ?>)</strong></span>
      <span>Total: <strong><?= format_money((float) $order['total_amount']) ?></strong></span>
    </div>

    <div class="row" style="margin-top:0.6rem;">
      <a class="btn btn-muted" href="/icecream/receipt.php?order_id=<?= (int) $order['id'] ?>">View E-Receipt</a>
      <?php if ($order['payment_method'] !== 'cod' && $order['payment_status'] !== 'paid'): ?>
        <a class="btn" href="/icecream/pay_order.php?order_id=<?= (int) $order['id'] ?>">Complete UPI Payment</a>
      <?php endif; ?>
    </div>

    <div class="table-wrap" style="margin-top:0.8rem;">
      <table>
        <thead>
          <tr>
            <th>Product</th>
            <th>Qty</th>
            <th>Price</th>
            <th>Item Status</th>
            <th>Review</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($itemsByOrder[(int) $order['id']] ?? [] as $item): ?>
            <tr>
              <td><?= e($item['product_name']) ?></td>
              <td><?= (int) $item['quantity'] ?></td>
              <td><?= format_money((float) $item['price']) ?></td>
              <td><?= e(ucfirst($item['item_status'])) ?></td>
              <td>
                <form method="POST" action="/icecream/actions/review_action.php" class="form-grid" style="grid-template-columns:1fr; gap:.3rem;">
                  <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                  <select name="rating" required>
                    <option value="">Rate</option>
                    <option value="5">5</option><option value="4">4</option><option value="3">3</option><option value="2">2</option><option value="1">1</option>
                  </select>
                  <input type="text" name="review_title" placeholder="Review title">
                  <textarea name="review_body" rows="2" placeholder="Your review"></textarea>
                  <button type="submit" class="btn btn-muted">Submit Review</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if (!empty($timelineByOrder[(int) $order['id']])): ?>
      <div class="panel" style="margin-top:.8rem;">
        <h4>Order Timeline</h4>
        <?php foreach ($timelineByOrder[(int) $order['id']] as $t): ?>
          <div class="meta" style="margin-top:.35rem;">[<?= e($t['created_at']) ?>] <strong><?= e($t['status']) ?></strong> - <?= e($t['note'] ?? '') ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
<?php endforeach; ?>

<?php if (!$orders): ?>
  <div class="panel">You have no orders yet.</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
