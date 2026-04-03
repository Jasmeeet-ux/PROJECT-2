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

if ($order['payment_method'] === 'cod') {
    set_flash('error', 'This order uses Cash on Delivery.');
    redirect('/icecream/orders.php');
}

if ($order['payment_status'] === 'paid') {
    set_flash('success', 'This order is already paid.');
    redirect('/icecream/orders.php');
}

$upiUri = get_upi_payment_uri((float) $order['total_amount'], get_receipt_no($orderId), 'IceCream Hub order #' . $orderId);
$upiQrUrl = $upiUri ? get_upi_qr_image_url($upiUri) : null;

require_once __DIR__ . '/includes/header.php';
?>

<section class="panel" style="max-width:980px; margin:0 auto;">
  <div class="section-head section-head-inline">
    <div>
      <span class="section-kicker">UPI payment</span>
      <h2>Complete Payment</h2>
    </div>
    <p>Order #<?= (int) $order['id'] ?> | Amount: <?= format_money((float) $order['total_amount']) ?></p>
  </div>

  <div class="row" style="align-items:stretch; gap:1rem; flex-wrap:wrap; margin-top:1rem;">
    <div class="panel" style="flex:1 1 540px; margin:0;">
      <h3>Scan and pay</h3>
      <p class="meta" style="margin-top:.35rem;">Use any UPI app to scan the QR or open your UPI app directly from the button below.</p>

      <?php if ($upiQrUrl && $upiUri): ?>
        <div class="row" style="justify-content:flex-start; gap:1.1rem; flex-wrap:wrap; margin-top:1rem; align-items:flex-start;">
          <img src="<?= e($upiQrUrl) ?>" alt="UPI QR Code" style="width:260px; max-width:100%; border-radius:22px; background:#fff; padding:14px; box-shadow:0 12px 30px rgba(0,0,0,.12);" loading="eager" decoding="async">
          <div style="display:grid; gap:.55rem; min-width:260px; flex:1;">
            <div class="panel" style="margin:0;">
              <div class="row"><span class="meta">UPI ID</span><strong><?= e(UPI_ID) ?></strong></div>
              <div class="row" style="margin-top:.45rem;"><span class="meta">Payee</span><strong><?= e(UPI_NAME) ?></strong></div>
              <div class="row" style="margin-top:.45rem;"><span class="meta">Reference</span><strong><?= e(get_receipt_no($orderId)) ?></strong></div>
              <div class="row" style="margin-top:.45rem;"><span class="meta">Amount</span><strong><?= format_money((float) $order['total_amount']) ?></strong></div>
            </div>
            <div class="row" style="justify-content:flex-start; gap:.7rem; flex-wrap:wrap;">
              <a class="btn" href="<?= e($upiUri) ?>">Open UPI App</a>
              <button type="button" class="btn btn-muted" onclick="navigator.clipboard && navigator.clipboard.writeText('<?= e(UPI_ID) ?>')">Copy UPI ID</button>
            </div>
            <p class="meta">After you pay, confirm below so the order is marked paid and your receipt email is sent automatically.</p>
          </div>
        </div>
      <?php else: ?>
        <div class="alert error" style="margin-top:1rem;">UPI QR could not be generated. Check your UPI configuration in the app settings.</div>
      <?php endif; ?>
    </div>

    <aside class="panel" style="width:min(340px,100%); margin:0;">
      <h3>Order summary</h3>
      <div style="display:grid; gap:.7rem; margin-top:1rem;">
        <div class="row"><span class="meta">Receipt</span><strong><?= e(get_receipt_no($orderId)) ?></strong></div>
        <div class="row"><span class="meta">Method</span><strong><?= e(payment_method_label((string) $order['payment_method'])) ?></strong></div>
        <div class="row"><span class="meta">Status</span><strong><?= e(strtoupper((string) $order['payment_status'])) ?></strong></div>
        <div class="row"><span class="meta">Email</span><strong><?= e($user['email']) ?></strong></div>
      </div>

      <form method="POST" action="/icecream/actions/verify_payment.php" style="margin-top:1rem; display:grid; gap:.7rem;">
        <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
        <input type="hidden" name="demo_success" value="1">
        <label for="upi_reference">UTR / Reference Number</label>
        <input id="upi_reference" type="text" name="upi_reference" placeholder="Optional payment reference">
        <button type="submit">I Have Completed UPI Payment</button>
      </form>

      <div class="row" style="justify-content:flex-start; margin-top:1rem;">
        <a class="btn btn-muted" href="/icecream/orders.php">Track Your Order</a>
      </div>

      <p class="meta" style="margin-top:1rem;">Once payment is confirmed, the order remains visible in My Orders and an e-receipt is sent to your email.</p>
    </aside>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
