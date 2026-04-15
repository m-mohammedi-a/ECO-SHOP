<?php
// products.php
require_once 'includes/config.php'; // إعدادات المشروع والجلسة
// #region تعليقات_عربية: صفحة عرض جميع المنتجات (تحميل ديناميكي عبر API)
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products | E-CO Shop</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <nav>
        <div class="nav-container">
            <a href="index.php" class="logo">E-CO Shop</a>
            <div class="nav-links">
                <a href="products.php" style="color: var(--primary);">Products</a>
                <a href="cart.php">Cart</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php
                    // build user initials for avatar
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
                    <a href="add_product.php" class="btn btn-primary" style="padding: 0.4rem 0.8rem; margin-left: 0.5rem;">Add Product</a>
                    <button onclick="logout()" class="btn btn-secondary" style="padding: 0.4rem 1rem; margin-left: 0.5rem;">Logout</button>
                <?php else: ?>
                    <a href="login.php" class="btn btn-secondary">Sign In</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main>
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h2>All Products</h2>
            <div style="display: flex; gap: 1rem;">
                <input type="text" id="searchInput" class="form-control" placeholder="Search products..." style="width: 250px;">
                <button onclick="loadProducts()" class="btn btn-primary">Search</button>
            </div>
        </div>

        <div class="product-grid" id="productGrid">
            <!-- Loading indicator -->
            <div style="grid-column: 1 / -1; text-align: center; color: var(--text-secondary);">
                <p>Loading products...</p>
            </div>
        </div>
    </main>

    <footer style="margin-top: auto; padding: 2rem; text-align: center; border-top: 1px solid var(--glass-border); background: var(--glass-bg);">
        <p>&copy; <?php echo date('Y'); ?> E-CO Shop. All rights reserved.</p>
    </footer>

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
            } catch (e) {
                console.error(e);
            }
        }

        async function loadProducts() {
            const search = document.getElementById('searchInput').value;
            const grid = document.getElementById('productGrid');

            try {
                const res = await fetch(`api/products.php?action=list&search=${encodeURIComponent(search)}`);
                const json = await res.json();

                if (json.success) {
                    if (json.data.length === 0) {
                        grid.innerHTML = '<p style="grid-column: 1 / -1; text-align: center;">No products found.</p>';
                        return;
                    }

                    grid.innerHTML = json.data.map(p => `
                    <div class="product-card">
                        <a href="product.php?id=${p.id}" style="text-decoration:none; color:inherit; display:block;">
                            <div class="product-image" style="background-image: url('${p.image ? p.image : 'https://via.placeholder.com/300x200'}'); background-size: cover; background-position: center; transition: opacity 0.3s;" onmouseover="this.style.opacity=0.8" onmouseout="this.style.opacity=1"></div>
                        </a>
                        <div class="product-info">
                            <a href="product.php?id=${p.id}" style="text-decoration:none; color:inherit;">
                                <h3 class="product-title" style="transition: color 0.3s;" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='inherit'">${p.name}</h3>
                            </a>
                        <p class="product-price">$${parseFloat(p.price).toFixed(2)}</p>
                        <p style="color: var(--text-secondary); margin-bottom: 0.5rem; font-size: 0.9em;">${p.category_name || 'Uncategorized'}</p>
                        ${ (p.owner_role && p.owner_role !== 'admin' && p.seller_phone) ? `<p style="color: var(--text-secondary); font-size:0.9em; margin-bottom:0.75rem;"><strong>Seller Phone:</strong> ${p.seller_phone}</p>` : '' }
                            ${ (p.owner_role && p.owner_role !== 'admin' && p.seller_phone) ? `<a href="tel:${p.seller_phone.replace(/\s+/g,'') }" class="btn btn-primary" style="width:100%; display:inline-block; text-align:center;">اتصل بالبائع</a>` : `<button onclick="addToCart(${p.id})" class="btn btn-primary" style="width: 100%">Add to Cart</button>` }
                        </div>
                    </div>
                `).join('');
                }
            } catch (e) {
                grid.innerHTML = '<p style="grid-column: 1 / -1; text-align: center; color: var(--danger);">Failed to load products.</p>';
            }
        }

        async function addToCart(productId) {
            <?php if (!isset($_SESSION['user_id'])): ?>
                window.location.href = 'login.php';
                return;
            <?php else: ?>
                const formData = new FormData();
                formData.append('product_id', productId);
                formData.append('quantity', 1);

                try {
                    const res = await fetch('api/cart.php', {
                        method: 'POST',
                        body: formData
                    });
                    const json = await res.json();
                    if (json.success) {
                        alert('Product added to cart!');
                    } else {
                        alert(json.message);
                    }
                } catch (e) {
                    alert('Error adding to cart');
                }
            <?php endif; ?>
        }

        // Load initial products
        document.addEventListener('DOMContentLoaded', loadProducts);
    </script>
</body>

</html>