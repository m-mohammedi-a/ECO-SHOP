<?php
// includes/config.php
// #region تعليقات_عربية: إعدادات التهيئة والروابط الأساسية
session_start(); // لتخزين متغيرات الجلسة PHP بدء جلسة

// بيانات قاعدة البيانات من Railway
define('DB_HOST', 'mysql-jfz.railway.internal'); // مثال: mysql.railway.internal أو nozomi.proxy.rlwy.net
define('DB_NAME', 'railwayABASE'); // مثال: railway
define('DB_USER', 'root'); // مثال: root
define('DB_PASS', 'UMoxYzdDKaYVColDAePtbSuBHkeciWHs'); // كلمة السر الطويلة
define('DB_PORT', '3306'); // القيمة هي 3306 غالباً

// #Base URL configuration for resources
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$domain = $_SERVER['HTTP_HOST']; // اسم النطاق أو المضيف
$base_dir = str_replace(basename($_SERVER['SCRIPT_NAME']), '', $_SERVER['SCRIPT_NAME']);
define('BASE_URL', $protocol . "://" . $domain . $base_dir); // BASE_URL تعريف ثابت لـ

// Helper function to redirect
function redirect($path)
{
    header("Location: " . BASE_URL . $path); // إعادة توجيه إلى مسار داخل المشروع
    exit; // وقف التنفيذ بعد إعادة التوجيه
}
// #endregion تعليقات_عربية
