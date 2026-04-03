<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_role('user');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Invalid request'], 405);
}

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload) || empty($payload['endpoint']) || empty($payload['keys']['p256dh']) || empty($payload['keys']['auth'])) {
    json_response(['ok' => false, 'message' => 'Invalid payload'], 422);
}

$pdo = db();
$user = current_user();

$stmt = $pdo->prepare('INSERT INTO user_push_subscriptions (user_id, endpoint, p256dh, auth_secret)
                       VALUES (?, ?, ?, ?)
                       ON DUPLICATE KEY UPDATE p256dh = VALUES(p256dh), auth_secret = VALUES(auth_secret)');
$stmt->execute([(int) $user['id'], (string) $payload['endpoint'], (string) $payload['keys']['p256dh'], (string) $payload['keys']['auth']]);

json_response(['ok' => true, 'message' => 'Subscription saved']);
