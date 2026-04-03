<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('seller');

$sellerId = (int) $user['id'];

$stmt = $pdo->prepare('SELECT oi.id, oi.order_id, oi.quantity, oi.price, oi.status,
                              o.created_at, o.status AS order_status,
                              p.name AS product_name,
                              u.name AS buyer_name, u.email AS buyer_email
                       FROM order_items oi
                       INNER JOIN orders o ON o.id = oi.order_id
                       INNER JOIN products p ON p.id = oi.product_id
                       INNER JOIN users u ON u.id = o.user_id
                       WHERE oi.seller_id = ?
                       ORDER BY oi.created_at DESC');
$stmt->execute([$sellerId]);
$items = $stmt->fetchAll();

$allowedStatuses = ['pending', 'processing', 'shipped', 'completed', 'cancelled'];

require_once __DIR__ . '/../includes/header.php';
?>

<section class="panel">
  <h2>Incoming Orders</h2>
  <p class="meta">Manage status for each item sold by your store.</p>
</section>

<section class="panel table-wrap">
  <table>
    <thead>
      <tr>
        <th>Order #</th>
        <th>Buyer</th>
        <th>Product</th>
        <th>Qty</th>
        <th>Item Value</th>
        <th>Placed At</th>
        <th>Item Status</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td>#<?= (int) $item['order_id'] ?></td>
          <td>
            <strong><?= e($item['buyer_name']) ?></strong><br>
            <span class="meta"><?= e($item['buyer_email']) ?></span>
          </td>
          <td><?= e($item['product_name']) ?></td>
          <td><?= (int) $item['quantity'] ?></td>
          <td><?= format_money((float) $item['price'] * (int) $item['quantity']) ?></td>
          <td><?= e($item['created_at']) ?></td>
          <td>
            <form method="POST" action="/icecream/actions/update_order_status.php" class="row" style="justify-content:flex-start;">
              <input type="hidden" name="order_item_id" value="<?= (int) $item['id'] ?>">
              <input type="hidden" name="order_id" value="<?= (int) $item['order_id'] ?>">
              <select name="status">
                <?php foreach ($allowedStatuses as $status): ?>
                  <option value="<?= e($status) ?>" <?= $item['status'] === $status ? 'selected' : '' ?>>
                    <?= e(ucfirst($status)) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <button type="submit">Save</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php if (!$items): ?>
  <div class="panel">No incoming order items yet.</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
