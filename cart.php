<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_role('user');

$stmt = $pdo->prepare('SELECT ci.id AS cart_id, ci.quantity, p.id AS product_id, p.name, p.price, p.image, p.inventory
                      FROM cart_items ci
                      INNER JOIN products p ON p.id = ci.product_id
                      WHERE ci.user_id = ?
                      ORDER BY ci.updated_at DESC');
$stmt->execute([(int) $user['id']]);
$items = $stmt->fetchAll();

$total = 0.0;
foreach ($items as $item) {
    $total += (float) $item['price'] * (int) $item['quantity'];
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="panel">
  <h2>Your Cart</h2>
  <p class="meta">Review quantities and proceed to checkout.</p>
</section>

<div class="panel table-wrap">
  <table>
    <thead>
      <tr>
        <th>Product</th>
        <th>Price</th>
        <th>Stock</th>
        <th>Quantity</th>
        <th>Subtotal</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td>
            <div class="row" style="justify-content: flex-start;">
              <img src="<?= e($item['image'] ?: '/icecream/assets/images/flavor-1.jpg') ?>" alt="" style="width:58px;height:58px;object-fit:cover;border-radius:8px;">
              <span><?= e($item['name']) ?></span>
            </div>
          </td>
          <td><?= format_money((float) $item['price']) ?></td>
          <td><?= (int) $item['inventory'] ?></td>
          <td>
            <form method="POST" action="/icecream/actions/cart_action.php" class="row" style="justify-content:flex-start;" data-ajax-cart data-reload-on-success>
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
              <input data-qty-input style="width:80px" type="number" min="1" max="<?= (int) $item['inventory'] ?>" name="quantity" value="<?= (int) $item['quantity'] ?>">
              <button type="submit">Update</button>
            </form>
          </td>
          <td><?= format_money((float) $item['price'] * (int) $item['quantity']) ?></td>
          <td>
            <form method="POST" action="/icecream/actions/cart_action.php" class="inline-form" data-ajax-cart data-reload-on-success>
              <input type="hidden" name="action" value="remove">
              <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
              <button type="submit" class="btn btn-danger" data-confirm="Remove this item from cart?">Remove</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<section class="panel row">
  <strong>Total: <?= format_money($total) ?></strong>
  <?php if ($items): ?>
    <a class="btn" href="/icecream/checkout.php">Proceed to Checkout</a>
  <?php endif; ?>
</section>

<?php if (!$items): ?>
  <div class="panel">Your cart is empty.</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
