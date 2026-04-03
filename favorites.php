<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_role('user');

$stmt = $pdo->prepare('SELECT p.*, c.name AS category_name
                      FROM favorites f
                      INNER JOIN products p ON p.id = f.product_id
                      LEFT JOIN categories c ON c.id = p.category_id
                      WHERE f.user_id = ?
                      ORDER BY f.created_at DESC');
$stmt->execute([(int) $user['id']]);
$products = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="panel">
  <h2>Saved Favorites</h2>
  <p class="meta">Quick access to flavors you want to buy later.</p>
</section>

<section class="grid">
  <?php foreach ($products as $product): ?>
    <article class="card" data-favorite-card>
      <img class="card-image" src="<?= e($product['image'] ?: '/icecream/assets/images/flavor-2.jpg') ?>" alt="<?= e($product['name']) ?>">
      <div class="card-body">
        <strong><?= e($product['name']) ?></strong>
        <div class="meta"><?= e($product['category_name'] ?? 'Uncategorized') ?></div>
        <div class="price"><?= format_money((float) $product['price']) ?></div>
        <div class="row">
          <form class="inline-form" method="POST" action="/icecream/actions/cart_action.php" data-ajax-cart>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <button type="submit">Add to Cart</button>
          </form>
          <form class="inline-form" method="POST" action="/icecream/actions/toggle_favorite.php" data-ajax-favorite data-remove-card-on-unsave>
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <button type="submit" class="btn btn-muted">Remove</button>
          </form>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
</section>

<?php if (!$products): ?>
  <div class="panel">You have no saved favorites yet.</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
