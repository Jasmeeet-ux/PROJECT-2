<?php
declare(strict_types=1);

require __DIR__ . '/../config/db.php';

$pdo = db();

$pdo->exec("INSERT IGNORE INTO categories (id, name) VALUES
  (1, 'Classic Ice Cream'),
  (2, 'Sundae'),
  (3, 'Milkshake'),
  (4, 'Gelato'),
  (5, 'Toppings')");

$requiredSellers = 6;
$sellerIds = $pdo->query("SELECT id FROM users WHERE role='seller' ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);

for ($i = count($sellerIds) + 1; $i <= $requiredSellers; $i++) {
    $name = "Seller $i";
    $email = "seller$i@icecream.local";
    $password = password_hash('seller123', PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'seller')");
    $stmt->execute([$name, $email, $password]);
    $sellerIds[] = (int) $pdo->lastInsertId();
}

$buyerCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
if ($buyerCount === 0) {
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'user')");
    $stmt->execute(['Demo Buyer', 'buyer@icecream.local', password_hash('buyer123', PASSWORD_DEFAULT)]);
}

$productCount = (int) $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$target = 240;
$toCreate = max(0, $target - $productCount);

if ($toCreate === 0) {
    echo "Catalog already has {$productCount} products. No new products added.\n";
    exit(0);
}

$adjectives = ['Arctic', 'Creamy', 'Velvet', 'Golden', 'Royal', 'Dreamy', 'Chilled', 'Silky', 'Blissful', 'Lush', 'Cloud', 'Frosted', 'Honeyed', 'Candy', 'Classic', 'Midnight', 'Berry', 'Tropical', 'Toffee', 'Nutty', 'Fresh', 'Signature', 'Coastal', 'Sunset', 'Moonlight'];
$flavors = ['Vanilla', 'Chocolate', 'Strawberry', 'Mango', 'Pistachio', 'Hazelnut', 'Salted Caramel', 'Blueberry', 'Coffee', 'Mint', 'Cookie Crunch', 'Butterscotch', 'Coconut', 'Rose', 'Banana', 'Peanut Butter', 'Blackcurrant', 'Litchi', 'Orange', 'Matcha'];
$styles = ['Scoop', 'Sundae', 'Milkshake', 'Swirl', 'Gelato Cup', 'Float', 'Blast', 'Crunch Cup', 'Delight', 'Fusion', 'Parfait', 'Chill Shake'];
$descBits = [
    'handcrafted in small batches',
    'finished with rich toppings',
    'balanced sweetness and creamy texture',
    'inspired by artisan dessert bars',
    'made for premium dessert lovers',
    'perfect for summer evenings',
    'served best when extra chilled',
    'fan favorite in our seasonal menu'
];

$insert = $pdo->prepare("INSERT INTO products (seller_id, category_id, name, description, price, image, inventory)
                         VALUES (?, ?, ?, ?, ?, ?, ?)");

for ($i = 1; $i <= $toCreate; $i++) {
    $adj = $adjectives[array_rand($adjectives)];
    $flv = $flavors[array_rand($flavors)];
    $sty = $styles[array_rand($styles)];

    $name = sprintf('%s %s %s %03d', $adj, $flv, $sty, $productCount + $i);

    $desc = ucfirst($flv) . ' profile, ' . $descBits[array_rand($descBits)] . '. '
          . 'Texture-forward dessert item for fast delivery and repeat purchase.';

    $price = mt_rand(349, 1499) / 100;
    $inventory = mt_rand(10, 140);
    $categoryId = mt_rand(1, 5);
    $sellerId = (int) $sellerIds[array_rand($sellerIds)];
    $imgNo = mt_rand(1, 100);
    $image = '/icecream/assets/images/products/product-' . str_pad((string) $imgNo, 2, '0', STR_PAD_LEFT) . '.jpg';

    $insert->execute([$sellerId, $categoryId, $name, $desc, $price, $image, $inventory]);
}

$newCount = (int) $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$sellers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='seller'")->fetchColumn();
$buyers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();

echo "Seed completed. sellers={$sellers} buyers={$buyers} products={$newCount}\n";
