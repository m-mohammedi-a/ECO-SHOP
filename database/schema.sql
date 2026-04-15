-- #region تعليقات_عربية: SQL schema (قاعدة البيانات والجداول الأساسية)
CREATE DATABASE IF NOT EXISTS eco_shop DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; -- إنشاء قاعدة البيانات إن لم تكن موجودة
USE eco_shop; -- اختيار قاعدة البيانات

SET FOREIGN_KEY_CHECKS = 0; -- تعطيل فحوص المفاتيح الخارجية لفشل الحذف الآمن
DROP TABLE IF EXISTS product_images; -- حذف جداول إن وُجدت (ترتيب الحذف مهم بسبب القيود)
DROP TABLE IF EXISTS cart;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1; -- إعادة تفعيل فحوص المفاتيح

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY, -- معرف المستخدم
    name VARCHAR(100) NOT NULL, -- اسم المستخدم
    email VARCHAR(100) NOT NULL UNIQUE, -- البريد الفريد
    password VARCHAR(255) NOT NULL, -- كلمة المرور المشفرة
    seller_location VARCHAR(255) DEFAULT NULL, -- موقع البائع الافتراضي
    role ENUM('admin', 'user') DEFAULT 'user', -- دور المستخدم
    two_factor_secret VARCHAR(255) DEFAULT NULL, -- سر التحقق الثنائي
    two_factor_enabled TINYINT(1) DEFAULT 0, -- تمكين التحقق الثنائي
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP -- تاريخ الإنشاء
);

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY, -- معرف التصنيف
    name VARCHAR(100) NOT NULL, -- اسم التصنيف
    description TEXT, -- وصف التصنيف
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP -- تاريخ الإنشاء
);

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY, -- معرف المنتج
    category_id INT DEFAULT NULL, -- معرف التصنيف (FK)
    owner_id INT DEFAULT NULL, -- معرف المالك/البائع (FK)
    name VARCHAR(255) NOT NULL, -- اسم المنتج
    description TEXT, -- وصف المنتج
    price DECIMAL(10, 2) NOT NULL, -- السعر
    stock INT NOT NULL DEFAULT 0, -- كمية المخزون
    image VARCHAR(255) DEFAULT NULL, -- مسار الصورة الرئيسية
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- تاريخ الإنشاء
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL, -- قيد المفتاح الخارجي للتصنيف
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE SET NULL -- قيد المفتاح الخارجي للمالك
);

CREATE TABLE IF NOT EXISTS product_images (
    id INT AUTO_INCREMENT PRIMARY KEY, -- معرف صورة المعرض
    product_id INT NOT NULL, -- معرف المنتج المرتبط
    image_path VARCHAR(255) NOT NULL, -- مسار الصورة
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE -- حذف الصور عند حذف المنتج
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY, -- معرف الطلب
    user_id INT NOT NULL, -- معرف المشتري
    total DECIMAL(10, 2) NOT NULL, -- إجمالي الطلب
    status ENUM('pending', 'confirmed', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending', -- حالة الطلب
    phone VARCHAR(50) DEFAULT NULL, -- رقم الهاتف
    address TEXT DEFAULT NULL, -- عنوان الشحن
    credit_card VARCHAR(50) DEFAULT NULL, -- معلومات البطاقة (غير مستحسن تخزينها بهذه الطريقة في الإنتاج)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- تاريخ الإنشاء
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE -- حذف الطلبات عند حذف المستخدم
);

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY, -- معرف عنصر الطلب
    order_id INT NOT NULL, -- معرف الطلب (FK)
    product_id INT NOT NULL, -- معرف المنتج (FK)
    seller_id INT DEFAULT NULL, -- معرف البائع (FK)
    quantity INT NOT NULL, -- الكمية المطلوبة
    price DECIMAL(10, 2) NOT NULL, -- سعر الوحدة وقت الشراء
    status ENUM('pending','confirmed','rejected') DEFAULT 'pending', -- حالة العنصر
    sell_location VARCHAR(255) DEFAULT NULL, -- موقع البيع المخصص من البائع
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE, -- قيد الحذف المتسلسل
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE, -- قيد الحذف المتسلسل
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE SET NULL -- قيد للبائع
);

CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY, -- معرف عنصر العربة
    user_id INT NOT NULL, -- معرف المستخدم
    product_id INT NOT NULL, -- معرف المنتج
    quantity INT NOT NULL DEFAULT 1, -- الكمية
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- تاريخ الإضافة
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, -- حذف العناصر إن حذف المستخدم
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE -- حذف العناصر إن حذف المنتج
);

-- Insert admin user if not exists (password: admin123)
INSERT IGNORE INTO users (id, name, email, password, role) VALUES 
(1, 'Admin', 'admin@ecoshop.com', '$2y$10$50hlRrB4KO9bSMdKMXf23.9sA3r1PloOxCOF16lFF4nmujC4cg12K', 'admin');
-- #endregion تعليقات_عربية
