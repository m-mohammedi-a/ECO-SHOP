<?php
// my_products.php
require_once 'includes/config.php';
require_once 'includes/Security.php';
require_once 'includes/Database.php';
Security::requireLogin();
$db = Database::getInstance()->getConnection();
$user_id = $_SESSION['user_id'];

$products = $db->prepare('SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.owner_id = ? ORDER BY p.created_at DESC');
$products->execute([$user_id]);
$items = $products->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Products</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <nav>
        <div class="nav-container">
            <a href="index.php" class="logo">E-CO Shop</a>
            <div class="nav-links">
                <a href="products.php">Products</a>
                <a href="cart.php">Cart</a>
                <a href="orders.php">Orders</a>
                <?php
                $user_initials = 'U';
                if (!empty($_SESSION['user_name'])) {
                    $parts = preg_split('/\s+/', trim($_SESSION['user_name']));
                    $initials = '';
                    foreach ($parts as $p) {
                        if ($p) $initials .= mb_strtoupper(mb_substr($p, 0, 1));
                    }
                    if ($initials !== '') $user_initials = mb_substr($initials, 0, 2);
                }
                ?>
                <a href="profile.php" class="avatar" title="<?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Account'); ?>">
                    <?php if (!empty($_SESSION['user_avatar'])): ?>
                        <img src="<?php echo htmlspecialchars($_SESSION['user_avatar']); ?>" alt="Avatar" class="nav-avatar-img">
                    <?php else: ?>
                        <span class="avatar-initials"><?php echo htmlspecialchars($user_initials); ?></span>
                    <?php endif; ?>
                </a>
                <button onclick="logout()" class="btn btn-secondary" style="padding: 0.4rem 1rem;">Logout</button>
            </div>
        </div>
    </nav>

    <main style="max-width:900px; margin:2rem auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
            <h2>My Products</h2>
            <a href="add_product.php" class="btn btn-primary">Add New Product</a>
        </div>

        <?php if (empty($items)): ?>
            <p class="text-center">You have not added any products yet.</p>
        <?php else: ?>
            <div style="display:flex; flex-direction:column; gap:1rem;">
                <?php foreach ($items as $p): ?>
                    <div class="card" style="display:flex; justify-content:space-between; align-items:center; padding:1rem;">
                        <div style="display:flex; gap:1rem; align-items:center;">
                            <img src="<?php echo htmlspecialchars($p['image'] ?: 'https://via.placeholder.com/80'); ?>" alt="Product" style="width:80px; height:80px; object-fit:cover; border-radius:6px;">
                            <div>
                                <div style="font-weight:bold"><?php echo htmlspecialchars($p['name']); ?></div>
                                <div style="color:var(--text-secondary);"><?php echo htmlspecialchars($p['category_name'] ?? 'Uncategorized'); ?></div>
                                <div style="margin-top:0.25rem;">$<?php echo number_format($p['price'], 2); ?> • Stock: <?php echo $p['stock']; ?></div>
                            </div>
                        </div>
                        <div style="display:flex; gap:0.5rem;">
                            <a href="edit_product.php?id=<?php echo $p['id']; ?>" class="btn btn-primary">Edit</a>
                            <button class="btn btn-secondary" onclick="deleteProduct(<?php echo $p['id']; ?>)">Delete</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <script>
        async function logout() {
            const formData = new FormData();
            formData.append('action', 'logout');
            try {
                const res = await fetch('api/auth.php', {
                    method: 'POST',
                    body: formData
                });
                if (res.ok) window.location.href = 'index.php';
            } catch (e) {}
        }

        async function deleteProduct(id) {
            if (!confirm('Delete this product?')) return;
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('product_id', id);
            try {
                const res = await fetch('api/products.php', {
                    method: 'POST',
                    body: formData
                });
                const json = await res.json();
                alert(json.message);
                if (json.success) location.reload();
            } catch (e) {
                alert('Failed to delete');
            }
        }
    </script>
</body>

</html>