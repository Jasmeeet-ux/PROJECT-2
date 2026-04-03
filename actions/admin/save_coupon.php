<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/icecream/admin/coupons.php');
}

$pdo = db();
$code = strtoupper(trim($_POST['code'] ?? ''));
$type = ($_POST['discount_type'] ?? 'percent') === 'flat' ? 'flat' : 'percent';
$value = (float) ($_POST['discount_value'] ?? 0);
$minOrder = (float) ($_POST['min_order_amount'] ?? 0);
$maxDiscount = trim((string) ($_POST['max_discount'] ?? ''));
$usageLimit = trim((string) ($_POST['usage_limit'] ?? ''));
$sellerId = (int) ($_POST['seller_id'] ?? 0);
$startsAt = trim((string) ($_POST['starts_at'] ?? ''));
$expiresAt = trim((string) ($_POST['expires_at'] ?? ''));

if ($code === '' || $value <= 0) {
    set_flash('error', 'Coupon code and value are required.');
    redirect('/icecream/admin/coupons.php');
}

$stmt = $pdo->prepare('INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, max_discount, seller_id, starts_at, expires_at, usage_limit, is_active)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
                       ON DUPLICATE KEY UPDATE discount_type=VALUES(discount_type), discount_value=VALUES(discount_value), min_order_amount=VALUES(min_order_amount), max_discount=VALUES(max_discount), seller_id=VALUES(seller_id), starts_at=VALUES(starts_at), expires_at=VALUES(expires_at), usage_limit=VALUES(usage_limit), is_active=1');
$stmt->execute([
    $code,
    $type,
    $value,
    $minOrder,
    $maxDiscount !== '' ? (float) $maxDiscount : null,
    $sellerId > 0 ? $sellerId : null,
    $startsAt !== '' ? str_replace('T', ' ', $startsAt) . ':00' : null,
    $expiresAt !== '' ? str_replace('T', ' ', $expiresAt) . ':00' : null,
    $usageLimit !== '' ? (int) $usageLimit : null,
]);

set_flash('success', 'Coupon saved.');
redirect('/icecream/admin/coupons.php');
