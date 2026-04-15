# E-CO Shop - موقع تجارة إلكترونية احترافي

## 📋 المتطلبات (Requirements)

- XAMPP (Apache + MySQL + PHP)
- متصفح حديث (Chrome, Firefox, Edge)

## 🚀 خطوات التشغيل (Setup Instructions)

### 1. تشغيل XAMPP

1. افتح **XAMPP Control Panel**
2. اضغط **Start** بجانب **Apache**
3. اضغط **Start** بجانب **MySQL**
4. انتظر حتى يتحول لونهما للأخضر

### 2. إنشاء قاعدة البيانات

**الطريقة الأولى (تلقائي):**
1. افتح المتصفح واذهب إلى: `http://localhost/eco/setup.php`
2. سيتم إنشاء قاعدة البيانات تلقائياً
3. اضغط على "Go to Login Page"

**الطريقة الثانية (يدوي):**
1. افتح: `http://localhost/phpmyadmin`
2. اضغط على "New" لإنشاء قاعدة بيانات جديدة
3. اسم القاعدة: `eco_shop`
4. Collation: `utf8mb4_unicode_ci`
5. اضغط "Create"
6. اضغط على "Import"
7. اختر ملف `database/schema.sql`
8. اضغط "Go"

### 3. تسجيل الدخول

**بيانات المدير (Admin):**
```
Email:    admin@ecoshop.com
Password: admin123
```

**رابط تسجيل الدخول:**
```
http://localhost/eco/login.php
```

## 📁 هيكل المشروع (Project Structure)

```
eco/
├── database/
│   └── schema.sql              # قاعدة البيانات
├── includes/
│   ├── config.php              # إعدادات الاتصال
│   ├── Database.php            # كلاس الاتصال بقاعدة البيانات
│   └── Security.php            # الأمان والمصادقة
├── api/
│   ├── auth.php                # API تسجيل الدخول والتسجيل
│   ├── products.php            # API المنتجات
│   ├── cart.php                # API السلة
│   ├── orders.php              # API الطلبات
│   └── user.php                # API المستخدم
├── admin/
│   ├── index.php               # لوحة التحكم
│   ├── products.php            # إدارة المنتجات
│   ├── orders.php              # إدارة الطلبات
│   ├── categories.php          # إدارة التصنيفات
│   └── users.php               # إدارة المستخدمين
├── assets/
│   ├── css/style.css           # التصميم
│   └── js/app.js               # JavaScript
├── index.php                   # الصفحة الرئيسية
├── login.php                   # تسجيل الدخول
├── register.php                # التسجيل
├── products.php                # قائمة المنتجات
├── cart.php                    # السلة
├── orders.php                  # طلباتي
└── profile.php                 # الملف الشخصي
```

## ✨ المميزات (Features)

### للمستخدمين:
- ✅ التسجيل بالبريد الإلكتروني وكلمة المرور
- ✅ تسجيل الدخول مع دعم المصادقة الثنائية (2FA)
- ✅ تصفح المنتجات والبحث
- ✅ إضافة المنتجات للسلة
- ✅ إتمام الطلبات
- ✅ تتبع الطلبات
- ✅ إدارة الملف الشخصي
- ✅ تفعيل/تعطيل 2FA

### للمدير:
- ✅ لوحة تحكم شاملة
- ✅ إدارة الطلبات (تأكيد - إلغاء - تغيير الحالة)
- ✅ إدارة المنتجات (إضافة - تعديل - حذف)
- ✅ إدارة التصنيفات
- ✅ إدارة المستخدمين
- ✅ إحصائيات المبيعات

### الأمان:
- 🔒 تشفير كلمات المرور (bcrypt)
- 🔒 حماية من SQL Injection
- 🔒 حماية CSRF
- 🔒 تحديد محاولات تسجيل الدخول
- 🔒 المصادقة الثنائية (2FA/TOTP)
- 🔒 جلسات آمنة

## 🔧 حل المشاكل (Troubleshooting)

### مشكلة: "No connection could be made"
**الحل:**
- تأكد أن MySQL يعمل في XAMPP
- تأكد أن المنفذ 3306 غير مستخدم

### مشكلة: "Unexpected end of JSON input"
**الحل:**
1. افتح: `http://localhost/eco/test-api.php`
2. إذا ظهر خطأ PHP، تأكد من:
   - قاعدة البيانات موجودة
   - الجداول تم إنشاؤها
   - إعدادات الاتصال صحيحة في `includes/config.php`

### مشكلة: "Database connection failed"
**الحل:**
- افتح `includes/config.php`
- تأكد من:
  ```php
  define('DB_HOST', 'localhost');
  define('DB_NAME', 'eco_shop');
  define('DB_USER', 'root');
  define('DB_PASS', '');  // فارغ إذا لم يكن هناك باسورد
  ```

## 📱 للاستخدام مع QR Code

1. استخدم أداة مثل **ngrok** لإنشاء رابط عام:
   ```bash
   ngrok http 80
   ```

2. استخدم الرابط الذي يظهر لإنشاء QR Code

3. امسح الـ QR Code من أي جهاز للوصول للموقع

## 🔐 تغيير كلمة مرور المدير

بعد أول تسجيل دخول:
1. اذهب إلى Profile
2. اختر "Change Password"
3. أدخل كلمة المرور الحالية: `admin123`
4. أدخل كلمة المرور الجديدة
5. احفظ التغييرات

## 📞 الدعم

إذا واجهت أي مشكلة:
1. تأكد أن XAMPP يعمل
2. تأكد أن قاعدة البيانات تم إنشاؤها
3. افتح Console في المتصفح (F12) لرؤية الأخطاء
4. تحقق من ملف `logs/database.log` للأخطاء

---

**تم التطوير بواسطة:** E-CO Development Team
**الإصدار:** 1.0.0
