<?php
// api/user.php
// #region تعليقات_عربية: يمكنك طي هذه الكتلة في VS Code لإخفاء الشرح
require_once '../includes/Database.php'; // استدعاء كلاس قاعدة البيانات
require_once '../includes/Security.php'; // استدعاء كلاس الأمن (جلسات، CSRF، تعقيم)

header('Content-Type: application/json'); // تحديد نوع الاستجابة كـ JSON
// تحقق من وجود جلسة مستخدم ونرجع JSON بدلاً من إعادة توجيه (مهم لنداءات API)
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD']; // جلب طريقة الطلب (GET أو POST)
$db = Database::getInstance()->getConnection(); // الحصول على اتصال قاعدة البيانات
$user_id = $_SESSION['user_id']; // معرف المستخدم من الجلسة

// #region GET_handler GET: معالجة طلبات GET (جلب الملف الشخصي)
if ($method === 'GET') { // معالجة طلبات GET
    $action = $_GET['action'] ?? ''; // جلب معامل 'action' أو سلسلة فارغة

    if ($action === 'get_profile') { // إذا طلب المستخدم ملفه الشخصي
        // تأكد من وجود عمود avatar في جدول users لتجنب خطأ SQLSTATE[42S22]
        $colCheck = $db->query("SHOW COLUMNS FROM users LIKE 'avatar'")->fetch();
        if ($colCheck) {
            $stmt = $db->prepare("SELECT id, name, email, role, two_factor_secret, seller_location, created_at, COALESCE(avatar, '') as avatar FROM users WHERE id = ?"); // تحضير استعلام المستخدم (شمل الحقل avatar)
        } else {
            // إذا الحقل غير موجود، استعلم بدون الإشارة إليه ثم أضف قيمة افتراضية
            $stmt = $db->prepare("SELECT id, name, email, role, two_factor_secret, seller_location, created_at FROM users WHERE id = ?");
        }
        $stmt->execute([$user_id]); // تنفيذ الاستعلام بمعرف المستخدم
        $user = $stmt->fetch(); // جلب صف المستخدم
        if ($user && !$colCheck) $user['avatar'] = ''; // إذا لم يكن العمود موجودًا، أَعطِ قيمة افتراضية

        if ($user) { // إذا وُجد المستخدم
            // إذا كان مفتاح التحقق الثنائي مفقودًا تمامًا
            if (empty($user['two_factor_secret'])) {
                $new_secret = bin2hex(random_bytes(16)); // إنشاء سر جديد عشوائي
                $db->prepare("UPDATE users SET two_factor_secret = ? WHERE id = ?")->execute([$new_secret, $user_id]); // حفظ السر الجديد في DB
                $user['two_factor_secret'] = $new_secret; // وضع السر في مصفوفة المستخدم لإرجاعه
            }
            echo json_encode(['success' => true, 'data' => $user]); // إرجاع بيانات المستخدم بصيغة JSON
        } else {
            echo json_encode(['success' => false, 'message' => 'User not found']); // مستخدم غير موجود
        }
        exit; // إنهاء التنفيذ بعد الرد
    }
}
// #endregion GET_handler

