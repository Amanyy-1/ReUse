<?php
session_start();
require 'config/db.php';

// لازم يكون مسجل دخول
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// التصنيفات من الداتابيز
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY id')->fetchAll();

// ترجمة أسماء التصنيفات للإنجليزي (المفتاح = الاسم اللي في الداتابيز)
$categoryNames = [
    'ملابس'            => 'Clothes',
    'أجهزة إلكترونية'  => 'Electronics',
    'كتب'              => 'Books',
    'أثاث'             => 'Furniture',
    'أدوات منزلية'     => 'Home Items',
    'ألعاب'            => 'Toys',
    'أخرى'             => 'Other',
];

// ربط اسم الاختيار (إنجليزي أو زي ما هو في الداتابيز) بـ id التصنيف
$categoryLookup = [];
foreach ($categories as $cat) {
    $id = (int)$cat['id'];
    $categoryLookup[mb_strtolower($cat['name'])] = $id;
    if (isset($categoryNames[$cat['name']])) {
        $categoryLookup[mb_strtolower($categoryNames[$cat['name']])] = $id;
    }
}

// حالات الفورم => قيم الداتابيز
$conditionMap = [
    'Good' => 'good',
    'New'  => 'like_new',
    'used' => 'fair',
];

$typeMap = ['Sell' => 'sell', 'Donate' => 'donate', 'Swap' => 'swap'];

// اختيارات التصنيف بتتبني من جدول categories نفسه، فمستحيل يظهر تصنيف مش موجود في الداتابيز
$options = [];
foreach ($categories as $cat) {
    $options[] = $categoryNames[$cat['name']] ?? $cat['name'];
}

function h($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$errors = [];
$old = [
    'type' => 'Sell',
    'title' => '',
    'category' => 'Furniture',
    'condition' => 'Good',
    'price' => '',
    'city' => '',
    'exchange_item' => '',
    'description' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['type']          = $_POST['type'] ?? '';
    $old['title']         = trim($_POST['title'] ?? '');
    $old['category']      = trim($_POST['category'] ?? '');
    $old['condition']     = $_POST['condition_status'] ?? '';
    $old['price']         = trim($_POST['price'] ?? '');
    $old['city']          = trim($_POST['city'] ?? '');
    $old['exchange_item'] = trim($_POST['exchange_item'] ?? '');
    $old['description']   = trim($_POST['description'] ?? '');

    // ---- التحقق ----
    if (!isset($typeMap[$old['type']])) {
        $errors[] = 'Please choose a listing type.';
    }
    if ($old['title'] === '' || mb_strlen($old['title']) > 150) {
        $errors[] = 'Title is required (max 150 characters).';
    }
    $categoryId = $categoryLookup[mb_strtolower($old['category'])] ?? 0;
    if ($categoryId === 0) {
        $errors[] = 'This category does not exist in the database yet.';
    }
    if (!isset($conditionMap[$old['condition']])) {
        $errors[] = 'Please choose a valid condition.';
    }
    if ($old['city'] === '') {
        $errors[] = 'City is required.';
    }
    if ($old['description'] === '') {
        $errors[] = 'Description is required.';
    }

    // السعر: Donate = 0 ، غير كده لازم رقم صحيح
    $price = 0;
    if (($old['type'] ?? '') !== 'Donate') {
        if ($old['price'] === '' || !is_numeric($old['price']) || $old['price'] < 0) {
            $errors[] = 'Please enter a valid price.';
        } else {
            $price = (float)$old['price'];
        }
    }

    if ($old['type'] === 'Swap' && $old['exchange_item'] === '') {
        $errors[] = 'Please tell us what you want in exchange.';
    }
    if ($old['type'] !== 'Swap') {
        $old['exchange_item'] = '';
    }

    // ---- الصور: أول صورة = الصورة الرئيسية ----
    $imageName = null;
    $tmpPath = null;
    if (!empty($_FILES['photos']['name'][0])) {
        if ($_FILES['photos']['error'][0] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed, try again.';
        } elseif ($_FILES['photos']['size'][0] > 3 * 1024 * 1024) {
            $errors[] = 'Image must be smaller than 3MB.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['photos']['tmp_name'][0]);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
            } else {
                $imageName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                $tmpPath = $_FILES['photos']['tmp_name'][0];
            }
        }
    }

    // ---- الحفظ ----
    if (!$errors && $imageName !== null) {
        if (!is_dir(__DIR__ . '/uploads')) {
            mkdir(__DIR__ . '/uploads', 0755, true);
        }
        if (!move_uploaded_file($tmpPath, __DIR__ . '/uploads/' . $imageName)) {
            $errors[] = 'Could not save the image.';
        }
    }

    if (!$errors) {
        // أعمدة الجدول الموجودة فعلاً (من غير أي تعديل في الداتابيز)
        $existing = $pdo->query('SHOW COLUMNS FROM products')->fetchAll(PDO::FETCH_COLUMN);

        $type = $typeMap[$old['type']];
        $title = $old['title'];
        if (!in_array('listing_type', $existing, true) && $type !== 'sell') {
            $title = '[' . $old['type'] . '] ' . $title;
        }

        $data = [
            'category_id'       => $categoryId,
            'title'             => $title,
            'price'             => $price,
            'product_condition' => $conditionMap[$old['condition']],
            'image'             => $imageName,
            'status'            => 'available',
        ];

        // أعمدة اختيارية: تتحفظ بس لو موجودة
        $optional = [
            'user_id'       => $_SESSION['user_id'],
            'description'   => $old['description'],
            'city'          => $old['city'],
            'listing_type'  => $type,
            'exchange_item' => $old['exchange_item'] !== '' ? $old['exchange_item'] : null,
        ];
        foreach ($optional as $col => $val) {
            if (in_array($col, $existing, true)) {
                $data[$col] = $val;
            }
        }

        $cols = implode(', ', array_keys($data));
        $marks = implode(', ', array_fill(0, count($data), '?'));
        $stmt = $pdo->prepare("INSERT INTO products ($cols) VALUES ($marks)");
        $stmt->execute(array_values($data));

        header('Location: index.php?added=1');
        exit;
    }
}

