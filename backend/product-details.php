<?php
session_start();
require './config/db.php';

// ترجمة حالة المنتج (القيم اللي بتظهر للمستخدم)
$conditions = [
    'like_new'     => 'Like New',
    'good'         => 'Good',
    'fair'         => 'Fair',
    'needs_repair' => 'Needs Repair',
];

// قراءة الـ id من الرابط والتأكد إنه رقم صحيح
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    http_response_code(404);
    die('Product not found');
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
    die('Product not found');
}

$isOwner = isset($_SESSION['user_id']) && $_SESSION['user_id'] == $product['user_id'];
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($product['title']) ?></title>
</head>

<body>
    <p><a href="index.php">← Back to Home</a></p>

    <?php if ($product['image']): ?>
        <img src="uploads/<?= htmlspecialchars($product['image']) ?>"
            alt="<?= htmlspecialchars($product['title']) ?>" width="300">
    <?php endif; ?>

    <h1><?= htmlspecialchars($product['title']) ?></h1>

    <?php if ($product['status'] === 'sold'): ?>
        <p style="color:red;"><strong>Sold</strong></p>
    <?php endif; ?>

    <p>Price: <?= number_format($product['price'], 2) ?> EGP</p>
    <p>Category: <?= htmlspecialchars($product['category_name']) ?></p>
    <p>Condition: <?= $conditions[$product['product_condition']] ?></p>
    <p>Date Added: <?= date('Y-m-d', strtotime($product['created_at'])) ?></p>

    <h3>Description</h3>
    <p><?= nl2br(htmlspecialchars($product['description'] ?? '')) ?></p>

    <hr>

    <h3>Seller Information</h3>
    <p>Name: <?= htmlspecialchars($product['seller_name']) ?></p>

    <?php if ($isOwner): ?>
        <p>This is your product.</p>
    <?php elseif (isset($_SESSION['user_id'])): ?>
        <?php if ($product['seller_phone']): ?>
            <p>Phone: <?= htmlspecialchars($product['seller_phone']) ?></p>
        <?php else: ?>
            <p>The seller has not added a phone number.</p>
        <?php endif; ?>
    <?php else: ?>
        <p><a href="login.php">Log in</a> to see the seller's contact information.</p>
    <?php endif; ?>
</body>

</html>