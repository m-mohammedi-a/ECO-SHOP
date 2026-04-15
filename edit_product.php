<?php
// edit_product.php (user-level editor)
require_once 'includes/config.php';
require_once 'includes/Security.php';
require_once 'includes/Database.php';

Security::requireLogin();
$db = Database::getInstance()->getConnection();
$user_id = $_SESSION['user_id'];

$id = $_GET['id'] ?? null;
$product = null;
$product_images = [];

if ($id) {
    // Ensure ownership or admin
    $stmt = $db->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) {
        header('Location: my_products.php');
        exit;
    }
    if ($product['owner_id'] != $user_id && $_SESSION['user_role'] !== 'admin') {
        header('HTTP/1.0 403 Forbidden');
        echo 'Access Denied.';
        exit;
    }

    $stmt_img = $db->prepare('SELECT * FROM product_images WHERE product_id = ?');
    $stmt_img->execute([$id]);
    $product_images = $stmt_img->fetchAll();
}

$categories = $db->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = Security::sanitize($_POST['name']);
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $category_id = $_POST['category_id'] ?: null;
    $description = Security::sanitize($_POST['description']);

    if ($id) {
        $stmt = $db->prepare('UPDATE products SET name=?, price=?, stock=?, category_id=?, description=? WHERE id=?');
        $stmt->execute([$name, $price, $stock, $category_id, $description, $id]);
        $product_id = $id;
    } else {
        $stmt = $db->prepare('INSERT INTO products (name, price, stock, category_id, description, owner_id) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$name, $price, $stock, $category_id, $description, $user_id]);
        $product_id = $db->lastInsertId();
    }

    // Handle images
    $upload_dir = 'uploads/products/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
    $main_image_set = ($product && !empty($product['image']));
    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        $file_count = count($_FILES['images']['name']);
        for ($i = 0; $i < $file_count; $i++) {
            $tmp = $_FILES['images']['tmp_name'][$i];
            $fname = $_FILES['images']['name'][$i];
            if ($tmp) {
                $ext = pathinfo($fname, PATHINFO_EXTENSION);
                $uniq = uniqid('prod_') . '.' . $ext;
                $target = $upload_dir . $uniq;
                if (move_uploaded_file($tmp, $target)) {
                    $rel = 'uploads/products/' . $uniq;
                    if (!$main_image_set) {
                        $stmt_main = $db->prepare('UPDATE products SET image = ? WHERE id = ?');
                        $stmt_main->execute([$rel, $product_id]);
                        $main_image_set = true;
                    }
                    $stmt_g = $db->prepare('INSERT INTO product_images (product_id, image_path) VALUES (?, ?)');
                    $stmt_g->execute([$product_id, $rel]);
                }
            }
        }
    }

    header('Location: my_products.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $id ? 'Edit' : 'Add'; ?> Product</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div style="max-width:600px; margin:2rem auto;">
        <h1><?php echo $id ? 'Edit Product' : 'Add New Product'; ?></h1>
        <div class="card">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="name" class="form-control" required value="<?php echo htmlspecialchars($product['name'] ?? ''); ?>">
                </div>
                <div style="display:flex; gap:1rem;">
                    <div class="form-group" style="flex:1;">
                        <label>Price ($)</label>
                        <input type="number" step="0.01" name="price" class="form-control" required value="<?php echo $product['price'] ?? ''; ?>">
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label>Stock</label>
                        <input type="number" name="stock" class="form-control" required value="<?php echo $product['stock'] ?? '0'; ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" class="form-control">
                        <option value="">No Category</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo ($product['category_id'] ?? '') == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Upload Images</label>
                    <input type="file" name="images[]" multiple accept="image/*" class="form-control">
                </div>
                <?php if ($product_images): ?>
                    <div class="form-group">
                        <label>Current Images</label>
                        <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                            <?php foreach ($product_images as $img): ?>
                                <img src="<?php echo '../' . htmlspecialchars($img['image_path']); ?>" style="width:80px; height:80px; object-fit:cover; border-radius:6px;">
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                </div>
                <button class="btn btn-primary" type="submit" style="width:100%;"><?php echo $id ? 'Save' : 'Create'; ?></button>
                <a href="my_products.php" class="btn btn-secondary mt-1" style="display:block; text-align:center;">Cancel</a>
            </form>
        </div>
    </div>
</body>

</html>