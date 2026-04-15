<?php
require_once 'includes/config.php'; // إعدادات المشروع والجلسة
// #region تعليقات_عربية: صفحة الرئيسية (عرض الروابط والحالة حسب الجلسة)
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-CO Shop | Premium Electronics</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <meta name="description" content="E-CO Shop - The best place to buy premium and modern electronics.">
</head>

<body>
    <nav>
        <div class="nav-container">
            <a href="index.php" class="logo">E-CO Shop</a>
            <div class="nav-links">
                <a href="products.php">Products</a>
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
                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                        <a href="admin/index.php" style="color: var(--secondary);">Admin</a>
                    <?php endif; ?>
                    <button onclick="logout()" class="btn btn-secondary" style="padding: 0.4rem 1rem;">Logout</button>
                <?php else: ?>
                    <a href="login.php" class="btn btn-secondary">Sign In</a>
                    <a href="register.php" class="btn btn-primary">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main>
        <section class="hero">
            <div class="hero-content">
                <h1 class="gradient-text">Discover Premium Electronics Discovered For You</h1>
                <p>Welcome to the ultimate shopping experience. We bring you the latest and most futuristic technology right to your doorstep. Join our platform for exclusive deals.</p>
                <div>
                    <a href="products.php" class="btn btn-primary" style="margin-right: 1rem; font-size: 1.1rem; padding: 0.8rem 2rem;">Shop Now</a>
                    <a href="register.php" class="btn btn-secondary" style="font-size: 1.1rem; padding: 0.8rem 2rem;">Create Account</a>
                </div>
            </div>
            <div class="hero-image" style="flex: 1; text-align: right;">
                <div style="background: radial-gradient(circle, var(--primary), transparent); padding: 4rem; border-radius: 50%; display: inline-block;">
                    <!-- Placeholder graphic -->
                    <svg width="250" height="250" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                        <line x1="8" y1="21" x2="16" y2="21"></line>
                        <line x1="12" y1="17" x2="12" y2="21"></line>
                    </svg>
                </div>
            </div>
        </section>

        <section class="mt-2">
            <h2 class="text-center mb-2">Featured Products</h2>
            <div class="product-grid" id="featuredProducts">
                <!-- Fetch dynamically using JS or PHP -->
                <p class="text-center" style="grid-column: 1 / -1; color: var(--text-secondary);">Products are coming soon...</p>
            </div>
        </section>
    </main>

    <footer style="margin-top: auto; padding: 2rem; text-align: center; border-top: 1px solid var(--glass-border); background: var(--glass-bg);">
        <p>&copy; <?php echo date('Y'); ?> E-CO Shop. All rights reserved.</p>
        <p style="color: var(--text-secondary); font-size: 0.9rem; margin-top: 0.5rem;">Developed by E-CO Development Team</p>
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
    </script>
</body>

</html>