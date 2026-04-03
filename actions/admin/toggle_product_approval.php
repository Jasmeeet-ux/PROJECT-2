<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/icecream/admin/products.php');
}

$pdo = db();
$productId = (int) ($_POST['product_id'] ?? 0);
$isApproved = (int) ($_POST['is_approved'] ?? 0) === 1 ? 1 : 0;
if ($productId <= 0) {
    set_flash('error', 'Invalid product.');
    redirect('/icecream/admin/products.php');
}

$stmt = $pdo->prepare('UPDATE products SET is_approved = ? WHERE id = ?');
$stmt->execute([$isApproved, $productId]);
set_flash('success', 'Listing moderation updated.');
redirect('/icecream/admin/products.php');
