<?php
session_start();
require './config/db.php';

// لو المستخدم مسجّل دخول بالفعل، وديه للرئيسية
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = 'اكتب الإيميل والباسورد';
    } else {
        // دوّر على المستخدم بالإيميل
        $stmt = $pdo->prepare('SELECT id, name, password FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // تأكد إن المستخدم موجود والباسورد صح
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);          // أمان: id جديد للـ session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];

            header('Location: index.php');
            exit;
        } else {
            $errors[] = 'الإيميل أو الباسورد غير صحيح';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <title>تسجيل الدخول</title>
</head>

<body>
    <h1>تسجيل الدخول</h1>

    <?php if (isset($_GET['registered'])): ?>
        <p style="color:green;">تم إنشاء الحساب بنجاح، سجّل دخول دلوقتي</p>
    <?php endif; ?>

    <?php foreach ($errors as $error): ?>
        <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <?php endforeach; ?>

    <form method="POST">
        <input type="email" name="email" placeholder="الإيميل"
            value="<?= htmlspecialchars($email) ?>"><br>
        <input type="password" name="password" placeholder="الباسورد"><br>
        <button type="submit">دخول</button>
    </form>

    <p>معندكش حساب؟ <a href="signup.php">سجّل دلوقتي</a></p>
</body>

</html>