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
    $ref = $_SERVER['HTTP_REFERER'] ?? '/icecream/favorites.php';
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
$productId = (int) ($_POST['product_id'] ?? 0);

if ($productId <= 0) {
    $respond(false, 'Invalid favorite action.');
}

$existsStmt = $pdo->prepare('SELECT id FROM favorites WHERE user_id = ? AND product_id = ? LIMIT 1');
$existsStmt->execute([(int) $user['id'], $productId]);
$existing = $existsStmt->fetch();

if ($existing) {
    $delete = $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND product_id = ?');
    $delete->execute([(int) $user['id'], $productId]);
    $respond(true, 'Removed from favorites.', ['saved' => false]);
}

$insert = $pdo->prepare('INSERT INTO favorites (user_id, product_id) VALUES (?, ?)');
$insert->execute([(int) $user['id'], $productId]);
$respond(true, 'Saved to favorites.', ['saved' => true]);
