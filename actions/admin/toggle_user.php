<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/icecream/admin/users.php');
}

$pdo = db();
$userId = (int) ($_POST['user_id'] ?? 0);
$blocked = (int) ($_POST['blocked'] ?? 0) === 1 ? 1 : 0;
if ($userId <= 0) {
    set_flash('error', 'Invalid user.');
    redirect('/icecream/admin/users.php');
}

$stmt = $pdo->prepare('UPDATE users SET blocked = ? WHERE id = ? AND role <> "admin"');
$stmt->execute([$blocked, $userId]);
set_flash('success', 'User status updated.');
redirect('/icecream/admin/users.php');
