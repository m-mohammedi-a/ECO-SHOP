<?php
// includes/Database.php
// #region تعليقات_عربية: كلاس قاعدة البيانات (PDO) وتهيئة الاتصال
require_once __DIR__ . '/config.php'; // استدعاء إعدادات التهيئة

class Database
{
    private static $instance = null; // مثيل المفرد Singleton
    private $pdo; // كائن PDO للاتصال بقاعدة البيانات

    private function __construct()
    {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4"; // سلسلة الاتصال
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // إظهار الاستثناءات عند الأخطاء
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // نمط الجلب الافتراضي كمصفوفة ترابطية
                PDO::ATTR_EMULATE_PREPARES   => false, // تعطيل محاكاة التحضير لتحسين الأمان
            ];
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options); // إنشاء كائن PDO بالخيارات
        } catch (\PDOException $e) {
            die("Database connection failed: " . $e->getMessage()); // إنهاء عند فشل الاتصال
        }
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self(); // إنشاء مثيل جديد إذا لم يكن موجودًا
        }
        return self::$instance; // إرجاع المثيل الوحيد
    }

    public function getConnection()
    {
        return $this->pdo; // إرجاع اتصال PDO للاستخدام في التطبيق
    }
}
// #endregion تعليقات_عربية
