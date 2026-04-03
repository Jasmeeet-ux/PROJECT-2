<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/icecream/admin/coupons.php');
}

$pdo = db();
$couponId = (int) ($_POST['coupon_id'] ?? 0);
$isActive = (int) ($_POST['is_active'] ?? 0) === 1 ? 1 : 0;
if ($couponId <= 0) {
    set_flash('error', 'Invalid coupon.');
    redirect('/icecream/admin/coupons.php');
}

$stmt = $pdo->prepare('UPDATE coupons SET is_active = ? WHERE id = ?');
$stmt->execute([$isActive, $couponId]);

set_flash('success', 'Coupon status updated.');
redirect('/icecream/admin/coupons.php');
