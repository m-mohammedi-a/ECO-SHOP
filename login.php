<?php
require_once 'includes/config.php'; // إعدادات الجلسة والبيئة
require_once 'includes/Security.php'; // دوال الأمان
require_once 'includes/Database.php'; // كلاس قاعدة البيانات

// #region تعليقات_عربية: منطق صفحة تسجيل الدخول (التحقق من الجلسة ومعالجة POST)
if (isset($_SESSION['user_id'])) {
    header("Location: index.php"); // إذا كان المستخدم مسجلاً بالفعل، اعد توجيهه للصفحة الرئيسية
    exit;
}

$alert_message = ''; // رسالة التنبيه المعروضة للمستخدم
$alert_class = 'alert'; // فئة التنبيه (error/success)

// Handle traditional login POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $token = $_POST['csrf_token'] ?? ''; // توكن CSRF
    if (!Security::verifyCSRFToken($token)) { // تحقق من CSRF
        $alert_message = 'Invalid CSRF token.';
        $alert_class = 'alert error';
    } else {
        $email = Security::sanitize($_POST['email'] ?? ''); // تعقيم البريد
        $password = $_POST['password'] ?? ''; // كلمة المرور

        if (empty($email) || empty($password)) { // تحقق الحقول
            $alert_message = 'Email and password are required.';
            $alert_class = 'alert error';
        } else {
            $db = Database::getInstance()->getConnection(); // اتصال DB
            $stmt = $db->prepare("SELECT id, name, email, password, role, COALESCE(avatar, '') as avatar FROM users WHERE email = ?"); // جلب المستخدم
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) { // تحقق كلمة المرور
                $_SESSION['user_id'] = $user['id']; // حفظ الجلسة
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_avatar'] = !empty($user['avatar']) ? $user['avatar'] : '';
                // Redirect to admin or profile
                header('Location: ' . ($user['role'] === 'admin' ? 'admin/index.php' : 'profile.php'));
                exit;
            } else {
                $alert_message = 'Invalid credentials.'; // بيانات غير صحيحة
                $alert_class = 'alert error';
            }
        }
    }
}

$csrf_token = Security::generateCSRFToken(); // إنشاء توكن CSRF للعرض في النموذج

// Show success message if redirected after registration
if (isset($_GET['registered']) && $_GET['registered'] == '1' && empty($alert_message)) {
    $alert_message = 'Registration successful! You can now log in.'; // رسالة نجاح التسجيل
    $alert_class = 'alert success';
}
// #endregion تعليقات_عربية
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | E-CO Shop</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <nav>
        <div class="nav-container">
            <a href="index.php" class="logo">E-CO Shop</a>
        </div>
    </nav>

    <main style="display: flex; justify-content: center; align-items: center;">
        <div class="card" style="width: 100%; max-width: 450px;">
            <h2 class="text-center mb-2 gradient-text">Welcome Back</h2>
            <div id="alertBox" class="<?php echo $alert_class; ?>"><?php echo htmlspecialchars($alert_message); ?></div>
            <!-- Turn off browser autofill and ensure fields start empty -->
            <form id="loginForm" method="POST" action="login.php" autocomplete="off">
                <input type="hidden" name="action" value="login">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" required placeholder="you@example.com" autocomplete="off" value="">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required placeholder="Enter your password" autocomplete="new-password" value="">
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">Sign In</button>
            </form>

            <hr style="border: 0; height: 1px; background: var(--border); margin: 1.5rem 0;">
            <button id="qrLoginBtn" class="btn btn-secondary" style="width: 100%;">📷 Login via QR Code</button>
            <div id="reader" style="width: 100%; margin-top: 1rem; display: none;"></div>

            <p class="text-center mt-1">
                Don't have an account? <a href="register.php" style="color: var(--primary);">Sign up</a>
            </p>
        </div>
    </main>

    <script src="https://unpkg.com/html5-qrcode"></script>
    <script>
        // Only keep QR login JavaScript; do not intercept normal form submission.
        const alertBox = document.getElementById('alertBox');
        // Clear any autofilled values on load (some browsers still autofill despite autocomplete="off")
        window.addEventListener('load', () => {
            try {
                const e = document.getElementById('email');
                const p = document.getElementById('password');
                if (e) e.value = '';
                if (p) p.value = '';
                if (e) e.focus();
            } catch (err) {
                /* ignore */
            }
        });

        let html5QrcodeScanner = null;
        document.getElementById('qrLoginBtn').addEventListener('click', () => {
            const reader = document.getElementById('reader');
            if (reader.style.display === 'none') {
                reader.style.display = 'block';
                html5QrcodeScanner = new Html5QrcodeScanner("reader", {
                    fps: 10,
                    qrbox: {
                        width: 250,
                        height: 250
                    }
                }, false);
                html5QrcodeScanner.render(onScanSuccess);
            } else {
                reader.style.display = 'none';
                if (html5QrcodeScanner) {
                    html5QrcodeScanner.clear();
                }
            }
        });

        async function onScanSuccess(decodedText, decodedResult) {
            if (html5QrcodeScanner) {
                html5QrcodeScanner.clear();
                document.getElementById('reader').style.display = 'none';
            }

            const formData = new FormData();
            formData.append('action', 'login_qr');
            formData.append('qr_token', decodedText);

            try {
                const response = await fetch('api/auth.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                if (result.success) {
                    alertBox.className = 'alert success';
                    alertBox.textContent = result.message;
                    setTimeout(() => {
                        window.location.href = result.role === 'admin' ? 'admin/index.php' : 'profile.php';
                    }, 1000);
                } else {
                    alertBox.className = 'alert error';
                    alertBox.textContent = result.message;
                }
            } catch (error) {
                console.error('Error:', error);
            }
        }
    </script>
</body>

</html>