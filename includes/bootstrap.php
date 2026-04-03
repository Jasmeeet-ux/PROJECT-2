<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$pdo = db();
$user = current_user();
$cartItemsCount = 0;

if ($user && $user['role'] === 'user') {
    $cartItemsCount = cart_count($pdo, (int) $user['id']);
}
