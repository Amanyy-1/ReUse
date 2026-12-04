<?php
session_start();
require './config/db.php';

$errors = [];
$name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // التحقق من البيانات
    if ($name === '') {
        $errors[] = 'الاسم مطلوب';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'الإيميل غير صحيح';
    }
    if (strlen($password) < 6) {
        $errors[] = 'الباسورد لازم يكون 6 حروف على الأقل';
    }
    if ($password !== $confirm) {
        $errors[] = 'الباسوردين غير متطابقين';
    }

    // التأكد إن الإيميل مش مسجّل قبل كده
    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'الإيميل ده مسجّل قبل كده';
        }
    }

    // الحفظ في الداتابيز
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'INSERT INTO users (name, email, password, phone) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$name, $email, $hash, $phone]);

        header('Location: login.php?registered=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <title>إنشاء حساب</title>
</head>

<body>
    <h1>إنشاء حساب جديد</h1>

    <?php foreach ($errors as $error): ?>
        <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <?php endforeach; ?>

    <form method="POST">
        <input type="text" name="name" placeholder="الاسم"
            value="<?= htmlspecialchars($name) ?>"><br>
        <input type="email" name="email" placeholder="الإيميل"
            value="<?= htmlspecialchars($email) ?>"><br>
        <input type="text" name="phone" placeholder="رقم التليفون"
            value="<?= htmlspecialchars($phone) ?>"><br>
        <input type="password" name="password" placeholder="الباسورد"><br>
        <input type="password" name="confirm_password" placeholder="تأكيد الباسورد"><br>
        <button type="submit">تسجيل</button>
    </form>

    <p>عندك حساب؟ <a href="login.php">سجّل دخول</a></p>
</body>

</html>