<?php
// includes/Security.php
// #region تعليقات_عربية: دوال أمان (CSRF، تعقيم، التحقق من جلسة الدخول)
class Security
{
    public static function generateCSRFToken()
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // إنشاء توكن CSRF عشوائي وتخزينه في الجلسة
        }
        return $_SESSION['csrf_token']; // إرجاع التوكن
    }

    public static function verifyCSRFToken($token)
    {
        if (isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token)) {
            return true; // التحقق ناجح
        }
        return false; // التحقق فشل
    }

    public static function sanitize($data)
    {
        return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8'); // تنظيف البيانات لمنع XSS وحقن HTML
    }

    public static function requireLogin()
    {
        if (!isset($_SESSION['user_id'])) {
            header("Location: login.php"); // إعادة توجيه لصفحة الدخول إن لم تكن مسجلاً
            exit; // إنهاء التنفيذ
        }
    }

    public static function requireAdmin()
    {
        self::requireLogin(); // التأكد من تسجيل الدخول أولاً
        if ($_SESSION['user_role'] !== 'admin') {
            header("HTTP/1.0 403 Forbidden"); // إرسال حالة دخول مرفوض
            echo "Access Denied."; // عرض رسالة رفض الوصول
            exit; // إنهاء التنفيذ
        }
    }
}
// #endregion تعليقات_عربية
