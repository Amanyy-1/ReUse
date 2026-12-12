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
$category_id = '';
$condition = 'good';
$city = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $condition = $_POST['condition'] ?? '';
    $city = trim($_POST['city'] ?? '');

    // التحقق من البيانات (مفيش سعر لأن التبرع مجاني)
    if ($title === '') {
        $errors[] = 'Item title is required';
    }
    if (!in_array($category_id, array_column($categories, 'id'))) {
        $errors[] = 'Please choose a valid category';
    }
    if (!array_key_exists($condition, $conditions)) {
        $errors[] = 'Please choose the item condition';
    }
    if ($city === '') {
        $errors[] = 'City is required';
    } elseif (mb_strlen($city) > 100) {
        $errors[] = 'City name is too long';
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
            // لو فولدر uploads مش موجود نعمله
            if (!is_dir('uploads')) {
                mkdir('uploads', 0755, true);
            }
            move_uploaded_file($_FILES['image']['tmp_name'], 'uploads/' . $imageName);
        }

        // listing_type = donate والسعر 0
        $stmt = $pdo->prepare(
            "INSERT INTO products
                (user_id, category_id, listing_type, title, description, price, city, product_condition, image)
             VALUES (?, ?, 'donate', ?, ?, 0, ?, ?, ?)"
        );
        $stmt->execute([
            $_SESSION['user_id'],
            $category_id,
            $title,
            $description,
            $city,
            $condition,
            $imageName,
        ]);

        header('Location: donate.php?added=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donate an Item | ReUse</title>
</head>

<body>
    <p><a href="donate.php">← Back to Donate</a></p>

    <h1>Donate an Item</h1>

    <?php foreach ($errors as $error): ?>
        <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <?php endforeach; ?>

    <!-- enctype ضروري عشان رفع الصورة يشتغل -->
    <form method="POST" enctype="multipart/form-data">
        <input type="text" name="title" placeholder="Item title"
            value="<?= htmlspecialchars($title) ?>"><br>

        <textarea name="description" placeholder="Description (optional)"
            rows="4"><?= htmlspecialchars($description) ?></textarea><br>

        <select name="category_id">
            <option value="">Choose a category</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>"
                    <?= $category_id === (int)$cat['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select><br>

        <select name="condition">
            <?php foreach ($conditions as $key => $label): ?>
                <option value="<?= $key ?>" <?= $condition === $key ? 'selected' : '' ?>>
                    <?= $label ?>
                </option>
            <?php endforeach; ?>
        </select><br>

        <input type="text" name="city" placeholder="City (e.g. Cairo)"
            value="<?= htmlspecialchars($city) ?>"><br>

        <label>Image (optional, jpg/png/webp, max 2 MB):</label><br>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp"><br>

        <button type="submit">Donate</button>
    </form>
</body>

</html>