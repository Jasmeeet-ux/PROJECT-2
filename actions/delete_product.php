<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_role('seller');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/icecream/seller/products.php');
}

$pdo = db();
$user = current_user();
$productId = (int) ($_POST['product_id'] ?? 0);

if ($productId <= 0) {
    set_flash('error', 'Invalid product id.');
    redirect('/icecream/seller/products.php');
}

$stmt = $pdo->prepare('DELETE FROM products WHERE id = ? AND seller_id = ?');
$stmt->execute([$productId, (int) $user['id']]);

if ($stmt->rowCount() > 0) {
    set_flash('success', 'Product deleted.');
} else {
    set_flash('error', 'Product not found or not owned by you.');
}

redirect('/icecream/seller/products.php');
