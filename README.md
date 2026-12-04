# ReUse Project

موقع لإعادة تسويق المنتجات المستعملة: المستخدم يقدر يعرض منتج استخدمه قبل كده، 
والمشترين يتصفحوا ويتواصلوا مع البائع.

## المميزات
- إنشاء حساب وتسجيل دخول / خروج (باسورد مشفّر)
- إضافة منتج مع صورة
- عرض المنتجات مع بحث وفلترة بالتصنيف وتقسيم لصفحات
- صفحة تفاصيل المنتج وبيانات البائع

## التقنيات
- PHP (PDO + Prepared Statements)
- MySQL
- HTML / CSS / JavaScript

## طريقة التشغيل
1. ثبّت **XAMPP** وشغّل **Apache** و **MySQL**.
2. اعمل clone للمشروع جوه `C:\xampp\htdocs`:

git clone https://github.com/Amanyy-1/reuse-project.git

3. افتح `http://localhost/phpmyadmin` ← تبويب **Import** ← اختار `ReUse-Project/database.sql` ← **Import**.
4. تأكد من إعدادات الاتصال في `ReUse-Project/config/db.php` (الافتراضي: `root` وباسورد فاضي).
5. اعمل فولدر `uploads` جوه `ReUse-Project` لو مش موجود.
6. افتح: `http://localhost/reuse-project/ReUse-Project/index.php`

## هيكل المشروع
- `config/db.php`: الاتصال بقاعدة البيانات
- `includes/`: الـ header والـ footer
- `assets/`: ملفات CSS و JS
- `uploads/`: صور المنتجات
- `database.sql`: هيكل قاعدة البيانات

## الفريق
- Amanyy-1: Front-end
- ( Shehab ): Back-end
