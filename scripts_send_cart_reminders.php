<?php
declare(strict_types=1);

require __DIR__ . '/../includes/functions.php';

$pdo = db();

$sql = "SELECT u.id AS user_id, u.email, u.phone,
               GROUP_CONCAT(CONCAT(p.name, ' x', ci.quantity) SEPARATOR '; ') AS cart_summary,
               MAX(ci.updated_at) AS last_updated
        FROM cart_items ci
        INNER JOIN users u ON u.id = ci.user_id
        INNER JOIN products p ON p.id = ci.product_id
        WHERE u.role = 'user' AND u.blocked = 0
        GROUP BY u.id, u.email, u.phone
        HAVING MAX(ci.updated_at) < DATE_SUB(NOW(), INTERVAL 6 HOUR)";

$rows = $pdo->query($sql)->fetchAll();

foreach ($rows as $row) {
    $subject = 'You left items in your cart - ' . APP_NAME;
    $message = "You still have items in your cart: " . $row['cart_summary'] . "\nComplete your order here: " . APP_URL . '/cart.php';

    send_email_notification($pdo, (int) $row['user_id'], (string) $row['email'], $subject, $message);

    if (!empty($row['phone'])) {
        send_whatsapp_notification($pdo, (int) $row['user_id'], (string) $row['phone'], $message);
    }
}

echo 'Cart reminder run completed. Users contacted: ' . count($rows) . PHP_EOL;
