<?php
// api/orders.php
// #region تعليقات_عربية: API للطلبات (قوائم المشتريات، إنشاء الطلبات، تأكيد/إلغاء، وإجراءات البائع)
require_once '../includes/Database.php'; // كلاس DB
require_once '../includes/Security.php'; // دوال الأمان

header('Content-Type: application/json');
Security::requireLogin(); // يتطلب تسجيل دخول

$method = $_SERVER['REQUEST_METHOD']; // طريقة الطلب
$db = Database::getInstance()->getConnection(); // اتصال DB
$user_id = $_SESSION['user_id']; // معرف المستخدم

if ($method === 'GET') {
    $action = $_GET['action'] ?? 'list'; // افتراضيًا عرض القوائم

    if ($action === 'list') {
        // List user orders (buyer view)
        $stmt = $db->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC"); // جلب طلبات المشتري
        $stmt->execute([$user_id]);
        $orders = $stmt->fetchAll();

        // Fetch items for each order
        foreach ($orders as &$order) {
            $stmt_items = $db->prepare(
                "SELECT oi.*, p.name, p.image FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?"
            );
            $stmt_items->execute([$order['id']]);
            $order['items'] = $stmt_items->fetchAll(); // إضافة العناصر لكل طلب
        }

        echo json_encode(['success' => true, 'data' => $orders]); // إرجاع الطلبات مع العناصر
        exit;
    }

    if ($action === 'seller_items') {
        // List order items where current user is the seller
        $stmt = $db->prepare(
            "SELECT oi.*, p.name as product_name, p.image as product_image, o.user_id as buyer_id, o.created_at as order_created, u.name as buyer_name, u.email as buyer_email
             FROM order_items oi
             JOIN products p ON oi.product_id = p.id
             JOIN orders o ON oi.order_id = o.id
             JOIN users u ON o.user_id = u.id
             WHERE oi.seller_id = ?
             ORDER BY o.created_at DESC"
        );
        $stmt->execute([$user_id]);
        $items = $stmt->fetchAll(); // جلب عناصر البائع

        echo json_encode(['success' => true, 'data' => $items]); // إرجاع العناصر
        exit;
    }
}