// #region POST_handler POST: معالجة طلبات POST (تغيير كلمة المرور وتحديث الملف الشخصي)
if ($method === 'POST') { // معالجة طلبات POST
    $action = $_POST['action'] ?? ''; // جلب معامل 'action' من POST
    $token = $_POST['csrf_token'] ?? ''; // جلب توكن CSRF

    if (!Security::verifyCSRFToken($token)) { // التحقق من صحة توكن CSRF
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']); // توكن غير صالح
        exit; // إنهاء التنفيذ
    }

    if ($action === 'change_password') { // طلب تغيير كلمة المرور
        $current = $_POST['current_password'] ?? ''; // كلمة المرور الحالية من المستخدم
        $new = $_POST['new_password'] ?? ''; // كلمة المرور الجديدة من المستخدم

        if (empty($current) || empty($new)) { // التحقق من الحقول غير فارغة
            echo json_encode(['success' => false, 'message' => 'Fields cannot be empty.']); // حقل فارغ
            exit;
        }

        $stmt = $db->prepare("SELECT password FROM users WHERE id = ?"); // تحضير استعلام جلب كلمة المرور المخزنة
        $stmt->execute([$user_id]); // تنفيذ استعلام المستخدم
        $user = $stmt->fetch(); // جلب نتيجة الاستعلام

        if ($user && password_verify($current, $user['password'])) { // التحقق من صحة كلمة المرور الحالية
            $hashed = password_hash($new, PASSWORD_BCRYPT); // تشفير كلمة المرور الجديدة
            $stmt_update = $db->prepare("UPDATE users SET password = ? WHERE id = ?"); // تحضير استعلام التحديث
            if ($stmt_update->execute([$hashed, $user_id])) { // تنفيذ التحديث
                echo json_encode(['success' => true, 'message' => 'Password updated successfully.']); // نجاح التحديث
            } else {
                echo json_encode(['success' => false, 'message' => 'Database error.']); // خطأ في قاعدة البيانات
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Incorrect current password.']); // كلمة المرور الحالية غير صحيحة
        }
        exit; // إنهاء التنفيذ
    }

    if ($action === 'update_profile') { // تحديث ملف المستخدم (مثل موقع البائع)
        $seller_location = Security::sanitize($_POST['seller_location'] ?? ''); // جلب وتعقيم قيمة seller_location

        $stmt_upd = $db->prepare("UPDATE users SET seller_location = ? WHERE id = ?"); // تحضير استعلام التحديث
        if ($stmt_upd->execute([$seller_location, $user_id])) { // تنفيذ التحديث
            echo json_encode(['success' => true, 'message' => 'Profile updated successfully.']); // تم التحديث بنجاح
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update profile.']); // فشل التحديث
        }
        exit; // إنهاء التنفيذ
    }

    if ($action === 'upload_avatar') {
        // Ensure a file was uploaded
        if (empty($_FILES['avatar']) || !is_uploaded_file($_FILES['avatar']['tmp_name'])) {
            echo json_encode(['success' => false, 'message' => 'No file uploaded']);
            exit;
        }

        // Basic file validation
        $file = $_FILES['avatar'];
        $maxSize = 2 * 1024 * 1024; // 2MB
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if ($file['size'] > $maxSize) {
            echo json_encode(['success' => false, 'message' => 'File too large (max 2MB)']);
            exit;
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mime, $allowed)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type']);
            exit;
        }

        // Ensure avatar column exists; if not, attempt to add it
        $colCheck = $db->query("SHOW COLUMNS FROM users LIKE 'avatar'")->fetch();
        if (!$colCheck) {
            try {
                $db->exec("ALTER TABLE users ADD COLUMN avatar VARCHAR(255) DEFAULT NULL");
            } catch (Exception $e) {
                // ignore failure; proceed and let update fail later if necessary
            }
        }

        // Prepare upload directory
        $upload_dir = __DIR__ . '/../uploads/avatars/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $safeName = uniqid('av_') . '.' . $ext;
        $target = $upload_dir . $safeName;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file']);
            exit;
        }

        // Store relative path in DB
        $relPath = 'uploads/avatars/' . $safeName;
        $stmt_upd = $db->prepare("UPDATE users SET avatar = ? WHERE id = ?");
        if ($stmt_upd->execute([$relPath, $user_id])) {
            // update session so navbar/avatar updates immediately
            if (session_status() === PHP_SESSION_NONE) session_start();
            $_SESSION['user_avatar'] = $relPath;
            echo json_encode(['success' => true, 'message' => 'Avatar uploaded', 'avatar' => $relPath]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to save avatar in database']);
        }
        exit;
    }
}
// #endregion POST_handler

echo json_encode(['success' => false, 'message' => 'Invalid request']); // رد افتراضي للطلبات غير المعروفة
// #endregion تعليقات_عربية
