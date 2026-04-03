<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function json_response(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

function set_flash(string $key, string $message): void
{
    $_SESSION['flash'][$key] = $message;
}

function get_flash(string $key): ?string
{
    if (!isset($_SESSION['flash'][$key])) {
        return null;
    }

    $message = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $message;
}

function format_money(float $value): string
{
    return 'INR ' . number_format($value, 2);
}

function payment_method_label(string $method): string
{
    return $method === 'cod' ? 'Cash on Delivery' : 'UPI Payment';
}

function cart_count(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) AS count_items FROM cart_items WHERE user_id = ?');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

function all_categories(PDO $pdo): array
{
    return $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
}

function get_active_delivery_slots(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, slot_label, start_time, end_time, max_orders FROM delivery_slots WHERE is_active = 1 ORDER BY start_time');
    return $stmt->fetchAll();
}

function haversine_km(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $earthRadius = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
    return round($earthRadius * (2 * atan2(sqrt($a), sqrt(1 - $a))), 2);
}

function calculate_delivery_fee(float $distanceKm): float
{
    $fee = DELIVERY_BASE_FEE + ($distanceKm * DELIVERY_PER_KM_FEE);
    return round(max(DELIVERY_BASE_FEE, $fee), 2);
}

function get_product_rating_summary(PDO $pdo, int $productId): array
{
    $stmt = $pdo->prepare('SELECT COALESCE(AVG(rating), 0) AS avg_rating, COUNT(*) AS rating_count FROM product_reviews WHERE product_id = ?');
    $stmt->execute([$productId]);
    $row = $stmt->fetch() ?: ['avg_rating' => 0, 'rating_count' => 0];
    return [
        'avg' => round((float) $row['avg_rating'], 1),
        'count' => (int) $row['rating_count'],
    ];
}

function get_coupon_discount(PDO $pdo, string $code, float $subtotal, array $sellerIds): array
{
    $code = strtoupper(trim($code));
    if ($code === '') {
        return ['ok' => false, 'message' => 'Coupon code is empty.', 'discount' => 0.0, 'coupon' => null];
    }

    $stmt = $pdo->prepare('SELECT * FROM coupons WHERE code = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$code]);
    $coupon = $stmt->fetch();

    if (!$coupon) {
        return ['ok' => false, 'message' => 'Invalid coupon.', 'discount' => 0.0, 'coupon' => null];
    }

    $now = new DateTimeImmutable('now');
    if (!empty($coupon['starts_at']) && $now < new DateTimeImmutable($coupon['starts_at'])) {
        return ['ok' => false, 'message' => 'Coupon is not active yet.', 'discount' => 0.0, 'coupon' => null];
    }
    if (!empty($coupon['expires_at']) && $now > new DateTimeImmutable($coupon['expires_at'])) {
        return ['ok' => false, 'message' => 'Coupon has expired.', 'discount' => 0.0, 'coupon' => null];
    }

    if ((float) $coupon['min_order_amount'] > $subtotal) {
        return ['ok' => false, 'message' => 'Minimum order value not met.', 'discount' => 0.0, 'coupon' => null];
    }

    if (!empty($coupon['usage_limit']) && (int) $coupon['used_count'] >= (int) $coupon['usage_limit']) {
        return ['ok' => false, 'message' => 'Coupon usage limit reached.', 'discount' => 0.0, 'coupon' => null];
    }

    if (!empty($coupon['seller_id']) && !in_array((int) $coupon['seller_id'], $sellerIds, true)) {
        return ['ok' => false, 'message' => 'Coupon not applicable for these products.', 'discount' => 0.0, 'coupon' => null];
    }

    $discount = 0.0;
    if ($coupon['discount_type'] === 'percent') {
        $discount = $subtotal * ((float) $coupon['discount_value'] / 100);
        if (!empty($coupon['max_discount'])) {
            $discount = min($discount, (float) $coupon['max_discount']);
        }
    } else {
        $discount = (float) $coupon['discount_value'];
    }

    $discount = round(min($discount, $subtotal), 2);
    return ['ok' => true, 'message' => 'Coupon applied.', 'discount' => $discount, 'coupon' => $coupon];
}

function add_order_timeline(PDO $pdo, int $orderId, string $status, ?string $note = null): void
{
    $stmt = $pdo->prepare('INSERT INTO order_timeline (order_id, status, note) VALUES (?, ?, ?)');
    $stmt->execute([$orderId, $status, $note]);
}

function sync_order_status(PDO $pdo, int $orderId): void
{
    $stmt = $pdo->prepare('SELECT status, COUNT(*) AS total FROM order_items WHERE order_id = ? GROUP BY status');
    $stmt->execute([$orderId]);
    $rows = $stmt->fetchAll();
    if (!$rows) {
        return;
    }

    $map = [];
    $total = 0;
    foreach ($rows as $row) {
        $map[$row['status']] = (int) $row['total'];
        $total += (int) $row['total'];
    }

    $next = 'processing';
    if (($map['completed'] ?? 0) === $total) {
        $next = 'completed';
    } elseif (($map['cancelled'] ?? 0) === $total) {
        $next = 'cancelled';
    } elseif (($map['pending'] ?? 0) === $total) {
        $next = 'placed';
    }

    $update = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
    $update->execute([$next, $orderId]);
    add_order_timeline($pdo, $orderId, $next, 'Auto-synced from seller item statuses.');
}

function get_receipt_no(int $orderId): string
{
    return 'IC-' . date('Y') . '-' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT);
}

function log_notification(PDO $pdo, ?int $userId, string $channel, ?string $subject, string $message, string $status = 'queued', ?array $meta = null): void
{
    $stmt = $pdo->prepare('INSERT INTO notification_logs (user_id, channel, subject, message, status, meta_json) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $channel, $subject, $message, $status, $meta ? json_encode($meta) : null]);
}

function normalize_email_html(string $message): string
{
    return nl2br(e($message));
}

function build_email_shell(string $title, string $bodyHtml, ?string $supportLine = null): string
{
    $support = $supportLine ?? (BUSINESS_NAME . ' | ' . BUSINESS_ADDRESS);

    return '<!DOCTYPE html><html><body style="margin:0;background:#f5efe8;font-family:Segoe UI,Arial,sans-serif;color:#1d1a1f;">'
        . '<div style="max-width:680px;margin:24px auto;background:#ffffff;border-radius:20px;overflow:hidden;border:1px solid #eadfd6;">'
        . '<div style="padding:24px 28px;background:linear-gradient(135deg,#ff6a6e,#ff9a5f);color:#fff;">'
        . '<div style="font-size:13px;letter-spacing:.16em;text-transform:uppercase;opacity:.86;">' . e(APP_NAME) . '</div>'
        . '<h1 style="margin:10px 0 0;font-family:Georgia,serif;font-size:32px;line-height:1.05;">' . e($title) . '</h1>'
        . '</div>'
        . '<div style="padding:26px 28px;line-height:1.65;font-size:15px;">' . $bodyHtml . '</div>'
        . '<div style="padding:16px 28px;border-top:1px solid #f0e8e1;color:#6b6670;font-size:13px;">' . e($support) . '</div>'
        . '</div></body></html>';
}

function smtp_read_response($socket): string
{
    $response = '';
    while (!feof($socket)) {
        $line = fgets($socket, 515);
        if ($line === false) {
            break;
        }
        $response .= $line;
        if (preg_match('/^\d{3}\s/', $line) === 1) {
            break;
        }
    }
    return $response;
}

function smtp_send_command($socket, string $command, array $expectedCodes): string
{
    fwrite($socket, $command . "\r\n");
    $response = smtp_read_response($socket);
    $code = (int) substr($response, 0, 3);
    if (!in_array($code, $expectedCodes, true)) {
        throw new RuntimeException('SMTP command failed: ' . trim($response));
    }
    return $response;
}

function smtp_send_mail(string $toEmail, string $subject, string $htmlBody, string $textBody): bool
{
    if (SMTP_HOST === '' || SMTP_USER === '' || SMTP_PASS === '') {
        return false;
    }

    $transport = SMTP_PORT === 465 ? 'ssl' : 'tcp';
    $socket = @stream_socket_client(
        $transport . '://' . SMTP_HOST . ':' . SMTP_PORT,
        $errno,
        $errstr,
        20,
        STREAM_CLIENT_CONNECT
    );

    if (!$socket) {
        throw new RuntimeException('SMTP connection failed: ' . $errstr);
    }

    stream_set_timeout($socket, 20);
    $boundary = 'bnd_' . bin2hex(random_bytes(8));

    try {
        $greeting = smtp_read_response($socket);
        $greetingCode = (int) substr($greeting, 0, 3);
        if ($greetingCode !== 220) {
            throw new RuntimeException('SMTP greeting failed: ' . trim($greeting));
        }

        smtp_send_command($socket, 'EHLO localhost', [250]);

        if (SMTP_PORT !== 465 && SMTP_ENCRYPTION === 'tls') {
            smtp_send_command($socket, 'STARTTLS', [220]);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Could not enable SMTP TLS.');
            }
            smtp_send_command($socket, 'EHLO localhost', [250]);
        }

        smtp_send_command($socket, 'AUTH LOGIN', [334]);
        smtp_send_command($socket, base64_encode(SMTP_USER), [334]);
        smtp_send_command($socket, base64_encode(SMTP_PASS), [235]);
        smtp_send_command($socket, 'MAIL FROM:<' . SMTP_FROM . '>', [250]);
        smtp_send_command($socket, 'RCPT TO:<' . $toEmail . '>', [250, 251]);
        smtp_send_command($socket, 'DATA', [354]);

        $headers = [
            'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];

        $message = implode("\r\n", $headers) . "\r\n\r\n"
            . '--' . $boundary . "\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n\r\n"
            . $textBody . "\r\n\r\n"
            . '--' . $boundary . "\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n\r\n"
            . $htmlBody . "\r\n\r\n"
            . '--' . $boundary . "--\r\n.";

        smtp_send_command($socket, $message, [250]);
        smtp_send_command($socket, 'QUIT', [221]);
        fclose($socket);
        return true;
    } catch (Throwable $e) {
        fclose($socket);
        throw $e;
    }
}

function send_email_notification(PDO $pdo, int $userId, string $toEmail, string $subject, string $message, ?string $htmlMessage = null): bool
{
    $logDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }

    $line = sprintf("[%s] TO:%s SUBJECT:%s\n%s\n\n", date('c'), $toEmail, $subject, $message);
    file_put_contents($logDir . DIRECTORY_SEPARATOR . 'mail.log', $line, FILE_APPEND);

    $htmlBody = $htmlMessage ?? build_email_shell($subject, '<p>' . normalize_email_html($message) . '</p>');
    $textBody = $message;
    $status = 'logged';

    try {
        if (SMTP_HOST !== '' && SMTP_USER !== '' && SMTP_PASS !== '') {
            $sent = smtp_send_mail($toEmail, $subject, $htmlBody, $textBody);
            $status = $sent ? 'sent' : 'logged';
        } else {
            $headers = [
                'MIME-Version: 1.0',
                'Content-type: text/html; charset=UTF-8',
                'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM . '>',
            ];
            if (@mail($toEmail, $subject, $htmlBody, implode("\r\n", $headers))) {
                $status = 'sent';
            }
        }
    } catch (Throwable $e) {
        $status = 'failed';
        $line = sprintf("[%s] EMAIL ERROR: %s\n\n", date('c'), $e->getMessage());
        file_put_contents($logDir . DIRECTORY_SEPARATOR . 'mail.log', $line, FILE_APPEND);
    }

    log_notification($pdo, $userId, 'email', $subject, $message, $status);
    return $status === 'sent' || $status === 'logged';
}

function send_whatsapp_notification(PDO $pdo, ?int $userId, string $toNumber, string $message): bool
{
    $logDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }

    $line = sprintf("[%s] TO:%s\n%s\n\n", date('c'), $toNumber, $message);
    file_put_contents($logDir . DIRECTORY_SEPARATOR . 'whatsapp.log', $line, FILE_APPEND);

    log_notification($pdo, $userId, 'whatsapp', null, $message, 'sent');
    return true;
}

