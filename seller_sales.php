<?php
// seller_sales.php
require_once 'includes/config.php';
require_once 'includes/Security.php';
require_once 'includes/Database.php';
Security::requireLogin();

// get current seller default location
$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("SELECT seller_location FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$seller_location = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Sales | E-CO Shop</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .sale-card {
            padding: 1rem;
            border-radius: 8px;
            background: var(--surface);
            margin-bottom: 1rem;
        }

        .sale-actions {
            margin-top: 0.75rem;
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }
    </style>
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
        <h2 class="mb-2">Items I'm Selling</h2>
        <div id="itemsContainer">
            <p>Loading your sales...</p>
        </div>
    </main>

    <script>
        // default seller location from profile (prefill)
        var defaultSellerLocation = <?php echo json_encode($seller_location); ?>;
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

        async function loadSellerItems() {
            const container = document.getElementById('itemsContainer');
            try {
                const res = await fetch('api/orders.php?action=seller_items');
                const json = await res.json();
                if (!json.success) {
                    container.innerHTML = '<p class="text-danger">Failed to load items.</p>';
                    return;
                }

                if (json.data.length === 0) {
                    container.innerHTML = '<p class="text-center">No sales found.</p>';
                    return;
                }

                container.innerHTML = json.data.map(it => `
                <div class="sale-card">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:1rem;">
                        <div style="display:flex; gap:1rem; align-items:center;">
                            <img src="${it.product_image ? it.product_image : 'https://via.placeholder.com/80'}" alt="Product" style="width:80px; height:80px; object-fit:cover; border-radius:6px;">
                            <div>
                                <div style="font-weight:bold;">${it.product_name}</div>
                                <div style="color:var(--text-secondary);">Order #${it.order_id} — ${new Date(it.order_created).toLocaleString()}</div>
                                <div style="margin-top:0.25rem;">Buyer: ${it.buyer_name} &lt;${it.buyer_email}&gt;</div>
                                <div>Quantity: ${it.quantity} — Price: $${parseFloat(it.price).toFixed(2)}</div>
                                <div>Status: <strong>${it.status}</strong></div>
                            </div>
                        </div>
                        <div style="min-width:250px; text-align:right;">
                            <label style="display:block; font-size:0.9rem; margin-bottom:0.25rem;">Sell Location</label>
                            <input type="text" id="loc_${it.id}" value="${it.sell_location ? it.sell_location : (typeof defaultSellerLocation !== 'undefined' ? defaultSellerLocation : '')}" class="form-control" placeholder="e.g., Store #3, Downtown">
                        </div>
                    </div>
                    <div class="sale-actions">
                        ${it.status === 'pending' ? `<button class="btn btn-primary" onclick="sellerAction(${it.id}, 'confirm')">Confirm</button>` : ''}
                        ${it.status !== 'rejected' ? `<button class="btn btn-secondary" onclick="sellerAction(${it.id}, 'reject')">Reject</button>` : ''}
                    </div>
                </div>
            `).join('');
            } catch (e) {
                container.innerHTML = '<p class="text-danger">Server error while loading.</p>';
            }
        }

        async function sellerAction(itemId, action) {
            const loc = document.getElementById('loc_' + itemId).value;
            if (action === 'reject' && !confirm('Are you sure you want to reject this item/sale? This will restore stock.')) return;

            const formData = new FormData();
            formData.append('action', 'seller_update_item');
            formData.append('item_id', itemId);
            formData.append('seller_action', action);
            formData.append('sell_location', loc);

            try {
                const res = await fetch('api/orders.php', {
                    method: 'POST',
                    body: formData
                });
                const json = await res.json();
                alert(json.message);
                if (json.success) loadSellerItems();
            } catch (e) {
                alert('Failed to perform action');
            }
        }

        document.addEventListener('DOMContentLoaded', loadSellerItems);
    </script>
</body>

</html>