<?php
// add_product.php - allow regular users to add their own products with phone, sell location and specs
require_once 'includes/config.php';
require_once 'includes/Security.php';
require_once 'includes/Database.php';

Security::requireLogin();
$db = Database::getInstance()->getConnection();

// Ensure products table has seller_phone, sell_location, specs columns (add if missing)
try {
    $colStmt = $db->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products'");
    $colStmt->execute();
    $colNames = $colStmt->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('seller_phone', $colNames)) {
        $db->exec("ALTER TABLE products ADD COLUMN seller_phone VARCHAR(50) DEFAULT NULL");
    }
    if (!in_array('sell_location', $colNames)) {
        $db->exec("ALTER TABLE products ADD COLUMN sell_location VARCHAR(255) DEFAULT NULL");
    }
    if (!in_array('specs', $colNames)) {
        $db->exec("ALTER TABLE products ADD COLUMN specs TEXT DEFAULT NULL");
    }
} catch (Exception $e) {
    // do not block page if ALTER fails
}

$categories = $db->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = Security::sanitize($_POST['name']);
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $category_id = $_POST['category_id'] ?: null;
    $description = Security::sanitize($_POST['description']);
    $seller_phone = Security::sanitize($_POST['seller_phone'] ?? null);
    $sell_location = Security::sanitize($_POST['sell_location'] ?? null);
    $specs = Security::sanitize($_POST['specs'] ?? null);

    // Insert product with owner_id = current user
    $stmt = $db->prepare("INSERT INTO products (name, price, stock, category_id, description, owner_id, seller_phone, sell_location, specs) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $price, $stock, $category_id, $description, $_SESSION['user_id'], $seller_phone, $sell_location, $specs]);
    $product_id = $db->lastInsertId();

    // Handle image uploads
    $upload_dir = 'uploads/products/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
    $main_image_set = false;
    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        $file_count = count($_FILES['images']['name']);
        for ($i = 0; $i < $file_count; $i++) {
            $tmp_name = $_FILES['images']['tmp_name'][$i];
            $file_name = $_FILES['images']['name'][$i];
            if ($tmp_name) {
                $ext = pathinfo($file_name, PATHINFO_EXTENSION);
                $unique_name = uniqid('prod_') . '.' . $ext;
                $target_path = $upload_dir . $unique_name;
                if (move_uploaded_file($tmp_name, $target_path)) {
                    $relative_path = 'uploads/products/' . $unique_name;
                    if (!$main_image_set) {
                        $stmt_main = $db->prepare("UPDATE products SET image = ? WHERE id = ?");
                        $stmt_main->execute([$relative_path, $product_id]);
                        $main_image_set = true;
                    }
                    $stmt_gal = $db->prepare("INSERT INTO product_images (product_id, image_path) VALUES (?, ?)");
                    $stmt_gal->execute([$product_id, $relative_path]);
                }
            }
        }
    }

    header('Location: product.php?id=' . $product_id);
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Add Product | E-CO</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .container {
            max-width: 800px;
            margin: 2rem auto;
        }
    </style>
</head>

<body>
    <nav>
        <div class="nav-container">
            <a href="index.php" class="logo">E-CO Shop</a>
            <div class="nav-links">
                <a href="products.php">Products</a>
                <a href="cart.php">Cart</a>
                <a href="profile.php">Profile</a>
            </div>
        </div>
    </nav>
    <main class="container">
        <h1 class="mb-2">Add Your Product</h1>
        <div class="card">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div style="display:flex; gap:1rem;">
                    <div class="form-group" style="flex:1;"><label>Price ($)</label><input type="number" step="0.01" name="price" class="form-control" required></div>
                    <div class="form-group" style="flex:1;"><label>Stock</label><input type="number" name="stock" class="form-control" value="0" required></div>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" class="form-control">
                        <option value="">No Category</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Upload Images</label>
                    <input type="file" name="images[]" class="form-control" multiple accept="image/*">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="4"></textarea>
                </div>
                <div class="form-group">
                    <label>Seller Phone</label>
                    <input type="text" name="seller_phone" class="form-control">
                </div>
                <div class="form-group">
                    <label>Sell Location</label>
                    <input type="text" name="sell_location" class="form-control">
                </div>
                <div class="form-group">
                    <label>Specifications (one per line)</label>
                    <textarea name="specs" class="form-control" rows="4" placeholder="e.g. 16GB RAM\n512GB SSD\nIntel i7"></textarea>
                </div>
                <button class="btn btn-primary" type="submit">Publish Product</button>
            </form>
        </div>
    </main>
