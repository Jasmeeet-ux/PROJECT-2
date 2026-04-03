<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$users = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$sellers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='seller'")->fetchColumn();
$products = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$pendingProducts = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE is_approved = 0')->fetchColumn();
$orders = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$revenue = (float) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE payment_status='paid'")->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
?>

<section class="panel"><h2>Admin Dashboard</h2><p class="meta">Manage users, sellers, listings, coupons, and sales monitoring.</p></section>

<section class="stat-grid">
  <article class="stat"><span class="meta">Users</span><span class="stat-value"><?= $users ?></span></article>
  <article class="stat"><span class="meta">Sellers</span><span class="stat-value"><?= $sellers ?></span></article>
  <article class="stat"><span class="meta">Products</span><span class="stat-value"><?= $products ?></span></article>
  <article class="stat"><span class="meta">Pending Listings</span><span class="stat-value"><?= $pendingProducts ?></span></article>
  <article class="stat"><span class="meta">Orders</span><span class="stat-value"><?= $orders ?></span></article>
  <article class="stat"><span class="meta">Revenue (Paid)</span><span class="stat-value"><?= format_money($revenue) ?></span></article>
</section>

<section class="panel row" style="margin-top:1rem;">
  <a class="btn" href="/icecream/admin/users.php">Manage Users</a>
  <a class="btn" href="/icecream/admin/products.php">Moderate Listings</a>
  <a class="btn" href="/icecream/admin/coupons.php">Manage Coupons</a>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
