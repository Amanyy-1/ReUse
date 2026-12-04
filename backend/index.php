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
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <title>ReUse - الرئيسية</title>
</head>

<body>
    <header>
        <h1>ReUse</h1>
        <?php if (isset($_SESSION['user_id'])): ?>
            أهلاً، <?= htmlspecialchars($_SESSION['user_name']) ?>
            | <a href="add-product.php">أضف منتج</a>
            | <a href="logout.php">تسجيل خروج</a>
        <?php else: ?>
            <a href="login.php">تسجيل دخول</a>
            | <a href="signup.php">إنشاء حساب</a>
        <?php endif; ?>
    </header>

    <?php if (isset($_GET['added'])): ?>
        <p style="color:green;">تم إضافة المنتج بنجاح</p>
    <?php endif; ?>

    <!-- البحث والفلترة -->
    <form method="GET">
        <input type="text" name="q" placeholder="ابحث عن منتج"
            value="<?= htmlspecialchars($search) ?>">

        <select name="category">
            <option value="0">كل التصنيفات</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>"
                    <?= $category_id === (int)$cat['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">بحث</button>
    </form>

    <hr>

    <!-- عرض المنتجات -->
    <?php if (empty($products)): ?>
        <p>مفيش منتجات لسه.</p>
    <?php else: ?>
        <?php foreach ($products as $p): ?>
            <div style="border:1px solid #ccc; padding:10px; margin:10px 0;">
                <?php if ($p['image']): ?>
                    <img src="uploads/<?= htmlspecialchars($p['image']) ?>"
                        alt="" width="150"><br>
                <?php endif; ?>
                <h3><?= htmlspecialchars($p['title']) ?></h3>
                <p>السعر: <?= number_format($p['price'], 2) ?> جنيه</p>
                <p>التصنيف: <?= htmlspecialchars($p['category_name']) ?></p>
                <p>الحالة: <?= $conditions[$p['product_condition']] ?></p>
                <a href="product-details.php?id=<?= (int)$p['id'] ?>">عرض التفاصيل</a>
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