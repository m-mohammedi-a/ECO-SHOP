<?php
// admin/categories.php
// #region تعليقات_عربية: إدارة التصنيفات (إضافة/حذف)
require_once '../includes/config.php'; // إعدادات الجلسة والروابط
require_once '../includes/Security.php'; // دوال الأمن والتعقيم
require_once '../includes/Database.php'; // كلاس الاتصال بقاعدة البيانات

Security::requireAdmin(); // تأكد أن المستخدم أدمن
$db = Database::getInstance()->getConnection(); // الحصول على اتصال DB

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? ''; // نوع الفعل (add أو delete)
    if ($action === 'add') {
        $name = Security::sanitize($_POST['name']); // تعقيم اسم التصنيف
        $description = Security::sanitize($_POST['description']); // تعقيم الوصف
        $stmt = $db->prepare("INSERT INTO categories (name, description) VALUES (?, ?)"); // تحضير استعلام الإدراج
        $stmt->execute([$name, $description]); // تنفيذ الإدراج
    } elseif ($action === 'delete') {
        $id = $_POST['id']; // معرف التصنيف للحذف
        $stmt = $db->prepare("DELETE FROM categories WHERE id = ?"); // تحضير حذف
        $stmt->execute([$id]); // تنفيذ الحذف
    }
    header("Location: categories.php"); // إعادة تحميل الصفحة
    exit;
}

$categories = $db->query("SELECT * FROM categories ORDER BY created_at DESC")->fetchAll(); // جلب جميع التصنيفات
// #endregion تعليقات_عربية
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories | E-CO Admin</title>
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
            <a href="products.php">Products</a>
            <a href="categories.php" class="active">Categories</a>
            <a href="orders.php">Orders</a>
            <a href="users.php">Users</a>
            <hr style="border-color: var(--border); margin: 0.5rem 0;">
            <a href="../index.php">Back to Store</a>
        </aside>
        <main class="content">
            <h1 class="mb-2">Manage Categories</h1>

            <div class="card mb-2" style="max-width: 600px;">
                <h3>Add New Category</h3>
                <form method="POST" style="margin-top: 1rem;">
                    <input type="hidden" name="action" value="add">
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Add Category</button>
                </form>
            </div>

            <div class="card" style="padding: 0; overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $c): ?>
                            <tr>
                                <td><?php echo $c['id']; ?></td>
                                <td><?php echo htmlspecialchars($c['name']); ?></td>
                                <td><?php echo htmlspecialchars($c['description']); ?></td>
                                <td>
                                    <form method="POST" style="display: inline-block;" onsubmit="return confirm('Delete this category? This will affect its products.');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $c['id']; ?>">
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