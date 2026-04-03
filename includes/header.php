<?php
$activePath = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#ff4f7b">
  <title><?= e(APP_NAME) ?></title>
  <?php $cssVersion = (string) (@filemtime(__DIR__ . '/../assets/css/style.css') ?: time()); ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/icecream/assets/css/style.css?v=<?= e($cssVersion) ?>">
</head>
<body>
  <header class="site-header">
    <div class="container nav-wrap">
      <a class="brand" href="/icecream/index.php">
        <span class="brand-mark" aria-hidden="true">
          <span class="brand-mark-text">IC</span>
          <span class="brand-mark-dot"></span>
        </span>
        <span class="brand-copy">
          <span class="brand-title">IceCream Hub</span>
          <span class="brand-tagline">Artisan scoops and smart commerce</span>
        </span>
      </a>

      <nav class="top-nav">
        <a href="/icecream/index.php" class="<?= $activePath === 'index.php' ? 'active' : '' ?>">Shop</a>

        <?php if ($user && $user['role'] === 'user'): ?>
          <a href="/icecream/favorites.php" class="<?= $activePath === 'favorites.php' ? 'active' : '' ?>">Favorites</a>
          <a href="/icecream/cart.php" class="<?= $activePath === 'cart.php' ? 'active' : '' ?>">Cart <span class="cart-pill" data-cart-count><?= (int) $cartItemsCount ?></span></a>
          <a href="/icecream/orders.php" class="<?= $activePath === 'orders.php' ? 'active' : '' ?>">My Orders</a>
        <?php endif; ?>

        <?php if ($user && $user['role'] === 'seller'): ?>
          <a href="/icecream/seller/dashboard.php" class="<?= $activePath === 'dashboard.php' ? 'active' : '' ?>">Seller Dashboard</a>
          <a href="/icecream/seller/products.php" class="<?= $activePath === 'products.php' ? 'active' : '' ?>">Products</a>
          <a href="/icecream/seller/orders.php" class="<?= $activePath === 'orders.php' ? 'active' : '' ?>">Orders</a>
        <?php endif; ?>

        <?php if ($user && $user['role'] === 'admin'): ?>
          <a href="/icecream/admin/dashboard.php" class="<?= $activePath === 'dashboard.php' ? 'active' : '' ?>">Admin Dashboard</a>
          <a href="/icecream/admin/users.php" class="<?= $activePath === 'users.php' ? 'active' : '' ?>">Users</a>
          <a href="/icecream/admin/products.php" class="<?= $activePath === 'products.php' ? 'active' : '' ?>">Listings</a>
          <a href="/icecream/admin/coupons.php" class="<?= $activePath === 'coupons.php' ? 'active' : '' ?>">Coupons</a>
        <?php endif; ?>
      </nav>

      <div class="auth-links">
        <button type="button" class="theme-toggle" data-theme-toggle aria-label="Toggle theme">Theme</button>
        <?php if ($user): ?>
          <span class="welcome">Hi, <?= e($user['name']) ?></span>
          <a href="/icecream/logout.php">Logout</a>
        <?php else: ?>
          <a href="/icecream/login.php">Login</a>
          <a href="/icecream/register.php" class="button-link">Register</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="container page-main">
    <?php if ($msg = get_flash('error')): ?>
      <div class="alert error" data-reveal><?= e($msg) ?></div>
    <?php endif; ?>
    <?php if ($msg = get_flash('success')): ?>
      <div id="server-success-flash" data-message="<?= e($msg) ?>" style="display:none;"></div>
    <?php endif; ?>
