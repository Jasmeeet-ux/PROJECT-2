<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$q = trim($_GET['q'] ?? '');
$categoryId = (int) ($_GET['category_id'] ?? 0);
$minPrice = (float) ($_GET['min_price'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 24;
$sort = $_GET['sort'] ?? 'newest';

$orderBy = 'p.created_at DESC';
if ($sort === 'price_low') {
    $orderBy = 'p.price ASC';
} elseif ($sort === 'price_high') {
    $orderBy = 'p.price DESC';
} elseif ($sort === 'stock_high') {
    $orderBy = 'p.inventory DESC';
} elseif ($sort === 'top_rated') {
    $orderBy = 'rating_avg DESC, rating_count DESC, p.created_at DESC';
}

$where = ' FROM products p
          LEFT JOIN categories c ON c.id = p.category_id
          INNER JOIN users u ON u.id = p.seller_id
          LEFT JOIN (
              SELECT product_id, AVG(rating) AS rating_avg, COUNT(*) AS rating_count
              FROM product_reviews
              GROUP BY product_id
          ) rv ON rv.product_id = p.id
          WHERE p.inventory > 0 AND p.is_approved = 1';
$params = [];

if ($q !== '') {
    $where .= ' AND (p.name LIKE ? OR p.description LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($categoryId > 0) {
    $where .= ' AND p.category_id = ?';
    $params[] = $categoryId;
}
if ($minPrice > 0) {
    $where .= ' AND p.price >= ?';
    $params[] = $minPrice;
}

$countStmt = $pdo->prepare('SELECT COUNT(*)' . $where);
$countStmt->execute($params);
$totalProducts = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalProducts / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT p.*, c.name AS category_name, u.name AS seller_name,
               COALESCE(rv.rating_avg, 0) AS rating_avg,
               COALESCE(rv.rating_count, 0) AS rating_count'
       . $where
       . ' ORDER BY ' . $orderBy . ' LIMIT ? OFFSET ?';

$stmt = $pdo->prepare($sql);
$idx = 1;
foreach ($params as $param) {
    $stmt->bindValue($idx++, $param);
}
$stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($idx, $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();

$categories = all_categories($pdo);

$topCatStmt = $pdo->query('SELECT c.id, c.name, COUNT(*) AS total
                           FROM products p
                           INNER JOIN categories c ON c.id = p.category_id
                           WHERE p.inventory > 0 AND p.is_approved = 1
                           GROUP BY c.id, c.name
                           ORDER BY total DESC
                           LIMIT 6');
$topCategories = $topCatStmt->fetchAll();

$sellerCount = (int) $pdo->query('SELECT COUNT(DISTINCT seller_id) FROM products WHERE inventory > 0 AND is_approved = 1')->fetchColumn();

$spotlightStmt = $pdo->query('SELECT p.*, c.name AS category_name, u.name AS seller_name,
                                     COALESCE(rv.rating_avg, 0) AS rating_avg,
                                     COALESCE(rv.rating_count, 0) AS rating_count
                              FROM products p
                              LEFT JOIN categories c ON c.id = p.category_id
                              INNER JOIN users u ON u.id = p.seller_id
                              LEFT JOIN (
                                  SELECT product_id, AVG(rating) AS rating_avg, COUNT(*) AS rating_count
                                  FROM product_reviews
                                  GROUP BY product_id
                              ) rv ON rv.product_id = p.id
                              WHERE p.inventory > 0 AND p.is_approved = 1
                              ORDER BY rv.rating_avg DESC, rv.rating_count DESC, p.created_at DESC
                              LIMIT 4');
$spotlightProducts = $spotlightStmt->fetchAll();
$heroLead = $spotlightProducts[0] ?? null;
$heroStories = array_slice($spotlightProducts, 1, 3);

$seasonalStmt = $pdo->query('SELECT p.id, p.name, p.price, p.image, c.name AS category_name
                             FROM products p
                             LEFT JOIN categories c ON c.id = p.category_id
                             WHERE p.inventory > 0 AND p.is_approved = 1
                             ORDER BY p.price DESC, p.created_at DESC
                             LIMIT 6');
$seasonalPicks = $seasonalStmt->fetchAll();

$favoritesMap = [];
if ($user && $user['role'] === 'user') {
    $favStmt = $pdo->prepare('SELECT product_id FROM favorites WHERE user_id = ?');
    $favStmt->execute([(int) $user['id']]);
    foreach ($favStmt->fetchAll() as $row) {
        $favoritesMap[(int) $row['product_id']] = true;
    }
}

$heroSlides = ['/icecream/assets/images/hero-1.jpg', '/icecream/assets/images/hero-2.jpg', '/icecream/assets/images/hero-3.jpg'];
$queryBase = $_GET;
unset($queryBase['page']);

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero hero-carousel" data-carousel data-reveal>
  <?php foreach ($heroSlides as $index => $slide): ?>
    <img src="<?= e($slide) ?>" alt="Ice cream banner" class="hero-slide <?= $index === 0 ? 'active' : '' ?>" data-carousel-slide loading="<?= $index === 0 ? 'eager' : 'lazy' ?>" decoding="async" <?= $index === 0 ? 'fetchpriority="high"' : '' ?>>
  <?php endforeach; ?>
  <div class="hero-overlay"></div>
  <div class="hero-premium-grid">
    <div class="hero-content">
      <div class="eyebrow">Late-night scoops, reimagined</div>
      <h1>Discover a darker, richer ice cream storefront built like a boutique dessert experience.</h1>
      <p>Shop 240 hand-curated flavors, save favorites instantly, and move from craving to checkout through a cleaner, more cinematic storefront.</p>
      <div class="hero-cta-row">
        <a class="btn" href="#shop-grid">Browse Catalog</a>
        <a class="btn btn-muted" href="/icecream/favorites.php">View Saved Picks</a>
      </div>
      <div class="hero-facts">
        <div><span class="hero-fact-value" data-countup="<?= $totalProducts ?>"><?= $totalProducts ?></span><span class="hero-fact-label">live scoops</span></div>
        <div><span class="hero-fact-value" data-countup="<?= count($categories) ?>"><?= count($categories) ?></span><span class="hero-fact-label">flavor families</span></div>
        <div><span class="hero-fact-value" data-countup="<?= $sellerCount ?>"><?= $sellerCount ?></span><span class="hero-fact-label">active sellers</span></div>
      </div>
    </div>
    <?php if ($heroLead): ?>
      <aside class="hero-feature">
        <span class="hero-feature-label">Spotlight scoop</span>
        <img src="<?= e($heroLead['image'] ?: '/icecream/assets/images/flavor-1.jpg') ?>" alt="<?= e($heroLead['name']) ?>" class="hero-feature-image" loading="eager" decoding="async">
        <div class="hero-feature-copy">
          <p class="hero-feature-category"><?= e($heroLead['category_name'] ?? 'Signature') ?></p>
          <h2><?= e($heroLead['name']) ?></h2>
          <p><?= e($heroLead['description'] ?? 'Premium dessert scoop crafted for late-night delivery and rich repeat orders.') ?></p>
          <div class="hero-feature-meta">
            <span><?= format_money((float) $heroLead['price']) ?></span>
            <span><?= number_format((float) $heroLead['rating_avg'], 1) ?>/5</span>
          </div>
        </div>
      </aside>
    <?php endif; ?>
  </div>
  <div class="hero-dots" data-carousel-dots></div>
</section>

<section class="kpi-grid" data-reveal>
  <article class="kpi-card"><span class="kpi-label">Live Listings</span><span class="kpi-value" data-countup="<?= $totalProducts ?>"><?= $totalProducts ?></span></article>
  <article class="kpi-card"><span class="kpi-label">Categories</span><span class="kpi-value" data-countup="<?= count($categories) ?>"><?= count($categories) ?></span></article>
  <article class="kpi-card"><span class="kpi-label">Coupons</span><span class="kpi-value">Enabled</span></article>
  <article class="kpi-card"><span class="kpi-label">Live Updates</span><span class="kpi-value">Enabled</span></article>
</section>

<section class="editorial-band" data-reveal>
  <div class="editorial-copy">
    <span class="section-kicker">Curated now</span>
    <h2>A storefront that feels like a dessert editorial, not a product dump.</h2>
    <p>Browse by mood, jump into top categories, and move through the catalog with stronger visual rhythm and more useful product context.</p>
  </div>
  <div class="editorial-chips">
    <?php foreach ($topCategories as $cat): ?>
      <a class="chip chip-strong" href="/icecream/index.php?category_id=<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?> <span><?= (int) $cat['total'] ?></span></a>
    <?php endforeach; ?>
  </div>
</section>

<section class="spotlight-layout" data-reveal>
  <article class="spotlight-copy">
    <span class="section-kicker">Seller picks</span>
    <h2>Premium flavors with stronger imagery, cleaner spacing, and quicker decision-making.</h2>
    <p>The homepage now highlights a smaller number of standout moments before opening into the full catalog, so the browsing experience feels guided instead of flat.</p>
    <a class="text-link" href="#shop-grid">Enter full catalog</a>
  </article>

  <div class="story-grid">
    <?php foreach ($heroStories as $story): ?>
      <article class="story-card">
        <img src="<?= e($story['image'] ?: '/icecream/assets/images/flavor-2.jpg') ?>" alt="<?= e($story['name']) ?>" loading="lazy" decoding="async">
        <div class="story-card-copy">
          <span><?= e($story['category_name'] ?? 'Featured') ?></span>
          <h3><?= e($story['name']) ?></h3>
          <p><?= format_money((float) $story['price']) ?> | <?= number_format((float) $story['rating_avg'], 1) ?>/5</p>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="seasonal-strip" data-reveal>
  <div class="section-head section-head-inline">
    <div>
      <span class="section-kicker">High indulgence</span>
      <h2>Signature collection</h2>
    </div>
    <p>Luxury scoops and richer combinations for users who want the most premium picks first.</p>
  </div>
  <div class="seasonal-grid">
    <?php foreach ($seasonalPicks as $pick): ?>
      <article class="seasonal-tile">
        <img src="<?= e($pick['image'] ?: '/icecream/assets/images/flavor-3.jpg') ?>" alt="<?= e($pick['name']) ?>" loading="lazy" decoding="async">
        <div class="seasonal-tile-copy">
          <span><?= e($pick['category_name'] ?? 'Signature') ?></span>
          <strong><?= e($pick['name']) ?></strong>
          <em><?= format_money((float) $pick['price']) ?></em>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="panel filters-panel catalog-shell" data-reveal>
  <div class="section-head catalog-shell-head">
    <div>
      <span class="section-kicker">Catalog workspace</span>
      <h2>Find the exact scoop faster</h2>
    </div>
    <p>Page <?= $page ?> of <?= $totalPages ?> with <?= $totalProducts ?> active products.</p>
  </div>

  <form method="GET" class="filters">
    <input data-live-search-input type="text" name="q" value="<?= e($q) ?>" placeholder="Search by flavor or description">
    <select name="category_id">
      <option value="0">All categories</option>
      <?php foreach ($categories as $category): ?>
        <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="number" step="0.01" min="0" name="min_price" value="<?= e((string) $minPrice) ?>" placeholder="Minimum price">
    <select name="sort">
      <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
      <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price Low -> High</option>
      <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price High -> Low</option>
      <option value="stock_high" <?= $sort === 'stock_high' ? 'selected' : '' ?>>Stock High -> Low</option>
      <option value="top_rated" <?= $sort === 'top_rated' ? 'selected' : '' ?>>Top Rated</option>
    </select>
    <div class="row full">
      <button type="submit">Apply</button>
      <a class="btn btn-muted" href="/icecream/index.php">Reset</a>
    </div>
  </form>
</section>

<section id="shop-grid" class="grid product-grid" data-reveal>
  <?php foreach ($products as $product): ?>
    <?php $imagePath = $product['image'] ?: '/icecream/assets/images/flavor-1.jpg'; $isSaved = isset($favoritesMap[(int)$product['id']]); ?>
    <article class="card product-card" data-product-card data-search-text="<?= e(strtolower($product['name'] . ' ' . ($product['description'] ?? '') . ' ' . ($product['category_name'] ?? ''))) ?>">
      <div class="card-image-wrap">
        <img class="card-image" src="<?= e($imagePath) ?>" alt="<?= e($product['name']) ?>" loading="lazy" decoding="async">
        <button type="button" class="quick-view" data-quick-view
                data-name="<?= e($product['name']) ?>"
                data-description="<?= e($product['description'] ?? 'No description available.') ?>"
                data-price="<?= format_money((float) $product['price']) ?>"
                data-category="<?= e($product['category_name'] ?? 'Uncategorized') ?>"
                data-seller="<?= e($product['seller_name']) ?>"
                data-stock="<?= (int) $product['inventory'] ?>"
                data-image="<?= e($imagePath) ?>">Quick View</button>
        <div class="card-image-glow"></div>
      </div>

      <div class="card-body">
        <div class="row"><h3><?= e($product['name']) ?></h3><span class="price"><?= format_money((float) $product['price']) ?></span></div>
        <div class="meta-row"><span class="badge"><?= e($product['category_name'] ?? 'Uncategorized') ?></span><span class="meta meta-stock">Stock: <?= (int) $product['inventory'] ?></span></div>
        <div class="product-signals">
          <span>Rating <?= number_format((float) $product['rating_avg'], 1) ?>/5</span>
          <span><?= (int) $product['rating_count'] ?> reviews</span>
        </div>
        <p><?= e($product['description'] ?? '') ?></p>
        <div class="meta">By seller: <?= e($product['seller_name']) ?></div>

        <?php if ($user && $user['role'] === 'user'): ?>
          <div class="row card-actions">
            <form class="inline-form" method="POST" action="/icecream/actions/cart_action.php" data-ajax-cart>
              <input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><button type="submit">Add to Cart</button>
            </form>
            <form class="inline-form" method="POST" action="/icecream/actions/toggle_favorite.php" data-ajax-favorite>
              <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><button class="btn btn-muted <?= $isSaved ? 'is-active' : '' ?>" type="submit"><?= $isSaved ? 'Saved' : 'Save' ?></button>
            </form>
          </div>
        <?php elseif (!$user): ?>
          <a class="btn" href="/icecream/login.php">Login to buy</a>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
</section>

<?php if (!$products): ?>
  <section class="empty-state" data-reveal>
    <span class="section-kicker">No match</span>
    <h2>No scoops matched these filters.</h2>
    <p>Reset the filters or search another flavor profile to reopen the full catalog.</p>
    <a class="btn" href="/icecream/index.php">Reset catalog</a>
  </section>
<?php endif; ?>

<?php if ($totalPages > 1): ?>
  <section class="panel" data-reveal>
    <div class="pagination">
      <?php if ($page > 1): $prevQuery = array_merge($queryBase, ['page' => $page - 1]); ?>
        <a class="page-link" href="/icecream/index.php?<?= e(http_build_query($prevQuery)) ?>">Previous</a>
      <?php endif; ?>
      <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): $pageQuery = array_merge($queryBase, ['page' => $p]); ?>
        <a class="page-link <?= $p === $page ? 'active' : '' ?>" href="/icecream/index.php?<?= e(http_build_query($pageQuery)) ?>"><?= $p ?></a>
      <?php endfor; ?>
      <?php if ($page < $totalPages): $nextQuery = array_merge($queryBase, ['page' => $page + 1]); ?>
        <a class="page-link" href="/icecream/index.php?<?= e(http_build_query($nextQuery)) ?>">Next</a>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>

<div id="quick-view-modal" class="modal" hidden>
  <div class="modal-backdrop" data-close-modal></div>
  <div class="modal-dialog" role="dialog" aria-modal="true" aria-label="Product quick view">
    <button type="button" class="modal-close" data-close-modal>Close</button>
    <img src="" alt="Preview" class="modal-image" data-modal-image>
    <h3 data-modal-name></h3>
    <p class="price" data-modal-price></p>
    <p data-modal-description></p>
    <div class="meta" data-modal-meta></div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