// عرض الصفحة (الواجهة)
?>
<!-- ===== 2) HTML ===== -->
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>ReUse</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <nav class="navbar">
        <div class="logo">ReUse</div>

        <input type="text" placeholder="Search for items..." class="search">

        <a href="index.php" class="navmove">Donate</a>
        <a href="index.php" class="navmove">Swap</a>
        <a href="add.php" class="nav-btn">+ Add listing</a>
    </nav>

    <div class="container">

        <h2>Add a new listing</h2>

        <p class="subtitle">
            Fill in the details so buyers can find your item.
        </p>

        <?php if ($errors): ?>
            <div style="color:#b00020; margin-bottom:10px;">
                <?php foreach ($errors as $e): ?>
                    <div>• <?= h($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="listform">

            <label>Listing type</label>

            <div class="type-buttons">

                <label class="type-option">
                    <input type="radio" name="type" value="Sell" <?= $old['type'] === 'Sell' ? 'checked' : '' ?>>
                    <span>Sell</span>
                </label>

                <label class="type-option">
                    <input type="radio" name="type" value="Donate" <?= $old['type'] === 'Donate' ? 'checked' : '' ?>>
                    <span>Donate</span>
                </label>

                <label class="type-option">
                    <input type="radio" name="type" value="Swap" <?= $old['type'] === 'Swap' ? 'checked' : '' ?>>
                    <span>Swap</span>
                </label>
            </div>

            <label>Title</label>
            <input type="text" name="title" placeholder="Oak study desk" value="<?= h($old['title']) ?>" required>

            <div class="row">
                <div>
                    <label>Category</label>
                    <select name="category" required>
                        <?php foreach ($options as $opt): ?>
                            <option <?= $old['category'] === $opt ? 'selected' : '' ?>><?= h($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label>Condition</label>
                    <select name="condition_status" required>
                        <?php foreach ($conditionMap as $label => $val): ?>
                            <option value="<?= h($label) ?>" <?= $old['condition'] === $label ? 'selected' : '' ?>>
                                <?= h($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="row">
                <div>
                    <label>Price (EGP)</label>
                    <input type="number" name="price" placeholder="1000 (EGP)" min="0" step="0.01" value="<?= h($old['price']) ?>">
                </div>

                <div>
                    <label>City</label>
                    <input type="text" name="city" placeholder="cairo" value="<?= h($old['city']) ?>" required>
                </div>
            </div>

            <div class="swap-box">
                <small>
                    Shown only for Swap: price becomes the estimated value
                </small>

                <label>What do you want in exchange?</label>
                <input type="text" name="exchange_item"
                    placeholder="Enter the item you want to change" value="<?= h($old['exchange_item']) ?>">
            </div>

            <label>Description</label>

            <input name="description"
                placeholder="Describe your item..."
                value="<?= h($old['description']) ?>"
                required>

            <label>Photos</label>

            <div class="photos">
                <!-- الزرار بيفتح اختيار الصور، والمربعات بتعرض معاينة -->
                <input type="file" id="photo-input" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple hidden>
                <button type="button" class="photo-add" id="photo-add">+ Add photos</button>
                <div class="photo-box">Main</div>
                <div class="photo-box">Photo 2</div>
                <div class="photo-box">Photo 3</div>
            </div>

            <div class="buttons">
                <button type="submit" name="publish" class="publish">
                    Publish listing
                </button>

                <a href="index.php" class="cancel">Cancel</a>
            </div>

        </form>
    </div>

    <script>
        // معاينة الصور داخل المربعات (أول 3 صور)
        const input = document.getElementById('photo-input');
        const boxes = document.querySelectorAll('.photo-box');
        const labels = ['Main', 'Photo 2', 'Photo 3'];

        document.getElementById('photo-add').addEventListener('click', () => input.click());

        input.addEventListener('change', () => {
            boxes.forEach((box, i) => {
                const file = input.files[i];
                if (file) {
                    box.innerHTML = '';
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.style.cssText = 'width:100%;height:100%;object-fit:cover;';
                    box.appendChild(img);
                } else {
                    box.textContent = labels[i];
                }
            });
        });
    </script>

</body>

<!-- ===== 3) CSS ===== -->
<style>
    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        font-family: Arial, sans-serif;
        background: #f7f8fa;
        color: #202938;
    }

    .navbar {
        margin: 15px 25px;
        padding: 10px 15px;
        background: white;
        border: 1px solid #ddd;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
    }

    .navmove {
        text-decoration: none;
        color: black;
        padding: 10px 20px;
        border-radius: 25px;
        transition: 0.3s;
    }

    .navmove:hover {
        background: rgb(141, 225, 244);
        color: rgb(6, 133, 244);
    }

    .logo {
        color: rgb(77, 123, 250);
        font-size: 20px;
        font-weight: bold;
    }

    .search {
        width: 35%;
    }

    .navbar a {
        text-decoration: none;
        color: black;
        font-weight: bold;
    }

    .nav-btn {
        background: #2563eb;
        color: white !important;
        padding: 10px 15px;
        border-radius: 7px;
    }

    .container {
        max-width: 1400px;
        width: 95%;
        margin: 25px auto;
    }

    h2 {
        margin-bottom: 8px;
    }

    .subtitle {
        color: #777;
        font-size: 14px;
        margin-bottom: 20px;
    }

    .listform {
        background: white;
        padding: 30px;
        border: 1px solid #ddd;
        border-radius: 10px;
        width: 100%;
    }

    label {
        display: block;
        font-size: 14px;
        font-weight: bold;
        margin-bottom: 7px;
    }

    input,
    select,
    textarea {
        width: 100%;
        padding: 11px;
        border: 1px solid #ccc;
        border-radius: 6px;
        margin-bottom: 13px;
        font-size: 14px;
        background: white;
    }

    textarea {
        height: 80px;
        resize: vertical;
    }

    .type-buttons {
        display: flex;
        gap: 10px;
        margin-bottom: 15px;
    }

    .type-option {
        flex: 1;
        margin: 0;
        cursor: pointer;
    }

    .type-option input {
        display: none;
    }

    .type-option span {
        display: block;
        text-align: center;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 6px;
    }

    .type-option input:checked+span {
        background: #2563eb;
        color: white;
        border-color: #2563eb;
    }

    .row {
        display: flex;
        gap: 12px;
    }

    .row div {
        flex: 1;
    }

    .swap-box {
        background: #f3e8ff;
        border: 1px solid #dfc4f4;
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 15px;
    }

    .swap-box small {
        display: block;
        color: #7b3f98;
        margin-bottom: 8px;
        font-weight: bold;
    }

    .swap-box input {
        margin-bottom: 0;
    }

    .photos {
        display: flex;
        gap: 10px;
        margin: 10px 0 20px;
    }

    .photo-add,
    .photo-box {
        flex: 1;
        height: 55px;
        border-radius: 6px;
    }

    .photo-add {
        background: white;
        border: 1px dashed #ccc;
        color: #2563eb;
        font-weight: bold;
        cursor: pointer;
    }

    .photo-box {
        background: #e5eaf2;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #64748b;
    }

    .buttons {
        display: flex;
        gap: 10px;
    }

    .publish {
        background: #2563eb;
        color: white;
        border: none;
        padding: 12px 20px;
        border-radius: 6px;
        cursor: pointer;
    }

    .cancel {
        padding: 12px 20px;
        text-decoration: none;
        color: #333;
        border: 1px solid #ccc;
        border-radius: 6px;
    }
</style>

</html>