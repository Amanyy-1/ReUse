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
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <title>إضافة منتج</title>
</head>

<body>
    <h1>إضافة منتج جديد</h1>

    <?php foreach ($errors as $error): ?>
        <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <?php endforeach; ?>

    <form method="POST" enctype="multipart/form-data">
        <input type="text" name="title" placeholder="عنوان المنتج"
            value="<?= htmlspecialchars($title) ?>"><br>

        <textarea name="description" placeholder="وصف المنتج"><?= htmlspecialchars($description) ?></textarea><br>

        <input type="number" name="price" step="0.01" placeholder="السعر"
            value="<?= htmlspecialchars($price) ?>"><br>

        <select name="category_id">
            <option value="">اختار التصنيف</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>"
                    <?= $category_id == $cat['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select><br>

        <select name="condition">
            <?php foreach ($conditions as $value => $label): ?>
                <option value="<?= $value ?>"
                    <?= $condition === $value ? 'selected' : '' ?>>
                    <?= $label ?>
                </option>
            <?php endforeach; ?>
        </select><br>

        <input type="file" name="image" accept="image/*"><br>

        <button type="submit">إضافة المنتج</button>
    </form>

    <p><a href="index.php">رجوع للرئيسية</a></p>
</body>

</html>