<?php
// admin/products.php
// #region تعليقات_عربية: إدارة المنتجات (قوائم وحذف)
require_once '../includes/config.php'; // إعدادات المشروع
require_once '../includes/Security.php'; // دوال الأمان
require_once '../includes/Database.php'; // كلاس DB

Security::requireAdmin(); // تأكد صلاحية الأدمن
$db = Database::getInstance()->getConnection(); // اتصال قاعدة البيانات

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $id = $_POST['id']; // معرف المنتج للحذف
        $stmt = $db->prepare("DELETE FROM products WHERE id = ?"); // تحضير استعلام الحذف
        $stmt->execute([$id]); // تنفيذ الحذف
        header("Location: products.php"); // إعادة تحميل الصفحة بعد الحذف
        exit;
    }
}

$stmt = $db->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC"); // جلب قائمة المنتجات مع اسم التصنيف
$products = $stmt->fetchAll(); // جلب جميع النتائج
// #endregion تعليقات_عربية
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products | E-CO Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background: var(--surface);
            border-right: 1px solid var(--border);
            padding: 2rem;
        }

        .sidebar a {
            display: block;
            color: var(--text-primary);
            text-decoration: none;
            padding: 0.8rem;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            transition: background 0.3s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary);
        }

        .content {
            flex: 1;
            padding: 2rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        th,
        td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }

        th {
            background: rgba(0, 0, 0, 0.2);
        }
    </style>
</head>

<body style="display: block;">
    <div class="admin-layout">
        <aside class="sidebar">
            <h2 class="gradient-text mb-2">E-CO Admin</h2>
            <a href="index.php">Dashboard</a>
            <a href="products.php" class="active">Products</a>
            <a href="categories.php">Categories</a>
            <a href="orders.php">Orders</a>
            <a href="users.php">Users</a>
            <hr style="border-color: var(--border); margin: 0.5rem 0;">
            <a href="../index.php">Back to Store</a>
        </aside>
        <main class="content">
            <div style="display: flex; justify-content: space-between; align-items: center;" class="mb-2">
                <h1>Manage Products</h1>
                <a href="product_edit.php" class="btn btn-primary">Add New Product</a>
            </div>

            <div class="card" style="padding: 0; overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                            <tr>
                                <td><?php echo $p['id']; ?></td>
                                <td>
                                    <div class="product-name-cell">
                                        <?php
                                        // Prepare image src: if it's an absolute URL leave it, if it's a project-relative path like 'uploads/...' prefix '../' because we are in the admin folder.
                                        $img = $p['image'] ?? '';
                                        if (!$img) {
                                            $img = 'https://via.placeholder.com/52';
                                        } else if (preg_match('#^https?://#i', $img)) {
                                            // absolute URL - use as is
                                        } else if (strpos($img, '/') === 0) {
                                            // root-relative path (e.g. /uploads/...) - use as is
                                        } else if (strpos($img, 'uploads/') === 0) {
                                            // stored as uploads/... -> admin is one level deep, so prefix ../
                                            $img = '../' . $img;
                                        } else {
                                            // fallback - assume it's relative to project root
                                            $img = '../' . $img;
                                        }
                                        ?>
                                        <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>" class="product-thumb">
                                        <div><?php echo htmlspecialchars($p['name']); ?></div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($p['category_name'] ?? 'None'); ?></td>
                                <td>$<?php echo number_format($p['price'], 2); ?></td>
                                <td><?php echo $p['stock']; ?></td>
                                <td>
                                    <a href="product_edit.php?id=<?php echo $p['id']; ?>" class="btn btn-secondary" style="padding: 0.3rem 0.6rem;">Edit</a>
                                    <form method="POST" style="display: inline-block;" onsubmit="return confirm('Delete this product?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                        <button type="submit" class="btn btn-danger" style="padding: 0.3rem 0.6rem;">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>

</html>