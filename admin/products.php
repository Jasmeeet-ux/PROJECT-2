<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$stmt = $pdo->query("SELECT p.id, p.name, p.price, p.inventory, p.is_approved, u.name AS seller_name FROM products p INNER JOIN users u ON u.id=p.seller_id ORDER BY p.created_at DESC");
$rows = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<section class="panel"><h2>Listing Moderation</h2></section>
<section class="panel table-wrap">
  <table>
    <thead><tr><th>ID</th><th>Product</th><th>Seller</th><th>Price</th><th>Stock</th><th>Approved</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= (int) $r['id'] ?></td>
        <td><?= e($r['name']) ?></td>
        <td><?= e($r['seller_name']) ?></td>
        <td><?= format_money((float) $r['price']) ?></td>
        <td><?= (int) $r['inventory'] ?></td>
        <td><?= (int) $r['is_approved'] === 1 ? 'Yes' : 'No' ?></td>
        <td>
          <form method="POST" action="/icecream/actions/admin/toggle_product_approval.php" class="inline-form">
            <input type="hidden" name="product_id" value="<?= (int) $r['id'] ?>">
            <input type="hidden" name="is_approved" value="<?= (int) $r['is_approved'] === 1 ? '0' : '1' ?>">
            <button class="btn btn-muted" type="submit"><?= (int) $r['is_approved'] === 1 ? 'Reject' : 'Approve' ?></button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