function is_razorpay_configured(): bool
{
    return RAZORPAY_KEY_ID !== '' && RAZORPAY_KEY_SECRET !== '';
}

function create_razorpay_order(float $amount, string $receipt): ?array
{
    if (!is_razorpay_configured()) {
        return null;
    }

    $payload = json_encode([
        'amount' => (int) round($amount * 100),
        'currency' => 'INR',
        'receipt' => $receipt,
        'payment_capture' => 1,
    ]);

    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_USERPWD => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_TIMEOUT => 25,
    ]);

    $response = curl_exec($ch);
    $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($statusCode < 200 || $statusCode >= 300 || !$response) {
        return null;
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : null;
}

function verify_razorpay_signature(string $orderId, string $paymentId, string $signature): bool
{
    if (!is_razorpay_configured()) {
        return false;
    }

    $payload = $orderId . '|' . $paymentId;
    $generated = hash_hmac('sha256', $payload, RAZORPAY_KEY_SECRET);
    return hash_equals($generated, $signature);
}

function get_upi_payment_uri(float $amount, string $reference, ?string $note = null): ?string
{
    if (UPI_ID === '') {
        return null;
    }

    $query = http_build_query([
        'pa' => UPI_ID,
        'pn' => UPI_NAME,
        'am' => number_format($amount, 2, '.', ''),
        'cu' => 'INR',
        'tn' => $note ?? ('Order ' . $reference),
        'tr' => $reference,
    ]);

    return 'upi://pay?' . $query;
}

