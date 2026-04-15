<?php
// admin/product_edit.php
// #region تعليقات_عربية: صفحة إضافة/تعديل المنتج (حفظ البيانات ورفع الصور)
require_once '../includes/config.php'; // إعدادات المشروع
require_once '../includes/Security.php'; // دوال الأمان
require_once '../includes/Database.php'; // كلاس DB

Security::requireAdmin(); // تأكد صلاحيات الأدمن
$db = Database::getInstance()->getConnection(); // اتصال DB

$id = $_GET['id'] ?? null; // معرف المنتج إن وُجد
$product = null; // بيانات المنتج إن كانت متاحة
$product_images = []; // صور المعرض

if ($id) {
    $stmt = $db->prepare("SELECT * FROM products WHERE id = ?"); // جلب المنتج بالمُعرف
    $stmt->execute([$id]);
    $product = $stmt->fetch(); // تخزين صف المنتج

    $stmt_img = $db->prepare("SELECT * FROM product_images WHERE product_id = ?"); // جلب صور المنتج
    $stmt_img->execute([$id]);
    $product_images = $stmt_img->fetchAll();
}

$categories = $db->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll(); // جلب التصنيفات

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = Security::sanitize($_POST['name']); // تعقيم اسم المنتج
    $price = $_POST['price']; // سعر المنتج
    $stock = $_POST['stock']; // كمية المخزون
    $category_id = $_POST['category_id'] ?: null; // تصنيف المنتج أو فارغ
    $description = Security::sanitize($_POST['description']); // تعقيم الوصف

    // First, save the product details
    if ($id) {
        $stmt = $db->prepare("UPDATE products SET name=?, price=?, stock=?, category_id=?, description=? WHERE id=?"); // تحديث منتج موجود
        $stmt->execute([$name, $price, $stock, $category_id, $description, $id]);
        $product_id = $id;
    } else {
        $stmt = $db->prepare("INSERT INTO products (name, price, stock, category_id, description) VALUES (?, ?, ?, ?, ?)"); // إدراج منتج جديد
        $stmt->execute([$name, $price, $stock, $category_id, $description]);
        $product_id = $db->lastInsertId(); // الحصول على معرف المنتج الجديد
    }

    // Handle Image Uploads
    $upload_dir = '../uploads/products/'; // مسار رفع الصور
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true); // إنشاء المجلد إذا لم يكن موجودًا
    }

    $main_image_set = ($product && !empty($product['image'])); // هل يوجد صورة رئيسية مسبقًا

    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        $file_count = count($_FILES['images']['name']); // عدد الصور المرفوعة

        for ($i = 0; $i < $file_count; $i++) {
            $tmp_name = $_FILES['images']['tmp_name'][$i];
            $file_name = $_FILES['images']['name'][$i];

            if ($tmp_name) {
                // Generate unique name
                $ext = pathinfo($file_name, PATHINFO_EXTENSION); // امتداد الملف
                $unique_name = uniqid('prod_') . '.' . $ext; // اسم فريد
                $target_path = $upload_dir . $unique_name; // المسار النهائي

                if (move_uploaded_file($tmp_name, $target_path)) { // نقل الملف إلى المجلد
                    $relative_path = 'uploads/products/' . $unique_name; // مسار نسبي للحفظ في DB

                    // Set first uploaded image as main image if not set
                    if (!$main_image_set) {
                        $stmt_main = $db->prepare("UPDATE products SET image = ? WHERE id = ?"); // تحديث الحقل الرئيسي
                        $stmt_main->execute([$relative_path, $product_id]);
                        $main_image_set = true;
                    }

                    // Save into product_images gallery
                    $stmt_gal = $db->prepare("INSERT INTO product_images (product_id, image_path) VALUES (?, ?)"); // إدراج في جدول الصور
                    $stmt_gal->execute([$product_id, $relative_path]);
                }
            }
        }
    }

    header("Location: products.php"); // إعادة توجيه بعد الحفظ
    exit;
}
// #endregion تعليقات_عربية
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $id ? 'Edit' : 'Add'; ?> Product | Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .gallery {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-top: 1rem;
        }

        .gallery-item {
            position: relative;
            border: 1px solid var(--border);
            border-radius: 8px;
            overflow: hidden;
        }

        .gallery-item img {
            display: block;
            width: 100px;
            height: 100px;
            object-fit: cover;
        }
    </style>
</head>

<body>
    <div style="max-width: 600px; margin: 2rem auto;">
        <h1 class="mb-2"><?php echo $id ? 'Edit Product' : 'Add New Product'; ?></h1>
        <div class="card">
            <!-- Added multipart/form-data for image uploads -->
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="name" class="form-control" required value="<?php echo htmlspecialchars($product['name'] ?? ''); ?>">
                </div>
                <div style="display: flex; gap: 1rem;">
                    <div class="form-group" style="flex: 1;">
                        <label>Price ($)</label>
                        <input type="number" step="0.01" name="price" class="form-control" required value="<?php echo $product['price'] ?? ''; ?>">
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label>Stock Quantity</label>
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
                    <label>Upload Images (You can select multiple images)</label>
                    <input type="file" name="images[]" class="form-control" multiple accept="image/*" style="padding: 0.5rem; background: rgba(0,0,0,0.1);">
                </div>

                <?php if ($product_images): ?>
                    <div class="form-group">
                        <label>Current Images:</label>
                        <div class="gallery">
                            <?php foreach ($product_images as $img): ?>
                                <div class="gallery-item">
                                    <img src="../<?php echo htmlspecialchars($img['image_path']); ?>" alt="Product">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <small style="color: var(--text-secondary); display:block; margin-top: 0.5rem;">To remove images, you can add an admin feature later or delete them from the database.</small>
                    </div>
                <?php endif; ?>

                <div class="form-group mt-1">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Save Product</button>
                <a href="products.php" class="btn btn-secondary mt-1" style="display: block; text-align: center;">Cancel</a>
            </form>
        </div>
    </div>
</body>

</html>