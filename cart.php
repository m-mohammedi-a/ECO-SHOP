<?php
// cart.php
require_once 'includes/config.php'; // إعدادات المشروع
require_once 'includes/Security.php'; // دوال الأمان
Security::requireLogin(); // تأكد أن المستخدم مسجل الدخول
// #region تعليقات_عربية: صفحة العربة والتلخيص (التحكم عبر api/cart.php و api/orders.php)
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart | E-CO Shop</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <nav>
        <div class="nav-container">
            <a href="index.php" class="logo">E-CO Shop</a>
            <div class="nav-links">
                <a href="products.php">Products</a>
                <a href="cart.php" style="color: var(--primary);">Cart</a>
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

    <main>
        <h2 class="mb-2">Your Shopping Cart</h2>

        <div style="display: flex; gap: 2rem; flex-wrap: wrap;">
            <!-- Cart Items -->
            <div class="card" style="flex: 2; min-width: 300px;" id="cartContainer">
                <p>Loading cart...</p>
            </div>

            <!-- Summary -->
            <div class="card" style="flex: 1; min-width: 250px; height: fit-content;">
                <h3 class="mb-1">Order Summary</h3>
                <div style="display: flex; justify-content: space-between; margin-bottom: 1rem; border-bottom: 1px solid var(--border); padding-bottom: 1rem;">
                    <span>Total</span>
                    <strong id="cartTotal" style="color: var(--primary); font-size: 1.25rem;">$0.00</strong>
                </div>

                <form id="checkoutForm" style="display: none;">
                    <div class="form-group">
                        <label>Delivery Address *</label>
                        <textarea id="address" name="address" class="form-control" rows="2" required placeholder="123 Street Name, City, Country"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Phone Number *</label>
                        <input type="text" id="phone" name="phone" class="form-control" required placeholder="+1234567890">
                    </div>
                    <div class="form-group">
                        <label>Credit Card (Optional)</label>
                        <input type="text" id="credit_card" name="credit_card" class="form-control" placeholder="**** **** **** ****">
                        <small style="color: var(--text-secondary);">Leave blank to pay on delivery.</small>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Confirm Purchase</button>
                </form>

                <button id="proceedBtn" onclick="showCheckoutForm()" class="btn btn-primary" style="width: 100%;">Proceed to Checkout</button>
            </div>
        </div>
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
            } catch (e) {
                console.error(e);
            }
        }

        async function loadCart() {
            const container = document.getElementById('cartContainer');
            const totalEl = document.getElementById('cartTotal');

            try {
                const res = await fetch('api/cart.php');
                const json = await res.json();

                if (json.success) {
                    totalEl.textContent = `$${parseFloat(json.total).toFixed(2)}`;

                    if (json.data.length === 0) {
                        container.innerHTML = '<p class="text-center">Your cart is empty.</p><a href="products.php" class="btn btn-secondary mt-1" style="display:block; text-align:center;">Continue Shopping</a>';
                        return;
                    }

                    container.innerHTML = json.data.map(item => `
                    <div style="display: flex; align-items: center; justify-content: space-between; padding-bottom: 1rem; margin-bottom: 1rem; border-bottom: 1px solid var(--border);">
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <img src="${item.image || 'https://via.placeholder.com/60'}" width="60" height="60" style="object-fit:cover; border-radius:8px;">
                            <div>
                                <h4>${item.name}</h4>
                                <p style="color: var(--text-secondary);">$${parseFloat(item.price).toFixed(2)} x ${item.quantity}</p>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <strong style="font-size: 1.1rem;">$${(item.price * item.quantity).toFixed(2)}</strong>
                            <button onclick="removeItem(${item.cart_id})" class="btn btn-danger" style="padding: 0.4rem 0.8rem;">&times;</button>
                        </div>
                    </div>
                `).join('');
                }
            } catch (e) {
                container.innerHTML = '<p class="text-center" style="color: var(--danger);">Failed to load cart.</p>';
            }
        }

        async function removeItem(cartId) {
            if (!confirm('Remove this item?')) return;
            const formData = new FormData();
            formData.append('action', 'remove');
            formData.append('cart_id', cartId);

            try {
                await fetch('api/cart.php', {
                    method: 'POST',
                    body: formData
                });
                loadCart();
            } catch (e) {
                console.error(e);
            }
        }

        function showCheckoutForm() {
            const cartQty = document.getElementById('cartContainer').textContent;
            if (cartQty.includes('empty')) return alert('Cart is empty.');

            document.getElementById('proceedBtn').style.display = 'none';
            document.getElementById('checkoutForm').style.display = 'block';
        }

        document.getElementById('checkoutForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            if (confirm('Are you sure you want to complete this order?')) {
                const formData = new FormData(e.target);
                formData.append('action', 'checkout');
                try {
                    const res = await fetch('api/orders.php', {
                        method: 'POST',
                        body: formData
                    });
                    const json = await res.json();
                    if (json.success) {
                        alert('Order placed successfully!');
                        window.location.href = 'orders.php';
                    } else {
                        alert(json.message);
                    }
                } catch (e) {
                    alert('Checkout failed.');
                }
            }
        });

        document.addEventListener('DOMContentLoaded', loadCart);
    </script>
</body>

</html>