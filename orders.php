<?php
// orders.php
require_once 'includes/config.php';
require_once 'includes/Security.php';
Security::requireLogin();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders | E-CO Shop</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <nav>
        <div class="nav-container">
            <a href="index.php" class="logo">E-CO Shop</a>
            <div class="nav-links">
                <a href="products.php">Products</a>
                <a href="cart.php">Cart</a>
                <a href="orders.php" style="color: var(--primary);">Orders</a>

                <button onclick="logout()" class="btn btn-secondary" style="padding: 0.4rem 1rem;">Logout</button>
            </div>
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
        </div>
    </nav>

    <main>
        <h2 class="mb-2">My Orders</h2>

        <div id="ordersContainer">
            <p>Loading orders...</p>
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

        async function loadOrders() {
            const container = document.getElementById('ordersContainer');

            try {
                const res = await fetch('api/orders.php');
                const json = await res.json();

                if (json.success) {
                    if (json.data.length === 0) {
                        container.innerHTML = '<p class="text-center">You have no orders.</p>';
                        return;
                    }

                    container.innerHTML = json.data.map(order => `
                    <div class="card mb-2" style="background: var(--surface);">
                        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border); padding-bottom: 1rem; margin-bottom: 1rem;">
                            <div>
                                <h4 style="margin-bottom: 0.5rem;">Order #${order.id}</h4>
                                <span style="font-size: 0.85rem; color: var(--text-secondary);">${new Date(order.created_at).toLocaleString()}</span>
                            </div>
                            <div style="text-align: right;">
                                <p style="font-weight: bold; color: var(--primary);">$${parseFloat(order.total).toFixed(2)}</p>
                                <span style="display:inline-block; padding:0.2rem 0.6rem; border-radius: 4px; font-size: 0.8rem; background: rgba(99, 102, 241, 0.2); color: #818cf8; text-transform: uppercase;">${order.status}</span>
                            </div>
                        </div>
                        <div>
                            ${order.items.map(item => `
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; font-size: 0.9rem;">
                                    <span>${item.quantity}x ${item.name}</span>
                                    <span>$${parseFloat(item.price).toFixed(2)}</span>
                                </div>
                                <div style="font-size:0.85rem; color: var(--text-secondary); margin-bottom:0.75rem;">
                                    <strong>Seller location:</strong> ${item.sell_location ? item.sell_location : '<em>Not provided yet</em>'}
                                </div>
                            `).join('')}
                        </div>
                        <div style="display:flex; gap:0.5rem; margin-top:1rem;">
                            ${['pending','confirmed'].includes(order.status) ? `<button onclick="cancelOrder(${order.id})" class="btn btn-secondary">Cancel</button>` : ''}
                        </div>
                    </div>
                `).join('');
                }
            } catch (e) {
                container.innerHTML = '<p class="text-center" style="color: var(--danger);">Failed to load orders.</p>';
            }
        }

        document.addEventListener('DOMContentLoaded', loadOrders);

        async function cancelOrder(orderId) {
            if (!confirm('Are you sure you want to cancel this order?')) return;
            const formData = new FormData();
            formData.append('action', 'cancel');
            formData.append('order_id', orderId);
            try {
                const res = await fetch('api/orders.php', {
                    method: 'POST',
                    body: formData
                });
                const json = await res.json();
                alert(json.message);
                if (json.success) loadOrders();
            } catch (e) {
                alert('Failed to cancel order');
            }
        }
    </script>
</body>

</html>