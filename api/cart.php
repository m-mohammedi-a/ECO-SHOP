<?php
// api/cart.php
// #region تعليقات_عربية: API لعربة التسوق (جلب، إضافة، حذف)
require_once '../includes/Database.php'; // كلاس DB
require_once '../includes/Security.php'; // دوال الأمان

header('Content-Type: application/json'); // استجابة JSON

Security::requireLogin(); // يجب أن يكون المستخدم مسجّل الدخول

$method = $_SERVER['REQUEST_METHOD']; // طريقة الطلب
$db = Database::getInstance()->getConnection(); // اتصال DB
$user_id = $_SESSION['user_id']; // معرف المستخدم من الجلسة

if ($method === 'GET') {
    // Get cart items with product details
    $stmt = $db->prepare("\n        SELECT c.id as cart_id, c.quantity, p.id as product_id, p.name, p.price, p.image \n        FROM cart c \n        JOIN products p ON c.product_id = p.id \n        WHERE c.user_id = ?\n    ");
    $stmt->execute([$user_id]); // تنفيذ الاستعلام
    $items = $stmt->fetchAll(); // جلب العناصر

    $total = 0; // حساب المجموع
    foreach ($items as $item) {
        $total += $item['price'] * $item['quantity']; // إضافة سعر كل عنصر
    }

    echo json_encode(['success' => true, 'data' => $items, 'total' => $total]); // إعادة العناصر والمجموع
    exit;
}

if ($method === 'POST') {
    $action = $_POST['action'] ?? 'add'; // افتراضيًا أضف

    if ($action === 'add') {
        $product_id = $_POST['product_id'] ?? null; // معرف المنتج
        $quantity = (int)($_POST['quantity'] ?? 1); // الكمية المطلوبة

        if (!$product_id || $quantity < 1) { // تحقق من القيم
            echo json_encode(['success' => false, 'message' => 'Invalid product or quantity']);
            exit;
        }

        // Check if item already in cart
        $stmt = $db->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$user_id, $product_id]);
        $existing = $stmt->fetch();

        if ($existing) {
            // Update quantity
            $new_quantity = $existing['quantity'] + $quantity; // زيادة الكمية
            $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
            if ($stmt->execute([$new_quantity, $existing['id']])) {
                echo json_encode(['success' => true, 'message' => 'Cart updated']); // تحديث ناجح
            }
        } else {
            // Insert new item
            $stmt = $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
            if ($stmt->execute([$user_id, $product_id, $quantity])) {
                echo json_encode(['success' => true, 'message' => 'Added to cart']); // إضافة ناجحة
            }
        }
        exit;
    }

    if ($action === 'remove') {
        $cart_id = $_POST['cart_id'] ?? null; // معرف عنصر العربة
        if ($cart_id) {
            $stmt = $db->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?"); // حذف العنصر للمستخدم
            if ($stmt->execute([$cart_id, $user_id])) {
                echo json_encode(['success' => true, 'message' => 'Item removed']);
                exit;
            }
        }
        echo json_encode(['success' => false, 'message' => 'Item not found']); // العنصر غير موجود
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid request']); // رد افتراضي
// #endregion تعليقات_عربية
