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
        $errors[] = 'Please enter your email and password';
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
            $errors[] = 'Incorrect email or password';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="UTF-8">
    <title>Log In</title>
</head>

<body>
    <h1>Log In</h1>

    <?php if (isset($_GET['registered'])): ?>
        <p style="color:green;">Account created successfully, please log in</p>
    <?php endif; ?>

    <?php foreach ($errors as $error): ?>
        <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <?php endforeach; ?>

    <form method="POST">
        <input type="email" name="email" placeholder="Email"
            value="<?= htmlspecialchars($email) ?>"><br>
        <input type="password" name="password" placeholder="Password"><br>
        <button type="submit">Log In</button>
    </form>

    <p>Don't have an account? <a href="signup.php">Sign up now</a></p>
</body>

</html>