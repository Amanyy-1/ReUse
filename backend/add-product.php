<?php
session_start();
require './config/db.php';

// لازم يكون مسجّل دخول
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// جلب التصنيفات للقايمة المنسدلة
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY id')->fetchAll();

// حالات المنتج المسموحة (لازم تطابق الـ ENUM في الداتابيز)
$conditions = [
    'like_new'     => 'Like New',
    'good'         => 'Good',
    'fair'         => 'Fair',
    'needs_repair' => 'Needs Repair',
];

$errors = [];
$title = '';
$description = '';
$price = '';
$category_id = '';
$condition = 'good';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $condition = $_POST['condition'] ?? '';

    // التحقق من البيانات
    if ($title === '') {
        $errors[] = 'Product title is required';
    }
    if (!is_numeric($price) || $price < 0) {
        $errors[] = 'Price must be a valid number';
    }
    if (!in_array($category_id, array_column($categories, 'id'))) {
        $errors[] = 'Please choose a valid category';
    }
    if (!array_key_exists($condition, $conditions)) {
        $errors[] = 'Please choose the product condition';
    }

    // رفع الصورة (اختيارية)
    $imageName = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'There was a problem uploading the image';
        } else {
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];
            // نعرف النوع الحقيقي للملف (مش الاسم اللي المستخدم كتبه)
            $mime = mime_content_type($_FILES['image']['tmp_name']);

            if (!isset($allowed[$mime])) {
                $errors[] = 'Image must be jpg, png, or webp';
            } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Image size must be less than 2 MB';
            } else {
                // اسم عشوائي جديد عشان ما يتكررش ومايبقاش فيه حاجة خطرة
                $imageName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
            }
        }
    }

    // الحفظ
    if (empty($errors)) {
        if ($imageName !== null) {
            move_uploaded_file($_FILES['image']['tmp_name'], 'uploads/' . $imageName);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO products (user_id, category_id, title, description, price, product_condition, image)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $_SESSION['user_id'],
            $category_id,
            $title,
            $description,
            $price,
            $condition,
            $imageName,
        ]);

        header('Location: index.php?added=1');
        exit;
    }
}
