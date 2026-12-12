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
        $errors[] = 'Name is required';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match';
    }

    // التأكد إن الإيميل مش مسجّل قبل كده
    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'This email is already registered';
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
<html lang="en" dir="ltr">

<head>
    <meta charset="UTF-8">
    <title>Sign Up</title>
</head>

<body>
    <h1>Create a New Account</h1>

    <?php foreach ($errors as $error): ?>
        <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <?php endforeach; ?>

    <form method="POST">
        <input type="text" name="name" placeholder="Name"
            value="<?= htmlspecialchars($name) ?>"><br>
        <input type="email" name="email" placeholder="Email"
            value="<?= htmlspecialchars($email) ?>"><br>
        <input type="text" name="phone" placeholder="Phone number"
            value="<?= htmlspecialchars($phone) ?>"><br>
        <input type="password" name="password" placeholder="Password"><br>
        <input type="password" name="confirm_password" placeholder="Confirm password"><br>
        <button type="submit">Sign Up</button>
    </form>

    <p>Already have an account? <a href="login.php">Log in</a></p>
</body>

</html>