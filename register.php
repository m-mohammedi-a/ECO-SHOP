<?php
require_once 'includes/config.php'; // إعدادات الجلسة
require_once 'includes/Security.php'; // دوال الأمان
require_once 'includes/Database.php'; // كلاس DB

// #region تعليقات_عربية: منطق صفحة التسجيل (التحقق من الجلسة ومعالجة POST)
if (isset($_SESSION['user_id'])) {
    header("Location: index.php"); // إعادة توجيه إن كان مستخدم مسجل
    exit;
}

$alert_message = '';
$alert_class = 'alert';

// Handle traditional form POST (no AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'register') {
    $token = $_POST['csrf_token'] ?? ''; // توكن CSRF
    if (!Security::verifyCSRFToken($token)) { // تحقق من التوكن
        $alert_message = 'Invalid CSRF token.';
        $alert_class = 'alert error';
    } else {
        $name = Security::sanitize($_POST['name'] ?? ''); // تعقيم الاسم
        $email = Security::sanitize($_POST['email'] ?? ''); // تعقيم الايميل
        $password = $_POST['password'] ?? ''; // كلمة المرور

        if (empty($name) || empty($email) || empty($password)) { // تحقق الحقول
            $alert_message = 'All fields are required.';
            $alert_class = 'alert error';
        } else {
            $db = Database::getInstance()->getConnection(); // اتصال DB
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?"); // تحقق من الايميل
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $alert_message = 'Email already registered.'; // الايميل مسجل مسبقاً
                $alert_class = 'alert error';
            } else {
                $hashed_password = password_hash($password, PASSWORD_BCRYPT); // تشفير كلمة المرور
                $stmt = $db->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)"); // إدراج مستخدم جديد
                if ($stmt->execute([$name, $email, $hashed_password])) {
                    // registration success -> redirect to login
                    header('Location: login.php?registered=1');
                    exit;
                } else {
                    $alert_message = 'An error occurred during registration.'; // خطأ أثناء التسجيل
                    $alert_class = 'alert error';
                }
            }
        }
    }
}

$csrf_token = Security::generateCSRFToken(); // توليد توكن CSRF
// #endregion تعليقات_عربية
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | E-CO Shop</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <nav>
        <div class="nav-container">
            <a href="index.php" class="logo">E-CO Shop</a>
        </div>
    </nav>

    <main style="display: flex; justify-content: center; align-items: center;">
        <div class="card" style="width: 100%; max-width: 500px;">
            <h2 class="text-center mb-2 gradient-text">Create an Account</h2>
            <div id="alertBox" class="<?php echo $alert_class; ?>"><?php echo htmlspecialchars($alert_message); ?></div>
            <form id="registerForm" method="POST" action="register.php">
                <input type="hidden" name="action" value="register">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" class="form-control" required placeholder="John Doe">
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" required placeholder="you@example.com">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required placeholder="Create a secure password">
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">Create Account</button>
            </form>
            <p class="text-center mt-1">
                Already have an account? <a href="login.php" style="color: var(--primary);">Sign in</a>
            </p>
        </div>
    </main>
</body>

</html>