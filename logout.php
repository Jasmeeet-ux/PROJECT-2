<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    $user = current_user();
    $pdo = db();
    send_email_notification($pdo, (int) $user['id'], (string) $user['email'], 'Logout Alert - ' . APP_NAME, 'Your account was logged out successfully.');
    logout_user();
}

header('Location: /icecream/index.php');
exit;
