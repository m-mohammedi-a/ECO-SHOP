<?php
// api/products.php
// #region تعليقات_عربية: API للمنتجات (قوائم، تفاصيل، وحذف)
require_once '../includes/Database.php'; // كلاس DB
require_once '../includes/Security.php'; // دوال الأمان
// session may not be started for public GETs; start when needed for POST actions

header('Content-Type: application/json'); // استجابة JSON

$method = $_SERVER['REQUEST_METHOD']; // طريقة الطلب
$db = Database::getInstance()->getConnection(); // اتصال DB

if ($method === 'GET') {
    $action = $_GET['action'] ?? 'list'; // افتراضيًا عرض القائمة

    if ($action === 'list') {
        $category = $_GET['category'] ?? null; // فلتر التصنيف
        $search = $_GET['search'] ?? null; // نص البحث

        $query = "SELECT p.*, c.name as category_name, u.role AS owner_role, p.seller_phone AS seller_phone FROM products p LEFT JOIN categories c ON p.category_id = c.id LEFT JOIN users u ON p.owner_id = u.id WHERE 1=1"; // استعلام أساسي (مع معلومات المالك)
        $params = []; // مصفوفة المعاملات

        if ($category) {
            $query .= " AND p.category_id = ?"; // إضافة فلتر التصنيف
            $params[] = $category;
        }

        if ($search) {
            $query .= " AND p.name LIKE ?"; // إضافة فلتر البحث
            $params[] = "%$search%";
        }

        $query .= " ORDER BY p.created_at DESC"; // ترتيب النتائج

        $stmt = $db->prepare($query); // تحضير الاستعلام
        $stmt->execute($params); // تنفيذ مع المعاملات
        $products = $stmt->fetchAll(); // جلب النتائج

        echo json_encode(['success' => true, 'data' => $products]); // إرجاع القائمة
        exit;
    }

    if ($action === 'get') { // تفاصيل منتج واحد
        $id = $_GET['id'] ?? null; // معرف المنتج
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Product ID required']);
            exit;
        }

        $stmt = $db->prepare("SELECT * FROM products WHERE id = ?"); // جلب المنتج
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if ($product) {
            echo json_encode(['success' => true, 'data' => $product]); // إرجاع المنتج
        } else {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
        }
        exit;
    }
}

// Allow authenticated actions for product management (delete)
if ($method === 'POST') {
    // Ensure session is available
    if (session_status() === PHP_SESSION_NONE) session_start();
    $action = $_POST['action'] ?? ''; // نوع الإجراء

    if ($action === 'delete') {
        Security::requireLogin(); // تأكد تسجيل الدخول
        $product_id = $_POST['product_id'] ?? null; // معرف المنتج للحذف
        if (!$product_id) {
            echo json_encode(['success' => false, 'message' => 'Product ID required']);
            exit;
        }

        $db = Database::getInstance()->getConnection(); // اتصال DB

        // Check ownership or admin
        $stmt = $db->prepare('SELECT owner_id FROM products WHERE id = ?'); // جلب مالك المنتج
        $stmt->execute([$product_id]);
        $prod = $stmt->fetch();
        if (!$prod) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            exit;
        }

        $current_user = $_SESSION['user_id']; // معرف المستخدم الحالي
        $current_role = $_SESSION['user_role'] ?? 'user'; // دور المستخدم

        if ($current_role !== 'admin' && $prod['owner_id'] != $current_user) { // تحقق صلاحية الحذف
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }

        // Delete product (and images via FK cascade for product_images)
        $stmt = $db->prepare('DELETE FROM products WHERE id = ?'); // حذف المنتج
        $stmt->execute([$product_id]);

        // Also remove uploaded files from disk (best-effort)
        // fetch image paths
        $paths = [];
        if ($prod && !empty($prod['image'])) $paths[] = __DIR__ . '/../' . $prod['image']; // صورة رئيسية
        $stmt_imgs = $db->prepare('SELECT image_path FROM product_images WHERE product_id = ?');
        $stmt_imgs->execute([$product_id]);
        $imgs = $stmt_imgs->fetchAll();
        foreach ($imgs as $im) {
            $paths[] = __DIR__ . '/../' . $im['image_path']; // صور المعرض
        }
        foreach ($paths as $p) {
            if (file_exists($p)) @unlink($p); // محاولة حذف الملفات
        }

        echo json_encode(['success' => true, 'message' => 'Product deleted']); // رد نجاح
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid request']); // رد افتراضي
// #endregion تعليقات_عربية
