<?php
// admin/index.php
// #region تعليقات_عربية: صفحة لوحة تحكم الأدمن (إحصائيات)
require_once '../includes/config.php'; // إعدادات التهيئة والجلسة
require_once '../includes/Security.php'; // دوال الأمان
require_once '../includes/Database.php'; // كلاس قاعدة البيانات

Security::requireAdmin(); // التأكد أن المستخدم أدمن

$db = Database::getInstance()->getConnection(); // الحصول على اتصال DB

// Get stats
$stats = [
    'users' => $db->query("SELECT COUNT(*) FROM users")->fetchColumn(), // عدد المستخدمين
    'products' => $db->query("SELECT COUNT(*) FROM products")->fetchColumn(), // عدد المنتجات
    'orders' => $db->query("SELECT COUNT(*) FROM orders")->fetchColumn(), // عدد الطلبات
    'revenue' => $db->query("SELECT SUM(total) FROM orders WHERE status != 'cancelled'")->fetchColumn() ?? 0, // مجموع الإيرادات
];
// #endregion تعليقات_عربية
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | E-CO Shop</title>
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

        .stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .stat-card {
            background: var(--surface);
            padding: 1.5rem;
            border-radius: 12px;
            border: 1px solid var(--border);
            text-align: center;
        }

        .stat-card h3 {
            color: var(--text-secondary);
            font-size: 1rem;
            margin-bottom: 0.5rem;
        }

        .stat-card .value {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary);
        }
    </style>
</head>

<body style="display: block;">
    <div class="admin-layout">
        <aside class="sidebar">
            <h2 class="gradient-text mb-2">E-CO Admin</h2>
            <a href="index.php" class="active">Dashboard</a>
            <a href="products.php">Products</a>
            <a href="categories.php">Categories</a>
            <a href="orders.php">Orders</a>
            <a href="users.php">Users</a>
            <hr style="border-color: var(--border); margin: 0.5rem 0;">
            <a href="../index.php">Back to Store</a>
        </aside>
        <main class="content">
            <h1 class="mb-2">Dashboard Overview</h1>
            <div class="stat-grid">
                <div class="stat-card">
                    <h3>Total Users</h3>
                    <div class="value"><?php echo $stats['users']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Total Products</h3>
                    <div class="value"><?php echo $stats['products']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Total Orders</h3>
                    <div class="value"><?php echo $stats['orders']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Total Revenue</h3>
                    <div class="value">$<?php echo number_format($stats['revenue'], 2); ?></div>
                </div>
            </div>
        </main>
    </div>
</body>

</html>