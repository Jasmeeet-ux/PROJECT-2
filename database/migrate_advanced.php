<?php
declare(strict_types=1);

require __DIR__ . '/../config/db.php';

$pdo = db();

function exec_sql(PDO $pdo, string $sql): void
{
    try {
        $pdo->exec($sql);
    } catch (Throwable $e) {
        // Ignore duplicate/exists type errors to keep migration idempotent.
        $msg = $e->getMessage();
        if (
            stripos($msg, 'Duplicate column name') !== false ||
            stripos($msg, 'already exists') !== false ||
            stripos($msg, 'Duplicate key name') !== false
        ) {
            return;
        }
        throw $e;
    }
}

$queries = [
    "ALTER TABLE users MODIFY role ENUM('user','seller','admin') NOT NULL DEFAULT 'user'",
    "ALTER TABLE users ADD COLUMN blocked TINYINT(1) NOT NULL DEFAULT 0",
    "ALTER TABLE users ADD COLUMN phone VARCHAR(30) NULL",
    "ALTER TABLE products ADD COLUMN is_approved TINYINT(1) NOT NULL DEFAULT 1",

    "ALTER TABLE orders ADD COLUMN subtotal DECIMAL(10,2) NULL",
    "ALTER TABLE orders ADD COLUMN discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0",
    "ALTER TABLE orders ADD COLUMN delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0",
    "ALTER TABLE orders ADD COLUMN coupon_code VARCHAR(64) NULL",
    "ALTER TABLE orders ADD COLUMN payment_method ENUM('cod','razorpay','stripe') NOT NULL DEFAULT 'cod'",
    "ALTER TABLE orders ADD COLUMN payment_status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending'",
    "ALTER TABLE orders ADD COLUMN payment_reference VARCHAR(128) NULL",
    "ALTER TABLE orders ADD COLUMN delivery_address TEXT NULL",
    "ALTER TABLE orders ADD COLUMN delivery_city VARCHAR(120) NULL",
    "ALTER TABLE orders ADD COLUMN delivery_pincode VARCHAR(20) NULL",
    "ALTER TABLE orders ADD COLUMN delivery_slot_label VARCHAR(80) NULL",
    "ALTER TABLE orders ADD COLUMN distance_km DECIMAL(8,2) NOT NULL DEFAULT 0",

    "CREATE TABLE IF NOT EXISTS product_reviews (
      id INT AUTO_INCREMENT PRIMARY KEY,
      product_id INT NOT NULL,
      user_id INT NOT NULL,
      rating TINYINT NOT NULL,
      review_title VARCHAR(140) NULL,
      review_body TEXT NULL,
      verified_purchase TINYINT(1) NOT NULL DEFAULT 0,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uniq_user_product_review (user_id, product_id),
      CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
      CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB",

    "CREATE TABLE IF NOT EXISTS coupons (
      id INT AUTO_INCREMENT PRIMARY KEY,
      code VARCHAR(40) NOT NULL UNIQUE,
      discount_type ENUM('percent','flat') NOT NULL,
      discount_value DECIMAL(10,2) NOT NULL,
      min_order_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
      max_discount DECIMAL(10,2) NULL,
      seller_id INT NULL,
      starts_at DATETIME NULL,
      expires_at DATETIME NULL,
      usage_limit INT NULL,
      used_count INT NOT NULL DEFAULT 0,
      is_active TINYINT(1) NOT NULL DEFAULT 1,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      CONSTRAINT fk_coupons_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB",

    "CREATE TABLE IF NOT EXISTS coupon_redemptions (
      id INT AUTO_INCREMENT PRIMARY KEY,
      coupon_id INT NOT NULL,
      order_id INT NOT NULL,
      user_id INT NOT NULL,
      discount_amount DECIMAL(10,2) NOT NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      CONSTRAINT fk_coupon_redemption_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE,
      CONSTRAINT fk_coupon_redemption_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
      CONSTRAINT fk_coupon_redemption_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB",

    "CREATE TABLE IF NOT EXISTS delivery_slots (
      id INT AUTO_INCREMENT PRIMARY KEY,
      slot_label VARCHAR(80) NOT NULL,
      start_time TIME NOT NULL,
      end_time TIME NOT NULL,
      max_orders INT NOT NULL DEFAULT 80,
      is_active TINYINT(1) NOT NULL DEFAULT 1,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB",

    "CREATE TABLE IF NOT EXISTS payments (
      id INT AUTO_INCREMENT PRIMARY KEY,
      order_id INT NOT NULL,
      user_id INT NOT NULL,
      provider ENUM('razorpay','stripe','cod') NOT NULL,
      provider_order_id VARCHAR(128) NULL,
      provider_payment_id VARCHAR(128) NULL,
      provider_signature VARCHAR(255) NULL,
      amount DECIMAL(10,2) NOT NULL,
      currency VARCHAR(10) NOT NULL DEFAULT 'INR',
      status ENUM('created','paid','failed','refunded') NOT NULL DEFAULT 'created',
      payload_json JSON NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
      CONSTRAINT fk_payments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB",

    "CREATE TABLE IF NOT EXISTS order_timeline (
      id INT AUTO_INCREMENT PRIMARY KEY,
      order_id INT NOT NULL,
      status VARCHAR(40) NOT NULL,
      note VARCHAR(255) NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      CONSTRAINT fk_timeline_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
    ) ENGINE=InnoDB",

    "CREATE TABLE IF NOT EXISTS user_push_subscriptions (
      id INT AUTO_INCREMENT PRIMARY KEY,
      user_id INT NOT NULL,
      endpoint TEXT NOT NULL,
      p256dh VARCHAR(255) NOT NULL,
      auth_secret VARCHAR(255) NOT NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uniq_user_endpoint (user_id, endpoint(255)),
      CONSTRAINT fk_push_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB",

    "CREATE TABLE IF NOT EXISTS notification_logs (
      id INT AUTO_INCREMENT PRIMARY KEY,
      user_id INT NULL,
      channel ENUM('email','whatsapp','push') NOT NULL,
      subject VARCHAR(190) NULL,
      message TEXT NOT NULL,
      status ENUM('queued','sent','failed') NOT NULL DEFAULT 'queued',
      meta_json JSON NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      sent_at DATETIME NULL,
      CONSTRAINT fk_notification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB",
];

