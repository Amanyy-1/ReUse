<?php
$asset_path = $asset_path ?? '../assets';
$page_path  = $page_path ?? '.';
?>
    <footer class="site-footer">
        <div class="container footer-inner">
            <span>ReUse &copy; 2026</span>
            <div class="footer-links">
                <a href="<?= htmlspecialchars($page_path) ?>/index.php">Home</a>
                <a href="<?= htmlspecialchars($page_path) ?>/index.php">Donate</a>
                <a href="<?= htmlspecialchars($page_path) ?>/index.php">Swap</a>
                <a href="<?= htmlspecialchars($page_path) ?>/add-product.php">Add Listing</a>
            </div>
        </div>
    </footer>

    <?php if (!empty($page_js)): ?>
        <script src="<?= htmlspecialchars($asset_path) ?>/js/<?= htmlspecialchars($page_js) ?>"></script>
    <?php endif; ?>
</body>
</html>