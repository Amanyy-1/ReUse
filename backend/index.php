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

// التصنيفات للفلتر
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY id')->fetchAll();

// قراءة قيم البحث والفلترة من الرابط
$search = trim($_GET['q'] ?? '');
$category_id = (int)($_GET['category'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 8;
$offset = ($page - 1) * $perPage;

// بناء شروط الاستعلام حسب البحث والفلتر
$where = ["p.status = 'available'"];
$params = [];

if ($search !== '') {
    $where[] = 'p.title LIKE ?';
    $params[] = '%' . $search . '%';
}
if ($category_id > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $category_id;
}
$whereSql = implode(' AND ', $where);

// عدد المنتجات الكلي
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));

// جلب منتجات الصفحة الحالية
$sql = "SELECT p.id, p.title, p.price, p.product_condition, p.image, c.name AS category_name
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE $whereSql
        ORDER BY p.created_at DESC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// دالة لبناء رابط الصفحات مع الحفاظ على البحث والفلتر
function pageUrl($page, $search, $category_id)
{
    return '?' . http_build_query([
        'q' => $search,
        'category' => $category_id,
        'page' => $page,
    ]);
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="UTF-8">
    <title>ReUse - Home</title>
</head>

<body>
    <header>
        <h1>ReUse</h1>
        <?php if (isset($_SESSION['user_id'])): ?>
            Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?>
            | <a href="add-product.php">Add Product</a>
            | <a href="logout.php">Log Out</a>
        <?php else: ?>
            <a href="login.php">Log In</a>
            | <a href="signup.php">Sign Up</a>
        <?php endif; ?>
    </header>

    <?php if (isset($_GET['added'])): ?>
        <p style="color:green;">Product added successfully</p>
    <?php endif; ?>

    <!-- البحث والفلترة -->
    <form method="GET">
        <input type="text" name="q" placeholder="Search for a product"
            value="<?= htmlspecialchars($search) ?>">

        <select name="category">
            <option value="0">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>"
                    <?= $category_id === (int)$cat['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Search</button>
    </form>

    <hr>

    <!-- عرض المنتجات -->
    <?php if (empty($products)): ?>
        <p>No products yet.</p>
    <?php else: ?>
        <?php foreach ($products as $p): ?>
            <div style="border:1px solid #ccc; padding:10px; margin:10px 0;">
                <?php if ($p['image']): ?>
                    <img src="uploads/<?= htmlspecialchars($p['image']) ?>"
                        alt="" width="150"><br>
                <?php endif; ?>
                <h3><?= htmlspecialchars($p['title']) ?></h3>
                <p>Price: <?= number_format($p['price'], 2) ?> EGP</p>
                <p>Category: <?= htmlspecialchars($p['category_name']) ?></p>
                <p>Condition: <?= $conditions[$p['product_condition']] ?></p>
                <a href="product-details.php?id=<?= (int)$p['id'] ?>">View Details</a>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- التنقل بين الصفحات -->
    <?php if ($totalPages > 1): ?>
        <div>
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php if ($i === $page): ?>
                    <strong>[<?= $i ?>]</strong>
                <?php else: ?>
                    <a href="<?= pageUrl($i, $search, $category_id) ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</body>

</html>