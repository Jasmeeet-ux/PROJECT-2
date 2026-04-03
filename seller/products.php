<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_role('seller');

$sellerId = (int) $user['id'];
$categories = all_categories($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $productId = (int) ($_POST['product_id'] ?? 0);

    if ($action === 'save') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);
        $inventory = max(0, (int) ($_POST['inventory'] ?? 0));
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $imageUrl = trim($_POST['image'] ?? '');

        if ($name === '' || $price <= 0) {
            set_flash('error', 'Product name and valid price are required.');
            redirect('/icecream/seller/products.php');
        }

        if ($productId > 0) {
            $existingStmt = $pdo->prepare('SELECT image FROM products WHERE id = ? AND seller_id = ? LIMIT 1');
            $existingStmt->execute([$productId, $sellerId]);
            $existingProduct = $existingStmt->fetch();

            if (!$existingProduct) {
                set_flash('error', 'Product not found.');
                redirect('/icecream/seller/products.php');
            }

            $existingImage = $existingProduct['image'] ?: null;
            $finalImage = $existingImage;

            if (!empty($_POST['remove_image'])) {
                delete_local_product_image($existingImage);
                $finalImage = null;
            } elseif ($imageUrl !== '') {
                if ($existingImage !== $imageUrl) {
                    delete_local_product_image($existingImage);
                }
                $finalImage = $imageUrl;
            }

            try {
                $uploadedImage = handle_product_image_upload('product_image');
                if ($uploadedImage !== null) {
                    delete_local_product_image($existingImage);
                    $finalImage = $uploadedImage;
                }
            } catch (RuntimeException $e) {
                set_flash('error', $e->getMessage());
                redirect('/icecream/seller/products.php?edit=' . $productId);
            }

            $stmt = $pdo->prepare('UPDATE products
                                  SET name = ?, description = ?, price = ?, inventory = ?, category_id = ?, image = ?
                                  WHERE id = ? AND seller_id = ?');
            $stmt->execute([$name, $description, $price, $inventory, $categoryId ?: null, $finalImage, $productId, $sellerId]);
            set_flash('success', 'Product updated.');
        } else {
            $finalImage = $imageUrl !== '' ? $imageUrl : null;
            try {
                $uploadedImage = handle_product_image_upload('product_image');
                if ($uploadedImage !== null) {
                    $finalImage = $uploadedImage;
                }
            } catch (RuntimeException $e) {
                set_flash('error', $e->getMessage());
                redirect('/icecream/seller/products.php');
            }

            $stmt = $pdo->prepare('INSERT INTO products (seller_id, category_id, name, description, price, image, inventory)
                                  VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$sellerId, $categoryId ?: null, $name, $description, $price, $finalImage, $inventory]);
            set_flash('success', 'Product created successfully.');
        }

        redirect('/icecream/seller/products.php');
    }
}

$editProduct = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    if ($editId > 0) {
        $editStmt = $pdo->prepare('SELECT * FROM products WHERE id = ? AND seller_id = ? LIMIT 1');
        $editStmt->execute([$editId, $sellerId]);
        $editProduct = $editStmt->fetch() ?: null;
    }
}

$listStmt = $pdo->prepare('SELECT p.*, c.name AS category_name
                          FROM products p
                          LEFT JOIN categories c ON c.id = p.category_id
                          WHERE p.seller_id = ?
                          ORDER BY p.created_at DESC');
$listStmt->execute([$sellerId]);
$products = $listStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<section class="panel">
  <h2><?= $editProduct ? 'Edit Product' : 'Add New Product' ?></h2>
  <form method="POST" enctype="multipart/form-data" class="form-grid">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="product_id" value="<?= (int) ($editProduct['id'] ?? 0) ?>">

    <div>
      <label>Product name</label>
      <input type="text" name="name" required value="<?= e($editProduct['name'] ?? '') ?>">
    </div>

    <div>
      <label>Category</label>
      <select name="category_id">
        <option value="0">Uncategorized</option>
        <?php foreach ($categories as $category): ?>
          <option value="<?= (int) $category['id'] ?>" <?= ((int) ($editProduct['category_id'] ?? 0) === (int) $category['id']) ? 'selected' : '' ?>>
            <?= e($category['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label>Price</label>
      <input type="number" step="0.01" min="0.01" name="price" required value="<?= e((string) ($editProduct['price'] ?? '')) ?>">
    </div>

    <div>
      <label>Inventory</label>
      <input type="number" min="0" name="inventory" required value="<?= e((string) ($editProduct['inventory'] ?? 0)) ?>">
    </div>

    <div class="full">
      <label>Image URL (optional)</label>
      <input type="url" name="image" placeholder="https://..." value="<?= e($editProduct['image'] ?? '') ?>">
    </div>

    <div class="full">
      <label>Upload Image (JPG/PNG/WEBP, max 4MB)</label>
      <input type="file" name="product_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
      <?php if (!empty($editProduct['image'])): ?>
        <div class="meta" style="margin-top:0.35rem;">Current image:</div>
        <img src="<?= e($editProduct['image']) ?>" alt="Current product image" style="width:130px;height:92px;object-fit:cover;border-radius:10px;border:1px solid #f0d9d0;margin-top:0.35rem;">
        <label style="display:block;margin-top:0.5rem;">
          <input type="checkbox" name="remove_image" value="1">
          Remove current image
        </label>
      <?php endif; ?>
    </div>

    <div class="full">
      <label>Description</label>
      <textarea name="description" rows="4" placeholder="Describe your flavor, ingredients, toppings...\n"><?= e($editProduct['description'] ?? '') ?></textarea>
    </div>

    <div class="full row">
      <button type="submit"><?= $editProduct ? 'Update Product' : 'Create Product' ?></button>
      <?php if ($editProduct): ?>
        <a href="/icecream/seller/products.php" class="btn btn-muted">Cancel Edit</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<section class="panel table-wrap">
  <h3>Your Listings</h3>
  <table>
    <thead>
      <tr>
        <th>Product</th>
        <th>Category</th>
        <th>Price</th>
        <th>Stock</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($products as $product): ?>
        <tr>
          <td><?= e($product['name']) ?></td>
          <td><?= e($product['category_name'] ?? 'Uncategorized') ?></td>
          <td><?= format_money((float) $product['price']) ?></td>
          <td><?= (int) $product['inventory'] ?></td>
          <td class="row" style="justify-content:flex-start;">
            <a class="btn btn-muted" href="/icecream/seller/products.php?edit=<?= (int) $product['id'] ?>">Edit</a>
            <form method="POST" action="/icecream/actions/delete_product.php" class="inline-form">
              <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
              <button type="submit" class="btn btn-danger" data-confirm="Delete this product listing?">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
