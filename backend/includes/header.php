<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$asset_path = $asset_path ?? '../assets';
$page_path  = $page_path ?? '.';
$page_title = $page_title ?? 'ReUse — Give things a second life';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars($asset_path) ?>/css/global.css">
    <?php if (!empty($page_css)): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($asset_path) ?>/css/<?= htmlspecialchars($page_css) ?>">
    <?php endif; ?>
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="<?= htmlspecialchars($page_path) ?>/index.php" class="logo">ReUse</a>

            <form action="<?= htmlspecialchars($page_path) ?>/index.php" method="GET" class="header-search" id="headerSearchForm">
                <input type="text" name="q" id="headerSearchInput" placeholder="Search for items..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
            </form>

            <nav class="header-nav">
                <a href="<?= htmlspecialchars($page_path) ?>/index.php">Donate</a>
                <a href="<?= htmlspecialchars($page_path) ?>/index.php">Swap</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="nav-user">Hi, <?= htmlspecialchars($_SESSION['user_name'] ?? 'User') ?></span>
                    <a href="<?= htmlspecialchars($page_path) ?>/add-product.php" class="btn btn-primary">+ Add listing</a>
                    <a href="<?= htmlspecialchars($page_path) ?>/logout.php">Logout</a>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($page_path) ?>/login.php">Login</a>
                    <a href="<?= htmlspecialchars($page_path) ?>/sign-up.php" class="btn btn-primary">Sign Up</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>