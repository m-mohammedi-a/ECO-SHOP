<?php
// includes/config.php
// #region تعليقات_عربية: إعدادات التهيئة والروابط الأساسية
session_start(); // بدء جلسة PHP لتخزين متغيرات الجلسة

define('DB_HOST', 'localhost'); // مضيف قاعدة البيانات
define('DB_NAME', 'eco_shop'); // اسم قاعدة البيانات
define('DB_USER', 'root'); // اسم مستخدم قاعدة البيانات
define('DB_PASS', ''); // كلمة مرور قاعدة البيانات

// Base URL configuration for resources
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http"; // تحديد البروتوكول
$domain = $_SERVER['HTTP_HOST']; // اسم النطاق أو المضيف
$base_dir = str_replace(basename($_SERVER['SCRIPT_NAME']), '', $_SERVER['SCRIPT_NAME']); // مسار الأساس للمشروع
define('BASE_URL', $protocol . "://" . $domain . $base_dir); // تعريف ثابت للـ BASE_URL

// Helper function to redirect
function redirect($path)
{
    header("Location: " . BASE_URL . $path); // إعادة توجيه إلى مسار داخل المشروع
    exit; // وقف التنفيذ بعد إعادة التوجيه
}
// #endregion تعليقات_عربية
