<?php
$host = 'localhost';      // السيرفر (جهازك)
$dbname = 'reuse_db';     // اسم الداتابيز اللي عملناها
$username = 'root';       // اسم المستخدم الافتراضي في XAMPP
$password = '';           // الباسورد الافتراضي في XAMPP فاضي

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,       // اظهر الأخطاء بوضوح
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,  // رجّع النتايج كمصفوفة بأسماء الأعمدة
        ]
    );
} catch (PDOException $e) {
    die('فشل الاتصال بقاعدة البيانات: ' . $e->getMessage());
}