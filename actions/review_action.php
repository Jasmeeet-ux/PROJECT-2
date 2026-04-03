<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_role('user');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/icecream/orders.php');
}

$pdo = db();
$user = current_user();
$productId = (int) ($_POST['product_id'] ?? 0);
$rating = (int) ($_POST['rating'] ?? 0);
$title = trim($_POST['review_title'] ?? '');
$body = trim($_POST['review_body'] ?? '');

if ($productId <= 0 || $rating < 1 || $rating > 5) {
    set_flash('error', 'Invalid review submission.');
    redirect('/icecream/orders.php');
}

$verifyStmt = $pdo->prepare('SELECT COUNT(*)
                             FROM order_items oi
                             INNER JOIN orders o ON o.id = oi.order_id
                             WHERE o.user_id = ? AND oi.product_id = ? AND oi.status IN ("completed", "shipped")');
$verifyStmt->execute([(int) $user['id'], $productId]);
$verifiedPurchase = ((int) $verifyStmt->fetchColumn()) > 0 ? 1 : 0;

$upsert = $pdo->prepare('INSERT INTO product_reviews (product_id, user_id, rating, review_title, review_body, verified_purchase)
                         VALUES (?, ?, ?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE rating = VALUES(rating), review_title = VALUES(review_title), review_body = VALUES(review_body), verified_purchase = VALUES(verified_purchase)');
$upsert->execute([$productId, (int) $user['id'], $rating, $title !== '' ? $title : null, $body !== '' ? $body : null, $verifiedPurchase]);

set_flash('success', 'Review submitted successfully.');
redirect('/icecream/orders.php');
