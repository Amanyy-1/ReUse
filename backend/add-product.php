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
    'like_new'     => 'شبه جديد',
    'good'         => 'حالة جيدة',
    'fair'         => 'مقبول',
    'needs_repair' => 'محتاج صيانة',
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
        $errors[] = 'عنوان المنتج مطلوب';
    }
    if (!is_numeric($price) || $price < 0) {
        $errors[] = 'السعر لازم يكون رقم صحيح';
    }
    if (!in_array($category_id, array_column($categories, 'id'))) {
        $errors[] = 'اختار تصنيف صحيح';
    }
    if (!array_key_exists($condition, $conditions)) {
        $errors[] = 'اختار حالة المنتج';
    }

    // رفع الصورة (اختيارية)
    $imageName = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'حصلت مشكلة في رفع الصورة';
        } else {
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];
            // نعرف النوع الحقيقي للملف (مش الاسم اللي المستخدم كتبه)
            $mime = mime_content_type($_FILES['image']['tmp_name']);

            if (!isset($allowed[$mime])) {
                $errors[] = 'الصورة لازم تكون jpg أو png أو webp';
            } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
                $errors[] = 'حجم الصورة لازم يكون أقل من 2 ميجا';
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
