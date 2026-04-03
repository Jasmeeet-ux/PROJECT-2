<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$isAjax = ($_POST['ajax'] ?? '') === '1' || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';

$respond = static function (bool $ok, string $message, array $extra = []) use ($isAjax): void {
    if ($isAjax) {
        http_response_code($ok ? 200 : 422);
        header('Content-Type: application/json');
        echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra), JSON_UNESCAPED_SLASHES);
        exit;
    }

    set_flash($ok ? 'success' : 'error', $message);
    $ref = $_SERVER['HTTP_REFERER'] ?? '/icecream/cart.php';
    redirect($ref);
};

if (!is_logged_in() || !is_role('user')) {
    if ($isAjax) {
        json_response(['ok' => false, 'message' => 'Please login as user first.'], 401);
    }
    set_flash('error', 'Please login as user first.');
    redirect('/icecream/login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        json_response(['ok' => false, 'message' => 'Invalid request method.'], 405);
    }
    redirect('/icecream/index.php');
}

$pdo = db();
$user = current_user();
$action = $_POST['action'] ?? '';
$productId = (int) ($_POST['product_id'] ?? 0);
$quantity = max(1, (int) ($_POST['quantity'] ?? 1));

if ($productId <= 0) {
    $respond(false, 'Invalid product selected.');
}

$productStmt = $pdo->prepare('SELECT id, inventory FROM products WHERE id = ? LIMIT 1');
$productStmt->execute([$productId]);
$product = $productStmt->fetch();

if (!$product) {
    $respond(false, 'Product not found.');
}

$inventory = (int) $product['inventory'];
$userId = (int) $user['id'];

if ($action === 'add') {
    if ($inventory <= 0) {
        $respond(false, 'This product is out of stock.');
    }

    $stmt = $pdo->prepare('INSERT INTO cart_items (user_id, product_id, quantity)
                           VALUES (?, ?, 1)
                           ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + 1, ?)');
    $stmt->execute([$userId, $productId, $inventory]);
    $msg = 'Item added to cart.';
} elseif ($action === 'update') {
    if ($inventory <= 0) {
        $remove = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?');
        $remove->execute([$userId, $productId]);
        $msg = 'Product is now out of stock and was removed from your cart.';
    } else {
        $safeQty = min($quantity, $inventory);
        $stmt = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$safeQty, $userId, $productId]);
        $msg = 'Cart quantity updated.';
    }
} elseif ($action === 'remove') {
    $stmt = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?');
    $stmt->execute([$userId, $productId]);
    $msg = 'Item removed from cart.';
} else {
    $respond(false, 'Unknown cart action.');
}

$countStmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?');
$countStmt->execute([$userId]);
$cartCount = (int) $countStmt->fetchColumn();

$respond(true, $msg, ['cart_count' => $cartCount]);
