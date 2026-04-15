<?php
// admin/orders.php
// #region تعليقات_عربية: إدارة الطلبات (تحديث الحالة وعرض التفاصيل)
require_once '../includes/config.php'; // إعدادات المشروع
require_once '../includes/Security.php'; // دوال الأمان
require_once '../includes/Database.php'; // كلاس DB

Security::requireAdmin(); // تأكد صلاحيات الأدمن
$db = Database::getInstance()->getConnection(); // اتصال DB

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
        $id = $_POST['id']; // معرف الطلب
        $status = $_POST['status']; // الحالة الجديدة
        $stmt = $db->prepare("UPDATE orders SET status = ? WHERE id = ?"); // تحضير تحديث الحالة
        $stmt->execute([$status, $id]); // تنفيذ التحديث
        header("Location: orders.php"); // إعادة تحميل الصفحة
        exit;
    }
}

$orders = $db->query("SELECT o.*, u.name as user_name, u.email FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC")->fetchAll(); // جلب الطلبات مع معلومات المستخدم
// #endregion تعليقات_عربية
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders | E-CO Admin</title>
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
            <a href="categories.php">Categories</a>
            <a href="orders.php" class="active">Orders</a>
            <a href="users.php">Users</a>
            <hr style="border-color: var(--border); margin: 0.5rem 0;">
            <a href="../index.php">Back to Store</a>
        </aside>
        <main class="content">
            <h1 class="mb-2">Manage Orders</h1>

            <div class="card" style="padding: 0; overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer & Shipping Info</th>
                            <th>Items</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <td>#<?php echo $o['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($o['user_name']); ?></strong><br>
                                    <small>✉️ <?php echo htmlspecialchars($o['email']); ?></small><br>
                                    <small>📞 <?php echo htmlspecialchars($o['phone'] ?? 'N/A'); ?></small><br>
                                    <small>📍 <?php echo htmlspecialchars($o['address'] ?? 'N/A'); ?></small><br>
                                    <small>💳 <?php echo htmlspecialchars($o['credit_card'] ? str_repeat('*', strlen($o['credit_card']) - 4) . substr($o['credit_card'], -4) : 'N/A'); ?></small>
                                </td>
                                <td>
                                    <?php
                                    $stmt_items = $db->prepare("SELECT oi.quantity, oi.price, p.id, p.name, p.image FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
                                    $stmt_items->execute([$o['id']]);
                                    $items = $stmt_items->fetchAll();
                                    echo "<div style='display:flex; flex-direction:column; gap:0.5rem;'>";
                                    foreach ($items as $item) {
                                        $img_src = htmlspecialchars($item['image'] ?? 'https://via.placeholder.com/35');
                                        $prod_name = htmlspecialchars($item['name']);
                                        $qty = $item['quantity'];
                                        $price = number_format($item['price'], 2);
                                        $prod_id = $item['id'];

                                        echo "<a href='product_edit.php?id={$prod_id}' title='Edit Product' style='display:flex; align-items:center; gap:0.5rem; text-decoration:none; color:inherit; background:rgba(255,255,255,0.05); padding:0.4rem; border-radius:6px; transition:background 0.2s;' onmouseover='this.style.background=\"rgba(255,255,255,0.1)\"' onmouseout='this.style.background=\"rgba(255,255,255,0.05)\"'>
                                            <img src='../{$img_src}' alt='Product' style='width:35px; height:35px; object-fit:cover; border-radius:4px; border:1px solid rgba(255,255,255,0.1);'>
                                            <div style='display:flex; flex-direction:column;'>
                                                <small style='line-height:1.2'><strong>{$qty}x</strong> {$prod_name}</small>
                                                <small style='color:var(--primary)'>\${$price}</small>
                                            </div>
                                          </a>";
                                    }
                                    echo "</div>";
                                    ?>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($o['created_at'])); ?></td>
                                <td>$<?php echo number_format($o['total'], 2); ?></td>
                                <td>
                                    <span style="padding: 0.2rem 0.5rem; border-radius: 4px; background: rgba(255,255,255,0.1);"><?php echo ucfirst($o['status']); ?></span>
                                </td>
                                <td>
                                    <form method="POST" style="display: flex; gap: 0.5rem;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="id" value="<?php echo $o['id']; ?>">
                                        <select name="status" class="form-control" style="padding: 0.3rem; width: auto;">
                                            <option value="pending" <?php echo $o['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="confirmed" <?php echo $o['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                            <option value="shipped" <?php echo $o['status'] === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                            <option value="delivered" <?php echo $o['status'] === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                            <option value="cancelled" <?php echo $o['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        </select>
                                        <button type="submit" class="btn btn-secondary" style="padding: 0.3rem 0.6rem;">Update</button>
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