</body>

</html>
<?php
// add_product.php
require_once 'includes/config.php';
require_once 'includes/Security.php';
require_once 'includes/Database.php';

Security::requireLogin();
$db = Database::getInstance()->getConnection();

$categories = $db->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

// Get current user's default seller location to prefill the form
$stmt_user_loc = $db->prepare("SELECT seller_location FROM users WHERE id = ?");
$stmt_user_loc->execute([$_SESSION['user_id']]);
$default_seller_location = $stmt_user_loc->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = Security::sanitize($_POST['name']);
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $category_id = $_POST['category_id'] ?: null;
    $description = Security::sanitize($_POST['description']);
    $owner_id = $_SESSION['user_id'];
    $seller_location = Security::sanitize($_POST['seller_location'] ?? '');

    // Save product (try to set owner_id if DB supports it)
    try {
        $stmt = $db->prepare("INSERT INTO products (name, price, stock, category_id, description, owner_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $price, $stock, $category_id, $description, $owner_id]);
        $product_id = $db->lastInsertId();
    } catch (\PDOException $e) {
        // Fallback if `owner_id` column doesn't exist (older DB). Retry without owner_id.
        $stmt = $db->prepare("INSERT INTO products (name, price, stock, category_id, description) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $price, $stock, $category_id, $description]);
        $product_id = $db->lastInsertId();
    }

    // Handle Image Uploads
    $upload_dir = 'uploads/products/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $main_image_set = false;
    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        $file_count = count($_FILES['images']['name']);

        for ($i = 0; $i < $file_count; $i++) {
            $tmp_name = $_FILES['images']['tmp_name'][$i];
            $file_name = $_FILES['images']['name'][$i];

            if ($tmp_name) {
                $ext = pathinfo($file_name, PATHINFO_EXTENSION);
                $unique_name = uniqid('prod_') . '.' . $ext;
                $target_path = $upload_dir . $unique_name;

                if (move_uploaded_file($tmp_name, $target_path)) {
                    $relative_path = 'uploads/products/' . $unique_name;

                    if (!$main_image_set) {
                        $stmt_main = $db->prepare("UPDATE products SET image = ? WHERE id = ?");
                        $stmt_main->execute([$relative_path, $product_id]);
                        $main_image_set = true;
                    }

                    $stmt_gal = $db->prepare("INSERT INTO product_images (product_id, image_path) VALUES (?, ?)");
                    $stmt_gal->execute([$product_id, $relative_path]);
                }
            }
        }
    }

    // If seller provided/changed their default location on this form, save it to their profile
    if (!empty($seller_location)) {
        try {
            $stmt_loc = $db->prepare("UPDATE users SET seller_location = ? WHERE id = ?");
            $stmt_loc->execute([$seller_location, $owner_id]);
        } catch (\PDOException $e) {
            // non-fatal: ignore if column missing or update fails
        }
    }

    header("Location: products.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <div style="max-width: 600px; margin: 2rem auto;">
        <h1 class="mb-2">Add New Product</h1>
        <div class="card">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div style="display: flex; gap: 1rem;">
                    <div class="form-group" style="flex: 1;">
                        <label>Price ($)</label>
                        <input type="number" step="0.01" name="price" class="form-control" required>
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label>Stock Quantity</label>
                        <input type="number" name="stock" class="form-control" required value="0">
                    </div>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" class="form-control">
                        <option value="">No Category</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Upload Images (You can select multiple images)</label>
                    <input type="file" name="images[]" class="form-control" multiple accept="image/*" style="padding: 0.5rem; background: rgba(0,0,0,0.1);">
                </div>

                <div class="form-group">
                    <label>Default Seller Location (saved to your profile)</label>
                    <input type="text" name="seller_location" class="form-control" placeholder="e.g., Downtown Market, Shop #5" value="<?php echo htmlspecialchars($default_seller_location ?: ''); ?>">
                    <small style="color: var(--text-secondary);">This will prefill the sell location for future sales. You can change it later in your profile.</small>
                </div>

                <div class="form-group mt-1">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="4"></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Create Product</button>
                <a href="products.php" class="btn btn-secondary mt-1" style="display: block; text-align: center;">Cancel</a>
            </form>
        </div>
    </div>
</body>

</html>