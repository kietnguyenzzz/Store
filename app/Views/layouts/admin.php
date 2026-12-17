<?php
$storeName = $storeSettings['store_name'] ?? 'CodeVault Store';
$fullTitle = (isset($pageTitle) ? $pageTitle . ' · ' : '') . 'Admin · ' . $storeName;
$path = $currentPath ?? '/admin';
$navItems = [
    ['/admin', 'Tổng quan'],
    ['/admin/products', 'Mã nguồn'],
    ['/admin/categories', 'Danh mục'],
    ['/admin/orders', 'Đơn hàng'],
    ['/admin/coupons', 'Mã giảm giá'],
    ['/admin/users', 'Khách hàng'],
    ['/admin/reviews', 'Đánh giá'],
    ['/admin/settings', 'Cấu hình'],
];
?>
<!DOCTYPE html>
<html lang="vi" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($fullTitle) ?></title>
    <script>
        (function(){var t=localStorage.getItem('cv_theme');if(t==='dark'||t==='light'){document.documentElement.setAttribute('data-theme',t);}})();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a class="brand" href="/admin" style="margin-bottom: 18px;">
            <span class="brand-mark">&lt;/&gt;</span>
            <span><?= e($storeName) ?><span class="brand-sub">Admin Console</span></span>
        </a>

        <?php foreach ($navItems as [$href, $label]): ?>
            <?php $active = ($href === '/admin') ? ($path === '/admin') : str_starts_with($path, $href); ?>
            <a href="<?= e($href) ?>" class="admin-nav-link <?= $active ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>

        <div style="margin-top: auto; padding-top: 16px; border-top: 1px solid var(--border);" class="stack-sm">
            <button type="button" class="btn btn-ghost btn-sm w-full" data-theme-toggle>
                <span class="theme-icon-moon"><?= svg_icon('moon', 15) ?></span>
                <span class="theme-icon-sun"><?= svg_icon('sun', 15) ?></span>
                Đổi giao diện Sáng / Tối
            </button>
            <a href="/" class="btn btn-secondary btn-sm w-full">← Xem cửa hàng</a>
            <form action="/logout" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-danger btn-sm w-full"><?= svg_icon('logout', 15) ?> Đăng xuất</button>
            </form>
        </div>
    </aside>

    <main class="admin-main">
        <?php if (!empty($flashSuccess)): ?>
            <div class="alert alert-success" style="margin-top:0; margin-bottom:20px;"><?= e($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if (!empty($flashError)): ?>
            <div class="alert alert-error" style="margin-top:0; margin-bottom:20px;"><?= e($flashError) ?></div>
        <?php endif; ?>

        <?= $content ?>
    </main>
</div>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
