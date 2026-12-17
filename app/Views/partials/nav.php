<?php
$path = $currentPath ?? '/';
$storeName = $storeSettings['store_name'] ?? 'CodeVault Store';
$announcement = $storeSettings['announcement_text'] ?? '';
?>
<?php if ($announcement !== ''): ?>
<div class="announcement-bar">
    <div class="container announcement-inner">
        <div class="announcement-pill">
            <span class="pulse-dot"></span>
            <span><?= e($announcement) ?></span>
        </div>
        <div class="flex small">
            <?php if (!empty($storeSettings['support_telegram'])): ?>
                <a href="<?= e($storeSettings['support_telegram']) ?>" target="_blank" rel="noopener">Telegram hỗ trợ</a>
            <?php endif; ?>
            <a href="/license-check">Tra cứu bản quyền →</a>
        </div>
    </div>
</div>
<?php endif; ?>

<header class="site-header">
    <div class="container nav">
        <a class="brand" href="/">
            <span class="brand-mark">&lt;/&gt;</span>
            <span><?= e($storeName) ?><span class="brand-sub">Digital Source Studio</span></span>
        </a>

        <button class="nav-toggle" type="button" data-nav-toggle aria-label="Mở menu">
            <?= svg_icon('menu', 20) ?>
        </button>

        <nav class="nav-links" data-nav-links>
            <a href="/" class="<?= $path === '/' ? 'active' : '' ?>">Trang chủ</a>
            <a href="/store" class="<?= str_starts_with($path, '/store') || str_starts_with($path, '/source') ? 'active' : '' ?>">Kho mã nguồn</a>
            <a href="/license-check" class="<?= $path === '/license-check' ? 'active' : '' ?>">Bản quyền</a>
            <?php if ($isAuthenticated): ?>
                <a href="/library" class="<?= $path === '/library' ? 'active' : '' ?>">Thư viện</a>
                <a href="/orders" class="<?= str_starts_with($path, '/orders') ? 'active' : '' ?>">Đơn hàng</a>
                <a href="/account/wishlist" class="<?= $path === '/account/wishlist' ? 'active' : '' ?>">Yêu thích</a>
            <?php endif; ?>
            <?php if ($isAdmin): ?>
                <a href="/admin" class="text-primary">Admin</a>
            <?php endif; ?>
        </nav>

        <div class="nav-actions">
            <button type="button" class="icon-btn" data-theme-toggle title="Đổi chế độ Sáng/Tối" aria-label="Đổi chế độ Sáng/Tối">
                <span class="theme-icon-moon"><?= svg_icon('moon', 17) ?></span>
                <span class="theme-icon-sun"><?= svg_icon('sun', 17) ?></span>
            </button>
            <?php if ($isAuthenticated): ?>
                <a href="/cart" class="btn btn-ghost btn-sm" aria-label="Giỏ hàng">
                    <?= svg_icon('cart', 16) ?>
                    <span class="cart-badge"><?= (int) $cartCount ?></span>
                </a>
                <a href="/account/profile" class="btn btn-secondary btn-sm">
                    <?= svg_icon('user', 15) ?>
                    <?= e($currentUser['username']) ?>
                </a>
                <form action="/logout" method="post" style="margin:0;">
                    <?= csrf_field() ?>
                    <button type="submit" class="icon-btn" title="Đăng xuất" aria-label="Đăng xuất">
                        <?= svg_icon('logout', 16) ?>
                    </button>
                </form>
            <?php else: ?>
                <a href="/login" class="btn btn-secondary btn-sm">Đăng nhập</a>
                <a href="/register" class="btn btn-primary btn-sm">Đăng ký</a>
            <?php endif; ?>
        </div>
    </div>
</header>