function get_upi_qr_image_url(string $upiUri): string
{
    return 'https://api.qrserver.com/v1/create-qr-code/?size=320x320&data=' . rawurlencode($upiUri);
}

function build_receipt_email_html(PDO $pdo, int $orderId, array $user, string $heading, string $intro): string
{
    $orderStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
    $orderStmt->execute([$orderId, (int) $user['id']]);
    $order = $orderStmt->fetch();
    if (!$order) {
        return build_email_shell($heading, '<p>' . e($intro) . '</p>');
    }

    $itemStmt = $pdo->prepare('SELECT oi.quantity, oi.price, p.name AS product_name
                               FROM order_items oi
                               INNER JOIN products p ON p.id = oi.product_id
                               WHERE oi.order_id = ?');
    $itemStmt->execute([$orderId]);
    $items = $itemStmt->fetchAll();

    $rows = '';
    foreach ($items as $item) {
        $rows .= '<tr>'
            . '<td style="padding:10px 0;border-bottom:1px solid #f0e8e1;">' . e((string) $item['product_name']) . '</td>'
            . '<td style="padding:10px 0;border-bottom:1px solid #f0e8e1;text-align:center;">' . (int) $item['quantity'] . '</td>'
            . '<td style="padding:10px 0;border-bottom:1px solid #f0e8e1;text-align:right;">' . e(format_money((float) $item['price'])) . '</td>'
            . '</tr>';
    }

    $receiptLink = APP_URL . '/receipt.php?order_id=' . $orderId;
    $ordersLink = APP_URL . '/orders.php';
    $body = '<p>' . e($intro) . '</p>'
        . '<div style="margin:18px 0;padding:16px;border-radius:16px;background:#faf5f0;border:1px solid #f0e8e1;">'
        . '<div><strong>Receipt No:</strong> ' . e(get_receipt_no($orderId)) . '</div>'
        . '<div><strong>Order ID:</strong> #' . $orderId . '</div>'
        . '<div><strong>Payment Status:</strong> ' . e(strtoupper((string) $order['payment_status'])) . '</div>'
        . '<div><strong>Payment Method:</strong> ' . e(payment_method_label((string) $order['payment_method'])) . '</div>'
        . '<div><strong>Total:</strong> ' . e(format_money((float) $order['total_amount'])) . '</div>'
        . '</div>'
        . '<table style="width:100%;border-collapse:collapse;"><thead><tr>'
        . '<th style="text-align:left;padding-bottom:8px;">Item</th>'
        . '<th style="text-align:center;padding-bottom:8px;">Qty</th>'
        . '<th style="text-align:right;padding-bottom:8px;">Price</th>'
        . '</tr></thead><tbody>' . $rows . '</tbody></table>'
        . '<p style="margin-top:18px;">'
        . '<a href="' . e($receiptLink) . '" style="display:inline-block;padding:12px 18px;border-radius:999px;background:#ff6a6e;color:#fff;text-decoration:none;font-weight:700;margin-right:10px;">Open E-Receipt</a>'
        . '<a href="' . e($ordersLink) . '" style="display:inline-block;padding:12px 18px;border-radius:999px;background:#171d2a;color:#fff;text-decoration:none;font-weight:700;">Track Your Order</a>'
        . '</p>';

    return build_email_shell($heading, $body);
}

function handle_product_image_upload(string $fieldName = 'product_image'): ?string
{
    if (!isset($_FILES[$fieldName]) || !is_array($_FILES[$fieldName])) {
        return null;
    }

    $file = $_FILES[$fieldName];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed. Please try again.');
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > 4 * 1024 * 1024) {
        throw new RuntimeException('Image size must be between 1 byte and 4 MB.');
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        throw new RuntimeException('Invalid uploaded image.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? (string) finfo_file($finfo, $tmpPath) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Only JPG, PNG, and WEBP images are allowed.');
    }

    $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
        throw new RuntimeException('Could not create upload directory.');
    }

    $filename = 'product_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $allowed[$mime];
    $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmpPath, $targetPath)) {
        throw new RuntimeException('Could not save uploaded image.');
    }

    return '/icecream/uploads/' . $filename;
}

function delete_local_product_image(?string $imagePath): void
{
    if (!$imagePath || strpos($imagePath, '/icecream/uploads/') !== 0) {
        return;
    }
    $filename = basename($imagePath);
    if ($filename === '' || $filename === '.' || $filename === '..') {
        return;
    }
    $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $filename;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}