foreach ($queries as $sql) {
    exec_sql($pdo, $sql);
}

$seedStatements = [
    "INSERT INTO delivery_slots (slot_label, start_time, end_time, max_orders, is_active)
     SELECT * FROM (SELECT '10 AM - 12 PM', '10:00:00', '12:00:00', 80, 1) AS x
     WHERE NOT EXISTS (SELECT 1 FROM delivery_slots WHERE slot_label = '10 AM - 12 PM')",

    "INSERT INTO delivery_slots (slot_label, start_time, end_time, max_orders, is_active)
     SELECT * FROM (SELECT '12 PM - 2 PM', '12:00:00', '14:00:00', 80, 1) AS x
     WHERE NOT EXISTS (SELECT 1 FROM delivery_slots WHERE slot_label = '12 PM - 2 PM')",

    "INSERT INTO delivery_slots (slot_label, start_time, end_time, max_orders, is_active)
     SELECT * FROM (SELECT '4 PM - 6 PM', '16:00:00', '18:00:00', 80, 1) AS x
     WHERE NOT EXISTS (SELECT 1 FROM delivery_slots WHERE slot_label = '4 PM - 6 PM')",

    "INSERT INTO delivery_slots (slot_label, start_time, end_time, max_orders, is_active)
     SELECT * FROM (SELECT '7 PM - 9 PM', '19:00:00', '21:00:00', 80, 1) AS x
     WHERE NOT EXISTS (SELECT 1 FROM delivery_slots WHERE slot_label = '7 PM - 9 PM')",

    "INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, max_discount, starts_at, expires_at, is_active)
     SELECT * FROM (SELECT 'FIRST10', 'percent', 10, 20, 12, NOW(), DATE_ADD(NOW(), INTERVAL 180 DAY), 1) AS x
     WHERE NOT EXISTS (SELECT 1 FROM coupons WHERE code='FIRST10')",

    "INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, max_discount, starts_at, expires_at, is_active)
     SELECT * FROM (SELECT 'SWEET50', 'flat', 50, 250, NULL, NOW(), DATE_ADD(NOW(), INTERVAL 180 DAY), 1) AS x
     WHERE NOT EXISTS (SELECT 1 FROM coupons WHERE code='SWEET50')",

    "INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, max_discount, starts_at, expires_at, is_active)
     SELECT * FROM (SELECT 'FESTIVE20', 'percent', 20, 300, 120, NOW(), DATE_ADD(NOW(), INTERVAL 120 DAY), 1) AS x
     WHERE NOT EXISTS (SELECT 1 FROM coupons WHERE code='FESTIVE20')",
];

foreach ($seedStatements as $sql) {
    exec_sql($pdo, $sql);
}

$adminExists = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
if ($adminExists === 0) {
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, blocked) VALUES (?, ?, ?, 'admin', 0)");
    $stmt->execute(['Admin User', 'admin@icecream.local', password_hash('admin123', PASSWORD_DEFAULT)]);
}

echo "Advanced migration complete.\n";