if ($method === 'POST') {
    $action = $_POST['action'] ?? ''; // نوع الإجراء

    if ($action === 'checkout') {
        try {
            $db->beginTransaction(); // بدء معاملة

            // Get cart items (include seller/owner id)
            $stmt = $db->prepare("\n                    SELECT c.product_id, c.quantity, p.price, p.stock, p.owner_id AS seller_id \n                    FROM cart c \n                    JOIN products p ON c.product_id = p.id \n                    WHERE c.user_id = ?\n                ");
            $stmt->execute([$user_id]);
            $cart_items = $stmt->fetchAll(); // عناصر العربة

            if (empty($cart_items)) {
                throw new Exception("Cart is empty"); // العربة فارغة
            }

            $total = 0; // حساب الإجمالي
            foreach ($cart_items as $item) {
                if ($item['stock'] < $item['quantity']) {
                    throw new Exception("Not enough stock for one or more items."); // تحقق المخزون
                }
                $total += $item['price'] * $item['quantity']; // جمع السعر
            }

            $phone = Security::sanitize($_POST['phone'] ?? ''); // تعقيم الهاتف
            $address = Security::sanitize($_POST['address'] ?? ''); // تعقيم العنوان
            $credit_card = Security::sanitize($_POST['credit_card'] ?? ''); // تعقيم بطاقة الائتمان

            if (empty($phone) || empty($address)) {
                throw new Exception("Phone and address are required."); // حقلان مطلوبان
            }

            // Create order
            $stmt = $db->prepare("INSERT INTO orders (user_id, total, status, phone, address, credit_card) VALUES (?, ?, 'pending', ?, ?, ?)");
            $stmt->execute([$user_id, $total, $phone, $address, $credit_card]); // إدراج الطلب
            $order_id = $db->lastInsertId(); // معرف الطلب

            // Insert order items & update stock (save seller_id per item)
            $stmt_item = $db->prepare("INSERT INTO order_items (order_id, product_id, quantity, price, seller_id) VALUES (?, ?, ?, ?, ?)");
            $stmt_stock = $db->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

            foreach ($cart_items as $item) {
                $sellerForItem = $item['seller_id'] ?? null; // معرف البائع إن وُجد
                $stmt_item->execute([$order_id, $item['product_id'], $item['quantity'], $item['price'], $sellerForItem]); // إدراج عنصر الطلب
                $stmt_stock->execute([$item['quantity'], $item['product_id']]); // خصم المخزون
            }

            // Clear cart
            $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$user_id]); // تفريغ العربة

            $db->commit(); // تأكيد المعاملة
            echo json_encode(['success' => true, 'message' => 'Order placed successfully!']);
        } catch (Exception $e) {
            $db->rollBack(); // تراجع عند الخطأ
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'confirm') {
        $order_id = $_POST['order_id'] ?? null; // معرف الطلب
        if (!$order_id) {
            echo json_encode(['success' => false, 'message' => 'Order ID required']);
            exit;
        }

        // Ensure order belongs to user
        $stmt = $db->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
        $stmt->execute([$order_id, $user_id]);
        $order = $stmt->fetch();

        if (!$order) {
            echo json_encode(['success' => false, 'message' => 'Order not found or access denied']);
            exit;
        }

        if ($order['status'] !== 'pending') {
            echo json_encode(['success' => false, 'message' => 'Only pending orders can be confirmed']);
            exit;
        }

        $stmt = $db->prepare("UPDATE orders SET status = 'confirmed' WHERE id = ?"); // تحديث الحالة
        $stmt->execute([$order_id]);

        echo json_encode(['success' => true, 'message' => 'Order confirmed']);
        exit;
    }

    if ($action === 'cancel') {
        $order_id = $_POST['order_id'] ?? null; // معرف الطلب
        if (!$order_id) {
            echo json_encode(['success' => false, 'message' => 'Order ID required']);
            exit;
        }

        // Ensure order belongs to user
        $stmt = $db->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
        $stmt->execute([$order_id, $user_id]);
        $order = $stmt->fetch();

        if (!$order) {
            echo json_encode(['success' => false, 'message' => 'Order not found or access denied']);
            exit;
        }

        if ($order['status'] === 'cancelled') {
            echo json_encode(['success' => false, 'message' => 'Order is already cancelled']);
            exit;
        }

        // Allow canceling pending or confirmed orders only
        if (!in_array($order['status'], ['pending', 'confirmed'])) {
            echo json_encode(['success' => false, 'message' => 'This order cannot be cancelled at this stage']);
            exit;
        }

        try {
            $db->beginTransaction(); // بدء معاملة لإلغاء الطلب واسترجاع المخزون

            // Restore stock for each non-rejected item
            $stmt_items = $db->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ? AND status != 'rejected'");
            $stmt_items->execute([$order_id]);
            $items = $stmt_items->fetchAll();

            $stmt_stock = $db->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
            foreach ($items as $it) {
                $stmt_stock->execute([$it['quantity'], $it['product_id']]); // استرجاع المخزون
            }

            // Update order status
            $stmt_upd = $db->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
            $stmt_upd->execute([$order_id]); // تحديث حالة الطلب

            $db->commit(); // تأكيد التغييرات
            echo json_encode(['success' => true, 'message' => 'Order cancelled and stock restored']);
        } catch (Exception $e) {
            $db->rollBack(); // تراجع عند الخطأ
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    // Seller actions for their own sold items
    if ($action === 'seller_update_item') {
        $item_id = $_POST['item_id'] ?? null; // معرف عنصر الطلب
        $seller_action = $_POST['seller_action'] ?? null; // 'confirm' or 'reject'
        $sell_location = isset($_POST['sell_location']) ? Security::sanitize($_POST['sell_location']) : null; // موقع البيع

        if (!$item_id || !$seller_action) {
            echo json_encode(['success' => false, 'message' => 'Item ID and action are required']);
            exit;
        }

        // ensure this item belongs to the current seller
        $stmt = $db->prepare("SELECT * FROM order_items WHERE id = ? AND seller_id = ?");
        $stmt->execute([$item_id, $user_id]);
        $item = $stmt->fetch();

        if (!$item) {
            echo json_encode(['success' => false, 'message' => 'Item not found or access denied']);
            exit;
        }

        if ($seller_action === 'confirm') {
            // Require seller to provide a sell location when confirming an item
            if (empty($sell_location)) {
                echo json_encode(['success' => false, 'message' => 'Sell location is required when confirming an item']);
                exit;
            }

            $stmt_upd = $db->prepare("UPDATE order_items SET status = 'confirmed', sell_location = ? WHERE id = ?");
            $stmt_upd->execute([$sell_location, $item_id]); // تأكيد العنصر وتخزين موقع البيع
            echo json_encode(['success' => true, 'message' => 'Item confirmed']);
            exit;
        }

        if ($seller_action === 'reject') {
            try {
                $db->beginTransaction();

                // mark item rejected
                $stmt_upd = $db->prepare("UPDATE order_items SET status = 'rejected', sell_location = ? WHERE id = ?");
                $stmt_upd->execute([$sell_location, $item_id]); // رفض العنصر

                // restore stock
                $stmt_stock = $db->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
                $stmt_stock->execute([$item['quantity'], $item['product_id']]); // استرجاع المخزون

                $db->commit();
                echo json_encode(['success' => true, 'message' => 'Item rejected and stock restored']);
            } catch (Exception $e) {
                $db->rollBack();
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            exit;
        }
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
// #endregion تعليقات_عربية
