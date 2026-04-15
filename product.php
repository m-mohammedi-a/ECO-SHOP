<?php
// product.php
require_once 'includes/config.php'; // إعدادات المشروع
require_once 'includes/Database.php'; // كلاس DB

// #region تعليقات_عربية: صفحة تفاصيل المنتج (جلب المنتج وصوره)
$id = $_GET['id'] ?? null; // معرف المنتج من المعامل
if (!$id) {
    header("Location: products.php"); // إعادة توجيه إن لم يُعطَ معرف
    exit;
}

$db = Database::getInstance()->getConnection(); // اتصال DB

$stmt = $db->prepare("SELECT p.*, c.name as category_name, u.role AS owner_role, p.seller_phone AS seller_phone FROM products p LEFT JOIN categories c ON p.category_id = c.id LEFT JOIN users u ON p.owner_id = u.id WHERE p.id = ?"); // جلب بيانات المنتج مع معلومات المالك
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header("Location: products.php"); // إعادة توجيه إن لم يُوجد المنتج
    exit;
}

$stmt_imgs = $db->prepare("SELECT image_path FROM product_images WHERE product_id = ?"); // جلب صور المعرض
$stmt_imgs->execute([$id]);
$images = $stmt_imgs->fetchAll(PDO::FETCH_COLUMN);

// If no gallery images, map main image if available
if (empty($images)) {
    if (!empty($product['image'])) {
        $images[] = $product['image']; // استخدام الصورة الرئيسية كمجموعة
    } else {
        $images[] = 'https://via.placeholder.com/600x400'; // صورة افتراضية
    }
}
// #endregion تعليقات_عربية
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> | E-CO Shop</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .product-detail-container {
            display: flex;
            gap: 3rem;
            flex-wrap: wrap;
            margin-top: 2rem;
        }

        .product-gallery {
            flex: 1;
            min-width: 300px;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .main-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 12px;
            border: 1px solid var(--border);
            transition: opacity 0.3s;
        }

        .thumbnails {
            display: flex;
            gap: 1rem;
            overflow-x: auto;
            padding-bottom: 0.5rem;
        }

        .thumbnail {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            border: 2px solid transparent;
            transition: border-color 0.3s;
        }

        .thumbnail:hover,
        .thumbnail.active {
            border-color: var(--primary);
        }

        .product-info-detail {
            flex: 1;
            min-width: 300px;
        }

        .spec-list {
            margin-top: 1.5rem;
            padding-left: 1.2rem;
            color: var(--text-secondary);
            line-height: 1.8;
        }
    </style>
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
                <?php else: ?>
                    <a href="login.php" class="btn btn-secondary">Sign In</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main>
        <a href="products.php" style="color: var(--text-secondary); text-decoration: none;">&larr; Back to shop</a>
        <div class="product-detail-container">
            <!-- Gallery -->
            <div class="product-gallery">
                <img src="<?php echo htmlspecialchars($images[0]); ?>" alt="Main Product Image" class="main-image" id="mainImage">
                <?php if (count($images) > 1): ?>
                    <div class="thumbnails">
                        <?php foreach ($images as $index => $img): ?>
                            <img src="<?php echo htmlspecialchars($img); ?>" alt="Thumbnail" class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" onclick="changeImage(this, '<?php echo htmlspecialchars($img); ?>')">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Details -->
            <div class="product-info-detail">
                <p style="color: var(--primary); text-transform: uppercase; font-size: 0.9rem; font-weight: bold; margin-bottom: 0.5rem;"><?php echo htmlspecialchars($product['category_name'] ?: 'Uncategorized'); ?></p>
                <h1 style="margin-bottom: 1rem; font-size: 2.5rem;"><?php echo htmlspecialchars($product['name']); ?></h1>

                <h2 style="color: var(--text-primary); font-size: 2rem; margin-bottom: 1.5rem;">$<?php echo number_format($product['price'], 2); ?></h2>

                <p style="color: var(--text-secondary); font-size: 1.1rem; line-height: 1.6; margin-bottom: 2rem;">
                    <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                </p>

                <div style="background: rgba(255,255,255,0.02); border: 1px solid var(--border); padding: 1.5rem; border-radius: 12px; margin-bottom: 2rem;">
                    <div style="display: flex; gap: 1rem; align-items: center; margin-bottom: 1rem;">
                        <span style="font-weight: bold; width: 100px;">Availability:</span>
                        <?php if ($product['stock'] > 0): ?>
                            <span style="color: #4ade80;">In Stock (<?php echo $product['stock']; ?> items leaving)</span>
                        <?php else: ?>
                            <span style="color: var(--danger);">Out of Stock</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="display: flex; gap: 1rem;">
                    <?php if (!empty($product['owner_role']) && $product['owner_role'] !== 'admin' && !empty($product['seller_phone'])): ?>
                        <?php $tel = preg_replace('/[^+0-9]/', '', $product['seller_phone']); ?>
                        <a href="tel:<?php echo htmlspecialchars($tel); ?>" class="btn btn-primary" style="flex:1; font-size:1.1rem; padding:1rem; display:inline-block; text-align:center;">
                            📞 اتصل بالبائع
                        </a>
                    <?php else: ?>
                        <button onclick="addToCart(<?php echo $product['id']; ?>)" class="btn btn-primary" style="flex: 1; font-size: 1.1rem; padding: 1rem;" <?php echo $product['stock'] <= 0 ? 'disabled' : ''; ?>>
                            🛍️ Add to Cart
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <footer style="margin-top: 4rem; padding: 2rem; text-align: center; border-top: 1px solid var(--glass-border); background: var(--glass-bg);">
        <p>&copy; <?php echo date('Y'); ?> E-CO Shop. All rights reserved.</p>
    </footer>

    <script>
        function changeImage(element, src) {
            document.getElementById('mainImage').style.opacity = 0;
            setTimeout(() => {
                document.getElementById('mainImage').src = src;
                document.getElementById('mainImage').style.opacity = 1;
            }, 150);

            document.querySelectorAll('.thumbnail').forEach(el => el.classList.remove('active'));
            element.classList.add('active');
        }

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
    </script>
</body>

</html>