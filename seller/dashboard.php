<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('seller');

$sellerId = (int) $user['id'];

$totalProductsStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE seller_id = ?');
$totalProductsStmt->execute([$sellerId]);
$totalProducts = (int) $totalProductsStmt->fetchColumn();

$lowStockStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE seller_id = ? AND inventory <= 5');
$lowStockStmt->execute([$sellerId]);
$lowStock = (int) $lowStockStmt->fetchColumn();

$pendingStmt = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE seller_id = ? AND status IN ("pending", "processing")');
$pendingStmt->execute([$sellerId]);
$pendingOrders = (int) $pendingStmt->fetchColumn();

$earningsStmt = $pdo->prepare('SELECT COALESCE(SUM(oi.quantity * oi.price), 0)
                               FROM order_items oi
                               WHERE oi.seller_id = ? AND oi.status = "completed"');
$earningsStmt->execute([$sellerId]);
$earnings = (float) $earningsStmt->fetchColumn();

$recentStmt = $pdo->prepare('SELECT oi.order_id, oi.quantity, oi.price, oi.status,
                                    o.created_at, p.name AS product_name, u.name AS buyer_name
                             FROM order_items oi
                             INNER JOIN orders o ON o.id = oi.order_id
                             INNER JOIN products p ON p.id = oi.product_id
                             INNER JOIN users u ON u.id = o.user_id
                             WHERE oi.seller_id = ?
                             ORDER BY oi.created_at DESC
                             LIMIT 10');
$recentStmt->execute([$sellerId]);
$recent = $recentStmt->fetchAll();

$lowStockListStmt = $pdo->prepare('SELECT id, name, inventory, price
                                   FROM products
                                   WHERE seller_id = ?
                                   ORDER BY inventory ASC, updated_at DESC
                                   LIMIT 8');
$lowStockListStmt->execute([$sellerId]);
$lowStockProducts = $lowStockListStmt->fetchAll();

$monthlyStmt = $pdo->prepare('SELECT DATE_FORMAT(oi.created_at, "%Y-%m") AS ym,
                                     COALESCE(SUM(oi.quantity * oi.price), 0) AS total
                              FROM order_items oi
                              WHERE oi.seller_id = ?
                              GROUP BY ym
                              ORDER BY ym ASC');
$monthlyStmt->execute([$sellerId]);
$monthlyRows = $monthlyStmt->fetchAll();
$monthlyMap = [];
foreach ($monthlyRows as $row) {
    $monthlyMap[$row['ym']] = (float) $row['total'];
}

$chartLabels = [];
$chartValues = [];
for ($i = 5; $i >= 0; $i--) {
    $dt = new DateTime('first day of this month');
    $dt->modify('-' . $i . ' month');
    $ym = $dt->format('Y-m');
    $chartLabels[] = $dt->format('M Y');
    $chartValues[] = $monthlyMap[$ym] ?? 0;
}

$statusStmt = $pdo->prepare('SELECT status, COUNT(*) AS total
                             FROM order_items
                             WHERE seller_id = ?
                             GROUP BY status');
$statusStmt->execute([$sellerId]);
$statusRows = $statusStmt->fetchAll();
$statusMap = ['pending' => 0, 'processing' => 0, 'shipped' => 0, 'completed' => 0, 'cancelled' => 0];
foreach ($statusRows as $row) {
    $statusMap[$row['status']] = (int) $row['total'];
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="panel" data-reveal>
  <h2>Seller Dashboard</h2>
  <p class="meta">Operational overview for products, orders, and earnings.</p>
</section>

<section class="stat-grid" data-reveal>
  <article class="stat"><span class="meta">Products</span><span class="stat-value"><?= $totalProducts ?></span></article>
  <article class="stat"><span class="meta">Low Stock (<=5)</span><span class="stat-value"><?= $lowStock ?></span></article>
  <article class="stat"><span class="meta">Pending/Processing</span><span class="stat-value"><?= $pendingOrders ?></span></article>
  <article class="stat"><span class="meta">Completed Earnings</span><span class="stat-value"><?= format_money($earnings) ?></span></article>
</section>

<section class="dashboard-grid" data-reveal>
  <article class="panel chart-panel">
    <h3>Revenue Trend (6 Months)</h3>
    <div class="chart-wrap">
      <canvas id="sales-trend-chart"
              data-sales-chart
              data-labels='<?= e(json_encode($chartLabels)) ?>'
              data-values='<?= e(json_encode($chartValues)) ?>'></canvas>
    </div>
  </article>

  <article class="panel chart-panel">
    <h3>Order Status Mix</h3>
    <div class="chart-wrap">
      <canvas id="status-chart"
              data-status-chart
              data-values='<?= e(json_encode(array_values($statusMap))) ?>'></canvas>
    </div>
  </article>
</section>

<section class="dashboard-grid" data-reveal>
  <article class="panel table-wrap">
    <h3>Recent Incoming Order Items</h3>
    <table>
      <thead>
        <tr>
          <th>Order #</th>
          <th>Buyer</th>
          <th>Product</th>
          <th>Qty</th>
          <th>Value</th>
          <th>Status</th>
          <th>Time</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recent as $row): ?>
          <tr>
            <td>#<?= (int) $row['order_id'] ?></td>
            <td><?= e($row['buyer_name']) ?></td>
            <td><?= e($row['product_name']) ?></td>
            <td><?= (int) $row['quantity'] ?></td>
            <td><?= format_money((float) $row['quantity'] * (float) $row['price']) ?></td>
            <td><?= e(ucfirst($row['status'])) ?></td>
            <td><?= e($row['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php if (!$recent): ?>
      <p class="meta" style="margin-top:.8rem;">No orders yet. Once buyers place orders, analytics will populate automatically.</p>
    <?php endif; ?>
  </article>

  <article class="panel table-wrap">
    <h3>Low Stock Attention</h3>
    <table>
      <thead>
        <tr>
          <th>Product</th>
          <th>Stock</th>
          <th>Price</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($lowStockProducts as $p): ?>
          <tr>
            <td><?= e($p['name']) ?></td>
            <td><?= (int) $p['inventory'] ?></td>
            <td><?= format_money((float) $p['price']) ?></td>
            <td><a class="btn btn-muted" href="/icecream/seller/products.php?edit=<?= (int) $p['id'] ?>">Restock</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php if (!$lowStockProducts): ?>
      <p class="meta" style="margin-top:.8rem;">No low stock products detected.</p>
    <?php endif; ?>
  </article>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function () {
  const salesCanvas = document.querySelector('[data-sales-chart]');
  if (salesCanvas && window.Chart) {
    const labels = JSON.parse(salesCanvas.dataset.labels || '[]');
    const values = JSON.parse(salesCanvas.dataset.values || '[]');

    new Chart(salesCanvas, {
      type: 'line',
      data: {
        labels,
        datasets: [{
          label: 'Sales ($)',
          data: values,
          borderColor: '#ff4f7b',
          backgroundColor: 'rgba(255,79,123,.18)',
          fill: true,
          tension: 0.35,
          pointRadius: 3,
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
      }
    });
  }

  const statusCanvas = document.querySelector('[data-status-chart]');
  if (statusCanvas && window.Chart) {
    const values = JSON.parse(statusCanvas.dataset.values || '[]');
    new Chart(statusCanvas, {
      type: 'doughnut',
      data: {
        labels: ['Pending', 'Processing', 'Shipped', 'Completed', 'Cancelled'],
        datasets: [{ data: values, backgroundColor: ['#f59e0b', '#3b82f6', '#8b5cf6', '#10b981', '#ef4444'] }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } }
      }
    });
  }
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
