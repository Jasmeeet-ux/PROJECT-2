<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_role('user');

$slotList = get_active_delivery_slots($pdo);

$stmt = $pdo->prepare('SELECT ci.quantity, p.id AS product_id, p.name, p.price, p.inventory, p.seller_id
                      FROM cart_items ci
                      INNER JOIN products p ON p.id = ci.product_id
                      WHERE ci.user_id = ?');
$stmt->execute([(int) $user['id']]);
$items = $stmt->fetchAll();

$subtotal = 0.0;
$sellerIds = [];
foreach ($items as $item) {
    $subtotal += (float) $item['price'] * (int) $item['quantity'];
    $sellerIds[] = (int) $item['seller_id'];
}
$sellerIds = array_values(array_unique($sellerIds));

$couponInput = trim($_GET['coupon'] ?? '');
$couponInfo = null;
$discountPreview = 0.0;
if ($couponInput !== '' && $subtotal > 0) {
    $couponInfo = get_coupon_discount($pdo, $couponInput, $subtotal, $sellerIds);
    $discountPreview = $couponInfo['ok'] ? (float) $couponInfo['discount'] : 0.0;
}

$estimatedDistance = 5.0;
$estimatedDelivery = calculate_delivery_fee($estimatedDistance);
$estimatedTotal = max(0, $subtotal + $estimatedDelivery - $discountPreview);

require_once __DIR__ . '/includes/header.php';
?>

<section class="panel" style="max-width: 1100px; margin: 0 auto;">
  <div class="section-head section-head-inline">
    <div>
      <span class="section-kicker">Final step</span>
      <h2>Checkout</h2>
    </div>
    <p>Delivery, coupon, online payment, and invoice-ready checkout.</p>
  </div>

  <?php if (!$items): ?>
    <p style="margin-top:.8rem;">Your cart is empty. <a href="/icecream/index.php">Go shopping</a>.</p>
  <?php else: ?>
    <div class="table-wrap" style="margin-top:.8rem;">
      <table>
        <thead>
          <tr>
            <th>Item</th>
            <th>Price</th>
            <th>Qty</th>
            <th>Subtotal</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td><?= e($item['name']) ?></td>
              <td><?= format_money((float) $item['price']) ?></td>
              <td><?= (int) $item['quantity'] ?></td>
              <td><?= format_money((float) $item['price'] * (int) $item['quantity']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <form method="POST" action="/icecream/actions/checkout.php" class="form-grid" style="margin-top:1rem;">
      <div class="full">
        <label>Delivery Address</label>
        <textarea name="delivery_address" required rows="2" placeholder="Flat / Street / Landmark"></textarea>
      </div>

      <div>
        <label>City</label>
        <input type="text" name="delivery_city" required placeholder="City">
      </div>

      <div>
        <label>Pincode</label>
        <input type="text" name="delivery_pincode" required placeholder="Postal code">
      </div>

      <div>
        <label>Delivery Slot</label>
        <select name="slot_id" required>
          <?php foreach ($slotList as $slot): ?>
            <option value="<?= (int) $slot['id'] ?>"><?= e($slot['slot_label']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label>Coupon Code</label>
        <input type="text" name="coupon_code" value="<?= e($couponInput) ?>" placeholder="FIRST10 / SWEET50">
      </div>

      <div>
        <label>Payment Method</label>
        <select name="payment_method" required>
          <option value="razorpay">Online Payment (UPI QR)</option>
          <option value="cod">Cash on Delivery</option>
        </select>
      </div>

      <div>
        <label>Delivery Latitude</label>
        <input type="number" step="0.000001" name="lat" id="checkout-lat" placeholder="Auto from GPS">
      </div>

      <div>
        <label>Delivery Longitude</label>
        <input type="number" step="0.000001" name="lng" id="checkout-lng" placeholder="Auto from GPS">
      </div>

      <div class="panel full" style="margin:0;">
        <div class="row"><span>Cart Subtotal</span><strong><?= format_money($subtotal) ?></strong></div>
        <div class="row"><span>Estimated Delivery Fee</span><strong><?= format_money($estimatedDelivery) ?></strong></div>
        <div class="row"><span>Coupon Discount</span><strong>-<?= format_money($discountPreview) ?></strong></div>
        <hr style="border:0;border-top:1px solid #ddd;margin:.5rem 0;">
        <div class="row"><span>Estimated Payable</span><strong><?= format_money($estimatedTotal) ?></strong></div>
        <div class="meta" style="margin-top:.55rem;">After order placement, online payments open a dedicated UPI payment page with your scan-and-pay QR and order tracking link.</div>
      </div>

      <?php if ($couponInfo && !$couponInfo['ok']): ?>
        <div class="full alert error"><?= e($couponInfo['message']) ?></div>
      <?php elseif ($couponInfo && $couponInfo['ok']): ?>
        <div class="full alert success"><?= e($couponInfo['message']) ?></div>
      <?php endif; ?>

      <div class="full row">
        <button type="submit" data-confirm="Proceed to place this order?">Place Order</button>
        <a class="btn btn-muted" href="/icecream/cart.php">Back to Cart</a>
      </div>
    </form>
  <?php endif; ?>
</section>

<script>
if (navigator.geolocation) {
  navigator.geolocation.getCurrentPosition(function(pos) {
    const lat = document.getElementById('checkout-lat');
    const lng = document.getElementById('checkout-lng');
    if (lat && lng) {
      lat.value = pos.coords.latitude.toFixed(6);
      lng.value = pos.coords.longitude.toFixed(6);
    }
  });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
