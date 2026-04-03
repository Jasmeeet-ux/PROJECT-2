<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$rows = $pdo->query('SELECT c.*, u.name AS seller_name FROM coupons c LEFT JOIN users u ON u.id = c.seller_id ORDER BY c.created_at DESC')->fetchAll();
$sellers = $pdo->query("SELECT id, name FROM users WHERE role='seller' ORDER BY name")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<section class="panel"><h2>Coupon Management</h2></section>

<section class="panel">
  <h3>Create Coupon</h3>
  <form method="POST" action="/icecream/actions/admin/save_coupon.php" class="form-grid">
    <div><label>Code</label><input type="text" name="code" required></div>
    <div><label>Type</label><select name="discount_type"><option value="percent">Percent</option><option value="flat">Flat</option></select></div>
    <div><label>Value</label><input type="number" step="0.01" min="0" name="discount_value" required></div>
    <div><label>Min Order</label><input type="number" step="0.01" min="0" name="min_order_amount" value="0"></div>
    <div><label>Max Discount (optional)</label><input type="number" step="0.01" min="0" name="max_discount"></div>
    <div><label>Usage Limit</label><input type="number" min="1" name="usage_limit"></div>
    <div><label>Start</label><input type="datetime-local" name="starts_at"></div>
    <div><label>Expire</label><input type="datetime-local" name="expires_at"></div>
    <div class="full"><label>Seller Specific (optional)</label><select name="seller_id"><option value="0">All sellers</option><?php foreach($sellers as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
    <div class="full row"><button type="submit">Save Coupon</button></div>
  </form>
</section>

<section class="panel table-wrap">
  <table>
    <thead><tr><th>Code</th><th>Type</th><th>Value</th><th>Min</th><th>Used</th><th>Limit</th><th>Seller</th><th>Active</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach($rows as $r): ?>
      <tr>
        <td><?= e($r['code']) ?></td>
        <td><?= e($r['discount_type']) ?></td>
        <td><?= format_money((float) $r['discount_value']) ?></td>
        <td><?= format_money((float) $r['min_order_amount']) ?></td>
        <td><?= (int) $r['used_count'] ?></td>
        <td><?= $r['usage_limit'] !== null ? (int) $r['usage_limit'] : 'Unlimited' ?></td>
        <td><?= e($r['seller_name'] ?? 'All') ?></td>
        <td><?= (int) $r['is_active'] === 1 ? 'Yes' : 'No' ?></td>
        <td>
          <form method="POST" action="/icecream/actions/admin/toggle_coupon.php" class="inline-form">
            <input type="hidden" name="coupon_id" value="<?= (int) $r['id'] ?>">
            <input type="hidden" name="is_active" value="<?= (int) $r['is_active'] === 1 ? '0' : '1' ?>">
            <button class="btn btn-muted" type="submit"><?= (int) $r['is_active'] === 1 ? 'Disable' : 'Enable' ?></button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
