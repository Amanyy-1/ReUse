<?php
session_start();
require './config/db.php';

// ترجمة حالة المنتج للعربي
$conditions = [
    'like_new'     => 'شبه جديد',
    'good'         => 'حالة جيدة',
    'fair'         => 'مقبول',
    'needs_repair' => 'محتاج صيانة',
];

// قراءة الـ id من الرابط والتأكد إنه رقم صحيح
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    http_response_code(404);
    die('المنتج غير موجود');
}

// جلب المنتج مع التصنيف وبيانات البائع
$stmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name, u.name AS seller_name, u.phone AS seller_phone
     FROM products p
     JOIN categories c ON c.id = p.category_id
     JOIN users u ON u.id = p.user_id
     WHERE p.id = ?'
);
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    die('المنتج غير موجود');
}

$isOwner = isset($_SESSION['user_id']) && $_SESSION['user_id'] == $product['user_id'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($product['title']) ?></title>
</head>

<body>
    <p><a href="index.php">← رجوع للرئيسية</a></p>

    <?php if ($product['image']): ?>
        <img src="uploads/<?= htmlspecialchars($product['image']) ?>"
            alt="<?= htmlspecialchars($product['title']) ?>" width="300">
    <?php endif; ?>

    <h1><?= htmlspecialchars($product['title']) ?></h1>

    <?php if ($product['status'] === 'sold'): ?>
        <p style="color:red;"><strong>تم البيع</strong></p>
    <?php endif; ?>

    <p>السعر: <?= number_format($product['price'], 2) ?> جنيه</p>
    <p>التصنيف: <?= htmlspecialchars($product['category_name']) ?></p>
    <p>الحالة: <?= $conditions[$product['product_condition']] ?></p>
    <p>تاريخ الإضافة: <?= date('Y-m-d', strtotime($product['created_at'])) ?></p>

    <h3>الوصف</h3>
    <p><?= nl2br(htmlspecialchars($product['description'] ?? '')) ?></p>

    <hr>

    <h3>بيانات البائع</h3>
    <p>الاسم: <?= htmlspecialchars($product['seller_name']) ?></p>

    <?php if ($isOwner): ?>
        <p>ده منتجك.</p>
    <?php elseif (isset($_SESSION['user_id'])): ?>
        <?php if ($product['seller_phone']): ?>
            <p>التليفون: <?= htmlspecialchars($product['seller_phone']) ?></p>
        <?php else: ?>
            <p>البائع لم يضف رقم تليفون.</p>
        <?php endif; ?>
    <?php else: ?>
        <p><a href="login.php">سجّل دخول</a> عشان تشوف وسيلة التواصل مع البائع.</p>
    <?php endif; ?>
</body>

</html>