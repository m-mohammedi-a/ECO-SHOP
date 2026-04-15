<?php
// api/auth.php
// #region تعليقات_عربية: واجهات التسجيل وتسجيل الدخول (POST API)
require_once '../includes/Database.php'; // كلاس DB
require_once '../includes/Security.php'; // دوال الأمان

header('Content-Type: application/json'); // استجابة JSON

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? ''; // نوع الفعل (register, login, login_qr, logout)

    if ($action === 'register') {
        $name = Security::sanitize($_POST['name'] ?? ''); // تعقيم الاسم
        $email = Security::sanitize($_POST['email'] ?? ''); // تعقيم البريد
        $password = $_POST['password'] ?? ''; // كلمة المرور (غير معقمة هنا لأننا نحتاجها كما هي للتجهيز)
        $token = $_POST['csrf_token'] ?? ''; // توكن CSRF

        if (!Security::verifyCSRFToken($token)) { // تحقق من CSRF
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
            exit;
        }

        if (empty($name) || empty($email) || empty($password)) { // تحقق من الحقول المطلوبة
            echo json_encode(['success' => false, 'message' => 'All fields are required.']);
            exit;
        }

        $db = Database::getInstance()->getConnection(); // اتصال DB
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?"); // التحقق من وجود البريد
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Email already registered.']);
            exit;
        }

        $hashed_password = password_hash($password, PASSWORD_BCRYPT); // تشفير كلمة المرور
        $stmt = $db->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)"); // إدراج المستخدم
        if ($stmt->execute([$name, $email, $hashed_password])) {
            echo json_encode(['success' => true, 'message' => 'Registration successful! You can now log in.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'An error occurred during registration.']);
        }
        exit;
    }

    if ($action === 'login') {
        $email = Security::sanitize($_POST['email'] ?? ''); // تعقيم البريد
        $password = $_POST['password'] ?? ''; // كلمة المرور
        $token = $_POST['csrf_token'] ?? ''; // توكن CSRF

        if (!Security::verifyCSRFToken($token)) { // تحقق CSRF
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
            exit;
        }

        $db = Database::getInstance()->getConnection(); // اتصال DB
        $stmt = $db->prepare("SELECT id, name, email, password, role, COALESCE(avatar, '') as avatar FROM users WHERE email = ?"); // جلب المستخدم حسب الايميل
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) { // تحقق كلمة المرور
            $_SESSION['user_id'] = $user['id']; // تخزين معرف المستخدم في الجلسة
            $_SESSION['user_name'] = $user['name']; // تخزين اسم المستخدم
            $_SESSION['user_role'] = $user['role']; // تخزين دور المستخدم
            $_SESSION['user_avatar'] = !empty($user['avatar']) ? $user['avatar'] : ''; // مسار الصورة إن وُجد
            echo json_encode(['success' => true, 'message' => 'Login successful!', 'role' => $user['role']]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid credentials.']);
        }
        exit;
    }

    if ($action === 'login_qr') { // تسجيل دخول عبر QR token
        $qr_token = $_POST['qr_token'] ?? '';

        if (strpos($qr_token, 'eco_qr_') !== 0) { // تحقق من صيغة التوكن
            echo json_encode(['success' => false, 'message' => 'Invalid QR Code format.']);
            exit;
        }

        $secret = substr($qr_token, 7); // إزالة البادئة 'eco_qr_'

        $db = Database::getInstance()->getConnection(); // اتصال DB
        $stmt = $db->prepare("SELECT id, name, role, COALESCE(avatar, '') as avatar FROM users WHERE two_factor_secret = ? AND two_factor_secret IS NOT NULL AND two_factor_secret != ''");
        $stmt->execute([$secret]);
        $user = $stmt->fetch();

        if ($user) {
            $_SESSION['user_id'] = $user['id']; // تسجيل الجلسة
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_avatar'] = !empty($user['avatar']) ? $user['avatar'] : '';
            echo json_encode(['success' => true, 'message' => 'QR Login successful!', 'role' => $user['role']]);
        } else {
            echo json_encode(['success' => false, 'message' => 'QR Code invalid or expired.']);
        }
        exit;
    }

    if ($action === 'logout') { // تسجيل الخروج
        session_destroy(); // تدمير الجلسة
        echo json_encode(['success' => true]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid request.']); // رد افتراضي
// #endregion تعليقات_عربية
